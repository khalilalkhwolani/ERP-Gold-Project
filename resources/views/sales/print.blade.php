<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>فاتورة مبيعات - {{ $transaction->TransactionNumber }}</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Arabic Font -->
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        * {
            font-family: 'Noto Sans Arabic', sans-serif;
        }
        
        body {
            background: white;
            color: #333;
            line-height: 1.6;
        }
        
        .invoice-container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 20mm;
            background: white;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .company-header {
            text-align: center;
            border-bottom: 3px solid #007bff;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .company-name {
            font-size: 2.5rem;
            font-weight: 700;
            color: #007bff;
            margin-bottom: 10px;
        }
        
        .company-details {
            font-size: 1rem;
            color: #666;
            line-height: 1.4;
        }
        
        .invoice-title {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 30px;
            border-radius: 8px;
        }
        
        .invoice-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 5px 0;
            border-bottom: 1px dotted #ddd;
        }
        
        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .info-label {
            font-weight: 600;
            color: #495057;
            min-width: 120px;
        }
        
        .info-value {
            color: #007bff;
            font-weight: 500;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            font-size: 0.9rem;
        }
        
        .items-table th {
            background: #007bff;
            color: white;
            padding: 12px 8px;
            text-align: center;
            font-weight: 600;
            border: 1px solid #0056b3;
        }
        
        .items-table td {
            padding: 10px 8px;
            text-align: center;
            border: 1px solid #dee2e6;
            vertical-align: middle;
        }
        
        .items-table tbody tr:nth-child(even) {
            background: #f8f9fa;
        }
        
        .items-table tbody tr:hover {
            background: #e3f2fd;
        }
        
        .item-code {
            font-weight: 600;
            color: #007bff;
        }
        
        .item-name {
            text-align: right;
            font-weight: 500;
        }
        
        .purity-badge {
            background: #6c757d;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .weight-cell {
            font-weight: 600;
            color: #28a745;
        }
        
        .price-cell {
            font-weight: 500;
            color: #495057;
        }
        
        .total-cell {
            font-weight: 700;
            color: #28a745;
            font-size: 1.05em;
        }
        
        .summary-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            border: 2px solid #007bff;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px dotted #ddd;
        }
        
        .summary-row:last-child {
            border-bottom: none;
            border-top: 2px solid #007bff;
            margin-top: 10px;
            padding-top: 15px;
            font-size: 1.2rem;
            font-weight: 700;
        }
        
        .summary-label {
            color: #495057;
            font-weight: 500;
        }
        
        .summary-value {
            color: #007bff;
            font-weight: 600;
        }
        
        .grand-total {
            color: #28a745 !important;
            font-size: 1.3rem !important;
        }
        
        .footer-section {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #007bff;
            text-align: center;
            color: #666;
        }
        
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
            padding-top: 30px;
        }
        
        .signature-box {
            text-align: center;
            min-width: 200px;
        }
        
        .signature-line {
            border-top: 2px solid #333;
            margin-top: 40px;
            padding-top: 10px;
            font-weight: 600;
        }
        
        @media print {
            body {
                margin: 0;
                padding: 0;
                background: white;
            }
            
            .invoice-container {
                box-shadow: none;
                margin: 0;
                padding: 15mm;
                max-width: none;
            }
            
            .no-print {
                display: none !important;
            }
            
            .page-break {
                page-break-before: always;
            }
        }
        
        @media (max-width: 768px) {
            .invoice-container {
                padding: 15px;
                margin: 10px;
            }
            
            .company-name {
                font-size: 2rem;
            }
            
            .items-table {
                font-size: 0.8rem;
            }
            
            .items-table th,
            .items-table td {
                padding: 6px 4px;
            }
            
            .signature-section {
                flex-direction: column;
                gap: 30px;
            }
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <!-- Print Button -->
        <div class="no-print text-center mb-4">
            <button type="button" class="btn btn-primary btn-lg" onclick="window.print()">
                <i class="fas fa-print me-2"></i>
                طباعة الفاتورة
            </button>
            <button type="button" class="btn btn-secondary btn-lg ms-2" onclick="window.close()">
                <i class="fas fa-times me-2"></i>
                إغلاق
            </button>
        </div>

        <!-- Company Header -->
        <div class="company-header">
            <div class="company-name">
                {{ config('app.name', 'نظام إدارة الذهب') }}
            </div>
            <div class="company-details">
                العنوان: صنعاء - اليمن | الهاتف: +967 1 234567 | البريد الإلكتروني: info@goldtrading.com
            </div>
        </div>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th width="12%">كود الصنف</th>
                    <th width="25%">اسم المنتج</th>
                    <th width="10%">العيار</th>
                    <th width="12%">الوزن الصافي</th>
                    <th width="12%">سعر الذهب/جرام</th>
                    <th width="10%">المصنعية</th>
                    {{-- <th width="10%">الأحجار</th> --}}
                    <th width="13%">الإجمالي</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaction->details as $detail)
                <tr>
                    <td class="item-code">{{ $detail->inventoryItem->ItemCode ?? 'غير محدد' }}</td>
                    <td class="item-name">
                        {{ $detail->inventoryItem->product->ProductName ?? 'غير محدد' }}
                        @if($detail->inventoryItem->product->ProductCode)
                            <br><small style="color: #666;">{{ $detail->inventoryItem->product->ProductCode }}</small>
                        @endif
                    </td>
                    <td>
                        @php
                            $purityName = 'غير محدد';
                            if ($detail->inventoryItem->product->PurityID) {
                                $purity = \App\Models\Category::find($detail->inventoryItem->product->PurityID);
                                $purityName = $purity ? $purity->CategoryName : 'غير محدد';
                            }
                        @endphp
                        <span class="purity-badge">{{ $purityName }}</span>
                    </td>
                    <td class="weight-cell">{{ number_format($detail->Weight ?? 0, 3) }} جرام</td>
                    <td class="price-cell">{{ number_format($detail->UnitPrice ?? 0, 2) }}</td>
                    <td class="price-cell">{{ number_format($detail->inventoryItem->LaborCost ?? 0, 2) }}</td>
                    {{-- <td class="price-cell">{{ number_format($detail->inventoryItem->StonePrice ?? 0, 2) }}</td> --}}
                    <td class="total-cell">{{ number_format($detail->LineTotal, 2) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: #666; padding: 30px;">
                        لا توجد أصناف في هذه الفاتورة
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Summary Section -->
        <div class="summary-section">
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
                $paidAmount = $transaction->payments->sum('Amount');
                $remainingAmount = $transaction->TotalAmount - $paidAmount;
            @endphp

            <div class="summary-row">
                <span class="summary-label">عدد الأصناف:</span>
                <span class="summary-value">{{ $transaction->details->count() }}</span>
            </div>

            <div class="summary-row">
                <span class="summary-label">إجمالي الوزن:</span>
                <span class="summary-value">{{ number_format($totalWeight, 3) }} جرام</span>
            </div>

            <div class="summary-row">
                <span class="summary-label">قيمة الذهب:</span>
                <span class="summary-value">{{ number_format($totalGoldValue, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</span>
            </div>

            <div class="summary-row">
                <span class="summary-label">إجمالي المصنعية:</span>
                <span class="summary-value">{{ number_format($totalLabor, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</span>
            </div>

            {{-- 
            @if($totalStones > 0)
            <div class="summary-row">
                <span class="summary-label">إجمالي الأحجار:</span>
                <span class="summary-value">{{ number_format($totalStones, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</span>
            </div>
            @endif
            --}}

            <div class="summary-row">
                <span class="summary-label">الإجمالي النهائي:</span>
                <span class="summary-value grand-total">{{ number_format($transaction->TotalAmount, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</span>
            </div>

            @if($paidAmount > 0)
            <div class="summary-row">
                <span class="summary-label">المبلغ المدفوع:</span>
                <span class="summary-value" style="color: #17a2b8;">{{ number_format($paidAmount, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</span>
            </div>

            <div class="summary-row">
                <span class="summary-label">المبلغ المتبقي:</span>
                <span class="summary-value" style="color: #ffc107;">{{ number_format($remainingAmount, 2) }} {{ $transaction->currency->CurrencyCode ?? 'ر.ي' }}</span>
            </div>
            @endif
        </div>

        <!-- Notes Section -->
        @if($transaction->Notes)
        <div style="margin-top: 30px; padding: 20px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px;">
            <h6 style="color: #856404; margin-bottom: 10px;">
                <i class="fas fa-sticky-note me-2"></i>
                ملاحظات:
            </h6>
            <p style="color: #856404; margin: 0; line-height: 1.6;">{{ $transaction->Notes }}</p>
        </div>
        @endif

        <!-- Signature Section -->
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line">توقيع العميل</div>
            </div>
            <div class="signature-box">
                <div class="signature-line">توقيع المندوب</div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer-section">
            <p style="margin: 0; font-size: 0.9rem;">
                <strong>شكراً لتعاملكم معنا</strong><br>
                تم إنشاء هذه الفاتورة بواسطة نظام إدارة الذهب - {{ now()->format('Y-m-d H:i:s') }}
            </p>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Auto print when page loads (optional)
        // window.onload = function() {
        //     setTimeout(function() {
        //         window.print();
        //     }, 1000);
        // };

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            if (e.key === 'Escape') {
                window.close();
            }
        });
    </script>
</body>
</html>

        <!-- Invoice Title -->
        <div class="invoice-title">
            <i class="fas fa-file-invoice me-2"></i>
            فاتورة مبيعات
        </div>

        <!-- Invoice Information -->
        <div class="invoice-info">
            <div class="row">
                <div class="col-md-6">
                    <div class="info-row">
                        <span class="info-label">رقم الفاتورة:</span>
                        <span class="info-value">{{ $transaction->TransactionNumber }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">تاريخ الفاتورة:</span>
                        <span class="info-value">{{ \Carbon\Carbon::parse($transaction->TransactionDate)->format('Y-m-d H:i') }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">العملة:</span>
                        <span class="info-value">{{ $transaction->currency->CurrencyName ?? 'ريال يمني' }}</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="info-row">
                        <span class="info-label">العميل:</span>
                        <span class="info-value">{{ $transaction->account->AccountName ?? 'غير محدد' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">رقم الهاتف:</span>
                        <span class="info-value">{{ $transaction->account->PhoneNumber ?? 'غير محدد' }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">المستخدم:</span>
                        <span class="info-value">{{ $transaction->user->name ?? 'غير محدد' }}</span>
                    </div>
                </div>
            </div>
        </div>
