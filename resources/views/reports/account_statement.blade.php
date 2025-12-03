@extends('layouts.app')

@section('title', 'كشف الحساب')

@push('head')
<style>
    :root {
        --primary-dark: #0A3A4A;
        --primary-medium: #1e5a6b;
        --gold: #d4af37;
        --success: #059669;
        --danger: #dc2626;
        --warning: #d97706;
        --info: #0284c7;
        --white: #ffffff;
        --gray-50: #f9fafb;
        --gray-100: #f3f4f6;
        --gray-200: #e5e7eb;
        --gray-600: #4b5563;
        --gray-700: #374151;
        --gray-800: #1f2937;
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        --radius-lg: 0.75rem;
        --transition: all 0.3s ease;
    }

    body {
        background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* Page Header */
    .page-header {
        background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-medium) 100%);
        color: white;
        padding: 2rem;
        border-radius: var(--radius-lg);
        margin-bottom: 2rem;
        box-shadow: var(--shadow-lg);
        position: relative;
        overflow: hidden;
    }

    .page-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        animation: float 6s ease-in-out infinite;
    }

    @keyframes float {
        0%, 100% { transform: translateY(0px) rotate(0deg); }
        50% { transform: translateY(-20px) rotate(180deg); }
    }

    .page-title {
        font-size: 2.5rem;
        font-weight: 700;
        margin: 0;
        position: relative;
        z-index: 1;
        text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }

    .page-subtitle {
        font-size: 1.1rem;
        opacity: 0.9;
        margin-top: 0.5rem;
        position: relative;
        z-index: 1;
    }

    /* Filter Section */
    .filter-section {
        background: white;
        border-radius: var(--radius-lg);
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
    }

    .filter-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--gray-800);
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .filter-title i {
        color: var(--gold);
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-label {
        font-weight: 600;
        color: var(--gray-700);
        margin-bottom: 0.5rem;
        display: block;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid var(--gray-200);
        border-radius: var(--radius-lg);
        font-size: 1rem;
        transition: var(--transition);
        background: white;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--gold);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
    }

    .form-select {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
        background-position: left 0.75rem center;
        background-repeat: no-repeat;
        background-size: 1.5em 1.5em;
        padding-left: 3rem;
        appearance: none;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--gold) 0%, #b8941f 100%);
        color: white;
        border: none;
        padding: 0.75rem 2rem;
        border-radius: var(--radius-lg);
        font-weight: 600;
        font-size: 1rem;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-primary:hover {
        background: linear-gradient(135deg, #b8941f 0%, var(--gold) 100%);
        transform: translateY(-2px);
        box-shadow: var(--shadow-lg);
    }

    .btn-secondary {
        background: linear-gradient(135deg, var(--gray-600) 0%, var(--gray-700) 100%);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: var(--radius-lg);
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-secondary:hover {
        background: linear-gradient(135deg, var(--gray-700) 0%, var(--gray-800) 100%);
        transform: translateY(-1px);
    }

    /* Results Section */
    .results-section {
        background: white;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        border: 1px solid var(--gray-200);
        overflow: hidden;
    }

    .results-header {
        background: linear-gradient(135deg, var(--gray-50) 0%, white 100%);
        padding: 1.5rem 2rem;
        border-bottom: 2px solid var(--gray-100);
    }

    .results-title {
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--gray-800);
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .results-title i {
        color: var(--info);
    }

    /* Table Enhancements */
    .balance-column {
        background: var(--gray-50);
        color: var(--gray-800);
        font-weight: 700;
        text-align: center;
        border-left: 3px solid var(--gold);
    }

    .balance-value {
        font-family: 'Courier New', monospace;
        font-size: 1rem;
        font-weight: 700;
    }

    .totals-row {
        background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary-medium) 100%);
        color: white;
        font-weight: 700;
        font-size: 1.1rem;
    }

    .totals-row td {
        padding: 1rem;
        border: none;
    }

    .operation-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 1rem;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .operation-receipt {
        background: rgba(5, 150, 105, 0.1);
        color: var(--success);
        border: 1px solid rgba(5, 150, 105, 0.2);
    }

    .operation-payment {
        background: rgba(220, 38, 38, 0.1);
        color: var(--danger);
        border: 1px solid rgba(220, 38, 38, 0.2);
    }

    .operation-sale {
        background: rgba(212, 175, 55, 0.1);
        color: var(--gold);
        border: 1px solid rgba(212, 175, 55, 0.2);
    }

    .operation-purchase {
        background: rgba(2, 132, 199, 0.1);
        color: var(--info);
        border: 1px solid rgba(2, 132, 199, 0.2);
    }

    .operation-default {
        background: var(--gray-100);
        color: var(--gray-600);
        border: 1px solid var(--gray-200);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: var(--gray-600);
    }

    .empty-state i {
        font-size: 4rem;
        color: var(--gray-300);
        margin-bottom: 1rem;
    }

    .empty-state h3 {
        font-size: 1.5rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: var(--gray-700);
    }

    .empty-state p {
        font-size: 1rem;
        margin: 0;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .page-header {
            padding: 1.5rem 1rem;
        }
        
        .page-title {
            font-size: 2rem;
        }
        
        .filter-section {
            padding: 1.5rem 1rem;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="page-title">
                    <i class="fas fa-file-invoice-dollar me-3"></i>
                    كشف الحساب
                </h1>
                <p class="page-subtitle">استعراض وتحليل حركات الحسابات المالية بالتفصيل</p>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="d-flex gap-2 justify-content-md-end">
                    <button type="button" class="btn-secondary" onclick="window.print()">
                        <i class="fas fa-print"></i>
                        طباعة
                    </button>
                    <button type="button" class="btn-secondary" onclick="exportToExcel()">
                        <i class="fas fa-file-excel"></i>
                        تصدير
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <h2 class="filter-title">
            <i class="fas fa-filter"></i>
            الفلاتر المتقدمة
        </h2>
        
        <form method="GET" action="{{ route('reports.account_statement') }}" id="filterForm">
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">اسم الحساب</label>
                        <select name="account_id" class="form-control form-select" id="accountSelect">
                            <option value="">جميع الحسابات</option>
                            @if(isset($accounts))
                                @foreach($accounts as $accountOption)
                                    <option value="{{ $accountOption->AccountID }}"
                                        {{ (string)($accountId ?? request('account_id')) === (string)$accountOption->AccountID ? 'selected' : '' }}>
                                        {{ $accountOption->AccountName }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">العملة</label>
                        <select name="currency" class="form-control form-select">
                            <option value="">جميع العملات</option>
                            <option value="YER" {{ request('currency') == 'YER' ? 'selected' : '' }}>ريال يمني (YER)</option>
                            <option value="USD" {{ request('currency') == 'USD' ? 'selected' : '' }}>دولار أمريكي (USD)</option>
                            <option value="SAR" {{ request('currency') == 'SAR' ? 'selected' : '' }}>ريال سعودي (SAR)</option>
                        </select>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">نوع التاريخ</label>
                        <select name="date_type" class="form-control form-select" id="dateTypeSelect" onchange="toggleDateInputs()">
                            <option value="range" {{ request('date_type', 'range') == 'range' ? 'selected' : '' }}>فترة زمنية</option>
                            <option value="day" {{ request('date_type') == 'day' ? 'selected' : '' }}>يوم محدد</option>
                            <option value="week" {{ request('date_type') == 'week' ? 'selected' : '' }}>أسبوع</option>
                            <option value="month" {{ request('date_type') == 'month' ? 'selected' : '' }}>شهر</option>
                            <option value="year" {{ request('date_type') == 'year' ? 'selected' : '' }}>سنة</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row" id="dateRangeInputs">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">من تاريخ</label>
                        <input type="date" name="from_date" class="form-control"
                               value="{{ request('from_date', date('Y-m-01')) }}">
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">إلى تاريخ</label>
                        <input type="date" name="to_date" class="form-control"
                               value="{{ request('to_date', date('Y-m-d')) }}">
                    </div>
                </div>
            </div>

            <div class="row" id="singleDateInput" style="display: none;">
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">التاريخ</label>
                        <input type="date" name="single_date" class="form-control"
                               value="{{ request('single_date', date('Y-m-d')) }}">
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">الشهر</label>
                        <input type="month" name="month_date" class="form-control"
                               value="{{ request('month_date', date('Y-m')) }}" style="display: none;">
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-group">
                        <label class="form-label">السنة</label>
                        <input type="number" name="year_date" class="form-control" min="2020" max="2030"
                               value="{{ request('year_date', date('Y')) }}" style="display: none;">
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label class="form-label">نوع الرصيد</label>
                        <select name="balance_type" class="form-control form-select">
                            <option value="">جميع الأنواع</option>
                            <option value="debit" {{ request('balance_type') == 'debit' ? 'selected' : '' }}>مدين</option>
                            <option value="credit" {{ request('balance_type') == 'credit' ? 'selected' : '' }}>دائن</option>
                        </select>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label class="form-label">عرض كشف إجمالي فقط</label>
                        <div class="form-check mt-2">
                            <input type="checkbox" name="summary_only" value="1" class="form-check-input"
                                   {{ request('summary_only') ? 'checked' : '' }}>
                            <label class="form-check-label">عرض الملخص الإجمالي للحسابات الأساسية في الميزان</label>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-group">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-search"></i>
                                عرض
                            </button>
                            <button type="button" class="btn-secondary" onclick="resetFilters()">
                                <i class="fas fa-undo"></i>
                                إعادة تعيين
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Results Section -->
    <div class="results-section">
        <div class="results-header">
            <h3 class="results-title">
                <i class="fas fa-chart-line"></i>
                نتائج الفلترة
            </h3>
        </div>

        <div class="results-content">
            @if(isset($summaryRows) && $summaryRows->count() > 0)
                <!-- Summary View -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th class="text-center">الحساب</th>
                                <th class="text-center">المدين</th>
                                <th class="text-center">الدائن</th>
                                <th class="balance-column">الرصيد</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($summaryRows as $row)
                                <tr>
                                    <td class="fw-bold">{{ $row->AccountName ?? $row->account_name ?? 'غير محدد' }}</td>
                                    <td class="text-center">
                                        @if($row->debit > 0)
                                            <span class="text-success fw-bold">{{ number_format($row->debit, 2) }}</span>
                                        @else
                                            <span class="text-muted">0.00</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($row->credit > 0)
                                            <span class="text-danger fw-bold">{{ number_format($row->credit, 2) }}</span>
                                        @else
                                            <span class="text-muted">0.00</span>
                                        @endif
                                    </td>
                                    <td class="balance-column">
                                        <span class="balance-value {{ ($row->debit - $row->credit) >= 0 ? 'text-success' : 'text-danger' }}">
                                            {{ number_format($row->debit - $row->credit, 2) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @if(isset($summaryTotals))
                            <tfoot>
                                <tr class="totals-row">
                                    <td class="fw-bold">الإجمالي:</td>
                                    <td class="text-center">{{ number_format($summaryTotals['debit'], 2) }}</td>
                                    <td class="text-center">{{ number_format($summaryTotals['credit'], 2) }}</td>
                                    <td class="text-center balance-value">
                                        {{ number_format($summaryTotals['debit'] - $summaryTotals['credit'], 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            @elseif(!request('account_id') && isset($allAccounts) && $allAccounts->count() > 0)
                <!-- All Accounts View -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>اسم الحساب</th>
                                <th class="text-center">نوع العملية</th>
                                <th>التفاصيل</th>
                                <th class="text-center">التاريخ</th>
                                <th class="text-center">المدين</th>
                                <th class="text-center">الدائن</th>
                                <th class="balance-column">الرصيد</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($allAccounts as $transaction)
                                <tr>
                                    <td class="fw-bold">{{ $transaction->AccountName ?? $transaction->account_name ?? 'غير محدد' }}</td>
                                    <td class="text-center">
                                        @if(isset($transaction->operation_type))
                                            @if($transaction->operation_type == 'receipt')
                                                <span class="operation-badge operation-receipt">سند قبض</span>
                                            @elseif($transaction->operation_type == 'payment')
                                                <span class="operation-badge operation-payment">سند صرف</span>
                                            @elseif($transaction->operation_type == 'sale')
                                                <span class="operation-badge operation-sale">مبيعات</span>
                                            @elseif($transaction->operation_type == 'purchase')
                                                <span class="operation-badge operation-purchase">مشتريات</span>
                                            @else
                                                <span class="operation-badge operation-default">{{ $transaction->operation_type }}</span>
                                            @endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>{{ $transaction->description ?? 'لا يوجد وصف' }}</td>
                                    <td class="text-center">{{ $transaction->date }}</td>
                                    <td class="text-center">
                                        @if($transaction->debit > 0)
                                            <span class="text-success fw-bold">{{ number_format($transaction->debit, 2) }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($transaction->credit > 0)
                                            <span class="text-danger fw-bold">{{ number_format($transaction->credit, 2) }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="balance-column">
                                        <span class="balance-value {{ $transaction->balance >= 0 ? 'text-success' : 'text-danger' }}">
                                            {{ number_format($transaction->balance, 2) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @if(isset($allAccountsTotals))
                            <tfoot>
                                <tr class="totals-row">
                                    <td colspan="4" class="fw-bold">الإجمالي العام:</td>
                                    <td class="text-center">{{ number_format($allAccountsTotals['debit'], 2) }}</td>
                                    <td class="text-center">{{ number_format($allAccountsTotals['credit'], 2) }}</td>
                                    <td class="text-center balance-value">
                                        {{ number_format($allAccountsTotals['balance'], 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            @elseif(isset($rows) && $rows->count() > 0)
                <!-- Detailed View -->
                <div class="p-3">
                    @if(isset($account))
                        <div class="alert alert-info mb-3">
                            <h5 class="alert-heading">
                                <i class="fas fa-user-circle me-2"></i>
                                {{ $account->AccountName }}
                            </h5>
                            <div class="row">
                                <div class="col-md-3">
                                    <strong>الرصيد الافتتاحي:</strong>
                                    <span class="fw-bold {{ $opening >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ number_format($opening, 2) }} ر.ي
                                    </span>
                                </div>
                                <div class="col-md-3">
                                    <strong>الرصيد الختامي:</strong>
                                    <span class="fw-bold {{ $closing >= 0 ? 'text-success' : 'text-danger' }}">
                                        {{ number_format($closing, 2) }} ر.ي
                                    </span>
                                </div>
                                <div class="col-md-3">
                                    <strong>إجمالي المدين:</strong>
                                    <span class="fw-bold text-success">{{ number_format($totalDebit ?? 0, 2) }} ر.ي</span>
                                </div>
                                <div class="col-md-3">
                                    <strong>إجمالي الدائن:</strong>
                                    <span class="fw-bold text-danger">{{ number_format($totalCredit ?? 0, 2) }} ر.ي</span>
                                </div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-md-6">
                                    <strong>عدد الحركات:</strong> {{ $rows->count() }}
                                </div>
                                <div class="col-md-6">
                                    <strong>العملة:</strong> {{ request('currency', 'YER') }}
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>التاريخ</th>
                                    <th class="text-center">نوع العملية</th>
                                    <th>المرجع</th>
                                    <th>الوصف</th>
                                    <th class="text-center">مدين</th>
                                    <th class="text-center">دائن</th>
                                    <th class="balance-column">الرصيد</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $row)
                                    <tr>
                                        <td>{{ $row->date }}</td>
                                        <td class="text-center">
                                            @if(isset($row->operation_type))
                                                @if($row->operation_type == 'receipt')
                                                    <span class="operation-badge operation-receipt">سند قبض</span>
                                                @elseif($row->operation_type == 'payment')
                                                    <span class="operation-badge operation-payment">سند صرف</span>
                                                @elseif($row->operation_type == 'sale')
                                                    <span class="operation-badge operation-sale">مبيعات</span>
                                                @elseif($row->operation_type == 'purchase')
                                                    <span class="operation-badge operation-purchase">مشتريات</span>
                                                @else
                                                    <span class="operation-badge operation-default">{{ $row->operation_type }}</span>
                                                @endif
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($row->ref)
                                                <span class="badge bg-secondary">{{ $row->ref }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>{{ $row->desc ?? 'لا يوجد وصف' }}</td>
                                        <td class="text-center">
                                            @if($row->debit > 0)
                                                <span class="text-success fw-bold">{{ number_format($row->debit, 2) }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($row->credit > 0)
                                                <span class="text-danger fw-bold">{{ number_format($row->credit, 2) }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="balance-column">
                                            <span class="balance-value {{ $row->balance >= 0 ? 'text-success' : 'text-danger' }}">
                                                {{ number_format($row->balance, 2) }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="totals-row">
                                    <td colspan="4" class="fw-bold">الإجمالي:</td>
                                    <td class="text-center">{{ number_format($totalDebit ?? 0, 2) }}</td>
                                    <td class="text-center">{{ number_format($totalCredit ?? 0, 2) }}</td>
                                    <td class="text-center balance-value">
                                        {{ number_format(($totalDebit ?? 0) - ($totalCredit ?? 0), 2) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            @else
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h3>لم يتم العثور على نتائج</h3>
                    <p>لم يتم تحديد الحسابات والفترة الزمنية أو كشف الحساب فارغ</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function resetFilters() {
    document.getElementById('filterForm').reset();
    window.location.href = '{{ route("reports.account_statement") }}';
}

function exportToExcel() {
    // Add export functionality
    alert('سيتم إضافة وظيفة التصدير قريباً');
}

function toggleDateInputs() {
    const dateType = document.getElementById('dateTypeSelect').value;
    const dateRangeInputs = document.getElementById('dateRangeInputs');
    const singleDateInput = document.getElementById('singleDateInput');

    // Hide all inputs first
    dateRangeInputs.style.display = 'none';
    singleDateInput.style.display = 'none';

    // Hide all single date inputs
    const singleDate = singleDateInput.querySelector('input[name="single_date"]');
    const monthDate = singleDateInput.querySelector('input[name="month_date"]');
    const yearDate = singleDateInput.querySelector('input[name="year_date"]');

    singleDate.style.display = 'none';
    monthDate.style.display = 'none';
    yearDate.style.display = 'none';

    // Show appropriate inputs based on selection
    if (dateType === 'range') {
        dateRangeInputs.style.display = 'flex';
    } else if (dateType === 'day') {
        singleDateInput.style.display = 'flex';
        singleDate.style.display = 'block';
        singleDateInput.querySelector('.col-md-4:first-child').style.display = 'block';
        singleDateInput.querySelector('.col-md-4:nth-child(2)').style.display = 'none';
        singleDateInput.querySelector('.col-md-4:last-child').style.display = 'none';
    } else if (dateType === 'month') {
        singleDateInput.style.display = 'flex';
        monthDate.style.display = 'block';
        singleDateInput.querySelector('.col-md-4:first-child').style.display = 'none';
        singleDateInput.querySelector('.col-md-4:nth-child(2)').style.display = 'block';
        singleDateInput.querySelector('.col-md-4:last-child').style.display = 'none';
    } else if (dateType === 'year') {
        singleDateInput.style.display = 'flex';
        yearDate.style.display = 'block';
        singleDateInput.querySelector('.col-md-4:first-child').style.display = 'none';
        singleDateInput.querySelector('.col-md-4:nth-child(2)').style.display = 'none';
        singleDateInput.querySelector('.col-md-4:last-child').style.display = 'block';
    } else if (dateType === 'week') {
        dateRangeInputs.style.display = 'flex';
        // For week, we'll use the range inputs but could add week picker logic
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize date inputs based on current selection
    toggleDateInputs();

    console.log('Account Statement page loaded');
});
</script>
@endpush
