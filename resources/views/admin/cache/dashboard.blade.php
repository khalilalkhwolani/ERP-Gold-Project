@extends('layouts.app')
@section('title', 'إدارة الكاش')

@push('head')
<style>
    .cache-card {
        background: #fff;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }
    .cache-status {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .cache-status.cached {
        background: rgba(40, 167, 69, 0.1);
        color: #28a745;
    }
    .cache-status.not-cached {
        background: rgba(220, 53, 69, 0.1);
        color: #dc3545;
    }
    .cache-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    .cache-btn {
        padding: 8px 16px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }
    .cache-btn.primary {
        background: #007bff;
        color: white;
    }
    .cache-btn.success {
        background: #28a745;
        color: white;
    }
    .cache-btn.warning {
        background: #ffc107;
        color: #212529;
    }
    .cache-btn.danger {
        background: #dc3545;
        color: white;
    }
    .cache-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    }
    .stats-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    .stats-table th,
    .stats-table td {
        padding: 12px;
        text-align: right;
        border-bottom: 1px solid #dee2e6;
    }
    .stats-table th {
        background: #f8f9fa;
        font-weight: 600;
    }
    .loading {
        display: none;
        color: #6c757d;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-memory me-2"></i>إدارة الكاش</h2>
                <div class="cache-actions">
                    <button class="cache-btn success" onclick="warmUpCache()">
                        <i class="fas fa-fire me-1"></i>تسخين الكاش
                    </button>
                    <button class="cache-btn warning" onclick="refreshStats()">
                        <i class="fas fa-sync me-1"></i>تحديث الإحصائيات
                    </button>
                    <button class="cache-btn danger" onclick="clearAllCache()">
                        <i class="fas fa-trash me-1"></i>مسح جميع الكاش
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="cache-card">
                <h4><i class="fas fa-chart-bar me-2"></i>إحصائيات الكاش</h4>
                <div class="loading" id="statsLoading">
                    <i class="fas fa-spinner fa-spin me-2"></i>جاري التحديث...
                </div>
                <table class="stats-table" id="statsTable">
                    <thead>
                        <tr>
                            <th>نوع البيانات</th>
                            <th>الحالة</th>
                            <th>الحجم</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody id="statsTableBody">
                        @foreach($stats as $name => $data)
                        <tr data-cache="{{ $name }}">
                            <td>{{ 
                                match($name) {
                                    'accounts_tree' => 'شجرة الحسابات',
                                    'accounts_suppliers' => 'الموردين',
                                    'accounts_customers' => 'العملاء',
                                    'accounts_cashbanks' => 'الصناديق والبنوك',
                                    'accounts_all_active' => 'جميع الحسابات النشطة',
                                    'products_active' => 'المنتجات النشطة',
                                    'currencies_all' => 'العملات',
                                    'warehouses_all' => 'المخازن',
                                    'categories_all' => 'الفئات',
                                    default => $name
                                }
                            }}</td>
                            <td>
                                <span class="cache-status {{ $data['exists'] ? 'cached' : 'not-cached' }}">
                                    <i class="fas {{ $data['exists'] ? 'fa-check-circle' : 'fa-times-circle' }}"></i>
                                    {{ $data['exists'] ? 'مخزن' : 'غير مخزن' }}
                                </span>
                            </td>
                            <td>{{ number_format($data['size']) }} بايت</td>
                            <td>
                                <button class="cache-btn primary btn-sm" onclick="clearSpecificCache('{{ $name }}')">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-md-4">
            <div class="cache-card">
                <h4><i class="fas fa-search me-2"></i>البحث في الكاش</h4>
                <div class="mb-3">
                    <select class="form-select mb-2" id="searchType">
                        <option value="accounts">الحسابات</option>
                        <option value="products">المنتجات</option>
                    </select>
                    <input type="text" class="form-control" id="searchQuery" placeholder="ابحث...">
                </div>
                <button class="cache-btn primary w-100" onclick="searchCache()">
                    <i class="fas fa-search me-1"></i>بحث
                </button>
                <div id="searchResults" class="mt-3"></div>
            </div>

            <div class="cache-card">
                <h4><i class="fas fa-info-circle me-2"></i>معلومات النظام</h4>
                <ul class="list-unstyled">
                    <li><strong>نوع الكاش:</strong> {{ config('cache.default') }}</li>
                    <li><strong>البيئة:</strong> {{ app()->environment() }}</li>
                    <li><strong>الوقت الحالي:</strong> {{ now()->format('Y-m-d H:i:s') }}</li>
                </ul>
            </div>
        </div>
    </div>
</div>


@endsection

@push('scripts')
<script>
// تسخين الكاش
function warmUpCache() {
    showLoading(true);
    fetch('/admin/cache/warm-up', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        showToast(data.message, data.success ? 'success' : 'error');
        if (data.success) {
            refreshStats();
        }
    })
    .catch(error => {
        showToast('حدث خطأ أثناء تسخين الكاش', 'error');
        console.error('Error:', error);
    })
    .finally(() => {
        showLoading(false);
    });
}

// مسح جميع الكاش
function clearAllCache() {
    if (!confirm('هل أنت متأكد من مسح جميع الكاش؟')) return;
    
    showLoading(true);
    fetch('/admin/cache/clear', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ type: 'all' })
    })
    .then(response => response.json())
    .then(data => {
        showToast(data.message, data.success ? 'success' : 'error');
        if (data.success) {
            refreshStats();
        }
    })
    .catch(error => {
        showToast('حدث خطأ أثناء مسح الكاش', 'error');
        console.error('Error:', error);
    })
    .finally(() => {
        showLoading(false);
    });
}

