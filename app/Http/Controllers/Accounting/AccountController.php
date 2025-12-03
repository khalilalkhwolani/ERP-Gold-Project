<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\Currency;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    // New COA landing - shows root and initial details
    public function coa(Request $request)
    {
        return view('coa.index');
    }

    /**
     * عرض صفحة إضافة حساب جديد
     */
    public function createAccount()
    {
        return view('coa.create');
    }

    // JSON: return root nodes for COA tree
    public function tree()
    {
        $roots = DB::table('accounts as a')
            ->select('a.AccountID as id', 'a.AccountName as name', 'a.AccountType as type', 'a.is_group')
            ->where(function ($q) {
                $q->whereNull('a.ParentAccountID')
                    ->orWhere('a.ParentAccountID', 0);   // <- مهم
            })
            ->orderBy('a.AccountName')
            ->get()
            ->map(function ($r) {
                $has = DB::table('accounts')->where('ParentAccountID', $r->id)->exists();
                return [
                    'id' => (int) $r->id,
                    'name' => $r->name,
                    'type' => $r->type ?: 'Asset',
                    'is_group' => (bool) ($r->is_group ?? false),
                    'has_children' => $has,
                ];
            });

        return response()->json(['data' => $roots]);
    }


    public function index(Request $request)
    {
        // Fetch all accounts with aggregated balances; build tree by ParentAccountID
        $acctCol = \Schema::hasColumn('account_balances', 'account_id') ? 'account_id' : 'AccountID';
        $balCol  = \Schema::hasColumn('account_balances', 'current_balance') ? 'current_balance' : 'CurrentBalance';

        $rows = \DB::table('accounts as a')
            ->leftJoin('account_balances as b', "b.$acctCol", '=', 'a.AccountID')
            ->select(
                'a.AccountID',
                'a.AccountName',
                'a.AccountType',
                'a.ParentAccountID',
                'a.IsActive',
                'a.is_group',
                \DB::raw("COALESCE(SUM(b.$balCol),0) as agg_balance")
            )
            ->groupBy('a.AccountID', 'a.AccountName', 'a.AccountType', 'a.ParentAccountID', 'a.IsActive', 'a.is_group')
            ->orderBy('a.AccountName')
            ->get();

        // Build nodes indexed by AccountID
        $nodes = [];
        foreach ($rows as $r) {
            $nodes[$r->AccountID] = [
                'id' => (int) $r->AccountID,
                'name' => $r->AccountName,
                'type' => $r->AccountType,
                'is_active' => (bool) $r->IsActive,
                'is_group' => (bool) ($r->is_group ?? false),
                'balance' => (float) $r->agg_balance,
                'children' => [],
                'parent_id' => $r->ParentAccountID ? (int) $r->ParentAccountID : null,
            ];
        }

        // Attach children to parents via ParentAccountID
        foreach ($nodes as $id => &$node) {
            $pid = $node['parent_id'] ?? null;
            if ($pid && isset($nodes[$pid])) {
                $nodes[$pid]['children'][] = &$node;
            }
        }
        unset($node);

        // Roots: nodes with no parent
        $tree = array_values(array_filter($nodes, fn($n) => empty($n['parent_id'])));

        // Sort children by name for consistency
        $sortChildren = function (&$arr) use (&$sortChildren) {
            usort($arr, fn($a, $b) => strcmp($a['name'], $b['name']));
            foreach ($arr as &$n) {
                if (!empty($n['children']))
                    $sortChildren($n['children']);
            }
        };
        $sortChildren($tree);

        return view('accounts.index', [
            'tree' => $tree,
        ]);
    }

    public function create()
    {
        $types = ['Customer', 'Supplier', 'Cashbox', 'Bank', 'Asset', 'Liability', 'Equity', 'Revenue', 'Expense'];
        return view('accounts.create', compact('types'));
    }

    // Admin-only: create a Group (collection node)
    public function createGroup()
    {
        $this->authorize('Manage_Accounts');
        $types = ['Asset', 'Liability', 'Equity', 'Revenue', 'Expense', 'Customer', 'Supplier', 'Cashbox', 'Bank'];
        return view('accounts.create_group', compact('types'));
    }

    // Return direct children of a parent account by ID
    public function children(Account $account)
    {
        // Handle legacy vs new column names for account_balances
        $acctCol = \Schema::hasColumn('account_balances', 'account_id') ? 'account_id' : 'AccountID';
        $balCol  = \Schema::hasColumn('account_balances', 'current_balance') ? 'current_balance' : 'CurrentBalance';

        $children = DB::table('accounts as a')
            ->leftJoin('account_balances as b', "b.$acctCol", '=', 'a.AccountID')
            ->select(
                'a.AccountID as id',
                'a.AccountName as name',
                'a.AccountType as type',
                'a.is_group',
                DB::raw("COALESCE(SUM(b.$balCol),0) as balance")
            )
            ->where('a.ParentAccountID', $account->AccountID)
            ->groupBy('a.AccountID', 'a.AccountName', 'a.AccountType', 'a.is_group')
            ->orderBy('a.AccountName')
            ->get()
            ->map(function ($r) {
                $has = DB::table('accounts')->where('ParentAccountID', $r->id)->exists();
                return [
                    'id' => (int) $r->id,
                    'name' => $r->name,
                    'type' => $r->type,
                    'is_group' => (bool) ($r->is_group ?? false),
                    'balance' => (float) $r->balance,
                    'has_children' => $has,
                ];
            });

        return response()->json(['data' => $children]);
    }


    // Smart search endpoint
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '')
            return response()->json(['data' => []]);
        $rows = DB::table('accounts')
            ->where(function ($qq) use ($q) {
                $qq->where('AccountName', 'like', '%' . $q . '%');
                if (ctype_digit($q)) {
                    $qq->orWhere('AccountID', (int) $q);
                }
            })
            ->orderBy('AccountName')
            ->limit(20)
            ->get(['AccountID as id', 'AccountName as name', 'AccountType as type', 'is_group']);
        // Ensure boolean is_group
        $rows = $rows->map(function ($r) {
            $r->is_group = (bool) ($r->is_group ?? false);
            return $r;
        });
        return response()->json(['data' => $rows]);
    }

    // Return account details + direct children for the left pane
    public function details(Account $account)
    {
        // current balance (sum across currencies)
        $balance = (float) DB::table('account_balances')->where('AccountID', $account->id)->sum('CurrentBalance');
        // direct children by ParentAccountID
        $children = DB::table('accounts')
            ->where('ParentAccountID', '=', $account->AccountID)
            ->orderBy('AccountName')
            ->get(['AccountID as id', 'AccountName as name', 'AccountType as type']);

        return response()->json([
            'id' => $account->AccountID,
            'name' => $account->AccountName,
            'type' => $account->AccountType,
            'type_label' => $account->type_label,
            'balance' => $balance,
            'children' => $children,
        ]);
    }

    // Edit (fetch JSON for modal)
    public function edit(Account $account)
    {
        return response()->json([
            'id' => $account->id,
            'name' => $account->name,
            'account_type' => $account->account_type,
            'is_active' => (bool) $account->is_active,
        ]);
    }

    // Update account
    public function update(Request $request, Account $account)
    {
        $allowedTypes = ['Customer', 'Supplier', 'Cashbox', 'Bank', 'Expense', 'Revenue', 'Asset', 'Liability', 'Equity'];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'account_type' => ['required', Rule::in($allowedTypes)],
            'is_active' => ['nullable', 'boolean'],
        ]);
        if (($data['account_type'] ?? null) === 'Bank') {
            $data['account_type'] = 'Cashbox';
        }
        $account->update([
            'name' => $data['name'],
            'account_type' => $data['account_type'],
            'is_active' => $data['is_active'] ?? $account->is_active,
        ]);
        return response()->json(['success' => true]);
    }

    public function store(Request $request)
    {
        // أنواع الحسابات المسموح بها (Bank تُعامل كـ Cashbox)
        $allowedTypes = ['Customer', 'Supplier', 'Cashbox', 'Bank', 'Expense', 'Revenue', 'Asset', 'Liability', 'Equity'];

        // تحديد نوع الإنشاء: مجموعة أم حساب
        $kind = $request->input('kind', 'account'); // account | group

        $rules = [
            'AccountName' => ['required', 'string', 'max:100'],
            // ParentAccountID is required - must select a parent (group) account
            'ParentAccountID' => ['required', 'integer', 'exists:accounts,AccountID'],
            'AccountType' => ['required', Rule::in($allowedTypes)],
            'PhoneNumber' => ['nullable', 'string', 'max:25'],
            'Address' => ['nullable', 'string', 'max:255'],
            'Notes' => ['nullable', 'string', 'max:500'],
            'IsActive' => ['nullable', 'boolean'],
            'is_group' => ['nullable', 'boolean'],
        ];

        $data = $request->validate($rules, [], [
            'AccountName' => 'اسم الحساب',
            'AccountType' => 'نوع الحساب',
        ]);

        // Normalize type: Bank => Cashbox
        if (($data['AccountType'] ?? null) === 'Bank') {
            $data['AccountType'] = 'Cashbox';
        }

        $parentId = $data['ParentAccountID'] ?? null;
        $parent = null;
        if ($parentId) {
            $parent = Account::query()->where('AccountID', $parentId)->first();
            if (!$parent)
                abort(422, 'الحساب الأب غير موجود');
            if (!$parent->is_group) {
                abort(422, 'لا يمكن إضافة أبناء تحت حساب نهائي. يجب اختيار مجموعة كأب.');
            }
        }

        $created = null;
        DB::transaction(function () use (&$data, &$created, $parentId) {
            // Create account directly; no Identifier anymore
            $account = Account::create([
                'AccountName' => $data['AccountName'],
                'AccountType' => $data['AccountType'],
                'IsActive' => $data['IsActive'] ?? true,
                'is_group' => (bool) ($data['is_group'] ?? false),
                'PhoneNumber' => $data['PhoneNumber'] ?? null,
                'Address' => $data['Address'] ?? null,
                'Notes' => $data['Notes'] ?? null,
                'ParentAccountID' => $parentId,
            ]);

            // Seed initial balances for cashbox
            if (in_array($data['AccountType'], ['Cashbox'], true)) {
                $currencies = Currency::all();
                foreach ($currencies as $currency) {
                    AccountBalance::create([
                        'AccountID' => $account->AccountID,
                        'CurrencyID' => $currency->CurrencyID,
                        'CurrentBalance' => 0,
                    ]);
                }
            }

            $created = $account;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'account' => [
                    'id' => $created->AccountID,
                    'name' => $created->AccountName,
                    'type' => $created->AccountType,
                    'has_children' => false,
                ],
            ]);
        }

        return redirect()->route('accounts.index')->with('success', 'تم الإنشاء بنجاح');
    }

    public function activate(Account $account)
    {
        $account->is_active = true; // يترجم إلى IsActive
        $account->save();
        return back()->with('success', 'تم تفعيل الحساب');
    }

    public function deactivate(Account $account)
    {
        $account->is_active = false; // يترجم إلى IsActive
        $account->save();
        return back()->with('success', 'تم تعطيل الحساب');
    }

    public function statement(Account $account)
    {
        // أرصدة العملات
        $account->load('balances.currency');

        // احسب رصيد الحركات لكل عملة (من واقع الأرصدة + حركات المدفوعات) لعرضه بوضوح
        $balancesMap = $account->balances->mapWithKeys(function ($b) {
            $curId = $b->currency->id ?? $b->currency->CurrencyID;
            $curCode = $b->currency->code ?? $b->currency->CurrencyCode ?? '#';
            $bal = $b->current_balance ?? $b->CurrentBalance ?? 0;
            return [$curId => ['code' => $curCode, 'balance' => (float) $bal]];
        });

        // معاملات مرتبطة بالحساب (فواتير)
        $transactions = \App\Models\Transaction::where('AccountID', $account->AccountID)
            ->orderByDesc('TransactionDate')
            ->get();

        // المدفوعات المرتبطة بالحساب (منه أو إليه)
        $payments = \App\Models\Payment::with(['fromAccount', 'toAccount', 'currency', 'user'])
            ->where('FromAccountID', $account->AccountID)
            ->orWhere('ToAccountID', $account->AccountID)
            ->orderByDesc('PaymentDate')
            ->get();

        // دمج النتائج في قائمة موحدة
        $entries = collect();

        foreach ($transactions as $t) {
            $entries->push([
                'date' => optional($t->TransactionDate),
                'kind' => 'transaction',
                'type' => $t->TransactionType,
                'label' => $t->type_label,
                'number' => $t->TransactionNumber,
                'amount' => (float) $t->TotalAmount,
                'link' => '#', // transactions module removed
            ]);
        }

        foreach ($payments as $p) {
            // توصيف مبسط
            $op = $p->type_label;
            $desc = $p->description ?: ("حركة من [" . ($p->fromAccount->AccountName ?? '') . "] إلى [" . ($p->toAccount->AccountName ?? '') . "]");
            $entries->push([
                'date' => optional($p->payment_date),
                'kind' => 'payment',
                'type' => $p->type_key,
                'label' => $op,
                'number' => $p->payment_number,
                'amount' => (float) $p->amount,
                'description' => $desc,
                'link' => '#', // payments module removed
            ]);
        }

        $entries = $entries->sortByDesc('date')->values();

        return view('accounts.statement', compact('account', 'entries'));
    }


}
