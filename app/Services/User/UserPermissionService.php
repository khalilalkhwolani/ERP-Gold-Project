<?php

namespace App\Services\User;

use App\Models\User;

class UserPermissionService
{
    /**
     * فحص صلاحية المستخدم
     */
    public function hasPermission(User $user, string $permission): bool
    {
        // فحص صلاحيات المجموعة
        if ($user->GroupID) {
            // هنا يمكن إضافة منطق فحص الصلاحيات من جدول المجموعات
            // حالياً نفترض أن GroupID = 1 هو المدير
            if ($user->GroupID === 1) {
                return true; // المدير له جميع الصلاحيات
            }
        }

        return false;
    }

    /**
     * الحصول على جميع صلاحيات المستخدم
     */
    public function getUserPermissions(User $user): array
    {
        if ($user->GroupID === 1) {
            return [
                'admin.all',
                'users.create',
                'users.read',
                'users.update',
                'users.delete',
                // 'transactions.create',
                // 'transactions.read',
                // 'transactions.update',
                // 'transactions.delete',
                // 'payments.create',
                // 'payments.read',
                // 'payments.update',
                // 'payments.delete',
                'accounts.create',
                'accounts.read',
                'accounts.update',
                'accounts.delete',
                'settings.access',
                'reports.generate'
            ];
        }

        // صلاحيات المستخدم العادي
        return [
            'transactions.read',
            'payments.read',
            'accounts.read'
        ];
    }

    /**
     * فحص صلاحيات متعددة
     */
    public function hasAnyPermission(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * فحص جميع الصلاحيات
     */
    public function hasAllPermissions(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($user, $permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * فحص إذا كان المستخدم مدير
     */
    public function isAdmin(User $user): bool
    {
        return $user->GroupID === 1 || $this->hasPermission($user, 'admin.all');
    }

    /**
     * فحص إذا كان المستخدم يستطيع الوصول لقسم معين
     */
    public function canAccessSection(User $user, string $section): bool
    {
        $sectionPermissions = [
            'dashboard' => ['dashboard.access'],
            'users' => ['users.read', 'admin.all'],
            // 'transactions' => ['transactions.read'],
            // 'payments' => ['payments.read'],
            'accounts' => ['accounts.read'],
            'settings' => ['settings.access', 'admin.all'],
            'reports' => ['reports.generate', 'admin.all']
        ];

        if (!isset($sectionPermissions[$section])) {
            return false;
        }

        return $this->hasAnyPermission($user, $sectionPermissions[$section]);
    }

    /**
     * الحصول على الأقسام المتاحة للمستخدم
     */
    public function getAvailableSections(User $user): array
    {
        $sections = ['dashboard', 'users', 'transactions', 'payments', 'accounts', 'settings', 'reports'];
        $availableSections = [];

        foreach ($sections as $section) {
            if ($this->canAccessSection($user, $section)) {
                $availableSections[] = $section;
            }
        }

        return $availableSections;
    }
}