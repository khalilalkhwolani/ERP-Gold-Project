<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenExpiredException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenInvalidException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;

class AuthService
{
    /**
     * مصادقة المستخدم
     */
    public function authenticate(array $credentials): array
    {
        $user = User::where('UserName', $credentials['username'])->first();

        if (!$user) {
            return ['success' => false, 'message' => 'بيانات الدخول غير صحيحة'];
        }

        if (!Hash::check($credentials['password'], $user->PasswordHash)) {
            return ['success' => false, 'message' => 'بيانات الدخول غير صحيحة'];
        }

        if (!$user->IsActive) {
            return ['success' => false, 'message' => 'المستخدم غير فعّال'];
        }

        $token = JWTAuth::fromUser($user, [
            'uid' => $user->UserID,
            'username' => $user->UserName,
        ]);

        return ['success' => true, 'token' => $token];
    }

    /**
     * تسجيل الخروج
     */
    public function logout(): void
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
        } catch (JWTException $e) {
            // Token already invalid or not found
        }
    }

    /**
     * تجديد الرمز
     */
    public function refresh(): array
    {
        try {
            $newToken = JWTAuth::refresh();
            return ['success' => true, 'token' => $newToken];
        } catch (TokenExpiredException $e) {
            return ['success' => false, 'message' => 'انتهت صلاحية الرمز ولا يمكن تجديده'];
        } catch (TokenInvalidException $e) {
            return ['success' => false, 'message' => 'الرمز غير صالح'];
        } catch (JWTException $e) {
            return ['success' => false, 'message' => 'خطأ في تجديد الرمز'];
        }
    }

    /**
     * الحصول على المستخدم الحالي
     */
    public function getCurrentUser(): ?User
    {
        try {
            return JWTAuth::user();
        } catch (JWTException $e) {
            return null;
        }
    }

    /**
     * التحقق من صحة الرمز
     */
    public function validateToken(string $token): array
    {
        try {
            $user = JWTAuth::setToken($token)->authenticate();
            return ['valid' => true, 'user' => $user];
        } catch (TokenExpiredException $e) {
            return ['valid' => false, 'error' => 'token_expired'];
        } catch (TokenInvalidException $e) {
            return ['valid' => false, 'error' => 'token_invalid'];
        } catch (JWTException $e) {
            return ['valid' => false, 'error' => 'token_error'];
        }
    }
}