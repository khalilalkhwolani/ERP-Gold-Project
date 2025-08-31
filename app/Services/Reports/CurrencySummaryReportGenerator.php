<?php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorInterface;
use Illuminate\Support\Facades\DB;

class CurrencySummaryReportGenerator implements ReportGeneratorInterface
{
    public function generate(array $parameters = []): array
    {
        $validated = $this->validateParameters($parameters);
        
        if (!$validated['valid']) {
            throw new \InvalidArgumentException('Invalid parameters: ' . implode(', ', $validated['errors']));
        }

        // الحصول على معلومات العملات مع الإحصائيات
        $currenciesQuery = DB::table('currencies as c')
            ->select([
                'c.CurrencyID',
                'c.CurrencyCode',
                'c.CurrencyName',
                'c.Symbol',
                'c.IsActive'
            ]);

        if (isset($parameters['is_active'])) {
            $currenciesQuery->where('c.IsActive', $parameters['is_active']);
        }

        $currencies = $currenciesQuery->orderBy('c.CurrencyCode')->get();

        $currencyData = [];
        $totalBalances = 0;
        $totalTransactions = 0;

        foreach ($currencies as $currency) {
            // حساب إجمالي الأرصدة لهذه العملة
            $totalBalance = DB::table('account_balances')
                ->where('currency_id', $currency->CurrencyID)
                ->sum('current_balance');

            // حساب عدد المعاملات لهذه العملة
            $transactionCount = DB::table('transactions')
                ->where('currency_id', $currency->CurrencyID);

            // تطبيق فلتر التاريخ إذا كان موجوداً
            if (isset($parameters['start_date'])) {
                $transactionCount->where('created_at', '>=', $parameters['start_date']);
            }
            if (isset($parameters['end_date'])) {
                $transactionCount->where('created_at', '<=', $parameters['end_date']);
            }

            $transactionCount = $transactionCount->count();

            // حساب إجمالي قيمة المعاملات
            $transactionAmountQuery = DB::table('transactions')
                ->where('currency_id', $currency->CurrencyID);

            if (isset($parameters['start_date'])) {
                $transactionAmountQuery->where('created_at', '>=', $parameters['start_date']);
            }
            if (isset($parameters['end_date'])) {
                $transactionAmountQuery->where('created_at', '<=', $parameters['end_date']);
            }

            $totalTransactionAmount = $transactionAmountQuery->sum('amount');

            // حساب عدد الحسابات التي تستخدم هذه العملة
            $accountsCount = DB::table('account_balances')
                ->where('currency_id', $currency->CurrencyID)
                ->distinct('account_id')
                ->count('account_id');

            // حساب متوسط الرصيد
            $avgBalance = $accountsCount > 0 ? $totalBalance / $accountsCount : 0;

            $currencyData[] = [
                'currency_id' => $currency->CurrencyID,
                'currency_code' => $currency->CurrencyCode,
                'currency_name' => $currency->CurrencyName,
                'symbol' => $currency->Symbol,
                'is_active' => (bool) $currency->IsActive,
                'statistics' => [
                    'total_balance' => (float) $totalBalance,
                    'average_balance' => round($avgBalance, 2),
                    'accounts_count' => $accountsCount,
                    'transactions_count' => $transactionCount,
                    'total_transaction_amount' => (float) $totalTransactionAmount
                ]
            ];

            $totalBalances += $totalBalance;
            $totalTransactions += $transactionCount;
        }

        // ترتيب حسب إجمالي الرصيد (تنازلي)
        if (isset($parameters['sort_by']) && $parameters['sort_by'] === 'balance') {
            usort($currencyData, function ($a, $b) {
                return $b['statistics']['total_balance'] <=> $a['statistics']['total_balance'];
            });
        } elseif (isset($parameters['sort_by']) && $parameters['sort_by'] === 'transactions') {
            usort($currencyData, function ($a, $b) {
                return $b['statistics']['transactions_count'] <=> $a['statistics']['transactions_count'];
            });
        }

        // تطبيق فلتر الحد الأدنى للرصيد
        if (isset($parameters['min_balance'])) {
            $currencyData = array_filter($currencyData, function ($currency) use ($parameters) {
                return $currency['statistics']['total_balance'] >= $parameters['min_balance'];
            });
            $currencyData = array_values($currencyData); // إعادة فهرسة المصفوفة
        }

        return [
            'report_name' => $this->getName(),
            'generated_at' => now()->toISOString(),
            'parameters' => $parameters,
            'summary' => [
                'total_currencies' => count($currencyData),
                'active_currencies' => collect($currencyData)->where('is_active', true)->count(),
                'total_balances_all_currencies' => round($totalBalances, 2),
                'total_transactions_all_currencies' => $totalTransactions,
                'date_range' => [
                    'from' => $parameters['start_date'] ?? null,
                    'to' => $parameters['end_date'] ?? null
                ]
            ],
            'data' => $currencyData
        ];
    }

