@extends('layouts.app')
@section('title','إدارة المجموعات والصلاحيات')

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
        --indigo: #6366f1;
        --section-bg: #f8fafc;
        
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
    
    /* Section Container */
    .section-container {
        background-color: var(--white);
        border-radius: var(--radius-lg);
        padding: var(--spacing-xl);
        margin-bottom: var(--spacing-lg);
        border: 1px solid var(--light);
        box-shadow: var(--shadow-sm);
        transition: var(--transition);
    }
    
    .section-container:hover {
        box-shadow: var(--shadow-md);
    }
    
    /* Section Header */
    .section-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: var(--spacing-lg);
        padding-bottom: var(--spacing-md);
        border-bottom: 2px solid var(--primary);
    }
    
    .section-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--primary);
        margin: 0;
        display: flex;
        align-items: center;
    }
    
    .section-title i {
        margin-left: var(--spacing-sm);
        font-size: 1.1rem;
        background-color: var(--primary);
        color: var(--white);
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    /* Button Styles */
    .btn {
        border-radius: var(--radius-full);
        font-weight: 500;
        padding: var(--spacing-sm) var(--spacing-lg);
        font-size: 0.95rem;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        position: relative;
        overflow: hidden;
        z-index: 1;
        border: none;
        cursor: pointer;
    }
    
    .btn::before {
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
    
    .btn:hover::before {
        transform: translateY(0);
    }
    
    .btn-primary {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--white);
        box-shadow: var(--shadow-sm);
    }
    
    .btn-primary:hover {
        transform: translateY(-3px);
        box-shadow: var(--shadow-md);
        color: var(--white);
    }
    
    .btn-warning {
        background-color: var(--warning);
        color: var(--white);
        box-shadow: var(--shadow-sm);
    }
    
    .btn-warning:hover {
        background-color: #d97706;
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }
    
    .btn i {
        margin-left: var(--spacing-sm);
        font-size: 0.95rem;
    }
    
    .btn-sm {
        padding: var(--spacing-xs) var(--spacing-md);
        font-size: 0.875rem;
    }
    
    /* Alert Styles */
    .alert {
        border-radius: var(--radius-md);
        padding: var(--spacing-md) var(--spacing-lg);
        margin-bottom: var(--spacing-lg);
        border: none;
        font-weight: 500;
        display: flex;
        align-items: center;
    }
    
    .alert-success {
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--success);
        border: 1px solid rgba(16, 185, 129, 0.2);
    }
    
    .alert i {
        margin-left: var(--spacing-md);
        font-size: 1.25rem;
    }
    
    .alert-success i {
        color: var(--success);
    }
    
    /* Table Styles */
    .table-responsive {
        border-radius: var(--radius-md);
        overflow: hidden;
        border: 1px solid var(--light);
        box-shadow: var(--shadow-sm);
    }
    
    .table {
        margin-bottom: 0;
        width: 100%;
    }
    
    .table thead th {
        background-color: var(--primary);
        color: var(--white);
        font-weight: 600;
        border: none;
        padding: var(--spacing-md);
        text-align: right;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .table tbody tr {
        transition: var(--transition);
        border-bottom: 1px solid var(--light);
    }
    
    .table tbody tr:hover {
        background-color: rgba(99, 102, 241, 0.05);
    }
    
    .table tbody td {
        padding: var(--spacing-md);
        vertical-align: middle;
        text-align: right;
        font-size: 0.95rem;
    }
    
    .table tbody tr:last-child td {
        border-bottom: none;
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
    
    .toast i {
        font-size: 1.25rem;
        margin-left: var(--spacing-md);
    }
    
    .toast-success i {
        color: var(--success);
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
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .page-header {
            padding: var(--spacing-lg);
            border-radius: var(--radius-md);
        }
        
        .page-header h1 {
            font-size: 1.5rem;
        }
        
        .section-container {
            padding: var(--spacing-lg);
            border-radius: var(--radius-md);
        }
        
        .table thead th,
        .table tbody td {
            padding: var(--spacing-sm);
            font-size: 0.875rem;
        }
        
        .btn-sm {
            padding: var(--spacing-xs) var(--spacing-sm);
            font-size: 0.8rem;
        }
        
        .toast-container {
            width: 95%;
        }
    }
</style>
@endpush

@section('content')
<!-- Page Header -->
<div class="page-header">
    <div style="display: flex; align-items: center; justify-content: space-between; position: relative; z-index: 1;">
        <h1>
            <i class="fas fa-user-shield"></i>
            <span>إدارة المجموعات والصلاحيات</span>
        </h1>
        <a class="btn btn-primary" href="{{ route('settings.roles.create') }}">
            <i class="fas fa-plus"></i>
            <span>إضافة مجموعة جديدة</span>
        </a>
    </div>
</div>

<!-- Success Message -->
@if(session('success'))
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        {{ session('success') }}
    </div>
@endif

<!-- Roles Section -->
<div class="section-container">
    <div class="section-header">
        <h2 class="section-title">
            <i class="fas fa-users-cog"></i>
            <span>قائمة المجموعات والصلاحيات</span>
        </h2>
    </div>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 15%">المعرف</th>
                    <th style="width: 55%">اسم المجموعة</th>
                    <th style="width: 30%">إجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($roles as $role)
                    <tr>
                        <td><strong>{{ $role->GroupID }}</strong></td>
                        <td class="fw-bold">{{ $role->GroupName }}</td>
                        <td>
                            <a href="{{ route('settings.roles.edit', $role) }}" class="btn btn-sm btn-warning">
                                <i class="fas fa-cog"></i>
                                <span>تعديل الصلاحيات</span>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="empty-state">
                            <i class="fas fa-users-cog"></i>
                            <div>لا توجد مجموعات حتى الآن.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
    // Show toast notification if there's a success message
    document.addEventListener('DOMContentLoaded', function() {
        const successMessage = "{{ session('success') }}";
        if (successMessage) {
            showToast('success', successMessage);
        }
    });
    
    function showToast(type, message) {
        // استخدام نظام التنبيهات الموحد
        if (window.notifications) {
            return window.notifications.show(message, type, 3000);
        }

        // fallback للتوافق مع النظام القديم
        console.warn('نظام التنبيهات الموحد غير متاح، استخدام النظام القديم');
        const toastContainer = document.getElementById('toast-container');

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