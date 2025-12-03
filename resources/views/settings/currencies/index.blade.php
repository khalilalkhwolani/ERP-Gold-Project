@extends('layouts.app')
@section('title','إدارة العملات')

@push('head')
<style>
    /* System-wide CSS Variables */
    :root {
        /* Primary Colors */
        --primary: #4361ee;
        --primary-dark: #3f37c9;
        --primary-light: #4cc9f0;
        
        /* Secondary Colors */
        --secondary: #06ffa5;
        --secondary-dark: #05c77a;
        
        /* Accent Colors */
        --accent: #ffbe0b;
        --accent-dark: #fb923c;
        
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
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        
        /* Border Radius */
        --radius-sm: 6px;
        --radius-md: 12px;
        --radius-lg: 16px;
        --radius-full: 9999px;
        
        /* Spacing */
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
    
    /* Page Header */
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
        position: relative;
        z-index: 1;
    }
    
    .page-header h1 i {
        margin-left: var(--spacing-md);
        font-size: 1.5rem;
    }
    
    /* Primary Button */
    .btn-primary {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--white);
        border: none;
        border-radius: var(--radius-full);
        padding: var(--spacing-sm) var(--spacing-lg);
        font-weight: 600;
        font-size: 0.95rem;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        position: relative;
        overflow: hidden;
        z-index: 1;
    }
    
    .btn-primary::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.2);
        transform: translateY(100%);
        transition: transform 0.3s ease;
        z-index: -1;
    }
    
    .btn-primary:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-md);
        color: var(--white);
    }
    
    .btn-primary:hover::before {
        transform: translateY(0);
    }
    
    .btn-primary i {
        margin-left: var(--spacing-sm);
    }
    
    /* Secondary Button */
    .btn-secondary {
        background-color: var(--light);
        color: var(--dark);
        border: 1px solid var(--light);
        border-radius: var(--radius-full);
        padding: var(--spacing-sm) var(--spacing-lg);
        font-weight: 600;
        font-size: 0.95rem;
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }
    
    .btn-secondary:hover {
        background-color: #e5e7eb;
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .btn-secondary i {
        margin-left: var(--spacing-sm);
    }
    
    /* Card */
    .card {
        background: var(--white);
        border: 1px solid var(--light);
        border-radius: var(--radius-lg);
        padding: var(--spacing-xl);
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
        margin-bottom: var(--spacing-lg);
    }
    
    .card:hover {
        box-shadow: var(--shadow-md);
    }
    
    /* Card Header */
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: var(--spacing-lg);
        padding-bottom: var(--spacing-md);
        border-bottom: 1px solid var(--light);
    }
    
    .card-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--dark);
        margin: 0;
        display: flex;
        align-items: center;
    }
    
    .card-title i {
        margin-left: var(--spacing-sm);
        color: var(--primary);
    }
    
    /* Form Styles */
    .form-control {
        border-radius: var(--radius-sm);
        border: 1px solid var(--light);
        padding: var(--spacing-sm) var(--spacing-md);
        font-size: 0.95rem;
        transition: var(--transition);
    }
    
    .form-control:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
    }
    
    /* Toast Notification */
    .toast-container {
        position: fixed;
        top: 20px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 9999;
        width: 90%;
        max-width: 500px;
    }
    
    .toast {
        background: var(--white);
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-lg);
        padding: var(--spacing-md) var(--spacing-lg);
        margin-bottom: var(--spacing-sm);
        display: flex;
        align-items: center;
        border-right: 4px solid;
        animation: slideIn 0.3s ease-out forwards, slideOut 0.3s ease-in 2.7s forwards;
        opacity: 0;
    }
    
    .toast-success {
        border-right-color: var(--success);
    }
    
    .toast-danger {
        border-right-color: var(--danger);
    }
    
    .toast i {
        font-size: 1.25rem;
        margin-left: var(--spacing-md);
    }
    
    .toast-success i {
        color: var(--success);
    }
    
    .toast-danger i {
        color: var(--danger);
    }
    
    .toast-message {
        flex: 1;
        font-weight: 500;
    }
    
    @keyframes slideIn {
        from {
            transform: translateY(-100%);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateY(0);
            opacity: 1;
        }
        to {
            transform: translateY(-100%);
            opacity: 0;
        }
    }
    
    /* Table Styles */
    .table-responsive {
        border-radius: var(--radius-md);
        overflow: hidden;
        border: 1px solid var(--light);
    }
    
    .table {
        margin-bottom: 0;
    }
    
    .table thead th {
        background-color: var(--light);
        color: var(--dark);
        font-weight: 600;
        border-bottom: 2px solid var(--light);
        padding: var(--spacing-md);
        text-align: right;
    }
    
    .table tbody tr {
        transition: var(--transition);
    }
    
    .table tbody tr:hover {
        background-color: rgba(67, 97, 238, 0.05);
    }
    
    .table tbody td {
        padding: var(--spacing-md);
        vertical-align: middle;
        border-bottom: 1px solid var(--light);
        text-align: right;
    }
    
    .table tbody tr:last-child td {
        border-bottom: none;
    }
    
    /* Badge Styles */
    .badge {
        display: inline-flex;
        align-items: center;
        padding: var(--spacing-xs) var(--spacing-sm);
        border-radius: var(--radius-full);
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .badge-success {
        background-color: rgba(16, 185, 129, 0.15);
        color: var(--success);
        border: 1px solid rgba(16, 185, 129, 0.3);
    }
    
    .badge-success i {
        margin-left: var(--spacing-xs);
    }
    
    /* Action Buttons */
    .btn-action {
        padding: var(--spacing-xs) var(--spacing-sm);
        border-radius: var(--radius-sm);
        font-weight: 500;
        font-size: 0.875rem;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    
    .btn-action i {
        margin-left: var(--spacing-xs);
    }
    
    .btn-warning {
        background-color: var(--warning);
        color: var(--white);
        border: 1px solid var(--warning);
    }
    
    .btn-warning:hover {
        background-color: #d97706;
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
    }
    
    .btn-danger {
        background-color: var(--danger);
        color: var(--white);
        border: 1px solid var(--danger);
    }
    
    .btn-danger:hover {
        background-color: #dc2626;
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: var(--spacing-xl) var(--spacing-lg);
        color: var(--gray-light);
    }
    
    .empty-state i {
        font-size: 3rem;
        margin-bottom: var(--spacing-md);
        color: var(--gray);
    }
    
    /* Currency Code Display */
    .currency-code {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 50px;
        height: 36px;
        background-color: var(--light);
        border: 1px solid var(--light);
        border-radius: var(--radius-sm);
        font-weight: 700;
        color: var(--dark);
        font-size: 1rem;
    }
    
    /* Section Title */
    .section-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--dark);
        margin-bottom: var(--spacing-md);
        display: flex;
        align-items: center;
    }
    
    .section-title i {
        margin-left: var(--spacing-sm);
        color: var(--primary);
    }
    
    /* Form Container */
    .form-container {
        background-color: var(--light);
        border-radius: var(--radius-md);
        padding: var(--spacing-lg);
        margin-bottom: var(--spacing-lg);
        border: 1px solid var(--light);
        transition: var(--transition);
    }
    
    .form-container.hidden {
        display: none;
    }
    
    /* Form Group */
    .form-group {
        margin-bottom: var(--spacing-md);
    }
    
    /* Form Actions */
    .form-actions {
        display: flex;
        gap: var(--spacing-sm);
        justify-content: flex-end;
        margin-top: var(--spacing-md);
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .page-header {
            padding: var(--spacing-lg);
            border-radius: var(--radius-md);
        }
        
        .page-header h1 {
            font-size: 1.5rem;
        }
        
        .btn-primary,
        .btn-secondary {
            padding: var(--spacing-xs) var(--spacing-md);
            font-size: 0.9rem;
        }
        
        .card {
            padding: var(--spacing-lg);
            border-radius: var(--radius-md);
        }
        
        .card-header {
            flex-direction: column;
            align-items: flex-start;
            gap: var(--spacing-md);
        }
        
        .table thead th,
        .table tbody td {
            padding: var(--spacing-sm);
        }
        
        .btn-action {
            padding: var(--spacing-xs) var(--spacing-xs);
            font-size: 0.8rem;
        }
        
        .currency-code {
            min-width: 45px;
            height: 32px;
            font-size: 0.9rem;
        }
        
        .section-title {
            font-size: 1rem;
        }
        
        .form-container {
            padding: var(--spacing-md);
        }
        
        .form-actions {
            flex-direction: column;
        }
        
        .toast-container {
            width: 95%;
        }
    }
