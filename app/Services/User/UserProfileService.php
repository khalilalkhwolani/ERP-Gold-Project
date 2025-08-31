<?php

namespace App\Services\User;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserProfileService
{
    /**
     * تحديث الملف الشخصي
     */
    public function updateProfile(User $user, array $data): array
    {
        $allowedFields = ['FullName', 'Email'];
        $updateData = array_intersect_key($data, array_flip($allowedFields));

        if (empty($updateData)) {
            return ['success' => false, 'message' => 'لا توجد بيانات للتحديث'];
        }

        $user->update($updateData);
        
        return ['success' => true, 'user' => $user->fresh()];
    }

    /**
     * تغيير كلمة المرور
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): array
    {
        if (!Hash::check($currentPassword, $user->PasswordHash)) {
            return ['success' => false, 'message' => 'كلمة المرور الحالية غير صحيحة'];
        }

        $user->update(['PasswordHash' => Hash::make($newPassword)]);
        
        return ['success' => true, 'message' => 'تم تغيير كلمة المرور بنجاح'];
    }

    /**
     * الحصول على بيانات الملف الشخصي
     */
    public function getProfileData(User $user): array
    {
        return [
            'UserID' => $user->UserID,
            'UserName' => $user->UserName,
            'FullName' => $user->FullName,
            'Email' => $user->Email,
            'GroupID' => $user->GroupID,
            'IsActive' => $user->IsActive,
        ];
    }

    /**
     * تحديث آخر تسجيل دخول
     */
    public function updateLastLogin(User $user): void
    {
        $user->update(['LastLoginAt' => now()]);
    }

    /**
     * فحص قوة كلمة المرور
     */
    public function validatePasswordStrength(string $password): array
    {
        $errors = [];

        if (strlen($password) < 8) {
            $errors[] = 'كلمة المرور يجب أن تكون 8 أحرف على الأقل';
        }

        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'كلمة المرور يجب أن تحتوي على حرف كبير واحد على الأقل';
        }

        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'كلمة المرور يجب أن تحتوي على حرف صغير واحد على الأقل';
        }

        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'كلمة المرور يجب أن تحتوي على رقم واحد على الأقل';
        }

        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'كلمة المرور يجب أن تحتوي على رمز خاص واحد على الأقل';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
}