    public function getName(): string
    {
        return 'تقرير ملخص العملات';
    }

    public function getDescription(): string
    {
        return 'تقرير شامل لجميع العملات مع إحصائيات الأرصدة والمعاملات والحسابات';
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
            'is_active' => [
                'type' => 'boolean',
                'required' => false,
                'description' => 'حالة العملة (true للفعالة، false لغير الفعالة)'
            ],
            'start_date' => [
                'type' => 'date',
                'required' => false,
                'description' => 'تاريخ البداية لحساب إحصائيات المعاملات (YYYY-MM-DD)'
            ],
            'end_date' => [
                'type' => 'date',
                'required' => false,
                'description' => 'تاريخ النهاية لحساب إحصائيات المعاملات (YYYY-MM-DD)'
            ],
            'min_balance' => [
                'type' => 'numeric',
                'required' => false,
                'description' => 'الحد الأدنى لإجمالي الرصيد لإظهار العملة'
            ],
            'sort_by' => [
                'type' => 'string',
                'required' => false,
                'description' => 'ترتيب النتائج (balance, transactions, code)'
            ]
        ];
    }

    public function validateParameters(array $parameters): array
    {
        $errors = [];

        if (isset($parameters['is_active']) && !is_bool($parameters['is_active'])) {
            $errors[] = 'حالة العملة يجب أن تكون true أو false';
        }

        if (isset($parameters['start_date']) && !$this->isValidDate($parameters['start_date'])) {
            $errors[] = 'تاريخ البداية غير صالح';
        }

        if (isset($parameters['end_date']) && !$this->isValidDate($parameters['end_date'])) {
            $errors[] = 'تاريخ النهاية غير صالح';
        }

        if (isset($parameters['start_date'], $parameters['end_date'])) {
            if (strtotime($parameters['start_date']) > strtotime($parameters['end_date'])) {
                $errors[] = 'تاريخ البداية يجب أن يكون قبل تاريخ النهاية';
            }
        }

        if (isset($parameters['min_balance']) && !is_numeric($parameters['min_balance'])) {
            $errors[] = 'الحد الأدنى للرصيد يجب أن يكون رقماً';
        }

        if (isset($parameters['sort_by']) && !in_array($parameters['sort_by'], ['balance', 'transactions', 'code'])) {
            $errors[] = 'طريقة الترتيب يجب أن تكون balance أو transactions أو code';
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

    private function isValidDate(string $date): bool
    {
        return (bool) strtotime($date);
    }

    private function exportToCsv(array $data): string
    {
        if (empty($data['data'])) {
            return '';
        }

        $csv = "Currency ID,Code,Name,Symbol,Active,Total Balance,Average Balance,Accounts Count,Transactions Count,Total Transaction Amount\n";
        
        foreach ($data['data'] as $currency) {
            $csv .= sprintf(
                "%s,%s,\"%s\",%s,%s,%s,%s,%s,%s,%s\n",
                $currency['currency_id'],
                $currency['currency_code'],
                $currency['currency_name'],
                $currency['symbol'],
                $currency['is_active'] ? 'Yes' : 'No',
                $currency['statistics']['total_balance'],
                $currency['statistics']['average_balance'],
                $currency['statistics']['accounts_count'],
                $currency['statistics']['transactions_count'],
                $currency['statistics']['total_transaction_amount']
            );
        }

        return $csv;
    }

    private function exportToXml(array $data): string
    {
        $xml = new \SimpleXMLElement('<report></report>');
        $xml->addChild('name', htmlspecialchars($data['report_name']));
        $xml->addChild('generated_at', $data['generated_at']);
        
        $summary = $xml->addChild('summary');
        $summary->addChild('total_currencies', $data['summary']['total_currencies']);
        $summary->addChild('active_currencies', $data['summary']['active_currencies']);
        $summary->addChild('total_balances_all_currencies', $data['summary']['total_balances_all_currencies']);
        
        $currencies = $xml->addChild('currencies');
        foreach ($data['data'] as $currency) {
            $currencyNode = $currencies->addChild('currency');
            $currencyNode->addChild('id', $currency['currency_id']);
            $currencyNode->addChild('code', $currency['currency_code']);
            $currencyNode->addChild('name', htmlspecialchars($currency['currency_name']));
            $currencyNode->addChild('symbol', htmlspecialchars($currency['symbol']));
            $currencyNode->addChild('is_active', $currency['is_active'] ? 'true' : 'false');
            
            $stats = $currencyNode->addChild('statistics');
            $stats->addChild('total_balance', $currency['statistics']['total_balance']);
            $stats->addChild('average_balance', $currency['statistics']['average_balance']);
            $stats->addChild('accounts_count', $currency['statistics']['accounts_count']);
            $stats->addChild('transactions_count', $currency['statistics']['transactions_count']);
            $stats->addChild('total_transaction_amount', $currency['statistics']['total_transaction_amount']);
        }

        return $xml->asXML();
    }
}