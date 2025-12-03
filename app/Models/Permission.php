<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Permission extends Model
{
    use HasFactory;

    protected $table = 'permissions';
    protected $primaryKey = 'PermissionID';
    public $timestamps = false;

    protected $fillable = [
        'PermissionName',
        'Description',
    ];

    // Expose Arabic label as an appended attribute
    protected $appends = ['label_ar'];

    // Map of English keys to Arabic labels
    public static function arabicMap(): array
    {
        return [
            'Manage_Products'         => 'إدارة المنتجات',
            'Manage_Inventory'        => 'إدارة المخزون',
            'Manage_Accounts'         => 'إدارة الحسابات',
            'Create_Sale_Invoice'     => 'إنشاء فاتورة بيع',
            'Create_Purchase_Invoice' => 'إنشاء فاتورة شراء',
            'View_Financial_Reports'  => 'عرض التقارير المالية',
            'View_Dashboard'          => 'عرض لوحة التحكم',
            'Receive_Payments'        => 'استلام الدفعات',
            'Manage_Users'            => 'إدارة المستخدمين',
            'Manage_Settings'         => 'إدارة الإعدادات',
            // Per-section CRUD
            'Inventory_Create'        => 'إضافة منتج (المخزون)',
            'Inventory_Edit'          => 'تعديل منتج (المخزون)',
            'Inventory_Delete'        => 'حذف منتج (المخزون)',

            'Transactions_Create'     => 'تسجيل معاملة (المبيعات)',
            'Transactions_Delete'     => 'حذف معاملة (المبيعات)',

            'Payments_Create'         => 'إنشاء دفعة (المدفوعات)',
            'Payments_Delete'         => 'حذف دفعة (المدفوعات)',

            // Settings scopes
            'Users_Create'            => 'إضافة مستخدم',
            'Users_Edit'              => 'تعديل مستخدم',
            'Users_Delete'            => 'حذف مستخدم',

            'Roles_Create'            => 'إضافة مجموعة',
            'Roles_Edit'              => 'تعديل مجموعة',
            'Roles_Delete'            => 'حذف مجموعة',

            'Currencies_Create'       => 'إضافة عملة',
            'Currencies_Edit'         => 'تعديل عملة',
            'Currencies_Delete'       => 'حذف عملة',

            'Categories_Create'       => 'إضافة تصنيف',
            'Categories_Edit'         => 'تعديل تصنيف',
            'Categories_Delete'       => 'حذف تصنيف',

            // Gold prices
            'manage_gold_prices'      => 'إدارة أسعار الذهب اليومية',

            // تقارير مالية تفصيلية
            'View_Income_Statement'   => 'عرض قائمة الدخل',
            'View_Trial_Balance'      => 'عرض ميزان المراجعة',
            'View_Accounts_Summary'   => 'عرض قائمة الحسابات',
            'View_Account_Statement'  => 'عرض كشف الحساب',

            // تقارير المخزون
            'View_Inventory_Stock'    => 'عرض أرصدة المخزون',
            'View_Inventory_Movement' => 'عرض حركة المخزون',

            // تقارير المبيعات والأرباح
            'View_Sales_Report'       => 'عرض تقرير المبيعات',
            'View_Sales_By_Product'   => 'عرض المبيعات حسب المنتج',
            'View_Sales_By_Customer'  => 'عرض المبيعات حسب العميل',
            'View_Sales_Profit'       => 'عرض تقرير المبيعات والأرباح',
        ];
    }

    // Accessor: $permission->label_ar
    public function getLabelArAttribute(): string
    {
        $key = $this->PermissionName ?? '';
        return static::arabicMap()[$key] ?? ($this->Description ?: $key);
    }
}