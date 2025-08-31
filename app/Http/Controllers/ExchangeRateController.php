<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\Http\Request;

class ExchangeRateController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', ExchangeRate::class);
        $currencies = Currency::orderBy('CurrencyCode')->get();

        $rates = ExchangeRate::query()
            ->with(['baseCurrency', 'quoteCurrency'])
            ->orderByDesc('rate_date')
            ->orderBy('base_currency_id')
            ->paginate(20);

        return view('settings.exchange_rates.index', compact('currencies', 'rates'));
    }

    public function edit(ExchangeRate $exchangeRate)
    {
        $this->authorize('update', $exchangeRate);
        $currencies = Currency::orderBy('CurrencyCode')->get();
        return view('settings.exchange_rates.edit', compact('exchangeRate','currencies'));
    }

    public function update(Request $request, ExchangeRate $exchangeRate)
    {
        $this->authorize('update', $exchangeRate);
        $data = $request->validate([
            'base_currency_id'  => 'required|integer|exists:currencies,CurrencyID',
            'quote_currency_id' => 'required|integer|different:base_currency_id|exists:currencies,CurrencyID',
            'rate'              => 'nullable|numeric|min:0.00000001',
            'sell_price'        => 'nullable|numeric|min:0.00000001',
            'sell_min'          => 'nullable|numeric|min:0.00000001',
            'sell_max'          => 'nullable|numeric|min:0.00000001',
            'buy_price'         => 'nullable|numeric|min:0.00000001',
            'buy_min'           => 'nullable|numeric|min:0.00000001',
            'buy_max'           => 'nullable|numeric|min:0.00000001',
            'notes'             => 'nullable|string|max:500',
            'rate_date'         => 'required|date',
        ]);
        if (!($data['rate'] ?? null) && !($data['sell_price'] ?? null) && !($data['buy_price'] ?? null)) {
            return back()->withErrors(['rate' => 'يرجى إدخال سعر تحويل أو سعر بيع أو سعر شراء على الأقل'])->withInput();
        }
        $exchangeRate->update($data);
        return redirect()->route('settings.exchange_rates.index')->with('status', 'تم تحديث سعر الصرف');
    }

    public function destroy(ExchangeRate $exchangeRate)
    {
        $this->authorize('delete', $exchangeRate);
        $exchangeRate->delete();
        return back()->with('status', 'تم حذف سعر الصرف');
    }

    public function store(Request $request)
    {
        $this->authorize('create', ExchangeRate::class);
        $data = $request->validate([
            'base_currency_id'  => 'required|integer|exists:currencies,CurrencyID',
            'quote_currency_id' => 'required|integer|different:base_currency_id|exists:currencies,CurrencyID',
            'rate'              => 'nullable|numeric|min:0.00000001',
            'sell_price'        => 'nullable|numeric|min:0.00000001',
            'sell_min'          => 'nullable|numeric|min:0.00000001',
            'sell_max'          => 'nullable|numeric|min:0.00000001',
            'buy_price'         => 'nullable|numeric|min:0.00000001',
            'buy_min'           => 'nullable|numeric|min:0.00000001',
            'buy_max'           => 'nullable|numeric|min:0.00000001',
            'notes'             => 'nullable|string|max:500',
            'rate_date'         => 'required|date',
        ]);

        // على الأقل واحد من الحقول العددية يجب أن يُملأ
        if (!($data['rate'] ?? null) && !($data['sell_price'] ?? null) && !($data['buy_price'] ?? null)) {
            return back()->withErrors(['rate' => 'يرجى إدخال سعر تحويل أو سعر بيع أو سعر شراء على الأقل'])->withInput();
        }

        ExchangeRate::updateOrCreate(
            [
                'base_currency_id'  => $data['base_currency_id'],
                'quote_currency_id' => $data['quote_currency_id'],
                'rate_date'         => $data['rate_date'],
            ],
            [
                'rate'       => $data['rate'] ?? null,
                'sell_price' => $data['sell_price'] ?? null,
                'sell_min'   => $data['sell_min'] ?? null,
                'sell_max'   => $data['sell_max'] ?? null,
                'buy_price'  => $data['buy_price'] ?? null,
                'buy_min'    => $data['buy_min'] ?? null,
                'buy_max'    => $data['buy_max'] ?? null,
                'notes'      => $data['notes'] ?? null,
                'is_manual'  => true,
                'created_by' => auth()->id(),
            ]
        );

        return back()->with('status', 'تم حفظ سعر الصرف بنجاح');
    }
}