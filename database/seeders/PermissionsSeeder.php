<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            // لوحة التحكم
            ['PermissionName' => 'View_Dashboard', 'Description' => 'عرض لوحة التحكم'],
            
            // المبيعات والمعاملات
            ['PermissionName' => 'Access_Transactions', 'Description' => 'الوصول للمعاملات'],
            ['PermissionName' => 'Create_Sale_Invoice', 'Description' => 'إنشاء فاتورة بيع'],
            ['PermissionName' => 'Create_Purchase_Invoice', 'Description' => 'إنشاء فاتورة شراء'],
            ['PermissionName' => 'Transactions_Create', 'Description' => 'تسجيل معاملة جديدة'],
            ['PermissionName' => 'Transactions_Delete', 'Description' => 'حذف معاملة'],
            
            // المدفوعات
            ['PermissionName' => 'Receive_Payments', 'Description' => 'استلام الدفعات'],
            ['PermissionName' => 'Payments_Create', 'Description' => 'إنشاء دفعة جديدة'],
            ['PermissionName' => 'Payments_Delete', 'Description' => 'حذف دفعة'],
            
            // المخزون والمنتجات
            ['PermissionName' => 'Manage_Products', 'Description' => 'إدارة المنتجات'],
            ['PermissionName' => 'Manage_Inventory', 'Description' => 'إدارة المخزون'],
            ['PermissionName' => 'Inventory_Create', 'Description' => 'إضافة منتج للمخزون'],
            ['PermissionName' => 'Inventory_Edit', 'Description' => 'تعديل منتج في المخزون'],
            ['PermissionName' => 'Inventory_Delete', 'Description' => 'حذف منتج من المخزون'],
            
            // الحسابات
            ['PermissionName' => 'Manage_Accounts', 'Description' => 'إدارة الحسابات'],
            ['PermissionName' => 'Accounts_Create', 'Description' => 'إنشاء حساب جديد'],
            ['PermissionName' => 'Accounts_Edit', 'Description' => 'تعديل حساب'],
            ['PermissionName' => 'Accounts_Delete', 'Description' => 'حذف حساب'],
            
            // التقارير
            ['PermissionName' => 'View_Financial_Reports', 'Description' => 'عرض التقارير المالية'],
            
            // الإعدادات والإدارة
            ['PermissionName' => 'Manage_Users', 'Description' => 'إدارة المستخدمين'],
            ['PermissionName' => 'Manage_Settings', 'Description' => 'إدارة إعدادات النظام'],
            
            // إدارة المستخدمين
            ['PermissionName' => 'Users_Create', 'Description' => 'إضافة مستخدم جديد'],
            ['PermissionName' => 'Users_Edit', 'Description' => 'تعديل مستخدم'],
            ['PermissionName' => 'Users_Delete', 'Description' => 'حذف مستخدم'],
            
            // إدارة الأدوار
            ['PermissionName' => 'Roles_Create', 'Description' => 'إنشاء مجموعة جديدة'],
            ['PermissionName' => 'Roles_Edit', 'Description' => 'تعديل مجموعة'],
            ['PermissionName' => 'Roles_Delete', 'Description' => 'حذف مجموعة'],
            
            // إدارة العملات
            ['PermissionName' => 'Currencies_Create', 'Description' => 'إضافة عملة جديدة'],
            ['PermissionName' => 'Currencies_Edit', 'Description' => 'تعديل عملة'],
            ['PermissionName' => 'Currencies_Delete', 'Description' => 'حذف عملة'],
            
            // إدارة التصنيفات
            ['PermissionName' => 'Categories_Create', 'Description' => 'إضافة تصنيف جديد'],
            ['PermissionName' => 'Categories_Edit', 'Description' => 'تعديل تصنيف'],
            ['PermissionName' => 'Categories_Delete', 'Description' => 'حذف تصنيف'],

            // أسعار الذهب
            ['PermissionName' => 'manage_gold_prices', 'Description' => 'إدارة أسعار الذهب اليومية'],
        ];

        foreach ($permissions as $permission) {
            \DB::table('permissions')->updateOrInsert(
                ['PermissionName' => $permission['PermissionName']],
                $permission
            );
        }
    }
}
