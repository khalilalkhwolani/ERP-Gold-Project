<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\JournalEntryRequest;
use App\Models\ChartAccount;
use App\Models\GlEntry;
use App\Models\GlEntryLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class JournalEntryController extends Controller
{
    public function index(Request $request)
    {
        $q = GlEntry::with('creator')
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $q->where('status', $request->string('status'));
        }
        if ($request->filled('from')) {
            $q->whereDate('entry_date', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $q->whereDate('entry_date', '<=', $request->date('to'));
        }
        if ($request->filled('no')) {
            $q->where('entry_no', 'like', '%'.$request->string('no').'%');
        }

        $entries = $q->paginate(20)->withQueryString();
        return view('journal_entries.index', compact('entries'));
    }

    public function create()
    {
        $accounts = ChartAccount::where('is_group', false)->orderBy('code')->get(['id','code','name']);
        $currencies = DB::table('currencies')->orderBy('CurrencyID')->get(['CurrencyID','CurrencyCode']);
        return view('journal_entries.create', compact('accounts','currencies'));
    }

    public function store(JournalEntryRequest $request)
    {
        $data = $request->validated();

        // Build lines and totals
        $lines = collect($data['lines'])
            ->map(function($l){
                $debit = (float)($l['debit'] ?? 0);
                $credit = (float)($l['credit'] ?? 0);
                if ($debit > 0 && $credit > 0) {
                    abort(422, 'لا يمكن أن يكون السطر مدينًا ودائنًا في نفس الوقت.');
                }
                if ($debit == 0 && $credit == 0) {
                    abort(422, 'السطر يجب أن يحتوي على مبلغ مدين أو دائن.');
                }
                return [
                    'account_id' => (int) $l['account_id'],
                    'debit' => $debit,
                    'credit' => $credit,
                    'memo' => $l['memo'] ?? null,
                ];
            })
            ->values();

        $totalDebit = (float) $lines->sum('debit');
        $totalCredit = (float) $lines->sum('credit');
        if (round($totalDebit - $totalCredit, 4) !== 0.0) {
            return back()->withInput()->withErrors(['lines' => 'القيد غير متوازن! يجب أن يتساوى إجمالي المدين مع إجمالي الدائن.']);
        }
        if ($totalDebit <= 0 || $totalCredit <= 0) {
            return back()->withInput()->withErrors(['lines' => 'يجب أن تكون المجاميع أكبر من صفر.']);
        }

        // Disallow group accounts in lines
        $groupAccount = ChartAccount::whereIn('id', $lines->pluck('account_id'))
            ->where('is_group', true)
            ->first();
        if ($groupAccount) {
            return back()->withInput()->withErrors(['lines' => 'لا يمكن استخدام حساب تجميعي في تفاصيل القيد: '.$groupAccount->code.' - '.$groupAccount->name]);
        }

        $entry = DB::transaction(function () use ($data, $lines, $totalDebit, $totalCredit) {
            $entryNo = 'JV-'.now()->format('Ymd').'-'.Str::padLeft((string) random_int(1, 9999), 4, '0');

            $entry = GlEntry::create([
                'entry_no' => $entryNo,
                'entry_date' => $data['entry_date'],
                'description' => $data['description'] ?? null,
                'currency_id' => (int) $data['currency_id'],
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'status' => 'draft',
                'created_by' => (int) Auth::user()->UserID,
            ]);

            foreach ($lines as $i => $l) {
                GlEntryLine::create([
                    'entry_id' => $entry->id,
                    'line_no' => $i + 1,
                    'account_id' => $l['account_id'],
                    'debit' => $l['debit'],
                    'credit' => $l['credit'],
                    'memo' => $l['memo'],
                ]);
            }

            return $entry;
        });

        return redirect()->route('journal_entries.show', $entry->id)
            ->with('success', 'تم إنشاء القيد كمسودة.');
    }

    public function show($id)
    {
        $entry = GlEntry::with(['lines.account','creator'])->findOrFail($id);
        return view('journal_entries.show', compact('entry'));
    }

    public function edit($id)
    {
        $entry = GlEntry::with('lines')->findOrFail($id);
        if ($entry->status !== 'draft') {
            return redirect()->route('journal_entries.show', $entry->id)
                ->with('error', 'لا يمكن تعديل قيد مُرحّل.');
        }
        $accounts = ChartAccount::where('is_group', false)->orderBy('code')->get(['id','code','name']);
        $currencies = DB::table('currencies')->orderBy('CurrencyID')->get(['CurrencyID','CurrencyCode']);
        return view('journal_entries.edit', compact('entry','accounts','currencies'));
    }

    public function update(JournalEntryRequest $request, $id)
    {
        $entry = GlEntry::with('lines')->findOrFail($id);
        if ($entry->status !== 'draft') {
            return redirect()->route('journal_entries.show', $entry->id)
                ->with('error', 'لا يمكن تعديل قيد مُرحّل.');
        }

        $data = $request->validated();
        $lines = collect($data['lines'])->map(function($l){
            $debit = (float)($l['debit'] ?? 0);
            $credit = (float)($l['credit'] ?? 0);
            if ($debit > 0 && $credit > 0) abort(422, 'لا يمكن أن يكون السطر مدينًا ودائنًا في نفس الوقت.');
            if ($debit == 0 && $credit == 0) abort(422, 'السطر يجب أن يحتوي على مبلغ مدين أو دائن.');
            return [
                'account_id' => (int) $l['account_id'],
                'debit' => $debit,
                'credit' => $credit,
                'memo' => $l['memo'] ?? null,
            ];
        })->values();

        $totalDebit = (float) $lines->sum('debit');
        $totalCredit = (float) $lines->sum('credit');
        if (round($totalDebit - $totalCredit, 4) !== 0.0) {
            return back()->withInput()->withErrors(['lines' => 'القيد غير متوازن! يجب أن يتساوى إجمالي المدين مع إجمالي الدائن.']);
        }
        if ($totalDebit <= 0 || $totalCredit <= 0) {
            return back()->withInput()->withErrors(['lines' => 'يجب أن تكون المجاميع أكبر من صفر.']);
        }

        $groupAccount = ChartAccount::whereIn('id', $lines->pluck('account_id'))
            ->where('is_group', true)
            ->first();
        if ($groupAccount) {
            return back()->withInput()->withErrors(['lines' => 'لا يمكن استخدام حساب تجميعي في تفاصيل القيد: '.$groupAccount->code.' - '.$groupAccount->name]);
        }

        DB::transaction(function () use ($entry, $data, $lines, $totalDebit, $totalCredit) {
            $entry->update([
                'entry_date' => $data['entry_date'],
                'description' => $data['description'] ?? null,
                'currency_id' => (int) $data['currency_id'],
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
            ]);

            // Replace lines
            GlEntryLine::where('entry_id', $entry->id)->delete();
            foreach ($lines as $i => $l) {
                GlEntryLine::create([
                    'entry_id' => $entry->id,
                    'line_no' => $i + 1,
                    'account_id' => $l['account_id'],
                    'debit' => $l['debit'],
                    'credit' => $l['credit'],
                    'memo' => $l['memo'],
                ]);
            }
        });

        return redirect()->route('journal_entries.show', $entry->id)
            ->with('success', 'تم تحديث القيد.');
    }

    public function post($id)
    {
        $entry = GlEntry::with('lines')->findOrFail($id);
        if ($entry->status === 'posted') {
            return back()->with('info', 'القيد مُرحّل بالفعل.');
        }
        if (!$entry->isBalanced()) {
            return back()->with('error', 'لا يمكن ترحيل قيد غير متوازن.');
        }

        DB::transaction(function () use ($entry) {
            $entry->update([
                'status' => 'posted',
                'posted_at' => now(),
            ]);
            // NOTE: No ledger aggregation table yet. Can update balances table later if needed.
        });

        return back()->with('success', 'تم ترحيل القيد.');
    }
}