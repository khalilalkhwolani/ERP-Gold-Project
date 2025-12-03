@extends('layouts.app')
@section('title', 'تعديل الفئة: ' . $category->CategoryName)

@push('head')
<style>
    .category-form {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        border: 1px solid #e5e7eb;
        overflow: hidden;
    }

    .form-header {
        background: linear-gradient(135deg, #041F28, #0A3A4A);
        color: white;
        padding: 1.5rem;
        border-bottom: 1px solid #e5e7eb;
    }

    .form-title {
        font-size: 1.25rem;
        font-weight: 600;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .form-body {
        padding: 2rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-label {
        display: block;
        font-weight: 600;
        color: #374151;
        margin-bottom: 0.5rem;
        font-size: 0.875rem;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        outline: none;
        border-color: #041F28;
        box-shadow: 0 0 0 3px rgba(4, 31, 40, 0.1);
    }

    .form-select {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
        background-position: left 0.5rem center;
        background-repeat: no-repeat;
        background-size: 1.5em 1.5em;
        padding-left: 2.5rem;
    }

    .pricing-section {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 1.5rem;
        margin-top: 1rem;
        transition: all 0.3s ease;
    }

    .pricing-title {
        font-size: 1rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .pricing-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .btn-primary {
        background: #041F28;
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-primary:hover {
        background: #021419;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }

    .btn-secondary {
        background: #f3f4f6;
        color: #374151;
        border: 1px solid #d1d5db;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-secondary:hover {
        background: #e5e7eb;
        color: #374151;
    }

    .form-actions {
        display: flex;
        gap: 1rem;
        justify-content: flex-end;
        padding-top: 1.5rem;
        border-top: 1px solid #e5e7eb;
        margin-top: 2rem;
    }

    .alert {
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }

    .alert-danger {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #dc2626;
    }

    .hidden {
        display: none !important;
    }

    @media (max-width: 768px) {
        .form-body {
            padding: 1.5rem;
        }

        .pricing-grid {
            grid-template-columns: 1fr;
        }

        .form-actions {
            flex-direction: column;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="category-form">
                <div class="form-header">
                    <h1 class="form-title">
                        <i class="fas fa-edit"></i>
                        تعديل الفئة: {{ $category->CategoryName }}
                    </h1>
                </div>

                <div class="form-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('settings.categories.update', $category) }}" method="POST" id="categoryForm">
                        @csrf
                        @method('PUT')

                        <!-- نوع الفئة -->
                        <div class="form-group">
                            <label for="CategoryType" class="form-label">
                                <i class="fas fa-tags text-primary"></i>
                                نوع الفئة *
                            </label>
                            <select name="CategoryType" id="CategoryType" class="form-control form-select" required>
                                <option value="">اختر نوع الفئة</option>
                                <option value="Purity" {{ (old('CategoryType', $category->CategoryType) === 'Purity') ? 'selected' : '' }}>
                                    عيار (درجة نقاء الذهب)
                                </option>
                                <option value="ProductType" {{ (old('CategoryType', $category->CategoryType) === 'ProductType') ? 'selected' : '' }}>
                                    نوع منتج (تصنيف شكل القطعة)
                                </option>
                            </select>
                        </div>

                        <!-- اسم الفئة -->
                        <div class="form-group">
                            <label for="CategoryName" class="form-label">
                                <i class="fas fa-tag text-primary"></i>
                                اسم الفئة *
                            </label>
                            <input type="text"
                                   name="CategoryName"
                                   id="CategoryName"
                                   class="form-control"
                                   value="{{ old('CategoryName', $category->CategoryName) }}"
                                   placeholder="مثال: عيار 21 أو خواتم"
                                   required>
                        </div>

                        <!-- قسم تسعير الذهب (يظهر فقط للعيارات) -->
                        <div id="pricingSection" class="pricing-section {{ $category->CategoryType !== 'Purity' ? 'hidden' : '' }}">
                            <h3 class="pricing-title">
                                <i class="fas fa-coins text-warning"></i>
                                تسعير الذهب اليومي
                            </h3>
                            <p class="text-muted mb-3">
                                هذه الأسعار سيتم استخدامها تلقائياً في فواتير البيع والشراء
                            </p>

                            <div class="pricing-grid">
                                <div class="form-group">
                                    <label for="BuyPricePerGram" class="form-label">
                                        <i class="fas fa-arrow-down text-success"></i>
                                        سعر الشراء للجرام (ريال)
                                    </label>
                                    <input type="number"
                                           name="BuyPricePerGram"
                                           id="BuyPricePerGram"
                                           class="form-control"
                                           value="{{ old('BuyPricePerGram', $category->BuyPricePerGram) }}"
                                           step="0.01"
                                           min="0"
                                           placeholder="مثال: 48000">
                                </div>

                                <div class="form-group">
                                    <label for="SellPricePerGram" class="form-label">
                                        <i class="fas fa-arrow-up text-danger"></i>
                                        سعر البيع للجرام (ريال)
                                    </label>
                                    <input type="number"
                                           name="SellPricePerGram"
                                           id="SellPricePerGram"
                                           class="form-control"
                                           value="{{ old('SellPricePerGram', $category->SellPricePerGram) }}"
                                           step="0.01"
                                           min="0"
                                           placeholder="مثال: 51000">
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <a href="{{ route('settings.categories.index') }}" class="btn-secondary">
                                <i class="fas fa-times"></i>
                                إلغاء
                            </a>
                            <button type="submit" class="btn-primary">
                                <i class="fas fa-save"></i>
                                حفظ التعديلات
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const categoryTypeSelect = document.getElementById('CategoryType');
    const pricingSection = document.getElementById('pricingSection');
    const buyPriceInput = document.getElementById('BuyPricePerGram');
    const sellPriceInput = document.getElementById('SellPricePerGram');

    function togglePricingSection() {
        const selectedType = categoryTypeSelect.value;

        if (selectedType === 'Purity') {
            pricingSection.classList.remove('hidden');
            buyPriceInput.required = true;
            sellPriceInput.required = true;
        } else {
            pricingSection.classList.add('hidden');
            buyPriceInput.required = false;
            sellPriceInput.required = false;
            buyPriceInput.value = '';
            sellPriceInput.value = '';
        }
    }

    // تشغيل الدالة عند تغيير النوع
    categoryTypeSelect.addEventListener('change', togglePricingSection);

    // تشغيل الدالة عند تحميل الصفحة
    togglePricingSection();
});
</script>
@endsection