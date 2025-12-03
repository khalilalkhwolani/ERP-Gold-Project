<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Account;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\GlEntry;
use App\Models\GlEntryLine;
use App\Models\InventoryItem;
use App\Models\AccountBalance;
use App\Http\Requests\StorePurchaseSupplierRequest;
use App\Http\Requests\StorePurchaseCustomerRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $fromDate = $request->input('from_date', now()->format('Y-m-d'));
        $toDate = $request->input('to_date', now()->format('Y-m-d'));

        if ($fromDate && !strtotime($fromDate)) {
            $fromDate = now()->format('Y-m-d');
        }
        if ($toDate && !strtotime($toDate)) {
            $toDate = now()->format('Y-m-d');
        }

        if ($fromDate > $toDate) {
            $temp = $fromDate;
            $fromDate = $toDate;
            $toDate = $temp;
        }

        $query = Transaction::where('TransactionType', 'Purchase')
            ->whereBetween('TransactionDate', [
                $fromDate . ' 00:00:00',
                $toDate . ' 23:59:59'
            ])
            ->with('account', 'details')
            ->orderByDesc('TransactionDate')
            ->orderByDesc('TransactionID');

        $purchases = $query->paginate(15);

        $totalCount = $query->count();
        $totalAmount = $query->sum('TotalAmount');

        return view('purchases.index', compact(
            'purchases',
            'fromDate',
            'toDate',
            'totalCount',
            'totalAmount'
        ));
    }

    public function show($id)
    {
        $purchase = Transaction::where('TransactionID', $id)
            ->where('TransactionType', 'Purchase')
            ->with('account', 'details')
            ->firstOrFail();

        return view('purchases.show', compact('purchase'));
    }

    public function createSupplier()
    {
        $suppliers = Account::where('AccountType', 'Supplier')
            ->where('IsActive', 1)
            ->orderBy('AccountName')
            ->get();

        $products = Product::where('IsActive', 1)
            ->orderBy('ProductName')
            ->get();

        $warehouses = Warehouse::where('IsDefault', 1)->get();
        $mainWarehouse = $warehouses->first() ?? Warehouse::first();

        return view('purchases.create-supplier', compact('suppliers', 'products', 'mainWarehouse'));
    }

    public function createCustomer()
    {
        $customers = Account::where('AccountType', 'Customer')
            ->where('IsActive', 1)
            ->orderBy('AccountName')
            ->get();

        $products = Product::where('IsActive', 1)
            ->orderBy('ProductName')
            ->get();

        $scrapWarehouse = Warehouse::where('WarehouseName', 'like', '%كسر%')
            ->orWhere('WarehouseName', 'like', '%Scrap%')
            ->first();

        return view('purchases.create-customer', compact('customers', 'products', 'scrapWarehouse'));
    }

    public function storeSupplier(StorePurchaseSupplierRequest $request)
    {
        try {
            $validated = $request->validated();

            return DB::transaction(function () use ($validated, $request) {
                $invoiceNumber = $this->generateInvoiceNumber('PUR');

                $totalAmount = 0;
                foreach ($validated['items'] as $item) {
                    $lineTotal = ($item['quantity'] * $item['weight'] * $item['price_per_gram']) + $item['labor_cost'] + $item['stone_price'];
                    $totalAmount += $lineTotal;
                }

                if ($totalAmount <= 0) {
                    throw new \Exception('المبلغ الإجمالي يجب أن يكون أكبر من صفر');
                }

                $transaction = Transaction::create([
                    'TransactionNumber' => $invoiceNumber,
                    'TransactionType' => 'Purchase',
                    'AccountID' => $validated['supplier_id'],
                    'CurrencyID' => 1,
                    'TotalAmount' => $totalAmount,
                    'TransactionDate' => $validated['transaction_date'],
                    'Notes' => $validated['notes'],
                    'UserID' => Auth::id(),
                ]);

                foreach ($validated['items'] as $item) {
                    $lineTotal = ($item['quantity'] * $item['weight'] * $item['price_per_gram']) + $item['labor_cost'] + $item['stone_price'];

                    $inventoryItem = InventoryItem::create([
                        'ItemCode' => $this->generateItemCode(),
                        'ProductID' => $item['product_id'],
                        'WarehouseID' => $validated['warehouse_id'],
                        'TotalWeight' => $item['weight'],
                        'PiecesCount' => $item['quantity'],
                        'StoneWeight' => 0,
                        'LaborCost' => $item['labor_cost'],
                        'StonePrice' => $item['stone_price'],
                        'cost_price' => $lineTotal,
                        'Status' => 'Available',
                        'DateAdded' => now(),
                    ]);

                    TransactionDetail::create([
                        'TransactionID' => $transaction->TransactionID,
                        'ItemID' => $inventoryItem->ItemID,
                        'Quantity' => $item['quantity'],
                        'Weight' => $item['weight'],
                        'GoldPricePerGram' => $item['price_per_gram'],
                        'LaborCost' => $item['labor_cost'],
                        'StonePrice' => $item['stone_price'],
                        'LineTotal' => $lineTotal,
                    ]);
                }

                $this->createPurchaseJournal(
                    $transaction->TransactionID,
                    $validated['warehouse_id'],
                    $totalAmount,
                    $validated['cash_account_id'],
                    $validated['supplier_id'],
                    $validated['paid_amount']
                );

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'تم حفظ فاتورة الشراء بنجاح',
                        'transaction_id' => $transaction->TransactionID,
                        'redirect' => route('purchases.show', $transaction->TransactionID)
                    ]);
                }

                return redirect()->route('purchases.show', $transaction->TransactionID)
                    ->with('success', 'تم حفظ فاتورة الشراء بنجاح');
            });
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function storeCustomer(StorePurchaseCustomerRequest $request)
    {
        try {
            $validated = $request->validated();

            return DB::transaction(function () use ($validated, $request) {
                $invoiceNumber = $this->generateInvoiceNumber('SCRAP');

                $totalAmount = 0;
                foreach ($validated['items'] as $item) {
                    $lineTotal = $item['quantity'] * $item['weight'] * $item['price_per_gram'];
                    $totalAmount += $lineTotal;
                }

                if ($totalAmount <= 0) {
                    throw new \Exception('المبلغ الإجمالي يجب أن يكون أكبر من صفر');
                }

                $transaction = Transaction::create([
                    'TransactionNumber' => $invoiceNumber,
                    'TransactionType' => 'Purchase',
                    'AccountID' => $validated['customer_id'],
                    'CurrencyID' => 1,
                    'TotalAmount' => $totalAmount,
                    'TransactionDate' => $validated['transaction_date'],
                    'Notes' => $validated['notes'],
                    'UserID' => Auth::id(),
                ]);

                foreach ($validated['items'] as $item) {
                    $lineTotal = $item['quantity'] * $item['weight'] * $item['price_per_gram'];

                    $inventoryItem = InventoryItem::create([
                        'ItemCode' => $this->generateItemCode(),
                        'ProductID' => $item['product_id'],
                        'WarehouseID' => $validated['warehouse_id'],
                        'TotalWeight' => $item['weight'],
                        'PiecesCount' => $item['quantity'],
                        'StoneWeight' => 0,
                        'LaborCost' => 0,
                        'StonePrice' => 0,
                        'cost_price' => $lineTotal,
                        'Status' => 'Available',
                        'DateAdded' => now(),
                    ]);

                    TransactionDetail::create([
                        'TransactionID' => $transaction->TransactionID,
                        'ItemID' => $inventoryItem->ItemID,
                        'Quantity' => $item['quantity'],
                        'Weight' => $item['weight'],
                        'GoldPricePerGram' => $item['price_per_gram'],
                        'LaborCost' => 0,
                        'StonePrice' => 0,
                        'LineTotal' => $lineTotal,
                    ]);
                }

                $paymentType = $validated['payment_type'] ?? 'cash';
                $paidAmount = $validated['paid_amount'] ?? 0;

                $this->createScrapJournal(
                    $transaction->TransactionID,
                    $validated['warehouse_id'],
                    $totalAmount,
                    $validated['customer_id'],
                    $paymentType,
                    $validated['cash_account_id'] ?? null,
                    $paidAmount
                );

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'تم حفظ فاتورة الشراء بنجاح',
                        'transaction_id' => $transaction->TransactionID,
                        'redirect' => route('purchases.show', $transaction->TransactionID)
                    ]);
                }

                return redirect()->route('purchases.show', $transaction->TransactionID)
                    ->with('success', 'تم حفظ فاتورة الشراء بنجاح');
            });
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function edit($id)
    {
        $purchase = Transaction::where('TransactionID', $id)
            ->where('TransactionType', 'Purchase')
            ->with('account', 'details')
            ->firstOrFail();

        return view('purchases.edit', compact('purchase'));
    }

    public function update($id, Request $request)
    {
        $purchase = Transaction::where('TransactionID', $id)
            ->where('TransactionType', 'Purchase')
            ->firstOrFail();

        return redirect()->route('purchases.show', $id)
            ->with('info', 'تحديث الفواتير غير متاح حالياً');
    }

    public function destroy($id)
    {
        $purchase = Transaction::where('TransactionID', $id)
            ->where('TransactionType', 'Purchase')
            ->firstOrFail();

        return DB::transaction(function () use ($purchase) {
            $glEntries = GlEntry::where('source_id', $purchase->TransactionID)
                ->where('source_type', 'purchase')
                ->get();

            if ($glEntries->isEmpty()) {
                return redirect()->route('purchases.index')
                    ->with('error', 'لم يتم العثور على قيود محاسبية للفاتورة');
            }

            $this->reverseAccountBalances($purchase, $glEntries);

            $details = TransactionDetail::where('TransactionID', $purchase->TransactionID)->get();

            foreach ($details as $detail) {
                if ($detail->ItemID) {
                    InventoryItem::where('ItemID', $detail->ItemID)->update(['Status' => 'DELETED']);
                }
            }

            TransactionDetail::where('TransactionID', $purchase->TransactionID)->delete();

            $glEntries->each->delete();

            $purchase->delete();

            return redirect()->route('purchases.index')
                ->with('success', 'تم حذف الفاتورة وعكس تأثيرها المحاسبي');
        });
    }

    private function generateInvoiceNumber($prefix)
    {
        $year = date('Y');
        $lastInvoice = Transaction::where('TransactionNumber', 'like', $prefix . '-' . $year . '-%')
            ->orderByDesc('TransactionID')
            ->first();

        if ($lastInvoice) {
            $lastNumber = (int) substr($lastInvoice->TransactionNumber, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . '-' . $year . '-' . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    private function createPurchaseJournal($transactionId, $warehouseId, $totalAmount, $cashAccountId, $supplierAccountId, $paidAmount)
    {
        $remainingAmount = $totalAmount - $paidAmount;
        $inventoryAccountId = 121;

        $entry = GlEntry::create([
            'entry_no' => 'PUR-' . date('YmdHis'),
            'entry_date' => now(),
            'description' => 'فاتورة مشتريات ذهب جديد',
            'currency_id' => 1,
            'source_type' => 'purchase',
            'source_id' => $transactionId,
            'created_by' => Auth::id(),
        ]);

        $entry->addLine($inventoryAccountId, $totalAmount, 0, 'قيمة بضاعة مشتراة - ذهب جديد');

        if ($paidAmount > 0) {
            $entry->addLine($cashAccountId, 0, $paidAmount, 'دفعة نقدية للمورد');
        }

        if ($remainingAmount > 0) {
            $entry->addLine($supplierAccountId, 0, $remainingAmount, 'رصيد آجل للمورد');
        }

        if (!$entry->is_balanced) {
            throw new \Exception('القيد غير متوازن - تم الإلغاء');
        }

        $entry->post();
    }

    private function createScrapJournal($transactionId, $warehouseId, $totalAmount, $customerAccountId, $paymentType, $cashAccountId, $paidAmount)
    {
        $scrapInventoryAccountId = 122;
        $remainingAmount = $totalAmount - $paidAmount;

        $entry = GlEntry::create([
            'entry_no' => 'SCRAP-' . date('YmdHis'),
            'entry_date' => now(),
            'description' => 'فاتورة مشتريات ذهب كسر/مستعمل',
            'currency_id' => 1,
            'source_type' => 'purchase',
            'source_id' => $transactionId,
            'created_by' => Auth::id(),
        ]);

        $entry->addLine($scrapInventoryAccountId, $totalAmount, 0, 'قيمة بضاعة مشتراة - ذهب كسر');

        if ($paymentType === 'cash') {
            if ($paidAmount > 0) {
                $entry->addLine($cashAccountId, 0, $paidAmount, 'دفعة نقدية للعميل');
            }

            if ($remainingAmount > 0) {
                $entry->addLine($customerAccountId, 0, $remainingAmount, 'رصيد آجل للعميل');
            }
        } else {
            $entry->addLine($customerAccountId, 0, $totalAmount, 'مقاصة مع رصيد العميل');
        }

        if (!$entry->is_balanced) {
            throw new \Exception('القيد غير متوازن - تم الإلغاء');
        }

        $entry->post();
    }

    private function reverseAccountBalances(Transaction $purchase, $glEntries = null)
    {
        if (!$glEntries) {
            $glEntries = GlEntry::where('source_id', $purchase->TransactionID)
                ->where('source_type', 'purchase')
                ->get();
        }

        foreach ($glEntries as $entry) {
            if ($entry->status === 'posted') {
                $entry->unpost();
            }
        }
    }

    private function generateItemCode()
    {
        return InventoryItem::nextItemCode();
    }
}
