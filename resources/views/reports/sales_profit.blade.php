@extends('layouts.app')
@section('title', 'تقرير المبيعات والأرباح')

@push('head')
<style>
    /* CSS Variables */
    :root {
        --primary: #041F28;
        --primary-dark: #0a2f3a;
        --secondary: #1a4f5a;
        --gold: #d4af37;
        --gold-dark: #b8941f;
        --gold-light: #e5c873;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --info: #3b82f6;
        --light: #f8f9fa;
        --white: #ffffff;
        --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
        --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.12);
        --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.16);
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    body {
        background-color: #f8fafc;
        font-family: 'Inter', 'Segoe UI', sans-serif;
        direction: rtl;
        color: #334155;
    }

    /* Page Header */
    .page-header {
        background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
        color: var(--primary);
        padding: 2rem;
        border-radius: 12px;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-lg);
        position: relative;
        overflow: hidden;
    }

    .page-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.2) 0%, transparent 70%);
    }

    .page-header h1 {
        margin: 0;
        font-size: 1.75rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        position: relative;
        z-index: 1;
    }

    .page-header h1 i {
        margin-left: 1rem;
        font-size: 1.5rem;
        color: var(--primary);
    }

    .page-header p {
        margin: 0.5rem 0 0 0;
        opacity: 0.8;
        font-size: 0.95rem;
        position: relative;
        z-index: 1;
    }

    /* Filter Card */
    .filter-card {
        background: var(--white);
        border-radius: 12px;
        box-shadow: var(--shadow-md);
        border: none;
        margin-bottom: 2rem;
    }

    .filter-card .card-header {
        background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
        color: var(--primary);
        border-radius: 12px 12px 0 0;
        border: none;
        padding: 1rem 1.5rem;
    }

    .filter-card .card-header h5 {
        margin: 0;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .filter-card .card-header i {
        margin-left: 0.5rem;
        color: var(--primary);
    }

    .filter-card .card-body {
        padding: 1.5rem;
    }

    /* Form Controls */
    .form-label {
        font-weight: 600;
        color: var(--primary);
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }

    .form-control, .form-select {
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.75rem 1rem;
        font-size: 0.9rem;
        transition: var(--transition);
        background-color: var(--white);
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--gold);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        outline: none;
    }

    /* Action Buttons */
    .btn-gold {
        background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
        border: none;
        color: var(--primary);
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }

    .btn-gold:hover {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: var(--gold);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-gold i {
        margin-left: 0.5rem;
        color: var(--primary);
    }

    .btn-gold:hover i {
        color: var(--gold);
    }

    .btn-outline-gold {
        border: 2px solid var(--gold);
        color: var(--gold);
        background: transparent;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }

    .btn-outline-gold:hover {
        background: var(--gold);
        color: var(--primary);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-outline-gold i {
        margin-left: 0.5rem;
    }

    /* Summary Cards */
    .summary-card {
        background: var(--white);
        border-radius: 12px;
        box-shadow: var(--shadow-sm);
        border: none;
        margin-bottom: 1rem;
    }

    .summary-card .card-body {
        padding: 1.5rem;
        text-align: center;
    }

    .summary-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        font-size: 1.5rem;
        color: var(--white);
    }

    .summary-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 0.25rem;
    }

    .summary-label {
        font-size: 0.9rem;
        color: #6b7280;
        font-weight: 500;
    }

    /* Results Card */
    .results-card {
        background: var(--white);
        border-radius: 12px;
        box-shadow: var(--shadow-md);
        border: none;
    }

    .results-card .card-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: var(--white);
        border-radius: 12px 12px 0 0;
        border: none;
        padding: 1rem 1.5rem;
    }

    .results-card .card-header h5 {
        margin: 0;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .results-card .card-header i {
        margin-left: 0.5rem;
        color: var(--gold);
    }

    /* Table Styles */
    .table {
        margin-bottom: 0;
    }

    .table th {
        background-color: var(--light);
        color: var(--primary);
        font-weight: 600;
        border-bottom: 2px solid var(--primary);
        padding: 1rem;
        text-align: center;
    }

    .table td {
        padding: 0.75rem 1rem;
        vertical-align: middle;
        border-bottom: 1px solid #e2e8f0;
    }

    .table tbody tr:hover {
        background-color: rgba(212, 175, 55, 0.02);
    }

    /* Profit Indicators */
    .profit-positive {
        color: var(--success);
        font-weight: 600;
    }

    .profit-negative {
        color: var(--danger);
        font-weight: 600;
    }

    .profit-zero {
        color: #6b7280;
        font-weight: 500;
    }

    /* Totals Row */
    .totals-row {
        background-color: var(--light);
        font-weight: 700;
        font-size: 1.1rem;
    }

    .totals-row td {
        border-top: 3px solid var(--gold);
        border-bottom: 3px solid var(--gold);
    }

    /* Invoice Links */
    .invoice-link {
        color: var(--info);
        text-decoration: none;
        font-weight: 600;
    }

    .invoice-link:hover {
        color: var(--primary);
        text-decoration: underline;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .page-header {
            padding: 1rem;
        }
        
        .page-header h1 {
            font-size: 1.5rem;
        }
        
        .filter-card .card-body {
            padding: 1rem;
        }
        
        .table-responsive {
            font-size: 0.875rem;
        }
        
        .summary-card .card-body {
            padding: 1rem;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h1>
                    <i class="fas fa-chart-pie"></i>
                    <span>تقرير المبيعات والأرباح</span>
                </h1>
                <p>تحليل أداء المبيعات من منظور مالي وتجاري وقياس ربحية العمليات</p>
            </div>
            <div class="d-none d-md-block">
                <i class="fas fa-coins" style="font-size: 3rem; opacity: 0.2; color: var(--primary);"></i>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card filter-card">
        <div class="card-header">
            <h5>
                <i class="fas fa-filter"></i>
                فلاتر التقرير
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" id="salesProfitForm">
                <div class="row g-3">
                    <!-- Date From -->
                    <div class="col-md-3">
                        <label class="form-label">من تاريخ</label>
                        <input type="date" name="from_date" class="form-control" 
                               value="{{ request('from_date', date('Y-m-01')) }}" required>
                    </div>

                    <!-- Date To -->
                    <div class="col-md-3">
                        <label class="form-label">إلى تاريخ</label>
                        <input type="date" name="to_date" class="form-control" 
                               value="{{ request('to_date', date('Y-m-d')) }}" required>
                    </div>

                    <!-- User -->
                    <div class="col-md-3">
                        <label class="form-label">موظف المبيعات</label>
                        <select name="user_id" class="form-select">
                            <option value="">كل الموظفين</option>
                            @foreach($users ?? [] as $user)
                                <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                    {{ $user->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Customer -->
                    <div class="col-md-3">
                        <label class="form-label">العميل</label>
                        <select name="customer_id" class="form-select">
                            <option value="">كل العملاء</option>
                            @foreach($customers ?? [] as $customer)
                                <option value="{{ $customer->id }}" {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                    {{ $customer->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div class="col-12">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-gold">
                                <i class="fas fa-chart-line"></i>
                                عرض التقرير
                            </button>
                            <button type="button" class="btn btn-outline-gold" onclick="printReport()">
                                <i class="fas fa-print"></i>
                                طباعة
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if(request()->has('from_date') && request()->has('to_date'))
    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body">
                    <div class="summary-icon" style="background: linear-gradient(135deg, var(--success), #059669);">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <div class="summary-value">{{ number_format($summary['total_sales'] ?? 0, 2) }}</div>
                    <div class="summary-label">إجمالي المبيعات</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body">
                    <div class="summary-icon" style="background: linear-gradient(135deg, var(--warning), #d97706);">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="summary-value">{{ number_format($summary['total_cost'] ?? 0, 2) }}</div>
                    <div class="summary-label">إجمالي التكلفة</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body">
                    <div class="summary-icon" style="background: linear-gradient(135deg, var(--gold), var(--gold-dark));">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="summary-value profit-{{ ($summary['total_profit'] ?? 0) >= 0 ? 'positive' : 'negative' }}">
                        {{ number_format($summary['total_profit'] ?? 0, 2) }}
                    </div>
                    <div class="summary-label">إجمالي الربح</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body">
                    <div class="summary-icon" style="background: linear-gradient(135deg, var(--info), #1e40af);">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div class="summary-value">{{ $summary['invoice_count'] ?? 0 }}</div>
                    <div class="summary-label">عدد الفواتير</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Results Card -->
    <div class="card results-card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5>
                    <i class="fas fa-table"></i>
                    تفاصيل المبيعات والأرباح
                </h5>
                <div class="text-end">
                    <small class="opacity-75">
                        الفترة: {{ request('from_date') }} إلى {{ request('to_date') }}
                    </small>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">رقم الفاتورة</th>
                            <th>التاريخ</th>
                            <th>العميل</th>
                            <th>المستخدم</th>
                            <th class="text-end">إجمالي الفاتورة</th>
                            <th class="text-end">التكلفة</th>
                            <th class="text-end">الربح</th>
                            <th class="text-end pe-4">نسبة الربح</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sales ?? [] as $sale)
                            <tr>
                                <td class="ps-4">
                                    <a href="{{ route('sales.show', $sale->transaction_id) }}" class="invoice-link">
                                        {{ $sale->invoice_number }}
                                    </a>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ \Carbon\Carbon::parse($sale->transaction_date)->format('Y/m/d') }}</div>
                                    <div class="small text-muted">{{ \Carbon\Carbon::parse($sale->transaction_date)->format('H:i') }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $sale->customer_name }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $sale->user_name }}</div>
                                </td>
                                <td class="text-end">
                                    <span class="fw-bold text-primary">{{ number_format($sale->total_amount, 2) }}</span>
                                    <small class="text-muted d-block">ريال</small>
                                </td>
                                <td class="text-end">
                                    <span class="fw-bold text-warning">{{ number_format($sale->total_cost, 2) }}</span>
                                    <small class="text-muted d-block">ريال</small>
                                </td>
                                <td class="text-end">
                                    <span class="fw-bold {{ $sale->profit >= 0 ? 'profit-positive' : 'profit-negative' }}">
                                        {{ number_format($sale->profit, 2) }}
                                    </span>
                                    <small class="text-muted d-block">ريال</small>
                                </td>
                                <td class="text-end pe-4">
                                    @php
                                        $profitMargin = $sale->total_amount > 0 ? ($sale->profit / $sale->total_amount) * 100 : 0;
                                    @endphp
                                    <span class="fw-bold {{ $profitMargin >= 0 ? 'profit-positive' : 'profit-negative' }}">
                                        {{ number_format($profitMargin, 1) }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fs-1 d-block mb-3"></i>
                                    لا توجد مبيعات في الفترة المحددة
                                </td>
                            </tr>
                        @endforelse

                        @if(count($sales ?? []) > 0)
                        <tr class="totals-row">
                            <td colspan="4" class="ps-4 fw-bold">الإجمالي</td>
                            <td class="text-end fw-bold">{{ number_format($summary['total_sales'] ?? 0, 2) }} ريال</td>
                            <td class="text-end fw-bold">{{ number_format($summary['total_cost'] ?? 0, 2) }} ريال</td>
                            <td class="text-end fw-bold {{ ($summary['total_profit'] ?? 0) >= 0 ? 'profit-positive' : 'profit-negative' }}">
                                {{ number_format($summary['total_profit'] ?? 0, 2) }} ريال
                            </td>
                            <td class="text-end pe-4 fw-bold">
                                @php
                                    $totalMargin = ($summary['total_sales'] ?? 0) > 0 ? (($summary['total_profit'] ?? 0) / ($summary['total_sales'] ?? 0)) * 100 : 0;
                                @endphp
                                <span class="{{ $totalMargin >= 0 ? 'profit-positive' : 'profit-negative' }}">
                                    {{ number_format($totalMargin, 1) }}%
                                </span>
                            </td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <script>
    function printReport() {
        const form = document.getElementById('salesProfitForm');
        const formData = new FormData(form);

        const params = new URLSearchParams();
        for (let [key, value] of formData.entries()) {
            if (value) params.append(key, value);
        }
        params.append('print', '1');

        const printUrl = `${window.location.pathname}?${params.toString()}`;
        window.open(printUrl, '_blank', 'width=800,height=600');
    }
    </script>

@endsection
