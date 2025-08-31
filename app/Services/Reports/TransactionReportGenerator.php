<?php

namespace App\Services\Reports;

use App\Services\Reports\AbstractReportGenerator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TransactionReportGenerator extends AbstractReportGenerator
{
    protected array $supportedFormats = ['json', 'csv', 'xml'];
    protected int $cacheDuration = 1800; // 30 دقيقة
    protected int $maxExecutionTime = 120; // دقيقتان
    protected int $backgroundProcessingThreshold = 5000;

    public function generate(array $parameters = []): array
    {
        $validated = $this->validateParameters($parameters);
        
        if (!$validated['valid']) {
            throw new \InvalidArgumentException('Invalid parameters: ' . implode(', ', $validated['errors']));
        }

        // استخدام Query Builder بدلاً من Eloquent للأداء الأفضل
        $query = DB::table('transactions as t')
            ->leftJoin('accounts as a', 't.account_id', '=', 'a.id')
            ->leftJoin('currencies as c', 't.currency_id', '=', 'c.CurrencyID')
            ->select([
                't.id',
                't.amount',
                't.type',
                't.description',
                't.created_at',
                'a.name as account_name',
                'c.CurrencyCode as currency_code'
            ]);

        // تطبيق الفلاتر
        if (isset($parameters['start_date'])) {
            $query->where('t.created_at', '>=', $parameters['start_date']);
        }

        if (isset($parameters['end_date'])) {
            $query->where('t.created_at', '<=', $parameters['end_date']);
        }

        if (isset($parameters['account_id'])) {
            $query->where('t.account_id', $parameters['account_id']);
        }

        if (isset($parameters['currency_id'])) {
            $query->where('t.currency_id', $parameters['currency_id']);
        }

        if (isset($parameters['type'])) {
            $query->where('t.type', $parameters['type']);
        }

        if (isset($parameters['min_amount'])) {
            $query->where('t.amount', '>=', $parameters['min_amount']);
        }

        if (isset($parameters['max_amount'])) {
            $query->where('t.amount', '<=', $parameters['max_amount']);
        }

        $transactions = $query->orderBy('t.created_at', 'desc')->get();

        // حساب الإحصائيات
        $totalAmount = $transactions->sum('amount');
        $avgAmount = $transactions->count() > 0 ? $totalAmount / $transactions->count() : 0;
        $transactionsByType = $transactions->groupBy('type')->map->count();
        $transactionsByCurrency = $transactions->groupBy('currency_code')->map->count();

        $summary = [
            'total_transactions' => $transactions->count(),
            'total_amount' => round($totalAmount, 2),
            'average_amount' => round($avgAmount, 2),
            'transactions_by_type' => $transactionsByType->toArray(),
            'transactions_by_currency' => $transactionsByCurrency->toArray(),
            'date_range' => [
                'from' => $parameters['start_date'] ?? null,
                'to' => $parameters['end_date'] ?? null
            ]
        ];

        $data = $transactions->map(function ($transaction) {
            return [
                'id' => $transaction->id,
                'account' => $transaction->account_name ?? 'N/A',
                'currency' => $transaction->currency_code ?? 'N/A',
                'amount' => (float) $transaction->amount,
                'type' => $transaction->type,
                'description' => $transaction->description,
                'date' => Carbon::parse($transaction->created_at)->toDateString(),
            ];
        })->toArray();

        return $this->createReportStructure($parameters, $summary, $data);
    }

    public function getName(): string
    {
        return 'تقرير المعاملات';
    }

    public function getDescription(): string
    {
        return 'تقرير شامل لجميع المعاملات المالية مع إمكانية الفلترة حسب التاريخ والحساب والعملة والنوع والمبلغ';
    }

    public function getRequiredParameters(): array
    {
        return [
            'start_date' => [
                'type' => 'date',
                'required' => false,
                'description' => 'تاريخ البداية (YYYY-MM-DD)'
            ],
            'end_date' => [
                'type' => 'date',
                'required' => false,
                'description' => 'تاريخ النهاية (YYYY-MM-DD)'
            ],
            'account_id' => [
                'type' => 'integer',
                'required' => false,
                'description' => 'معرف الحساب'
            ],
            'currency_id' => [
                'type' => 'integer',
                'required' => false,
                'description' => 'معرف العملة'
            ],
            'type' => [
                'type' => 'string',
                'required' => false,
                'description' => 'نوع المعاملة (debit, credit)',
                'options' => ['debit', 'credit']
            ],
            'min_amount' => [
                'type' => 'numeric',
                'required' => false,
                'description' => 'الحد الأدنى للمبلغ',
                'min' => 0
            ],
            'max_amount' => [
                'type' => 'numeric',
                'required' => false,
                'description' => 'الحد الأقصى للمبلغ',
                'min' => 0
            ]
        ];
    }

    public function getValidationRules(): array
    {
        return $this->getRequiredParameters();
    }

    public function getEstimatedDataSize(array $parameters): int
    {
        // تقدير حجم البيانات بناءً على المعاملات
        $baseSize = 1000;
        
        if (isset($parameters['start_date']) && isset($parameters['end_date'])) {
            $start = Carbon::parse($parameters['start_date']);
            $end = Carbon::parse($parameters['end_date']);
            $days = $start->diffInDays($end);
            $baseSize = $days * 50; // تقدير 50 معاملة يومياً
        }
        
        return $baseSize;
    }

    public function validateParameters(array $parameters): array
    {
        $result = parent::validateParameters($parameters);
        
        // إضافة تحقق مخصص للتواريخ
        if (isset($parameters['start_date'], $parameters['end_date'])) {
            try {
                $startDate = Carbon::parse($parameters['start_date']);
                $endDate = Carbon::parse($parameters['end_date']);
                
                if ($startDate->gt($endDate)) {
                    $result['errors'][] = 'تاريخ البداية يجب أن يكون قبل تاريخ النهاية';
                    $result['valid'] = false;
                }
            } catch (\Exception $e) {
                // التحقق من صحة التاريخ يتم في الكلاس الأساسي
            }
        }

        // إضافة تحقق مخصص للمبالغ
        if (isset($parameters['min_amount'], $parameters['max_amount'])) {
            if ((float) $parameters['min_amount'] > (float) $parameters['max_amount']) {
                $result['errors'][] = 'الحد الأدنى للمبلغ يجب أن يكون أقل من الحد الأقصى';
                $result['valid'] = false;
            }
        }

        return $result;
    }

    protected function exportToCsv(array $data): string
    {
        if (empty($data['data'])) {
            return '';
        }

        $csv = "ID,Account,Currency,Amount,Type,Description,Date\n";
        
        foreach ($data['data'] as $row) {
            $csv .= sprintf(
                "%s,%s,%s,%s,%s,\"%s\",%s\n",
                $row['id'],
                $row['account'],
                $row['currency'],
                $row['amount'],
                $row['type'],
                str_replace('"', '""', $row['description']),
                $row['date']
            );
        }

        return $csv;
    }
}