<?php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorInterface;
use Illuminate\Support\Facades\DB;

class AccountBalanceReportGenerator implements ReportGeneratorInterface
{
    public function generate(array $parameters = []): array
    {
        $validated = $this->validateParameters($parameters);
        
        if (!$validated['valid']) {
            throw new \InvalidArgumentException('Invalid parameters: ' . implode(', ', $validated['errors']));
        }

        // استخدام Query Builder للأداء الأفضل
        $query = DB::table('accounts as a')
            ->leftJoin('account_balances as ab', 'a.id', '=', 'ab.account_id')
            ->leftJoin('currencies as c', 'ab.currency_id', '=', 'c.CurrencyID')
            ->select([
                'a.id',
                'a.name',
                'a.account_type',
                'a.identifier',
                'a.is_active',
                'ab.current_balance',
                'ab.updated_at as balance_updated_at',
                'c.CurrencyCode as currency_code',
                'c.CurrencyName as currency_name'
            ]);

        // تطبيق الفلاتر
        if (isset($parameters['account_type'])) {
            $query->where('a.account_type', $parameters['account_type']);
        }

        if (isset($parameters['is_active'])) {
            $query->where('a.is_active', $parameters['is_active']);
        }

        if (isset($parameters['currency_id'])) {
            $query->where('ab.currency_id', $parameters['currency_id']);
        }

        if (isset($parameters['min_balance'])) {
            $query->where('ab.current_balance', '>=', $parameters['min_balance']);
        }

        if (isset($parameters['max_balance'])) {
            $query->where('ab.current_balance', '<=', $parameters['max_balance']);
        }

        $results = $query->orderBy('a.name')->get();

        // تجميع البيانات حسب الحساب
        $accountsData = [];
        $totalBalances = [];
        $accountTypesSummary = [];

        foreach ($results as $row) {
            $accountId = $row->id;
            
            if (!isset($accountsData[$accountId])) {
                $accountsData[$accountId] = [
                    'id' => $row->id,
                    'name' => $row->name,
                    'type' => $row->account_type,
                    'identifier' => $row->identifier,
                    'is_active' => (bool) $row->is_active,
                    'balances' => []
                ];

                // تجميع حسب نوع الحساب
                if (!isset($accountTypesSummary[$row->account_type])) {
                    $accountTypesSummary[$row->account_type] = [
                        'count' => 0,
                        'active_count' => 0
                    ];
                }
                $accountTypesSummary[$row->account_type]['count']++;
                if ($row->is_active) {
                    $accountTypesSummary[$row->account_type]['active_count']++;
                }
            }

            // إضافة الرصيد إذا كان موجوداً
            if ($row->current_balance !== null) {
                $currencyCode = $row->currency_code ?? 'N/A';
                
                $accountsData[$accountId]['balances'][] = [
                    'currency_code' => $currencyCode,
                    'currency_name' => $row->currency_name ?? 'N/A',
                    'balance' => (float) $row->current_balance,
                    'updated_at' => $row->balance_updated_at
                ];

                // تجميع الأرصدة الإجمالية
                if (!isset($totalBalances[$currencyCode])) {
                    $totalBalances[$currencyCode] = [
                        'currency_name' => $row->currency_name ?? 'N/A',
                        'total_balance' => 0,
                        'accounts_count' => 0
                    ];
                }
                $totalBalances[$currencyCode]['total_balance'] += (float) $row->current_balance;
                $totalBalances[$currencyCode]['accounts_count']++;
            }
        }

        // تحويل إلى مصفوفة مفهرسة
        $accountsArray = array_values($accountsData);

        return [
            'report_name' => $this->getName(),
            'generated_at' => now()->toISOString(),
            'parameters' => $parameters,
            'summary' => [
                'total_accounts' => count($accountsArray),
                'active_accounts' => collect($accountsArray)->where('is_active', true)->count(),
                'accounts_by_type' => $accountTypesSummary,
                'total_balances_by_currency' => $totalBalances
            ],
            'data' => $accountsArray
        ];
    }

    public function getName(): string
    {
        return 'تقرير أرصدة الحسابات';
    }

    public function getDescription(): string
    {
        return 'تقرير شامل لأرصدة جميع الحسابات مع تجميع الأرصدة حسب العملة ونوع الحساب';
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
            'account_type' => [
                'type' => 'string',
                'required' => false,
                'description' => 'نوع الحساب (asset, liability, equity, revenue, expense)'
            ],
            'is_active' => [
                'type' => 'boolean',
                'required' => false,
                'description' => 'حالة الحساب (true للفعال، false لغير الفعال)'
            ],
            'currency_id' => [
                'type' => 'integer',
                'required' => false,
                'description' => 'معرف العملة'
            ],
            'min_balance' => [
                'type' => 'numeric',
                'required' => false,
                'description' => 'الحد الأدنى للرصيد'
            ],
            'max_balance' => [
                'type' => 'numeric',
                'required' => false,
                'description' => 'الحد الأقصى للرصيد'
            ]
        ];
    }

    public function validateParameters(array $parameters): array
    {
        $errors = [];
        $validAccountTypes = ['asset', 'liability', 'equity', 'revenue', 'expense'];

        if (isset($parameters['account_type']) && !in_array($parameters['account_type'], $validAccountTypes)) {
            $errors[] = 'نوع الحساب غير صالح. الأنواع المسموحة: ' . implode(', ', $validAccountTypes);
        }

        if (isset($parameters['is_active']) && !is_bool($parameters['is_active'])) {
            $errors[] = 'حالة الحساب يجب أن تكون true أو false';
        }

        if (isset($parameters['currency_id']) && !is_numeric($parameters['currency_id'])) {
            $errors[] = 'معرف العملة يجب أن يكون رقماً';
        }

        if (isset($parameters['min_balance']) && !is_numeric($parameters['min_balance'])) {
            $errors[] = 'الحد الأدنى للرصيد يجب أن يكون رقماً';
        }

        if (isset($parameters['max_balance']) && !is_numeric($parameters['max_balance'])) {
            $errors[] = 'الحد الأقصى للرصيد يجب أن يكون رقماً';
        }

        if (isset($parameters['min_balance'], $parameters['max_balance'])) {
            if ((float) $parameters['min_balance'] > (float) $parameters['max_balance']) {
                $errors[] = 'الحد الأدنى للرصيد يجب أن يكون أقل من الحد الأقصى';
            }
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
        if (empty($data['data'])) {
            return '';
        }

        $csv = "Account ID,Account Name,Type,Identifier,Active,Currency Code,Currency Name,Balance,Updated At\n";
        
        foreach ($data['data'] as $account) {
            if (empty($account['balances'])) {
                // حساب بدون أرصدة
                $csv .= sprintf(
                    "%s,\"%s\",%s,\"%s\",%s,N/A,N/A,0,N/A\n",
                    $account['id'],
                    $account['name'],
                    $account['type'],
                    $account['identifier'],
                    $account['is_active'] ? 'Yes' : 'No'
                );
            } else {
                // حساب مع أرصدة
                foreach ($account['balances'] as $balance) {
                    $csv .= sprintf(
                        "%s,\"%s\",%s,\"%s\",%s,%s,\"%s\",%s,%s\n",
                        $account['id'],
                        $account['name'],
                        $account['type'],
                        $account['identifier'],
                        $account['is_active'] ? 'Yes' : 'No',
                        $balance['currency_code'],
                        $balance['currency_name'],
                        $balance['balance'],
                        $balance['updated_at'] ?? 'N/A'
                    );
                }
            }
        }

        return $csv;
    }

    private function exportToXml(array $data): string
    {
        $xml = new \SimpleXMLElement('<report></report>');
        $xml->addChild('name', htmlspecialchars($data['report_name']));
        $xml->addChild('generated_at', $data['generated_at']);
        
        $summary = $xml->addChild('summary');
        $summary->addChild('total_accounts', $data['summary']['total_accounts']);
        $summary->addChild('active_accounts', $data['summary']['active_accounts']);
        
        $accounts = $xml->addChild('accounts');
        foreach ($data['data'] as $account) {
            $accountNode = $accounts->addChild('account');
            $accountNode->addChild('id', $account['id']);
            $accountNode->addChild('name', htmlspecialchars($account['name']));
            $accountNode->addChild('type', $account['type']);
            $accountNode->addChild('identifier', htmlspecialchars($account['identifier']));
            $accountNode->addChild('is_active', $account['is_active'] ? 'true' : 'false');
            
            $balancesNode = $accountNode->addChild('balances');
            foreach ($account['balances'] as $balance) {
                $balanceNode = $balancesNode->addChild('balance');
                $balanceNode->addChild('currency_code', $balance['currency_code']);
                $balanceNode->addChild('currency_name', htmlspecialchars($balance['currency_name']));
                $balanceNode->addChild('amount', $balance['balance']);
                $balanceNode->addChild('updated_at', $balance['updated_at'] ?? '');
            }
        }

        return $xml->asXML();
    }
}