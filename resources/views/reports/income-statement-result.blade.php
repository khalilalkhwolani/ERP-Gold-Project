@extends('layouts.app')
@section('title','نتائج تقرير قائمة الدخل')

@push('head')
<style>
    /* System-wide CSS Variables */
    :root {
        --primary: #4361ee;
        --primary-dark: #3f37c9;
        --primary-light: #4cc9f0;
        --secondary: #06ffa5;
        --secondary-dark: #05c77a;
        --accent: #ffbe0b;
        --accent-dark: #fb923c;
        --success: #10b981;
        --success-light: #4ade80;
        --warning: #f59e0b;
        --danger: #ef4444;
        --danger-light: #f87171;
        --info: #3b82f6;
        --dark: #1f2937;
        --dark-light: #334155;
        --gray: #6b7280;
        --gray-light: #9ca3af;
        --light: #f3f4f6;
        --lighter: #f9fafb;
        --white: #ffffff;
        --gold: #d4af37;
        --gold-dark: #b8941f;
        --gold-light: #e5c873;
        --purple: #c084fc;
        --teal: #2dd4bf;
        --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
        --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.12);
        --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.16);
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        --radius-sm: 6px;
        --radius-md: 12px;
        --radius-lg: 16px;
        --radius-full: 9999px;
        --spacing-xs: 0.5rem;
        --spacing-sm: 0.75rem;
        --spacing-md: 1rem;
        --spacing-lg: 1.5rem;
        --spacing-xl: 2rem;
    }
    
    body {
        background-color: var(--lighter);
        font-family: 'Inter', 'Segoe UI', sans-serif;
        direction: rtl;
        color: var(--dark);
    }
    
    .page-header {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--white);
        padding: var(--spacing-xl);
        border-radius: var(--radius-lg);
        margin-bottom: var(--spacing-lg);
        box-shadow: var(--shadow-md);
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
    
    .report-card {
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        margin-bottom: var(--spacing-lg);
        border: none;
        overflow: hidden;
    }
    
    .summary-card {
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        padding: var(--spacing-lg);
        text-align: center;
        transition: var(--transition);
        border: none;
        height: 100%;
    }
    
    .summary-card:hover {
        box-shadow: var(--shadow-md);
        transform: translateY(-4px);
    }
    
    .summary-icon {
        width: 60px;
        height: 60px;
        border-radius: var(--radius-full);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin: 0 auto var(--spacing-md);
        position: relative;
        overflow: hidden;
    }
    
    .summary-icon::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.3) 0%, transparent 70%);
    }
    
    .summary-icon i {
        position: relative;
        z-index: 1;
    }
    
    .icon-revenue {
        background: linear-gradient(135deg, var(--success), var(--success-light));
        color: var(--white);
    }
    
    .icon-expense {
        background: linear-gradient(135deg, var(--danger), var(--danger-light));
        color: var(--white);
    }
    
    .icon-profit {
        background: linear-gradient(135deg, var(--primary), var(--primary-light));
        color: var(--white);
    }
    
    .icon-margin {
        background: linear-gradient(135deg, var(--info), #2563eb);
        color: var(--white);
    }
    
    .summary-value {
        font-size: 1.75rem;
        font-weight: 700;
        margin-bottom: var(--spacing-xs);
    }
    
    .summary-label {
        font-size: 0.95rem;
        color: var(--gray);
        font-weight: 500;
    }
    
    .details-table {
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        overflow: hidden;
    }
    
    .table-header {
        background: linear-gradient(135deg, var(--dark), var(--dark-light));
        color: var(--white);
        padding: var(--spacing-lg);
    }
    
    .table-header h5 {
        margin: 0;
        font-weight: 700;
    }
    
    .account-item {
        padding: var(--spacing-md) var(--spacing-lg);
        border-bottom: 1px solid var(--light);
        display: flex;
        justify-content: between;
        align-items: center;
        transition: var(--transition);
    }
    
    .account-item:hover {
        background-color: var(--lighter);
    }
    
    .account-item:last-child {
        border-bottom: none;
    }
    
    .account-name {
        font-weight: 600;
        color: var(--dark);
    }
    
    .account-id {
        font-size: 0.8rem;
        color: var(--gray);
        margin-top: 2px;
    }
    
    .account-balance {
        font-weight: 700;
        font-size: 1.1rem;
    }
    
    .balance-positive {
        color: var(--success);
    }
    
    .balance-negative {
        color: var(--danger);
    }
    
    .btn-back {
        background: linear-gradient(135deg, var(--gray), var(--gray-light));
        color: var(--white);
        border: none;
        border-radius: var(--radius-sm);
        padding: var(--spacing-sm) var(--spacing-lg);
        font-weight: 600;
        transition: var(--transition);
    }
    
    .btn-back:hover {
        background: linear-gradient(135deg, var(--gray-light), var(--gray));
        color: var(--white);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .btn-print {
        background: linear-gradient(135deg, var(--info), #2563eb);
        color: var(--white);
        border: none;
        border-radius: var(--radius-sm);
        padding: var(--spacing-sm) var(--spacing-lg);
        font-weight: 600;
        transition: var(--transition);
    }
    
    .btn-print:hover {
        background: linear-gradient(135deg, #2563eb, var(--info));
        color: var(--white);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    @media print {
        .no-print {
            display: none !important;
        }
        
        body {
            background: white !important;
        }
        
        .report-card, .summary-card, .details-table {
            box-shadow: none !important;
            border: 1px solid #ddd !important;
        }
    }
    
    @media (max-width: 768px) {
        .page-header {
            padding: var(--spacing-lg);
            text-align: center;
        }
        
        .summary-card {
            margin-bottom: var(--spacing-md);
        }
        
        .account-item {
            flex-direction: column;
            align-items: flex-start;
            gap: var(--spacing-xs);
        }
        
        .account-balance {
            align-self: flex-end;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h1 class="mb-2">
                    <i class="fas fa-chart-line me-2"></i>
                    تقرير قائمة الدخل (الأرباح والخسائر)
                </h1>
                <p class="mb-0 opacity-90">
                    من {{ \Carbon\Carbon::parse($reportData['period']['start_date'])->format('d/m/Y') }} 
                    إلى {{ \Carbon\Carbon::parse($reportData['period']['end_date'])->format('d/m/Y') }}
                </p>
            </div>
            <div class="no-print">
                <button onclick="window.print()" class="btn btn-print me-2">
                    <i class="fas fa-print me-2"></i>
                    طباعة
                </button>
                <a href="{{ route('reports.income-statement') }}" class="btn btn-back">
                    <i class="fas fa-arrow-right me-2"></i>
                    رجوع
                </a>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-4 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="summary-card">
                <div class="icon-revenue summary-icon">
                    <i class="fas fa-arrow-up"></i>
                </div>
                <div class="summary-value text-success">
                    {{ number_format($reportData['summary']['total_revenue'], 2) }} ر.ي
                </div>
                <div class="summary-label">إجمالي الإيرادات</div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="summary-card">
                <div class="icon-expense summary-icon">
                    <i class="fas fa-arrow-down"></i>
                </div>
                <div class="summary-value text-danger">
                    {{ number_format($reportData['summary']['total_expense'], 2) }} ر.ي
                </div>
                <div class="summary-label">إجمالي المصروفات</div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="summary-card">
                <div class="icon-profit summary-icon">
                    <i class="fas fa-balance-scale"></i>
                </div>
                <div class="summary-value {{ $reportData['summary']['is_profit'] ? 'text-success' : 'text-danger' }}">
                    {{ number_format(abs($reportData['summary']['net_profit']), 2) }} ر.ي
                </div>
                <div class="summary-label">
                    {{ $reportData['summary']['is_profit'] ? 'صافي الربح' : 'صافي الخسارة' }}
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6">
            <div class="summary-card">
                <div class="icon-margin summary-icon">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="summary-value text-info">
                    {{ number_format($reportData['detailed_report']['financial_metrics']['profit_margin'], 1) }}%
                </div>
                <div class="summary-label">هامش الربح</div>
            </div>
        </div>
    </div>

    <!-- Detailed Report -->
    <div class="row g-4">
        <!-- Revenue Details -->
        <div class="col-lg-6">
            <div class="details-table">
                <div class="table-header" style="background: linear-gradient(135deg, var(--success), var(--success-light));">
                    <h5>
                        <i class="fas fa-plus-circle me-2"></i>
                        تفاصيل الإيرادات
                    </h5>
                </div>
                <div class="table-body">
                    @if(count($reportData['revenue_details']) > 0)
                        @foreach($reportData['revenue_details'] as $account)
                            <div class="account-item">
                                <div class="flex-grow-1">
                                    <div class="account-name">{{ $account['account_name'] }}</div>
                                    <div class="account-id">#{{ $account['account_id'] }}</div>
                                </div>
                                <div class="account-balance balance-positive">
                                    {{ number_format($account['balance'], 2) }} ر.ي
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="account-item text-center text-muted">
                            <i class="fas fa-info-circle me-2"></i>
                            لا توجد إيرادات للفترة المحددة
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Expense Details -->
        <div class="col-lg-6">
            <div class="details-table">
                <div class="table-header" style="background: linear-gradient(135deg, var(--danger), var(--danger-light));">
                    <h5>
                        <i class="fas fa-minus-circle me-2"></i>
                        تفاصيل المصروفات
                    </h5>
                </div>
                <div class="table-body">
                    @if(count($reportData['expense_details']) > 0)
                        @foreach($reportData['expense_details'] as $account)
                            <div class="account-item">
                                <div class="flex-grow-1">
                                    <div class="account-name">{{ $account['account_name'] }}</div>
                                    <div class="account-id">#{{ $account['account_id'] }}</div>
                                </div>
                                <div class="account-balance balance-negative">
                                    {{ number_format($account['balance'], 2) }} ر.ي
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="account-item text-center text-muted">
                            <i class="fas fa-info-circle me-2"></i>
                            لا توجد مصروفات للفترة المحددة
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Financial Metrics -->
    @if(isset($reportData['detailed_report']['financial_metrics']))
        <div class="report-card mt-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-calculator me-2"></i>
                    المؤشرات المالية الرئيسية
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="text-center">
                            <h6 class="text-muted">مجمل الربح</h6>
                            <h4 class="text-primary">
                                {{ number_format($reportData['detailed_report']['financial_metrics']['gross_profit'], 2) }} ر.ي
                            </h4>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center">
                            <h6 class="text-muted">الربح التشغيلي</h6>
                            <h4 class="text-info">
                                {{ number_format($reportData['detailed_report']['financial_metrics']['operating_profit'], 2) }} ر.ي
                            </h4>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-center">
                            <h6 class="text-muted">صافي الربح قبل الضريبة</h6>
                            <h4 class="{{ $reportData['detailed_report']['financial_metrics']['net_profit_before_tax'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($reportData['detailed_report']['financial_metrics']['net_profit_before_tax'], 2) }} ر.ي
                            </h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Report Footer -->
    <div class="report-card mt-4">
        <div class="card-body text-center text-muted">
            <small>
                <i class="fas fa-clock me-2"></i>
                تم إنشاء التقرير في: {{ \Carbon\Carbon::parse($reportData['generated_at'])->format('d/m/Y H:i:s') }}
            </small>
        </div>
    </div>
</div>
@endsection
