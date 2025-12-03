@extends('layouts.app')

@section('title', 'سندات الصرف')

@push('head')
<style>
    :root {
        --primary: #041F28;
        --gold: #d4af37;
        --white: #ffffff;
        --text-light: rgba(255, 255, 255, 0.9);
        --text-dim: rgba(255, 255, 255, 0.7);
        --shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        --transition: all 0.3s ease;
        --payment-primary: #766C2D; /* ذهبي داكن */
        --payment-secondary: #1E363E; /* أزرق داكن */
        --payment-light: #f8f9fa;
        --payment-dark: #1a2e35;
    }

    /* Header Styles */
    .page-header {
        background: linear-gradient(135deg, var(--payment-primary) 0%, var(--payment-secondary) 100%);
        color: white;
        padding: 2rem;
        border-radius: 16px;
        margin-bottom: 2rem;
        box-shadow: 0 8px 32px rgba(118, 108, 45, 0.3);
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
        font-size: 2rem;
        font-weight: 700;
        margin: 0;
        position: relative;
        z-index: 1;
    }

    .page-subtitle {
        font-size: 1.1rem;
        opacity: 0.9;
        margin: 0.5rem 0 0 0;
        position: relative;
        z-index: 1;
    }

    /* Statistics Cards */
    .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: white;
        padding: 1.5rem;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        border-left: 4px solid;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    }

    .stat-card.total { border-left-color: var(--payment-primary); }
    .stat-card.posted { border-left-color: var(--gold); }
    .stat-card.draft { border-left-color: #f59e0b; }
    .stat-card.today { border-left-color: var(--payment-secondary); }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
        margin-bottom: 1rem;
    }

    .stat-card.total .stat-icon { background: var(--payment-primary); }
    .stat-card.posted .stat-icon { background: var(--gold); }
    .stat-card.draft .stat-icon { background: #f59e0b; }
    .stat-card.today .stat-icon { background: #6366f1; }

    .stat-number {
        font-size: 2rem;
        font-weight: 700;
        color: #1f2937;
        margin: 0;
        font-variant-numeric: lining-nums;
        unicode-bidi: embed;
        direction: ltr;
        text-align: right;
    }

    .stat-label {
        font-size: 0.875rem;
        color: #6b7280;
        margin: 0.25rem 0 0 0;
        font-weight: 500;
    }

    /* Filters */
    .filters-container {
        background: white;
        padding: 1.5rem;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        margin-bottom: 2rem;
    }

    .filters-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        align-items: end;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
    }

    .filter-label {
        font-weight: 600;
        color: #374151;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
    }

    .filter-control {
        padding: 0.5rem 0.75rem;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        font-size: 0.875rem;
        transition: var(--transition);
        background: white;
        height: 38px;
    }

    .filter-control:focus {
        outline: none;
        border-color: var(--payment-primary);
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
    }

    .btn-filter {
        background: var(--payment-primary);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
    }

    .btn-filter:hover {
        background: var(--payment-secondary);
        transform: translateY(-1px);
    }

    /* Create Button */
    .create-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .create-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: #1f2937;
        margin: 0;
    }

    .btn-create {
        background: linear-gradient(135deg, var(--payment-primary) 0%, var(--payment-secondary) 100%);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        transition: var(--transition);
    }

    .btn-create:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
        color: white;
        text-decoration: none;
    }

    /* Table Styles */
    .table-container {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }

    .table {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
    }

    .table th {
        background: #f8fafc;
        padding: 1rem;
        text-align: right;
        font-weight: 600;
        color: #374151;
        border-bottom: 1px solid #e5e7eb;
        font-size: 0.875rem;
    }

    .table td {
        padding: 1rem;
        border-bottom: 1px solid #f3f4f6;
        color: #1f2937;
        font-size: 0.875rem;
    }

    .table tbody tr:hover {
        background: #f9fafb;
    }

    .table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Status Badge */
    .status-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        text-align: center;
        display: inline-block;
        min-width: 60px;
    }

    .status-badge.posted {
        background: #d1fae5;
        color: #065f46;
    }

    .status-badge.draft {
        background: #fef3c7;
        color: #92400e;
    }

    /* Action Buttons */
    .actions-cell {
        display: flex;
        gap: 0.5rem;
        justify-content: center;
    }

    .action-btn {
        width: 32px;
        height: 32px;
        border: none;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: var(--transition);
        font-size: 0.875rem;
    }

    .btn-view {
        background: rgba(220, 38, 38, 0.1);
        color: var(--payment-primary);
    }

    .btn-view:hover {
        background: rgba(220, 38, 38, 0.2);
    }

    .btn-post {
        background: rgba(4, 31, 40, 0.1);
        color: var(--primary);
    }

    .btn-post:hover {
        background: rgba(4, 31, 40, 0.2);
    }

    .btn-edit {
        background: #dbeafe;
        color: #1d4ed8;
    }

    .btn-edit:hover {
        background: #bfdbfe;
    }

    .btn-delete {
        background: #fee2e2;
        color: #dc2626;
    }

    .btn-delete:hover {
        background: #fecaca;
    }

    /* Numbers formatting */
    .number-display {
        font-variant-numeric: lining-nums;
        unicode-bidi: embed;
        direction: ltr;
        text-align: right;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* Pagination */
    .pagination-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.5rem;
        background: #f8fafc;
        border-top: 1px solid #e5e7eb;
    }

    .pagination-info {
        color: #6b7280;
        font-size: 0.875rem;
    }

    .pagination-controls {
        display: flex;
        gap: 0.5rem;
    }

    .page-btn {
        padding: 0.5rem 0.75rem;
        border: 1px solid #d1d5db;
        background: white;
        color: #374151;
        border-radius: 6px;
        cursor: pointer;
        transition: var(--transition);
        font-size: 0.875rem;
    }

    .page-btn:hover {
        background: #f3f4f6;
    }

    .page-btn.active {
        background: var(--payment-primary);
        color: white;
        border-color: var(--payment-primary);
    }

    .page-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* Loading */
    .loading {
        text-align: center;
        padding: 3rem;
        color: #6b7280;
    }

    .loading i {
        font-size: 2rem;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 3rem;
        color: #6b7280;
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #d1d5db;
    }

    /* Modal Styles */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1000;
        display: none;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: white;
        border-radius: 12px;
        max-width: 600px;
        width: 90%;
        max-height: 80vh;
        overflow-y: auto;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }

    .modal-header {
        padding: 1.5rem;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: #1f2937;
    }

    .modal-close {
        background: none;
        border: none;
        font-size: 1.5rem;
        color: #6b7280;
        cursor: pointer;
        padding: 0.5rem;
        border-radius: 6px;
        transition: all 0.2s ease;
    }

    .modal-close:hover {
        background: #f3f4f6;
        color: #374151;
    }

    .modal-body {
        padding: 1.5rem;
    }

    /* Form Container Styles */
    .form-container {
        background: white;
        border-radius: 16px;
        box-shadow: var(--shadow);
        overflow: hidden;
        margin-bottom: 2rem;
        border: 2px solid var(--payment-primary);
    }

    .form-header {
        background: linear-gradient(135deg, var(--payment-primary) 0%, var(--payment-secondary) 100%);
        color: white;
        padding: 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .form-title {
        font-size: 1.25rem;
        font-weight: 600;
        margin: 0;
    }

    .form-close {
        background: none;
        border: none;
        color: white;
        font-size: 1.5rem;
        cursor: pointer;
        padding: 0.5rem;
        border-radius: 6px;
        transition: all 0.2s ease;
    }

    .form-close:hover {
        background: rgba(255, 255, 255, 0.2);
    }

    .form-section {
        padding: 1.25rem;
        border-bottom: 1px solid #e5e7eb;
    }

    .form-section:last-child {
        border-bottom: none;
    }

    .form-section-title {
        font-size: 1rem;
        font-weight: 600;
        color: #374151;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .form-section-title i {
        color: var(--payment-primary);
    }

    .form-group {
        margin-bottom: 1rem;
    }

    .form-label {
        display: block;
        font-weight: 600;
        color: #374151;
        margin-bottom: 0.375rem;
        font-size: 0.875rem;
    }

    .form-control {
        width: 100%;
        padding: 0.5rem 0.75rem;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        font-size: 0.875rem;
        transition: var(--transition);
        background: white;
        height: 38px;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--payment-primary);
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
    }

    .form-control.is-invalid {
        border-color: #ef4444;
    }

    .invalid-feedback {
        color: #ef4444;
        font-size: 0.875rem;
        margin-top: 0.25rem;
    }

    .voucher-number-display {
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
        padding: 0.5rem 0.75rem;
        font-weight: 600;
        color: var(--payment-primary);
        font-size: 0.875rem;
        height: 38px;
        display: flex;
        align-items: center;
    }

    .required {
        color: #ef4444;
    }

    /* Search Container */
    .search-container {
        position: relative;
    }

    .search-results {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border: 1px solid #d1d5db;
        border-top: none;
        border-radius: 0 0 6px 6px;
        max-height: 200px;
        overflow-y: auto;
        z-index: 100;
        display: none;
    }

    .search-result-item {
        padding: 0.75rem;
        cursor: pointer;
        border-bottom: 1px solid #f3f4f6;
        transition: background-color 0.2s ease;
    }

    .search-result-item:hover {
        background: #f8fafc;
    }

    .search-result-item:last-child {
        border-bottom: none;
    }

    .account-name {
        font-weight: 600;
        color: #1f2937;
    }

    .account-code {
        font-size: 0.75rem;
        color: #6b7280;
        margin-top: 0.25rem;
    }

    /* Form Check */
    .form-check {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .form-check-input {
        width: 1.25rem;
        height: 1.25rem;
        border: 2px solid #d1d5db;
        border-radius: 4px;
        cursor: pointer;
    }

    .form-check-input:checked {
        background-color: #10b981;
        border-color: #10b981;
    }

    .form-check-label {
        cursor: pointer;
        color: #374151;
        font-weight: 500;
    }

    /* Form Buttons */
    .btn-primary {
        background: linear-gradient(135deg, var(--payment-primary) 0%, var(--payment-secondary) 100%);
        border: none;
        color: white;
        padding: 0.5rem 1.25rem;
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.875rem;
        transition: var(--transition);
        cursor: pointer;
    }

    .btn-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(118, 108, 45, 0.3);
    }

    .btn-secondary {
        background: #6b7280;
        border: none;
        color: white;
        padding: 0.5rem 1.25rem;
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.875rem;
        transition: var(--transition);
        cursor: pointer;
    }

    .btn-secondary:hover {
        background: #4b5563;
        transform: translateY(-1px);
    }

    /* Toast Styles */
    .toast {
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        margin-bottom: 0.5rem;
        padding: 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        min-width: 300px;
        border-left: 4px solid;
    }

    .toast-success {
        border-left-color: #10b981;
    }

    .toast-error {
        border-left-color: #ef4444;
    }

    .toast-info {
        border-left-color: #3b82f6;
    }

    .toast-content {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .toast-success .toast-content i {
        color: #10b981;
    }

    .toast-error .toast-content i {
        color: #ef4444;
    }

    .toast-info .toast-content i {
        color: #3b82f6;
    }

    .toast-close {
        background: none;
        border: none;
        color: #6b7280;
        cursor: pointer;
        padding: 0.25rem;
        border-radius: 4px;
        transition: all 0.2s ease;
    }

    .toast-close:hover {
        background: #f3f4f6;
        color: #374151;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .stats-container {
            grid-template-columns: 1fr;
        }

        .filters-row {
            grid-template-columns: 1fr;
        }

        .create-container {
            flex-direction: column;
            gap: 1rem;
            align-items: stretch;
        }

        .table-container {
            overflow-x: auto;
        }

        .table {
            min-width: 800px;
        }

        .pagination-container {
            flex-direction: column;
            gap: 1rem;
        }

        .modal-content {
            width: 95%;
            margin: 1rem;
        }

        .form-container {
            margin: 0 -1rem;
            border-radius: 0;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">
            <i class="fas fa-hand-holding-usd me-3"></i>
            سندات الصرف
        </h1>
        <p class="page-subtitle">إدارة وتتبع جميع عمليات الصرف المالية</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-container">
        <div class="stat-card total">
            <div class="stat-icon">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <h3 class="stat-number" id="total-count">{{ $statistics['total'] ?? 0 }}</h3>
            <p class="stat-label">إجمالي السندات</p>
        </div>
        
        <div class="stat-card posted">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3 class="stat-number" id="posted-count">{{ $statistics['posted'] ?? 0 }}</h3>
            <p class="stat-label">سندات مرحلة</p>
        </div>
        
        <div class="stat-card draft">
            <div class="stat-icon">
                <i class="fas fa-edit"></i>
            </div>
            <h3 class="stat-number" id="draft-count">{{ $statistics['draft'] ?? 0 }}</h3>
            <p class="stat-label">سندات مسودة</p>
        </div>
        
        <div class="stat-card today">
            <div class="stat-icon">
                <i class="fas fa-calendar-day"></i>
            </div>
            <h3 class="stat-number" id="today-count">{{ $statistics['today'] ?? 0 }}</h3>
            <p class="stat-label">سندات اليوم</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters-container">
        <div class="filters-row">
            <div class="filter-group">
                <label class="filter-label">البحث</label>
                <input type="text" class="filter-control" id="search-input" placeholder="رقم السند، الوصف، أو المدفوع إليه...">
            </div>

            <div class="filter-group">
                <label class="filter-label">الحالة</label>
                <select class="filter-control" id="status-filter">
                    <option value="">جميع الحالات</option>
                    <option value="draft">مسودة</option>
                    <option value="posted">مرحل</option>
                </select>
            </div>

            <div class="filter-group">
                <label class="filter-label">من تاريخ</label>
                <input type="date" class="filter-control" id="date-from" value="{{ date('Y-m-d') }}">
            </div>

            <div class="filter-group">
                <label class="filter-label">إلى تاريخ</label>
                <input type="date" class="filter-control" id="date-to" value="{{ date('Y-m-d') }}">
            </div>

            <div class="filter-group">
                <label class="filter-label">&nbsp;</label>
                <button type="button" class="btn-filter" onclick="applyFilters()">
                    <i class="fas fa-search me-2"></i>
                    بحث
                </button>
            </div>
        </div>
    </div>

    <!-- Create Button -->
    <div class="create-container">
        <h2 class="create-title">قائمة سندات الصرف</h2>
        <button type="button" class="btn-create" onclick="showCreateForm()">
            <i class="fas fa-plus"></i>
            إنشاء سند صرف جديد
        </button>
    </div>

    <!-- Create/Edit Form -->
    <div class="form-container mb-4" id="voucher-form-container" style="display: none;">
        <div class="form-header">
            <div class="form-title" id="form-title">إنشاء سند صرف جديد</div>
            <button class="form-close" onclick="hideForm()">&times;</button>
        </div>

            <form id="voucher-form">
                @csrf
                <input type="hidden" id="voucher_id" name="voucher_id">

                <!-- معلومات السند الأساسية -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-info-circle"></i>
                        معلومات السند الأساسية
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">رقم السند</label>
                                <div class="voucher-number-display" id="voucher-number">
                                    جاري التحميل...
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">التاريخ والوقت <span class="required">*</span></label>
                                <input type="datetime-local" class="form-control" name="date" id="date" required>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">العملة <span class="required">*</span></label>
                                <select class="form-control" name="currency_id" id="currency_id" required>
                                    <option value="">اختر العملة</option>
                                    @foreach($currencies ?? [] as $currency)
                                        <option value="{{ $currency['CurrencyID'] }}"
                                                {{ $defaultCurrency && $defaultCurrency->CurrencyID == $currency['CurrencyID'] ? 'selected' : '' }}>
                                            {{ $currency['CurrencyCode'] }} - {{ $currency['CurrencyName'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="form-label">الوصف <span class="required">*</span></label>
                                <input type="text" class="form-control" name="description" id="description"
                                       placeholder="وصف العملية..." required>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- تفاصيل العملية -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-exchange-alt"></i>
                        تفاصيل العملية
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">المبلغ <span class="required">*</span></label>
                                <input type="number" class="form-control" name="amount" id="amount"
                                       step="0.01" min="0.01" placeholder="0.00" required>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">طريقة الدفع <span class="required">*</span></label>
                                <select class="form-control" name="payment_method" id="payment_method" required>
                                    <option value="">اختر طريقة الدفع</option>
                                    <option value="cash">نقداً</option>
                                    <option value="bank_transfer">تحويل بنكي</option>
                                    <option value="cheque">شيك</option>
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="form-label">رقم المرجع</label>
                                <input type="text" class="form-control" name="reference_number" id="reference_number"
                                       placeholder="رقم الشيك أو المرجع">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">الصندوق/البنك (مصرف من) <span class="required">*</span></label>
                                <select class="form-control" name="cashbox_account_id" id="cashbox_account_id" required>
                                    <option value="">اختر الصندوق/البنك</option>
                                    @foreach($cashAccounts ?? [] as $account)
                                        <option value="{{ $account['AccountID'] }}" @if($loop->first) selected @endif>
                                            {{ $account['AccountName'] }} ({{ $account['AccountType'] }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">مدفوع إلى <span class="required">*</span></label>
                                <div class="search-container">
                                    <input type="text" class="form-control" id="to_account_search"
                                           placeholder="ابحث عن الحساب..." required>
                                    <input type="hidden" name="to_account_id" id="to_account_id">
                                    <div class="search-results" id="to_account_results"></div>
                                </div>
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label class="form-label">اسم المستلم</label>
                                <input type="text" class="form-control" name="paid_to" id="paid_to"
                                       placeholder="اسم الشخص أو الجهة المستلمة">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- خيارات إضافية -->
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-cog"></i>
                        خيارات إضافية
                    </div>

                    <div class="form-group">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="auto_post" id="auto_post" value="1" checked>
                            <label class="form-check-label" for="auto_post">
                                تطبيق السند فوراً
                            </label>
                        </div>
                    </div>
                </div>

                <!-- أزرار العمليات -->
                <div class="form-section">
                    <div class="d-flex justify-content-between">
                        <div>
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-save me-1"></i>
                                <span id="submit-text">حفظ السند</span>
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="resetForm()">
                                <i class="fas fa-undo me-1"></i>
                                إعادة تعيين
                            </button>
                        </div>
                        <div>
                            <button type="button" class="btn btn-secondary" onclick="hideForm()">
                                <i class="fas fa-times me-1"></i>
                                إلغاء
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Vouchers Table -->
    <div class="table-container">
        <div id="table-loading" class="loading">
            <i class="fas fa-spinner"></i>
            <p>جاري تحميل البيانات...</p>
        </div>

        <div id="table-content" style="display: none;">
            <table class="table">
                <thead>
                    <tr>
                        <th>رقم السند</th>
                        <th>التاريخ</th>
                        <th>الوصف</th>
                        <th>المبلغ</th>
                        <th>العملة</th>
                        <th>الصندوق/البنك</th>
                        <th>مدفوع إلى</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody id="vouchers-tbody">
                    <!-- Data will be loaded here -->
                </tbody>
            </table>
        </div>

        <div id="empty-state" class="empty-state" style="display: none;">
            <i class="fas fa-inbox"></i>
            <h3>لا توجد سندات صرف</h3>
            <p>لم يتم العثور على أي سندات صرف. ابدأ بإنشاء سند جديد.</p>
        </div>

        <!-- Pagination -->
        <div id="pagination-container" class="pagination-container" style="display: none;">
            <div class="pagination-info">
                عرض <span id="showing-from">1</span> إلى <span id="showing-to">10</span> من <span id="total-records">0</span> سجل
            </div>
            <div class="pagination-controls" id="pagination-controls">
                <!-- Pagination buttons will be generated here -->
            </div>
        </div>
    </div>
</div>

<!-- Toast Notifications -->
<div id="toast-container" style="position: fixed; top: 20px; right: 20px; z-index: 9999;"></div>

<script>
let currentPage = 1;
let currentFilters = {};

document.addEventListener('DOMContentLoaded', function() {
    loadVouchers();

    // إعداد البحث التلقائي
    let searchTimeout;
    document.getElementById('search-input').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            applyFilters();
        }, 500);
    });
});

// تحميل السندات
async function loadVouchers(page = 1) {
    try {
        showLoading(true);

        const params = new URLSearchParams({
            page: page,
            per_page: 15,
            ...currentFilters
        });

        const response = await fetch(`{{ url('/payment-vouchers/api/vouchers') }}?${params}`, {
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            throw new Error('الاستجابة ليست JSON صحيح');
        }

        const data = await response.json();

        if (data.success) {
            displayVouchers(data.data, data.pagination);
            currentPage = page;
        } else {
            showError('فشل في تحميل البيانات');
        }

    } catch (error) {
        console.error('خطأ في تحميل البيانات:', error);
        showError('حدث خطأ في الاتصال بالخادم');
        displayVouchers([], { current_page: 1, per_page: 15, total: 0, last_page: 1, from: 0, to: 0 });
    } finally {
        showLoading(false);
    }
}

// عرض النموذج لإنشاء سند جديد
function showCreateForm() {
    const formContainer = document.getElementById('voucher-form-container');
    const formTitle = document.getElementById('form-title');
    const submitText = document.getElementById('submit-text');

    // إعادة تعيين النموذج
    resetForm();

    // تحديث العناوين
    formTitle.textContent = 'إنشاء سند صرف جديد';
    submitText.textContent = 'حفظ السند';

    // إظهار النموذج
    formContainer.style.display = 'block';

    // تحميل رقم السند التالي
    loadNextVoucherNumber();

    // تعيين التاريخ الحالي
    const now = new Date();
    const dateTimeString = now.toISOString().slice(0, 16);
    document.getElementById('date').value = dateTimeString;

    // التمرير إلى النموذج
    formContainer.scrollIntoView({ behavior: 'smooth' });
}

// إخفاء النموذج
function hideForm() {
    const formContainer = document.getElementById('voucher-form-container');
    formContainer.style.display = 'none';
    resetForm();
}

// إعادة تعيين النموذج
function resetForm() {
    const form = document.getElementById('voucher-form');
    form.reset();

    // التأكد من أن auto_post مفعل بشكل افتراضي
    document.getElementById('auto_post').checked = true;

    // مسح الأخطاء
    const errorElements = form.querySelectorAll('.invalid-feedback');
    errorElements.forEach(el => el.textContent = '');

    const invalidElements = form.querySelectorAll('.is-invalid');
    invalidElements.forEach(el => el.classList.remove('is-invalid'));

    // إعادة تعيين الحقول المخفية
    document.getElementById('voucher_id').value = '';
    document.getElementById('to_account_id').value = '';

    // مسح نتائج البحث
    const searchResults = document.getElementById('to_account_results');
    if (searchResults) {
        searchResults.style.display = 'none';
        searchResults.innerHTML = '';
    }
}

// تحميل رقم السند التالي
async function loadNextVoucherNumber() {
    try {
        const response = await fetch('{{ url("/payment-vouchers/api/next-voucher-number") }}');
        const data = await response.json();

        if (data.success) {
            document.getElementById('voucher-number').textContent = data.data.voucher_number;
        }
    } catch (error) {
        console.error('خطأ في تحميل رقم السند:', error);
        document.getElementById('voucher-number').textContent = 'PV-' + Date.now();
    }
}

// حفظ السند
async function saveVoucher(event) {
    event.preventDefault();

    const form = document.getElementById('voucher-form');
    const formData = new FormData(form);
    const voucherId = document.getElementById('voucher_id').value;
    const isEdit = voucherId !== '';

    // تحويل FormData إلى Object
    const data = {};
    formData.forEach((value, key) => {
        data[key] = value;
    });

    // تحويل التاريخ والوقت إلى صيغة صحيحة
    if (data.date) {
        const dateObj = new Date(data.date);
        const year = dateObj.getFullYear();
        const month = String(dateObj.getMonth() + 1).padStart(2, '0');
        const day = String(dateObj.getDate()).padStart(2, '0');
        const hours = String(dateObj.getHours()).padStart(2, '0');
        const minutes = String(dateObj.getMinutes()).padStart(2, '0');
        const seconds = '00';
        data.date = `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`;
    }

    // التحقق من الحقول المطلوبة
    if (!data.amount || !data.cashbox_account_id || !data.to_account_id || !data.currency_id || !data.date || !data.description) {
        showToast('يرجى ملء جميع الحقول المطلوبة', 'error');
        return;
    }

    try {
        const url = isEdit ?
            `{{ url('/payment-vouchers') }}/${voucherId}` :
            '{{ url("/payment-vouchers") }}';

        const method = isEdit ? 'PUT' : 'POST';

        const response = await fetch(url, {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            showToast(isEdit ? 'تم تحديث السند بنجاح!' : 'تم إنشاء السند بنجاح!', 'success');
            hideForm();
            loadVouchers(currentPage);
            updateStatistics();
        } else {
            showToast(result.message || 'حدث خطأ أثناء حفظ السند', 'error');

            // عرض أخطاء التحقق
            if (result.errors) {
                Object.keys(result.errors).forEach(field => {
                    const fieldElement = document.getElementById(field);
                    if (fieldElement) {
                        fieldElement.classList.add('is-invalid');
                        const feedback = fieldElement.parentNode.querySelector('.invalid-feedback');
                        if (feedback) {
                            feedback.textContent = result.errors[field][0];
                        }
                    }
                });
            }
        }
    } catch (error) {
        console.error('خطأ في حفظ السند:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    }
}

// ربط حدث الإرسال بالنموذج
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('voucher-form');
    if (form) {
        form.addEventListener('submit', saveVoucher);
    }
});

// البحث في الحسابات
let searchTimeout;
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('to_account_search');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();

            if (query.length >= 2) {
                searchTimeout = setTimeout(() => {
                    searchAccounts(query);
                }, 300);
            } else {
                hideSearchResults();
            }
        });

        // إخفاء النتائج عند النقر خارجها
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !document.getElementById('to_account_results').contains(e.target)) {
                hideSearchResults();
            }
        });
    }
});

async function searchAccounts(query) {
    try {
        const response = await fetch(`{{ url('/payment-vouchers/api/search-accounts') }}?search=${encodeURIComponent(query)}`);
        const data = await response.json();

        if (data.success) {
            displaySearchResults(data.data);
        }
    } catch (error) {
        console.error('خطأ في البحث:', error);
    }
}

function displaySearchResults(accounts) {
    const resultsContainer = document.getElementById('to_account_results');

    if (accounts.length === 0) {
        resultsContainer.innerHTML = '<div class="search-result-item">لا توجد نتائج</div>';
    } else {
        resultsContainer.innerHTML = accounts.map(account => `
            <div class="search-result-item" onclick="selectAccount(${account.AccountID}, '${account.AccountName}')">
                <div class="account-name">${account.AccountName}</div>
                <div class="account-code">${account.AccountCode || ''}</div>
            </div>
        `).join('');
    }

    resultsContainer.style.display = 'block';
}

function selectAccount(accountId, accountName) {
    document.getElementById('to_account_search').value = accountName;
    document.getElementById('to_account_id').value = accountId;
    hideSearchResults();
}

function hideSearchResults() {
    const resultsContainer = document.getElementById('to_account_results');
    if (resultsContainer) {
        resultsContainer.style.display = 'none';
    }
}

// عرض البيانات في الجدول
function displayVouchers(vouchers, pagination) {
    const tableContent = document.getElementById('table-content');

    if (vouchers.length === 0) {
        tableContent.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>لا توجد سندات صرف</h3>
                <p>لم يتم العثور على أي سندات صرف. ابدأ بإنشاء سند جديد.</p>
            </div>
        `;
        return;
    }

    tableContent.innerHTML = `
        <div class="data-table">
            <table class="table">
                <thead>
                    <tr>
                        <th>رقم السند</th>
                        <th>التاريخ</th>
                        <th>الوصف</th>
                        <th>المبلغ</th>
                        <th>العملة</th>
                        <th>الصندوق/البنك</th>
                        <th>مدفوع إلى</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    ${vouchers.map(voucher => `
                        <tr>
                            <td>
                                <span class="voucher-number">${voucher.voucher_number}</span>
                            </td>
                            <td>${formatDateTime(voucher.date)}</td>
                            <td>${voucher.description}</td>
                            <td>
                                <span class="amount number-display">${parseFloat(voucher.amount).toLocaleString('en-US', {minimumFractionDigits: 2})} ${voucher.currency}</span>
                            </td>
                            <td>${voucher.currency}</td>
                            <td>${voucher.cashbox_account}</td>
                            <td>${voucher.to_account}</td>
                            <td>
                                <span class="status-badge ${voucher.status}">
                                    ${voucher.status === 'posted' ? 'مرحل' : 'مسودة'}
                                </span>
                            </td>
                            <td>
                                <div class="actions-cell">
                                    <button class="action-btn btn-view" onclick="viewVoucher(${voucher.id})" title="عرض">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="{{ url('/payment-vouchers') }}/${voucher.id}/print" class="action-btn btn-view" target="_blank" title="طباعة">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    ${voucher.status === 'draft' ? `
                                        <button class="action-btn btn-edit" onclick="editVoucher(${voucher.id})" title="تحرير">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="action-btn btn-post" onclick="postVoucher(${voucher.id})" title="ترحيل">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button class="action-btn btn-delete" onclick="deleteVoucher(${voucher.id})" title="حذف">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    ` : `
                                        <button class="action-btn btn-post" onclick="unpostVoucher(${voucher.id})" title="إلغاء ترحيل">
                                            <i class="fas fa-undo"></i>
                                        </button>
                                    `}
                                </div>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        </div>

        ${pagination ? renderPagination(pagination) : ''}
    `;
}

function renderPagination(pagination) {
    if (pagination.last_page <= 1) return '';

    return `
        <div class="pagination-container">
            <div class="pagination-info">
                عرض ${pagination.from} إلى ${pagination.to} من ${pagination.total} سند
            </div>
            <div class="pagination-controls">
                <button class="page-btn" onclick="loadVouchers(1)" ${pagination.current_page === 1 ? 'disabled' : ''}>
                    <i class="fas fa-angle-double-right"></i>
                </button>
                <button class="page-btn" onclick="loadVouchers(${pagination.current_page - 1})" ${pagination.current_page === 1 ? 'disabled' : ''}>
                    <i class="fas fa-angle-right"></i>
                </button>

                ${Array.from({length: Math.min(5, pagination.last_page)}, (_, i) => {
                    const page = Math.max(1, pagination.current_page - 2) + i;
                    if (page <= pagination.last_page) {
                        return `<button class="page-btn ${page === pagination.current_page ? 'active' : ''}" onclick="loadVouchers(${page})">${page}</button>`;
                    }
                    return '';
                }).join('')}

                <button class="page-btn" onclick="loadVouchers(${pagination.current_page + 1})" ${pagination.current_page === pagination.last_page ? 'disabled' : ''}>
                    <i class="fas fa-angle-left"></i>
                </button>
                <button class="page-btn" onclick="loadVouchers(${pagination.last_page})" ${pagination.current_page === pagination.last_page ? 'disabled' : ''}>
                    <i class="fas fa-angle-double-left"></i>
                </button>
            </div>
        </div>
    `;
}

// عرض تفاصيل السند
async function viewVoucher(id) {
    try {
        const response = await fetch(`{{ url('/payment-vouchers') }}/${id}`);
        const data = await response.json();

        if (data.success) {
            showVoucherDetails(data.data);
        } else {
            showToast('فشل في تحميل تفاصيل السند', 'error');
        }
    } catch (error) {
        console.error('خطأ في تحميل التفاصيل:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    }
}

function showVoucherDetails(voucher) {
    const modal = document.createElement('div');
    modal.className = 'modal-overlay';
    modal.style.display = 'flex';

    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">تفاصيل سند الصرف</h3>
                <button class="modal-close" onclick="this.closest('.modal-overlay').remove()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <strong>رقم السند:</strong> ${voucher.voucher_number}
                    </div>
                    <div class="col-md-6">
                        <strong>التاريخ:</strong> ${formatDateTime(voucher.date)}
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-6">
                        <strong>المبلغ:</strong> ${parseFloat(voucher.amount).toLocaleString('en-US', {minimumFractionDigits: 2})} ${voucher.currency}
                    </div>
                    <div class="col-md-6">
                        <strong>الحالة:</strong>
                        <span class="status-badge ${voucher.status}">
                            ${voucher.status === 'posted' ? 'مرحل' : 'مسودة'}
                        </span>
                    </div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-12">
                        <strong>الوصف:</strong> ${voucher.description}
                    </div>
                </div>
                ${voucher.paid_to ? `
                    <div class="row mt-2">
                        <div class="col-md-12">
                            <strong>مدفوع إلى:</strong> ${voucher.paid_to}
                        </div>
                    </div>
                ` : ''}
                ${voucher.reference_number ? `
                    <div class="row mt-2">
                        <div class="col-md-6">
                            <strong>رقم المرجع:</strong> ${voucher.reference_number}
                        </div>
                        <div class="col-md-6">
                            <strong>طريقة الدفع:</strong> ${getPaymentMethodText(voucher.payment_method)}
                        </div>
                    </div>
                ` : ''}
                <div class="row mt-2">
                    <div class="col-md-6">
                        <strong>تاريخ الإنشاء:</strong> ${formatDateTime(voucher.created_at)}
                    </div>
                    ${voucher.posted_at ? `
                        <div class="col-md-6">
                            <strong>تاريخ الترحيل:</strong> ${formatDateTime(voucher.posted_at)}
                        </div>
                    ` : ''}
                </div>
                <div class="row mt-2">
                    <div class="col-md-12">
                        <strong>منشئ السند:</strong> ${voucher.created_by}
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    // إغلاق عند النقر خارج المحتوى
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.remove();
        }
    });
}

// تحرير السند
async function editVoucher(id) {
    try {
        const response = await fetch(`{{ url('/payment-vouchers') }}/${id}`);
        const data = await response.json();

        if (data.success) {
            fillFormForEdit(data.data);
        } else {
            showToast('فشل في تحميل بيانات السند', 'error');
        }
    } catch (error) {
        console.error('خطأ في تحميل البيانات:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    }
}

function fillFormForEdit(voucher) {
    // إظهار النموذج
    const formContainer = document.getElementById('voucher-form-container');
    const formTitle = document.getElementById('form-title');
    const submitText = document.getElementById('submit-text');

    formTitle.textContent = 'تحرير سند الصرف';
    submitText.textContent = 'تحديث السند';
    formContainer.style.display = 'block';

    // ملء البيانات
    document.getElementById('voucher_id').value = voucher.id;
    document.getElementById('voucher-number').textContent = voucher.voucher_number;
    document.getElementById('date').value = voucher.date.replace(' ', 'T').slice(0, 16);
    document.getElementById('description').value = voucher.description;
    document.getElementById('amount').value = voucher.amount;
    document.getElementById('currency_id').value = voucher.currency_id || '';
    document.getElementById('payment_method').value = voucher.payment_method || 'cash';
    document.getElementById('reference_number').value = voucher.reference_number || '';
    document.getElementById('paid_to').value = voucher.paid_to || '';

    // ملء الحسابات
    if (voucher.lines && voucher.lines.length >= 2) {
        const creditLine = voucher.lines.find(line => line.credit > 0);
        const debitLine = voucher.lines.find(line => line.debit > 0);

        if (creditLine) {
            document.getElementById('cashbox_account_id').value = creditLine.account_id;
        }

        if (debitLine) {
            document.getElementById('to_account_id').value = debitLine.account_id;
            document.getElementById('to_account_search').value = debitLine.account_name;
        }
    }

    // التمرير إلى النموذج
    formContainer.scrollIntoView({ behavior: 'smooth' });
}

// ترحيل السند
async function postVoucher(id) {
    if (!confirm('هل أنت متأكد من ترحيل هذا السند؟')) {
        return;
    }

    try {
        const response = await fetch(`{{ url('/payment-vouchers') }}/${id}/post`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });

        const data = await response.json();

        if (data.success) {
            showToast('تم ترحيل السند بنجاح', 'success');
            loadVouchers(currentPage);
            updateStatistics();
        } else {
            showToast(data.message || 'فشل في ترحيل السند', 'error');
        }
    } catch (error) {
        console.error('خطأ في ترحيل السند:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    }
}

// إلغاء ترحيل السند
async function unpostVoucher(id) {
    if (!confirm('هل أنت متأكد من إلغاء ترحيل هذا السند؟')) {
        return;
    }

    try {
        const response = await fetch(`{{ url('/payment-vouchers') }}/${id}/unpost`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });

        const data = await response.json();

        if (data.success) {
            showToast('تم إلغاء ترحيل السند بنجاح', 'success');
            loadVouchers(currentPage);
            updateStatistics();
        } else {
            showToast(data.message || 'فشل في إلغاء ترحيل السند', 'error');
        }
    } catch (error) {
        console.error('خطأ في إلغاء ترحيل السند:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    }
}

// حذف السند
async function deleteVoucher(id) {
    if (!confirm('هل أنت متأكد من حذف هذا السند؟ لا يمكن التراجع عن هذا الإجراء.')) {
        return;
    }

    try {
        const response = await fetch(`{{ url('/payment-vouchers') }}/${id}`, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });

        const data = await response.json();

        if (data.success) {
            showToast('تم حذف السند بنجاح', 'success');
            loadVouchers(currentPage);
            updateStatistics();
        } else {
            showToast(data.message || 'فشل في حذف السند', 'error');
        }
    } catch (error) {
        console.error('خطأ في حذف السند:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    }
}

// تطبيق الفلاتر
function applyFilters() {
    const searchInput = document.getElementById('search-input');
    const statusFilter = document.getElementById('status-filter');
    const dateFrom = document.getElementById('date-from');
    const dateTo = document.getElementById('date-to');

    currentFilters = {};

    if (searchInput && searchInput.value.trim()) {
        currentFilters.search = searchInput.value.trim();
    }

    if (statusFilter && statusFilter.value) {
        currentFilters.status = statusFilter.value;
    }

    if (dateFrom && dateFrom.value) {
        currentFilters.date_from = dateFrom.value;
    }

    if (dateTo && dateTo.value) {
        currentFilters.date_to = dateTo.value;
    }

    // إزالة الفلاتر الفارغة
    Object.keys(currentFilters).forEach(key => {
        if (!currentFilters[key]) {
            delete currentFilters[key];
        }
    });

    loadVouchers(1);
}

// إعادة تعيين الفلاتر
function resetFilters() {
    document.getElementById('search-input').value = '';
    document.getElementById('status-filter').value = '';
    document.getElementById('date-from').value = '';
    document.getElementById('date-to').value = '';

    currentFilters = {};
    loadVouchers(1);
}

// تحديث الإحصائيات
async function updateStatistics() {
    try {
        const response = await fetch('{{ url('/payment-vouchers/api/statistics') }}', {
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const data = await response.json();

        if (data.success) {
            document.getElementById('total-count').textContent = data.data.total;
            document.getElementById('posted-count').textContent = data.data.posted;
            document.getElementById('draft-count').textContent = data.data.draft;
            document.getElementById('today-count').textContent = data.data.today;
        }
    } catch (error) {
        console.error('خطأ في تحديث الإحصائيات:', error);

        // عرض أصفار في حالة الخطأ
        document.getElementById('total-count').textContent = '0';
        document.getElementById('posted-count').textContent = '0';
        document.getElementById('draft-count').textContent = '0';
        document.getElementById('today-count').textContent = '0';
    }
}

// تنسيق التاريخ والوقت
function formatDateTime(dateString) {
    if (!dateString) return '-';

    try {
        const date = new Date(dateString);
        return date.toLocaleString('ar-SA', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit'
        });
    } catch (error) {
        return dateString;
    }
}

// تنسيق التاريخ فقط
function formatDate(dateString) {
    if (!dateString) return '-';

    try {
        const date = new Date(dateString);
        return date.toLocaleDateString('ar-SA');
    } catch (error) {
        return dateString;
    }
}

// إظهار/إخفاء حالة التحميل
function showLoading(show) {
    const loadingState = document.getElementById('table-loading');
    const tableContent = document.getElementById('table-content');

    if (loadingState && tableContent) {
        if (show) {
            loadingState.style.display = 'block';
            tableContent.style.display = 'none';
        } else {
            loadingState.style.display = 'none';
            tableContent.style.display = 'block';
        }
    }
}

// عرض رسالة خطأ
function showError(message) {
    const tableContent = document.getElementById('table-content');
    tableContent.innerHTML = `
        <div class="empty-state">
            <i class="fas fa-exclamation-triangle" style="color: #ef4444;"></i>
            <h3>حدث خطأ</h3>
            <p>${message}</p>
            <button class="btn-filter" onclick="loadVouchers()">
                <i class="fas fa-redo me-1"></i>
                إعادة المحاولة
            </button>
        </div>
    `;
}

// عرض التنبيهات
function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;

    const icon = type === 'success' ? 'check-circle' :
                 type === 'error' ? 'exclamation-circle' :
                 'info-circle';

    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas fa-${icon}"></i>
            <span>${message}</span>
        </div>
        <button class="toast-close" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;

    container.appendChild(toast);

    // إزالة التنبيه تلقائياً بعد 5 ثوان
    setTimeout(() => {
        if (toast.parentElement) {
            toast.remove();
        }
    }, 5000);
}

// الحصول على نص طريقة الدفع
function getPaymentMethodText(method) {
    const methods = {
        'cash': 'نقداً',
        'bank_transfer': 'تحويل بنكي',
        'cheque': 'شيك'
    };
    return methods[method] || method;
}


</script>
@endsection
