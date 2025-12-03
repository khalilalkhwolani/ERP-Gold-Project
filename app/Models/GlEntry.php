<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use App\Services\Accounting\AccountBalanceService;
use Carbon\Carbon;

class GLEntry extends Model
{
    use HasFactory;

    protected $table = 'gl_entries';

    protected $fillable = [
        'entry_no',
        'entry_date',
        'description',
        'currency_id',
        'total_debit',
        'total_credit',
        'status',
        'posted_at',
        'created_by',
        'source_type',
        'source_id',
    ];

    protected $casts = [
        'entry_date' => 'date',
        'total_debit' => 'decimal:4',
        'total_credit' => 'decimal:4',
        'posted_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'draft',
        'total_debit' => 0.0000,
        'total_credit' => 0.0000,
    ];

    /*
    |--------------------------------------------------------------------------
    | العلاقات (Relationships)
    |--------------------------------------------------------------------------
    */

    /**
     * سطور القيد
     */
    public function lines(): HasMany
    {
        return $this->hasMany(GLEntryLine::class, 'entry_id')->orderBy('line_no');
    }

    /**
     * العملة
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id', 'CurrencyID');
    }

    /**
     * المستخدم المنشئ
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'UserID');
    }

    /*
    |--------------------------------------------------------------------------
    | الخصائص المحسوبة (Accessors)
    |--------------------------------------------------------------------------
    */

    /**
     * التحقق من توازن القيد
     */
    public function getIsBalancedAttribute(): bool
    {
        return abs($this->total_debit - $this->total_credit) < 0.01;
    }

    /**
     * الحصول على نوع السند
     */
    public function getVoucherTypeAttribute(): ?string
    {
        if ($this->source_type === 'receipt_voucher') {
            return 'receipt';
        } elseif ($this->source_type === 'payment_voucher') {
            return 'payment';
        }
        return null;
    }

    /**
     * الحصول على رقم السند
     */
    public function getVoucherNumberAttribute(): string
    {
        return $this->entry_no;
    }

    /**
     * التحقق من توازن القيد (الطريقة القديمة للتوافق)
     */
    public function isBalanced(): bool
    {
        return $this->is_balanced;
    }

    /*
    |--------------------------------------------------------------------------
    | الدوال الثابتة (Static Methods)
    |--------------------------------------------------------------------------
    */

    /**
     * توليد رقم قيد جديد
     */
    public static function generateEntryNumber(string $type = 'receipt'): string
    {
        $prefix = match($type) {
            'receipt' => 'RV',
            'payment' => 'PV',
            'transfer' => 'TV',
            'inventory' => 'IV',
            default => 'JE'
        };
        $date = Carbon::now()->format('Ymd');

        // البحث عن آخر رقم في نفس اليوم
        $lastEntry = static::where('entry_no', 'like', "{$prefix}-{$date}-%")
            ->orderByDesc('entry_no')
            ->first();

        if ($lastEntry) {
            // استخراج الرقم التسلسلي من آخر قيد
            $parts = explode('-', $lastEntry->entry_no);
            $lastSequence = (int) end($parts);
            $newSequence = $lastSequence + 1;
        } else {
            $newSequence = 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $date, $newSequence);
    }

    /**
     * إنشاء قيد سند قبض
     */
    public static function createReceiptEntry(array $data): self
    {
        $entry = new static([
            'entry_no' => static::generateEntryNumber('receipt'),
            'entry_date' => $data['date'] ?? Carbon::now()->format('Y-m-d'),
            'description' => $data['description'] ?? 'سند قبض',
            'currency_id' => $data['currency_id'],
            'created_by' => $data['created_by'],
            'source_type' => 'receipt_voucher',
        ]);

        $entry->save();
        return $entry;
    }

    /**
     * إنشاء قيد سند صرف
     */
    public static function createPaymentEntry(array $data): self
    {
        $entry = new static([
            'entry_no' => static::generateEntryNumber('payment'),
            'entry_date' => $data['date'] ?? Carbon::now()->format('Y-m-d'),
            'description' => $data['description'] ?? 'سند صرف',
            'currency_id' => $data['currency_id'],
            'created_by' => $data['created_by'],
            'source_type' => 'payment_voucher',
        ]);

        $entry->save();
        return $entry;
    }

