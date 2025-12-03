@extends('layouts.app')
@section('title','إدارة فئات المنتجات')

@push('head')
<style>
    .categories-container {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        border: 1px solid #e5e7eb;
        overflow: hidden;
        margin-bottom: 1.5rem;
    }

    .categories-header {
        background: linear-gradient(135deg, #041F28, #0A3A4A);
        color: white;
        padding: 1.5rem;
        border-bottom: 1px solid #e5e7eb;
        display: flex;
        justify-content: between;
        align-items: center;
    }

    .categories-title {
        font-size: 1.25rem;
        font-weight: 600;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .btn-add {
        background: #d4af37;
        color: #041F28;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
    }

    .btn-add:hover {
        background: #b8941f;
        color: #041F28;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }

    .categories-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0;
    }

    .category-section {
        padding: 2rem;
        border-right: 1px solid #e5e7eb;
    }

    .category-section:last-child {
        border-right: none;
    }

    .section-header {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #f3f4f6;
    }

    .section-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: #111827;
        margin: 0;
    }

    .section-icon {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        color: white;
    }

    .icon-purity {
        background: #f59e0b;
    }

    .icon-product {
        background: #3b82f6;
    }

    .category-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .category-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        border: 1px solid #f3f4f6;
        border-radius: 8px;
        margin-bottom: 0.75rem;
        transition: all 0.3s ease;
    }

    .category-item:hover {
        background: #f9fafb;
        border-color: #d1d5db;
        transform: translateY(-1px);
    }

    .category-info {
        flex: 1;
    }

    .category-name {
        font-weight: 600;
        color: #111827;
        margin: 0 0 0.25rem 0;
    }

    .category-prices {
        font-size: 0.875rem;
        color: #6b7280;
        margin: 0;
    }

    .category-actions {
        display: flex;
        gap: 0.5rem;
    }

    .btn-action {
        padding: 0.5rem;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        text-decoration: none;
    }

    .btn-edit {
        background: #f59e0b;
        color: white;
    }

    .btn-edit:hover {
        background: #d97706;
        color: white;
        transform: translateY(-1px);
    }

    .btn-delete {
        background: #ef4444;
        color: white;
    }

    .btn-delete:hover {
        background: #dc2626;
        color: white;
        transform: translateY(-1px);
    }

    .empty-state {
        text-align: center;
        padding: 2rem;
        color: #9ca3af;
    }

    .empty-state i {
        font-size: 2rem;
        margin-bottom: 1rem;
        display: block;
    }

    .alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }

    .alert-success {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
    }

    .alert-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #dc2626;
    }

    @media (max-width: 768px) {
        .categories-grid {
            grid-template-columns: 1fr;
        }

        .category-section {
            border-right: none;
            border-bottom: 1px solid #e5e7eb;
        }

        .category-section:last-child {
            border-bottom: none;
        }

        .categories-header {
            flex-direction: column;
            gap: 1rem;
            text-align: center;
        }
    }

</style>
@endpush

@section('content')
<div class="container-fluid">


    @if ($errors->any())
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle" style="margin-left: 0.75rem;"></i>
            <ul style="margin: 0; padding-right: 1rem; list-style: none;">
                @foreach ($errors->all() as $error)
                    <li style="margin-bottom: 0.25rem;">• {{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Categories Container -->
    <div class="categories-container">
        <div class="categories-header">
            <h1 class="categories-title">
                <i class="fas fa-tags"></i>
                إدارة فئات المنتجات
            </h1>
            <a href="{{ route('settings.categories.create') }}" class="btn-add">
                <i class="fas fa-plus"></i>
                إضافة فئة جديدة
            </a>
        </div>

        <div class="categories-grid">
            <!-- قسم العيارات -->
            <div class="category-section">
                <div class="section-header">
                    <div class="section-icon icon-purity">
                        <i class="fas fa-gem"></i>
                    </div>
                    <h2 class="section-title">العيارات</h2>
                </div>

                <ul class="category-list">
                    @forelse($purities as $purity)
                        <li class="category-item">
                            <div class="category-info">
                                <h3 class="category-name">{{ $purity->CategoryName }}</h3>
                                @if($purity->BuyPricePerGram || $purity->SellPricePerGram)
                                    <p class="category-prices">
                                        شراء: {{ number_format($purity->BuyPricePerGram ?? 0, 2) }} ريال/جرام
                                        | بيع: {{ number_format($purity->SellPricePerGram ?? 0, 2) }} ريال/جرام
                                    </p>
                                @endif
                            </div>
                            <div class="category-actions">
                                <a href="{{ route('settings.categories.edit', $purity) }}" class="btn-action btn-edit" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" action="{{ route('settings.categories.destroy', $purity) }}"
                                      onsubmit="return confirm('هل أنت متأكد من حذف هذا العيار؟')" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-action btn-delete" title="حذف">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="empty-state">
                            <i class="fas fa-gem"></i>
                            <div>لا توجد عيارات مضافة بعد</div>
                        </li>
                    @endforelse
                </ul>
            </div>

            <!-- قسم أنواع المنتجات -->
            <div class="category-section">
                <div class="section-header">
                    <div class="section-icon icon-product">
                        <i class="fas fa-shapes"></i>
                    </div>
                    <h2 class="section-title">أنواع المنتجات</h2>
                </div>

                <ul class="category-list">
                    @forelse($productTypes as $productType)
                        <li class="category-item">
                            <div class="category-info">
                                <h3 class="category-name">{{ $productType->CategoryName }}</h3>
                                <p class="category-prices">تصنيف شكل أو موديل القطعة</p>
                            </div>
                            <div class="category-actions">
                                <a href="{{ route('settings.categories.edit', $productType) }}" class="btn-action btn-edit" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" action="{{ route('settings.categories.destroy', $productType) }}"
                                      onsubmit="return confirm('هل أنت متأكد من حذف نوع المنتج هذا؟')" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-action btn-delete" title="حذف">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="empty-state">
                            <i class="fas fa-shapes"></i>
                            <div>لا توجد أنواع منتجات مضافة بعد</div>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection