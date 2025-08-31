@extends('layouts.app')
@section('title','المستخدمون والصلاحيات')
@push('head')
<style>
    /* تعريف الألوان المتسقة */
    :root {
        --gold-1: #d4af37;
        --gold-2: #b8941f;
        --gold-3: #997515;
        --gold-light: #f0d78c;
        --gold-pale: #fef3c7;
        --ink: #0f172a;
        --bg: #0a0e1a;
        --card: #0f1729;
        --text: #e5e7eb;
        --text-secondary: #94a3b8;
        --muted: #6b7280;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
    }

    /* تحسينات عامة */
    body {
        background-color: var(--bg);
        color: var(--text);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* تحسين رأس الصفحة */
    .page-header {
        background: linear-gradient(135deg, var(--gold-1), var(--gold-3));
        color: var(--ink);
        padding: 20px;
        border-radius: 12px;
        box-shadow: 0 8px 20px rgba(212, 175, 55, 0.25);
        margin-bottom: 20px;
        transition: all 0.3s ease;
        border: 1px solid rgba(212, 175, 55, 0.2);
    }

    .page-header:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 25px rgba(212, 175, 55, 0.35);
    }

    .page-header h1 {
        margin: 0;
        font-size: 24px;
        font-weight: 700;
        display: flex;
        align-items: center;
        text-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }

    .page-header h1 i {
        margin-left: 10px;
        font-size: 20px;
    }

    /* تحسين البطاقات */
    .card {
        background: var(--card);
        border: 1px solid rgba(212, 175, 55, 0.25);
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        transition: all 0.3s ease;
        margin-bottom: 20px;
    }

    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.25);
        border-color: rgba(212, 175, 55, 0.4);
    }

    .card-body {
        padding: 20px;
        color: var(--text);
    }

    /* تحسين النماذج */
    .form-label {
        color: var(--text);
        font-weight: 600;
        margin-bottom: 8px;
        font-size: 14px;
    }

    .form-control, .form-select {
        background-color: rgba(15, 23, 41, 0.7);
        border: 1px solid rgba(212, 175, 55, 0.3);
        color: var(--text);
        border-radius: 8px;
        padding: 10px 12px;
        transition: all 0.3s ease;
    }

    .form-control:focus, .form-select:focus {
        background-color: rgba(15, 23, 41, 0.9);
        border-color: var(--gold-1);
        color: var(--text);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
    }

    .form-control::placeholder {
        color: var(--muted);
    }

    /* تحسين الأزرار */
    .btn {
        border: none;
        border-radius: 8px;
        padding: 10px 20px;
        font-weight: 600;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-success {
        background: linear-gradient(135deg, var(--success), #059669);
        color: white;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
    }

    .btn-success:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
    }

    /* تحسين التنبيهات */
    .alert {
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 16px;
        border: none;
    }

    .alert-success {
        background-color: rgba(16, 185, 129, 0.15);
        color: var(--success);
        border: 1px solid rgba(16, 185, 129, 0.3);
    }

    .alert-danger {
        background-color: rgba(239, 68, 68, 0.15);
        color: var(--danger);
        border: 1px solid rgba(239, 68, 68, 0.3);
    }

    .alert ul {
        margin: 0;
        padding-right: 20px;
    }

    /* تحسين النصوص */
    .text-muted {
        color: var(--text-secondary) !important;
    }

    /* تحسين الكود */
    code {
        background-color: rgba(15, 23, 41, 0.7);
        color: var(--gold-light);
        padding: 2px 6px;
        border-radius: 4px;
        font-family: 'Courier New', monospace;
        font-size: 13px;
        border: 1px solid rgba(212, 175, 55, 0.2);
    }

    /* تحسين العناوين */
    h5 {
        color: var(--gold-1);
        font-weight: 700;
        margin-bottom: 16px;
        font-size: 18px;
    }

    /* تحسين الصفحة التعريفية */
    .info-box {
        background: var(--card);
        border: 1px solid rgba(212, 175, 55, 0.25);
        border-radius: 12px;
        padding: 16px;
        color: var(--text);
        margin-bottom: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }

    .info-box p {
        margin: 0;
        line-height: 1.6;
    }

    /* تحسينات إضافية */
    .mt-3 {
        margin-top: 1rem !important;
    }

    .mb-3 {
        margin-bottom: 1rem !important;
    }

    .mb-0 {
        margin-bottom: 0 !important;
    }

    .g-2 {
        gap: 0.5rem;
    }

    /* تأثيرات حركية */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .fade-in {
        animation: fadeIn 0.5s ease forwards;
    }

    /* إصلاح الملصقات (Badges) */
    .badge {
        display: inline-block;
        padding: 0.35em 0.65em;
        font-size: 0.75em;
        font-weight: 700;
        line-height: 1;
        color: #fff;
        text-align: center;
        white-space: nowrap;
        vertical-align: baseline;
        border-radius: 0.375rem;
        min-width: 60px;
    }

    .badge.bg-info {
        background-color: #0dcaf0 !important;
        color: #000 !important;
    }

    .badge.bg-success {
        background-color: var(--success) !important;
        color: #fff !important;
    }

    .badge.bg-secondary {
        background-color: #6c757d !important;
        color: #fff !important;
    }

    .badge.bg-warning {
        background-color: var(--warning) !important;
        color: #000 !important;
    }

    .badge.bg-danger {
        background-color: var(--danger) !important;
        color: #fff !important;
    }

    .badge.bg-primary {
        background-color: #0d6efd !important;
        color: #fff !important;
    }

    /* تحسين الجدول */
    .table-dark {
        --bs-table-bg: var(--card);
        --bs-table-striped-bg: rgba(212, 175, 55, 0.05);
        --bs-table-border-color: rgba(212, 175, 55, 0.2);
        color: var(--text);
    }

    .table-dark th {
        background-color: rgba(212, 175, 55, 0.1);
        color: var(--gold-1);
        font-weight: 700;
        border-color: rgba(212, 175, 55, 0.3);
    }

    .table-dark td {
        border-color: rgba(212, 175, 55, 0.15);
    }
</style>
@endpush
@section('content')
<div class="container">
    <!-- رأس الصفحة -->
    <div class="page-header fade-in">
        <h1>
            <i class="fas fa-users-cog"></i>
            المستخدمون والصلاحيات
        </h1>
    </div>

    <!-- الصفحة التعريفية + بحث -->
    <div class="info-box fade-in" style="animation-delay: 0.1s">
        <form method="GET" action="{{ route('settings.users') }}" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label">بحث</label>
                <input type="text" class="form-control" name="q" value="{{ $q ?? '' }}" placeholder="ابحث بالاسم أو اسم المستخدم">
            </div>
            <div class="col-md-4">
                <label class="form-label">تصفية حسب المجموعة</label>
                <select name="group_id" class="form-select">
                    <option value="">الكل</option>
                    @foreach(($groups ?? []) as $g)
                        <option value="{{ $g->GroupID }}" {{ (string)($groupId ?? '') === (string)$g->GroupID ? 'selected' : '' }}>{{ $g->GroupName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-success w-100" type="submit"><i class="fas fa-search"></i> بحث</button>
            </div>
        </form>
    </div>

    <!-- نموذج إضافة مستخدم -->
    <div class="card fade-in" style="animation-delay: 0.15s">
        <div class="card-body">
            @if(session('status'))
                <div class="alert alert-success">
                    <i class="fas fa-check-circle" style="margin-left: 8px;"></i>
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle" style="margin-left: 8px;"></i>
                    <ul class="mb-0">
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <h5><i class="fas fa-user-plus" style="margin-left: 8px;"></i> إضافة مستخدم للنظام</h5>
            <form method="POST" action="{{ route('settings.users.store') }}">
                @csrf
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label">
                            <i class="fas fa-user" style="margin-left: 5px;"></i>
                            الاسم الكامل
                        </label>
                        <input type="text" name="FullName" class="form-control" required placeholder="أدخل الاسم الكامل">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">
                            <i class="fas fa-at" style="margin-left: 5px;"></i>
                            اسم المستخدم
                        </label>
                        <input type="text" name="UserName" class="form-control" required placeholder="أدخل اسم المستخدم">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">
                            <i class="fas fa-toggle-on" style="margin-left: 5px;"></i>
                            الحالة
                        </label>
                        <select name="IsActive" class="form-select">
                            <option value="1">فعّال</option>
                            <option value="0">غير فعّال</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">
                            <i class="fas fa-lock" style="margin-left: 5px;"></i>
                            كلمة المرور
                        </label>
                        <input type="password" name="Password" class="form-control" required placeholder="أدخل كلمة المرور">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">
                            <i class="fas fa-users" style="margin-left: 5px;"></i>
                            المجموعة
                        </label>
                        <select name="GroupID" class="form-select">
                            <option value="">— بدون مجموعة —</option>
                            @foreach(($groups ?? []) as $g)
                                <option value="{{ $g->GroupID }}">{{ $g->GroupName }} (ID: {{ $g->GroupID }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-plus"></i>
                            إضافة المستخدم
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- قائمة المستخدمين -->
    <div class="card fade-in" style="animation-delay: 0.25s">
        <div class="card-body">
            <h5><i class="fas fa-users" style="margin-left: 8px;"></i> المستخدمون</h5>
            <div class="table-responsive">
                <table class="table table-dark table-striped align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>الاسم الكامل</th>
                            <th>اسم المستخدم</th>
                            <th>المجموعة</th>
                            <th class="text-center">الحالة</th>
                            <th class="text-center">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(($users ?? []) as $u)
                            <tr>
                                <td>{{ $u->UserID }}</td>
                                <td>{{ $u->FullName }}</td>
                                <td><code>{{ $u->UserName ?? $u->Username ?? '-' }}</code></td>
                                <td><span class="badge bg-info">{{ $u->GroupName ?? '—' }}</span></td>
                                <td class="text-center">
                                    @if((int)($u->IsActive ?? 0) === 1)
                                        <span class="badge bg-success">فعّال</span>
                                    @else
                                        <span class="badge bg-secondary">غير فعّال</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex g-2">
                                        @can('Manage_Users')
                                            @if((int)($u->IsActive ?? 0) === 1)
                                                <form method="POST" action="{{ route('settings.users.deactivate', $u->UserID) }}" class="me-1">
                                                    @csrf
                                                    <button class="btn btn-sm btn-warning" onclick="return confirm('تعطيل المستخدم؟')">
                                                        <i class="fas fa-user-slash"></i> تعطيل
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('settings.users.activate', $u->UserID) }}" class="me-1">
                                                    @csrf
                                                    <button class="btn btn-sm btn-success" onclick="return confirm('تفعيل المستخدم؟')">
                                                        <i class="fas fa-user-check"></i> تفعيل
                                                    </button>
                                                </form>
                                            @endif

                                            <!-- تعديل بيانات أساسية -->
                                            <form method="POST" action="{{ route('settings.users.update', $u->UserID) }}" class="me-1">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="IsActive" value="{{ (int)($u->IsActive ?? 0) }}">
                                                <input type="hidden" name="GroupID" value="{{ (int)($u->GroupID ?? 0) ?: '' }}">
                                                <input type="hidden" name="FullName" value="{{ $u->FullName }}">
                                                <button class="btn btn-sm btn-primary" onclick="return confirm('تعديل المستخدم (سيتم حفظ الاسم/المجموعة/الحالة الحالية)؟')">
                                                    <i class="fas fa-edit"></i> تعديل
                                                </button>
                                            </form>

                                            <!-- حذف -->
                                            <form method="POST" action="{{ route('settings.users.destroy', $u->UserID) }}" onsubmit="return confirm('حذف المستخدم نهائيًا؟');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-danger">
                                                    <i class="fas fa-trash"></i> حذف
                                                </button>
                                            </form>
                                        @endcan

                                        <!-- إعادة تعيين كلمة المرور -->
                                        @can('Manage_Users')
                                        <form method="POST" action="{{ route('settings.users.reset', $u->UserID) }}" onsubmit="return confirm('تحديث كلمة المرور للمستخدم؟');">
                                            @csrf
                                            <div class="input-group input-group-sm">
                                                <input type="password" required name="new_password" class="form-control" placeholder="كلمة مرور جديدة">
                                                <button class="btn btn-sm btn-secondary">
                                                    <i class="fas fa-key"></i> تحديث
                                                </button>
                                            </div>
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">لا يوجد مستخدمون</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(isset($users))
                <div class="mt-3">{{ $users->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection