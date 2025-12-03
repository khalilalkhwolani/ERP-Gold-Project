<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany as HasManyRelation;
use Illuminate\Support\Facades\Schema;

class Account extends Model
{
    use HasFactory;

    protected $table = 'accounts';
    protected $primaryKey = 'AccountID';
    public $timestamps = false; // جدول accounts لا يحتوي على طوابع زمنية

    // السماح بالتعبئة الجماعية لكلٍ من الأسماء الحديثة والقديمة
    protected $fillable = [
        // legacy
        'AccountName', 'AccountType', 'IsActive', 'PhoneNumber', 'Address', 'Notes',
        // modern (mapped via accessors)
        'name', 'account_type', 'is_active', 'phone_number', 'address', 'notes',
        // grouping flag
        'is_group',
        // hierarchy using parent ID
        'ParentAccountID',
    ];

    protected $casts = [
        'IsActive' => 'boolean',
        'is_active' => 'boolean',
        'is_group' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Accessors & Mutators (المترجمات)
    |--------------------------------------------------------------------------
    | هذا القسم يترجم بين أسماء الحقول الحديثة (المستخدمة في الواجهات)
    | وأسماء الأعمدة القديمة (الموجودة في قاعدة البيانات).
    */

    // 'id' -> 'AccountID' (للقراءة فقط)
    protected function id(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['AccountID'] ?? null,
        );
    }

    // 'name' <-> 'AccountName'
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['AccountName'] ?? null,
            set: fn ($value) => ['AccountName' => $value],
        );
    }

    // 'account_type' <-> 'AccountType'
    protected function accountType(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['AccountType'] ?? null,
            set: fn ($value) => ['AccountType' => $value],
        );
    }

    // Identifier was removed from DB; keep accessor returning null for backward-compat fields in views/controllers if any remain temporarily
    protected function identifier(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => null,
            set: fn ($value) => [],
        );
    }

    // 'is_active' <-> 'IsActive'
    protected function isActive(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => (bool)($attributes['IsActive'] ?? false),
            set: fn ($value) => ['IsActive' => (bool)$value],
        );
    }

    // 'phone_number' <-> 'PhoneNumber'
    protected function phoneNumber(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['PhoneNumber'] ?? null,
            set: fn ($value) => ['PhoneNumber' => $value],
        );
    }

    // 'address' <-> 'Address'
    protected function address(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['Address'] ?? null,
            set: fn ($value) => ['Address' => $value],
        );
    }

    // 'notes' <-> 'Notes'
    protected function notes(): Attribute
    {
        return Attribute::make(
            get: fn ($value, $attributes) => $attributes['Notes'] ?? null,
            set: fn ($value) => ['Notes' => $value],
        );
    }

    // Scope: only active accounts (handles legacy/new column names)
    public function scopeActive($query)
    {
        $hasPascal = Schema::hasColumn('accounts','IsActive');
        $hasSnake  = Schema::hasColumn('accounts','is_active');
        if ($hasPascal) {
            return $query->where('IsActive', 1);
        }
        if ($hasSnake) {
            return $query->where('is_active', 1);
        }
        return $query; // no-op if neither column exists
    }

    private static $typeTranslations = [
        'Asset'      => 'أصل',
        'Liability'  => 'خصم',
        'Equity'     => 'حقوق ملكية',
        'Revenue'    => 'إيراد',
        'Expense'    => 'مصروف',
        'Cashbox'    => 'صندوق',
        'Bank'       => 'بنك',
        'Customer'   => 'عميل',
        'Supplier'   => 'مورد',
        'Vendor'     => 'بائع',
    ];

    public static function getTypeTranslation(?string $type): string
    {
        return self::$typeTranslations[$type] ?? (string)($type ?? '');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::getTypeTranslation($this->account_type);
    }

    /**
     * علاقة الحساب مع أرصدته.
     */
    public function balances(): HasMany
    {
        return $this->hasMany(AccountBalance::class, 'AccountID', 'AccountID');
    }

    // Parent account (hierarchy via ParentAccountID)
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'ParentAccountID', 'AccountID');
    }

    // Children accounts
    public function children(): HasManyRelation
    {
        return $this->hasMany(Account::class, 'ParentAccountID', 'AccountID');
    }
    
    /**
     * علاقة الحساب مع العملات من خلال جدول الأرصدة.
     */
    public function currencies()
    {
        return $this->belongsToMany(Currency::class, 'account_balances', 'AccountID', 'CurrencyID')
                    ->withPivot('CurrentBalance');
    }
}
