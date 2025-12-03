@extends('layouts.app')
@section('title','إدارة المستخدمين')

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
        background-color: var(--section-bg);
        border-radius: var(--radius-lg);
        padding: var(--spacing-lg);
        margin-bottom: var(--spacing-lg);
        border: 1px solid #e2e8f0;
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
    
    /* Form Styles */
    .form-row {
        display: flex;
        flex-wrap: wrap;
        margin: 0 -0.5rem;
    }
    
    .form-col {
        flex: 1;
        min-width: 250px;
        padding: 0 0.5rem;
        margin-bottom: var(--spacing-md);
    }
    
    .form-group {
        margin-bottom: var(--spacing-md);
    }
    
    .form-label {
        font-weight: 600;
        color: var(--dark);
        margin-bottom: var(--spacing-xs);
        font-size: 0.875rem;
        display: block;
    }
    
    .form-label i {
        margin-left: var(--spacing-xs);
        color: var(--primary);
        font-size: 0.875rem;
    }
    
    .form-control, .form-select {
        border-radius: var(--radius-sm);
        border: 1px solid #d1d5db;
        padding: 0.625rem 0.875rem;
        font-size: 0.875rem;
        transition: var(--transition);
        width: 100%;
        background-color: var(--white);
    }
    
    .form-control:focus, .form-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        outline: none;
    }
    
    .form-control::placeholder {
        color: #9ca3af;
    }
    
    /* Button Styles */
    .btn {
        border-radius: var(--radius-sm);
        font-weight: 500;
        padding: 0.625rem 1rem;
        font-size: 0.875rem;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: none;
        cursor: pointer;
    }
    
    .btn i {
        margin-left: var(--spacing-xs);
        font-size: 0.875rem;
    }
    
    .btn-success {
        background-color: var(--success);
        color: var(--white);
        box-shadow: 0 1px 3px rgba(16, 185, 129, 0.3);
    }
    
    .btn-success:hover {
        background-color: #059669;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(16, 185, 129, 0.3);
    }
    
    .btn-primary {
        background-color: var(--primary);
        color: var(--white);
        box-shadow: 0 1px 3px rgba(67, 97, 231, 0.3);
    }
    
    .btn-primary:hover {
        background-color: var(--primary-dark);
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(67, 97, 231, 0.3);
    }
    
    .btn-warning {
        background-color: var(--warning);
        color: var(--white);
        box-shadow: 0 1px 3px rgba(245, 158, 11, 0.3);
    }
    
    .btn-warning:hover {
        background-color: #d97706;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(245, 158, 11, 0.3);
    }
    
    .btn-danger {
        background-color: var(--danger);
        color: var(--white);
        box-shadow: 0 1px 3px rgba(239, 68, 68, 0.3);
    }
    
    .btn-danger:hover {
        background-color: #dc2626;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(239, 68, 68, 0.3);
    }
    
    .btn-secondary {
        background-color: #e5e7eb;
        color: var(--dark);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
    
    .btn-secondary:hover {
        background-color: #d1d5db;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }
    
    .btn-sm {
        padding: 0.375rem 0.75rem;
        font-size: 0.75rem;
    }
    
    /* Alert Styles */
    .alert {
        border-radius: var(--radius-md);
        padding: var(--spacing-md);
        margin-bottom: var(--spacing-md);
        border: none;
        font-weight: 500;
        display: flex;
        align-items: center;
    }
    
    .alert-success {
        background-color: #d1fae5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }
    
    .alert-danger {
        background-color: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
    
    .alert i {
        margin-left: var(--spacing-sm);
        font-size: 1.125rem;
    }
    
    .alert-success i {
        color: var(--success);
    }
    
    .alert-danger i {
        color: var(--danger);
    }
    
    .alert ul {
        margin: 0;
        padding-right: var(--spacing-md);
        list-style-type: none;
    }
    
    .alert li {
        margin-bottom: var(--spacing-xs);
        position: relative;
    }
    
    .alert li::before {
        content: "•";
        position: absolute;
        right: -15px;
        color: inherit;
    }
    
    /* Table Styles */
    .table-responsive {
        border-radius: var(--radius-md);
        overflow: hidden;
        border: 1px solid #e5e7eb;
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
        padding: 0.75rem;
        text-align: right;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .table tbody tr {
        transition: var(--transition);
        border-bottom: 1px solid #f3f4f6;
    }
    
    .table tbody tr:hover {
        background-color: rgba(99, 102, 241, 0.05);
    }
    
    .table tbody td {
        padding: 0.75rem;
        vertical-align: middle;
        text-align: right;
        font-size: 0.875rem;
    }
    
    .table tbody tr:last-child td {
        border-bottom: none;
    }
    
    /* Badge Styles */
    .badge {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.5rem;
        border-radius: var(--radius-full);
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.025em;
    }
    
    .badge-success {
        background-color: var(--success);
        color: var(--white);
    }
    
    .badge-secondary {
        background-color: #6b7280;
        color: var(--white);
    }
    
    .badge-info {
        background-color: var(--info);
        color: var(--white);
    }
    
    /* Code Styles */
    code {
        background-color: #f3f4f6;
        color: var(--primary);
        padding: 0.125rem 0.375rem;
        border-radius: var(--radius-sm);
        font-family: 'Courier New', monospace;
        font-size: 0.875rem;
        border: 1px solid #e5e7eb;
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
    
    /* Form Container */
    .form-container {
        background-color: var(--white);
        border-radius: var(--radius-md);
        padding: var(--spacing-lg);
        border: 1px solid #e5e7eb;
        box-shadow: var(--shadow-sm);
        margin-bottom: var(--spacing-lg);
        transition: var(--transition);
    }
    
    .form-container.hidden {
        display: none;
    }
    
    .form-container.show {
        display: block;
        animation: slideDown 0.3s ease-out;
    }
    
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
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
            padding: var(--spacing-md);
            border-radius: var(--radius-md);
        }
        
        .form-col {
            min-width: 100%;
        }
        
        .table thead th,
        .table tbody td {
            padding: var(--spacing-sm);
            font-size: 0.75rem;
        }
        
        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.7rem;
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
            <i class="fas fa-users-cog"></i>
            <span>إدارة المستخدمين</span>
        </h1>
    </div>
</div>

<!-- Search Section -->
<div class="section-container">
    <div class="section-header">
        <h2 class="section-title">
            <i class="fas fa-search"></i>
            <span>البحث والتصفية</span>
        </h2>
    </div>
    
    <form method="GET" action="{{ route('settings.users') }}" class="form-row">
        <div class="form-col">
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-search"></i>
                    بحث بالاسم أو اسم المستخدم
                </label>
                <input type="text" class="form-control" name="q" value="{{ $q ?? '' }}" placeholder="أدخل كلمة البحث">
            </div>
        </div>
        <div class="form-col">
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-filter"></i>
                    تصفية حسب المجموعة
                </label>
                <select name="group_id" class="form-select">
                    <option value="">جميع المجموعات</option>
                    @foreach(($groups ?? []) as $g)
                        <option value="{{ $g->GroupID }}" {{ (string)($groupId ?? '') === (string)$g->GroupID ? 'selected' : '' }}>{{ $g->GroupName }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-col">
            <div class="form-group">
                <label class="form-label">&nbsp;</label>
                <button class="btn btn-success w-100" type="submit">
                    <i class="fas fa-search"></i>
                    <span>بحث</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Add User Section -->
<div class="section-container">
    <div class="section-header">
        <h2 class="section-title">
            <i class="fas fa-users"></i>
            <span>قائمة المستخدمين</span>
        </h2>
        <button class="btn btn-primary" onclick="toggleAddUserForm()">
            <i class="fas fa-plus"></i>
            <span>إضافة مستخدم</span>
        </button>
    </div>
    
    <!-- Add User Form (Hidden by default) -->
    <div id="addUserForm" class="form-container hidden">
        <h3 class="section-title" style="margin-bottom: var(--spacing-md);">
            <i class="fas fa-user-plus"></i>
            <span>إضافة مستخدم جديد</span>
        </h3>
        
        @if(session('status'))
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                {{ session('status') }}
            </div>
        @endif
    
        @if ($errors->any())
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                <ul>
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        
        <form method="POST" action="{{ route('settings.users.store') }}">
            @csrf
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-user"></i>
                            الاسم الكامل
                        </label>
                        <input type="text" name="FullName" class="form-control" required placeholder="أدخل الاسم الكامل للمستخدم">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-at"></i>
                            اسم المستخدم
                        </label>
                        <input type="text" name="UserName" class="form-control" required placeholder="أدخل اسم المستخدم">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-lock"></i>
                            كلمة المرور
                        </label>
                        <input type="password" name="Password" class="form-control" required placeholder="أدخل كلمة المرور">
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-users"></i>
                            المجموعة
                        </label>
                        <select name="GroupID" class="form-select">
                            <option value="">اختر المجموعة</option>
                            @foreach(($groups ?? []) as $g)
                                <option value="{{ $g->GroupID }}">{{ $g->GroupName }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-toggle-on"></i>
                            الحالة
                        </label>
                        <select name="IsActive" class="form-select">
                            <option value="1">نشط</option>
                            <option value="0">غير نشط</option>
                        </select>
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-success w-100">
                            <i class="fas fa-plus"></i>
                            <span>إضافة المستخدم</span>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Users Table -->
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 5%">#</th>
                    <th style="width: 25%">الاسم الكامل</th>
                    <th style="width: 20%">اسم المستخدم</th>
                    <th style="width: 20%">المجموعة</th>
                    <th style="width: 10%" class="text-center">الحالة</th>
                    <th style="width: 20%" class="text-center">الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse(($users ?? []) as $u)
                    <tr>
                        <td><strong>{{ $u->UserID }}</strong></td>
                        <td>{{ $u->FullName }}</td>
                        <td><code>{{ $u->UserName ?? $u->Username ?? '-' }}</code></td>
                        <td><span class="badge badge-info">{{ $u->GroupName ?? '—' }}</span></td>
                        <td class="text-center">
                            @if((int)($u->IsActive ?? 0) === 1)
                                <span class="badge badge-success">نشط</span>
                            @else
                                <span class="badge badge-secondary">غير نشط</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <div class="btn-group" role="group">
                                @can('Manage_Users')
                                    @if((int)($u->IsActive ?? 0) === 1)
                                        <form method="POST" action="{{ route('settings.users.deactivate', $u->UserID) }}" style="display: inline;">
                                            @csrf
                                            <button class="btn btn-sm btn-warning" title="تعطيل المستخدم" onclick="return confirm('هل أنت متأكد من تعطيل هذا المستخدم؟');">
                                                <i class="fas fa-user-slash"></i>
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('settings.users.activate', $u->UserID) }}" style="display: inline;">
                                            @csrf
                                            <button class="btn btn-sm btn-success" title="تفعيل المستخدم" onclick="return confirm('هل أنت متأكد من تفعيل هذا المستخدم؟');">
                                                <i class="fas fa-user-check"></i>
                                            </button>
                                        </form>
                                    @endif
                                    
                                    <form method="POST" action="{{ route('settings.users.update', $u->UserID) }}" style="display: inline;">
                                        @csrf
                                        @method('PUT')
                                        <input type="hidden" name="IsActive" value="{{ (int)($u->IsActive ?? 0) }}">
                                        <input type="hidden" name="GroupID" value="{{ (int)($u->GroupID ?? 0) ?: '' }}">
                                        <input type="hidden" name="FullName" value="{{ $u->FullName }}">
                                        <button class="btn btn-sm btn-primary" title="تعديل المستخدم" onclick="return confirm('هل أنت متأكد من تعديل بيانات هذا المستخدم؟');">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    </form>
                                    
                                    <form method="POST" action="{{ route('settings.users.destroy', $u->UserID) }}" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم؟ لا يمكن التراجع عن هذا الإجراء.');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-danger" title="حذف المستخدم">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                                
                                @can('Manage_Users')
                                    <form method="POST" action="{{ route('settings.users.reset', $u->UserID) }}" style="display: inline;" onsubmit="return confirm('هل أنت متأكد من إعادة تعيين كلمة المرور لهذا المستخدم؟');">
                                        @csrf
                                        <div class="input-group input-group-sm">
                                            <input type="password" required name="new_password" class="form-control" placeholder="كلمة مرور جديدة">
                                            <button class="btn btn-sm btn-secondary" title="إعادة تعيين كلمة المرور">
                                                <i class="fas fa-key"></i>
                                            </button>
                                        </div>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty-state">
                            <i class="fas fa-users"></i>
                            <div>لا يوجد مستخدمون مسجلون</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if(isset($users))
        <div class="mt-3">{{ $users->links() }}</div>
    @endif
</div>

<script>
    function toggleAddUserForm() {
        const form = document.getElementById('addUserForm');
        form.classList.toggle('hidden');
        
        // If form is being shown, focus on the first input field
        if (!form.classList.contains('hidden')) {
            const firstInput = form.querySelector('input[name="FullName"]');
            if (firstInput) {
                firstInput.focus();
            }
        }
    }
    
    // Show toast notification if there's a success message
    document.addEventListener('DOMContentLoaded', function() {
        const successMessage = "{{ session('status') }}";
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