// مسح كاش محدد
function clearSpecificCache(type) {
    showLoading(true);
    fetch('/admin/cache/clear', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ type: type })
    })
    .then(response => response.json())
    .then(data => {
        showToast(data.message, data.success ? 'success' : 'error');
        if (data.success) {
            refreshStats();
        }
    })
    .catch(error => {
        showToast('حدث خطأ أثناء مسح الكاش', 'error');
        console.error('Error:', error);
    })
    .finally(() => {
        showLoading(false);
    });
}

// تحديث الإحصائيات
function refreshStats() {
    document.getElementById('statsLoading').style.display = 'block';
    
    fetch('/admin/cache/stats')
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateStatsTable(data.data);
        }
    })
    .catch(error => {
        console.error('Error:', error);
    })
    .finally(() => {
        document.getElementById('statsLoading').style.display = 'none';
    });
}

// تحديث جدول الإحصائيات
function updateStatsTable(stats) {
    const tbody = document.getElementById('statsTableBody');
    tbody.innerHTML = '';
    
    Object.entries(stats).forEach(([name, data]) => {
        const row = document.createElement('tr');
        row.setAttribute('data-cache', name);
        row.innerHTML = `
            <td>${getCacheDisplayName(name)}</td>
            <td>
                <span class="cache-status ${data.exists ? 'cached' : 'not-cached'}">
                    <i class="fas ${data.exists ? 'fa-check-circle' : 'fa-times-circle'}"></i>
                    ${data.exists ? 'مخزن' : 'غير مخزن'}
                </span>
            </td>
            <td>${new Intl.NumberFormat().format(data.size)} بايت</td>
            <td>
                <button class="cache-btn primary btn-sm" onclick="clearSpecificCache('${name}')">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
}

// البحث في الكاش
function searchCache() {
    const query = document.getElementById('searchQuery').value.trim();
    const type = document.getElementById('searchType').value;
    
    if (!query) {
        showToast('يجب إدخال نص للبحث', 'warning');
        return;
    }
    
    fetch(`/admin/cache/search?q=${encodeURIComponent(query)}&type=${type}`)
    .then(response => response.json())
    .then(data => {
        displaySearchResults(data.data || []);
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('حدث خطأ أثناء البحث', 'error');
    });
}

// عرض نتائج البحث
function displaySearchResults(results) {
    const container = document.getElementById('searchResults');
    
    if (results.length === 0) {
        container.innerHTML = '<p class="text-muted">لا توجد نتائج</p>';
        return;
    }
    
    let html = '<h6>النتائج:</h6><ul class="list-group list-group-flush">';
    results.forEach(item => {
        html += `<li class="list-group-item px-0">${item.AccountName || item.ProductName || item.name}</li>`;
    });
    html += '</ul>';
    
    container.innerHTML = html;
}

// عرض التحميل
function showLoading(show) {
    const buttons = document.querySelectorAll('.cache-btn');
    buttons.forEach(btn => {
        btn.disabled = show;
        if (show) {
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>جاري المعالجة...';
        }
    });
    
    if (!show) {
        location.reload(); // إعادة تحميل الصفحة لاستعادة النصوص الأصلية
    }
}

// عرض الإشعارات
function showToast(message, type = 'info') {
    // استخدام نظام التنبيهات الموحد
    if (window.notifications) {
        return window.notifications.show(message, type, 3000);
    }

    // fallback للتوافق مع النظام القديم
    console.warn('نظام التنبيهات الموحد غير متاح، استخدام النظام القديم');

    // إنشاء toast مؤقت
    const toastContainer = document.getElementById('toast-container');
    if (!toastContainer) {
        console.error('حاوي التنبيهات غير موجود');
        return;
    }

    const toastId = 'temp-toast-' + Date.now();
    const toastHtml = `
        <div id="${toastId}" class="toast align-items-center text-white bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'info'} border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="fas fa-memory me-2"></i>
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `;

    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    const toastElement = document.getElementById(toastId);
    const bsToast = new bootstrap.Toast(toastElement, { autohide: true, delay: 3000 });
    bsToast.show();
}

// الحصول على اسم الكاش للعرض
function getCacheDisplayName(name) {
    const names = {
        'accounts_tree': 'شجرة الحسابات',
        'accounts_suppliers': 'الموردين',
        'accounts_customers': 'العملاء',
        'accounts_cashbanks': 'الصناديق والبنوك',
        'accounts_all_active': 'جميع الحسابات النشطة',
        'products_active': 'المنتجات النشطة',
        'currencies_all': 'العملات',
        'warehouses_all': 'المخازن',
        'categories_all': 'الفئات'
    };
    return names[name] || name;
}

// البحث عند الضغط على Enter
document.getElementById('searchQuery').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        searchCache();
    }
});
</script>
@endpush

@php
function getCacheDisplayName($name) {
    $names = [
        'accounts_tree' => 'شجرة الحسابات',
        'accounts_suppliers' => 'الموردين',
        'accounts_customers' => 'العملاء',
        'accounts_cashbanks' => 'الصناديق والبنوك',
        'accounts_all_active' => 'جميع الحسابات النشطة',
        'products_active' => 'المنتجات النشطة',
        'currencies_all' => 'العملات',
        'warehouses_all' => 'المخازن',
        'categories_all' => 'الفئات'
    ];
    return $names[$name] ?? $name;
}
@endphp