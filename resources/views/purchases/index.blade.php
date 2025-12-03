@extends('layouts.app')
@section('title', 'فواتير الشراء')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/purchases.css') }}">
@endpush

@section('content')
<div class="container-fluid">

    <!-- ============ رأس الصفحة ============ -->
    <div class="page-header mb-4">
        <h1>
            <i class="fas fa-file-invoice-dollar ms-2"></i>
            فواتير الشراء
        </h1>
        <p>إدارة وتتبع جميع فواتير الشراء والمشتريات</p>
    </div>

    <!-- ============ بطاقات الإحصائيات ============ -->
    <div class="stats-container">
        <div class="stat-card">
            <div class="icon">
                <i class="fas fa-file-alt"></i>
            </div>
            <div class="value">{{ $purchases->total() }}</div>
            <div class="label">إجمالي الفواتير</div>
        </div>
        
        <div class="stat-card">
            <div class="icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="value">{{ $purchases->where('PaidAmount', '>=', function($q) { $q->selectRaw('TotalAmount'); })->count() ?? 0 }}</div>
            <div class="label">فواتير مدفوعة</div>
        </div>
        
        <div class="stat-card">
            <div class="icon">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <div class="value">{{ $purchases->where('PaidAmount', 0)->count() ?? 0 }}</div>
            <div class="label">فواتير معلقة</div>
        </div>
        
        <div class="stat-card">
            <div class="icon">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="value">{{ number_format($totalAmount ?? 0, 0) }}</div>
            <div class="label">إجمالي المشتريات</div>
        </div>
    </div>

    <!-- ============ زر إضافة فاتورة جديدة ============ -->
    <div class="row mb-4">
        <div class="col-12">
            <button type="button" class="btn-create" onclick="showInvoiceTypeSelection()">
                <i class="fas fa-plus"></i>
                <span>إضافة فاتورة شراء جديدة</span>
            </button>
        </div>
    </div>

    <!-- ============ بطاقة البحث والتصفية ============ -->
    <div class="search-card">
        <form action="{{ route('purchases.index') }}" method="GET" id="searchForm">
            <div class="row g-3">
                <div class="col-md-3">
                    <input type="date" name="from_date" class="form-control" placeholder="من تاريخ"
                           value="{{ $fromDate ?? now()->format('Y-m-d') }}">
                </div>
                <div class="col-md-3">
                    <input type="date" name="to_date" class="form-control" placeholder="إلى تاريخ"
                           value="{{ $toDate ?? now()->format('Y-m-d') }}">
                </div>
                <div class="col-md-3">
                    <input type="text" name="supplier" class="form-control" placeholder="اسم المورد/العميل"
                           value="{{ request('supplier') }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn-search w-100">
                        <i class="fas fa-search ms-1"></i>
                        بحث
                    </button>
                </div>
                <div class="col-md-1">
                    <a href="{{ route('purchases.index') }}" class="btn btn-secondary w-100">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- ============ جدول الفواتير ============ -->
    <div class="table-card">
        <table class="table">
            <thead>
                <tr>
                    <th>رقم الفاتورة</th>
                    <th>التاريخ</th>
                    <th>المورد/العميل</th>
                    <th>النوع</th>
                    <th>الإجمالي</th>
                    <th>البنود</th>
                    <th>الحالة</th>
                    <th>المستخدم</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $purchase)
                <tr>
                    <td><strong>{{ $purchase->TransactionNumber }}</strong></td>
                    <td>{{ $purchase->TransactionDate->format('Y-m-d') }}</td>
                    <td>{{ $purchase->account->AccountName ?? 'غير محدد' }}</td>
                    <td>
                        @if(strpos($purchase->TransactionNumber, 'PUR') === 0)
                            <span class="badge bg-primary">شراء من مورد</span>
                        @else
                            <span class="badge bg-info">شراء كسر</span>
                        @endif
                    </td>
                    <td><span class="text-primary fw-bold">{{ number_format($purchase->TotalAmount, 2) }} ريال</span></td>
                    <td><span class="badge bg-light text-dark">{{ $purchase->details->count() }} بند</span></td>
                    <td>
                        @php
                            $status = 'معلقة';
                            $badgeClass = 'badge-warning';
                            if($purchase->TotalAmount > 0) {
                                if($purchase->TotalAmount == 0) {
                                    $status = 'مدفوعة';
                                    $badgeClass = 'badge-success';
                                }
                            }
                        @endphp
                        <span class="badge {{ $badgeClass }}">{{ $status }}</span>
                    </td>
                    <td>{{ $purchase->user->FullName ?? 'غير محدد' }}</td>
                    <td>
                        <div class="d-flex justify-content-center gap-1">
                            <a href="{{ route('purchases.show', $purchase->TransactionID) }}" 
                               class="action-btn btn-view" title="عرض">
                                <i class="fas fa-eye"></i>
                            </a>
                            <button type="button" class="action-btn btn-print" title="طباعة" 
                                    onclick="printInvoice({{ $purchase->TransactionID }})">
                                <i class="fas fa-print"></i>
                            </button>
                            <form method="POST" action="{{ route('purchases.destroy', $purchase->TransactionID) }}" 
                                  class="d-inline" onsubmit="return confirm('هل متأكد من الحذف؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="action-btn btn-delete" title="حذف">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                        <i class="fas fa-inbox fs-3"></i>
                        <p>لا توجد فواتير في الفترة المحددة</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- ============ Pagination ============ -->
    @if($purchases->hasPages())
    <div class="d-flex justify-content-center mt-4">
        {{ $purchases->appends(request()->query())->links() }}
    </div>
    @endif

    <!-- ============ مودال اختيار نوع الفاتورة ============ -->
    <div id="typeSelectionOverlay" class="modal-overlay"></div>
    <div id="invoiceTypeModal" class="invoice-type-modal">
        <h3>اختر نوع الفاتورة</h3>
        <div class="invoice-type-options">
            <button type="button" class="invoice-type-btn" onclick="selectInvoiceType('new-gold')">
                <i class="fas fa-ring" style="margin-left: 0.5rem;"></i>
                ذهب جديد
            </button>
            <button type="button" class="invoice-type-btn" onclick="selectInvoiceType('scrap-gold')">
                <i class="fas fa-coins" style="margin-left: 0.5rem;"></i>
                ذهب كسر
            </button>
        </div>
    </div>
</div>

<!-- ============ مودل فاتورة ذهب جديد ============ -->
<div id="newGoldModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>فاتورة شراء ذهب جديد</h2>
            <span class="close" onclick="closeModal('newGoldModal')">&times;</span>
        </div>
        <div class="modal-body">
            <div id="new-gold-errors" class="alert-errors" style="display: none;"></div>
            <form id="new-gold-form" method="POST" action="{{ route('purchases.store-supplier') }}">
                @csrf
                <fieldset>
                    <legend>المعلومات الأساسية</legend>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="new-supplier">المورد <span class="required">*</span></label>
                            <select id="new-supplier" name="supplier_id" required>
                                <option value="">اختر المورد</option>
                            </select>
                            <span class="error-text" id="error-new-supplier"></span>
                        </div>
                        <div class="form-group">
                            <label for="new-invoice-date">تاريخ الفاتورة <span class="required">*</span></label>
                            <input type="date" id="new-invoice-date" name="transaction_date" required>
                            <span class="error-text" id="error-new-invoice-date"></span>
                        </div>
                        <div class="form-group">
                            <label for="new-warehouse">المخزن <span class="required">*</span></label>
                            <select id="new-warehouse" name="warehouse_id" required>
                                <option value="">اختر المخزن</option>
                            </select>
                            <span class="error-text" id="error-new-warehouse"></span>
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>بنود الفاتورة</legend>
                    <div class="table-wrapper">
                        <table id="new-gold-items-table">
                            <thead>
                                <tr>
                                    <th>المنتج</th>
                                    <th>الكمية</th>
                                    <th>الوزن (جرام)</th>
                                    <th>العيار</th>
                                    <th>سعر الشراء/جرام</th>
                                    <th>أجرة المصنعية</th>
                                    <th>إجمالي السطر</th>
                                    <th>إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="item-row">
                                    <td>
                                        <select class="product" required>
                                            <option value="">اختر المنتج</option>
                                        </select>
                                    </td>
                                    <td><input type="number" class="quantity" value="1" min="1"></td>
                                    <td><input type="number" class="weight" step="0.01" placeholder="0.00"></td>
                                    <td><input type="text" class="purity" readonly placeholder="-"></td>
                                    <td><input type="number" class="price-per-gram" step="0.01" placeholder="0.00"></td>
                                    <td><input type="number" class="manufacturing-fee" step="0.01" placeholder="0.00"></td>
                                    <td class="line-total">0.00</td>
                                    <td><button type="button" class="btn-remove">حذف</button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <button type="button" class="btn-add-row" onclick="addRow('new-gold-items-table')">+ إضافة بند جديد</button>
                </fieldset>

                <fieldset>
                    <legend>الإجماليات والدفع</legend>
                    <div class="form-grid totals-grid">
                        <div class="form-group">
                            <label for="new-grand-total">الإجمالي النهائي</label>
                            <input type="text" id="new-grand-total" value="0.00" readonly>
                        </div>
                        <div class="form-group">
                            <label for="new-amount-paid">المبلغ المدفوع</label>
                            <input type="number" id="new-amount-paid" name="paid_amount" value="0" step="0.01">
                        </div>
                        <div class="form-group">
                            <label for="new-payment-account">الصندوق </label>
                            <select id="new-payment-account" name="cash_account_id">
                                <option value="">اختر الصندوق </option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="new-amount-remaining">المبلغ المتبقي</label>
                            <input type="text" id="new-amount-remaining" value="0.00" readonly>
                        </div>
                    </div>
                    <div class="form-group full-width">
                        <label for="new-notes">ملاحظات</label>
                        <textarea id="new-notes" name="notes" rows="3"></textarea>
                    </div>
                </fieldset>
            </form>
        </div>
        <div class="modal-footer">
            <button type="submit" form="new-gold-form" class="btn-primary">حفظ الفاتورة</button>
            <button type="button" class="btn-secondary" onclick="window.print()">طباعة</button>
        </div>
    </div>
</div>

<!-- ============ مودل فاتورة ذهن كسر ============ -->
<div id="scrapGoldModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>فاتورة شراء ذهن كسر</h2>
            <span class="close" onclick="closeModal('scrapGoldModal')">&times;</span>
        </div>
        <div class="modal-body">
            <div id="scrap-gold-errors" class="alert-errors" style="display: none;"></div>
            <form id="scrap-gold-form" method="POST" action="{{ route('purchases.store-customer') }}">
                @csrf
                <fieldset>
                    <legend>المعلومات الأساسية</legend>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="scrap-customer">العميل <span class="required">*</span></label>
                            <select id="scrap-customer" name="customer_id" required>
                                <option value="">اختر العميل</option>
                            </select>
                            <span class="error-text" id="error-scrap-customer"></span>
                        </div>
                        <div class="form-group">
                            <label for="scrap-purchase-date">تاريخ الشراء <span class="required">*</span></label>
                            <input type="date" id="scrap-purchase-date" name="transaction_date" required>
                            <span class="error-text" id="error-scrap-purchase-date"></span>
                        </div>
                        <div class="form-group">
                            <label for="scrap-warehouse">المخزن <span class="required">*</span></label>
                            <select id="scrap-warehouse" name="warehouse_id" required>
                                <option value="">اختر المخزن</option>
                            </select>
                            <span class="error-text" id="error-scrap-warehouse"></span>
                        </div>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>بنود الفاتورة</legend>
                    <div class="table-wrapper">
                        <table id="scrap-gold-items-table">
                            <thead>
                                <tr>
                                    <th>العيار</th>
                                    <th>الوزن (جرام)</th>
                                    <th>سعر الشراء/جرام</th>
                                    <th>إجمالي السطر</th>
                                    <th>إجراء</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="item-row">
                                    <td>
                                        <select class="purity">
                                            <option value="24">24 عيار</option>
                                            <option value="22">22 عيار</option>
                                            <option value="21">21 عيار</option>
                                            <option value="18">18 عيار</option>
                                        </select>
                                    </td>
                                    <td><input type="number" class="weight" step="0.01" placeholder="0.00"></td>
                                    <td><input type="number" class="price-per-gram" step="0.01" placeholder="0.00"></td>
                                    <td class="line-total">0.00</td>
                                    <td><button type="button" class="btn-remove">حذف</button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <button type="button" class="btn-add-row" onclick="addRow('scrap-gold-items-table')">+ إضافة بند جديد</button>
                </fieldset>

                <fieldset>
                    <legend>الإجماليات والدفع</legend>
                    <div class="form-grid totals-grid">
                        <div class="form-group">
                            <label for="scrap-grand-total">الإجمالي النهائي</label>
                            <input type="text" id="scrap-grand-total" value="0.00" readonly>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>طريقة التسوية</label>
                        <div class="radio-group">
                            <label><input type="radio" name="settlement-method" value="cash" checked> دفع نقدي</label>
                            <label><input type="radio" name="settlement-method" value="balance"> تسوية من رصيد العميل</label>
                        </div>
                    </div>

                    <div id="cash-payment-fields" class="form-grid totals-grid">
                        <div class="form-group">
                            <label for="scrap-amount-paid">المبلغ المدفوع</label>
                            <input type="number" id="scrap-amount-paid" name="paid_amount" value="0" step="0.01">
                        </div>
                        <div class="form-group">
                            <label for="scrap-payment-account">الصندوق </label>
                            <select id="scrap-payment-account" name="cash_account_id">
                                <option value="">اختر الصندوق </option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group full-width">
                        <label for="scrap-notes">ملاحظات</label>
                        <textarea id="scrap-notes" name="notes" rows="3"></textarea>
                    </div>
                </fieldset>
            </form>
        </div>
        <div class="modal-footer">
            <button type="submit" form="scrap-gold-form" class="btn-primary">حفظ الفاتورة</button>
            <button type="button" class="btn-secondary" onclick="window.print()">طباعة</button>
        </div>
    </div>
</div>

@push('scripts')


<script src="{{ asset('js/purchases.js') }}"></script>
@endpush

@endsection