<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    // Map to existing MySQL table and keys (lowercase per DB script)
    protected $table = 'users';
    protected $primaryKey = 'UserID';
    public $timestamps = false; // Table has no created_at/updated_at

    protected $fillable = [
        'FullName',
        'UserName',
        'Email',
        'PasswordHash',
        'GroupID',
        'IsActive',
    ];

    protected $hidden = [
        'PasswordHash',
    ];

    // Accessor to keep using $user->name in views
    public function getNameAttribute(): ?string
    {
        return $this->attributes['FullName'] ?? null;
    }

    /**
     * Authentication: return the password column value.
     */
    public function getAuthPassword()
    {
        return $this->PasswordHash;
    }

    // JWTSubject
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'uid' => $this->UserID,
            'username' => $this->UserName,
        ];
    }
    protected $casts = [
        'IsActive' => 'bool',
    ];

    public function isActive(): bool
    {
        return (bool) $this->IsActive;
    }


    // Relationships
    public function personalAccessTokens()
    {
        return $this->hasMany(PersonalAccessToken::class, 'user_id', 'UserID');
    }

    /**
     * Super admin check (IDs from .env SUPER_ADMIN_IDS=1,2,...; default 1)
     */
    public function isSuperAdmin(): bool
    {
        $ids = collect(explode(',', env('SUPER_ADMIN_IDS', '1')))
            ->map(fn($v) => (int) trim($v))
            ->filter(fn($v) => $v > 0)
            ->values()
            ->all();
        return in_array((int) $this->UserID, $ids, true);
    }

    /**
     * Check if the user's group has a given permission name.
     */
    public function hasPermission(string $name): bool
    {
        // Super admin bypasses all permissions
        if ($this->isSuperAdmin()) {
            return true;
        }

        $groupId = $this->GroupID ?? null;
        if (!$groupId)
            return false;

        return DB::table('grouppermissions as gp')
            ->join('permissions as p', 'p.PermissionID', '=', 'gp.PermissionID')
            ->where('gp.GroupID', $groupId)
            ->where('p.PermissionName', $name)
            ->exists();
    }
}
