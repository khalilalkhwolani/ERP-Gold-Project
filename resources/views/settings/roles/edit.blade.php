@extends('layouts.app')
@section('title','تعديل صلاحيات المجموعة')

@push('head')
<style>
    /* تخطيط أبيض رسمي ومركّز */
    .page-header {background:#fff;color:#111827;padding:16px 18px;border-radius:12px;margin:0 auto 14px;border:1px solid #e5e7eb;max-width:980px}
    .card {background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:16px;color:#111827;max-width:980px;margin:0 auto}
    .section-card{background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:12px;margin-bottom:10px}
    .section-title{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;padding:6px 10px;border-radius:8px;background:#f9fafb;border:1px solid #e5e7eb}
    .perm-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:10px}
    .perm-item{background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:10px;transition:.15s}
    .perm-item:hover{background:#f3f4f6;border-color:#d1d5db}
    .btn-primary{background:#111827;border-color:#111827}
    /* Grid of sections: 3 columns on large screens, 1 on small */
    .section-grid{display:grid;grid-template-columns:repeat(1,minmax(0,1fr));gap:12px}
    @media (min-width: 992px){.section-grid{grid-template-columns:repeat(3,1fr)}}
    .toggle-btn{display:flex;align-items:center;gap:6px;background:transparent;border:0;color:#111827;cursor:pointer;padding:0}
    .chev{transition:transform .2s ease}
    .section-card.collapsed .perm-grid{display:none}
    .section-card.collapsed .chev{transform:rotate(-90deg)}
</style>
@endpush

@section('content')
<div class="page-header">
    <h1 style="margin:0"><i class="fas fa-user-shield" style="margin-left:8px"></i> تعديل صلاحيات مجموعة: {{ $role->GroupName }}</h1>
</div>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul style="margin:0; padding-right:18px">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card">
    <form method="POST" action="{{ route('settings.roles.update', $role) }}">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label class="form-label">اسم المجموعة</label>
            <input type="text" name="name" class="form-control" value="{{ old('name', $role->GroupName) }}" required>
        </div>

        <div class="mb-2" style="max-width:980px;margin:0 auto 8px;display:flex;gap:8px;align-items:center;justify-content:space-between;flex-wrap:wrap">
            <strong>الصلاحيات المتاحة (مرتبة حسب الأقسام)</strong>
            <div style="display:flex;gap:8px;align-items:center">
                <input type="text" id="perm-search" class="form-control" placeholder="بحث عن صلاحية..." style="max-width:260px" autocomplete="off">
                <small class="text-muted">اكتب جزء من الاسم للتصفية</small>
            </div>
        </div>

        @php
            // خريطة الأقسام إلى صلاحياتها (حسب أسماء الصلاحيات)
            $groupMap = [
                'لوحة التحكم'   => ['View_Dashboard'],
                'المبيعات'      => ['Access_Transactions','Create_Sale_Invoice','Create_Purchase_Invoice','Transactions_Create','Transactions_Delete'],
                'المدفوعات'     => ['Receive_Payments','Payments_Create','Payments_Delete'],
                'المخزون'       => ['Manage_Products','Manage_Inventory','Inventory_Create','Inventory_Edit','Inventory_Delete'],
                'الحسابات'      => ['Manage_Accounts','Accounts_Create','Accounts_Edit','Accounts_Delete'],
                'التقارير'      => ['View_Financial_Reports','View_Income_Statement','View_Trial_Balance','View_Accounts_Summary','View_Account_Statement','View_Inventory_Stock','View_Inventory_Movement','View_Sales_Report','View_Sales_By_Product','View_Sales_By_Customer','View_Sales_Profit'],
                'الإعدادات'     => ['Manage_Users','Manage_Settings','Users_Create','Users_Edit','Users_Delete','Roles_Create','Roles_Edit','Roles_Delete','Currencies_Create','Currencies_Edit','Currencies_Delete','Categories_Create','Categories_Edit','Categories_Delete'],
            ];

            // بناء فهرس سريع: اسم الصلاحية => السجل
            $byName = collect($permissions)->keyBy('PermissionName');

            // تجميع الصلاحيات الموجودة فعلياً لكل قسم
            $grouped = [];
            $usedIds = [];
            foreach ($groupMap as $group => $keys) {
                $items = [];
                foreach ($keys as $k) {
                    if (isset($byName[$k])) {
                        $items[] = $byName[$k];
                        $usedIds[] = $byName[$k]->PermissionID;
                    }
                }
                if ($items) $grouped[$group] = $items;
            }
            // أي صلاحيات لم تُصنَّف توضع في "أخرى"
            $hiddenLegacy = ['Create_Any','Edit_Any','Delete_Any'];
            $others = collect($permissions)
                ->filter(fn($p) => !in_array($p->PermissionID, $usedIds))
                ->filter(fn($p) => !in_array($p->PermissionName, $hiddenLegacy))
                ->values();
            if ($others->count()) {
                $grouped['أخرى'] = $others;
            }
        @endphp

        <div class="section-grid">
            @foreach($grouped as $groupLabel => $perms)
                @php $groupKey = str_replace(' ', '_', $groupLabel); @endphp
                <div class="section-card collapsed" data-card="{{ $groupKey }}">
                    <div class="section-title">
                        <button type="button" class="toggle-btn" data-collapse="{{ $groupKey }}">
                            <i class="fas fa-chevron-down chev"></i>
                            <span class="fw-bold">{{ $groupLabel }}</span>
                        </button>
                        <label class="mb-0" style="font-weight:600; font-size:14px">
                            <input type="checkbox" data-group-toggle="{{ $groupKey }}"> تحديد/إلغاء الكل
                        </label>
                    </div>
                    <div class="perm-grid">
                        @foreach($perms as $perm)
                            <label class="perm-item">
                                <input class="perm-child perm-{{ $groupKey }}" type="checkbox" name="permissions[]" value="{{ $perm->PermissionID }}" {{ in_array($perm->PermissionID, $assigned) ? 'checked' : '' }}>
                                <strong style="margin-right:6px">{{ $perm->label_ar }}</strong>
                                <div class="text-muted" style="font-size:12px;margin-top:4px">{{ $perm->Description ?: $perm->PermissionName }}</div>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                // ربط محولات المجموعات
                document.querySelectorAll('[data-group-toggle]').forEach(function(parent) {
                    var group = parent.getAttribute('data-group-toggle');
                    var card = document.querySelector('[data-card="' + group + '"]');
                    var children = document.querySelectorAll('.perm-' + group);

                    function syncParent() {
                        var total = children.length;
                        var checked = Array.from(children).filter(c => c.checked).length;
                        parent.indeterminate = checked > 0 && checked < total;
                        parent.checked = checked === total && total > 0;
                    }

                    parent.addEventListener('change', function() {
                        children.forEach(function(ch) { ch.checked = parent.checked; });
                    });

                    children.forEach(function(ch) {
                        ch.addEventListener('change', syncParent);
                    });

                    syncParent();
                });

                // طي/فتح الأقسام
                document.querySelectorAll('[data-collapse]').forEach(function(btn){
                    var group = btn.getAttribute('data-collapse');
                    var card = btn.closest('.section-card');
                    btn.addEventListener('click', function(){
                        card.classList.toggle('collapsed');
                    });
                });

                // بحث وتصفية الصلاحيات حسب النص المدخل
                var searchInput = document.getElementById('perm-search');
                if (searchInput) {
                    searchInput.addEventListener('input', function() {
                        var q = this.value.trim().toLowerCase();
                        document.querySelectorAll('.section-card').forEach(function(card){
                            var anyVisible = false;
                            card.querySelectorAll('.perm-item').forEach(function(item){
                                var text = item.textContent.toLowerCase();
                                var match = q === '' || text.indexOf(q) !== -1;
                                item.style.display = match ? '' : 'none';
                                if (match) anyVisible = true;
                            });
                            // إظهار القسم إذا فيه نتائج، وإخفاؤه إن لم يوجد
                            card.style.display = anyVisible ? '' : 'none';
                            // عند وجود بحث، افتح الأقسام تلقائيًا لعرض النتائج
                            if (q !== '' && anyVisible) {
                                card.classList.remove('collapsed');
                            }
                        });
                    });
                }
            });
        </script>
        @endpush

        <div class="d-flex gap-2" style="margin-top:16px">
            <a href="{{ route('settings.roles.index') }}" class="btn btn-secondary">رجوع</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> حفظ التغييرات</button>
        </div>
    </form>
</div>
@endsection