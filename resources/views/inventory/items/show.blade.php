@extends('layouts.app')
@section('title', 'عرض القطعة - ' . $item->ItemCode)

@push('head')
<style>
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

    .page-header {
        background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%);
        color: var(--white);
        padding: 2rem;
        border-radius: 12px;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-lg);
    }

    .page-header h1 {
        margin: 0;
        font-size: 1.75rem;
        font-weight: 700;
        display: flex;
        align-items: center;
    }

    .page-header h1 i {
        margin-left: 1rem;
        font-size: 1.5rem;
        color: var(--gold-light);
    }

    .detail-card {
        background: var(--white);
        border-radius: 12px;
        box-shadow: var(--shadow-md);
        border: none;
        margin-bottom: 2rem;
    }

    .detail-card .card-header {
        background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%);
        color: var(--white);
        border-radius: 12px 12px 0 0;
        border: none;
        padding: 1.5rem;
    }

    .detail-card .card-header h5 {
        margin: 0;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .detail-card .card-header i {
        margin-left: 0.5rem;
        color: var(--gold-light);
    }

    .detail-card .card-body {
        padding: 2rem;
    }

    .detail-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin-bottom: 2rem;
    }

    .detail-item {
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 1rem;
    }

    .detail-label {
        font-weight: 600;
        color: var(--primary);
        font-size: 0.9rem;
        margin-bottom: 0.5rem;
        display: block;
    }

    .detail-value {
        font-size: 1.1rem;
        color: var(--primary);
        font-weight: 500;
    }

    .detail-value.gold {
        color: var(--gold);
        font-weight: 700;
        font-size: 1.25rem;
    }

    .detail-value.badge-style {
        display: inline-block;
    }

    .value-highlight {
        background: rgba(212, 175, 55, 0.1);
        padding: 1.5rem;
        border-radius: 8px;
        border-right: 4px solid var(--gold);
        margin: 2rem 0;
    }

    .value-highlight .label {
        font-size: 0.9rem;
        color: #6b7280;
        margin-bottom: 0.5rem;
        display: block;
    }

    .value-highlight .amount {
        font-size: 1.75rem;
        font-weight: 700;
        color: var(--gold);
    }

    .action-buttons {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
        justify-content: flex-start;
    }

    .btn-custom {
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-edit {
        background: linear-gradient(135deg, var(--info) 0%, #1e40af 100%);
        color: var(--white);
        border: none;
    }

    .btn-edit:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    .btn-back {
        background: var(--light);
        color: var(--primary);
        border: 2px solid #e2e8f0;
    }

    .btn-back:hover {
        background: #e2e8f0;
    }

    .status-badge {
        display: inline-block;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .status-available {
        background: rgba(16, 185, 129, 0.1);
        color: var(--success);
    }

    @media (max-width: 768px) {
        .page-header {
            padding: 1rem;
        }

        .page-header h1 {
            font-size: 1.5rem;
        }

        .detail-row {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .action-buttons {
            flex-direction: column;
        }

        .btn-custom {
            width: 100%;
            justify-content: center;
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
                    <i class="fas fa-cube"></i>
                    <span>عرض القطعة</span>
                </h1>
            </div>
        </div>
    </div>

    <!-- Item Details -->
    <div class="card detail-card">
        <div class="card-header">
            <h5>
                <i class="fas fa-info-circle"></i>
                معلومات القطعة: {{ $item->ItemCode }}
            </h5>
        </div>
        <div class="card-body">
            <!-- Basic Information -->
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">كود القطعة</span>
                    <span class="detail-value badge-style">
                        <span class="badge" style="background-color: var(--primary); font-size: 0.95rem; padding: 0.5rem 1rem;">
                            {{ $item->ItemCode }}
                        </span>
                    </span>
                </div>

                <div class="detail-item">
                    <span class="detail-label">المنتج</span>
                    <span class="detail-value">{{ $item->ProductName }}</span>
                </div>

                <div class="detail-item">
                    <span class="detail-label">النوع</span>
                    <span class="detail-value badge-style">
                        <span class="badge bg-info text-white">{{ $item->ProductTypeName ?? '—' }}</span>
                    </span>
                </div>

                <div class="detail-item">
                    <span class="detail-label">العيار</span>
                    <span class="detail-value badge-style">
                        <span class="badge bg-warning text-dark" style="font-size: 0.95rem; padding: 0.5rem 1rem;">
                            {{ $item->PurityName ?? '—' }}
                        </span>
                    </span>
                </div>

                <div class="detail-item">
                    <span class="detail-label">المستودع</span>
                    <span class="detail-value">{{ $item->WarehouseName }}</span>
                </div>

                <div class="detail-item">
                    <span class="detail-label">الحالة</span>
                    <span class="detail-value badge-style">
                        <span class="status-badge status-available">{{ $item->Status == 'Available' ? 'متاح' : $item->Status }}</span>
                    </span>
                </div>
            </div>

            <!-- Weight Information -->
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">الوزن الإجمالي (غرام)</span>
                    <span class="detail-value">{{ number_format((float)$item->TotalWeight, 3) }}</span>
                </div>

                <div class="detail-item">
                    <span class="detail-label">الوزن الصافي (غرام)</span>
                    <span class="detail-value gold">{{ number_format((float)$item->NetGoldWeight, 3) }}</span>
                </div>

                <div class="detail-item">
                    <span class="detail-label">عدد القطع</span>
                    <span class="detail-value">{{ $item->PiecesCount ?? 1 }}</span>
                </div>
            </div>

            <!-- Cost Information -->
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">تكلفة المصنعية</span>
                    <span class="detail-value">{{ number_format((float)($item->LaborCost ?? 0), 2) }}</span>
                </div>

                <div class="detail-item">
                    <span class="detail-label">سعر الجرام الحالي</span>
                    <span class="detail-value gold">{{ number_format((float)($item->GoldPrice ?? 0), 0) }}</span>
                </div>

                @if($item->CreditAccountName)
                <div class="detail-item">
                    <span class="detail-label">حساب التمويل</span>
                    <span class="detail-value badge-style">
                        <span class="badge bg-warning text-dark">{{ $item->CreditAccountName }}</span>
                    </span>
                </div>
                @endif
            </div>

            <!-- Value Highlight -->
            <div class="value-highlight">
                <span class="label">القيمة الإجمالية للقطعة (بسعر الجرام الحالي)</span>
                <span class="amount">{{ number_format($value, 2) }} ريال</span>
                <small class="text-muted d-block" style="margin-top: 0.5rem;">
                    {{ number_format((float)$item->NetGoldWeight, 3) }} غ × {{ number_format((float)($item->GoldPrice ?? 0), 0) }}
                </small>
            </div>

            <!-- Meta Information -->
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">تاريخ الإضافة</span>
                    <span class="detail-value">
                        {{ $item->DateAdded ? \Carbon\Carbon::parse($item->DateAdded)->format('Y/m/d H:i') : '—' }}
                    </span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="{{ route('inventory.items.index') }}" class="btn btn-custom btn-back">
                    <i class="fas fa-arrow-right"></i>
                    رجوع للقائمة
                </a>
                <button class="btn btn-custom btn-edit" onclick="editItem()">
                    <i class="fas fa-edit"></i>
                    تعديل القطعة
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function editItem() {
    const itemId = {{ $item->ItemID }};
    document.querySelector('[data-item-id="{{ $item->ItemID }}"]')?.click();
    // Or trigger the modal/form directly
    console.log('Edit item:', itemId);
}
</script>
@endsection
