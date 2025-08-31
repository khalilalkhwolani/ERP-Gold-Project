<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class PersonalAccessToken extends Model
{
    protected $fillable = [
        'user_id', 'name', 'token', 'abilities', 'last_used_at', 'expires_at'
    ];

    protected $casts = [
        'abilities' => 'array',
        'last_used_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * إنشاء رمز وصول شخصي جديد
     */
    public static function createToken($userId, $name, $abilities = [], $expiresAt = null)
    {
        $plainTextToken = Str::random(40);
        $hashedToken = hash('sha256', $plainTextToken);

        $token = static::create([
            'user_id' => $userId,
            'name' => $name,
            'token' => $hashedToken,
            'abilities' => $abilities,
            'expires_at' => $expiresAt,
        ]);

        return [
            'token' => $token,
            'plainTextToken' => $plainTextToken
        ];
    }

    /**
     * البحث عن رمز صالح
     */
    public static function findValidToken($plainTextToken)
    {
        $hashedToken = hash('sha256', $plainTextToken);
        
        return static::where('token', $hashedToken)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', now());
            })
            ->first();
    }

    /**
     * تحديث آخر استخدام
     */
    public function updateLastUsed()
    {
        $this->update(['last_used_at' => now()]);
    }

    /**
     * فحص الصلاحيات
     */
    public function can($ability)
    {
        return in_array('*', $this->abilities) || in_array($ability, $this->abilities);
    }

    /**
     * علاقة المستخدم
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'UserID');
    }
}