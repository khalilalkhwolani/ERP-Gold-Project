@extends('layouts.app')
@section('title', 'فواتير المبيعات')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}">
@endpush


@section('content')
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="sales-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="page-title">
                        <i class="fas fa-shopping-cart text-gold"></i>
                        إدارة المبيعات
                    </h1>
                    <p class="page-subtitle">إدارة فواتير المبيعات والعمليات المرتبطة</p>
                </div>
                <div>
                    <button type="button" class="btn-create" data-bs-toggle="modal" data-bs-target="#invoiceModal">
                        <i class="fas fa-plus"></i>
                        فاتورة مبيعات جديدة
                    </button>
                </div>
            </div>
        </div>

        <!-- Search and Filter Section -->
        <div class="card filters-card shadow-sm mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-filter me-2"></i>
                    البحث والتصفية المتقدمة
                </h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">البحث</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="searchTerm"
                                placeholder="رقم الفاتورة أو اسم العميل..."
                                style="border-radius: var(--radius-sm) 0 0 var(--radius-sm);">
                            <button class="btn btn-outline-primary" type="button" onclick="searchSales()"
                                style="border-radius: 0 var(--radius-sm) var(--radius-sm) 0;">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">من تاريخ</label>
                        <input type="date" class="form-control" id="dateFrom" value="{{ date('Y-m-01') }}"
                            style="border-radius: var(--radius-sm);">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">إلى تاريخ</label>
                        <input type="date" class="form-control" id="dateTo" value="{{ date('Y-m-d') }}"
                            style="border-radius: var(--radius-sm);">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">العميل</label>
                        <select class="form-select" id="customerFilter" style="border-radius: var(--radius-sm);">
                            <option value="">جميع العملاء</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">حالة الدفع</label>
                        <select class="form-select" id="paymentStatusFilter" style="border-radius: var(--radius-sm);">
                            <option value="">جميع الحالات</option>
                            <option value="paid">مدفوع بالكامل</option>
                            <option value="partial">مدفوع جزئياً</option>
                            <option value="unpaid">غير مدفوع</option>
                        </select>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <button type="button" class="btn btn-primary me-2" onclick="searchSales()"
                            style="border-radius: var(--radius-sm); font-weight: 600;">
                            <i class="fas fa-search me-1"></i> بحث
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="clearFilters()"
                            style="border-radius: var(--radius-sm); font-weight: 600;">
                            <i class="fas fa-times me-1"></i> مسح الفلاتر
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sales Table -->
        <div class="card shadow-sm" style="border: none; border-radius: var(--radius-lg); box-shadow: var(--shadow-sm);">
            <div class="card-header bg-white border-0" style="border-radius: var(--radius-lg) var(--radius-lg) 0 0;">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 text-dark fw-bold">
                        <i class="fas fa-list me-2 text-primary"></i>
                        قائمة فواتير المبيعات
                    </h5>
                    <div class="d-flex align-items-center">
                        <span class="badge bg-info me-2" id="totalCount"
                            style="border-radius: var(--radius-full); font-weight: 600;">0 فاتورة</span>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="refreshSales()"
                                style="border-radius: var(--radius-sm) 0 0 var(--radius-sm);" title="تحديث">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="exportSales()"
                                style="border-radius: 0 var(--radius-sm) var(--radius-sm) 0;" title="تصدير إكسل">
                                <i class="fas fa-file-excel"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <!-- Loading Spinner -->
                <div id="loadingSpinner" class="text-center py-5" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                    <p class="mt-2 text-muted">جاري تحميل البيانات...</p>
                </div>

                <!-- Sales Table -->
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="salesTable">
                        <thead class="table-light">
                            <tr>
                                <th width="9%">رقم الفاتورة</th>
                                <th width="15%">العميل</th>
                                <th width="11%">التاريخ</th>
                                <th width="11%">الإجمالي</th>
                                <th width="11%">صافي الإيرادات</th>
                                <th width="11%">تكلفة البضاعة</th>
                                <th width="11%">الربح</th>
                                <th width="10%">حالة الدفع</th>
                                <th width="11%">العمليات</th>
                            </tr>
                        </thead>
                        <tbody id="salesTableBody">
                            <!-- Data will be loaded here -->
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div id="emptyState" class="text-center py-5" style="display: none;">
                    <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">لا توجد فواتير مبيعات</h5>
                    <p class="text-muted">ابدأ بإنشاء فاتورة مبيعات جديدة</p>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#invoiceModal">
                        <i class="fas fa-plus me-2"></i>
                        فاتورة جديدة
                    </button>
                </div>
            </div>

            <!-- Pagination -->
            <div class="card-footer bg-light">
                <nav aria-label="Sales pagination">
                    <ul class="pagination justify-content-center mb-0" id="pagination">
                        <!-- Pagination will be generated here -->
                    </ul>
                </nav>
            </div>
        </div>
    </div>

    <!-- Create Sales Invoice Modal -->
<!-- Invoice Modal -->
<div class="modal fade" id="invoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-file-invoice-dollar"></i>
                    إنشاء فاتورة بيع جديدة
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Invoice Information -->
                <div class="section-card">
                    <div class="section-header">
                        <i class="fas fa-info-circle"></i>
                        معلومات الفاتورة
                    </div>
                    <div class="section-body">
                        <form id="invoiceForm">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">رقم الفاتورة</label>
                                    <input type="text" class="form-control" id="invoiceNumber" readonly>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">التاريخ <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="invoiceDate" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">العميل <span class="text-danger">*</span></label>
                                    <select class="form-select" id="customerSelect" required>
                                        <option value="">اختر العميل</option>
                                        @forelse($customers as $customer)
                                            <option value="{{ $customer->AccountID }}">{{ $customer->AccountName }}</option>
                                        @empty
                                            <option disabled>لا توجد عملاء متاحة</option>
                                        @endforelse
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">المخزن <span class="text-danger">*</span></label>
                                    <select class="form-select" id="warehouseSelect" required>
                                        <option value="">اختر المخزن</option>
                                        @foreach($warehouses as $warehouse)
                                            <option value="{{ $warehouse->id }}" data-is-default="{{ $warehouse->IsDefault ? 'true' : 'false' }}">{{ $warehouse->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">العملة</label>
                                    <select class="form-select" id="currencySelect">
                                        <option value="">اختر العملة</option>
                                        @foreach($currencies as $currency)
                                            <option value="{{ $currency->CurrencyID }}" data-currency-code="{{ $currency->CurrencyCode }}" data-is-default="{{ $currency->IsDefault ? 'true' : 'false' }}">
                                                {{ $currency->CurrencyCode }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">طريقة الدفع</label>
                                    <select class="form-select" id="paymentMethodSelect">
                                        <option value="cash">نقدي</option>
                                        <option value="card">بطاقة ائتمان</option>
                                        <option value="transfer">تحويل بنكي</option>
                                        <option value="check">شيك</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">البائع</label>
                                    <input type="text" class="form-control" value="{{ Auth::user()->name ?? 'النظام' }}" readonly>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">الحالة</label>
                                    <div class="status-indicator status-draft">
                                        مسودة
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Items Section -->
                <div class="section-card">
                    <div class="section-header">
                        <i class="fas fa-box"></i>
                        الأصناف
                    </div>
                    <div class="section-body">
                        <!-- Search Bar -->
                        <div class="row mb-4">
                            <div class="col-md-8">
                                <div class="search-container" style="position: relative;">
                                    <input type="text" class="form-control search-input" id="itemSearch" placeholder="ابحث عن الصنف بالكود أو الاسم...">
                                    <i class="fas fa-search search-icon"></i>
                                    <!-- Search Results Dropdown -->
                                    <div id="itemSearchResults" style="position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #ddd; border-top: none; max-height: 300px; overflow-y: auto; border-radius: 0 0 4px 4px; z-index: 1000; display: none;"></div>
                                </div>
                            </div>
                            <div class="col-md-4 text-start">
                                <button type="button" class="btn btn-primary-custom me-2" data-bs-toggle="modal" data-bs-target="#addItemModal">
                                    <i class="fas fa-plus me-2"></i>إضافة صنف
                                </button>
                            </div>
                        </div>

                        <!-- Items Table -->
                        <div class="table-responsive">
                            <table class="table table-modern">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>كود الصنف</th>
                                        <th>اسم الصنف</th>
                                        <th>الوزن (جرام)</th>
                                        <th>سعر الجرام</th>
                                        <th>المصنعية</th>
                                        <th>سعر الأحجار</th>
                                        <th>الإجمالي</th>
                                        <th>إجراءات</th>
                                    </tr>
                                </thead>
                                <tbody id="itemsTableBody">
                                    <!-- Items will be added here -->
                                </tbody>
                            </table>
                            <div id="emptyItemsState" class="text-center py-4 text-muted">
                                <i class="fas fa-inbox fa-2x mb-2"></i>
                                <p>لم تضف أي أصناف بعد</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment and Charges Section -->
                <div class="section-card mb-4">
                    <div class="section-header">
                        <i class="fas fa-money-bill-alt"></i>
                        تفاصيل الدفع والرسوم
                    </div>
                    <div class="section-body">
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">الخصم (%)</label>
                                <input type="number" class="form-control" id="discountPercent" min="0" max="100" step="0.01" value="0" placeholder="0.00">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">المبلغ المدفوع</label>
                                <input type="number" class="form-control" id="paidAmount" min="0" step="0.01" value="0" placeholder="0.00">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">حساب الدفع</label>
                                <select class="form-select" id="paymentAccountSelect" required data-main-account="{{ $mainPaymentAccount?->AccountID ?? '' }}">
                                    <option value="">-- اختر حساب الدفع --</option>
                                    @foreach($paymentAccounts as $account)
                                        <option value="{{ $account->AccountID }}" 
                                            @if($mainPaymentAccount && $account->AccountID === $mainPaymentAccount->AccountID) selected @endif>
                                            {{ $account->AccountName }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        
                    </div>
                </div>

                <!-- Summary and Notes -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="section-card">
                            <div class="section-header">
                                <i class="fas fa-sticky-note"></i>
                                ملاحظات الفاتورة
                            </div>
                            <div class="section-body">
                                <textarea class="form-control" id="invoiceNotes" rows="4" placeholder="أضف أي ملاحظات خاصة بالفاتورة هنا..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="section-card">
                            <div class="section-header">
                                <i class="fas fa-calculator"></i>
                                ملخص الحسابات
                            </div>
                            <div class="section-body p-0">
                                <div class="summary-box">
                                    <div class="summary-row">
                                        <span>المجموع الفرعي:</span>
                                        <strong id="subtotal">0.00 ريال</strong>
                                    </div>
                                    <div class="summary-row">
                                        <span>الضريبة (15%):</span>
                                        <strong id="tax">0.00 ريال</strong>
                                    </div>
                                    <div class="summary-row">
                                        <span>الخصم الإجمالي:</span>
                                        <strong id="discount" class="text-danger">0.00 ريال</strong>
                                    </div>
                                    <div class="summary-row">
                                        <span>رسوم التوصيل:</span>
                                        <strong id="shipping">0.00 ريال</strong>
                                    </div>
                                    <div class="summary-total">
                                        <div class="d-flex justify-content-between">
                                            <span>الإجمالي النهائي:</span>
                                            <span id="grandTotal">0.00 ريال</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-footer btn-cancel" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>إلغاء
                </button>
                <button type="button" class="btn-footer btn-secondary me-2" id="saveDraftBtn">
                    <i class="fas fa-save me-2"></i>حفظ مسودة
                </button>
                <button type="button" class="btn-footer btn-save" id="saveInvoiceBtn">
                    <i class="fas fa-check me-2"></i>
                    <span>حفظ الفاتورة</span>
                    <div class="spinner-modern ms-2"></div>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title">
                    <i class="fas fa-plus me-2"></i>إضافة صنف جديد
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addItemForm">
                    <!-- Hidden field for inventory item ID -->
                    <input type="hidden" id="inventoryItemId" value="">
                    
                    <div class="mb-3">
                        <label class="form-label">كود الصنف <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="itemCode" placeholder="أدخل كود الصنف" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">اسم الصنف <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="itemName" placeholder="أدخل اسم الصنف" readonly>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">الوزن (جرام) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="itemQty" placeholder="0" min="0.01" step="0.01" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">سعر الجرام <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="itemPrice" placeholder="0.00" min="0" step="0.01" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">العيار</label>
                            <input type="number" class="form-control" id="purity" placeholder="0" min="0" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">المصنعية</label>
                            <input type="number" class="form-control" id="laborCost" placeholder="0.00" min="0" step="0.01" readonly>
                        </div>
                    </div>
                    <input type="hidden" id="stonePrice" value="0">
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-footer btn-cancel" data-bs-dismiss="modal">إلغاء</button>
                <button type="button" class="btn-footer btn-primary-custom" id="addItemSubmitBtn">إضافة الصنف</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="deleteModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    تأكيد الحذف
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>تحذير:</strong> هذا الإجراء لا يمكن التراجع عنه!
                </div>
                <p>هل أنت متأكد من حذف فاتورة المبيعات؟</p>
                <div class="bg-light p-3 rounded">
                    <strong>رقم الفاتورة:</strong> <span id="deleteInvoiceNumber"></span><br>
                    <strong>العميل:</strong> <span id="deleteCustomerName"></span><br>
                    <strong>الإجمالي:</strong> <span id="deleteTotalAmount"></span>
                </div>
                <div class="mt-3">
                    <h6>سيتم تنفيذ الإجراءات التالية:</h6>
                    <ul class="text-muted small">
                        <li>إنشاء قيود محاسبية عكسية</li>
                        <li>إعادة الأصناف إلى المخزون</li>
                        <li>حذف الدفعات المرتبطة</li>
                        <li>حذف الفاتورة نهائياً</li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> إلغاء
                </button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                    <i class="fas fa-trash me-1"></i> حذف الفاتورة
                </button>
            </div>
        </div>
    </div>
</div>



@push('scripts')
    <script src="{{ asset('js/sales.js') }}"></script>
@endpush

@endsection