<?php

namespace App\Http\Controllers\Reports\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait ReportsHelperTrait
{
    /**
     * جلب جميع الفلاتر المشتركة للتقارير
     * 
     * @return array
     */
    protected function getReportFilters()
    {
        return [
            'warehouses' => $this->getWarehouses(),
            'product_types' => $this->getProductTypes(),
            'purities' => $this->getPurities(),
            'users' => $this->getUsers(),
            'customers' => $this->getCustomers(),
            'currencies' => $this->getCurrencies(),
        ];
    }

    /**
     * جلب قائمة المستودعات
     */
    protected function getWarehouses()
    {
        return DB::table('warehouses')
            ->select('WarehouseID as id', 'WarehouseName as name')
            ->orderBy('WarehouseName')
            ->get();
    }

    /**
     * جلب قائمة أنواع المنتجات
     */
    protected function getProductTypes()
    {
        return DB::table('categories')
            ->where('CategoryType', 'ProductType')
            ->select('CategoryID as id', 'CategoryName as name')
            ->orderBy('CategoryName')
            ->get();
    }

    /**
     * جلب قائمة العيارات (Purity)
     */
    protected function getPurities()
    {
        return DB::table('categories')
            ->where('CategoryType', 'Purity')
            ->select('CategoryID as id', 'CategoryName as name')
            ->orderBy('CategoryName')
            ->get();
    }

    /**
     * جلب قائمة المستخدمين
     */
    protected function getUsers()
    {
        return DB::table('users')
            ->select('UserID as id', 'FullName as name')
            ->orderBy('FullName')
            ->get();
    }

    /**
     * جلب قائمة العملاء
     */
    protected function getCustomers()
    {
        return DB::table('accounts')
            ->where('AccountType', 'Customer')
            ->select('AccountID as id', 'AccountName as name')
            ->orderBy('AccountName')
            ->get();
    }

    /**
     * جلب قائمة العملات النشطة
     */
    protected function getCurrencies()
    {
        return DB::table('currencies')
            ->where('IsActive', 1)
            ->select('CurrencyID as id', 'CurrencyCode as code', 'CurrencyName as name')
            ->orderBy('CurrencyName')
            ->get();
    }

    /**
     * التحقق من وجود جدول معين
     */
    protected function hasTable(string $table): bool
    {
        return Schema::hasTable($table);
    }

    /**
     * التحقق من وجود عمود معين في جدول
     */
    protected function hasColumn(string $table, string $column): bool
    {
        return Schema::hasColumn($table, $column);
    }
}
