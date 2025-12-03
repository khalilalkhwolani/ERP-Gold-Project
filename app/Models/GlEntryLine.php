<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GLEntryLine extends Model
{
    use HasFactory;

    protected $table = 'gl_entry_lines';

    protected $fillable = [
        'entry_id',
        'account_id',
        'line_no',
        'debit',
        'credit',
        'memo',
    ];

    protected $casts = [
        'debit' => 'decimal:4',
        'credit' => 'decimal:4',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $attributes = [
        'debit' => 0.0000,
        'credit' => 0.0000,
    ];

    /*
    |--------------------------------------------------------------------------
    | العلاقات (Relationships)
    |--------------------------------------------------------------------------
    */

    /**
     * القيد الرئيسي
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(GLEntry::class, 'entry_id');
    }

    /**
     * الحساب
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'AccountID');
    }

    /*
    |--------------------------------------------------------------------------
    | الخصائص المحسوبة (Accessors)
    |--------------------------------------------------------------------------
    */

    /**
     * الحصول على المبلغ (مدين أو دائن)
     */
    public function getAmountAttribute(): float
    {
        return $this->debit > 0 ? $this->debit : $this->credit;
    }

    /**
     * الحصول على نوع السطر (مدين أو دائن)
     */
    public function getTypeAttribute(): string
    {
        return $this->debit > 0 ? 'debit' : 'credit';
    }

    /**
     * التحقق من كون السطر مدين
     */
    public function getIsDebitAttribute(): bool
    {
        return $this->debit > 0;
    }

    /**
     * التحقق من كون السطر دائن
     */
    public function getIsCreditAttribute(): bool
    {
        return $this->credit > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | الاستعلامات (Scopes)
    |--------------------------------------------------------------------------
    */

    /**
     * السطور المدينة
     */
    public function scopeDebits($query)
    {
        return $query->where('debit', '>', 0);
    }

    /**
     * السطور الدائنة
     */
    public function scopeCredits($query)
    {
        return $query->where('credit', '>', 0);
    }

    /**
     * سطور حساب معين
     */
    public function scopeForAccount($query, int $accountId)
    {
        return $query->where('account_id', $accountId);
    }

    /**
     * سطور قيد معين
     */
    public function scopeForEntry($query, int $entryId)
    {
        return $query->where('entry_id', $entryId);
    }

    /*
    |--------------------------------------------------------------------------
    | دوال العمليات (Operations)
    |--------------------------------------------------------------------------
    */

    /**
     * تحديث المبلغ كمدين
     */
    public function setAsDebit(float $amount): self
    {
        $this->debit = $amount;
        $this->credit = 0;
        return $this;
    }

    /**
     * تحديث المبلغ كدائن
     */
    public function setAsCredit(float $amount): self
    {
        $this->credit = $amount;
        $this->debit = 0;
        return $this;
    }

    /**
     * عكس السطر (تحويل مدين إلى دائن والعكس)
     */
    public function reverse(): self
    {
        $tempDebit = $this->debit;
        $this->debit = $this->credit;
        $this->credit = $tempDebit;
        return $this;
    }
}