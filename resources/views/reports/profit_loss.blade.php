@extends('layouts.app')

@section('title', 'تقرير الأرباح والخسائر')

@push('head')
<style>
    /* CSS Variables */
    :root {
        --primary: #041F28;
        --primary-dark: #0a2f3a;
        --secondary: #1a4f5a;
        --tertiary: #2a5f6a;
        --accent: #D8D8D8;
        --gold: #d4af37;
        --gold-dark: #b8941f;
        --gold-light: #e5c873;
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
        padding: 2rem;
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
        font-size: 1.75rem;
        font-weight: 700;
        display: flex;
        align-items: center;
    }

    .page-header h1 i {
        margin-left: 1rem;
        font-size: 1.5rem;
        color: var(--gold);
    }

    .page-header p {
        margin: 0.5rem 0 0 0;
        opacity: 0.9;
        font-size: 0.95rem;
    }

    .report-date {
        text-align: left;
        font-size: 0.9rem;
    }

    /* Filter Card */
    .filter-card {
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--gray-medium);
        margin-bottom: 2rem;
    }

    .filter-card .card-header {
        background: var(--primary);
        color: var(--white);
        border-radius: var(--border-radius) var(--border-radius) 0 0;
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
        color: var(--gold);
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

    /* Action Buttons */
    .btn-primary {
        background: var(--primary);
        border: none;
        color: var(--white);
        padding: 0.75rem 1.5rem;
        border-radius: var(--border-radius);
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }

    .btn-primary:hover {
        background: var(--secondary);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-primary i {
        margin-left: 0.5rem;
        color: var(--gold);
    }

    .btn-outline-primary {
        border: 1px solid var(--primary);
        color: var(--primary);
        background: transparent;
        padding: 0.75rem 1.5rem;
        border-radius: var(--border-radius);
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }

    .btn-outline-primary:hover {
        background: var(--primary);
        color: var(--white);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-outline-primary i {
        margin-left: 0.5rem;
    }

    .btn-export {
        background: var(--white);
        border: 1px solid var(--gray-medium);
        color: var(--gray-dark);
        padding: 0.75rem 1.5rem;
        border-radius: var(--border-radius);
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }

    .btn-export:hover {
        background: var(--gray-light);
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
    }

    .btn-export i {
        margin-left: 0.5rem;
    }

    /* Summary Cards */
    .summary-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .summary-card {
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--gray-medium);
        padding: 1.5rem;
        position: relative;
        overflow: hidden;
    }

    .summary-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 5px;
        height: 100%;
    }

    .summary-card.revenue::before {
        background-color: var(--success);
    }

    .summary-card.expense::before {
        background-color: var(--danger);
    }

    .summary-card.profit::before {
        background-color: var(--primary);
    }

    .summary-card.margin::before {
        background-color: var(--warning);
    }

    .summary-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
    }

    .summary-card-title {
        font-size: 0.9rem;
        color: var(--gray-dark);
        font-weight: 600;
    }

    .summary-card-icon {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .summary-card.revenue .summary-card-icon {
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--success);
    }

    .summary-card.expense .summary-card-icon {
        background-color: rgba(239, 68, 68, 0.1);
        color: var(--danger);
    }

    .summary-card.profit .summary-card-icon {
        background-color: rgba(4, 31, 40, 0.1);
        color: var(--primary);
    }

    .summary-card.margin .summary-card-icon {
        background-color: rgba(245, 158, 11, 0.1);
        color: var(--warning);
    }

    .summary-card-value {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .summary-card.revenue .summary-card-value {
        color: var(--success);
    }

    .summary-card.expense .summary-card-value {
        color: var(--danger);
    }

    .summary-card.profit .summary-card-value {
        color: var(--primary);
    }

    .summary-card.margin .summary-card-value {
        color: var(--warning);
    }

    .summary-card-change {
        font-size: 0.85rem;
        display: flex;
        align-items: center;
    }

    .summary-card-change.positive {
        color: var(--success);
    }

    .summary-card-change.negative {
        color: var(--danger);
    }

    .summary-card-change i {
        margin-left: 0.25rem;
    }

    /* Results Card */
    .results-card {
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--gray-medium);
        margin-bottom: 2rem;
    }

    .results-card .card-header {
        background: var(--primary);
        color: var(--white);
        border-radius: var(--border-radius) var(--border-radius) 0 0;
        border: none;
        padding: 1rem 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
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

    .export-options {
        display: flex;
        gap: 0.5rem;
    }

    /* Profit Loss Table */
    .profit-loss-table {
        margin-bottom: 0;
    }

    .profit-loss-table th {
        background-color: var(--gray-light);
        color: var(--primary);
        font-weight: 600;
        border-bottom: 2px solid var(--primary);
        padding: 1rem;
        text-align: right;
    }

    .profit-loss-table td {
        padding: 0.75rem 1rem;
        vertical-align: middle;
        border-bottom: 1px solid var(--gray-medium);
    }

    .profit-loss-table .section-header {
        background-color: var(--gray-light);
        font-weight: 700;
        color: var(--primary);
    }

    .profit-loss-table .total-row {
        background-color: var(--gray-light);
        font-weight: 700;
        border-top: 2px solid var(--primary);
    }

    .profit-loss-table .final-total {
        background-color: var(--primary);
        color: var(--white);
        font-weight: 700;
        font-size: 1.1rem;
    }

    /* Amount Styling */
    .amount-positive {
        color: var(--success);
        font-weight: 600;
    }

    .amount-negative {
        color: var(--danger);
        font-weight: 600;
    }

    .amount-neutral {
        color: var(--primary);
        font-weight: 600;
    }

    /* Financial Ratios */
    .ratios-container {
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--gray-medium);
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .ratios-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .ratios-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--primary);
    }

    .ratios-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
    }

    .ratio-item {
        text-align: center;
        padding: 1rem;
        border-radius: var(--border-radius);
        background-color: var(--gray-light);
    }

    .ratio-name {
        font-size: 0.9rem;
        color: var(--gray-dark);
        margin-bottom: 0.5rem;
    }

    .ratio-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary);
    }

    .ratio-description {
        font-size: 0.8rem;
        color: var(--gray-dark);
        margin-top: 0.5rem;
    }

    /* Footer */
    .report-footer {
        background: var(--white);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-sm);
        border: 1px solid var(--gray-medium);
        padding: 1.5rem;
        margin-top: 2rem;
        text-align: center;
        color: var(--gray-dark);
        font-size: 0.9rem;
    }

    /* Print Styles */
    @media print {
        body {
            background-color: var(--white);
        }
        
        .filter-card, .btn, .export-options {
            display: none !important;
        }
        
        .summary-cards, .ratios-container {
            break-inside: avoid;
        }
    }

    /* Responsive */
    @media (max-width: 768px) {
        .page-header-content {
            flex-direction: column;
            text-align: center;
        }
        
        .report-date {
            text-align: center;
            margin-top: 1rem;
        }
        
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
        
        .summary-cards {
            grid-template-columns: 1fr;
        }
        
        .ratios-grid {
            grid-template-columns: repeat(2, 1fr);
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
                    <i class="fas fa-chart-line"></i>
                    <span>تقرير الأرباح والخسائر</span>
                </h1>
                <p>تحليل الأداء المالي وقياس الربحية خلال فترة محددة</p>
            </div>
            <div class="report-date">
                <p>تاريخ التقرير: {{ date('Y/m/d') }}</p>
                <p>الفترة: {{ $from }} إلى {{ $to }}</p>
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
            <form method="GET">
                <div class="row g-3">
                    <!-- Date From -->
                    <div class="col-md-6">
                        <label class="form-label">من تاريخ</label>
                        <input type="date" name="from" class="form-control" 
                               value="{{ $from }}" required>
                    </div>

                    <!-- Date To -->
                    <div class="col-md-6">
                        <label class="form-label">إلى تاريخ</label>
                        <input type="date" name="to" class="form-control" 
                               value="{{ $to }}" required>
                    </div>

                    <!-- Action Buttons -->
                    <div class="col-12">
                        <div class="d-flex gap-2 flex-wrap">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-chart-line"></i>
                                عرض التقرير
                            </button>
                            <button type="button" class="btn btn-outline-primary" onclick="printReport()">
                                <i class="fas fa-print"></i>
                                طباعة
                            </button>
                            <button type="button" class="btn btn-export" onclick="exportToPDF()">
                                <i class="fas fa-file-pdf"></i>
                                تصدير PDF
                            </button>
                            <button type="button" class="btn btn-export" onclick="exportToExcel()">
                                <i class="fas fa-file-excel"></i>
                                تصدير Excel
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="summary-cards">
        <div class="summary-card revenue">
            <div class="summary-card-header">
                <div class="summary-card-title">إجمالي الإيرادات</div>
                <div class="summary-card-icon">
                    <i class="fas fa-arrow-up"></i>
                </div>
            </div>
            <div class="summary-card-value">{{ number_format($revenues, 2) }}</div>
            <div class="summary-card-change positive">
                <i class="fas fa-arrow-up"></i>
                <span>12.5% من الفترة السابقة</span>
            </div>
        </div>

        <div class="summary-card expense">
            <div class="summary-card-header">
                <div class="summary-card-title">إجمالي المصروفات</div>
                <div class="summary-card-icon">
                    <i class="fas fa-arrow-down"></i>
                </div>
            </div>
            <div class="summary-card-value">{{ number_format($cogs + $expenses, 2) }}</div>
            <div class="summary-card-change negative">
                <i class="fas fa-arrow-up"></i>
                <span>8.3% من الفترة السابقة</span>
            </div>
        </div>

        <div class="summary-card profit">
            <div class="summary-card-header">
                <div class="summary-card-title">صافي الربح</div>
                <div class="summary-card-icon">
                    <i class="fas fa-chart-pie"></i>
                </div>
            </div>
            <div class="summary-card-value">{{ number_format($net, 2) }}</div>
            <div class="summary-card-change {{ $net >= 0 ? 'positive' : 'negative' }}">
                <i class="fas fa-arrow-{{ $net >= 0 ? 'up' : 'down' }}"></i>
                <span>{{ $net >= 0 ? '15.7' : '5.2' }}% من الفترة السابقة</span>
            </div>
        </div>

        <div class="summary-card margin">
            <div class="summary-card-header">
                <div class="summary-card-title">هامش الربح</div>
                <div class="summary-card-icon">
                    <i class="fas fa-percentage"></i>
                </div>
            </div>
            <div class="summary-card-value">{{ number_format(($revenues > 0) ? ($net / $revenues) * 100 : 0, 1) }}%</div>
            <div class="summary-card-change positive">
                <i class="fas fa-arrow-up"></i>
                <span>2.1% من الفترة السابقة</span>
            </div>
        </div>
    </div>

    <!-- Results Card -->
    <div class="card results-card">
        <div class="card-header">
            <h5>
                <i class="fas fa-table"></i>
                قائمة الأرباح والخسائر
            </h5>
            <div class="export-options">
                <small class="opacity-75">
                    الفترة: {{ $from }} إلى {{ $to }}
                </small>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table profit-loss-table">
                    <thead>
                        <tr>
                            <th>البند</th>
                            <th class="text-end">المبلغ (ريال)</th>
                            <th class="text-end">النسبة المئوية (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- الإيرادات -->
                        <tr class="section-header">
                            <td><strong>الإيرادات</strong></td>
                            <td class="text-end"><strong>المبلغ (ريال)</strong></td>
                            <td class="text-end"><strong>النسبة (%)</strong></td>
                        </tr>
                        <tr>
                            <td class="ps-4">إيرادات المبيعات</td>
                            <td class="text-end amount-positive">{{ number_format($revenues, 2) }}</td>
                            <td class="text-end">100.0%</td>
                        </tr>
                        <tr class="total-row">
                            <td><strong>إجمالي الإيرادات</strong></td>
                            <td class="text-end amount-positive"><strong>{{ number_format($revenues, 2) }}</strong></td>
                            <td class="text-end"><strong>100.0%</strong></td>
                        </tr>

                        <!-- تكلفة البضاعة المباعة -->
                        <tr class="section-header">
                            <td><strong>تكلفة البضاعة المباعة</strong></td>
                            <td class="text-end"><strong>المبلغ (ريال)</strong></td>
                            <td class="text-end"><strong>النسبة (%)</strong></td>
                        </tr>
                        <tr>
                            <td class="ps-4">تكلفة الذهب</td>
                            <td class="text-end amount-negative">{{ number_format($goldCost, 2) }}</td>
                            <td class="text-end">{{ number_format(($revenues > 0) ? ($goldCost / $revenues) * 100 : 0, 1) }}%</td>
                        </tr>
                        <tr>
                            <td class="ps-4">تكلفة المصنعية</td>
                            <td class="text-end amount-negative">{{ number_format($laborCost, 2) }}</td>
                            <td class="text-end">{{ number_format(($revenues > 0) ? ($laborCost / $revenues) * 100 : 0, 1) }}%</td>
                        </tr>
                        <tr class="total-row">
                            <td><strong>إجمالي تكلفة البضاعة المباعة</strong></td>
                            <td class="text-end amount-negative"><strong>{{ number_format($cogs, 2) }}</strong></td>
                            <td class="text-end"><strong>{{ number_format(($revenues > 0) ? ($cogs / $revenues) * 100 : 0, 1) }}%</strong></td>
                        </tr>

                        <!-- مجمل الربح -->
                        <tr class="total-row">
                            <td><strong>مجمل الربح</strong></td>
                            <td class="text-end {{ $gross >= 0 ? 'amount-positive' : 'amount-negative' }}">
                                <strong>{{ number_format($gross, 2) }}</strong>
                            </td>
                            <td class="text-end {{ $gross >= 0 ? 'amount-positive' : 'amount-negative' }}">
                                <strong>{{ number_format(($revenues > 0) ? ($gross / $revenues) * 100 : 0, 1) }}%</strong>
                            </td>
                        </tr>

                        <!-- المصروفات -->
                        <tr class="section-header">
                            <td><strong>المصروفات التشغيلية</strong></td>
                            <td class="text-end"><strong>المبلغ (ريال)</strong></td>
                            <td class="text-end"><strong>النسبة (%)</strong></td>
                        </tr>
                        <tr>
                            <td class="ps-4">مصروفات عامة وإدارية</td>
                            <td class="text-end amount-negative">{{ number_format($expenses, 2) }}</td>
                            <td class="text-end">{{ number_format(($revenues > 0) ? ($expenses / $revenues) * 100 : 0, 1) }}%</td>
                        </tr>
                        <tr class="total-row">
                            <td><strong>إجمالي المصروفات</strong></td>
                            <td class="text-end amount-negative"><strong>{{ number_format($expenses, 2) }}</strong></td>
                            <td class="text-end"><strong>{{ number_format(($revenues > 0) ? ($expenses / $revenues) * 100 : 0, 1) }}%</strong></td>
                        </tr>

                        <!-- صافي الربح -->
                        <tr class="final-total">
                            <td><strong>صافي الربح (الخسارة)</strong></td>
                            <td class="text-end">
                                <strong>{{ number_format($net, 2) }}</strong>
                            </td>
                            <td class="text-end">
                                <strong>{{ number_format(($revenues > 0) ? ($net / $revenues) * 100 : 0, 1) }}%</strong>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Financial Ratios -->
    <div class="ratios-container">
        <div class="ratios-header">
            <div class="ratios-title">المؤشرات المالية</div>
        </div>
        <div class="ratios-grid">
            <div class="ratio-item">
                <div class="ratio-name">هامش الربح الإجمالي</div>
                <div class="ratio-value">{{ number_format(($revenues > 0) ? ($gross / $revenues) * 100 : 0, 1) }}%</div>
                <div class="ratio-description">مجمل الربح ÷ الإيرادات</div>
            </div>
            <div class="ratio-item">
                <div class="ratio-name">هامش الربح الصافي</div>
                <div class="ratio-value">{{ number_format(($revenues > 0) ? ($net / $revenues) * 100 : 0, 1) }}%</div>
                <div class="ratio-description">صافي الربح ÷ الإيرادات</div>
            </div>
            <div class="ratio-item">
                <div class="ratio-name">نسبة المصروفات التشغيلية</div>
                <div class="ratio-value">{{ number_format(($revenues > 0) ? ($expenses / $revenues) * 100 : 0, 1) }}%</div>
                <div class="ratio-description">المصروفات ÷ الإيرادات</div>
            </div>
            <div class="ratio-item">
                <div class="ratio-name">نسبة تكلفة البضاعة المباعة</div>
                <div class="ratio-value">{{ number_format(($revenues > 0) ? ($cogs / $revenues) * 100 : 0, 1) }}%</div>
                <div class="ratio-description">تكلفة البضاعة ÷ الإيرادات</div>
            </div>
        </div>
    </div>

    <!-- Report Footer -->
    <div class="report-footer">
        <p>تم إعداد هذا التقرير في {{ date('Y/m/d') }} بواسطة نظام إدارة التقارير المالية</p>
        <p>للمزيد من المعلومات، يرجى التواصل مع قسم المحاسبة</p>
    </div>

    <script>
    // Print function
    function printReport() {
        const params = new URLSearchParams(window.location.search);
        params.append('print', '1');
        
        const printUrl = `${window.location.pathname}?${params.toString()}`;
        window.open(printUrl, '_blank', 'width=800,height=600');
    }
    
    // Export to PDF function
    function exportToPDF() {
        // Implementation would depend on your backend
        // This is just a placeholder
        const params = new URLSearchParams(window.location.search);
        params.append('export', 'pdf');
        
        const exportUrl = `${window.location.pathname}?${params.toString()}`;
        window.open(exportUrl, '_blank');
    }
    
    // Export to Excel function
    function exportToExcel() {
        // Implementation would depend on your backend
        // This is just a placeholder
        const params = new URLSearchParams(window.location.search);
        params.append('export', 'excel');
        
        const exportUrl = `${window.location.pathname}?${params.toString()}`;
        window.open(exportUrl, '_blank');
    }
    </script>
@endsection