</style>
@endpush

@section('content')
<!-- Toast Container -->
<div class="toast-container" id="toastContainer"></div>

<!-- Page Header -->
<div class="page-header">
    <div style="display: flex; align-items: center; justify-content: space-between; position: relative; z-index: 1;">
        <h1>
            <i class="fas fa-money-bill-wave"></i>
            <span>إدارة العملات</span>
        </h1>
    </div>
</div>

<!-- Currencies Card -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            <i class="fas fa-coins"></i>
            <span>قائمة العملات</span>
        </h2>
        <button class="btn-primary" onclick="toggleAddForm()">
            <i class="fas fa-plus"></i>
            <span>إضافة عملة جديدة</span>
        </button>
    </div>

    <!-- Add Currency Form (Hidden by default) -->
    <div id="addCurrencyForm" class="form-container hidden">
        <h5 class="section-title">
            <i class="fas fa-plus-circle"></i>
            <span>إضافة عملة جديدة</span>
        </h5>
        <form action="{{ route('settings.currencies.store') }}" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-group">
                        <input type="text" name="CurrencyCode" class="form-control" placeholder="رمز العملة (مثل: USD, SAR)" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <input type="text" name="CurrencyName" class="form-control" placeholder="اسم العملة (مثل: دولار أمريكي)" required>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="IsDefault" id="IsDefault">
                    <label class="form-check-label" for="IsDefault">
                        عملة افتراضية
                    </label>
                </div>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-secondary" onclick="toggleAddForm()">
                    <i class="fas fa-times"></i>
                    <span>إلغاء</span>
                </button>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-save"></i>
                    <span>حفظ</span>
                </button>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th style="width: 20%">الرمز</th>
                    <th style="width: 50%">اسم العملة</th>
                    <th style="width: 15%">افتراضية</th>
                    <th style="width: 15%">إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($currencies as $c)
                    <tr>
                        <td>
                            <div class="currency-code">{{ $c->CurrencyCode }}</div>
                        </td>
                        <td>{{ $c->CurrencyName }}</td>
                        <td>
                            @if($c->IsDefault)
                                <span class="badge badge-success">
                                    <i class="fas fa-check"></i>
                                    <span>افتراضية</span>
                                </span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-2">
                                <a href="{{ route('settings.currencies.edit', $c) }}" class="btn-action btn-warning">
                                    <i class="fas fa-edit"></i>
                                    <span>تعديل</span>
                                </a>
                                <form method="POST" action="{{ route('settings.currencies.destroy', $c) }}" onsubmit="return confirm('تأكيد الحذف؟');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-action btn-danger">
                                        <i class="fas fa-trash"></i>
                                        <span>حذف</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty-state">
                            <i class="fas fa-coins"></i>
                            <div>لا توجد عملات حتى الآن.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
    function toggleAddForm() {
        const form = document.getElementById('addCurrencyForm');
        form.classList.toggle('hidden');
        
        // If form is being shown, focus on the first input field
        if (!form.classList.contains('hidden')) {
            const input = form.querySelector('input[name="CurrencyCode"]');
            if (input) {
                input.focus();
            }
        }
    }
    
    // Show toast notification if there's a success message
    document.addEventListener('DOMContentLoaded', function() {
        const successMessage = "{{ session('success') }}";
        if (successMessage) {
            showToast('success', successMessage);
        }
        
        // Show error messages if any
        const errorMessages = [];
        @if ($errors->any())
            @foreach ($errors->all() as $error)
                errorMessages.push("{{ $error }}");
            @endforeach
        @endif
        
        if (errorMessages.length > 0) {
            showToast('danger', errorMessages.join('<br>'));
        }
    });
    
    function showToast(type, message) {
        const toastContainer = document.getElementById('toastContainer');
        
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        
        const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
        
        toast.innerHTML = `
            <i class="fas ${icon}"></i>
            <div class="toast-message">${message}</div>
        `;
        
        toastContainer.appendChild(toast);
        
        // Remove toast after animation completes
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }
</script>
@endsection