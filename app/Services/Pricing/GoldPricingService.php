<?php

namespace App\Services\Pricing;

use App\Models\GoldPrice;
use App\Models\Category;
use App\Models\TransactionDetail;
use App\Models\Transaction;
use App\Services\CacheService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

/**
 * خدمة تسعير الذهب المتكاملة
 * تدير جلب الأسعار وحساب التكاليف والأرباح والخسائر
 */
class GoldPricingService
{
    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * جلب سعر الذهب لعيار معين في تاريخ محدد
     */
    public function getGoldPrice(int $categoryId, string $type = 'sell', ?string $date = null): ?float
    {
        $date = $date ?? now()->toDateString();
        return $this->cacheService->getGoldPrice($categoryId, $type, $date);
    }

    /**
     * جلب أسعار جميع العيارات لتاريخ معين
     */
    public function getAllGoldPrices(?string $date = null): array
    {
        $date = $date ?? now()->toDateString();
        
        $purities = Category::where('CategoryType', 'Purity')
            ->where('CategoryName', 'NOT LIKE', '%كسر%')
            ->where('CategoryName', 'NOT LIKE', '%scrap%')
            ->orderBy('CategoryName')
            ->get(['CategoryID', 'CategoryName']);

        $prices = [];
        foreach ($purities as $purity) {
            $buyPrice = $this->getGoldPrice($purity->CategoryID, 'buy', $date);
            $sellPrice = $this->getGoldPrice($purity->CategoryID, 'sell', $date);
            
            $prices[] = [
                'category_id' => $purity->CategoryID,
                'category_name' => $purity->CategoryName,
                'buy_price' => $buyPrice,
                'sell_price' => $sellPrice,
                'date' => $date
            ];
        }

        return $prices;
    }

    /**
     * حساب تكلفة الشراء لصنف ذهبي
     */
    public function calculatePurchaseCost(int $categoryId, float $weight, ?string $date = null): array
    {
        $date = $date ?? now()->toDateString();
        $buyPrice = $this->getGoldPrice($categoryId, 'buy', $date);
        
        if ($buyPrice === null) {
            throw new \Exception("لا يوجد سعر شراء مسجل للعيار في التاريخ المحدد");
        }

        $goldCost = $weight * $buyPrice;
        
        return [
            'category_id' => $categoryId,
            'weight' => $weight,
            'price_per_gram' => $buyPrice,
            'gold_cost' => round($goldCost, 2),
            'date' => $date
        ];
    }

    /**
     * حساب سعر البيع لصنف ذهبي
     */
    public function calculateSalePrice(int $categoryId, float $weight, float $laborCost = 0, float $stonePrice = 0, ?string $date = null): array
    {
        $date = $date ?? now()->toDateString();
        $sellPrice = $this->getGoldPrice($categoryId, 'sell', $date);
        
        if ($sellPrice === null) {
            throw new \Exception("لا يوجد سعر بيع مسجل للعيار في التاريخ المحدد");
        }

        $goldValue = $weight * $sellPrice;
        $totalPrice = $goldValue + $laborCost + $stonePrice;
        
        return [
            'category_id' => $categoryId,
            'weight' => $weight,
            'price_per_gram' => $sellPrice,
            'gold_value' => round($goldValue, 2),
            'labor_cost' => $laborCost,
            'stone_price' => $stonePrice,
            'total_price' => round($totalPrice, 2),
            'date' => $date
        ];
    }

