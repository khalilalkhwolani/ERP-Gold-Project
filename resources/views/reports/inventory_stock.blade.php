@extends('layouts.app')
@section('title', 'أرصدة المخزون الحالي')

@push('head')
<style>
    /* CSS Variables */
    :root {
        --primary: #041F28;
        --primary-dark: #0a2f3a;
        --secondary: #1a4f5a;
        --gold: #d4af37;
        --gold-dark: #b8941f;
        --gold-light: #e5c873;
        --success: #10b981;
        --warning: #f59e0b;
        --danger: #ef4444;
        --info: #3b82f6;
        --light: #f8f9fa;
        --white: #ffffff;
        --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
        --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.12);
        --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.16);
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    body {
        background-color: #f8fafc;
        font-family: 'Inter', 'Segoe UI', sans-serif;
        direction: rtl;
        color: #334155;
    }

    /* Page Header */
    .page-header {
        background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%);
        color: var(--white);
        padding: 2rem;
        border-radius: 12px;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-lg);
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
        font-size: 1.75rem;
        font-weight: 700;
        display: flex;
        align-items: center;
        position: relative;
        z-index: 1;
    }

    .page-header h1 i {
        margin-left: 1rem;
        font-size: 1.5rem;
        color: var(--gold-light);
    }

    .page-header p {
        margin: 0.5rem 0 0 0;
        opacity: 0.9;
        font-size: 0.95rem;
        position: relative;
        z-index: 1;
    }

    /* Filter Card */
    .filter-card {
        background: var(--white);
        border-radius: 12px;
        box-shadow: var(--shadow-md);
        border: none;
        margin-bottom: 2rem;
    }

    .filter-card .card-header {
        background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%);
        color: var(--white);
        border-radius: 12px 12px 0 0;
        border: none;
        padding: 1rem 1.5rem;
    }

    .filter-card .card-header h5 {
        margin: 0;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .filter-card .card-header i {
        margin-left: 0.5rem;
        color: var(--gold-light);
    }

    .filter-card .card-body {
        padding: 1.5rem;
    }

    /* Form Controls */
    .form-label {
        font-weight: 600;
        color: var(--primary);
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }

    .form-control, .form-select {
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.75rem 1rem;
        font-size: 0.9rem;
        transition: var(--transition);
        background-color: var(--white);
    }

    .form-control:focus, .form-select:focus {
        border-color: var(--warning);
        box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.1);
        outline: none;
    }

    /* Action Buttons */
    .btn-warning {
        background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%);
        border: none;
        color: var(--white);
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }

    .btn-warning:hover {
        background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
        color: var(--primary);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-warning i {
        margin-left: 0.5rem;
        color: var(--gold-light);
    }

    .btn-warning:hover i {
        color: var(--primary);
    }

    .btn-outline-warning {
        border: 2px solid var(--warning);
        color: var(--warning);
        background: transparent;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }

    .btn-outline-warning:hover {
        background: var(--warning);
        color: var(--white);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-outline-warning i {
        margin-left: 0.5rem;
    }

    /* Results Card */
    .results-card {
        background: var(--white);
        border-radius: 12px;
        box-shadow: var(--shadow-md);
        border: none;
    }

    .results-card .card-header {
        background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
        color: var(--white);
        border-radius: 12px 12px 0 0;
        border: none;
        padding: 1rem 1.5rem;
    }

    .results-card .card-header h5 {
        margin: 0;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .results-card .card-header i {
        margin-left: 0.5rem;
        color: var(--gold-light);
    }

    /* Summary Cards */
    .summary-card {
        background: var(--white);
        border-radius: 12px;
        box-shadow: var(--shadow-sm);
        border: none;
        margin-bottom: 1rem;
    }

    .summary-card .card-body {
        padding: 1.5rem;
        text-align: center;
    }

    .summary-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1rem;
        font-size: 1.5rem;
        color: var(--white);
    }

    .summary-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 0.25rem;
    }

    .summary-label {
        font-size: 0.9rem;
        color: #6b7280;
        font-weight: 500;
    }

    /* Table Styles */
    .table {
        margin-bottom: 0;
    }

    .table th {
        background-color: var(--light);
        color: var(--primary);
        font-weight: 600;
        border-bottom: 2px solid var(--primary);
        padding: 1rem;
        text-align: center;
    }

    .table td {
        padding: 0.75rem 1rem;
        vertical-align: middle;
        border-bottom: 1px solid #e2e8f0;
    }

    .table tbody tr:hover {
        background-color: rgba(245, 158, 11, 0.02);
    }

    /* Status Badges */
    .status-available {
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--success);
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    /* Totals Row */
    .totals-row {
        background-color: var(--light);
        font-weight: 700;
        font-size: 1.1rem;
    }

    .totals-row td {
        border-top: 3px solid var(--warning);
        border-bottom: 3px solid var(--warning);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .page-header {
            padding: 1rem;
        }
        
        .page-header h1 {
            font-size: 1.5rem;
        }
        
        .filter-card .card-body {
            padding: 1rem;
        }
        
        .table-responsive {
            font-size: 0.875rem;
        }
        
        .summary-card .card-body {
            padding: 1rem;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h1>
                    <i class="fas fa-boxes"></i>
                    <span>أرصدة المخزون الحالي</span>
                </h1>
                <p>جرد لحظي للبضاعة المتاحة للبيع في المخازن وقيمتها التقديرية</p>
            </div>
            <div class="d-none d-md-block">
                <i class="fas fa-warehouse" style="font-size: 3rem; opacity: 0.2; color: var(--gold-light);"></i>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card filter-card">
        <div class="card-header">
            <h5>
                <i class="fas fa-filter"></i>
                فلاتر التقرير
            </h5>
        </div>
        <div class="card-body">
            <form method="GET" id="inventoryStockForm">
                <div class="row g-3">
                    <!-- Warehouse -->
                    <div class="col-md-4">
                        <label class="form-label">المخزن</label>
                        <select name="warehouse_id" class="form-select">
                            <option value="">كل المخازن</option>
                            @foreach($warehouses ?? [] as $warehouse)
                                <option value="{{ $warehouse->id }}" {{ request('warehouse_id') == $warehouse->id ? 'selected' : '' }}>
                                    {{ $warehouse->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Product Type -->
                    <div class="col-md-4">
                        <label class="form-label">نوع المنتج</label>
                        <select name="product_type" class="form-select">
                            <option value="">كل الأنواع</option>
                            @foreach($productTypes ?? [] as $type)
                                <option value="{{ $type }}" {{ request('product_type') == $type ? 'selected' : '' }}>
                                    {{ $type }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Karat -->
                    <div class="col-md-4">
                        <label class="form-label">العيار</label>
                        <select name="karat" class="form-select">
                            <option value="">كل العيارات</option>
                            @foreach($karats ?? [] as $karat)
                                <option value="{{ $karat }}" {{ request('karat') == $karat ? 'selected' : '' }}>
                                    {{ $karat }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div class="col-12">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-search"></i>
                                عرض التقرير
                            </button>
                            <button type="button" class="btn btn-outline-warning" onclick="printReport()">
                                <i class="fas fa-print"></i>
                                طباعة
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if(request()->hasAny(['warehouse_id', 'product_type', 'karat']) || request()->has('show_all'))
    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body">
                    <div class="summary-icon" style="background: linear-gradient(135deg, var(--info), #1e40af);">
                        <i class="fas fa-cubes"></i>
                    </div>
                    <div class="summary-value">{{ $summary['total_items'] ?? 0 }}</div>
                    <div class="summary-label">إجمالي القطع</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body">
                    <div class="summary-icon" style="background: linear-gradient(135deg, var(--warning), #d97706);">
                        <i class="fas fa-weight"></i>
                    </div>
                    <div class="summary-value">{{ number_format($summary['total_weight'] ?? 0, 3) }}</div>
                    <div class="summary-label">إجمالي الوزن (جم)</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body">
                    <div class="summary-icon" style="background: linear-gradient(135deg, var(--success), #059669);">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="summary-value">{{ number_format($summary['total_cost'] ?? 0, 2) }}</div>
                    <div class="summary-label">إجمالي التكلفة</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card summary-card">
                <div class="card-body">
                    <div class="summary-icon" style="background: linear-gradient(135deg, var(--primary), var(--primary-dark));">
                        <i class="fas fa-warehouse"></i>
                    </div>
                    <div class="summary-value">{{ $summary['warehouses_count'] ?? 0 }}</div>
                    <div class="summary-label">عدد المخازن</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Results Card -->
    <div class="card results-card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5>
                    <i class="fas fa-table"></i>
                    تفاصيل المخزون المتاح
                </h5>
                <div class="text-end">
                    <small class="opacity-75">تاريخ التقرير: {{ date('Y/m/d H:i') }}</small>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">رقم القطعة</th>
                            <th>اسم المنتج</th>
                            <th>المخزن</th>
                            <th>العيار</th>
                            <th class="text-end">الوزن الصافي</th>
                            <th class="text-end">تكلفة الشراء</th>
                            <th class="text-center pe-4">الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items ?? [] as $item)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold">{{ $item->barcode }}</div>
                                    <div class="small text-muted">{{ $item->item_id }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $item->product_name }}</div>
                                    <div class="small text-muted">{{ $item->product_type }}</div>
                                </td>
                                <td>{{ $item->warehouse_name }}</td>
                                <td>
                                    <span class="badge bg-warning text-dark">{{ $item->karat }}</span>
                                </td>
                                <td class="text-end">
                                    <span class="fw-bold">{{ number_format($item->net_weight, 3) }}</span>
                                    <small class="text-muted d-block">جم</small>
                                </td>
                                <td class="text-end">
                                    <span class="fw-bold text-success">{{ number_format($item->cost_price, 2) }}</span>
                                    <small class="text-muted d-block">ريال</small>
                                </td>
                                <td class="text-center pe-4">
                                    <span class="status-available">متاح</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fs-1 d-block mb-3"></i>
                                    لا توجد قطع متاحة بالمعايير المحددة
                                </td>
                            </tr>
                        @endforelse

                        @if(count($items ?? []) > 0)
                        <tr class="totals-row">
                            <td colspan="4" class="ps-4 fw-bold">الإجمالي</td>
                            <td class="text-end fw-bold">{{ number_format($summary['total_weight'] ?? 0, 3) }} جم</td>
                            <td class="text-end fw-bold">{{ number_format($summary['total_cost'] ?? 0, 2) }} ريال</td>
                            <td class="text-center pe-4 fw-bold">{{ $summary['total_items'] ?? 0 }} قطعة</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <script>
    function printReport() {
        const form = document.getElementById('inventoryStockForm');
        const formData = new FormData(form);

        const params = new URLSearchParams();
        for (let [key, value] of formData.entries()) {
            if (value) params.append(key, value);
        }
        params.append('print', '1');

        const printUrl = `${window.location.pathname}?${params.toString()}`;
        window.open(printUrl, '_blank', 'width=800,height=600');
    }
    </script>

@endsection
