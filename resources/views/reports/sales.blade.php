@extends('layouts.app')
@section('title', 'تقرير المبيعات')
@section('content')
<div class="container-fluid py-3">
    <!-- Header -->
    <div class="mb-3 p-3 rounded-3" style="background: linear-gradient(90deg, var(--primary) 0%, var(--bg-dark) 100%); color: var(--primary-gold); border: 1px solid var(--border);">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-receipt"></i>
                <h5 class="m-0">تقرير المبيعات</h5>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-sm btn-outline-light" style="border-color: var(--border); color: var(--primary-gold)"><i class="fas fa-file-csv me-1"></i> CSV</a>
                <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn btn-sm btn-outline-light" style="border-color: var(--border); color: var(--primary-gold)"><i class="fas fa-file-excel me-1"></i> Excel</a>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <form method="get" class="card border-0 shadow-sm mb-3" style="border: 1px solid var(--border);">
        <div class="card-body row g-3">
            <div class="col-md-3">
                <label class="form-label">من تاريخ</label>
                <input type="date" name="from" value="{{ $from }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">إلى تاريخ</label>
                <input type="date" name="to" value="{{ $to }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">تجميع حسب</label>
                <select name="group" class="form-select">
                    <option value="day" {{ request('group','day')==='day'?'selected':'' }}>اليوم</option>
                    <option value="week" {{ request('group')==='week'?'selected':'' }}>الأسبوع</option>
                    <option value="month" {{ request('group')==='month'?'selected':'' }}>الشهر</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">العملة</label>
                <select name="currency_id" class="form-select">
                    <option value="">كل العملات</option>
                    @php
                        $currencyList = \DB::table('currencies')->orderBy('CurrencyName')->pluck('CurrencyName','CurrencyID');
                    @endphp
                    @foreach($currencyList as $id => $name)
                        <option value="{{ $id }}" {{ (string)request('currency_id')===(string)$id ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i> تطبيق</button>
            </div>
        </div>
    </form>

    <!-- Summary Cards -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0" style="border: 1px solid var(--border);">
                <div class="card-body">
                    <div class="text-muted small">إجمالي المبيعات</div>
                    <div class="fs-5 fw-bold">{{ number_format(($totals['sales_total'] ?? 0),2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0" style="border: 1px solid var(--border);">
                <div class="card-body">
                    <div class="text-muted small">عدد الفواتير</div>
                    <div class="fs-5 fw-bold">{{ number_format(($totals['invoice_count'] ?? 0)) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0" style="border: 1px solid var(--border);">
                <div class="card-body">
                    <div class="text-muted small">متوسط الفاتورة</div>
                    <div class="fs-5 fw-bold">{{ number_format(($totals['avg_invoice'] ?? 0),2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm border-0" style="border: 1px solid var(--border);">
                <div class="card-body">
                    <div class="text-muted small">المرتجعات (صافي)</div>
                    <div class="fs-5 fw-bold">{{ number_format(($totals['returns_total'] ?? 0),2) }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Table: grouped by period -->
    <div class="card border-0 shadow-sm" style="border: 1px solid var(--border);">
        <div class="card-header py-2" style="background: linear-gradient(90deg, var(--primary) 0%, var(--bg-dark) 100%); color: var(--primary-gold); border-bottom: 1px solid var(--border);">
            <h6 class="m-0"><i class="fas fa-table me-2"></i> الملخص</h6>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>الفترة</th>
                        <th>العملة</th>
                        <th>عدد الفواتير</th>
                        <th>إجمالي المبيعات</th>
                        <th>إجمالي المرتجعات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                        <tr>
                            <td>{{ $r->period }}</td>
                            <td>{{ $r->currency_name }}</td>
                            <td>{{ number_format($r->invoice_count) }}</td>
                            <td>{{ number_format($r->sales_total, 2) }}</td>
                            <td>{{ number_format($r->returns_total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-4">لا توجد بيانات</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Best/Worst products, by category, by customer, by user/pos -->
    <div class="row g-3 mt-3">
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100" style="border: 1px solid var(--border);">
                <div class="card-header py-2" style="background: linear-gradient(90deg, var(--primary) 0%, var(--bg-dark) 100%); color: var(--primary-gold); border-bottom: 1px solid var(--border);">
                    <h6 class="m-0"><i class="fas fa-trophy me-2"></i> أفضل/أقل المنتجات دوراناً</h6>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>المنتج</th>
                                <th>الكمية</th>
                                <th>المبلغ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topProducts as $p)
                                <tr><td>{{ $p->product }}</td><td>{{ number_format($p->qty,3) }}</td><td>{{ number_format($p->amount,2) }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center py-3">لا توجد بيانات</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100" style="border: 1px solid var(--border);">
                <div class="card-header py-2" style="background: linear-gradient(90deg, var(--primary) 0%, var(--bg-dark) 100%); color: var(--primary-gold); border-bottom: 1px solid var(--border);">
                    <h6 class="m-0"><i class="fas fa-tags me-2"></i> المبيعات حسب الفئة</h6>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>الفئة</th>
                                <th>الكمية</th>
                                <th>المبلغ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($byCategory as $c)
                                <tr><td>{{ $c->category }}</td><td>{{ number_format($c->qty,3) }}</td><td>{{ number_format($c->amount,2) }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center py-3">لا توجد بيانات</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100" style="border: 1px solid var(--border);">
                <div class="card-header py-2" style="background: linear-gradient(90deg, var(--primary) 0%, var(--bg-dark) 100%); color: var(--primary-gold); border-bottom: 1px solid var(--border);">
                    <h6 class="m-0"><i class="fas fa-users me-2"></i> المبيعات حسب العملاء</h6>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>العميل</th>
                                <th>العدد</th>
                                <th>المبلغ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($byCustomer as $c)
                                <tr><td>{{ $c->customer }}</td><td>{{ number_format($c->cnt) }}</td><td>{{ number_format($c->amount,2) }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center py-3">لا توجد بيانات</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm h-100" style="border: 1px solid var(--border);">
                <div class="card-header py-2" style="background: linear-gradient(90deg, var(--primary) 0%, var(--bg-dark) 100%); color: var(--primary-gold); border-bottom: 1px solid var(--border);">
                    <h6 class="m-0"><i class="fas fa-user-check me-2"></i> المبيعات حسب المستخدم/نقطة البيع</h6>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>المستخدم</th>
                                <th>العدد</th>
                                <th>المبلغ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($byUser as $u)
                                <tr><td>{{ $u->user }}</td><td>{{ number_format($u->cnt) }}</td><td>{{ number_format($u->amount,2) }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center py-3">لا توجد بيانات</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection