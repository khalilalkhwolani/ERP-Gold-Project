<?php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorInterface;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MonthlySummaryReportGenerator implements ReportGeneratorInterface
{
    public function generate(array $parameters = []): array
    {
        $validated = $this->validateParameters($parameters);
        
        if (!$validated['valid']) {
            throw new \InvalidArgumentException('Invalid parameters: ' . implode(', ', $validated['errors']));
        }

        $year = $parameters['year'] ?? date('Y');
        $month = $parameters['month'] ?? date('n');
        $currencyId = $parameters['currency_id'] ?? null;

        // تحديد بداية ونهاية الشهر
        $startDate = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = Carbon::createFromDate($year, $month, 1)->endOfMonth();

        // الحصول على إحصائيات المعاملات الشهرية
        $transactionsQuery = DB::table('transactions as t')
            ->leftJoin('accounts as a', 't.account_id', '=', 'a.id')
            ->leftJoin('currencies as c', 't.currency_id', '=', 'c.CurrencyID')
            ->whereBetween('t.created_at', [$startDate, $endDate]);

        if ($currencyId) {
            $transactionsQuery->where('t.currency_id', $currencyId);
        }

        // إحصائيات المعاملات حسب النوع
        $transactionsByType = $transactionsQuery
            ->select('t.type', DB::raw('COUNT(*) as count'), DB::raw('SUM(t.amount) as total_amount'))
            ->groupBy('t.type')
            ->get()
            ->keyBy('type');

        // إحصائيات المعاملات حسب اليوم
        $dailyTransactions = DB::table('transactions as t')
            ->select(
                DB::raw('DATE(t.created_at) as date'),
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(t.amount) as total_amount')
            )
            ->whereBetween('t.created_at', [$startDate, $endDate]);

        if ($currencyId) {
            $dailyTransactions->where('t.currency_id', $currencyId);
        }

        $dailyTransactions = $dailyTransactions
            ->groupBy(DB::raw('DATE(t.created_at)'))
            ->orderBy('date')
            ->get();

        // إحصائيات الحسابات الأكثر نشاطاً
        $topAccountsQuery = DB::table('transactions as t')
            ->leftJoin('accounts as a', 't.account_id', '=', 'a.id')
            ->select(
                'a.id',
                'a.name',
                DB::raw('COUNT(*) as transactions_count'),
                DB::raw('SUM(t.amount) as total_amount')
            )
            ->whereBetween('t.created_at', [$startDate, $endDate]);

        if ($currencyId) {
            $topAccountsQuery->where('t.currency_id', $currencyId);
        }

        $topAccounts = $topAccountsQuery
            ->groupBy('a.id', 'a.name')
            ->orderBy('transactions_count', 'desc')
            ->limit(10)
            ->get();

        // إحصائيات العملات (إذا لم يتم تحديد عملة معينة)
        $currencyStats = [];
        if (!$currencyId) {
            $currencyStats = DB::table('transactions as t')
                ->leftJoin('currencies as c', 't.currency_id', '=', 'c.CurrencyID')
                ->select(
                    'c.CurrencyID',
                    'c.CurrencyCode',
                    'c.CurrencyName',
                    DB::raw('COUNT(*) as transactions_count'),
                    DB::raw('SUM(t.amount) as total_amount')
                )
                ->whereBetween('t.created_at', [$startDate, $endDate])
                ->groupBy('c.CurrencyID', 'c.CurrencyCode', 'c.CurrencyName')
                ->orderBy('transactions_count', 'desc')
                ->get();
        }

        // حساب الإحصائيات الإجمالية
        $totalTransactions = $transactionsByType->sum('count');
        $totalAmount = $transactionsByType->sum('total_amount');
        $avgDailyTransactions = $dailyTransactions->count() > 0 ? $totalTransactions / $dailyTransactions->count() : 0;
        $avgTransactionAmount = $totalTransactions > 0 ? $totalAmount / $totalTransactions : 0;

        // العثور على أكثر الأيام نشاطاً
        $busiestDay = $dailyTransactions->sortByDesc('count')->first();
        $highestAmountDay = $dailyTransactions->sortByDesc('total_amount')->first();

        return [
            'report_name' => $this->getName(),
            'generated_at' => now()->toISOString(),
            'parameters' => $parameters,
            'period' => [
                'year' => (int) $year,
                'month' => (int) $month,
                'month_name' => $startDate->format('F'),
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'days_in_month' => $startDate->daysInMonth
            ],
            'summary' => [
                'total_transactions' => $totalTransactions,
                'total_amount' => round($totalAmount, 2),
                'average_daily_transactions' => round($avgDailyTransactions, 2),
                'average_transaction_amount' => round($avgTransactionAmount, 2),
                'busiest_day' => $busiestDay ? [
                    'date' => $busiestDay->date,
                    'transactions_count' => $busiestDay->count,
                    'total_amount' => (float) $busiestDay->total_amount
                ] : null,
                'highest_amount_day' => $highestAmountDay ? [
                    'date' => $highestAmountDay->date,
                    'transactions_count' => $highestAmountDay->count,
                    'total_amount' => (float) $highestAmountDay->total_amount
                ] : null
            ],
            'data' => [
                'transactions_by_type' => $transactionsByType->map(function ($item) {
                    return [
                        'type' => $item->type,
                        'count' => $item->count,
                        'total_amount' => (float) $item->total_amount,
                        'average_amount' => $item->count > 0 ? round($item->total_amount / $item->count, 2) : 0
                    ];
                })->values()->toArray(),
                'daily_transactions' => $dailyTransactions->map(function ($item) {
                    return [
                        'date' => $item->date,
                        'count' => $item->count,
                        'total_amount' => (float) $item->total_amount,
                        'average_amount' => $item->count > 0 ? round($item->total_amount / $item->count, 2) : 0
                    ];
                })->toArray(),
                'top_accounts' => $topAccounts->map(function ($item) {
                    return [
                        'account_id' => $item->id,
                        'account_name' => $item->name,
                        'transactions_count' => $item->transactions_count,
                        'total_amount' => (float) $item->total_amount,
                        'average_amount' => $item->transactions_count > 0 ? round($item->total_amount / $item->transactions_count, 2) : 0
                    ];
                })->toArray(),
                'currency_statistics' => $currencyStats->map(function ($item) {
                    return [
                        'currency_id' => $item->CurrencyID,
                        'currency_code' => $item->CurrencyCode,
                        'currency_name' => $item->CurrencyName,
                        'transactions_count' => $item->transactions_count,
                        'total_amount' => (float) $item->total_amount,
                        'average_amount' => $item->transactions_count > 0 ? round($item->total_amount / $item->transactions_count, 2) : 0
                    ];
                })->toArray()
            ]
        ];
    }

    public function getName(): string
    {
        return 'التقرير الشهري الموجز';
    }

    public function getDescription(): string
    {
        return 'تقرير شامل للأنشطة المالية خلال شهر معين مع إحصائيات يومية وتحليل الاتجاهات';
    }

    public function getType(): string
    {
        return 'financial';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getRequiredParameters(): array
    {
        return [
            'year' => [
                'type' => 'integer',
                'required' => false,
                'description' => 'السنة (افتراضي: السنة الحالية)'
            ],
            'month' => [
                'type' => 'integer',
                'required' => false,
                'description' => 'الشهر (1-12، افتراضي: الشهر الحالي)'
            ],
            'currency_id' => [
                'type' => 'integer',
                'required' => false,
                'description' => 'معرف العملة لتصفية النتائج (اختياري)'
            ]
        ];
    }

    public function validateParameters(array $parameters): array
    {
        $errors = [];

        if (isset($parameters['year'])) {
            if (!is_numeric($parameters['year']) || $parameters['year'] < 2000 || $parameters['year'] > 2100) {
                $errors[] = 'السنة يجب أن تكون رقماً بين 2000 و 2100';
            }
        }

        if (isset($parameters['month'])) {
            if (!is_numeric($parameters['month']) || $parameters['month'] < 1 || $parameters['month'] > 12) {
                $errors[] = 'الشهر يجب أن يكون رقماً بين 1 و 12';
            }
        }

        if (isset($parameters['currency_id']) && !is_numeric($parameters['currency_id'])) {
            $errors[] = 'معرف العملة يجب أن يكون رقماً';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    public function export(array $data, string $format = 'json'): string
    {
        switch (strtolower($format)) {
            case 'json':
                return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            
            case 'csv':
                return $this->exportToCsv($data);
            
            case 'xml':
                return $this->exportToXml($data);
            
            default:
                throw new \InvalidArgumentException("Unsupported export format: {$format}");
        }
    }

    private function exportToCsv(array $data): string
    {
        $csv = "Monthly Summary Report - {$data['period']['month_name']} {$data['period']['year']}\n\n";
        
        // ملخص عام
        $csv .= "Summary\n";
        $csv .= "Total Transactions,{$data['summary']['total_transactions']}\n";
        $csv .= "Total Amount,{$data['summary']['total_amount']}\n";
        $csv .= "Average Daily Transactions,{$data['summary']['average_daily_transactions']}\n";
        $csv .= "Average Transaction Amount,{$data['summary']['average_transaction_amount']}\n\n";

        // المعاملات اليومية
        $csv .= "Daily Transactions\n";
        $csv .= "Date,Count,Total Amount,Average Amount\n";
        foreach ($data['data']['daily_transactions'] as $daily) {
            $csv .= "{$daily['date']},{$daily['count']},{$daily['total_amount']},{$daily['average_amount']}\n";
        }

        $csv .= "\nTop Accounts\n";
        $csv .= "Account Name,Transactions Count,Total Amount,Average Amount\n";
        foreach ($data['data']['top_accounts'] as $account) {
            $csv .= "\"{$account['account_name']}\",{$account['transactions_count']},{$account['total_amount']},{$account['average_amount']}\n";
        }

        return $csv;
    }

    private function exportToXml(array $data): string
    {
        $xml = new \SimpleXMLElement('<monthly_report></monthly_report>');
        $xml->addChild('name', htmlspecialchars($data['report_name']));
        $xml->addChild('generated_at', $data['generated_at']);
        
        $period = $xml->addChild('period');
        $period->addChild('year', $data['period']['year']);
        $period->addChild('month', $data['period']['month']);
        $period->addChild('month_name', $data['period']['month_name']);
        
        $summary = $xml->addChild('summary');
        $summary->addChild('total_transactions', $data['summary']['total_transactions']);
        $summary->addChild('total_amount', $data['summary']['total_amount']);
        $summary->addChild('average_daily_transactions', $data['summary']['average_daily_transactions']);
        
        $dailyTransactions = $xml->addChild('daily_transactions');
        foreach ($data['data']['daily_transactions'] as $daily) {
            $dayNode = $dailyTransactions->addChild('day');
            $dayNode->addChild('date', $daily['date']);
            $dayNode->addChild('count', $daily['count']);
            $dayNode->addChild('total_amount', $daily['total_amount']);
            $dayNode->addChild('average_amount', $daily['average_amount']);
        }

        return $xml->asXML();
    }
}