    /**
     * إنشاء قيد سند تحويل بين الحسابات
     */
    public static function createTransferEntry(array $data): self
    {
        $entry = new static([
            'entry_no' => static::generateEntryNumber('transfer'),
            'entry_date' => $data['date'] ?? Carbon::now()->format('Y-m-d'),
            'description' => $data['description'] ?? 'سند تحويل',
            'currency_id' => $data['currency_id'],
            'created_by' => $data['created_by'],
            'source_type' => 'transfer_voucher',
        ]);

        $entry->save();
        return $entry;
    }

    /*
    |--------------------------------------------------------------------------
    | دوال العمليات (Operations)
    |--------------------------------------------------------------------------
    */

    /**
     * إضافة سطر قيد
     */
    public function addLine(int $accountId, float $debit = 0, float $credit = 0, string $memo = null): GLEntryLine
    {
        $maxLineNo = $this->lines()->max('line_no') ?? 0;
        $lineNo = $maxLineNo + 1;

        $line = $this->lines()->create([
            'account_id' => $accountId,
            'line_no' => $lineNo,
            'debit' => $debit,
            'credit' => $credit,
            'memo' => $memo,
        ]);

        $this->updateTotals();
        return $line;
    }

    /**
     * تحديث المجاميع
     */
    public function updateTotals(): void
    {
        $this->total_debit = $this->lines()->sum('debit');
        $this->total_credit = $this->lines()->sum('credit');
        $this->save();
    }

    /**
     * ترحيل القيد
     */
    public function post(): bool
    {
        if (!$this->is_balanced) {
            throw new \Exception('القيد غير متوازن - لا يمكن ترحيله');
        }

        if ($this->status === 'posted') {
            throw new \Exception('القيد مرحل بالفعل');
        }

        return DB::transaction(function () {
            $balanceService = new AccountBalanceService();
            $lines = $this->lines()->lockForUpdate()->get();

            foreach ($lines as $line) {
                $account = Account::find($line->account_id);
                
                $delta = $line->debit - $line->credit;
                
                if ($account && in_array($account->AccountType, ['Customer', 'Supplier', 'Vendor'])) {
                    $delta = $line->credit - $line->debit;
                }
                
                if (abs($delta) < 0.0001) {
                    continue;
                }
                $balanceService->adjust($line->account_id, $this->currency_id, $delta);
            }

            $this->status = 'posted';
            $this->posted_at = Carbon::now();
            return $this->save();
        });
    }

    /**
     * إلغاء ترحيل القيد
     */
    public function unpost(): bool
    {
        if ($this->status !== 'posted') {
            throw new \Exception('القيد غير مرحل');
        }

        return DB::transaction(function () {
            $balanceService = new AccountBalanceService();
            $lines = $this->lines()->lockForUpdate()->get();

            foreach ($lines as $line) {
                $account = Account::find($line->account_id);
                
                $delta = $line->debit - $line->credit;
                
                if ($account && in_array($account->AccountType, ['Customer', 'Supplier', 'Vendor'])) {
                    $delta = $line->credit - $line->debit;
                }
                
                if (abs($delta) < 0.0001) {
                    continue;
                }
                $balanceService->adjust($line->account_id, $this->currency_id, -$delta);
            }

            $this->status = 'draft';
            $this->posted_at = null;
            return $this->save();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | الاستعلامات (Scopes)
    |--------------------------------------------------------------------------
    */

    /**
     * القيود المرحلة
     */
    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }

    /**
     * القيود المسودة
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * قيود سندات القبض
     */
    public function scopeReceiptVouchers($query)
    {
        return $query->where('source_type', 'receipt_voucher');
    }

    /**
     * قيود فترة معينة
     */
    public function scopeDateRange($query, $from, $to)
    {
        return $query->whereBetween('entry_date', [$from, $to]);
    }
}