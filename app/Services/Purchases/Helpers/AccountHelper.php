<?php

namespace App\Services\Purchases\Helpers;

use App\Models\Account;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AccountHelper
{
    public function resolveAccountId(array $data): int
    {
        $accountId = $data['account_id'] ?? null;
        if (!empty($accountId)) {
            return (int) $accountId;
        }

        $name = trim((string) ($data['customer_name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('Supplier account is required.');
        }

        $account = Account::where('AccountName', $name)
            ->whereIn('AccountType', ['Customer', 'Supplier'])
            ->first();

        $shouldBeSupplier = !empty($data['account_id']) || ($data['type'] ?? null) === 'Purchase';

        if (!$account) {
            $account = Account::create([
                'AccountName' => $name,
                'AccountType' => $shouldBeSupplier ? 'Supplier' : 'Customer',
                'ParentAccountID' => $shouldBeSupplier ? 202 : 131, // افتراض IDs
                'IsActive' => true,
                'PhoneNumber' => $data['customer_phone'] ?? null,
            ]);
        }

        // تحديث نوع الحساب إذا لزم الأمر
        $parentSupplierId = 202; // افتراض
        $parentCustomerId = 131; // افتراض

        if ($shouldBeSupplier) {
            if ($account->AccountType !== 'Supplier' || (int) $account->ParentAccountID !== $parentSupplierId) {
                $account->AccountType = 'Supplier';
                $account->ParentAccountID = $parentSupplierId;
                $account->save();
            }
        } else {
            if ($account->AccountType !== 'Customer' || (int) $account->ParentAccountID !== $parentCustomerId) {
                $account->AccountType = 'Customer';
                $account->ParentAccountID = $parentCustomerId;
                $account->save();
            }
        }

        return (int) $account->AccountID;
    }

    public function lookupAccounts(?string $q, ?string $type)
    {
        $query = Account::query()->where('IsActive', 1);
        $query->where(function ($sub) {
            $sub->whereNull('is_group')->orWhere('is_group', 0);
        });
        if ($type === 'supplier') {
            $query->where('AccountType', 'Supplier');
        } elseif ($type === 'cash') {
            $query->whereIn('AccountType', ['Cashbox', 'Bank']);
        } elseif ($type) {
            $query->where('AccountType', $type);
        }
        if ($q)
            $query->where('AccountName', 'like', "%{$q}%");
        return $query->limit(20)->get(['AccountID', 'AccountName', 'AccountType']);
    }

    public function lookupCashOrBankAccounts()
    {
        // Get cash accounts from "Cash Boxes and Banks" parent group and its children
        $cashBoxesGroup = Account::where(function($query) {
                $query->where('AccountName', 'like', '%صناديق%')
                      ->orWhere('AccountName', 'like', '%بنك%')
                      ->orWhere('AccountName', 'الخزينة');
            })
            ->where('is_group', 1)
            ->pluck('AccountID');

        return Account::where('is_group', 0)
            ->where('IsActive', 1)
            ->where(function($query) use ($cashBoxesGroup) {
                $query->whereIn('AccountType', ['Cashbox', 'Bank'])
                      ->orWhereIn('ParentAccountID', $cashBoxesGroup);
            })
            ->orderBy('AccountName')
            ->get(['AccountID', 'AccountName', 'AccountType']);
    }

    public function getCashAccounts()
    {
        return DB::table('accounts')
            ->whereIn('AccountType', ['Cashbox', 'Bank'])
            ->where('IsActive', 1)
            ->where(function ($q) {
                $q->whereNull('is_group')->orWhere('is_group', 0);
            })
            ->orderBy('AccountName')
            ->get(['AccountID', 'AccountName', 'AccountType']);
    }
}