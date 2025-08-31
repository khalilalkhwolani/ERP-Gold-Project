<?php

namespace App\Services\Auth;

use App\Models\PersonalAccessToken;
use Illuminate\Support\Collection;

class TokenService
{
    /**
     * إنشاء رمز وصول شخصي جديد
     */
    public function createToken(int $userId, string $name, array $abilities = [], ?string $expiresAt = null): array
    {
        return PersonalAccessToken::createToken($userId, $name, $abilities, $expiresAt);
    }

    /**
     * الحصول على جميع رموز المستخدم
     */
    public function getUserTokens(int $userId): Collection
    {
        return PersonalAccessToken::where('user_id', $userId)
            ->select('id', 'name', 'abilities', 'last_used_at', 'expires_at', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * حذف رمز شخصي
     */
    public function deleteToken(int $userId, int $tokenId): array
    {
        $token = PersonalAccessToken::where('user_id', $userId)
            ->where('id', $tokenId)
            ->first();

        if (!$token) {
            return ['success' => false, 'message' => 'الرمز غير موجود'];
        }

        $token->delete();
        return ['success' => true];
    }

    /**
     * التحقق من صحة الرمز الشخصي
     */
    public function validateToken(string $plainTextToken): array
    {
        $token = PersonalAccessToken::findValidToken($plainTextToken);

        if (!$token) {
            return ['valid' => false, 'error' => 'token_not_found'];
        }

        $token->updateLastUsed();
        return ['valid' => true, 'token' => $token, 'user' => $token->user];
    }

    /**
     * تنظيف الرموز المنتهية الصلاحية
     */
    public function cleanExpiredTokens(): int
    {
        return PersonalAccessToken::where('expires_at', '<', now())->delete();
    }

    /**
     * تنظيف الرموز غير المستخدمة لفترة طويلة
     */
    public function cleanUnusedTokens(int $monthsOld = 6): int
    {
        return PersonalAccessToken::where('last_used_at', '<', now()->subMonths($monthsOld))
            ->orWhereNull('last_used_at')
            ->where('created_at', '<', now()->subMonths($monthsOld))
            ->delete();
    }

    /**
     * إحصائيات الرموز
     */
    public function getTokenStats(): array
    {
        $total = PersonalAccessToken::count();
        $active = PersonalAccessToken::where(function ($query) {
            $query->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
        })->count();
        $expired = $total - $active;
        $recentlyUsed = PersonalAccessToken::where('last_used_at', '>', now()->subDays(7))->count();

        return [
            'total' => $total,
            'active' => $active,
            'expired' => $expired,
            'recently_used' => $recentlyUsed
        ];
    }
}