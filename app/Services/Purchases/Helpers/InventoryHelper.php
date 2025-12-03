<?php

namespace App\Services\Purchases\Helpers;

use App\Models\InventoryItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\GoldPrice;
use App\Models\Warehouse;
use App\Models\Currency;
use App\Models\ScrapGoldLog; // **تمت إعادة إضافة الاستيراد**
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryHelper
{
    protected NumberingHelper $numberingHelper;

    public function __construct(NumberingHelper $numberingHelper)
    {
        $this->numberingHelper = $numberingHelper;
    }

    // =========================================================================
    // معالجة الذهب الجديد
    // =========================================================================

    public function processNewGoldItem(array $line, int $warehouseId): array
    {
        // اشتقاقات آمنة من مدخلات الواجهة
        $totalWeight = (float) ($line['total_weight'] ?? 0);
        $stoneWeight = (float) ($line['stone_weight'] ?? 0);
        $netWeight = max(0, $totalWeight - $stoneWeight);

        $gPrice = (float) ($line['purchase_price_per_gram'] ?? 0);
        $labor = (float) ($line['labor_cost'] ?? 0);
        $stone = (float) ($line['stone_price'] ?? 0);

        // cost_price = (صافي الوزن × سعر الجرام) إن لم يُرسل صريحًا
        $baseCost = isset($line['cost_price']) && $line['cost_price'] !== ''
            ? (float) $line['cost_price']
            : ($netWeight * $gPrice);

        // إجمالي السطر = تكلفة ذهب + مصنعية + أحجار
        $lineTotal = $baseCost + $labor + $stone;

        // إنشاء بند مخزون بالقيم المشتقة
        $itemId = $this->createInventoryItemForNewGold([
            'item_code' => $line['item_code'] ?? null,
            'product_id' => $line['product_id'] ?? null,
            'total_weight' => $totalWeight,
            'stone_weight' => $stoneWeight,
            'purchase_price_per_gram' => $gPrice,
            'labor_cost' => $labor,
            'stone_price' => $stone,
            'cost_price' => $baseCost,
        ], $warehouseId);

        return [
            'item_id' => $itemId,
            'line_total' => $lineTotal,
            'net_weight' => $netWeight,
            'purchase_price_per_gram' => $gPrice,
            'labor_cost' => $labor,
            'stone_price' => $stone,
        ];
    }

    protected $casts = [
        'TotalWeight' => 'string', // أو 'float' إذا كنت تفضل
        'StoneWeight' => 'string', // أو 'float'
        'LaborCost' => 'string', // أو 'float'
        'StonePrice' => 'string', // أو 'float'
        'cost_price' => 'string', // أو 'float'
    ];

    protected function createInventoryItemForNewGold(array $line, int $warehouseId): int
    {
        // أوزان السطر (ندعم الاسم القديم weight تحسّبًا)
        $totalWeight = (float) ($line['total_weight'] ?? $line['weight'] ?? 0);
        $stoneWeight = (float) ($line['stone_weight'] ?? 0);
        $netWeight = max(0, $totalWeight - $stoneWeight);

        // تكلفة المعدن الأساسية (بدون مصنعية/أحجار):
        $costPrice = isset($line['cost_price'])
            ? (float) $line['cost_price']
            : (float) ($line['purchase_price_per_gram'] ?? 0) * $netWeight;

        $item = new InventoryItem();
        $item->ItemCode = $this->numberingHelper->generateItemCode();
        $item->ProductID = (int) $line['product_id'];
        $item->WarehouseID = $warehouseId;
        $item->TotalWeight = (string) $totalWeight; // تحويل صريح
        $item->StoneWeight = (string) $stoneWeight; // تحويل صريح
        $item->LaborCost = (string) ((float) ($line['labor_cost'] ?? 0)); // تحويل صريح
        $item->StonePrice = (string) ((float) ($line['stone_price'] ?? 0)); // تحويل صريح
        $item->cost_price = (string) $costPrice; // تكلفة الذهب الصافي فقط
        $item->Status = 'Available';
        $item->DateAdded = now();
        $item->save();

        return (int) $item->ItemID;
    }

    // =========================================================================
    // معالجة الذهب الكسر
    // =========================================================================

    public function processScrapGoldItem(array $line, int $warehouseId, array $data, int $transactionId, int $accountId, int $userId): array
    {
        $purityId = (int) $line['purity_id'];
        $weight = (float) ($line['weight'] ?? 0);

        $buyPricePerGram = isset($line['buy_price_per_gram']) && $line['buy_price_per_gram'] > 0
            ? (float) $line['buy_price_per_gram']
            : $this->goldBuyPriceForPurity($purityId);

        $lineTotal = $buyPricePerGram * $weight;

        $productTypeId = isset($line['product_type_id']) && $line['product_type_id'] !== ''
            ? (int) $line['product_type_id']
            : null;

        $productName = $line['product_name'] ?? null;

        $productId = $this->ensureScrapProduct($purityId, $productTypeId, $productName);
        $itemId = $this->addScrapToWarehouse($productId, $warehouseId, $weight, $buyPricePerGram);

        // لوج التدقيق (باستخدام نموذج Eloquent)
        ScrapGoldLog::create([
            'TransactionID' => $transactionId,
            'AccountID' => $accountId,
            'PurityID' => $purityId,
            'Weight' => (string) $weight, // تحويل صريح
            'BuyPricePerGram' => (string) $buyPricePerGram, // تحويل صريح
            'TotalValue' => (string) $lineTotal, // تحويل صريح
            'Notes' => $data['notes'] ?? null,
            'UserID' => $userId,
            'LogDate' => now(),
        ]);

        return [
            'item_id' => $itemId,
            'line_total' => $lineTotal,
            'weight' => $weight,
            'buy_price_per_gram' => $buyPricePerGram,
        ];
    }

    protected function ensureScrapProduct(int $purityId, ?int $productTypeId = null, ?string $productName = null): int
    {
        $purity = Category::findOrFail($purityId);
        $name = $productName ?? ('ذهب كسر ' . ($purity->CategoryName ?? ('عيار #' . $purityId)));
        $typeId = $productTypeId ?: (int) config('gold_accounts.scrap_product_type_id');

        $product = Product::firstOrCreate(
            [
                'ProductName' => $name,
                'PurityID' => $purityId,
                'ProductTypeID' => $typeId,
            ],
            [
                'DefaultLaborCost' => '0', // تحويل صريح
                'IsActive' => 1,
            ]
        );

        // تأكد من تحديث الحقول إذا تم إنشاء المنتج بدونها
        if (!$product->ProductTypeID || !$product->PurityID) {
            $product->ProductTypeID = $typeId;
            $product->PurityID = $purityId;
            if ($product->DefaultLaborCost === null)
                $product->DefaultLaborCost = '0'; // تحويل صريح
            if ($product->IsActive === null)
                $product->IsActive = 1;
            $product->save();
        }

        return (int) $product->ProductID;
    }

    protected function addScrapToWarehouse(int $productId, int $warehouseId, float $weight, float $buyPricePerGram): int
    {
        $item = new InventoryItem();
        $item->ItemCode = $this->numberingHelper->generateItemCode();
        $item->ProductID = $productId;
        $item->WarehouseID = $warehouseId;
        $item->TotalWeight = (string) $weight; // تحويل صريح
        $item->StoneWeight = '0'; // تحويل صريح
        $item->LaborCost = '0'; // تحويل صريح
        $item->StonePrice = '0'; // تحويل صريح
        $item->Status = 'Available';
        $item->cost_price = (string) ($buyPricePerGram * $weight); // تحويل صريح
        $item->DateAdded = now();
        $item->save();
        return (int) $item->ItemID;
    }

    protected function goldBuyPriceForPurity(int $purityId): float
    {
        $today = now()->toDateString();
        $gp = GoldPrice::where('price_date', $today)->where('category_id', $purityId)->first();
        abort_if(!$gp || !$gp->buy_price_per_gram, 422, 'لا يوجد سعر شراء للعيار اليوم.');
        return (float) $gp->buy_price_per_gram;
    }

    public function getBuyPriceForPurity(int $purityId): float
    {
        return $this->goldBuyPriceForPurity($purityId);
    }

    // =========================================================================
    // Lookups
    // =========================================================================

    public function lookupPurities()
    {
        return Category::where('CategoryType', 'Purity')
            ->orderBy('CategoryName')->get(['CategoryID', 'CategoryName']);
    }

    public function lookupWarehouses()
    {
        return Warehouse::orderBy('WarehouseName')->get(['WarehouseID', 'WarehouseName']);
    }

    public function lookupCurrencies()
    {
        return Currency::orderByDesc('IsDefault')
            ->orderBy('CurrencyName')
            ->get(['CurrencyID', 'CurrencyCode', 'CurrencyName', 'IsDefault']);
    }

    public function lookupScrapProductTypes()
    {
        return Category::where('CategoryType', 'ProductType')
            ->orderBy('CategoryName')
            ->get(['CategoryID', 'CategoryName'])
            ->toArray();
    }

    public function lookupGoldPrice($purityId, $categoryId = null, $type = 'purchase')
    {
        $query = GoldPrice::query()
            ->where('category_id', $purityId)
            ->orderBy('created_at', 'desc');

        $goldPrice = $query->first();

        if (!$goldPrice) {
            return null;
        }

        return [
            'buy_price_per_gram' => $goldPrice->buy_price_per_gram,
            'sell_price_per_gram' => $goldPrice->sell_price_per_gram,
            'purity_name' => $goldPrice->category->CategoryName ?? null,
            'last_updated' => $goldPrice->created_at,
        ];
    }

    public function lookupProducts(?string $q)
    {
        $collation = 'utf8mb4_unicode_ci';
        $limit = 20;

        $query = Product::query()
            ->with(['productType', 'purity'])
            ->where('IsActive', 1);

        if (!empty($q)) {
            $safe = str_replace(['%', '_'], ['\%', '\_'], $q);
            $like = "%{$safe}%";

            $query->where(function ($s) use ($like, $collation) {
                $s->where(DB::raw("`ProductName` COLLATE {$collation}"), 'LIKE', $like)
                    ->orWhereHas('productType', function ($t) use ($like, $collation) {
                        $t->where('CategoryType', 'ProductType')
                            ->where(DB::raw("`CategoryName` COLLATE {$collation}"), 'LIKE', $like);
                    })
                    ->orWhereHas('purity', function ($p) use ($like, $collation) {
                        $p->where('CategoryType', 'Purity')
                            ->where(DB::raw("`CategoryName` COLLATE {$collation}"), 'LIKE', $like);
                    });
            });
        }

        $rows = $query->orderBy('ProductName')
            ->limit($limit)
            ->get([
                'ProductID',
                'ProductName',
                'PurityID',
                'ProductTypeID',
                'IsActive',
                'DefaultLaborCost',
            ]);

        // نُرجع بيانات مطبّعة للـFrontend (بدون Response)
        return $rows->map(function ($p) {
            return [
                'ProductID' => $p->ProductID,
                'ProductName' => $p->ProductName,
                'PurityID' => $p->PurityID,
                'ProductTypeID' => $p->ProductTypeID,
                'DefaultLaborCost' => (float) ($p->DefaultLaborCost ?? 0),
                'purity' => ['CategoryName' => optional($p->purity)->CategoryName],
                'product_type' => ['CategoryName' => optional($p->productType)->CategoryName],
            ];
        });
    }
}