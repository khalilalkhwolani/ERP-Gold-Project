@extends('layouts.app')
@section('title', 'إدارة المدفوعات')

@push('head')
<style>
    /* System-wide CSS Variables */
    :root {
        /* Primary Colors */
        --primary: #041F28;
        --primary-dark: #0a2f3a;
        --primary-light: #1a4f5a;

        /* Secondary Colors */
        --secondary: #d4af37;
        --secondary-dark: #b8941f;

        /* Accent Colors */
        --accent: #d4af37;
        --accent-dark: #b8941f;

        /* Status Colors */
        --success: #10b981;
        --success-light: #4ade80;
        --warning: #f59e0b;
        --danger: #ef4444;
        --danger-light: #f87171;
        --info: #3b82f6;

        /* Neutral Colors */
        --dark: #1f2937;
        --dark-light: #334155;
        --gray: #6b7280;
        --gray-light: #9ca3af;
        --light: #f3f4f6;
        --lighter: #f9fafb;
        --white: #ffffff;

        /* Special Colors */
        --gold: #d4af37;
        --gold-dark: #b8941f;
        --gold-light: #e5c873;
        --purple: #c084fc;
        --teal: #2dd4bf;

        /* Shadows */
        --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
        --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.12);
        --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.16);

        /* Transitions */
        --transition-fast: 0.15s ease-in-out;
        --transition-normal: 0.3s ease-in-out;
        --transition-slow: 0.5s ease-in-out;

        /* Border Radius */
        --radius-sm: 6px;
        --radius-md: 10px;
        --radius-lg: 15px;
        --radius-xl: 20px;
    }

    /* Page Header */
    .page-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: var(--white);
        padding: 2rem 0;
        margin-bottom: 2rem;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
    }

    .page-header h1 {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        text-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .page-header p {
        font-size: 1.1rem;
        opacity: 0.9;
        margin-bottom: 0;
    }

    /* Quick Access Cards */
    .card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15) !important;
    }

    .card .btn:hover {
        background: rgba(255,255,255,0.3) !important;
        transform: translateY(-1px);
    }

    /* Action Buttons */
    .action-buttons .btn {
        background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-dark) 100%);
        border: none;
        color: var(--dark);
        font-weight: 600;
        padding: 0.75rem 1.5rem;
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-sm);
        transition: all var(--transition-normal);
        margin: 0.25rem;
    }

    .action-buttons .btn:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
        background: linear-gradient(135deg, var(--secondary-dark) 0%, var(--secondary) 100%);
    }

    .action-buttons .btn-receipt {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: var(--white);
        border: 1px solid var(--accent);
    }

    .action-buttons .btn-receipt:hover {
        background: linear-gradient(135deg, var(--accent) 0%, var(--secondary-dark) 100%);
        color: var(--primary);
    }

    .action-buttons .btn-payment {
        background: linear-gradient(135deg, var(--accent) 0%, var(--secondary-dark) 100%);
        color: var(--primary);
        border: 1px solid var(--accent);
    }

    .action-buttons .btn-payment:hover {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: var(--white);
    }

    /* Stats Cards */
    .stats-card {
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        padding: 1.5rem;
        text-align: center;
        transition: all var(--transition-normal);
        border: 1px solid rgba(0,0,0,0.05);
    }

    .stats-card:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-md);
    }

    .stats-card .icon {
        font-size: 2.5rem;
        margin-bottom: 1rem;
        display: block;
    }

    .stats-card.receipts .icon { color: var(--success); }
    .stats-card.payments .icon { color: var(--warning); }
    .stats-card.net .icon { color: var(--info); }
    .stats-card.total .icon { color: var(--purple); }

    .stats-card .value {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--dark);
        margin-bottom: 0.5rem;
    }

    .stats-card .label {
        color: var(--gray);
        font-size: 0.9rem;
        font-weight: 500;
    }

    /* Search and Filter Section */
    .search-filters {
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .search-filters .form-control,
    .search-filters .form-select {
        border: 2px solid var(--light);
        border-radius: var(--radius-md);
        padding: 0.75rem 1rem;
        transition: all var(--transition-fast);
        background: var(--lighter);
    }

    .search-filters .form-control:focus,
    .search-filters .form-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
        background: var(--white);
    }

    /* Payments Table */
    .payments-table {
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        overflow: hidden;
    }

    .payments-table .table {
        margin-bottom: 0;
    }

    .payments-table .table thead th {
        background: linear-gradient(135deg, var(--light) 0%, var(--lighter) 100%);
        border: none;
        color: var(--dark);
        font-weight: 600;
        padding: 1rem;
        text-align: center;
    }

    .payments-table .table tbody td {
        padding: 1rem;
        vertical-align: middle;
        border-color: var(--light);
        text-align: center;
    }

    .payments-table .table tbody tr:hover {
        background: var(--lighter);
    }

    /* Payment Type Badges */
    .payment-badge {
        padding: 0.4rem 0.8rem;
        border-radius: var(--radius-sm);
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .payment-badge.receipt {
        background: rgba(16, 185, 129, 0.1);
        color: var(--success);
        border: 1px solid rgba(16, 185, 129, 0.2);
    }

    .payment-badge.payment {
        background: rgba(245, 158, 11, 0.1);
        color: var(--warning);
        border: 1px solid rgba(245, 158, 11, 0.2);
    }

    .payment-badge.transfer {
        background: rgba(59, 130, 246, 0.1);
        color: var(--info);
        border: 1px solid rgba(59, 130, 246, 0.2);
    }

    .payment-badge.sale-payment {
        background: rgba(59, 130, 246, 0.1);
        color: #0056b3;
        border: 1px solid rgba(59, 130, 246, 0.2);
    }

    .payment-badge.purchase-payment {
        background: rgba(253, 126, 20, 0.1);
        color: #e55a00;
        border: 1px solid rgba(253, 126, 20, 0.2);
    }

    .payment-badge.invoice-payment {
        background: rgba(111, 66, 193, 0.1);
        color: #5a2d91;
        border: 1px solid rgba(111, 66, 193, 0.2);
    }

    /* Action Buttons in Table */
    .table-actions {
        display: flex;
        gap: 0.5rem;
        justify-content: center;
    }

    .table-actions .btn {
        padding: 0.5rem 1rem;
        border-radius: var(--radius-sm);
        font-size: 0.85rem;
        border: none;
        transition: all var(--transition-fast);
        text-decoration: none;
        color: white;
        font-weight: 500;
    }

    .table-actions .btn-primary {
        background: linear-gradient(135deg, var(--primary) 0%, #0A3A4A 100%);
        color: var(--white);
    }

    .table-actions .btn-primary:hover {
        background: linear-gradient(135deg, #0A3A4A 0%, var(--primary) 100%);
        color: var(--white);
    }

    .table-actions .btn:hover {
        transform: translateY(-1px);
        box-shadow: var(--shadow-sm);
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 3rem;
        color: var(--gray);
    }

    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.5;
    }

    .empty-state h5 {
        color: var(--dark-light);
        margin-bottom: 1rem;
    }

    /* Pagination */
    .pagination {
        justify-content: center;
        margin-top: 2rem;
    }

    .pagination .page-link {
        border: 2px solid var(--light);
        color: var(--primary);
        padding: 0.5rem 1rem;
        margin: 0 0.25rem;
        border-radius: var(--radius-sm);
        transition: all var(--transition-fast);
    }

    .pagination .page-link:hover {
        background: var(--primary);
        border-color: var(--primary);
        color: var(--white);
    }

    .pagination .page-item.active .page-link {
        background: var(--primary);
        border-color: var(--primary);
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .page-header h1 {
            font-size: 2rem;
        }
        
        .action-buttons {
            text-align: center;
        }
        
        .action-buttons .btn {
            display: block;
            width: 100%;
            margin: 0.5rem 0;
        }
        
        .stats-card {
            margin-bottom: 1rem;
        }
        
        .table-responsive {
            font-size: 0.85rem;
        }
        
        .table-actions {
            flex-direction: column;
        }
    }

    /* Filter Tabs */
    .filter-tabs-section {
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .filter-tabs {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .filter-tab {
        background: var(--light);
        border: 2px solid transparent;
        border-radius: var(--radius-md);
        padding: 0.75rem 1.25rem;
        color: var(--dark);
        font-weight: 600;
        transition: all var(--transition-normal);
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        position: relative;
        overflow: hidden;
    }

    .filter-tab:hover {
        background: var(--primary);
        color: var(--white);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .filter-tab.active {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: var(--white);
        border-color: var(--primary);
        box-shadow: var(--shadow-md);
    }

    .filter-tab .badge {
        background: rgba(255, 255, 255, 0.2);
        color: inherit;
        border-radius: 50px;
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
        font-weight: 700;
        min-width: 1.5rem;
        text-align: center;
    }

    .filter-tab:not(.active) .badge {
        background: var(--primary);
        color: var(--white);
    }

    .filter-tab:not(.active):hover .badge {
        background: rgba(255, 255, 255, 0.3);
        color: var(--white);
    }

    .search-box {
        position: relative;
    }

    .search-box .form-control {
        padding-right: 2.5rem;
        border-radius: var(--radius-md);
        border: 2px solid var(--light);
        transition: all var(--transition-normal);
    }

    .search-box .form-control:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
    }

    .search-box .search-icon {
        position: absolute;
        right: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--muted);
        pointer-events: none;
    }

    /* Table Filtering */
    .payment-row {
        transition: all var(--transition-normal);
    }

    .payment-row.hidden {
        display: none !important;
    }

    .payment-row.highlight {
        background: rgba(67, 97, 238, 0.1) !important;
        border-left: 4px solid var(--primary);
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1>
                        <i class="fas fa-money-bill-wave me-3"></i>
                        إدارة المدفوعات
                    </h1>
                    <p>سندات القبض والصرف مع القيود المحاسبية التلقائية - إدارة شاملة للمدفوعات</p>
                </div>
                <div class="col-md-4 action-buttons text-end">
                    <a href="{{ route('receipt-vouchers.index') }}" class="btn btn-receipt">
                        <i class="fas fa-hand-holding-usd me-2"></i>
                        سندات القبض
                    </a>
                    <a href="{{ route('payment-vouchers.index') }}" class="btn btn-payment">
                        <i class="fas fa-cash-register me-2"></i>
                        سندات الصرف
                    </a>
                    <a href="{{ route('payments.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>
                        إضافة دفعة لفاتورة
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Access Cards -->
    <div class="container mb-4">
        <div class="row">
            <div class="col-md-6">
                <div class="card" style="background: linear-gradient(135deg, var(--success) 0%, #059669 100%); color: white; border: none; border-radius: var(--radius-lg); box-shadow: var(--shadow-md);">
                    <div class="card-body text-center p-4">
                        <i class="fas fa-hand-holding-usd" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.9;"></i>
                        <h4 class="card-title mb-3">سندات القبض</h4>
                        <p class="card-text mb-3">إدارة ومتابعة جميع سندات القبض والمدفوعات الواردة</p>
                        <a href="{{ route('receipt-vouchers.index') }}" class="btn" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3); border-radius: var(--radius-md); padding: 0.75rem 2rem; font-weight: 600; transition: all var(--transition-normal);">
                            <i class="fas fa-arrow-left me-2"></i>
                            عرض سندات القبض
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card" style="background: linear-gradient(135deg, var(--warning) 0%, var(--secondary-dark) 100%); color: white; border: none; border-radius: var(--radius-lg); box-shadow: var(--shadow-md);">
                    <div class="card-body text-center p-4">
                        <i class="fas fa-money-bill-alt" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.9;"></i>
                        <h4 class="card-title mb-3">سندات الصرف</h4>
                        <p class="card-text mb-3">إدارة ومتابعة جميع سندات الصرف والمدفوعات الصادرة</p>
                        <a href="{{ route('payment-vouchers.index') }}" class="btn" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3); border-radius: var(--radius-md); padding: 0.75rem 2rem; font-weight: 600; transition: all var(--transition-normal);">
                            <i class="fas fa-arrow-left me-2"></i>
                            عرض سندات الصرف
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="container mb-4">
        <div class="row">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon total">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div class="stats-number" id="totalPayments">{{ $statistics['totalPayments'] ?? 0 }}</div>
                    <div class="stats-label">إجمالي المدفوعات</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon sales">
                        <i class="fas fa-arrow-down"></i>
                    </div>
                    <div class="stats-number" id="salesPayments">{{ $statistics['salesPayments'] ?? 0 }}</div>
                    <div class="stats-label">مدفوعات المبيعات</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon purchases">
                        <i class="fas fa-arrow-up"></i>
                    </div>
                    <div class="stats-number" id="purchasePayments">{{ $statistics['purchasePayments'] ?? 0 }}</div>
                    <div class="stats-label">مدفوعات المشتريات</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="stats-icon amount">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div class="stats-number" id="totalAmount">
                        {{ number_format($statistics['totalAmount'] ?? 0, 2) }} ر.ي
                    </div>
                    <div class="stats-label">إجمالي المبالغ</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Tabs Section -->
    <div class="filter-tabs-section mb-4">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="filter-tabs">
                        <button class="filter-tab active" data-filter="all" id="tab-all">
                            <i class="fas fa-list me-2"></i>
                            جميع المدفوعات
                            <span class="badge">{{ $statistics['totalPayments'] ?? 0 }}</span>
                        </button>
                        <button class="filter-tab" data-filter="vouchers" id="tab-vouchers">
                            <i class="fas fa-receipt me-2"></i>
                            السندات
                            <span class="badge">{{ ($statistics['salesPayments'] ?? 0) + ($statistics['purchasePayments'] ?? 0) }}</span>
                        </button>
                        <button class="filter-tab" data-filter="purchase-payments" id="tab-purchase-payments">
                            <i class="fas fa-shopping-cart me-2"></i>
                            مدفوعات المشتريات
                            <span class="badge" id="purchase-payments-count">
                                @php
                                    $purchasePaymentsCount = 0;
                                    if (isset($paymentsData)) {
                                        foreach ($paymentsData as $payment) {
                                            if (isset($payment->source_type) && $payment->source_type === 'invoice_payment' &&
                                                isset($payment->AccountType) && $payment->AccountType === 'Supplier') {
                                                $purchasePaymentsCount++;
                                            }
                                        }
                                    }
                                    echo $purchasePaymentsCount;
                                @endphp
                            </span>
                        </button>
                        <button class="filter-tab" data-filter="sale-payments" id="tab-sale-payments">
                            <i class="fas fa-cash-register me-2"></i>
                            مدفوعات المبيعات
                            <span class="badge" id="sale-payments-count">
                                @php
                                    $salePaymentsCount = 0;
                                    if (isset($paymentsData)) {
                                        foreach ($paymentsData as $payment) {
                                            if (isset($payment->source_type) && $payment->source_type === 'invoice_payment' &&
                                                (!isset($payment->AccountType) || $payment->AccountType !== 'Supplier')) {
                                                $salePaymentsCount++;
                                            }
                                        }
                                    }
                                    echo $salePaymentsCount;
                                @endphp
                            </span>
                        </button>
                    </div>
                </div>
                <div class="col-md-4 text-end">
                    <div class="search-box">
                        <input type="text" class="form-control" id="quickSearch" placeholder="البحث السريع...">
                        <i class="fas fa-search search-icon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filter Section -->
    <div class="search-filters">
        <form method="GET" action="{{ route('payments.index') }}" id="filterForm">
            <div class="row">
                <div class="col-md-3">
                    <label class="form-label">البحث</label>
                    <input type="text" class="form-control" name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="رقم السند، الوصف، أو اسم الحساب">
                </div>
                <div class="col-md-2">
                    <label class="form-label">نوع السند</label>
                    <select class="form-select" name="type">
                        <option value="">الكل</option>
                        <option value="receipt" {{ ($filters['type'] ?? '') === 'receipt' ? 'selected' : '' }}>سند قبض</option>
                        <option value="payment" {{ ($filters['type'] ?? '') === 'payment' ? 'selected' : '' }}>سند صرف</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">من تاريخ</label>
                    <input type="date" class="form-control" name="date_from"
                           value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">إلى تاريخ</label>
                    <input type="date" class="form-control" name="date_to"
                           value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">المستخدم</label>
                    <select class="form-select" name="user_id">
                        <option value="">الكل</option>
                        @foreach($users as $user)
                            <option value="{{ $user->UserID }}"
                                {{ ($filters['user_id'] ?? '') == $user->UserID ? 'selected' : '' }}>
                                {{ $user->FullName }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Payments Table -->
    <div class="payments-table">
        @php
            // تحديد نوع البيانات المرسلة
            $paymentsData = [];
            $hasPayments = false;

            if (isset($payments['data']) && is_array($payments['data'])) {
                // البيانات من PaymentsController (array format)
                $paymentsData = $payments['data'];
                $hasPayments = count($paymentsData) > 0;
            } elseif (isset($payments) && is_object($payments) && method_exists($payments, 'count')) {
                // البيانات من PaymentController (Paginator format)
                $paymentsData = $payments->items();
                $hasPayments = $payments->count() > 0;
            } elseif (isset($payments) && is_array($payments)) {
                // البيانات كـ array مباشر
                $paymentsData = $payments;
                $hasPayments = count($paymentsData) > 0;
            }
        @endphp

        @if($hasPayments)
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>رقم السند</th>
                            <th>التاريخ</th>
                            <th>النوع</th>
                            <th>الصندوق</th>
                            <th>إلى حساب</th>
                            <th>المبلغ</th>
                            <th>العملة</th>
                            <th>الوصف</th>
                            <th>المستخدم</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($paymentsData as $payment)
                            @php
                                // تحديد البيانات حسب نوع الكائن
                                $paymentNumber = $payment->PaymentNumber ?? $payment->payment_number ?? ($payment->number ?? '');
                                $paymentDate = '';

                                // تحديد نوع الدفعة للفلترة
                                $paymentType = 'voucher'; // افتراضي للسندات
                                if (isset($payment->source_type)) {
                                    if ($payment->source_type === 'invoice_payment') {
                                        // تحديد نوع الفاتورة بناءً على AccountType أو TransactionID
                                        if (isset($payment->AccountType)) {
                                            if ($payment->AccountType === 'Customer') {
                                                $paymentType = 'sale-payment'; // دفعة من عميل (مبيعات)
                                            } elseif ($payment->AccountType === 'Supplier') {
                                                $paymentType = 'purchase-payment'; // دفعة لمورد (مشتريات)
                                            } else {
                                                $paymentType = 'sale-payment'; // افتراضي للمبيعات
                                            }
                                        } else {
                                            $paymentType = 'sale-payment'; // افتراضي للمبيعات
                                        }
                                    }
                                }

                                if (isset($payment->PaymentDate)) {
                                    $paymentDate = is_string($payment->PaymentDate) ? $payment->PaymentDate : $payment->PaymentDate->format('Y-m-d');
                                } elseif (isset($payment->date)) {
                                    $paymentDate = is_string($payment->date) ? $payment->date : $payment->date->format('Y-m-d');
                                }

                                // تحديد نوع السند والأيقونة بناءً على المصدر
                                if (isset($payment->source_type) && $payment->source_type === 'invoice_payment') {
                                    // دفعة فاتورة
                                    if ($paymentType === 'sale-payment') {
                                        $typeLabel = 'دفعة مبيعات';
                                        $typeIcon = 'fa-cash-register';
                                        $typeKey = 'sale-payment';
                                    } elseif ($paymentType === 'purchase-payment') {
                                        $typeLabel = 'دفعة مشتريات';
                                        $typeIcon = 'fa-shopping-cart';
                                        $typeKey = 'purchase-payment';
                                    } else {
                                        $typeLabel = 'دفعة فاتورة';
                                        $typeIcon = 'fa-file-invoice-dollar';
                                        $typeKey = 'invoice-payment';
                                    }
                                } else {
                                    // سند عادي
                                    if (isset($payment->debit) && $payment->debit > 0) {
                                        $typeLabel = 'سند قبض';
                                        $typeIcon = 'fa-hand-holding-usd';
                                        $typeKey = 'receipt';
                                    } elseif (isset($payment->credit) && $payment->credit > 0) {
                                        $typeLabel = 'سند صرف';
                                        $typeIcon = 'fa-money-bill-alt';
                                        $typeKey = 'payment';
                                    } else {
                                        // استخدام القيم الافتراضية من الاستعلام
                                        $typeLabel = $payment->type_label ?? 'سند دفع';
                                        $typeIcon = $payment->type_icon ?? 'fa-money-bill-alt';
                                        $typeKey = $payment->type_key ?? 'payment';
                                    }
                                }

                                $fromAccount = '';
                                if (isset($payment->fromAccount->AccountName)) {
                                    $fromAccount = $payment->fromAccount->AccountName;
                                } elseif (isset($payment->from_account)) {
                                    $fromAccount = $payment->from_account;
                                }

                                $toAccount = '';
                                if (isset($payment->toAccount->AccountName)) {
                                    $toAccount = $payment->toAccount->AccountName;
                                } elseif (isset($payment->to_account)) {
                                    $toAccount = $payment->to_account;
                                }

                                $amount = $payment->Amount ?? $payment->amount ?? 0;
                            @endphp
                            <tr class="payment-row" data-type="{{ $paymentType }}" data-source="{{ $payment->source_type ?? 'voucher' }}"
                                data-search="{{ strtolower($paymentNumber . ' ' . ($payment->Description ?? '') . ' ' . ($payment->AccountName ?? '')) }}">
                                <td>
                                    <strong>{{ $paymentNumber }}</strong>
                                </td>
                                <td>
                                    {{ $paymentDate }}
                                </td>
                                <td>
                                    <span class="payment-badge {{ $typeKey }}">
                                        <i class="{{ $typeIcon }}"></i>
                                        {{ $typeLabel }}
                                    </span>
                                </td>
                                <td>{{ $fromAccount }}</td>
                                <td>{{ $toAccount }}</td>
                                <td>
                                    <strong>{{ number_format($amount, 2) }}</strong>
                                </td>
                                @php
                                    $currency = '';
                                    if (isset($payment->currency->CurrencyCode)) {
                                        $currency = $payment->currency->CurrencyCode;
                                    } elseif (isset($payment->currency)) {
                                        $currency = $payment->currency;
                                    }

                                    $description = $payment->Description ?? $payment->description ?? '';

                                    $user = '';
                                    if (isset($payment->user->FullName)) {
                                        $user = $payment->user->FullName;
                                    } elseif (isset($payment->user)) {
                                        $user = $payment->user;
                                    }

                                    $paymentId = $payment->PaymentID ?? $payment->id ?? 0;
                                @endphp
                                <td>{{ $currency }}</td>
                                <td>{{ Str::limit($description, 50) }}</td>
                                <td>{{ $user }}</td>
                                <td>
                                    <div class="table-actions">
                                        @php
                                            // تحديد نوع السند والرابط المناسب
                                            $voucherRoute = '';
                                            $voucherTitle = '';
                                            $voucherIcon = '';

                                            if (isset($payment->type_key)) {
                                                if ($payment->type_key === 'receipt') {
                                                    $voucherRoute = route('receipt-vouchers.index');
                                                    $voucherTitle = 'عرض سند القبض';
                                                    $voucherIcon = 'fa-receipt';
                                                } elseif ($payment->type_key === 'payment') {
                                                    $voucherRoute = route('payment-vouchers.index');
                                                    $voucherTitle = 'عرض سند الصرف';
                                                    $voucherIcon = 'fa-money-bill-wave';
                                                } else {
                                                    $voucherRoute = route('payments.show', $paymentId);
                                                    $voucherTitle = 'عرض السند';
                                                    $voucherIcon = 'fa-file-invoice';
                                                }
                                            } else {
                                                $voucherRoute = route('payments.show', $paymentId);
                                                $voucherTitle = 'عرض السند';
                                                $voucherIcon = 'fa-file-invoice';
                                            }
                                        @endphp

                                        @if($paymentId && $voucherRoute)
                                            <a href="{{ $voucherRoute }}"
                                               class="btn btn-primary"
                                               title="{{ $voucherTitle }}">
                                                <i class="fas {{ $voucherIcon }}"></i>
                                                عرض السند
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if(isset($payments['pagination']) && $payments['pagination']['last_page'] > 1)
                {{-- Pagination for PaymentsController (array format) --}}
                <nav aria-label="Payments pagination">
                    <ul class="pagination">
                        @if($payments['pagination']['current_page'] > 1)
                            <li class="page-item">
                                <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $payments['pagination']['current_page'] - 1]) }}">
                                    السابق
                                </a>
                            </li>
                        @endif

                        @for($i = 1; $i <= $payments['pagination']['last_page']; $i++)
                            <li class="page-item {{ $i == $payments['pagination']['current_page'] ? 'active' : '' }}">
                                <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $i]) }}">
                                    {{ $i }}
                                </a>
                            </li>
                        @endfor

                        @if($payments['pagination']['current_page'] < $payments['pagination']['last_page'])
                            <li class="page-item">
                                <a class="page-link" href="{{ request()->fullUrlWithQuery(['page' => $payments['pagination']['current_page'] + 1]) }}">
                                    التالي
                                </a>
                            </li>
                        @endif
                    </ul>
                </nav>
            @elseif(isset($payments) && is_object($payments) && method_exists($payments, 'links'))
                {{-- Pagination for PaymentController (Paginator format) --}}
                {{ $payments->links() }}
            @endif

        @else
            <div class="empty-state">
                <i class="fas fa-money-bill-wave"></i>
                <h5>لا توجد مدفوعات</h5>
                <p>لم يتم العثور على أي سندات قبض أو صرف</p>
                <div class="mt-3">
                    <a href="{{ route('receipt-vouchers.index') }}" class="btn btn-primary me-2">
                        <i class="fas fa-list me-2"></i>
                        سندات القبض
                    </a>
                    <a href="{{ route('payment-vouchers.index') }}" class="btn btn-warning">
                        <i class="fas fa-list me-2"></i>
                        سندات الصرف
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>

