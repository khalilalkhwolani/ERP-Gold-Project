@extends('layouts.app')
@section('title','تقرير قائمة الدخل')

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
    
    .page-header h1 {
        margin: 0;
        font-size: 1.75rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: var(--spacing-sm);
        position: relative;
        z-index: 1;
    }
    
    .page-header p {
        margin: var(--spacing-xs) 0 0 0;
        opacity: 0.9;
        font-size: 0.95rem;
        position: relative;
        z-index: 1;
    }
    
    .filter-card {
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        padding: var(--spacing-lg);
        margin-bottom: var(--spacing-lg);
        border: none;
    }
    
    .form-control, .form-select {
        border: 2px solid var(--light);
        border-radius: var(--radius-sm);
        padding: var(--spacing-sm) var(--spacing-md);
        transition: var(--transition);
        font-size: 0.95rem;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
    }
    
    .btn-generate {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--white);
        border: none;
        border-radius: var(--radius-sm);
        padding: var(--spacing-sm) var(--spacing-xl);
        font-weight: 600;
        transition: var(--transition);
    }
    
    .btn-generate:hover {
        background: linear-gradient(135deg, var(--primary-dark), var(--primary));
        color: var(--white);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .btn-export {
        background: linear-gradient(135deg, var(--success), var(--success-light));
        color: var(--white);
        border: none;
        border-radius: var(--radius-sm);
        padding: var(--spacing-sm) var(--spacing-md);
        font-weight: 600;
        transition: var(--transition);
    }
    
    .btn-export:hover {
        background: linear-gradient(135deg, var(--success-light), var(--success));
        color: var(--white);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .report-container {
        background: var(--white);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-sm);
        padding: var(--spacing-xl);
        margin-bottom: var(--spacing-lg);
        display: none;
    }
    
    .loading-spinner {
        display: none;
        text-align: center;
        padding: var(--spacing-xl);
        color: var(--primary);
    }
    
    .spinner-border {
        width: 3rem;
        height: 3rem;
        border-width: 0.3em;
    }
    
    @media (max-width: 768px) {
        .page-header {
            padding: var(--spacing-lg);
            text-align: center;
        }
        
        .filter-card {
            padding: var(--spacing-md);
        }
        
        .btn-generate, .btn-export {
            width: 100%;
            margin-bottom: var(--spacing-sm);
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="text-center">
            <h1>
                <i class="fas fa-chart-line"></i>
                تقرير قائمة الدخل (الأرباح والخسائر)
            </h1>
            <p>تحليل شامل للإيرادات والمصروفات وصافي الربح خلال فترة زمنية محددة</p>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="filter-card">
        <form id="reportForm">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-bold">
                        <i class="fas fa-calendar-alt me-2 text-primary"></i>
                        من تاريخ
                    </label>
                    <input type="date" 
                           name="start_date" 
                           id="startDate"
                           value="{{ $defaultStartDate ?? now()->startOfMonth()->format('Y-m-d') }}" 
                           class="form-control" 
                           required>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label fw-bold">
                        <i class="fas fa-calendar-alt me-2 text-primary"></i>
                        إلى تاريخ
                    </label>
                    <input type="date" 
                           name="end_date" 
                           id="endDate"
                           value="{{ $defaultEndDate ?? now()->format('Y-m-d') }}" 
                           class="form-control" 
                           required>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label fw-bold">
                        <i class="fas fa-coins me-2 text-primary"></i>
                        العملة (اختياري)
                    </label>
                    <select name="currency_id" id="currencyId" class="form-select">
                        <option value="">جميع العملات</option>
                        @foreach(($currencies ?? []) as $cur)
                            <option value="{{ $cur['CurrencyID'] }}" {{ !empty($cur['IsDefault']) ? 'selected' : '' }}>
                                {{ $cur['CurrencyName'] }} ({{ $cur['CurrencyCode'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-6">
                    <button type="submit" class="btn btn-generate">
                        <i class="fas fa-chart-pie me-2"></i>
                        إنشاء التقرير
                    </button>
                </div>
                
                <div class="col-md-6 text-end">
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-export" onclick="exportReport('excel')" disabled>
                            <i class="fas fa-file-excel me-2"></i>
                            Excel
                        </button>
                        <button type="button" class="btn btn-export" onclick="exportReport('pdf')" disabled>
                            <i class="fas fa-file-pdf me-2"></i>
                            PDF
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Loading Spinner -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">جاري التحميل...</span>
        </div>
        <p class="mt-3">جاري إنشاء التقرير...</p>
    </div>

    <!-- Report Container -->
    <div class="report-container" id="reportContainer">
        <!-- سيتم تحميل التقرير هنا عبر AJAX -->
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    loadCurrencies();
    
    // تحديد التواريخ السريعة
    $('.quick-date').on('click', function() {
        const period = $(this).data('period');
        setQuickDate(period);
    });
    
    // إرسال النموذج
    $('#reportForm').on('submit', function(e) {
        e.preventDefault();
        generateReport();
    });
});

/**
 * تحميل قائمة العملات
 */
function loadCurrencies() {
    $.ajax({
        url: '{{ route("reports.currencies") }}',
        method: 'GET',
        success: function(response) {
            if (response.success) {
                const select = $('#currencyId');
                select.empty().append('<option value="">جميع العملات</option>');
                
                response.data.forEach(function(currency) {
                    select.append(`<option value="${currency.CurrencyID}">${currency.CurrencyName} (${currency.CurrencyCode})</option>`);
                });
            }
        },
        error: function(xhr) {
            console.error('خطأ في تحميل العملات:', xhr.responseJSON?.message);
        }
    });
}

/**
 * تحديد تاريخ سريع
 */
function setQuickDate(period) {
    const today = new Date();
    let startDate, endDate;
    
    switch(period) {
        case 'today':
            startDate = endDate = today.toISOString().split('T')[0];
            break;
        case 'week':
            startDate = new Date(today.setDate(today.getDate() - 7)).toISOString().split('T')[0];
            endDate = new Date().toISOString().split('T')[0];
            break;
        case 'month':
            startDate = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
            endDate = new Date().toISOString().split('T')[0];
            break;
        case 'quarter':
            const quarter = Math.floor(today.getMonth() / 3);
            startDate = new Date(today.getFullYear(), quarter * 3, 1).toISOString().split('T')[0];
            endDate = new Date().toISOString().split('T')[0];
            break;
        case 'year':
            startDate = new Date(today.getFullYear(), 0, 1).toISOString().split('T')[0];
            endDate = new Date().toISOString().split('T')[0];
            break;
    }
    
    $('#startDate').val(startDate);
    $('#endDate').val(endDate);
}

/**
 * إنشاء التقرير
 */
function generateReport() {
    const formData = {
        start_date: $('#startDate').val(),
        end_date: $('#endDate').val(),
        currency_id: $('#currencyId').val() || null,
        format: 'json',
        _token: $('input[name="_token"]').val()
    };
    
    // التحقق من صحة البيانات
    if (!formData.start_date || !formData.end_date) {
        showNotification('يرجى تحديد تاريخ البداية والنهاية', 'error');
        return;
    }
    
    if (new Date(formData.start_date) > new Date(formData.end_date)) {
        showNotification('تاريخ البداية يجب أن يكون قبل تاريخ النهاية', 'error');
        return;
    }
    
    // إظهار مؤشر التحميل
    $('#loadingSpinner').show();
    $('#reportContainer').hide();
    $('.btn-export').prop('disabled', true);
    
    $.ajax({
        url: '{{ route("reports.generate-income-statement") }}',
        method: 'POST',
        data: formData,
        success: function(response) {
            if (response.success) {
                displayReport(response.data);
                $('.btn-export').prop('disabled', false);
                showNotification('تم إنشاء التقرير بنجاح', 'success');
            } else {
                showNotification('خطأ في إنشاء التقرير: ' + response.message, 'error');
            }
        },
        error: function(xhr) {
            const message = xhr.responseJSON?.message || 'خطأ في إنشاء التقرير';
            showNotification(message, 'error');
        },
        complete: function() {
            $('#loadingSpinner').hide();
        }
    });
}

/**
 * عرض التقرير
 */
function displayReport(data) {
    const reportHtml = buildReportHTML(data);
    $('#reportContainer').html(reportHtml).fadeIn();
}

/**
 * بناء HTML للتقرير
 */
function buildReportHTML(data) {
    const period = data.period;
    const summary = data.summary;
    const revenueDetails = data.revenue_details;
    const expenseDetails = data.expense_details;
    const metrics = data.detailed_report.financial_metrics;
    
    return `
        <div class="report-header mb-4">
            <h3 class="text-center mb-3">
                <i class="fas fa-chart-line me-2 text-primary"></i>
                تقرير قائمة الدخل (الأرباح والخسائر)
            </h3>
            <p class="text-center text-muted">
                من ${formatDate(period.start_date)} إلى ${formatDate(period.end_date)}
            </p>
        </div>
        
        <!-- Summary Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="text-success mb-2">
                            <i class="fas fa-arrow-up fs-2"></i>
                        </div>
                        <h5 class="text-success">إجمالي الإيرادات</h5>
                        <h3 class="text-success">${formatCurrency(summary.total_revenue)}</h3>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="text-danger mb-2">
                            <i class="fas fa-arrow-down fs-2"></i>
                        </div>
                        <h5 class="text-danger">إجمالي المصروفات</h5>
                        <h3 class="text-danger">${formatCurrency(summary.total_expense)}</h3>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="${summary.is_profit ? 'text-success' : 'text-danger'} mb-2">
                            <i class="fas fa-balance-scale fs-2"></i>
                        </div>
                        <h5 class="${summary.is_profit ? 'text-success' : 'text-danger'}">
                            ${summary.is_profit ? 'صافي الربح' : 'صافي الخسارة'}
                        </h5>
                        <h3 class="${summary.is_profit ? 'text-success' : 'text-danger'}">
                            ${formatCurrency(Math.abs(summary.net_profit))}
                        </h3>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <div class="text-info mb-2">
                            <i class="fas fa-percentage fs-2"></i>
                        </div>
                        <h5 class="text-info">هامش الربح</h5>
                        <h3 class="text-info">${metrics.profit_margin.toFixed(1)}%</h3>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Detailed Report -->
        <div class="row">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-plus-circle me-2"></i>
                            تفاصيل الإيرادات
                        </h5>
                    </div>
                    <div class="card-body">
                        ${buildAccountsList(revenueDetails, 'success')}
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-minus-circle me-2"></i>
                            تفاصيل المصروفات
                        </h5>
                    </div>
                    <div class="card-body">
                        ${buildAccountsList(expenseDetails, 'danger')}
                    </div>
                </div>
            </div>
        </div>
    `;
}

/**
 * بناء قائمة الحسابات
 */
function buildAccountsList(accounts, colorClass) {
    if (!accounts || accounts.length === 0) {
        return '<p class="text-muted text-center">لا توجد بيانات للفترة المحددة</p>';
    }
    
    let html = '<div class="list-group list-group-flush">';
    
    accounts.forEach(function(account) {
        html += `
            <div class="list-group-item d-flex justify-content-between align-items-center">
                <div>
                    <strong>${account.account_name}</strong>
                    <small class="text-muted d-block">#${account.account_id}</small>
                </div>
                <span class="badge bg-${colorClass} rounded-pill">
                    ${formatCurrency(account.balance)}
                </span>
            </div>
        `;
    });
    
    html += '</div>';
    return html;
}

/**
 * تصدير التقرير
 */
function exportReport(format) {
    const formData = {
        start_date: $('#startDate').val(),
        end_date: $('#endDate').val(),
        currency_id: $('#currencyId').val() || null,
        format: format,
        _token: $('input[name="_token"]').val()
    };
    
    showNotification(`جاري تصدير التقرير بصيغة ${format.toUpperCase()}...`, 'info');
    
    // إنشاء نموذج مخفي للتصدير
    const form = $('<form>', {
        method: 'POST',
        action: '{{ route("reports.generate-income-statement") }}',
        target: '_blank'
    });
    
    Object.keys(formData).forEach(function(key) {
        if (formData[key] !== null) {
            form.append($('<input>', {
                type: 'hidden',
                name: key,
                value: formData[key]
            }));
        }
    });
    
    $('body').append(form);
    form.submit();
    form.remove();
}

/**
 * تنسيق التاريخ
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US');
}

/**
 * تنسيق العملة
 */
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'decimal',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(Math.abs(amount)) + ' ر.ي';
}

/**
 * عرض الإشعارات
 */
function showNotification(message, type = 'info') {
    // يمكن استخدام مكتبة إشعارات مثل Toastr أو SweetAlert
    const alertClass = type === 'success' ? 'alert-success' : 
                      type === 'error' ? 'alert-danger' : 
                      type === 'warning' ? 'alert-warning' : 'alert-info';
    
    const alert = $(`
        <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
             style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `);
    
    $('body').append(alert);
    
    setTimeout(function() {
        alert.alert('close');
    }, 5000);
}
</script>
@endpush
