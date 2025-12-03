<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Sale;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Warehouse;
use App\Services\Sales\SalesService;
use Exception;

class SaleController extends Controller
{
    protected $saleService;

    public function __construct()
    {
        $this->saleService = new SalesService();
    }

    /**
     * عرض صفحة المبيعات
     */
    public function index()
    {
        // الحسابات - استبعد المجموعات (is_group = 0)
        $customers = Account::where('AccountType', 'Customer')
            ->where('IsActive', 1)
            ->where(function ($q) {
                $q->whereNull('is_group')->orWhere('is_group', 0);
            })
            ->orderBy('AccountName')
            ->get();
        
        $currencies = Currency::orderBy('CurrencyCode')->get();
        
        // المستودعات - لا يوجد حقل IsActive
        $warehouses = Warehouse::all();
        
        // حسابات الدفع - استبعد المجموعات
        $paymentAccounts = Account::whereIn('AccountType', ['Cashbox', 'Bank'])
            ->where('IsActive', 1)
            ->where(function ($q) {
                $q->whereNull('is_group')->orWhere('is_group', 0);
            })
            ->orderBy('AccountName')
            ->get();
        
        // الحساب الرئيسي (الأول في القائمة)
        $mainPaymentAccount = $paymentAccounts->first();
        
        return view('sales.index', compact('customers', 'currencies', 'warehouses', 'paymentAccounts', 'mainPaymentAccount'));
    }


    public function lookupItems(Request $request): JsonResponse
    {
        try {
            $q = $request->query('q', '');
            $warehouseId = $request->query('warehouse_id');

            $items = $this->saleService->lookupAvailableItems($q ?: null, $warehouseId ? (int)$warehouseId : null);

            return response()->json([
                'success' => true,
                'data' => $items->toArray(),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * البحث عن الأصناف (API Endpoint - قديم)
     */
    public function searchItems(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'search' => 'required|string|min:1',
                'warehouse_id' => 'required|integer',
            ]);

            $items = $this->saleService->searchItems($validated['search'], $validated['warehouse_id']);

            return response()->json([
                'success' => true,
                'data' => $items,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * إنشاء فاتورة مبيعات جديدة (API Endpoint)
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'customer_id' => 'required|integer',
                'warehouse_id' => 'required|integer',
                'currency_id' => 'required|integer',
                'payment_account_id' => 'required|integer',
                'transaction_date' => 'nullable|date',
                'paid_amount' => 'nullable|numeric|min:0',
                'discount_percent' => 'nullable|numeric|min:0|max:100',
                'notes' => 'nullable|string',
                'items' => 'required|array|min:1',
                'items.*.inventory_item_id' => 'required|integer',
                'items.*.weight' => 'required|numeric|min:0.01',
                'items.*.gold_price_per_gram' => 'required|numeric|min:0',
                'items.*.labor_cost' => 'nullable|numeric|min:0',
                'items.*.stone_price' => 'nullable|numeric|min:0',
            ]);

            $result = $this->saleService->createSale($validated);

            return response()->json($result, 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * العمليات الأخرى (للمستقبل)
     */
    public function create()
    {
        return view('sales.create');
    }

    public function edit(Sale $sale)
    {
        return view('sales.edit', ['sale' => $sale]);
    }

    public function show(Sale $sale)
    {
        return view('sales.show', ['sale' => $sale]);
    }
}
