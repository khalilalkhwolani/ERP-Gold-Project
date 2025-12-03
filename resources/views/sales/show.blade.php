@extends('layouts.app')

@section('title', 'تفاصيل فاتورة المبيعات')

@section('content')
<div class="container-fluid">
    <!-- Header Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="text-primary mb-1">
                        <i class="fas fa-file-invoice me-2"></i>
                        تفاصيل فاتورة المبيعات
                    </h2>
                    <!-- <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('sales.index') }}">المبيعات</a></li>
                            <li class="breadcrumb-item active">تفاصيل الفاتورة</li>
                        </ol>
                    </nav> -->
                </div>
                <div class="btn-group">
                    <a href="{{ route('payments.create', ['transaction_id' => $transaction->TransactionID]) }}"
                       class="btn btn-primary">
                        <i class="fas fa-plus me-1"></i>
                        إضافة دفعة
                    </a>
                    <button type="button" class="btn btn-success" onclick="printInvoice()">
                        <i class="fas fa-print me-1"></i>
                        طباعة
                    </button>
                    <button type="button" class="btn btn-warning" onclick="editInvoice()">
                        <i class="fas fa-edit me-1"></i>
                        تعديل
                    </button>
                    <a href="{{ route('sales.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-right me-1"></i>
                        العودة
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoice Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card border-primary">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        معلومات الفاتورة
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td class="fw-bold text-muted">رقم الفاتورة:</td>
                                    <td class="text-primary fw-bold" id="invoiceNumber">{{ $transaction->TransactionNumber }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-muted">تاريخ الفاتورة:</td>
                                    <td>{{ \Carbon\Carbon::parse($transaction->TransactionDate)->format('Y-m-d H:i') }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-muted">العملة:</td>
                                    <td>{{ $transaction->currency->CurrencyName ?? 'ريال يمني' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-muted">المستخدم:</td>
                                    <td>{{ $transaction->user->name ?? 'غير محدد' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td class="fw-bold text-muted">العميل:</td>
                                    <td class="fw-bold">{{ $transaction->account->AccountName ?? 'غير محدد' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-muted">رقم الهاتف:</td>
                                    <td>{{ $transaction->account->PhoneNumber ?? 'غير محدد' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-muted">العنوان:</td>
                                    <td>{{ $transaction->account->Address ?? 'غير محدد' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-muted">الحالة:</td>
                                    <td>
                                        <span class="badge bg-success">مكتملة</span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    @if($transaction->Notes)
                    <div class="mt-3">
                        <h6 class="text-muted">ملاحظات:</h6>
                        <div class="alert alert-info">
                            <i class="fas fa-sticky-note me-2"></i>
                            {{ $transaction->Notes }}
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-success">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-calculator me-2"></i>
                        ملخص مالي
                    </h5>
                </div>
                <div class="card-body">
                    @php
                        $paidAmount = $transaction->payments->sum('Amount');
                        $remainingAmount = $transaction->TotalAmount - $paidAmount;
                        $paymentStatus = $paidAmount <= 0 ? 'unpaid' : ($paidAmount >= $transaction->TotalAmount ? 'paid' : 'partial');
                    @endphp

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">إجمالي الفاتورة:</span>
                        <strong class="text-success">{{ number_format($transaction->TotalAmount, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">المبلغ المدفوع:</span>
                        <strong class="text-info">{{ number_format($paidAmount, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">المبلغ المتبقي:</span>
                        <strong class="text-warning">{{ number_format($remainingAmount, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</strong>
                    </div>

                    <hr>

                    <div class="text-center">
                        <span class="text-muted">حالة الدفع:</span><br>
                        @if($paymentStatus === 'paid')
                            <span class="badge bg-success fs-6 mt-1">مدفوع بالكامل</span>
                        @elseif($paymentStatus === 'partial')
                            <span class="badge bg-warning fs-6 mt-1">مدفوع جزئياً</span>
                        @else
                            <span class="badge bg-danger fs-6 mt-1">غير مدفوع</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Invoice Items -->
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0">
                <i class="fas fa-boxes me-2"></i>
                أصناف الفاتورة
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="15%">كود الصنف</th>
                            <th width="25%">اسم المنتج</th>
                            <th width="10%">العيار</th>
                            <th width="10%">الوزن الصافي</th>
                            <th width="12%">سعر الذهب/جرام</th>
                            <th width="10%">المصنعية</th>
                            {{-- <th width="10%">سعر الأحجار</th> --}}
                            <th width="12%">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaction->details as $detail)
                        <tr>
                            <td>
                                <strong class="text-primary">{{ $detail->inventoryItem->ItemCode ?? 'غير محدد' }}</strong>
                            </td>
                            <td>
                                <div>
                                    {{ $detail->inventoryItem->product->ProductName ?? 'غير محدد' }}
                                    @if($detail->inventoryItem->product->ProductCode)
                                        <br><small class="text-muted">{{ $detail->inventoryItem->product->ProductCode }}</small>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @php
                                    $purityName = 'غير محدد';
                                    if ($detail->inventoryItem->product->PurityID) {
                                        $purity = \App\Models\Category::find($detail->inventoryItem->product->PurityID);
                                        $purityName = $purity ? $purity->CategoryName : 'غير محدد';
                                    }
                                @endphp
                                <span class="badge bg-secondary">{{ $purityName }}</span>
                            </td>
                            <td>
                                <strong>{{ number_format($detail->Weight ?? 0, 3) }} جرام</strong>
                            </td>
                            <td>
                                <strong class="text-warning">{{ number_format($detail->GoldPricePerGram ?? $detail->UnitPrice ?? 0, 2) }}</strong>
                                <small class="text-muted d-block">ريال/جرام</small>
                            </td>
                            <td>
                                {{ number_format($detail->inventoryItem->LaborCost ?? 0, 2) }}
                            </td>
                            {{-- 
                            <td>
                                {{ number_format($detail->inventoryItem->StonePrice ?? 0, 2) }}
                            </td>
                            --}}
                            <td>
                                <strong class="text-success">{{ number_format($detail->LineTotal, 2) }}</strong>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="fas fa-box-open fa-2x mb-2"></i><br>
                                لا توجد أصناف في هذه الفاتورة
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Payments Section -->
    @if($transaction->payments->count() > 0)
    <div class="card mb-4">
        <div class="card-header bg-light">
            <h5 class="mb-0">
                <i class="fas fa-credit-card me-2"></i>
                الدفعات المسجلة
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="15%">تاريخ الدفعة</th>
                            <th width="20%">من حساب</th>
                            <th width="20%">إلى حساب</th>
                            <th width="15%">المبلغ</th>
                            <th width="20%">الوصف</th>
                            <th width="10%">المستخدم</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transaction->payments as $payment)
                        <tr>
                            <td>
                                <small>{{ \Carbon\Carbon::parse($payment->PaymentDate)->format('Y-m-d H:i') }}</small>
                            </td>
                            <td>
                                <strong>{{ $payment->fromAccount->AccountName ?? 'غير محدد' }}</strong>
                            </td>
                            <td>
                                <strong>{{ $payment->toAccount->AccountName ?? 'غير محدد' }}</strong>
                            </td>
                            <td>
                                <strong class="text-success">{{ number_format($payment->Amount, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</strong>
                            </td>
                            <td>
                                <small class="text-muted">{{ $payment->Description ?? 'لا توجد ملاحظات' }}</small>
                            </td>
                            <td>
                                <small>{{ $payment->user->name ?? 'غير محدد' }}</small>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- Summary Totals -->
    <div class="row">
        <div class="col-md-6 offset-md-6">
            <div class="card border-success">
                <div class="card-body">
                    @php
                        $totalWeight = $transaction->details->sum(function($detail) {
                            return $detail->Weight ?? 0;
                        });
                        $totalGoldValue = $transaction->details->sum(function($detail) {
                            return ($detail->Weight ?? 0) * ($detail->UnitPrice ?? 0);
                        });
                        $totalLabor = $transaction->details->sum(function($detail) {
                            return $detail->inventoryItem->LaborCost ?? 0;
                        });
                        $totalStones = $transaction->details->sum(function($detail) {
                            return $detail->inventoryItem->StonePrice ?? 0;
                        });
                    @endphp

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">عدد الأصناف:</span>
                        <strong>{{ $transaction->details->count() }}</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">إجمالي الوزن:</span>
                        <strong>{{ number_format($totalWeight, 3) }} جرام</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">قيمة الذهب:</span>
                        <strong>{{ number_format($totalGoldValue, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">إجمالي المصنعية:</span>
                        <strong>{{ number_format($totalLabor, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</strong>
                    </div>

                    {{-- 
                    @if($totalStones > 0)
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">إجمالي الأحجار:</span>
                        <strong>{{ number_format($totalStones, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</strong>
                    </div>
                    @endif
                    --}}

                    <hr>

                    <div class="d-flex justify-content-between">
                        <span class="h6 text-success">الإجمالي النهائي:</span>
                        <span class="h5 text-success">{{ number_format($transaction->TotalAmount, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .table-borderless td {
        border: none;
        padding: 0.5rem 0.75rem;
    }

    .card-header h5 {
        margin: 0;
    }

    .badge {
        font-size: 0.75rem;
    }

    .btn-group .btn {
        margin: 0 2px;
    }

    @media print {
        .btn-group,
        .breadcrumb {
            display: none !important;
        }

        .card {
            border: 1px solid #dee2e6 !important;
            box-shadow: none !important;
        }

        .card-header {
            background-color: #f8f9fa !important;
            color: #000 !important;
        }
    }

    @media (max-width: 768px) {
        .btn-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .btn-group .btn {
            margin: 0;
        }

        .table-responsive {
            font-size: 0.875rem;
        }
    }
</style>
@endpush

@push('scripts')
<script>
/**
 * طباعة الفاتورة
 */
function printInvoice() {
    const transactionId = {{ $transaction->TransactionID }};
    window.open(`/sales/${transactionId}/print`, '_blank');
}

/**
 * تعديل الفاتورة
 */
function editInvoice() {
    // For now, show info message
    showNotification('Edit function under development', 'info');
}

/**
 * عرض الإشعارات
 */
function showNotification(message, type = 'info', duration = 5000) {
    // Remove existing notifications
    $('.notification-toast').remove();

    const typeClasses = {
        'success': 'bg-success text-white',
        'error': 'bg-danger text-white',
        'warning': 'bg-warning text-dark',
        'info': 'bg-info text-white'
    };

    const icons = {
        'success': 'fas fa-check-circle',
        'error': 'fas fa-exclamation-circle',
        'warning': 'fas fa-exclamation-triangle',
        'info': 'fas fa-info-circle'
    };

    // استخدام نظام التنبيهات الموحد
    if (window.notifications) {
        return window.notifications.show(message, type, duration);
    }

    // fallback للتوافق مع النظام القديم
    console.warn('نظام التنبيهات الموحد غير متاح، استخدام النظام القديم');
    const toast = $(`
        <div class="toast notification-toast position-fixed top-0 end-0 m-3"
             style="z-index: 9999;" role="alert">
            <div class="toast-header ${typeClasses[type]}">
                <i class="${icons[type]} me-2"></i>
                <strong class="me-auto">إشعار</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body ${typeClasses[type]}">
                ${message}
            </div>
        </div>
    `);

    $('body').append(toast);

    // Show toast
    const bsToast = new bootstrap.Toast(toast[0], {
        autohide: true,
        delay: duration
    });
    bsToast.show();

    // Auto remove after duration
    setTimeout(() => {
        toast.remove();
    }, duration + 500);
}

// Initialize page
$(document).ready(function() {
    // Add keyboard shortcuts
    $(document).on('keydown', function(e) {
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            printInvoice();
        }
        if (e.key === 'Escape') {
            window.location.href = '{{ route("sales.index") }}';
        }
    });
});
</script>
@endpush