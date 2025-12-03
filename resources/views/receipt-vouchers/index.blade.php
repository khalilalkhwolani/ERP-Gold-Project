@extends('layouts.app')

@section('title', 'سندات القبض')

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
    }

    /* Header Styles */
    .page-header {
        background: linear-gradient(135deg, var(--primary) 0%, #052a35 100%);
        color: white;
        padding: 2rem;
        border-radius: 16px;
        margin-bottom: 2rem;
        box-shadow: var(--shadow);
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

    .page-header h1 {
        margin: 0;
        font-size: 2rem;
        font-weight: 700;
        position: relative;
        z-index: 1;
    }

    .page-header .subtitle {
        margin-top: 0.5rem;
        opacity: 0.9;
        font-size: 1.1rem;
        position: relative;
        z-index: 1;
    }

    /* Statistics Cards */
    .stats-container {
        margin-bottom: 2rem;
    }

    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
        border-left: 4px solid;
        position: relative;
        overflow: hidden;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
    }

    .stat-card.total { border-left-color: var(--primary); }
    .stat-card.posted { border-left-color: var(--gold); }
    .stat-card.draft { border-left-color: #f59e0b; }
    .stat-card.today { border-left-color: #6366f1; }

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

    .stat-card.total .stat-icon { background: var(--primary); }
    .stat-card.posted .stat-icon { background: var(--gold); }
    .stat-card.draft .stat-icon { background: #f59e0b; }
    .stat-card.today .stat-icon { background: #6366f1; }

    .stat-value {
        font-size: 2rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 0.5rem;
        font-family: 'Inter', 'Segoe UI', 'Arial', sans-serif !important;
        font-variant-numeric: lining-nums tabular-nums !important;
    }

    .stat-label {
        color: #6b7280;
        font-weight: 600;
        font-size: 0.875rem;
    }

    /* Filters and Controls */
    .controls-section {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .filter-row {
        display: flex;
        gap: 1rem;
        align-items: end;
        flex-wrap: wrap;
    }

    .filter-group {
        flex: 1;
        min-width: 200px;
    }

    .filter-label {
        display: block;
        font-weight: 600;
        color: #374151;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
    }

    .filter-control {
        width: 100%;
        padding: 0.75rem;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 0.875rem;
        transition: border-color 0.2s ease;
    }

    .filter-control:focus {
        outline: none;
        border-color: var(--gold);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
    }

    .btn-filter {
        background: var(--gold);
        color: var(--primary);
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
    }

    .btn-filter:hover {
        background: #c19b26;
        transform: translateY(-1px);
    }

    .btn-reset {
        background: #6b7280;
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-reset:hover {
        background: #4b5563;
    }

    /* Table Styles */
    .table-container {
        background: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .table-header {
        background: #f8fafc;
        padding: 1rem 1.5rem;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        justify-content: between;
        align-items: center;
    }

    .table-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: #1f2937;
    }

    .btn-create {
        background: linear-gradient(135deg, var(--gold) 0%, #c19b26 100%);
        color: var(--primary);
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
        box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
        color: var(--primary);
        text-decoration: none;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th {
        background: #f8fafc;
        padding: 1rem;
        text-align: right;
        font-weight: 600;
        color: #374151;
        border-bottom: 2px solid #e5e7eb;
        font-size: 0.875rem;
    }

    .data-table td {
        padding: 1rem;
        border-bottom: 1px solid #f3f4f6;
        color: #1f2937;
    }

    .data-table tr:hover {
        background: #f9fafb;
    }

    .voucher-number {
        font-family: 'Courier New', monospace;
        font-weight: 700;
        color: #1f2937;
        font-size: 0.875rem;
    }

    .amount {
        font-family: 'Inter', 'Segoe UI', 'Arial', sans-serif !important;
        font-variant-numeric: lining-nums tabular-nums !important;
        font-weight: 600;
        color: #059669;
        text-align: left;
        direction: ltr;
    }

    .status-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
    }

    .status-posted {
        background: #d1fae5;
        color: #065f46;
    }

    .status-draft {
        background: #fef3c7;
        color: #92400e;
    }

    .action-btn {
        padding: 0.5rem;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.2s ease;
        margin: 0 0.25rem;
    }

    .btn-view {
        background: rgba(212, 175, 55, 0.1);
        color: var(--gold);
    }

    .btn-view:hover {
        background: rgba(212, 175, 55, 0.2);
    }

    .btn-post {
        background: rgba(4, 31, 40, 0.1);
        color: var(--primary);
    }

    .btn-post:hover {
        background: rgba(4, 31, 40, 0.2);
    }

    .btn-delete {
        background: #fee2e2;
        color: #dc2626;
    }

    .btn-delete:hover {
        background: #fecaca;
    }

    /* Loading and Empty States */
    .loading-state {
        text-align: center;
        padding: 3rem;
        color: #6b7280;
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
        color: #6b7280;
    }

    .empty-state i {
        font-size: 4rem;
        color: #d1d5db;
        margin-bottom: 1rem;
    }

    /* Pagination */
    .pagination-container {
        padding: 1rem 1.5rem;
        border-top: 1px solid #e5e7eb;
        display: flex;
        justify-content: between;
        align-items: center;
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
        transition: all 0.2s ease;
        font-size: 0.875rem;
    }

    .page-btn:hover {
        background: #f3f4f6;
    }

    .page-btn.active {
        background: var(--gold);
        color: var(--primary);
        border-color: var(--gold);
    }

    .page-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* Toast Notifications */
    .toast-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
    }

    .toast {
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        padding: 1rem;
        margin-bottom: 0.5rem;
        min-width: 300px;
        border-left: 4px solid;
        animation: slideIn 0.3s ease;
    }

    .toast.success { border-left-color: #10b981; }
    .toast.error { border-left-color: #ef4444; }
    .toast.warning { border-left-color: #f59e0b; }

    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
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
        justify-content: between;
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

    /* Force English numbers */
    .amount, .voucher-number, .stat-value {
        font-family: 'Inter', 'Segoe UI', 'Arial', sans-serif !important;
        font-variant-numeric: lining-nums tabular-nums !important;
    }

    /* Form Container Styles */
    .form-container {
        background: white;
        border-radius: 16px;
        box-shadow: var(--shadow);
        overflow: hidden;
        margin-bottom: 2rem;
        border: 2px solid var(--gold);
    }

    .form-header {
        background: linear-gradient(135deg, var(--primary) 0%, #052a35 100%);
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
        color: var(--gold);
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

    .form-control:not(select):not(input[type="date"]):not(input[type="number"]) {
        height: auto;
        min-height: 38px;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--gold);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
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
        background: #f3f4f6;
        padding: 0.75rem;
        border-radius: 6px;
        text-align: center;
        font-family: 'Courier New', monospace;
        font-size: 1rem;
        font-weight: 700;
        color: #374151;
        border: 1px dashed #d1d5db;
    }

    .search-container {
        position: relative;
    }

    .search-results {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border: 1px solid #e5e7eb;
        border-top: none;
        border-radius: 0 0 8px 8px;
        max-height: 200px;
        overflow-y: auto;
        z-index: 1000;
        display: none;
    }

    .search-result-item {
        padding: 0.75rem 1rem;
        cursor: pointer;
        border-bottom: 1px solid #f3f4f6;
        transition: background-color 0.2s ease;
    }

    .search-result-item:hover {
        background-color: #f9fafb;
    }

    .search-result-item:last-child {
        border-bottom: none;
    }

    .search-result-name {
        font-weight: 600;
        color: #374151;
    }

    .search-result-type {
        font-size: 0.875rem;
        color: #6b7280;
    }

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

    .required {
        color: #ef4444;
    }

    /* Form Buttons */
    .btn-primary {
        background: linear-gradient(135deg, var(--gold) 0%, #c19b26 100%);
        border: none;
        color: var(--primary);
        padding: 0.5rem 1.25rem;
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.875rem;
        transition: var(--transition);
        cursor: pointer;
    }

    .btn-primary:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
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
    }

    /* RTL adjustments */
    body {
        direction: rtl;
        text-align: right;
    }

    .amount {
        direction: ltr;
        text-align: left;
    }

    .form-control[type="number"] {
        text-align: left;
        direction: ltr;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <h1>
            <i class="fas fa-hand-holding-usd me-3"></i>
            سندات القبض
        </h1>
        <div class="subtitle">
            إدارة ومتابعة جميع سندات القبض في النظام
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-container">
        <div class="row">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card total">
                    <div class="stat-icon">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div class="stat-value" id="total-count">{{ $statistics['total_count'] ?? 0 }}</div>
                    <div class="stat-label">إجمالي السندات</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card posted">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value" id="posted-count">{{ $statistics['posted_count'] ?? 0 }}</div>
                    <div class="stat-label">السندات المرحلة</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card draft">
                    <div class="stat-icon">
                        <i class="fas fa-edit"></i>
                    </div>
                    <div class="stat-value" id="draft-count">{{ $statistics['draft_count'] ?? 0 }}</div>
                    <div class="stat-label">السندات المسودة</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card today">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-value" id="today-count">{{ $statistics['today_count'] ?? 0 }}</div>
                    <div class="stat-label">سندات اليوم</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Controls -->
    <div class="controls-section">
        <div class="filter-row">
            <div class="filter-group">
                <label class="filter-label">البحث</label>
                <input type="text" class="filter-control" id="search-input" placeholder="رقم السند أو الوصف...">
            </div>
            <div class="filter-group">
                <label class="filter-label">الحالة</label>
                <select class="filter-control" id="status-filter">
                    <option value="">جميع الحالات</option>
                    <option value="posted">مرحل</option>
                    <option value="draft">مسودة</option>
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
                <div>
                    <button type="button" class="btn-filter" onclick="applyFilters()">
                        <i class="fas fa-search me-1"></i>
                        بحث
                    </button>
                    <button type="button" class="btn-reset me-2" onclick="resetFilters()">
                        <i class="fas fa-undo me-1"></i>
                        إعادة تعيين
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Create/Edit Form -->
    <div class="form-container mb-4" id="voucher-form-container" style="display: none;">
        <div class="form-header">
            <div class="form-title" id="form-title">إنشاء سند قبض جديد</div>
            <button class="form-close" onclick="hideForm()">&times;</button>
        </div>

        <form id="voucher-form">
            @csrf
            <input type="hidden" name="voucher_id" id="voucher_id">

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
                            <label class="form-label">الصندوق <span class="required">*</span></label>
                            <select class="form-control" name="cashbox_account_id" id="cashbox_account_id" required>
                                <option value="">-- اختر صندوق --</option>
                                @foreach($cashAccounts as $account)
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
                            <label class="form-label">مستلم من (الحساب المصدر) <span class="required">*</span></label>
                            <div class="search-container">
                                <input type="text" class="form-control" id="from_account_search"
                                       placeholder="ابحث عن الحساب..." required>
                                <input type="hidden" name="from_account_id" id="from_account_id">
                                <div class="search-results" id="from_account_results"></div>
                            </div>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label class="form-label">اسم الدافع</label>
                            <input type="text" class="form-control" name="received_from" id="received_from"
                                   placeholder="اسم الشخص أو الجهة الدافعة">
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
                        <input type="checkbox" class="form-check-input" name="auto_post" id="auto_post" value="1">
                        <label class="form-check-label" for="auto_post">
                            ترحيل السند تلقائياً بعد الحفظ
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

    <!-- Data Table -->
    <div class="table-container">
        <div class="table-header">
            <div class="table-title">قائمة سندات القبض</div>
            <button class="btn-create" onclick="showCreateForm()">
                <i class="fas fa-plus"></i>
                إنشاء سند جديد
            </button>
        </div>

        <div id="table-loading" class="loading-state">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">جاري التحميل...</span>
            </div>
            <p class="mt-2">جاري تحميل البيانات...</p>
        </div>

        <div id="table-content" style="display: none;">
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toast-container"></div>

<!-- Voucher Details Modal -->
<div class="modal-overlay" id="voucher-modal">
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-title">تفاصيل سند القبض</div>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body" id="modal-body">
            <!-- Modal content will be loaded here -->
        </div>
    </div>
</div>


@endsection

@push('scripts')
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

        const response = await fetch(`{{ route('receipt-vouchers.api.vouchers') }}?${params}`);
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
    } finally {
        showLoading(false);
    }
}

// عرض النموذج لإنشاء سند جديد
function showCreateForm() {
    document.getElementById('form-title').textContent = 'إنشاء سند قبض جديد';
    document.getElementById('submit-text').textContent = 'حفظ السند';
    document.getElementById('voucher_id').value = '';

    resetForm();
    loadVoucherNumber();
    setupForm();

    document.getElementById('voucher-form-container').style.display = 'block';
    document.getElementById('voucher-form-container').scrollIntoView({ behavior: 'smooth' });
}

// عرض النموذج لتعديل سند
async function showEditForm(voucherId) {
    try {
        const response = await fetch(`{{ route('receipt-vouchers.show', '') }}/${voucherId}`);
        const data = await response.json();

        if (data.success) {
            const voucher = data.data;

            document.getElementById('form-title').textContent = 'تعديل سند القبض';
            document.getElementById('submit-text').textContent = 'تحديث السند';
            document.getElementById('voucher_id').value = voucherId;

            // ملء البيانات
            document.getElementById('voucher-number').textContent = voucher.voucher_number;
            document.getElementById('date').value = voucher.date;
            document.getElementById('description').value = voucher.description;
            document.getElementById('amount').value = voucher.amount;
            document.getElementById('currency_id').value = voucher.currency_id;
            document.getElementById('payment_method').value = voucher.payment_method;
            document.getElementById('cashbox_account_id').value = voucher.cashbox_account_id;
            document.getElementById('from_account_id').value = voucher.from_account_id;
            document.getElementById('from_account_search').value = voucher.from_account;
            document.getElementById('received_from').value = voucher.received_from || '';
            document.getElementById('reference_number').value = voucher.reference_number || '';
            document.getElementById('auto_post').checked = false;

            setupForm();

            document.getElementById('voucher-form-container').style.display = 'block';
            document.getElementById('voucher-form-container').scrollIntoView({ behavior: 'smooth' });
        } else {
            showToast('{{ __("validation.toast.receipt_voucher.load_failed") }}', 'error');
        }
    } catch (error) {
        console.error('خطأ في تحميل بيانات السند:', error);
        showToast('{{ __("validation.toast.receipt_voucher.load_error") }}', 'error');
    }
}

// إخفاء النموذج
function hideForm() {
    document.getElementById('voucher-form-container').style.display = 'none';
    resetForm();
}

// تحميل رقم السند
async function loadVoucherNumber() {
    try {
        const response = await fetch('{{ route("receipt-vouchers.api.generate-number") }}');
        const data = await response.json();

        if (data.success) {
            document.getElementById('voucher-number').textContent = data.voucher_number;
        }
    } catch (error) {
        console.error('خطأ في تحميل رقم السند:', error);
        document.getElementById('voucher-number').textContent = 'خطأ في التحميل';
    }
}

// إعداد النموذج
function setupForm() {
    // تعيين التاريخ الحالي إذا كان فارغاً
    if (!document.getElementById('date').value) {
        document.getElementById('date').value = new Date().toISOString().split('T')[0];
    }

    // إعداد البحث في الحسابات
    setupAccountSearch();

    // إعداد معالج الإرسال
    const form = document.getElementById('voucher-form');
    form.onsubmit = handleFormSubmit;
}

// إعداد البحث في الحسابات
function setupAccountSearch() {
    const searchInput = document.getElementById('from_account_search');
    const resultsDiv = document.getElementById('from_account_results');
    const hiddenInput = document.getElementById('from_account_id');
    let searchTimeout;

    searchInput.addEventListener('input', function() {
        const query = this.value.trim();

        clearTimeout(searchTimeout);

        if (query.length < 2) {
            resultsDiv.style.display = 'none';
            if (!document.getElementById('voucher_id').value) {
                hiddenInput.value = '';
            }
            return;
        }

        searchTimeout = setTimeout(() => {
            searchAccounts(query);
        }, 300);
    });

    // إخفاء النتائج عند النقر خارجها
    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !resultsDiv.contains(e.target)) {
            resultsDiv.style.display = 'none';
        }
    });

    async function searchAccounts(query) {
        try {
            const response = await fetch(`{{ route("receipt-vouchers.api.search-accounts") }}?q=${encodeURIComponent(query)}&types=Customer,Supplier,Revenue`);
            const data = await response.json();

            if (data.success) {
                displaySearchResults(data.data);
            }
        } catch (error) {
            console.error('خطأ في البحث:', error);
        }
    }

    function displaySearchResults(accounts) {
        if (accounts.length === 0) {
            resultsDiv.innerHTML = '<div class="search-result-item">لا توجد نتائج</div>';
        } else {
            resultsDiv.innerHTML = accounts.map(account => `
                <div class="search-result-item" onclick="selectAccount(${account.AccountID}, '${account.AccountName}')">
                    <div class="search-result-name">${account.AccountName}</div>
                    <div class="search-result-type">${account.AccountType}</div>
                </div>
            `).join('');
        }
        resultsDiv.style.display = 'block';
    }
}

// اختيار حساب من نتائج البحث
function selectAccount(accountId, accountName) {
    document.getElementById('from_account_search').value = accountName;
    document.getElementById('from_account_id').value = accountId;
    document.getElementById('from_account_results').style.display = 'none';

    // تحديث حقل "مستلم من" تلقائياً إذا كان فارغاً
    if (!document.getElementById('received_from').value) {
        document.getElementById('received_from').value = accountName;
    }
}

// معالج إرسال النموذج
async function handleFormSubmit(e) {
    e.preventDefault();

    // التحقق من صحة البيانات
    if (!validateForm()) {
        return;
    }

    const isEdit = document.getElementById('voucher_id').value;
    const url = isEdit ?
        `{{ route('receipt-vouchers.update', '') }}/${isEdit}` :
        '{{ route("receipt-vouchers.store") }}';

    try {
        showFormLoading(true);

        const formData = new FormData(document.getElementById('voucher-form'));
        if (isEdit) {
            formData.append('_method', 'PUT');
        }

        const response = await fetch(url, {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        });

        const data = await response.json();

        if (data.success) {
            showToast(isEdit ? '{{ __("validation.toast.receipt_voucher.updated") }}' : '{{ __("validation.toast.receipt_voucher.created") }}', 'success');
            hideForm();
            loadVouchers(currentPage);
            updateStatistics();
        } else {
            showToast(data.message || 'حدث خطأ أثناء حفظ السند', 'error');

            // عرض أخطاء التحقق
            if (data.errors) {
                displayValidationErrors(data.errors);
            }
        }

    } catch (error) {
        console.error('خطأ في الإرسال:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    } finally {
        showFormLoading(false);
    }
}

// التحقق من صحة النموذج
function validateForm() {
    let isValid = true;
    const requiredFields = ['amount', 'cashbox_account_id', 'from_account_id', 'currency_id', 'date', 'description', 'payment_method'];

    // مسح الأخطاء السابقة
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');

    requiredFields.forEach(fieldName => {
        const field = document.querySelector(`[name="${fieldName}"]`);
        if (!field || !field.value.trim()) {
            markFieldAsInvalid(field, 'هذا الحقل مطلوب');
            isValid = false;
        }
    });

    // التحقق من المبلغ
    const amount = document.getElementById('amount');
    if (amount.value && parseFloat(amount.value) <= 0) {
        markFieldAsInvalid(amount, 'المبلغ يجب أن يكون أكبر من صفر');
        isValid = false;
    }

    // التحقق من عدم تساوي الحسابات
    const cashboxId = document.getElementById('cashbox_account_id').value;
    const fromAccountId = document.getElementById('from_account_id').value;

    if (cashboxId && fromAccountId && cashboxId === fromAccountId) {
        markFieldAsInvalid(document.getElementById('cashbox_account_id'), 'لا يمكن أن يكون الصندوق والحساب المستلم منه نفس الحساب');
        isValid = false;
    }

    return isValid;
}

// تمييز الحقل كخطأ
function markFieldAsInvalid(field, message) {
    if (field) {
        field.classList.add('is-invalid');
        const feedback = field.parentNode.querySelector('.invalid-feedback');
        if (feedback) {
            feedback.textContent = message;
        }
    }
}

// عرض أخطاء التحقق
function displayValidationErrors(errors) {
    Object.keys(errors).forEach(fieldName => {
        const field = document.querySelector(`[name="${fieldName}"]`);
        if (field && errors[fieldName][0]) {
            markFieldAsInvalid(field, errors[fieldName][0]);
        }
    });
}

// إعادة تعيين النموذج
function resetForm() {
    const form = document.getElementById('voucher-form');
    form.reset();

    // إعادة تعيين التاريخ والوقت الحالي
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const currentDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;
    document.getElementById('date').value = currentDateTime;

    // مسح الحقول المخفية
    document.getElementById('from_account_id').value = '';
    document.getElementById('voucher_id').value = '';

    // مسح الأخطاء
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');

    // إخفاء نتائج البحث
    document.getElementById('from_account_results').style.display = 'none';
}

// إظهار/إخفاء مؤشر تحميل النموذج
function showFormLoading(show) {
    const submitBtn = document.querySelector('#voucher-form button[type="submit"]');
    const form = document.getElementById('voucher-form');

    if (show) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>جاري الحفظ...';
        form.style.opacity = '0.7';
    } else {
        submitBtn.disabled = false;
        const isEdit = document.getElementById('voucher_id').value;
        submitBtn.innerHTML = `<i class="fas fa-save me-1"></i>${isEdit ? 'تحديث السند' : 'حفظ السند'}`;
        form.style.opacity = '1';
    }
}

// عرض البيانات في الجدول
function displayVouchers(vouchers, pagination) {
    const tableContent = document.getElementById('table-content');

    if (vouchers.length === 0) {
        tableContent.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>لا توجد سندات قبض</h3>
                <p>لم يتم العثور على أي سندات قبض. ابدأ بإنشاء سند جديد.</p>
                <button class="btn-create" onclick="showCreateForm()">
                    <i class="fas fa-plus me-1"></i>
                    إنشاء سند جديد
                </button>
            </div>
        `;
        return;
    }

    const tableHtml = `
        <table class="data-table">
            <thead>
                <tr>
                    <th>رقم السند</th>
                    <th>التاريخ</th>
                    <th>الوصف</th>
                    <th>المبلغ</th>
                    <th>الصندوق/البنك</th>
                    <th>مستلم من</th>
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
                            <span class="amount">${parseFloat(voucher.amount).toLocaleString('en-US', {minimumFractionDigits: 2})} ${voucher.currency}</span>
                        </td>
                        <td>${voucher.cashbox_account}</td>
                        <td>${voucher.from_account}</td>
                        <td>
                            <span class="status-badge status-${voucher.status}">
                                ${voucher.status === 'posted' ? 'مرحل' : 'مسودة'}
                            </span>
                        </td>
                        <td>
                            <button class="action-btn btn-view" onclick="viewVoucher(${voucher.id})" title="عرض">
                                <i class="fas fa-eye"></i>
                            </button>
                            ${voucher.status === 'draft' ? `
                                <button class="action-btn btn-view" onclick="showEditForm(${voucher.id})" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="action-btn btn-post" onclick="postVoucher(${voucher.id})" title="ترحيل">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="action-btn btn-delete" onclick="deleteVoucher(${voucher.id})" title="حذف">
                                    <i class="fas fa-trash"></i>
                                </button>
                            ` : `
                                <button class="action-btn btn-delete" onclick="unpostVoucher(${voucher.id})" title="إلغاء ترحيل">
                                    <i class="fas fa-undo"></i>
                                </button>
                            `}
                        </td>
                    </tr>
                `).join('')}
            </tbody>
        </table>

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

    tableContent.innerHTML = tableHtml;
}

// عرض تفاصيل السند
async function viewVoucher(voucherId) {
    try {
        const response = await fetch(`{{ route('receipt-vouchers.show', '') }}/${voucherId}`);
        const data = await response.json();

        if (data.success) {
            const voucher = data.data;
            showModal('تفاصيل سند القبض', `
                <div class="voucher-details">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>رقم السند:</strong> <span class="voucher-number">${voucher.voucher_number}</span>
                        </div>
                        <div class="col-md-6">
                            <strong>التاريخ:</strong> ${new Date(voucher.date).toLocaleDateString('en-US')}
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <strong>الوصف:</strong> ${voucher.description}
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>المبلغ:</strong> <span class="amount">${parseFloat(voucher.amount).toLocaleString('en-US', {minimumFractionDigits: 2})} ${voucher.currency}</span>
                        </div>
                        <div class="col-md-6">
                            <strong>الحالة:</strong>
                            <span class="status-badge status-${voucher.status}">
                                ${voucher.status === 'posted' ? 'مرحل' : 'مسودة'}
                            </span>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <strong>الصندوق/البنك:</strong> ${voucher.cashbox_account}
                        </div>
                        <div class="col-md-6">
                            <strong>مستلم من:</strong> ${voucher.from_account}
                        </div>
                    </div>
                    ${voucher.received_from ? `
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <strong>اسم الدافع:</strong> ${voucher.received_from}
                            </div>
                            ${voucher.reference_number ? `
                                <div class="col-md-6">
                                    <strong>رقم المرجع:</strong> ${voucher.reference_number}
                                </div>
                            ` : ''}
                        </div>
                    ` : ''}
                    <div class="row">
                        <div class="col-md-6">
                            <strong>تاريخ الإنشاء:</strong> ${formatDateTime(voucher.created_at)}
                        </div>
                        ${voucher.posted_at ? `
                            <div class="col-md-6">
                                <strong>تاريخ الترحيل:</strong> ${new Date(voucher.posted_at).toLocaleString('en-US')}
                            </div>
                        ` : ''}
                    </div>
                </div>
            `);
        } else {
            showToast('فشل في تحميل تفاصيل السند', 'error');
        }
    } catch (error) {
        console.error('خطأ في تحميل التفاصيل:', error);
        showToast('حدث خطأ في تحميل التفاصيل', 'error');
    }
}

// ترحيل السند
async function postVoucher(voucherId) {
    if (!confirm('هل أنت متأكد من ترحيل هذا السند؟ لن يمكن تعديله بعد الترحيل.')) {
        return;
    }

    try {
        const response = await fetch(`{{ url('receipt-vouchers') }}/${voucherId}/post`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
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
        showToast('حدث خطأ في ترحيل السند', 'error');
    }
}

// إلغاء ترحيل السند
async function unpostVoucher(voucherId) {
    if (!confirm('هل أنت متأكد من إلغاء ترحيل هذا السند؟')) {
        return;
    }

    try {
        const response = await fetch(`{{ url('receipt-vouchers') }}/${voucherId}/unpost`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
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
        showToast('حدث خطأ في إلغاء ترحيل السند', 'error');
    }
}

// حذف السند
async function deleteVoucher(voucherId) {
    if (!confirm('هل أنت متأكد من حذف هذا السند؟ هذا الإجراء لا يمكن التراجع عنه.')) {
        return;
    }

    try {
        const response = await fetch(`{{ route('receipt-vouchers.destroy', '') }}/${voucherId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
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
        showToast('حدث خطأ في حذف السند', 'error');
    }
}

// تطبيق الفلاتر
function applyFilters() {
    currentFilters = {
        search: document.getElementById('search-input').value.trim(),
        status: document.getElementById('status-filter').value,
        date_from: document.getElementById('date-from').value,
        date_to: document.getElementById('date-to').value,
    };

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
        const response = await fetch('{{ route("receipt-vouchers.api.statistics") }}');
        const data = await response.json();

        if (data.success) {
            const stats = data.data;
            document.getElementById('total-count').textContent = stats.total_count;
            document.getElementById('posted-count').textContent = stats.posted_count;
            document.getElementById('draft-count').textContent = stats.draft_count;
            document.getElementById('today-count').textContent = stats.today_count;
        }
    } catch (error) {
        console.error('خطأ في تحديث الإحصائيات:', error);
    }
}

// تنسيق التاريخ والوقت
function formatDateTime(dateString) {
    if (!dateString) return '-';

    try {
        const date = new Date(dateString);
        return date.toLocaleString('en-US', {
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
        return date.toLocaleDateString('en-US');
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

// عرض المودال
function showModal(title, content) {
    document.querySelector('#voucher-modal .modal-title').textContent = title;
    document.getElementById('modal-body').innerHTML = content;
    document.getElementById('voucher-modal').style.display = 'flex';
}

// إغلاق المودال
function closeModal() {
    document.getElementById('voucher-modal').style.display = 'none';
}

// عرض التنبيهات
function showToast(message, type = 'success') {
    const toastContainer = document.getElementById('toast-container');
    const toastId = 'toast-' + Date.now();

    const toastHtml = `
        <div class="toast ${type}" id="${toastId}">
            <div class="d-flex align-items-center">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'} me-2"></i>
                <span>${message}</span>
                <button type="button" class="btn-close ms-auto" onclick="document.getElementById('${toastId}').remove()">&times;</button>
            </div>
        </div>
    `;

    toastContainer.insertAdjacentHTML('beforeend', toastHtml);

    // إزالة التنبيه تلقائياً بعد 5 ثوان
    setTimeout(() => {
        const toast = document.getElementById(toastId);
        if (toast) {
            toast.remove();
        }
    }, 5000);
}

// إغلاق المودال عند النقر خارجه
document.addEventListener('click', function(e) {
    const modal = document.getElementById('voucher-modal');
    if (e.target === modal) {
        closeModal();
    }
});


</script>
@endpush
