@extends('layouts.app')
@section('title', 'إضافة دفعة جديدة')

@push('head')
<style>
    .payment-container {
        max-width: 1000px;
        margin: 0 auto;
        padding: 20px;
    }
    
    .payment-card {
        background: white;
        border-radius: 15px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        overflow: hidden;
        margin-bottom: 20px;
    }
    
    .payment-header {
        background: linear-gradient(135deg, #041F28 0%, #0A3A4A 100%);
        color: white;
        padding: 25px;
        text-align: center;
    }
    
    .payment-header h1 {
        margin: 0;
        font-size: 1.8rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 15px;
    }
    
    .payment-body {
        padding: 30px;
    }
    
    .form-section {
        background: #f8f9fa;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 25px;
        border: 1px solid #e9ecef;
    }
    
    .section-title {
        color: #041F28;
        font-size: 1.2rem;
        font-weight: 600;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }
    
    .form-group {
        display: flex;
        flex-direction: column;
    }
    
    .form-label {
        font-weight: 600;
        color: #374151;
        margin-bottom: 8px;
        font-size: 0.95rem;
    }
    
    .form-control {
        padding: 12px 15px;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 1rem;
        transition: all 0.3s ease;
        background: white;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #041F28;
        box-shadow: 0 0 0 3px rgba(4, 31, 40, 0.1);
    }
    
    .btn-group {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin-top: 30px;
    }
    
    .btn {
        padding: 12px 30px;
        border-radius: 8px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
        font-size: 1rem;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #041F28 0%, #0A3A4A 100%);
        color: white;
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(4, 31, 40, 0.3);
    }
    
    .btn-secondary {
        background: #6c757d;
        color: white;
    }
    
    .btn-secondary:hover {
        background: #5a6268;
        transform: translateY(-2px);
    }
    
    .alert {
        padding: 15px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .alert-info {
        background: #e3f2fd;
        color: #0277bd;
        border: 1px solid #bbdefb;
    }
    
    .alert-danger {
        background: #ffebee;
        color: #c62828;
        border: 1px solid #ffcdd2;
    }
    
    .invoice-info {
        background: #e8f5e8;
        border: 1px solid #c8e6c9;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 20px;
    }
    
    .invoice-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-top: 10px;
    }
    
    .invoice-detail {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .invoice-detail .label {
        font-weight: 600;
        color: #2e7d32;
    }
    
    .invoice-detail .value {
        font-weight: 700;
        color: #1b5e20;
    }
    
    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
        
        .payment-container {
            padding: 10px;
        }
        
        .payment-body {
            padding: 20px;
        }
        
        .btn-group {
            flex-direction: column;
        }
    }
</style>
@endpush

@section('content')
<div class="payment-container">
    @php
        $type = $type ?? 'receipt';
        $isReceipt = $type === 'receipt';
        $isDisbursement = $type === 'disbursement';
        $isTransfer = $type === 'transfer';
        $titleMap = [
            'receipt' => 'إضافة سند قبض',
            'disbursement' => 'إضافة سند صرف',
            'transfer' => 'تحويل بين الحسابات',
        ];
        $iconMap = [
            'receipt' => 'fas fa-hand-holding-usd',
            'disbursement' => 'fas fa-cash-register',
            'transfer' => 'fas fa-exchange-alt',
        ];
        $typeTitle = $titleMap[$type] ?? 'إضافة دفعة جديدة';
        $typeIcon = $iconMap[$type] ?? 'fas fa-money-bill-wave';
        $fromLabel = $isReceipt ? 'من حساب (العميل)' : ($isDisbursement ? 'من حساب (الصندوق/البنك)' : 'من حساب التحويل');
        $toLabel = $isReceipt ? 'إلى حساب (الصندوق/البنك)' : ($isDisbursement ? 'إلى حساب (المورد)' : 'إلى حساب التحويل');
    @endphp
    <div class="payment-card">
        <div class="payment-header">
            <h1>
                <i class="{{ $typeIcon }}"></i>
                {{ $typeTitle }}
            </h1>
        </div>
        
        <div class="payment-body">
            <div class="btn-group" style="justify-content: center; margin-bottom: 20px; gap: 10px;">
                <a href="{{ route('payments.create') }}" class="btn {{ $isReceipt ? 'btn-primary' : 'btn-secondary' }}">
                    <i class="fas fa-hand-holding-usd"></i>
                    سند قبض
                </a>
                <a href="{{ route('payments.disbursement.create') }}" class="btn {{ $isDisbursement ? 'btn-primary' : 'btn-secondary' }}">
                    <i class="fas fa-cash-register"></i>
                    سند صرف
                </a>
                <a href="{{ route('payments.transfer.create') }}" class="btn {{ $isTransfer ? 'btn-primary' : 'btn-secondary' }}">
                    <i class="fas fa-exchange-alt"></i>
                    تحويل بين الحسابات
                </a>
            </div>
            @if($errors->any())
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <strong>يرجى تصحيح الأخطاء التالية:</strong>
                        <ul style="margin: 5px 0 0 0; padding-right: 20px;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('payments.store') }}" id="paymentForm">
                @csrf

                <!-- نوع العملية (مخفي - افتراضي receipt) -->
                <input type="hidden" name="type" value="receipt">
                


                <!-- اختيار الفاتورة -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-file-invoice"></i>
                        اختيار الفاتورة (اختياري)
                    </h3>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            <strong>سند قبض:</strong> استلام مبلغ من عميل إلى الصندوق/البنك<br>
                            يمكنك ربط السند بفاتورة محددة أو إضافة سند عام
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">اختر الفاتورة (اختياري)</label>
                        <select name="transaction_id" class="form-control" id="invoice_select">
                            <option value="">-- دفعة عامة (بدون فاتورة) --</option>
                            @if(isset($openInvoices))
                                @foreach($openInvoices as $invoice)
                                    <option value="{{ $invoice->TransactionID }}"
                                            data-total="{{ $invoice->TotalAmount }}"
                                            data-paid="{{ $invoice->PaidAmount ?? 0 }}"
                                            data-remaining="{{ $invoice->TotalAmount - ($invoice->PaidAmount ?? 0) }}"
                                            data-currency="{{ $invoice->CurrencyName ?? 'ريال يمني' }}"
                                            data-customer="{{ $invoice->AccountName ?? 'غير محدد' }}">
                                        {{ $invoice->TransactionNumber }} - 
                                        {{ $invoice->AccountName ?? 'غير محدد' }} - 
                                        متبقي: {{ number_format($invoice->TotalAmount - ($invoice->PaidAmount ?? 0), 2) }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                    
                    <div id="invoice_info" class="invoice-info" style="display: none;">
                        <h4 id="invoice_title">معلومات الفاتورة</h4>
                        <div class="invoice-details">
                            <div class="invoice-detail">
                                <span class="label">العميل/المورد:</span>
                                <span class="value" id="invoice_customer">-</span>
                            </div>
                            <div class="invoice-detail">
                                <span class="label">إجمالي الفاتورة:</span>
                                <span class="value" id="invoice_total">-</span>
                            </div>
                            <div class="invoice-detail">
                                <span class="label">المبلغ المدفوع:</span>
                                <span class="value" id="invoice_paid">-</span>
                            </div>
                            <div class="invoice-detail">
                                <span class="label">المبلغ المتبقي:</span>
                                <span class="value" id="invoice_remaining">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- تفاصيل الدفعة -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="fas fa-money-check-alt"></i>
                        تفاصيل الدفعة
                    </h3>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <div>
                            <strong>ملاحظة:</strong> سيتم إنشاء قيد محاسبي تلقائياً (مدين: الصندوق/البنك، دائن: العميل/المورد)
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">المبلغ *</label>
                            <input type="number" name="amount" class="form-control" id="amount_input"
                                   step="0.01" min="0.01" placeholder="2500000"
                                   value="{{ old('amount') }}" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">تاريخ الدفع *</label>
                            <input type="date" name="payment_date" class="form-control"
                                   value="{{ old('payment_date', '2025-09-19') }}" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">من حساب (العميل/المورد) *</label>
                            <select name="from_account_id" class="form-control" required>
                                <option value="">-- اختر العميل/المورد --</option>
                                @if(isset($customersAndSuppliers))
                                    @foreach($customersAndSuppliers as $account)
                                        <option value="{{ $account->AccountID }}"
                                                {{ old('from_account_id') == $account->AccountID ? 'selected' : '' }}>
                                            {{ $account->AccountName }} ({{ $account->AccountType == 'Customer' ? 'عميل' : 'مورد' }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">إلى حساب (الصندوق/البنك) *</label>
                            <select name="to_account_id" class="form-control" required>
                                <option value="">-- اختر الصندوق/البنك --</option>
                                @if(isset($cashAccounts))
                                    @foreach($cashAccounts as $account)
                                        <option value="{{ $account->AccountID }}"
                                                {{ old('to_account_id') == $account->AccountID ? 'selected' : '' }}>
                                            {{ $account->AccountName }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">العملة *</label>
                            <select name="currency_id" class="form-control" required>
                                <option value="">-- اختر العملة --</option>
                                @if(isset($currencies))
                                    @foreach($currencies as $currency)
                                        <option value="{{ $currency->CurrencyID }}"
                                                {{ old('currency_id') == $currency->CurrencyID ? 'selected' : '' }}>
                                            {{ $currency->CurrencyName }} ({{ $currency->CurrencyCode }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="form-group">
                            <!-- مساحة فارغة للتوازن -->
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">الوصف</label>
                        <textarea name="description" class="form-control" rows="3"
                                  placeholder="وصف الدفعة (اختياري)">{{ old('description') }}</textarea>
                    </div>
                </div>

                <!-- أزرار الحفظ -->
                <div class="btn-group">
                    <a href="{{ route('payments.index') }}" class="btn btn-secondary">
                        <i class="fas fa-times"></i>
                        إلغاء
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        حفظ الدفعة
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const invoiceSelect = document.getElementById('invoice_select');
    const invoiceInfo = document.getElementById('invoice_info');
    const amountInput = document.getElementById('amount_input');

    if (invoiceSelect) {
        invoiceSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];

            if (selectedOption.value) {
                // عرض معلومات الفاتورة
                const total = parseFloat(selectedOption.dataset.total);
                const paid = parseFloat(selectedOption.dataset.paid);
                const remaining = parseFloat(selectedOption.dataset.remaining);
                const customer = selectedOption.dataset.customer;
                const currency = selectedOption.dataset.currency;

                document.getElementById('invoice_customer').textContent = customer;
                document.getElementById('invoice_total').textContent = total.toLocaleString() + ' ريال';
                document.getElementById('invoice_paid').textContent = paid.toLocaleString() + ' ريال';
                document.getElementById('invoice_remaining').textContent = remaining.toLocaleString() + ' ريال';

                // تحديد الحد الأقصى للمبلغ
                amountInput.max = remaining;
                amountInput.value = remaining;

                invoiceInfo.style.display = 'block';
            } else {
                invoiceInfo.style.display = 'none';
                amountInput.removeAttribute('max');
                amountInput.value = '';
            }
        });
    }
});
</script>
@endsection
