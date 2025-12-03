<?php

namespace App\Http\Controllers\Api\Lookups;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class LookupController extends Controller
{
    public function currencies()
    {
        // Unified via helper to keep ordering and fields consistent
        $currencies = fetch_currencies();
        return response()->json($currencies);
    }

    public function warehouses()
    {
        // Include IsDefault so the UI can auto-select the default warehouse
        $warehouses = DB::table('warehouses')->orderByDesc('IsDefault')->orderBy('WarehouseName')->get(['WarehouseID', 'WarehouseName', 'IsDefault']);
        return response()->json($warehouses);
    }
    public function cashAccounts()
    {
        // Unified via helper: active, non-group Cashbox/Bank
        $accounts = fetch_cash_accounts();
        return response()->json($accounts);
    }

    public function accounts()
    {
        // Get all active accounts for general use
        $accounts = DB::table('accounts')
            ->where('IsActive', 1)
            ->where('is_group', 0)
            ->orderBy('AccountName')
            ->get(['AccountID', 'AccountName', 'AccountType']);

        return response()->json($accounts);
    }

    public function suppliers()
    {
        $suppliers = DB::table('accounts')
            ->where('AccountType', 'Supplier')
            ->where('IsActive', 1)
            ->where('is_group', 0)
            ->orderBy('AccountName')
            ->get(['AccountID', 'AccountName']);

        return response()->json($suppliers);
    }
 
    public function customers()
    {
        $customers = DB::table('accounts')
            ->where('AccountType', 'Customer')
            ->where('IsActive', 1)
            ->where('is_group', 0)
            ->orderBy('AccountName')
            ->get(['AccountID', 'AccountName']);

        return response()->json($customers);
    }
 
    public function products()
    {
        $products = DB::table('products')
            ->join('categories as type_cat', 'products.ProductTypeID', '=', 'type_cat.CategoryID')
            ->join('categories as purity_cat', 'products.PurityID', '=', 'purity_cat.CategoryID')
            ->where('products.IsActive', 1)
            ->orderBy('products.ProductName')
            ->get([
                'products.ProductID',
                'products.ProductName',
                'type_cat.CategoryName as ProductType',
                'purity_cat.CategoryName as Purity',
                'products.DefaultLaborCost'
            ])
            ->map(function($product) {
                $product->display_name = $product->ProductName . ' ' . $product->Purity;
                return $product;
            });

        return response()->json($products);
    }

    public function categories()
    {
        $categories = DB::table('categories')
            ->orderBy('CategoryName')
            ->get(['CategoryID', 'CategoryName', 'CategoryType', 'BuyPricePerGram', 'SellPricePerGram']);

        return response()->json($categories);
    }

    public function goldPrices()
    {
        $prices = DB::table('gold_prices')
            ->where('price_date', '=', DB::raw('CURRENT_DATE'))
            ->orWhere('price_date', '=', DB::raw('(SELECT MAX(price_date) FROM gold_prices)'))
            ->orderByDesc('price_date')
            ->get(['id', 'category_id', 'buy_price_per_gram', 'sell_price_per_gram', 'price_date']);

        return response()->json($prices);
    }

    public function defaultCashAccount()
    {
        $account = DB::table('accounts')
            ->where('AccountID', 562)
            ->first(['AccountID', 'AccountName']);

        return response()->json($account);
    }
}
