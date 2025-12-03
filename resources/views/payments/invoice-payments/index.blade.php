@extends('layouts.app')

@section('title', 'نظام مدفوعات الفواتير')

@push('styles')
<style>
    .invoice-info-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 15px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    }

    .invoice-info-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid rgba(255,255,255,0.2);
    }

    .invoice-info-item:last-child {
        border-bottom: none;
    }

    .invoice-info-label {
        font-weight: 600;
        opacity: 0.9;
    }

    .invoice-info-value {
        font-weight: 700;
        font-size: 1.1em;
    }

    .payment-form-card {
        background: white;
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        margin-bottom: 30px;
    }

    .form-group {
        margin-bottom: 25px;
    }

    .form-label {
        font-weight: 600;
        color: #2d3748;
        margin-bottom: 8px;
        display: block;
    }

    .form-control {
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 15px;
        font-size: 14px;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .btn-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        border-radius: 10px;
        padding: 12px 30px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }

    .invoice-selector {
        background: #f8fafc;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 25px;
    }

    .outstanding-amount {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
        padding: 15px;
        border-radius: 10px;
        text-align: center;
        font-weight: 700;
        font-size: 1.2em;
        margin-top: 15px;
    }

    .payment-method-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 10px;
        margin-top: 10px;
    }

    .payment-method-option {
        display: flex;
        align-items: center;
        padding: 10px;
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .payment-method-option:hover {
        border-color: #667eea;
        background: #f7fafc;
    }

    .payment-method-option.selected {
        border-color: #667eea;
        background: #ebf4ff;
    }

    .payment-method-option input[type="radio"] {
        margin-left: 8px;
    }

    .currency-selector {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .loading-spinner {
        display: none;
        text-align: center;
        padding: 20px;
    }

    .alert {
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 20px;
    }

    .alert-success {
        background: #f0fff4;
        border: 1px solid #9ae6b4;
        color: #22543d;
    }

    .alert-danger {
        background: #fed7d7;
        border: 1px solid #feb2b2;
        color: #742a2a;
    }

    .page-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 40px 0;
        margin-bottom: 30px;
        border-radius: 0 0 20px 20px;
    }

    .page-header h1 {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .page-header p {
        font-size: 1.1rem;
        opacity: 0.9;
        margin: 0;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1>
                        <i class="fas fa-credit-card me-3"></i>
                        نظام مدفوعات الفواتير
                    </h1>
                    <p>إدارة شاملة لمدفوعات فواتير المبيعات والمشتريات مع التحكم الكامل في الحسابات والعملات</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="{{ route('payments.index') }}" class="btn btn-light">
                        <i class="fas fa-arrow-right me-2"></i>
                        العودة للمدفوعات
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Alert Messages -->
        <div id="alertContainer"></div>

        <div class="row">
            <!-- Invoice Selection & Info Section -->
            <div class="col-lg-6">
                <!-- Invoice Selector -->
                <div class="invoice-selector">
                    <h5 class="mb-3">
                        <i class="fas fa-file-invoice me-2"></i>
                        اختيار الفاتورة
                    </h5>
                    <select id="invoiceSelect" class="form-control">
                        <option value="">-- اختر الفاتورة --</option>
                        @foreach($openInvoices as $invoice)
                            <option value="{{ $invoice->TransactionID }}" 
                                    data-type="{{ $invoice->TransactionType }}"
                                    data-total="{{ $invoice->TotalAmount }}"
                                    data-paid="{{ $invoice->PaidAmount }}"
                                    data-remaining="{{ $invoice->RemainingAmount }}"
                                    data-currency="{{ $invoice->CurrencyName }}"
                                    data-customer="{{ $invoice->AccountName ?? 'غير محدد' }}">
                                {{ $invoice->TransactionNumber }} -
                                {{ $invoice->AccountName ?? 'غير محدد' }} -
                                {{ number_format($invoice->RemainingAmount, 2) }} {{ $invoice->CurrencyName }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Invoice Information Card -->
                <div id="invoiceInfoCard" class="invoice-info-card" style="display: none;">
                    <h5 class="mb-4">
                        <i class="fas fa-info-circle me-2"></i>
                        معلومات الفاتورة
                    </h5>
                    
                    <div class="invoice-info-item">
                        <span class="invoice-info-label">رقم الفاتورة:</span>
                        <span id="invoiceNumber" class="invoice-info-value">-</span>
                    </div>
                    
                    <div class="invoice-info-item">
                        <span class="invoice-info-label">تاريخ الفاتورة:</span>
                        <span id="invoiceDate" class="invoice-info-value">-</span>
                    </div>
                    
                    <div class="invoice-info-item">
                        <span class="invoice-info-label">اسم العميل/المورد:</span>
                        <span id="customerName" class="invoice-info-value">-</span>
                    </div>
                    
                    <div class="invoice-info-item">
                        <span class="invoice-info-label">إجمالي الفاتورة:</span>
                        <span id="totalAmount" class="invoice-info-value">-</span>
                    </div>
                    
                    <div class="outstanding-amount">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        الرصيد المتبقي: <span id="outstandingBalance">0.00</span>
                    </div>
                </div>
            </div>

            <!-- Payment Form Section -->
            <div class="col-lg-6">
                <div class="payment-form-card">
                    <h5 class="mb-4">
                        <i class="fas fa-money-bill-wave me-2"></i>
                        تفاصيل الدفع
                    </h5>

                    <form id="paymentForm">
                        @csrf
                        <input type="hidden" id="transactionId" name="transaction_id">
                        
                        <!-- Payment Date -->
                        <div class="form-group">
                            <label for="paymentDate" class="form-label">
                                <i class="fas fa-calendar me-2"></i>
                                تاريخ الدفع
                            </label>
                            <input type="date" id="paymentDate" name="payment_date" 
                                   class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>

                        <!-- Amount Paid -->
                        <div class="form-group">
                            <label for="amountPaid" class="form-label">
                                <i class="fas fa-dollar-sign me-2"></i>
                                المبلغ المدفوع
                            </label>
                            <input type="number" id="amountPaid" name="amount" 
                                   class="form-control" step="0.01" min="0.01" 
                                   placeholder="0.00" required>
                        </div>

                        <!-- Payment Method -->
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-credit-card me-2"></i>
                                طريقة الدفع
                            </label>
                            <div class="payment-method-grid">
                                <div class="payment-method-option">
                                    <input type="radio" id="cash" name="payment_method" value="Cash" checked>
                                    <label for="cash">نقداً</label>
                                </div>
                                <div class="payment-method-option">
                                    <input type="radio" id="bankTransfer" name="payment_method" value="Bank Transfer">
                                    <label for="bankTransfer">تحويل بنكي</label>
                                </div>
                                <div class="payment-method-option">
                                    <input type="radio" id="wireTransfer" name="payment_method" value="Wire Transfer">
                                    <label for="wireTransfer">حوالة</label>
                                </div>
                                <div class="payment-method-option">
                                    <input type="radio" id="check" name="payment_method" value="Check">
                                    <label for="check">شيك</label>
                                </div>
                            </div>
                        </div>

                        <!-- Financial Account -->
                        <div class="form-group">
                            <label for="financialAccount" class="form-label">
                                <i class="fas fa-university me-2"></i>
                                الحساب المالي
                            </label>
                            <select id="financialAccount" name="financial_account_id" class="form-control" required>
                                <option value="">-- اختر الحساب --</option>
                                @foreach($cashAccounts as $account)
                                    <option value="{{ $account->AccountID }}">
                                        {{ $account->AccountName }} 
                                        ({{ $account->AccountType == 'Cashbox' ? 'صندوق' : 'بنك' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Currency -->
                        <div class="form-group">
                            <label for="currency" class="form-label">
                                <i class="fas fa-coins me-2"></i>
                                العملة
                            </label>
                            <select id="currency" name="currency_id" class="form-control" required>
                                @foreach($currencies as $currency)
                                    <option value="{{ $currency->CurrencyID }}" 
                                            {{ $currency->IsDefault ? 'selected' : '' }}>
                                        {{ $currency->CurrencyName }} ({{ $currency->CurrencyCode }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Description -->
                        <div class="form-group">
                            <label for="description" class="form-label">
                                <i class="fas fa-comment me-2"></i>
                                وصف الدفعة (اختياري)
                            </label>
                            <textarea id="description" name="description" class="form-control" 
                                      rows="3" placeholder="أدخل وصف للدفعة..."></textarea>
                        </div>

                        <!-- Submit Button -->
                        <div class="text-center">
                            <button type="submit" id="submitBtn" class="btn btn-primary btn-lg" disabled>
                                <i class="fas fa-save me-2"></i>
                                حفظ المدفوعة
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Loading Spinner -->
        <div id="loadingSpinner" class="loading-spinner">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">جاري التحميل...</span>
            </div>
            <p class="mt-2">جاري معالجة الطلب...</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Elements
    const invoiceSelect = document.getElementById('invoiceSelect');
    const invoiceInfoCard = document.getElementById('invoiceInfoCard');
    const paymentForm = document.getElementById('paymentForm');
    const submitBtn = document.getElementById('submitBtn');
    const loadingSpinner = document.getElementById('loadingSpinner');
    const alertContainer = document.getElementById('alertContainer');

    // Payment method selection
    const paymentMethodOptions = document.querySelectorAll('.payment-method-option');
    paymentMethodOptions.forEach(option => {
        option.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            radio.checked = true;

            // Update visual selection
            paymentMethodOptions.forEach(opt => opt.classList.remove('selected'));
            this.classList.add('selected');
        });
    });

    // Invoice selection handler
    invoiceSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];

        if (this.value) {
            // Show invoice info
            showInvoiceInfo(selectedOption);
            enablePaymentForm();
        } else {
            // Hide invoice info
            hideInvoiceInfo();
            disablePaymentForm();
        }
    });

    // Form submission
    paymentForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        await submitPayment();
    });

    function showInvoiceInfo(option) {
        const invoiceData = {
            id: option.value,
            number: option.text.split(' - ')[0],
            type: option.dataset.type,
            total: parseFloat(option.dataset.total),
            paid: parseFloat(option.dataset.paid),
            remaining: parseFloat(option.dataset.remaining),
            currency: option.dataset.currency,
            customer: option.dataset.customer
        };

        // Update invoice info display
        document.getElementById('invoiceNumber').textContent = invoiceData.number;
        document.getElementById('invoiceDate').textContent = new Date().toLocaleDateString('ar-SA');
        document.getElementById('customerName').textContent = invoiceData.customer;
        document.getElementById('totalAmount').textContent =
            formatCurrency(invoiceData.total) + ' ' + invoiceData.currency;
        document.getElementById('outstandingBalance').textContent =
            formatCurrency(invoiceData.remaining) + ' ' + invoiceData.currency;

        // Set form values
        document.getElementById('transactionId').value = invoiceData.id;
        document.getElementById('amountPaid').max = invoiceData.remaining;
        document.getElementById('amountPaid').placeholder =
            'الحد الأقصى: ' + formatCurrency(invoiceData.remaining);

        // Show the card
        invoiceInfoCard.style.display = 'block';
    }

    function hideInvoiceInfo() {
        invoiceInfoCard.style.display = 'none';
    }

    function enablePaymentForm() {
        submitBtn.disabled = false;
        const formInputs = paymentForm.querySelectorAll('input, select, textarea');
        formInputs.forEach(input => input.disabled = false);
    }

    function disablePaymentForm() {
        submitBtn.disabled = true;
        const formInputs = paymentForm.querySelectorAll('input, select, textarea');
        formInputs.forEach(input => {
            if (input.name !== 'payment_date') {
                input.disabled = true;
            }
        });
    }

    async function submitPayment() {
        // Validate form
        if (!validateForm()) {
            return;
        }

        // Show loading
        showLoading(true);
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>جاري الحفظ...';

        try {
            const formData = new FormData(paymentForm);

            const response = await fetch('{{ route("invoice-payments.store") }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const data = await response.json();

            if (data.success) {
                showAlert('تم حفظ المدفوعة بنجاح!', 'success');

                // Update remaining amount
                const remainingAmount = data.payment.remaining_amount;
                document.getElementById('outstandingBalance').textContent =
                    formatCurrency(remainingAmount) + ' ' + getCurrentCurrency();

                // Reset form if fully paid
                if (remainingAmount <= 0) {
                    showAlert('تم سداد الفاتورة بالكامل!', 'success');
                    resetForm();
                } else {
                    // Update max amount for next payment
                    document.getElementById('amountPaid').max = remainingAmount;
                    document.getElementById('amountPaid').value = '';
                    document.getElementById('amountPaid').placeholder =
                        'الحد الأقصى: ' + formatCurrency(remainingAmount);
                }
            } else {
                showAlert(data.message || 'حدث خطأ أثناء حفظ المدفوعة', 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            showAlert('حدث خطأ في الاتصال بالخادم', 'danger');
        } finally {
            showLoading(false);
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save me-2"></i>حفظ المدفوعة';
        }
    }

    function validateForm() {
        const transactionId = document.getElementById('transactionId').value;
        const amount = parseFloat(document.getElementById('amountPaid').value);
        const maxAmount = parseFloat(document.getElementById('amountPaid').max);

        if (!transactionId) {
            showAlert('يجب اختيار الفاتورة أولاً', 'danger');
            return false;
        }

        if (!amount || amount <= 0) {
            showAlert('يجب إدخال مبلغ صحيح', 'danger');
            return false;
        }

        if (amount > maxAmount) {
            showAlert('المبلغ المدخل أكبر من المبلغ المتبقي', 'danger');
            return false;
        }

        return true;
    }

    function showAlert(message, type) {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;

        alertContainer.innerHTML = alertHtml;

        // Auto dismiss after 5 seconds
        setTimeout(() => {
            const alert = alertContainer.querySelector('.alert');
            if (alert) {
                alert.remove();
            }
        }, 5000);
    }

    function showLoading(show) {
        loadingSpinner.style.display = show ? 'block' : 'none';
    }

    function formatCurrency(amount) {
        return new Intl.NumberFormat('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(amount);
    }

    function getCurrentCurrency() {
        const currencySelect = document.getElementById('currency');
        const selectedOption = currencySelect.options[currencySelect.selectedIndex];
        return selectedOption.text.match(/\(([^)]+)\)/)[1]; // Extract currency code
    }

    function resetForm() {
        paymentForm.reset();
        invoiceSelect.value = '';
        hideInvoiceInfo();
        disablePaymentForm();

        // Reset payment method selection
        paymentMethodOptions.forEach(opt => opt.classList.remove('selected'));
        paymentMethodOptions[0].classList.add('selected'); // Select first option (Cash)

        // Reset date to today
        document.getElementById('paymentDate').value = new Date().toISOString().split('T')[0];
    }

    // Initialize form state
    disablePaymentForm();

    // Set default payment method selection
    paymentMethodOptions[0].classList.add('selected');
});
</script>
@endpush
