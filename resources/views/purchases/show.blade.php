@extends('layouts.app')

@section('title', 'تفاصيل فاتورة الشراء')

@push('head')
    <style>
        .invoice-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem; border-radius: 0.5rem; }
        .invoice-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin: 1rem 0; }
        .info-box { background: #f8f9fa; padding: 1rem; border-radius: 0.5rem; border-right: 3px solid #667eea; }
        .info-label { color: #666; font-size: 0.9rem; margin-bottom: 0.25rem; }
        .info-value { font-weight: bold; font-size: 1.1rem; }
        .badge-status { padding: 0.5rem 1rem; border-radius: 2rem; font-weight: bold; }
        .status-paid { background: #d4edda; color: #155724; }
        .status-partial { background: #fff3cd; color: #856404; }
        .status-pending { background: #f8d7da; color: #721c24; }
        .items-table { margin: 1.5rem 0; }
        .items-table table { width: 100%; border-collapse: collapse; }
        .items-table th { background: #f8f9fa; padding: 0.75rem; text-align: right; border-bottom: 2px solid #dee2e6; }
        .items-table td { padding: 0.75rem; border-bottom: 1px solid #dee2e6; }
        .summary-section { background: #f8f9fa; padding: 1.5rem; border-radius: 0.5rem; margin: 1rem 0; }
        .summary-row { display: flex; justify-content: space-between; padding: 0.5rem 0; }
        .summary-row.total { border-top: 2px solid #dee2e6; font-weight: bold; font-size: 1.1rem; margin-top: 0.5rem; padding-top: 1rem; }
    </style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="text-primary mb-1">
                        <i class="fas fa-file-invoice me-2"></i>
                        تفاصيل فاتورة الشراء
                    </h2>
                </div>
                <div>
                    <a href="{{ route('purchases.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-right me-1"></i>
                        العودة
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <!-- رأس الفاتورة -->
            <div class="invoice-header">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h3 style="margin: 0; margin-bottom: 0.5rem;">{{ $purchase->TransactionNumber }}</h3>
                        <p style="margin: 0; opacity: 0.9;">{{ $purchase->TransactionDate->format('Y-m-d') }}</p>
                    </div>
                    <div style="text-align: left;">
                        @php
                            $paidAmount = $purchase->PaidAmount ?? 0;
                            $totalAmount = $purchase->TotalAmount ?? 0;
                            $statusClass = 'status-pending';
                            $statusText = 'معلقة';
                            
                            if($totalAmount > 0) {
                                if($paidAmount >= $totalAmount) {
                                    $statusClass = 'status-paid';
                                    $statusText = 'مدفوعة بالكامل';
                                } elseif($paidAmount > 0) {
                                    $statusClass = 'status-partial';
                                    $statusText = 'مدفوعة جزئياً';
                                }
                            }
                        @endphp
                        <span class="badge-status {{ $statusClass }}">{{ $statusText }}</span>
                    </div>
                </div>
            </div>

            <!-- معلومات الفاتورة -->
            <div class="invoice-info">
                <div class="info-box">
                    <div class="info-label">نوع الفاتورة</div>
                    <div class="info-value">
                        @if(strpos($purchase->TransactionNumber, 'PUR') === 0)
                            <span class="badge bg-primary">شراء من مورد</span>
                        @else
                            <span class="badge bg-info">شراء كسر</span>
                        @endif
                    </div>
                </div>
                <div class="info-box">
                    <div class="info-label">المورد/العميل</div>
                    <div class="info-value">{{ $purchase->account->AccountName ?? 'غير محدد' }}</div>
                </div>
                <div class="info-box">
                    <div class="info-label">التاريخ</div>
                    <div class="info-value">{{ $purchase->TransactionDate->format('Y-m-d') }}</div>
                </div>
                <div class="info-box">
                    <div class="info-label">المستخدم</div>
                    <div class="info-value">{{ $purchase->user->FullName ?? 'غير محدد' }}</div>
                </div>
            </div>

            <!-- البنود -->
            <div class="items-table">
                <h4 style="margin-bottom: 1rem;">بنود الفاتورة</h4>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>المنتج</th>
                            <th>الكمية</th>
                            <th>الوزن (جرام)</th>
                            <th>السعر/جرام</th>
                            <th>أجرة/تكلفة</th>
                            <th>الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($purchase->details as $index => $detail)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $detail->inventoryItem->product->ProductName ?? 'غير محدد' }}</td>
                            <td>{{ $detail->Quantity }}</td>
                            <td>{{ number_format($detail->Weight, 2) }}</td>
                            <td>{{ number_format($detail->GoldPricePerGram, 2) }}</td>
                            <td>{{ number_format($detail->LaborCost + $detail->StonePrice, 2) }}</td>
                            <td><strong>{{ number_format($detail->LineTotal, 2) }}</strong></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- الملخص المالي -->
            <div class="summary-section">
                <div class="summary-row">
                    <span>الإجمالي:</span>
                    <span>{{ number_format($totalAmount, 2) }} ريال</span>
                </div>
                <div class="summary-row">
                    <span>المبلغ المدفوع:</span>
                    <span>{{ number_format($paidAmount, 2) }} ريال</span>
                </div>
                <div class="summary-row total">
                    <span>المتبقي:</span>
                    <span>{{ number_format(max(0, $totalAmount - $paidAmount), 2) }} ريال</span>
                </div>
            </div>

            <!-- الملاحظات -->
            @if($purchase->Notes)
            <div style="background: #e7f3ff; border-right: 3px solid #2196F3; padding: 1rem; border-radius: 0.5rem; margin: 1rem 0;">
                <strong>ملاحظات:</strong>
                <p style="margin: 0.5rem 0 0 0;">{{ $purchase->Notes }}</p>
            </div>
            @endif

            <!-- الإجراءات -->
            <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                <form method="POST" action="{{ route('purchases.destroy', $purchase->TransactionID) }}" onsubmit="return confirm('هل متأكد من حذف هذه الفاتورة؟')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash me-1"></i>
                        حذف الفاتورة
                    </button>
                </form>
                <button type="button" class="btn btn-primary" onclick="window.print()">
                    <i class="fas fa-print me-1"></i>
                    طباعة
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