    /**
     * حساب الربح/الخسارة لصنف واحد بناءً على بيانات الفاتورة الفعلية
     */
    public function calculateItemProfitLoss(array $purchaseData, array $saleData): array
    {
        // حساب التكلفة الفعلية من بيانات فاتورة الشراء
        $actualPurchaseCost = ($purchaseData['actual_line_total'] ?? 0) ?:
            (($purchaseData['weight'] ?? 0) * ($purchaseData['price_per_gram'] ?? 0) +
             ($purchaseData['labor_cost'] ?? 0) +
             ($purchaseData['stone_price'] ?? 0));

        // حساب الإيراد الفعلي من بيانات فاتورة البيع
        $actualSaleRevenue = ($saleData['actual_line_total'] ?? 0) ?:
            (($saleData['weight'] ?? 0) * ($saleData['price_per_gram'] ?? 0) +
             ($saleData['labor_cost'] ?? 0) +
             ($saleData['stone_price'] ?? 0));

        // حساب الربح/الخسارة الفعلي
        $actualProfitLoss = $actualSaleRevenue - $actualPurchaseCost;
        $actualProfitMargin = $actualPurchaseCost > 0 ? ($actualProfitLoss / $actualPurchaseCost) * 100 : 0;

        // حساب الربح المتوقع بناءً على أسعار الذهب الرسمية (للمقارنة)
        $expectedPurchaseCost = $this->calculateExpectedCost($purchaseData);
        $expectedSaleRevenue = $this->calculateExpectedRevenue($saleData);
        $expectedProfitLoss = $expectedSaleRevenue - $expectedPurchaseCost;
        $expectedProfitMargin = $expectedPurchaseCost > 0 ? ($expectedProfitLoss / $expectedPurchaseCost) * 100 : 0;

        return [
            // الأرباح الفعلية (من الفواتير)
            'actual' => [
                'purchase_cost' => round($actualPurchaseCost, 2),
                'sale_revenue' => round($actualSaleRevenue, 2),
                'profit_loss' => round($actualProfitLoss, 2),
                'profit_margin_percent' => round($actualProfitMargin, 2),
                'is_profit' => $actualProfitLoss >= 0
            ],
            // الأرباح المتوقعة (من أسعار الذهب الرسمية)
            'expected' => [
                'purchase_cost' => round($expectedPurchaseCost, 2),
                'sale_revenue' => round($expectedSaleRevenue, 2),
                'profit_loss' => round($expectedProfitLoss, 2),
                'profit_margin_percent' => round($expectedProfitMargin, 2),
                'is_profit' => $expectedProfitLoss >= 0
            ],
            // المقارنة
            'variance' => [
                'cost_difference' => round($actualPurchaseCost - $expectedPurchaseCost, 2),
                'revenue_difference' => round($actualSaleRevenue - $expectedSaleRevenue, 2),
                'profit_difference' => round($actualProfitLoss - $expectedProfitLoss, 2)
            ]
        ];
    }

    /**
     * حساب التكلفة المتوقعة بناءً على أسعار الذهب الرسمية
     */
    private function calculateExpectedCost(array $purchaseData): float
    {
        $weight = $purchaseData['weight'] ?? 0;
        $categoryId = $purchaseData['category_id'] ?? null;
        $date = $purchaseData['date'] ?? now()->toDateString();

        if (!$categoryId || $weight <= 0) {
            return 0;
        }

        $officialBuyPrice = $this->getGoldPrice($categoryId, 'buy', $date) ?? 0;
        $goldCost = $weight * $officialBuyPrice;
        $laborCost = $purchaseData['labor_cost'] ?? 0;
        $stonePrice = $purchaseData['stone_price'] ?? 0;

        return $goldCost + $laborCost + $stonePrice;
    }

    /**
     * حساب الإيراد المتوقع بناءً على أسعار الذهب الرسمية
     */
    private function calculateExpectedRevenue(array $saleData): float
    {
        $weight = $saleData['weight'] ?? 0;
        $categoryId = $saleData['category_id'] ?? null;
        $date = $saleData['date'] ?? now()->toDateString();

        if (!$categoryId || $weight <= 0) {
            return 0;
        }

        $officialSellPrice = $this->getGoldPrice($categoryId, 'sell', $date) ?? 0;
        $goldRevenue = $weight * $officialSellPrice;
        $laborCost = $saleData['labor_cost'] ?? 0;
        $stonePrice = $saleData['stone_price'] ?? 0;

        return $goldRevenue + $laborCost + $stonePrice;
    }

    /**
     * حساب الأرباح والخسائر لفترة معينة
     */
    public function calculatePeriodProfitLoss(string $startDate, string $endDate): array
    {
        // جلب جميع المعاملات في الفترة المحددة
        $transactions = DB::table('transactions as t')
            ->join('transactiondetails as td', 't.TransactionID', '=', 'td.TransactionID')
            ->join('inventory_items as ii', 'td.ItemID', '=', 'ii.ItemID')
            ->join('products as p', 'ii.ProductID', '=', 'p.ProductID')
            ->whereBetween('t.TransactionDate', [$startDate, $endDate])
            ->whereIn('t.TransactionType', ['Sale', 'Purchase'])
            ->select([
                't.TransactionID',
                't.TransactionType',
                't.TransactionDate',
                'td.*',
                'ii.ItemCode',
                'p.PurityID',
                'ii.TotalWeight',
                'ii.NetGoldWeight'
            ])
            ->get();

        $summary = [
            'period' => ['start' => $startDate, 'end' => $endDate],
            'total_purchases' => 0,
            'total_sales' => 0,
            'total_profit_loss' => 0,
            'items' => [],
            'by_category' => []
        ];

        $itemsData = [];

        foreach ($transactions as $transaction) {
            $itemId = $transaction->ItemID;
            $categoryId = $transaction->PurityID;
            $weight = $transaction->NetGoldWeight ?? $transaction->TotalWeight ?? 0;
            
            if (!isset($itemsData[$itemId])) {
                $itemsData[$itemId] = [
                    'item_id' => $itemId,
                    'item_code' => $transaction->ItemCode,
                    'category_id' => $categoryId,
                    'weight' => $weight,
                    'purchase' => null,
                    'sale' => null
                ];
            }

            if ($transaction->TransactionType === 'Purchase') {
                $itemsData[$itemId]['purchase'] = [
                    'date' => $transaction->TransactionDate,
                    'gold_cost' => $transaction->Weight * $transaction->GoldPricePerGram,
                    'labor_cost' => $transaction->LaborCost ?? 0,
                    'stone_price' => $transaction->StonePrice ?? 0,
                    'total_cost' => $transaction->LineTotal
                ];
                $summary['total_purchases'] += $transaction->LineTotal;
            } elseif ($transaction->TransactionType === 'Sale') {
                $itemsData[$itemId]['sale'] = [
                    'date' => $transaction->TransactionDate,
                    'gold_value' => $transaction->Weight * $transaction->GoldPricePerGram,
                    'labor_cost' => $transaction->LaborCost ?? 0,
                    'stone_price' => $transaction->StonePrice ?? 0,
                    'total_revenue' => $transaction->LineTotal
                ];
                $summary['total_sales'] += $transaction->LineTotal;
            }
        }

        // حساب الأرباح والخسائر لكل صنف
        foreach ($itemsData as $itemData) {
            if ($itemData['purchase'] && $itemData['sale']) {
                $profitLoss = $this->calculateItemProfitLoss($itemData['purchase'], $itemData['sale']);
                $itemData['profit_loss'] = $profitLoss;
                
                $summary['items'][] = $itemData;
                $summary['total_profit_loss'] += $profitLoss['profit_loss'];
                
                // تجميع حسب العيار
                $categoryId = $itemData['category_id'];
                if (!isset($summary['by_category'][$categoryId])) {
                    $summary['by_category'][$categoryId] = [
                        'category_id' => $categoryId,
                        'total_profit_loss' => 0,
                        'items_count' => 0
                    ];
                }
                $summary['by_category'][$categoryId]['total_profit_loss'] += $profitLoss['profit_loss'];
                $summary['by_category'][$categoryId]['items_count']++;
            }
        }

        $summary['profit_margin_percent'] = $summary['total_purchases'] > 0 
            ? ($summary['total_profit_loss'] / $summary['total_purchases']) * 100 
            : 0;

        return $summary;
    }

    /**
     * جلب أسعار الذهب التاريخية لعيار معين
     */
    public function getHistoricalPrices(int $categoryId, string $startDate, string $endDate): array
    {
        return GoldPrice::where('category_id', $categoryId)
            ->whereBetween('price_date', [$startDate, $endDate])
            ->orderBy('price_date')
            ->get([
                'price_date',
                'buy_price_per_gram',
                'sell_price_per_gram',
                'created_at'
            ])
            ->toArray();
    }

    /**
     * اقتراح سعر بناءً على الاتجاه التاريخي
     */
    public function suggestPrice(int $categoryId, string $type = 'sell', int $daysBack = 7): ?float
    {
        $endDate = now()->toDateString();
        $startDate = now()->subDays($daysBack)->toDateString();
        
        $prices = $this->getHistoricalPrices($categoryId, $startDate, $endDate);
        
        if (empty($prices)) {
            return null;
        }

        $field = $type === 'buy' ? 'buy_price_per_gram' : 'sell_price_per_gram';
        $validPrices = array_filter(array_column($prices, $field), fn($price) => $price !== null);
        
        if (empty($validPrices)) {
            return null;
        }

        // حساب المتوسط المرجح (الأسعار الأحدث لها وزن أكبر)
        $weightedSum = 0;
        $totalWeight = 0;
        $count = count($validPrices);
        
        foreach ($validPrices as $index => $price) {
            $weight = $index + 1; // الأسعار الأحدث لها وزن أكبر
            $weightedSum += $price * $weight;
            $totalWeight += $weight;
        }
        
        return $totalWeight > 0 ? round($weightedSum / $totalWeight, 2) : null;
    }
}
