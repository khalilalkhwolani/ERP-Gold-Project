@extends('layouts.app')
@section('title', 'حركة المخزون المفصل')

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
        background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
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
        background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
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
        border-color: var(--success);
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        outline: none;
    }

    /* Action Buttons */
    .btn-success {
        background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
        border: none;
        color: var(--white);
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }

    .btn-success:hover {
        background: linear-gradient(135deg, var(--gold) 0%, var(--gold-dark) 100%);
        color: var(--primary);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-success i {
        margin-left: 0.5rem;
        color: var(--gold-light);
    }

    .btn-success:hover i {
        color: var(--primary);
    }

    .btn-outline-success {
        border: 2px solid var(--success);
        color: var(--success);
        background: transparent;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }

    .btn-outline-success:hover {
        background: var(--success);
        color: var(--white);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-outline-success i {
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
        background: linear-gradient(135deg, var(--info) 0%, #1e40af 100%);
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
        background-color: rgba(16, 185, 129, 0.02);
    }

    /* Status Badges */
    .status-purchased {
        background-color: rgba(16, 185, 129, 0.1);
        color: var(--success);
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .status-sold {
        background-color: rgba(239, 68, 68, 0.1);
        color: var(--danger);
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .status-available {
        background-color: rgba(245, 158, 11, 0.1);
        color: var(--warning);
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    /* Transaction Links */
    .transaction-link {
        color: var(--info);
        text-decoration: none;
        font-weight: 600;
    }

    .transaction-link:hover {
        color: var(--primary);
        text-decoration: underline;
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
                    <i class="fas fa-history"></i>
                    <span>حركة المخزون المفصل</span>
                </h1>
                <p>تتبع دورة حياة الأصناف من لحظة الشراء إلى لحظة البيع - مثالي للرقابة والتدقيق</p>
            </div>
            <div class="d-none d-md-block">
                <i class="fas fa-exchange-alt" style="font-size: 3rem; opacity: 0.2; color: var(--gold-light);"></i>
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
            <form method="GET" id="inventoryMovementForm">
                <div class="row g-3">
                    <!-- Barcode -->
                    <div class="col-md-4">
                        <label class="form-label">رقم القطعة (الباركود)</label>
                        <input type="text" name="barcode" class="form-control" 
                               value="{{ request('barcode') }}" placeholder="ادخل رقم القطعة للبحث">
                    </div>

                    <!-- Product -->
                    <div class="col-md-4">
                        <label class="form-label">المنتج</label>
                        <select name="product_id" class="form-select">
                            <option value="">كل المنتجات</option>
                            @foreach($products ?? [] as $product)
                                <option value="{{ $product->id }}" {{ request('product_id') == $product->id ? 'selected' : '' }}>
                                    {{ $product->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Date From -->
                    <div class="col-md-2">
                        <label class="form-label">من تاريخ</label>
                        <input type="date" name="from_date" class="form-control" 
                               value="{{ request('from_date', date('Y-m-01')) }}">
                    </div>

                    <!-- Date To -->
                    <div class="col-md-2">
                        <label class="form-label">إلى تاريخ</label>
                        <input type="date" name="to_date" class="form-control" 
                               value="{{ request('to_date', date('Y-m-d')) }}">
                    </div>

                    <!-- Action Buttons -->
                    <div class="col-12">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-search"></i>
                                عرض التقرير
                            </button>
                            <button type="button" class="btn btn-outline-success" onclick="printReport()">
                                <i class="fas fa-print"></i>
                                طباعة
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if(request()->hasAny(['barcode', 'product_id', 'from_date', 'to_date']))
    <!-- Results Card -->
    <div class="card results-card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <h5>
                    <i class="fas fa-table"></i>
                    تفاصيل حركة المخزون
                </h5>
                <div class="text-end">
                    <small class="opacity-75">
                        الفترة: {{ request('from_date') }} إلى {{ request('to_date') }}
                    </small>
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
                            <th>تاريخ الشراء</th>
                            <th>رقم فاتورة الشراء</th>
                            <th>تاريخ البيع</th>
                            <th>رقم فاتورة البيع</th>
                            <th>اسم العميل</th>
                            <th class="text-center pe-4">الحالة</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movements ?? [] as $movement)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold">{{ $movement->barcode }}</div>
                                    <div class="small text-muted">{{ $movement->item_id }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $movement->product_name }}</div>
                                    <div class="small text-muted">{{ $movement->product_type }} - {{ $movement->karat }}</div>
                                </td>
                                <td>
                                    @if($movement->purchase_date)
                                        <div class="fw-bold">{{ \Carbon\Carbon::parse($movement->purchase_date)->format('Y/m/d') }}</div>
                                        <div class="small text-muted">{{ \Carbon\Carbon::parse($movement->purchase_date)->format('H:i') }}</div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($movement->purchase_invoice)
                                        <a href="{{ route('purchases.show', $movement->purchase_transaction_id) }}" class="transaction-link">
                                            {{ $movement->purchase_invoice }}
                                        </a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($movement->sale_date)
                                        <div class="fw-bold">{{ \Carbon\Carbon::parse($movement->sale_date)->format('Y/m/d') }}</div>
                                        <div class="small text-muted">{{ \Carbon\Carbon::parse($movement->sale_date)->format('H:i') }}</div>
                                    @else
                                        <span class="text-muted">لم يتم البيع</span>
                                    @endif
                                </td>
                                <td>
                                    @if($movement->sale_invoice)
                                        <a href="{{ route('sales.show', $movement->sale_transaction_id) }}" class="transaction-link">
                                            {{ $movement->sale_invoice }}
                                        </a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($movement->customer_name)
                                        <div class="fw-bold">{{ $movement->customer_name }}</div>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-center pe-4">
                                    @if($movement->status == 'Sold')
                                        <span class="status-sold">مباع</span>
                                    @elseif($movement->status == 'Available')
                                        <span class="status-available">متاح</span>
                                    @else
                                        <span class="status-purchased">مشترى</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <i class="fas fa-inbox fs-1 d-block mb-3"></i>
                                    لا توجد حركات مخزون بالمعايير المحددة
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <script>
    function printReport() {
        const form = document.getElementById('inventoryMovementForm');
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
