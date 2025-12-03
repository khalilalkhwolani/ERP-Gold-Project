@extends('layouts.app')

@section('title', 'قائمة كل الحسابات')

@push('head')
<style>
    /* CSS Variables */
    :root {
        --primary: #041F28;
        --primary-dark: #0a2f3a;
        --secondary: #1a4f5a;
        --gold: #d4af37;
        --gold-dark: #b8941f;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --info: #3b82f6;
        --light: #f8f9fa;
        --white: #ffffff;
        --gray-light: #F5F7FA;
        --gray-medium: #E1E5EE;
        --gray-dark: #8A92A6;
        --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
        --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.12);
        --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.16);
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        --border-radius: 8px;
    }

    body {
        background-color: #F5F7FA;
        font-family: 'Segoe UI', 'Tahoma', 'Trebuchet MS', sans-serif;
        direction: rtl;
        color: #333;
        line-height: 1.6;
    }

    /* Page Header */
    .page-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: var(--white);
        padding: 2.5rem;
        border-radius: var(--border-radius);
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
        background: radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
    }

    .page-header-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: relative;
        z-index: 1;
    }

    .page-header h1 {
        margin: 0;
        font-size: 2rem;
        font-weight: 700;
        display: flex;
        align-items: center;
    }

    .page-header h1 i {
        margin-left: 1rem;
        font-size: 1.8rem;
        color: var(--gold);
    }

    .page-header p {
        margin: 0.5rem 0 0 0;
        opacity: 0.9;
        font-size: 1rem;
    }

    .report-stats {
        display: flex;
        gap: 2rem;
        text-align: left;
    }

    .stat-item {
        text-align: center;
    }

    .stat-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--gold);
    }

    .stat-label {
        font-size: 0.85rem;
        opacity: 0.8;
    }

    /* Active Accounts Summary */
    .active-accounts {
        background: linear-gradient(135deg, var(--white) 0%, var(--gray-light) 100%);
        border-radius: var(--border-radius);
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--gray-medium);
    }

    .active-accounts-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .active-accounts-title {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--primary);
        display: flex;
        align-items: center;
    }

    .active-accounts-title i {
        margin-left: 0.75rem;
        color: var(--gold);
    }

    .view-all-btn {
        background: transparent;
        border: 1px solid var(--primary);
        color: var(--primary);
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.85rem;
        cursor: pointer;
        transition: var(--transition);
    }

    .view-all-btn:hover {
        background: var(--primary);
        color: var(--white);
    }

    .active-accounts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.25rem;
    }

    .active-account-card {
        background: var(--white);
        border-radius: var(--border-radius);
        padding: 1.25rem;
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--gray-medium);
        transition: var(--transition);
        position: relative;
        overflow: hidden;
    }

    .active-account-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 4px;
        height: 100%;
    }

    .active-account-card.positive::before {
        background-color: var(--success);
    }

    .active-account-card.negative::before {
        background-color: var(--danger);
    }

    .active-account-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-md);
    }

    .active-account-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
    }

    .active-account-name {
        font-weight: 600;
        color: var(--primary);
        font-size: 1rem;
    }

    .active-account-type {
        padding: 0.25rem 0.65rem;
        border-radius: 15px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .active-account-balance {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .active-account-balance.positive {
        color: var(--success);
    }

    .active-account-balance.negative {
        color: var(--danger);
    }

    .active-account-currency {
        font-size: 0.85rem;
        color: var(--gray-dark);
        margin-bottom: 0.75rem;
    }

    .active-account-actions {
        display: flex;
        gap: 0.5rem;
    }

    .active-account-btn {
        flex: 1;
        padding: 0.4rem 0.75rem;
        border-radius: 15px;
        font-size: 0.8rem;
        font-weight: 500;
        text-align: center;
        cursor: pointer;
        transition: var(--transition);
        border: 1px solid var(--gray-medium);
        background: var(--white);
        color: var(--gray-dark);
    }

    .active-account-btn:hover {
        background: var(--primary);
        color: var(--white);
        border-color: var(--primary);
    }

    /* Card Component */
    .card {
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--gray-medium);
        margin-bottom: 2rem;
        transition: var(--transition);
    }

    .card:hover {
        box-shadow: var(--shadow-md);
    }

    .card-header {
        background: var(--primary);
        color: var(--white);
        border-radius: var(--border-radius) var(--border-radius) 0 0;
        border: none;
        padding: 1.25rem 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .card-header h5 {
        margin: 0;
        font-weight: 600;
        font-size: 1.1rem;
        display: flex;
        align-items: center;
    }

    .card-header i {
        margin-left: 0.75rem;
        color: var(--gold);
        font-size: 1.1rem;
    }

    .card-body {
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
        border: 1px solid var(--gray-medium);
        border-radius: var(--border-radius);
        padding: 0.75rem 1rem;
        font-size: 0.9rem;
        transition: var(--transition);
        background-color: var(--white);
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(4, 31, 40, 0.1);
        outline: none;
    }

    /* Buttons */
    .btn {
        padding: 0.75rem 1.5rem;
        border-radius: var(--border-radius);
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        border: none;
        cursor: pointer;
        font-size: 0.9rem;
    }

    .btn i {
        margin-left: 0.5rem;
    }

    .btn-primary {
        background: var(--primary);
        color: var(--white);
    }

    .btn-primary:hover {
        background: var(--secondary);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-primary i {
        color: var(--gold);
    }

    .btn-outline-primary {
        border: 1px solid var(--primary);
        color: var(--primary);
        background: transparent;
    }

    .btn-outline-primary:hover {
        background: var(--primary);
        color: var(--white);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-export {
        background: var(--white);
        border: 1px solid var(--gray-medium);
        color: var(--gray-dark);
    }

    .btn-export:hover {
        background: var(--gray-light);
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
    }

    .btn-sm {
        padding: 0.5rem 1rem;
        font-size: 0.85rem;
    }

    .btn-outline-info {
        border: 1px solid var(--info);
        color: var(--info);
        background: transparent;
    }

    .btn-outline-info:hover {
        background: var(--info);
        color: var(--white);
        transform: translateY(-1px);
        box-shadow: var(--shadow-sm);
    }

    /* Currency Summary */
    .currency-summary {
        margin-bottom: 2rem;
    }

    .currency-summary h6 {
        color: var(--primary);
        font-weight: 600;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        font-size: 1.1rem;
    }

    .currency-summary h6 i {
        margin-left: 0.75rem;
        color: var(--gold);
        font-size: 1.2rem;
    }

    .currency-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1.25rem;
    }

    .currency-item {
        background: linear-gradient(135deg, var(--gray-light) 0%, #fff 100%);
        border-radius: var(--border-radius);
        padding: 1.25rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-right: 4px solid var(--primary);
        transition: var(--transition);
    }

    .currency-item:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
    }

    .currency-code {
        font-weight: 600;
        color: var(--primary);
        font-size: 1rem;
    }

    .currency-total {
        font-weight: 700;
        font-size: 1.25rem;
    }

    .currency-total.positive {
        color: var(--success);
    }

    .currency-total.negative {
        color: var(--danger);
    }

    /* Table Styles */
    .table {
        margin-bottom: 0;
        width: 100%;
    }

    .table th {
        background-color: var(--gray-light);
        color: var(--primary);
        font-weight: 600;
        border-bottom: 2px solid var(--primary);
        padding: 1rem;
        text-align: center;
        font-size: 0.9rem;
    }

    .table td {
        padding: 1rem;
        vertical-align: middle;
        border-bottom: 1px solid var(--gray-medium);
    }

    .table tbody tr {
        transition: var(--transition);
    }

    .table tbody tr:hover {
        background-color: rgba(4, 31, 40, 0.02);
    }

    /* Account Type Badges */
    .account-type {
        padding: 0.35rem 0.85rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        display: inline-block;
    }

    .account-type.cashbox {
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--success);
    }

    .account-type.bank {
        background-color: rgba(59, 130, 246, 0.1);
        color: var(--info);
    }

    .account-type.customer {
        background-color: rgba(245, 158, 11, 0.1);
        color: var(--warning);
    }

    .account-type.supplier {
        background-color: rgba(239, 68, 68, 0.1);
        color: var(--danger);
    }

    /* Balance Indicators */
    .balance-positive {
        color: var(--success);
        font-weight: 600;
    }

    .balance-negative {
        color: var(--danger);
        font-weight: 600;
    }

    .balance-zero {
        color: #6b7280;
        font-weight: 500;
    }

    /* Account Name */
    .account-name {
        font-weight: 600;
        color: var(--primary);
        font-size: 1rem;
    }

    .account-id {
        font-size: 0.85rem;
        color: var(--gray-dark);
        margin-top: 0.25rem;
    }

    /* Currency Badge */
    .currency-badge {
        background-color: var(--gray-light);
        color: var(--gray-dark);
        padding: 0.35rem 0.75rem;
        border-radius: 15px;
        font-size: 0.85rem;
        font-weight: 500;
    }

    /* Pagination */
    .pagination {
        justify-content: center;
        margin-top: 2rem;
    }

    .page-link {
        color: var(--primary);
        border: 1px solid var(--gray-medium);
        margin: 0 2px;
        border-radius: var(--border-radius);
        padding: 0.5rem 0.75rem;
    }

    .page-item.active .page-link {
        background-color: var(--primary);
        border-color: var(--primary);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 4rem 1rem;
        color: var(--gray-dark);
    }

    .empty-state i {
        font-size: 3.5rem;
        margin-bottom: 1.5rem;
        opacity: 0.4;
        color: var(--primary);
    }

    .empty-state h3 {
        font-size: 1.25rem;
        margin-bottom: 0.5rem;
        color: var(--primary);
    }

    .empty-state p {
        font-size: 0.95rem;
        opacity: 0.8;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .page-header-content {
            flex-direction: column;
            text-align: center;
            gap: 1.5rem;
        }
        
        .report-stats {
            justify-content: center;
            gap: 1.5rem;
        }
        
        .page-header {
            padding: 1.5rem;
        }
        
        .page-header h1 {
            font-size: 1.5rem;
        }
        
        .card-body {
            padding: 1rem;
        }
        
        .table-responsive {
            font-size: 0.875rem;
        }
        
        .currency-grid {
            grid-template-columns: 1fr;
        }
        
        .active-accounts-grid {
            grid-template-columns: 1fr;
        }
        
        .table th, .table td {
            padding: 0.75rem 0.5rem;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <div>
                <h1>
                    <i class="fas fa-list-ol"></i>
                    <span>قائمة كل الحسابات</span>
                </h1>
                <p>عرض شامل لجميع الحسابات مع أرصدتها الحالية</p>
            </div>
            <div class="report-stats">
                <div class="stat-item">
                    <div class="stat-value">{{ $rows->total() }}</div>
                    <div class="stat-label">إجمالي الحسابات</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">{{ date('Y/m/d') }}</div>
                    <div class="stat-label">تاريخ التقرير</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Accounts Summary -->
    @php
        // Get accounts with non-zero balances
        $activeAccounts = $rows->filter(function($account) {
            $balance = (float) ($account['total'] ?? 0);
            return $balance != 0;
        })->take(6);
    @endphp
    
    @if($activeAccounts->isNotEmpty())
    <div class="active-accounts">
        <div class="active-accounts-header">
            <div class="active-accounts-title">
                <i class="fas fa-chart-line"></i>
                <span>الحسابات النشطة (ذات حركة)</span>
            </div>
            <button class="view-all-btn" onclick="scrollToTable()">
                عرض الكل
            </button>
        </div>
        <div class="active-accounts-grid">
            @foreach($activeAccounts as $account)
                @php
                    $balance = (float) ($account['total'] ?? 0);
                    $codes = collect($account['currencies'] ?? [])->pluck('code')->filter()->unique()->all();
                    $codeText = count($codes) ? implode('، ', $codes) : 'غير محدد';
                @endphp
                <div class="active-account-card {{ $balance > 0 ? 'positive' : 'negative' }}">
                    <div class="active-account-header">
                        <div class="active-account-name">{{ $account['name'] }}</div>
                        <span class="account-type {{ strtolower($account['type']) }}">
                            {{ $types[$account['type']] ?? $account['type'] }}
                        </span>
                    </div>
                    <div class="active-account-balance {{ $balance > 0 ? 'positive' : 'negative' }}">
                        {{ number_format($balance, 2) }}
                    </div>
                    <div class="active-account-currency">{{ $codeText }}</div>
                    <div class="active-account-actions">
                        <a href="{{ route('reports.account_statement', $account['id']) }}" class="active-account-btn">
                            <i class="fas fa-file-invoice"></i>
                            كشف الحساب
                        </a>
                        <div class="active-account-btn">
                            <i class="fas fa-exchange-alt"></i>
                            حركة
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Filters Card -->
    <div class="card filter-card">
        <div class="card-header">
            <h5>
                <i class="fas fa-filter"></i>
                فلاتر البحث
            </h5>
        </div>
        <div class="card-body">
            <form method="GET">
                <div class="row g-3">
                    <!-- Account Type -->
                    <div class="col-md-4">
                        <label class="form-label">نوع الحساب</label>
                        <select name="type" class="form-select">
                            <option value="">كل الأنواع</option>
                            @foreach($types as $key => $label)
                                <option value="{{ $key }}" {{ request('type') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Search -->
                    <div class="col-md-4">
                        <label class="form-label">البحث</label>
                        <input type="text" name="q" class="form-control" 
                               value="{{ request('q') }}" placeholder="ابحث باسم الحساب">
                    </div>

                    <!-- Per Page -->
                    <div class="col-md-4">
                        <label class="form-label">عدد النتائج</label>
                        <select name="per_page" class="form-select">
                            <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                            <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                            <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div class="col-12">
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i>
                                بحث
                            </button>
                            <a href="{{ route('reports.accounts_summary.export') }}" class="btn btn-export">
                                <i class="fas fa-download"></i>
                                تصدير Excel
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Currency Summary -->
    @if($currencyTotals->isNotEmpty())
    <div class="card currency-summary">
        <div class="card-body">
            <h6><i class="fas fa-coins"></i>ملخص الأرصدة حسب العملة</h6>
            <div class="currency-grid">
                @foreach($currencyTotals as $currency)
                <div class="currency-item">
                    <div class="currency-code">{{ $currency['code'] ?: 'غير محدد' }}</div>
                    <div class="currency-total {{ $currency['total'] >= 0 ? 'balance-positive' : 'balance-negative' }}">
                        {{ number_format($currency['total'], 2) }}
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Results Card -->
    <div class="card results-card" id="accounts-table">
        <div class="card-header">
            <h5>
                <i class="fas fa-table"></i>
                قائمة الحسابات
            </h5>
            <div class="export-options">
                <small class="opacity-75">إجمالي: {{ $rows->total() }} حساب</small>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">اسم الحساب</th>
                            <th>نوع الحساب</th>
                            <th>العملة</th>
                            <th class="text-end">الرصيد الحالي</th>
                            <th class="text-center pe-4">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $account)
                            <tr>
                                <td class="ps-4">
                                    <div class="account-name">{{ $account['name'] }}</div>
                                    <div class="account-id">ID: {{ $account['id'] }}</div>
                                </td>
                                <td>
                                    <span class="account-type {{ strtolower($account['type']) }}">
                                        {{ $types[$account['type']] ?? $account['type'] }}
                                    </span>
                                </td>
                                <td>
                                    @php
                                        $codes = collect($account['currencies'] ?? [])->pluck('code')->filter()->unique()->all();
                                        $codeText = count($codes) ? implode('، ', $codes) : 'غير محدد';
                                    @endphp
                                    <span class="currency-badge">{{ $codeText }}</span>
                                </td>
                                <td class="text-end">
                                    @php
                                        $balance = (float) ($account['total'] ?? 0);
                                    @endphp
                                    <span class="fw-bold {{ $balance > 0 ? 'balance-positive' : ($balance < 0 ? 'balance-negative' : 'balance-zero') }}">
                                        {{ number_format($balance, 2) }}
                                    </span>
                                </td>
                                <td class="text-center pe-4">
                                    <a href="{{ route('reports.account_statement', $account['id']) }}" class="btn btn-sm btn-outline-info" title="كشف الحساب">
                                        <i class="fas fa-file-invoice"></i>
                                        كشف الحساب
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="empty-state">
                                    <i class="fas fa-inbox"></i>
                                    <h3>لا توجد حسابات</h3>
                                    <p>لا توجد حسابات تطابق معايير البحث</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Pagination -->
    @if($rows->hasPages())
    <div class="d-flex justify-content-center mt-4">
        {{ $rows->appends(request()->query())->links() }}
    </div>
    @endif

    <script>
    // Scroll to table function
    function scrollToTable() {
        const tableElement = document.getElementById('accounts-table');
        if (tableElement) {
            tableElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
    </script>
@endsection