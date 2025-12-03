<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventoryItemStoreRequest;
use App\Models\InventoryItem;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\Account;
use App\Models\GLEntry;
use App\Services\Accounting\GLEntryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryItemController extends Controller
{
    public function create(): View
    {
        Gate::authorize('Inventory_Create');
        $products   = Product::with('purity:CategoryID,CategoryName')
                            ->orderBy('ProductName')
                            ->get(['ProductID','ProductName','PurityID','DefaultLaborCost']);
                            // تم إزالة 'DefaultStonePrice' - الحقول المتعلقة بالأحجار
        $warehouses = Warehouse::orderByDesc('IsDefault')->orderBy('WarehouseName')->get(['WarehouseID','WarehouseName','IsDefault']);
        $accounts   = Account::active()->where('is_group', false)->orderBy('AccountName')->get(['AccountID','AccountName','AccountType']);
        return view('inventory.items.create', compact('products','warehouses','accounts'));
    }

    /* معطل - DISABLED
    الإضافة المباشرة للمخزون معطلة مؤقتاً. يجب استخدام "فاتورة شراء" فقط لإضافة المخزون.
    سيتم إعادة تفعيل هذه الدالة لاحقاً تحت مسمى "تسوية جرد".
    
    public function store(InventoryItemStoreRequest $request, GLEntryService $glService): RedirectResponse
    {
        $data = $request->validated();

        if (!isset($data['PiecesCount']) || (int)$data['PiecesCount'] <= 0) {
            $data['PiecesCount'] = 1;
        }

        $paymentAccountId = (int) ($data['PaymentAccountID'] ?? 0);
        if ($paymentAccountId <= 0) {
            $paymentAccountId = (int) config('gold_accounts.default_cashbox_yer');
        }

        if (!isset($data['StoneWeight'])) { $data['StoneWeight'] = 0; }
        if (!isset($data['LaborCost']))   { $data['LaborCost'] = 0; }
        if (!isset($data['StonePrice']))  { $data['StonePrice'] = 0; }

        $item = null;

        DB::transaction(function() use ($data, &$item, $paymentAccountId, $glService) {
            $netWeight = (float) ($data['TotalWeight'] ?? 0) - (float) ($data['StoneWeight'] ?? 0);
            if ($netWeight < 0) {
                $netWeight = 0;
            }

            $costPrice = $this->determineCostPrice((int)$data['ProductID'], $netWeight, $data['PricePerGram'] ?? null);

            $item = InventoryItem::create([
                'ItemCode'     => $data['ItemCode'],
                'ProductID'    => (int)$data['ProductID'],
                'WarehouseID'  => (int)$data['WarehouseID'],
                'TotalWeight'  => (float)$data['TotalWeight'],
                'PiecesCount'  => max(1, (int)$data['PiecesCount']),
                'StoneWeight'  => (float)($data['StoneWeight'] ?? 0),
                'LaborCost'    => (float)($data['LaborCost'] ?? 0),
                'StonePrice'   => (float)($data['StonePrice'] ?? 0),
                'cost_price'   => $costPrice,
                'Status'       => 'Available',
            ]);

            if ($item) {
                $glService->createInventoryOpeningEntry($item->ItemID, $netWeight, $paymentAccountId, $costPrice);
            }
        });

        return redirect()->back()->with('success','تم حفظ القطعة وإتاحتها في المخزون');
    }
    */

    private function determineCostPrice(int $productId, float $netWeight, ?float $manualPrice = null): float
    {
        if ($netWeight <= 0) {
            return 0.0;
        }

        $pricePerGram = null;

        if ($manualPrice !== null && $manualPrice > 0) {
            $pricePerGram = $manualPrice;
        }

        if ($pricePerGram === null) {
            $purityId = Product::where('ProductID', $productId)->value('PurityID');
            if ($purityId) {
                $pricePerGram = DB::table('gold_prices')
                    ->where('category_id', $purityId)
                    ->orderByDesc('price_date')
                    ->orderByDesc('id')
                    ->value('buy_price_per_gram');

                if ($pricePerGram === null) {
                    $pricePerGram = DB::table('categories')->where('CategoryID', $purityId)->value('BuyPricePerGram');
                }
            }
        }

        if ($pricePerGram === null) {
            return 0.0;
        }

        return round($netWeight * (float) $pricePerGram, 2);
    }

    public function update(int $id, InventoryItemStoreRequest $request): RedirectResponse
    {
        Gate::authorize('Inventory_Create');
        $item = InventoryItem::findOrFail($id);
        
        // Prevent updating non-available items
        if ($item->Status !== 'Available') {
            return redirect()->back()->with('error', 'لا يمكن تعديل قطعة ليست متاحة');
        }
        
        $data = $request->validated();
        
        DB::transaction(function() use ($item, $data) {
            $item->update([
                'ProductID'    => (int)$data['ProductID'],
                'WarehouseID'  => (int)$data['WarehouseID'],
                'TotalWeight'  => (float)$data['TotalWeight'],
                'PiecesCount'  => (int)$data['PiecesCount'],
                'LaborCost'    => (float)$data['LaborCost'],
            ]);
        });
        
        return redirect()->back()->with('success', 'تم تحديث القطعة بنجاح');
    }

    public function destroy(int $id, GLEntryService $glService): RedirectResponse
    {
        Gate::authorize('Inventory_Create');
        $item = InventoryItem::findOrFail($id);
        if ($item->Status !== 'Available') {
            return redirect()->back()->with('error', 'لا يمكن حذف قطعة ليست متاحة');
        }

        DB::transaction(function () use ($item, $glService) {
            $glService->removeInventoryOpeningEntry($item->ItemID);
            $item->update(['Status' => 'DELETED']);
        });

        return redirect()->back()->with('success', 'تم حذف القطعة');
    }
}