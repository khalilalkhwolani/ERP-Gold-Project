@extends('layouts.app')

@section('content')
<div class="container">
    <h3 class="mb-3">أسعار تحويل العملات</h3>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- نموذج الإدخال الرئيسي: إدخال يدوي فقط --}}
    <form method="post" action="{{ route('settings.exchange_rates.save') }}" class="card p-3 mb-4">
        @csrf
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">تاريخ السعر</label>
                <input type="date" name="rate_date" class="form-control" value="{{ $dateFrom ?? now()->toDateString() }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">تحويل من عملة</label>
                <select name="from_currency_id" class="form-select">
                    @foreach($currencies as $c)
                        <option value="{{ $c->CurrencyID }}">{{ $c->CurrencyName }} ({{ $c->CurrencyCode }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">إلى العملة</label>
                <select name="to_currency_id" class="form-select">
                    @foreach($currencies as $c)
                        <option value="{{ $c->CurrencyID }}">{{ $c->CurrencyName }} ({{ $c->CurrencyCode }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">سعر التحويل</label>
                <input type="number" step="0.00000001" min="0" name="direct_rate" class="form-control" placeholder="0.00000000">
            </div>
        </div>

        <div class="row g-3 mt-2">
            <div class="col-md-6 p-3 rounded" style="background:#eef7ff">
                <h6 class="mb-2">سعر الشراء</h6>
                <input type="number" name="buy_rate" step="0.00000001" min="0" class="form-control mb-2" placeholder="سعر الشراء">
                <input type="number" name="buy_rate_min" step="0.00000001" min="0" class="form-control mb-2" placeholder="أقل سعر شراء">
                <input type="number" name="buy_rate_max" step="0.00000001" min="0" class="form-control" placeholder="أعلى سعر شراء">
            </div>
            <div class="col-md-6 p-3 rounded" style="background:#ffeef0">
                <h6 class="mb-2">سعر البيع</h6>
                <input type="number" name="sell_rate" step="0.00000001" min="0" class="form-control mb-2" placeholder="سعر البيع">
                <input type="number" name="sell_rate_min" step="0.00000001" min="0" class="form-control mb-2" placeholder="أقل سعر بيع">
                <input type="number" name="sell_rate_max" step="0.00000001" min="0" class="form-control" placeholder="أعلى سعر بيع">
            </div>
        </div>

        <div class="mt-2">
            <label class="form-label">ملاحظات</label>
            <input type="text" name="notes" class="form-control" placeholder="ملاحظات اختيارية">
        </div>

        <div class="mt-3">
            <button class="btn btn-primary">
                <i class="fas fa-plus"></i> إضافة سعر صرف
            </button>
        </div>
    </form>

    {{-- فلاتر السجل التاريخي: افتراضي اليوم فقط مع مدى تاريخ --}}
    <form method="get" action="{{ route('settings.exchange_rates.index') }}" class="row g-2 align-items-end mb-2">
        <div class="col-auto">
            <label class="form-label">من تاريخ</label>
            <input type="date" name="date_from" class="form-control" value="{{ $dateFrom }}">
        </div>
        <div class="col-auto">
            <label class="form-label">إلى تاريخ</label>
            <input type="date" name="date_to" class="form-control" value="{{ $dateTo }}">
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-secondary">تطبيق الفلتر</button>
        </div>
    </form>

    {{-- الشبكة السفلية: السجل التاريخي --}}
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th>التاريخ</th>
                    <th>من</th>
                    <th>إلى</th>
                    <th>Direct</th>
                    <th>شراء (min - max)</th>
                    <th>بيع (min - max)</th>
                    <th>المستخدم</th>
                    <th>أُدخل في</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rates as $r)
                    <tr>
                        <td>{{ $r->rate_date }}</td>
                        <td>{{ $r->from_name }} ({{ $r->from_code }})</td>
                        <td>{{ $r->to_name }} ({{ $r->to_code }})</td>
                        <td>{{ $r->direct_rate }}</td>
                        <td>{{ $r->buy_rate }} @if(!is_null($r->buy_rate_min) || !is_null($r->buy_rate_max)) ({{ $r->buy_rate_min }} - {{ $r->buy_rate_max }}) @endif</td>
                        <td>{{ $r->sell_rate }} @if(!is_null($r->sell_rate_min) || !is_null($r->sell_rate_max)) ({{ $r->sell_rate_min }} - {{ $r->sell_rate_max }}) @endif</td>
                        <td>{{ $r->user_name }}</td>
                        <td>{{ $r->created_at }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">لا توجد سجلات</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $rates->withQueryString()->links() }}
</div>
@endsection