<script>
// Filter Tabs and Search Functionality
document.addEventListener('DOMContentLoaded', function() {
    let currentFilter = 'all';

    // Filter Tabs
    const filterTabs = document.querySelectorAll('.filter-tab');
    const paymentRows = document.querySelectorAll('.payment-row');
    const quickSearch = document.getElementById('quickSearch');

    // Tab Click Handler
    filterTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const filter = this.dataset.filter;

            // Update active tab
            filterTabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');

            // Apply filter
            applyFilter(filter);
            currentFilter = filter;
        });
    });

    // Quick Search
    if (quickSearch) {
        quickSearch.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            applySearch(searchTerm);
        });
    }

    // Apply Filter Function
    function applyFilter(filter) {
        paymentRows.forEach(row => {
            const type = row.dataset.type;
            const source = row.dataset.source;
            let show = false;

            switch(filter) {
                case 'all':
                    show = true;
                    break;
                case 'vouchers':
                    show = (source !== 'invoice_payment');
                    break;
                case 'purchase-payments':
                    show = (type === 'purchase-payment');
                    break;
                case 'sale-payments':
                    show = (type === 'sale-payment');
                    break;
            }

            if (show) {
                row.classList.remove('hidden');
            } else {
                row.classList.add('hidden');
            }
        });

        updateCounts();
        checkNoResults();
    }

    // Apply Search Function
    function applySearch(searchTerm) {
        if (!searchTerm) {
            paymentRows.forEach(row => row.classList.remove('highlight'));
            applyFilter(currentFilter);
            return;
        }

        paymentRows.forEach(row => {
            const searchData = row.dataset.search || '';

            if (searchData.includes(searchTerm)) {
                row.classList.remove('hidden');
                row.classList.add('highlight');
            } else {
                row.classList.add('hidden');
                row.classList.remove('highlight');
            }
        });

        updateCounts();
        checkNoResults();
    }

    // Update Counts
    function updateCounts() {
        const voucherCount = document.querySelectorAll('.payment-row:not([data-source="invoice_payment"]):not(.hidden)').length;
        const purchaseCount = document.querySelectorAll('.payment-row[data-type="purchase-payment"]:not(.hidden)').length;
        const saleCount = document.querySelectorAll('.payment-row[data-type="sale-payment"]:not(.hidden)').length;
        const totalCount = document.querySelectorAll('.payment-row:not(.hidden)').length;

        const tabAll = document.querySelector('#tab-all .badge');
        const tabVouchers = document.querySelector('#tab-vouchers .badge');
        const tabPurchase = document.querySelector('#tab-purchase-payments .badge');
        const tabSale = document.querySelector('#tab-sale-payments .badge');

        if (tabAll) tabAll.textContent = totalCount;
        if (tabVouchers) tabVouchers.textContent = voucherCount;
        if (tabPurchase) tabPurchase.textContent = purchaseCount;
        if (tabSale) tabSale.textContent = saleCount;
    }

    // Check No Results
    function checkNoResults() {
        const visibleRows = document.querySelectorAll('.payment-row:not(.hidden)').length;
        const noResultsRow = document.getElementById('no-results-row');

        if (visibleRows === 0 && !noResultsRow) {
            const tbody = document.querySelector('.payments-table tbody');
            if (tbody) {
                const noResults = document.createElement('tr');
                noResults.id = 'no-results-row';
                noResults.innerHTML = `
                    <td colspan="8" class="text-center py-4">
                        <div class="text-muted">
                            <i class="fas fa-search fa-2x mb-2"></i>
                            <p class="mb-0">لا توجد نتائج مطابقة للبحث</p>
                        </div>
                    </td>
                `;
                tbody.appendChild(noResults);
            }
        } else if (visibleRows > 0 && noResultsRow) {
            noResultsRow.remove();
        }
    }

    // Initialize
    updateCounts();

    // Auto-submit form on filter change
    const filterForm = document.getElementById('filterForm');
    if (filterForm) {
        const filterInputs = filterForm.querySelectorAll('select, input[type="date"]');

        filterInputs.forEach(input => {
            input.addEventListener('change', function() {
                filterForm.submit();
            });
        });

        // Search input with debounce
        const searchInput = filterForm.querySelector('input[name="search"]');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    filterForm.submit();
                }, 500);
            });
        }
    }
});

// Delete payment function
function deletePayment(paymentId) {
    if (confirm('هل أنت متأكد من حذف هذا السند؟\nسيتم حذف القيد المحاسبي المرتبط به أيضاً.')) {
        fetch(`/payments/${paymentId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('حدث خطأ أثناء حذف السند: ' + (data.errors ? data.errors.join(', ') : 'خطأ غير معروف'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('حدث خطأ أثناء حذف السند');
        });
    }
}
</script>
@endsection
