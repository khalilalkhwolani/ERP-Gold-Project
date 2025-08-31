@extends('layouts.app')
@section('title', 'تعديل سعر صرف')
@section('content')
<div class="container-fluid py-3">
    <div class="mb-3 p-3 rounded-3" style="background: linear-gradient(90deg, var(--primary) 0%, var(--bg-dark) 100%); color: var(--primary-gold); border: 1px solid var(--border);">
        <div class="d-flex align-items-center justify-content-between">
            <h5 class="m-0"><i class="fas fa-edit me-2"></i>تعديل سعر صرف</h5>
            <a href="{{ route('settings.exchange_rates.index') }}" class="btn btn-sm btn-outline-light">عودة</a>
        </div>
    </div>

    <div class="card border-0 shadow-sm" style="border: 1px solid var(--border);">
        <div class="card-body">
            <form method="POST" action="{{ route('settings.exchange_rates.update', $exchangeRate) }}" class="row g-3">
                @csrf
                @method('PUT')

                <div class="col-md-6">
                    <label class="form-label fw-semibold">من (العملة الأساسية)</label>
                    <select name="base_currency_id" class="form-select" required>
                        @foreach($currencies as $c)
                            <option value="{{ $c->CurrencyID }}" {{ $exchangeRate->base_currency_id==$c->CurrencyID?'selected':'' }}>{{ $c->CurrencyCode }} - {{ $c->CurrencyName }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">إلى (العملة المقابلة)</label>
                    <select name="quote_currency_id" class="form-select" required>
                        @foreach($currencies as $c)
                            <option value="{{ $c->CurrencyID }}" {{ $exchangeRate->quote_currency_id==$c->CurrencyID?'selected':'' }}>{{ $c->CurrencyCode }} - {{ $c->CurrencyName }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">التاريخ</label>
                    <input type="date" name="rate_date" class="form-control" value="{{ $exchangeRate->rate_date->format('Y-m-d') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">سعر التحويل المباشر</label>
                    <input type="number" name="rate" step="0.00000001" min="0.00000001" class="form-control" value="{{ $exchangeRate->rate }}">
                </div>

                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#fff0f0;border:1px solid var(--border)">
                        <div class="fw-bold mb-2">سعر البيع</div>
                        <div class="row g-2">
                            <div class="col-12"><input type="number" name="sell_price" step="0.00000001" min="0.00000001" class="form-control" value="{{ $exchangeRate->sell_price }}" placeholder="سعر البيع"></div>
                            <div class="col-6"><input type="number" name="sell_min" step="0.00000001" min="0.00000001" class="form-control" value="{{ $exchangeRate->sell_min }}" placeholder="أقل سعر بيع"></div>
                            <div class="col-6"><input type="number" name="sell_max" step="0.00000001" min="0.00000001" class="form-control" value="{{ $exchangeRate->sell_max }}" placeholder="أعلى سعر بيع"></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#f0fbff;border:1px solid var(--border)">
                        <div class="fw-bold mb-2">سعر الشراء</div>
                        <div class="row g-2">
                            <div class="col-12"><input type="number" name="buy_price" step="0.00000001" min="0.00000001" class="form-control" value="{{ $exchangeRate->buy_price }}" placeholder="سعر الشراء"></div>
                            <div class="col-6"><input type="number" name="buy_min" step="0.00000001" min="0.00000001" class="form-control" value="{{ $exchangeRate->buy_min }}" placeholder="أقل سعر شراء"></div>
                            <div class="col-6"><input type="number" name="buy_max" step="0.00000001" min="0.00000001" class="form-control" value="{{ $exchangeRate->buy_max }}" placeholder="أعلى سعر شراء"></div>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold">ملاحظات</label>
                    <input type="text" name="notes" class="form-control" maxlength="500" value="{{ $exchangeRate->notes }}">
                </div>

                <div class="col-12">
                    <button class="btn btn-primary"><i class="fas fa-save me-2"></i>تحديث</button>
                    <a class="btn btn-secondary" href="{{ route('settings.exchange_rates.index') }}">إلغاء</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection