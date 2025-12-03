@extends('layouts.app')

@section('title', 'إضافة دفعة للفاتورة')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1>
                    <i class="fas fa-money-bill-wave me-3"></i>
                    إضافة دفعة للفاتورة
                </h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">الرئيسية</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('payments.index') }}">المدفوعات</a></li>
                        <li class="breadcrumb-item active">إضافة دفعة للفاتورة</li>
                    </ol>
                </nav>
            </div>
            <div class="col-md-4 text-end">
                <a href="{{ route('payments.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-right me-2"></i>
                    العودة للمدفوعات
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-file-invoice me-2"></i>
                        إضافة دفعة جديدة
                    </h5>
                </div>
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('payments.store') }}">
                        @csrf
                        
                        <!-- معلومات الفاتورة -->
                        @if($transaction)
                            <div class="row mb-4">
                                <div class="col-12">
                                    <div class="alert alert-info">
                                        <h6 class="alert-heading">
                                            <i class="fas fa-info-circle me-2"></i>
                                            معلومات الفاتورة
                                        </h6>
                                        <div class="row">
                                            <div class="col-md-3">
                                                <strong>رقم الفاتورة:</strong><br>
                                                {{ $transaction->TransactionNumber }}
                                            </div>
                                            <div class="col-md-3">
                                                <strong>النوع:</strong><br>
                                                {{ $transaction->TransactionType == 'Sale' ? 'بيع' : 'شراء' }}
                                            </div>
                                            <div class="col-md-3">
                                                <strong>العميل/المورد:</strong><br>
                                                {{ $transaction->account->AccountName ?? 'غير محدد' }}
                                            </div>
                                            <div class="col-md-3">
                                                <strong>إجمالي الفاتورة:</strong><br>
                                                {{ number_format($transaction->TotalAmount, 2) }} 
                                                {{ $transaction->currency->CurrencyCode ?? 'ريال' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="transaction_id" value="{{ $transaction->TransactionID }}">
                        @endif

                        <!-- اختيار الفاتورة إذا لم تكن محددة -->
                        @if(!$transaction && count($openInvoices) > 0)
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="invoice_select" class="form-label">اختيار الفاتورة</label>
                                    <select class="form-select" id="invoice_select" name="transaction_id" required>
                                        <option value="">-- اختر الفاتورة --</option>
                                        @foreach($openInvoices as $invoice)
                                            <option value="{{ $invoice->TransactionID }}"
                                                    data-total="{{ $invoice->TotalAmount }}"
                                                    data-paid="{{ $invoice->PaidAmount ?? 0 }}"
                                                    data-remaining="{{ $invoice->TotalAmount - ($invoice->PaidAmount ?? 0) }}">
                                                {{ $invoice->TransactionNumber }} -
                                                {{ $invoice->AccountName ?? 'غير محدد' }} -
                                                متبقي: {{ number_format($invoice->TotalAmount - ($invoice->PaidAmount ?? 0), 2) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        @endif

                        <div class="row">
                            <!-- معلومات الدفعة -->
                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="amount" class="form-label">المبلغ</label>
                                    <input type="number" class="form-control" id="amount" name="amount" 
                                           step="0.01" min="0.01" required value="{{ old('amount') }}">
                                </div>

                                <div class="form-group mb-3">
                                    <label for="payment_date" class="form-label">تاريخ الدفع</label>
                                    <input type="date" class="form-control" id="payment_date" name="payment_date" 
                                           required value="{{ old('payment_date', date('Y-m-d')) }}">
                                </div>

                                <div class="form-group mb-3">
                                    <label for="financial_account_id" class="form-label">الحساب المالي</label>
                                    <select class="form-select" id="financial_account_id" name="financial_account_id" required>
                                        <option value="">-- اختر الحساب --</option>
                                        @foreach($cashAccounts as $account)
                                            <option value="{{ $account->AccountID }}" 
                                                    {{ old('financial_account_id') == $account->AccountID ? 'selected' : '' }}>
                                                {{ $account->AccountName }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group mb-3">
                                    <label for="currency_id" class="form-label">العملة</label>
                                    <select class="form-select" id="currency_id" name="currency_id" required>
                                        @foreach($currencies as $currency)
                                            <option value="{{ $currency->CurrencyID }}" 
                                                    {{ old('currency_id') == $currency->CurrencyID ? 'selected' : '' }}>
                                                {{ $currency->CurrencyName }} ({{ $currency->CurrencyCode }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="description" class="form-label">الوصف</label>
                                    <textarea class="form-control" id="description" name="description" rows="3">{{ old('description') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('payments.index') }}" class="btn btn-secondary">
                                        <i class="fas fa-times me-2"></i>
                                        إلغاء
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>
                                        حفظ الدفعة
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const invoiceSelect = document.getElementById('invoice_select');
    const amountInput = document.getElementById('amount');
    
    if (invoiceSelect) {
        invoiceSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const remaining = parseFloat(selectedOption.dataset.remaining);
                amountInput.max = remaining;
                amountInput.placeholder = `الحد الأقصى: ${remaining.toFixed(2)}`;
            }
        });
    }
});
</script>
@endpush
