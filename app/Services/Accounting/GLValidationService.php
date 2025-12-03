<?php

namespace App\Services\Accounting;

use App\Models\GlEntry;
use App\Models\GlEntryLine;
use Illuminate\Support\Facades\DB;

/**
 * خدمة التحقق من صحة القيود المحاسبية
 */
class GLValidationService
{
    /**
     * التحقق من توازن جميع القيود المحاسبية
     */
    public function validateAllEntries(): array
    {
        $unbalancedEntries = [];
        
        $entries = GlEntry::where('status', 'posted')->get();
        
        foreach ($entries as $entry) {
            if (!$this->isEntryBalanced($entry)) {
                $unbalancedEntries[] = [
                    'entry_id' => $entry->id,
                    'entry_no' => $entry->entry_no,
                    'description' => $entry->description,
                    'total_debit' => $entry->total_debit,
                    'total_credit' => $entry->total_credit,
                    'difference' => $entry->total_debit - $entry->total_credit,
                    'calculated_debit' => $this->calculateTotalDebit($entry),
                    'calculated_credit' => $this->calculateTotalCredit($entry)
                ];
            }
        }
        
        return $unbalancedEntries;
    }

    /**
     * التحقق من توازن قيد محاسبي واحد
     */
    public function isEntryBalanced(GlEntry $entry): bool
    {
        $calculatedDebit = $this->calculateTotalDebit($entry);
        $calculatedCredit = $this->calculateTotalCredit($entry);
        
        // التحقق من التوازن مع السماح بفرق صغير للأرقام العشرية
        $difference = abs($calculatedDebit - $calculatedCredit);
        return $difference < 0.01;
    }

    /**
     * حساب إجمالي المدين الفعلي من السطور
     */
    private function calculateTotalDebit(GlEntry $entry): float
    {
        return (float) $entry->lines()->sum('debit');
    }

    /**
     * حساب إجمالي الدائن الفعلي من السطور
     */
    private function calculateTotalCredit(GlEntry $entry): float
    {
        return (float) $entry->lines()->sum('credit');
    }

    /**
     * إصلاح القيود غير المتوازنة
     */
    public function fixUnbalancedEntries(): array
    {
        $fixedEntries = [];
        $unbalancedEntries = $this->validateAllEntries();
        
        foreach ($unbalancedEntries as $entryData) {
            $entry = GlEntry::find($entryData['entry_id']);
            if ($entry) {
                $calculatedDebit = $entryData['calculated_debit'];
                $calculatedCredit = $entryData['calculated_credit'];
                
                // تحديث الإجماليات في رأس القيد
                $entry->total_debit = $calculatedDebit;
                $entry->total_credit = $calculatedCredit;
                $entry->save();
                
                $fixedEntries[] = [
                    'entry_id' => $entry->id,
                    'entry_no' => $entry->entry_no,
                    'old_debit' => $entryData['total_debit'],
                    'old_credit' => $entryData['total_credit'],
                    'new_debit' => $calculatedDebit,
                    'new_credit' => $calculatedCredit
                ];
            }
        }
        
        return $fixedEntries;
    }

    /**
     * التحقق من صحة ميزان المراجعة
     */
    public function validateTrialBalance(): array
    {
        // حساب الأرصدة من القيود المحاسبية
        $balances = DB::table('gl_entry_lines as gel')
            ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
            ->join('accounts as a', 'gel.account_id', '=', 'a.AccountID')
            ->where('ge.status', 'posted')
            ->select(
                'gel.account_id',
                'a.AccountName',
                'a.AccountType',
                'ge.currency_id',
                DB::raw('SUM(gel.debit) as total_debit'),
                DB::raw('SUM(gel.credit) as total_credit'),
                DB::raw('SUM(gel.debit - gel.credit) as net_balance')
            )
            ->groupBy('gel.account_id', 'a.AccountName', 'a.AccountType', 'ge.currency_id')
            ->get();

        $totalDebit = 0;
        $totalCredit = 0;
        $accounts = [];

        foreach ($balances as $balance) {
            $netBalance = (float) $balance->net_balance;
            $accountType = $balance->AccountType;
            
            // تحديد طبيعة الحساب
            $isDebitNature = in_array($accountType, [
                'Asset', 'Expense', 'Dividend', 'Cashbox', 'Bank', 'Inventory', 'Customer'
            ]);
            
            $debitBalance = 0;
            $creditBalance = 0;
            
            if ($isDebitNature) {
                if ($netBalance >= 0) {
                    $debitBalance = $netBalance;
                    $totalDebit += $debitBalance;
                } else {
                    $creditBalance = abs($netBalance);
                    $totalCredit += $creditBalance;
                }
            } else {
                if ($netBalance <= 0) {
                    $creditBalance = abs($netBalance);
                    $totalCredit += $creditBalance;
                } else {
                    $debitBalance = $netBalance;
                    $totalDebit += $debitBalance;
                }
            }
            
            if ($debitBalance > 0 || $creditBalance > 0) {
                $accounts[] = [
                    'account_id' => $balance->account_id,
                    'account_name' => $balance->AccountName,
                    'account_type' => $accountType,
                    'debit_balance' => $debitBalance,
                    'credit_balance' => $creditBalance,
                    'net_balance' => $netBalance
                ];
            }
        }

        return [
            'accounts' => $accounts,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'difference' => $totalDebit - $totalCredit,
            'is_balanced' => abs($totalDebit - $totalCredit) < 0.01
        ];
    }

    /**
     * تقرير شامل عن حالة النظام المحاسبي
     */
    public function generateSystemHealthReport(): array
    {
        $unbalancedEntries = $this->validateAllEntries();
        $trialBalance = $this->validateTrialBalance();
        
        // فحص الحسابات المفقودة في account_balances
        $missingBalances = $this->findMissingAccountBalances();
        
        return [
            'unbalanced_entries' => [
                'count' => count($unbalancedEntries),
                'entries' => $unbalancedEntries
            ],
            'trial_balance' => $trialBalance,
            'missing_balances' => [
                'count' => count($missingBalances),
                'accounts' => $missingBalances
            ],
            'overall_health' => [
                'entries_balanced' => count($unbalancedEntries) === 0,
                'trial_balanced' => $trialBalance['is_balanced'],
                'balances_complete' => count($missingBalances) === 0
            ]
        ];
    }

    /**
     * البحث عن الحسابات المفقودة في جدول account_balances
     */
    private function findMissingAccountBalances(): array
    {
        $accountsWithTransactions = DB::table('gl_entry_lines as gel')
            ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
            ->where('ge.status', 'posted')
            ->select('gel.account_id', 'ge.currency_id')
            ->distinct()
            ->get();

        $missingBalances = [];

        foreach ($accountsWithTransactions as $account) {
            $exists = DB::table('account_balances')
                ->where('AccountID', $account->account_id)
                ->where('CurrencyID', $account->currency_id)
                ->exists();

            if (!$exists) {
                $accountName = DB::table('accounts')
                    ->where('AccountID', $account->account_id)
                    ->value('AccountName');

                $missingBalances[] = [
                    'account_id' => $account->account_id,
                    'account_name' => $accountName,
                    'currency_id' => $account->currency_id
                ];
            }
        }

        return $missingBalances;
    }
}