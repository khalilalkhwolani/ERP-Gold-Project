@extends('layouts.app')
@section('title', 'ميزان المراجعة')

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
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: var(--white);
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
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.05)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.05)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.03)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
        opacity: 0.3;
        pointer-events: none;
    }

    .page-header h1 {
        font-size: 2rem;
        font-weight: 700;
        margin: 0;
        display: flex;
        align-items: center;
        position: relative;
        z-index: 1;
    }

    .page-header h1 i {
        margin-left: 1rem;
        color: var(--gold);
        font-size: 2.5rem;
    }

    .page-header p {
        margin: 0.5rem 0 0 0;
        opacity: 0.9;
        font-size: 1rem;
        position: relative;
        z-index: 1;
    }

    /* Filters Section */
    .filters-section {
        background: var(--primary);
        color: var(--white);
        padding: 1.5rem;
        border-radius: 12px;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-md);
    }

    /* Form Controls */
    .form-label {
        font-weight: 600;
        color: var(--white);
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

    /* Checkboxes */
    .form-check {
        margin-bottom: 1rem;
    }

    .form-check-input {
        width: 1.2rem;
        height: 1.2rem;
        border: 2px solid var(--white);
        border-radius: 4px;
    }

    .form-check-input:checked {
        background-color: var(--gold);
        border-color: var(--gold);
    }

    .form-check-label {
        font-weight: 500;
        color: var(--white);
        margin-right: 0.5rem;
    }

    /* Action Buttons */
    .btn-primary {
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

    .btn-primary:hover {
        background: linear-gradient(135deg, var(--gold-light) 0%, var(--gold) 100%);
        color: var(--primary);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-primary i {
        margin-left: 0.5rem;
    }

    .btn-outline-primary {
        border: 2px solid var(--white);
        color: var(--white);
        background: transparent;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }

    .btn-outline-primary:hover {
        background: var(--white);
        color: var(--primary);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-outline-primary i {
        margin-left: 0.5rem;
    }

    .btn-outline-secondary {
        border: 2px solid rgba(255, 255, 255, 0.5);
        color: rgba(255, 255, 255, 0.8);
        background: transparent;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }

    .btn-outline-secondary:hover {
        background: rgba(255, 255, 255, 0.1);
        color: var(--white);
        border-color: var(--white);
    }

    .btn-outline-secondary i {
        margin-left: 0.5rem;
    }

    /* Results Card */
    .results-card {
        background: var(--white);
        border-radius: 12px;
        box-shadow: var(--shadow-md);
        border: none;
    }

    .results-card .card-header {
        background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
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
        color: var(--gold-light);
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
        background-color: rgba(4, 31, 40, 0.02);
    }

    /* Table row selection */
    .table tbody tr.table-active {
        background-color: rgba(4, 31, 40, 0.1);
        border-left: 3px solid var(--primary);
    }

    /* Balance Indicators */
    .balance-debit {
        color: var(--danger);
        font-weight: 600;
    }

    .balance-credit {
        color: var(--success);
        font-weight: 600;
    }

    .balance-zero {
        color: #6b7280;
        font-weight: 500;
    }

    /* Balance Status */
    .balance-status {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1rem;
        font-weight: 600;
        text-align: center;
    }

    .balance-status.balanced {
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--success);
        border: 2px solid var(--success);
    }

    .balance-status.unbalanced {
        background-color: rgba(239, 68, 68, 0.1);
        color: var(--danger);
        border: 2px solid var(--danger);
    }

    /* Totals Row */
    .totals-row {
        background-color: rgba(4, 31, 40, 0.05);
        font-weight: 700;
        font-size: 1.1rem;
    }

    .totals-row td {
        border-top: 3px solid var(--primary);
        border-bottom: 3px solid var(--primary);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .page-header {
            padding: 1rem;
        }
        
        .page-header h1 {
            font-size: 1.5rem;
        }
        
        .filters-section {
            padding: 1rem;
        }
        
        .table-responsive {
            font-size: 0.875rem;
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
                    <i class="fas fa-balance-scale"></i>
                    <span>ميزان المراجعة</span>
                </h1>
                <p>التحقق من صحة وتوازن النظام المالي - إجمالي المدين يجب أن يساوي إجمالي الدائن</p>
            </div>
            <div class="d-none d-md-block">
                <i class="fas fa-calculator" style="font-size: 3rem; opacity: 0.2; color: var(--gold);"></i>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="filters-section">
        <form method="GET" id="trialBalanceForm">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">حتى تاريخ</label>
                    <input type="date" name="as_of_date" class="form-control"
                           value="{{ request('as_of_date', date('Y-m-d')) }}" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">فلترة بالرمز/الاسم</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="ابحث عن حساب...">
                </div>

                <div class="col-md-4">
                    <div class="d-flex flex-column gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="show_zero_balances"
                                   id="showZeroBalances" {{ request('show_zero_balances') ? 'checked' : '' }}>
                            <label class="form-check-label" for="showZeroBalances">
                                إظهار الحسابات الصفرية
                            </label>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-calculator"></i>
                                حساب الميزان
                            </button>
                            <button type="button" class="btn btn-outline-primary" onclick="printReport()">
                                <i class="fas fa-print"></i>
                                طباعة
                            </button>
                            <button type="button" class="btn btn-outline-primary" onclick="exportToExcel()">
                                <i class="fas fa-file-excel"></i>
                                تصدير Excel
                            </button>
                            <a href="{{ request()->url() }}" class="btn btn-outline-secondary">
                                <i class="fas fa-undo"></i>
                                إعادة تعيين
                            </a>
                            @can('Manage_Settings')
                            <a href="{{ route('admin.trial_balance_validation') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-shield-alt"></i>
                                فحص النظام
                            </a>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    @if(request()->has('as_of_date'))
    <!-- Balance Status -->
    @php
        $totalDebit = collect($accounts ?? [])->sum('debit_balance');
        $totalCredit = collect($accounts ?? [])->sum('credit_balance');
        $isBalanced = abs($totalDebit - $totalCredit) < 0.01;
    @endphp

    <div class="balance-status {{ $isBalanced ? 'balanced' : 'unbalanced' }}">
        @if($isBalanced)
            <i class="fas fa-check-circle me-2"></i>
            الميزان متوازن - إجمالي المدين يساوي إجمالي الدائن
        @else
            <i class="fas fa-exclamation-triangle me-2"></i>
            تحذير: الميزان غير متوازن - يوجد فرق بقيمة {{ number_format(abs($totalDebit - $totalCredit), 2) }}
            @can('Manage_Settings')
            <a href="{{ route('admin.trial_balance_validation') }}" class="btn btn-sm btn-danger ms-3">
                <i class="fas fa-tools me-1"></i>
                إصلاح المشكلة
            </a>
            @endcan
        @endif
    </div>

    <!-- Results Card -->
    <div class="card results-card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5>
                    <i class="fas fa-table"></i>
                    ميزان المراجعة كما في {{ \Carbon\Carbon::parse(request('as_of_date'))->format('Y/m/d') }}
                </h5>
                <div class="text-end">
                    <small class="opacity-75">عدد الحسابات: {{ count($accounts ?? []) }}</small>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50%;">اسم الحساب</th>
                            <th style="width: 25%;">الرصيد المدين</th>
                            <th style="width: 25%;">الرصيد الدائن</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($accounts ?? [] as $account)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div>
                                        <div class="fw-bold">{{ $account['account_name'] }}</div>
                                        @if(!empty($account['account_code']))
                                            <small class="text-muted">{{ $account['account_code'] }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                @if($account['debit_balance'] > 0)
                                    <span class="balance-debit">{{ number_format($account['debit_balance'], 2) }}</span>
                                @else
                                    <span class="balance-zero">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($account['credit_balance'] > 0)
                                    <span class="balance-credit">{{ number_format($account['credit_balance'], 2) }}</span>
                                @else
                                    <span class="balance-zero">-</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="text-center py-4">
                                <i class="fas fa-info-circle text-muted me-2"></i>
                                لا توجد حسابات لعرضها
                            </td>
                        </tr>
                        @endforelse
                        
                        @if(count($accounts ?? []) > 0)
                        <tr class="totals-row">
                            <td class="text-center fw-bold">الإجمالي</td>
                            <td class="text-center">
                                <span class="balance-debit">{{ number_format($totalDebit, 2) }}</span>
                            </td>
                            <td class="text-center">
                                <span class="balance-credit">{{ number_format($totalCredit, 2) }}</span>
                            </td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>

<script>
function printReport() {
    window.print();
}

function exportToExcel() {
    const form = document.createElement('form');
    form.method = 'GET';
    form.action = '{{ route("reports.trial_balance") }}';
    
    // Copy current form data
    const formData = new FormData(document.getElementById('trialBalanceForm'));
    for (let [key, value] of formData.entries()) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = value;
        form.appendChild(input);
    }
    
    // Add export parameter
    const exportInput = document.createElement('input');
    exportInput.type = 'hidden';
    exportInput.name = 'export';
    exportInput.value = 'excel';
    form.appendChild(exportInput);
    
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}
</script>
@endsection