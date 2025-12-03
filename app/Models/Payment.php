<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class Payment extends Model
{
    use HasFactory;

    protected $table = 'payments';
    protected $primaryKey = 'PaymentID';
    public $timestamps = false;

    protected $fillable = [
        'PaymentNumber',
        'TransactionID',
        'FromAccountID',
        'ToAccountID',
        'PaymentDate',
        'Amount',
        'CurrencyID',
        'Description',
        'UserID',
    ];

    protected $casts = [
        'PaymentDate' => 'datetime',
        'Amount' => 'decimal:2',
    ];

    // Accessors to expose snake_case names used in views
    public function getPaymentNumberAttribute(): ?string
    {
        return $this->attributes['payment_number']
            ?? $this->attributes['PaymentNumber']
            ?? null;
    }

    public function getPaymentDateAttribute($value)
    {
        // Normalize to Carbon regardless of column case
        $date = $this->attributes['payment_date']
            ?? $this->attributes['PaymentDate']
            ?? $value;
        return $date ? \Illuminate\Support\Carbon::parse($date) : null;
    }

    public function getAmountAttribute($value)
    {
        return $this->attributes['amount']
            ?? $this->attributes['Amount']
            ?? $value;
    }

    public function getDescriptionAttribute($value)
    {
        return $this->attributes['description']
            ?? $this->attributes['Description']
            ?? $value;
    }

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'FromAccountID', 'AccountID');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'ToAccountID', 'AccountID');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'CurrencyID', 'CurrencyID');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'UserID', 'UserID');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'TransactionID', 'TransactionID');
    }

    // ----- Computed attributes for operation type -----
    public function getTypeKeyAttribute(): string
    {
        $fromType = $this->fromAccount->AccountType ?? null;
        $toType   = $this->toAccount->AccountType ?? null;

        $isCashOrBank = fn($t) => in_array($t, ['Cashbox', 'Bank'], true);

        if ($isCashOrBank($fromType) && $isCashOrBank($toType)) {
            return 'transfer'; // تحويل داخلي
        }
        if ($fromType === 'Customer' && $isCashOrBank($toType)) {
            return 'receipt'; // سند قبض
        }
        if ($isCashOrBank($fromType) && in_array($toType, ['Supplier', 'Employee', 'Expenses'], true)) {
            return 'disbursement'; // سند صرف
        }
        return 'journal'; // قيد عام / غير مصنّف
    }

    public function getTypeLabelAttribute(): string
    {
        return [
            'receipt' => 'سند قبض',
            'disbursement' => 'سند صرف',
            'transfer' => 'تحويل داخلي',
            'journal' => 'قيد',
        ][$this->type_key] ?? 'قيد';
    }

    public function getTypeBadgeClassAttribute(): string
    {
        return [
            'receipt' => 'success',
            'disbursement' => 'warning',
            'transfer' => 'primary',
            'journal' => 'secondary',
        ][$this->type_key] ?? 'secondary';
    }

    public function getTypeIconAttribute(): string
    {
        return [
            'receipt' => 'fas fa-hand-holding-usd',
            'disbursement' => 'fas fa-cash-register',
            'transfer' => 'fas fa-exchange-alt',
            'journal' => 'fas fa-book',
        ][$this->type_key] ?? 'fas fa-book';
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * فلترة سندات القبض فقط
     */
    public function scopeReceipts($query)
    {
        return $query->whereHas('toAccount', function ($q) {
            $q->whereIn('AccountType', ['Cashbox', 'Bank']);
        });
    }

    /**
     * فلترة سندات الصرف فقط
     */
    public function scopePayments($query)
    {
        return $query->whereHas('fromAccount', function ($q) {
            $q->whereIn('AccountType', ['Cashbox', 'Bank']);
        });
    }

    /**
     * فلترة حسب نطاق تاريخي
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('PaymentDate', [$startDate, $endDate]);
    }

    /**
     * فلترة حسب المستخدم
     */
    public function scopeByUser($query, $userId)
    {
        return $query->where('UserID', $userId);
    }

    /**
     * البحث في النصوص
     */
    public function scopeSearch($query, $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('PaymentNumber', 'like', "%{$term}%")
              ->orWhere('Description', 'like', "%{$term}%")
              ->orWhereHas('fromAccount', function ($sq) use ($term) {
                  $sq->where('AccountName', 'like', "%{$term}%");
              })
              ->orWhereHas('toAccount', function ($sq) use ($term) {
                  $sq->where('AccountName', 'like', "%{$term}%");
              });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */

    /**
     * توليد رقم سند جديد
     */
    public static function generatePaymentNumber(string $type = 'RV'): string
    {
        $year = date('Y');
        $prefix = $type . '-' . $year . '-';

        $lastPayment = static::where('PaymentNumber', 'like', $prefix . '%')
            ->orderBy('PaymentNumber', 'desc')
            ->first();

        if ($lastPayment) {
            $lastNumber = (int) substr($lastPayment->PaymentNumber, strlen($prefix));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * التحقق من صحة البيانات
     */
    public function validatePayment(): array
    {
        $errors = [];

        // التحقق من الحسابات
        if (!$this->fromAccount) {
            $errors[] = 'الحساب المُرسِل غير موجود';
        }

        if (!$this->toAccount) {
            $errors[] = 'الحساب المُستقبِل غير موجود';
        }

        // التحقق من المبلغ
        if ($this->Amount <= 0) {
            $errors[] = 'المبلغ يجب أن يكون أكبر من صفر';
        }

        // التحقق من العملة
        if (!$this->currency) {
            $errors[] = 'العملة غير موجودة';
        }

        return $errors;
    }
}