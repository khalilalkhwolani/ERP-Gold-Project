<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\ExchangeRate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schema;

class ExchangeRateController extends Controller
{
    public function index(Request $request)
    {
        // Filters: default show 'today only', but support date range
        $today = now()->toDateString();
        $dateFrom = $request->input('date_from', $today);
        $dateTo   = $request->input('date_to', $today);

        // All currencies for selects
        $currencies = DB::table('currencies')
            ->orderBy('CurrencyCode')
            ->get(['CurrencyID','CurrencyCode','CurrencyName']);

        // History grid with filters
        $rates = DB::table('exchange_rates as er')
            ->join('currencies as c1', 'c1.CurrencyID', '=', 'er.from_currency_id')
            ->join('currencies as c2', 'c2.CurrencyID', '=', 'er.to_currency_id')
            ->leftJoin('users as u', 'u.UserID', '=', 'er.user_id')
            ->when($dateFrom, fn($q)=>$q->whereDate('er.rate_date','>=',$dateFrom))
            ->when($dateTo,   fn($q)=>$q->whereDate('er.rate_date','<=',$dateTo))
            ->orderByDesc('er.rate_date')
            ->orderByDesc('er.created_at')
            ->selectRaw('er.*, c1.CurrencyName as from_name, c1.CurrencyCode as from_code, c2.CurrencyName as to_name, c2.CurrencyCode as to_code, u.FullName as user_name')
            ->paginate(20);

        return view('settings.exchange_rates.index', [
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'currencies' => $currencies,
            'rates' => $rates,
        ]);
    }

    public function save(Request $request)
    {
        $row = $request->all();

        $v = Validator::make($row, [
            'rate_date' => ['required','date'],
            'from_currency_id' => ['required','integer','different:to_currency_id'],
            'to_currency_id' => ['required','integer'],
            'direct_rate' => ['required','numeric','gt:0'],

            'buy_rate' => ['required','numeric','gt:0'],
            'buy_rate_min' => ['nullable','numeric','gte:0','lte:buy_rate'],
            'buy_rate_max' => ['nullable','numeric','gte:buy_rate'],

            'sell_rate' => ['required','numeric','gt:0'],
            'sell_rate_min' => ['nullable','numeric','gte:0','lte:sell_rate'],
            'sell_rate_max' => ['nullable','numeric','gte:sell_rate'],

            'notes' => ['nullable','string','max:255'],
        ]);
        $v->validate();

        DB::transaction(function () use ($row) {
            DB::table('exchange_rates')->updateOrInsert(
                [
                    'from_currency_id' => (int) $row['from_currency_id'],
                    'to_currency_id'   => (int) $row['to_currency_id'],
                    'rate_date'        => $row['rate_date'],
                ],
                [
                    'direct_rate'   => (float) $row['direct_rate'],
                    'buy_rate'      => (float) $row['buy_rate'],
                    'buy_rate_min'  => isset($row['buy_rate_min']) ? (float) $row['buy_rate_min'] : null,
                    'buy_rate_max'  => isset($row['buy_rate_max']) ? (float) $row['buy_rate_max'] : null,
                    'sell_rate'     => (float) $row['sell_rate'],
                    'sell_rate_min' => isset($row['sell_rate_min']) ? (float) $row['sell_rate_min'] : null,
                    'sell_rate_max' => isset($row['sell_rate_max']) ? (float) $row['sell_rate_max'] : null,
                    'notes'         => $row['notes'] ?? null,
                    'user_id'       => auth()->id(),
                    'updated_at'    => now(),
                    'created_at'    => now(),
                ]
            );
        });

        return back()->with('success', 'تم حفظ سعر الصرف بنجاح.');
    }
}