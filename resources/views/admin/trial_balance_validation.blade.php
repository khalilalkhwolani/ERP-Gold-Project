@extends('layouts.app')
@section('title', 'التحقق من صحة ميزان المراجعة')

@push('head')
<style>
    .validation-card {
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        margin-bottom: 1.5rem;
    }

    .status-success {
        border-left: 4px solid #10b981;
        background-color: rgba(16, 185, 129, 0.05);
    }

    .status-warning {
        border-left: 4px solid #f59e0b;
        background-color: rgba(245, 158, 11, 0.05);
    }

    .status-error {
        border-left: 4px solid #ef4444;
        background-color: rgba(239, 68, 68, 0.05);
    }

    .status-info {
        border-left: 4px solid #3b82f6;
        background-color: rgba(59, 130, 246, 0.05);
    }

    .status-icon {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 14px;
    }

    .status-icon.success { background-color: #10b981; }
    .status-icon.warning { background-color: #f59e0b; }
    .status-icon.error { background-color: #ef4444; }
    .status-icon.info { background-color: #3b82f6; }

    .fix-btn {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        border: none;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 6px;
        font-size: 0.875rem;
        transition: all 0.3s ease;
    }

    .fix-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        color: white;
    }

    .refresh-btn {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        border: none;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .refresh-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        color: white;
    }

    .balance-summary {
        background: linear-gradient(135deg, #041F28 0%, #0a2f3a 100%);
        color: white;
        border-radius: 12px;
        padding: 2rem;
        margin-bottom: 2rem;
    }

    .balance-item {
        text-align: center;
        padding: 1rem;
    }

    .balance-value {
        font-size: 1.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }

    .balance-label {
        font-size: 0.875rem;
        opacity: 0.8;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-shield-alt text-primary me-2"></i>
                التحقق من صحة ميزان المراجعة
            </h1>
            <p class="text-muted mb-0">فحص وإصلاح مشاكل النظام المحاسبي</p>
        </div>
        <button type="button" class="btn refresh-btn" onclick="refreshValidation()">
            <i class="fas fa-sync-alt me-2"></i>
            إعادة فحص
        </button>
    </div>

    <!-- Balance Summary -->
    @if(isset($validationResults['balance_check']))
    <div class="balance-summary">
        <div class="row">
            <div class="col-md-3">
                <div class="balance-item">
                    <div class="balance-value text-danger">
                        {{ number_format($validationResults['balance_check']['total_debit'], 2) }}
                    </div>
                    <div class="balance-label">إجمالي المدين</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="balance-item">
                    <div class="balance-value text-success">
                        {{ number_format($validationResults['balance_check']['total_credit'], 2) }}
                    </div>
                    <div class="balance-label">إجمالي الدائن</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="balance-item">
                    <div class="balance-value {{ $validationResults['balance_check']['status'] === 'success' ? 'text-success' : 'text-warning' }}">
                        {{ number_format($validationResults['balance_check']['difference'], 2) }}
                    </div>
                    <div class="balance-label">الفرق</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="balance-item">
                    <div class="balance-value">
                        @if($validationResults['balance_check']['status'] === 'success')
                            <i class="fas fa-check-circle text-success"></i>
                        @else
                            <i class="fas fa-exclamation-triangle text-warning"></i>
                        @endif
                    </div>
                    <div class="balance-label">حالة التوازن</div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Validation Results -->
    <div class="row">
        <!-- Balance Check -->
        <div class="col-md-6 mb-4">
            <div class="card validation-card status-{{ $validationResults['balance_check']['status'] }}">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="status-icon {{ $validationResults['balance_check']['status'] }} me-3">
                                @if($validationResults['balance_check']['status'] === 'success')
                                    <i class="fas fa-check"></i>
                                @else
                                    <i class="fas fa-exclamation"></i>
                                @endif
                            </div>
                            <div>
                                <h6 class="mb-1">توازن الميزان</h6>
                                <p class="mb-0 text-muted">{{ $validationResults['balance_check']['message'] }}</p>
                            </div>
                        </div>
                        @if($validationResults['balance_check']['status'] !== 'success')
                        <button class="btn fix-btn btn-sm" onclick="recalculateBalances()">
                            <i class="fas fa-tools me-1"></i>
                            إعادة حساب
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Opening Balances -->
        <div class="col-md-6 mb-4">
            <div class="card validation-card status-{{ $validationResults['opening_balances']['status'] }}">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center">
                            <div class="status-icon {{ $validationResults['opening_balances']['status'] }} me-3">
                                @if($validationResults['opening_balances']['status'] === 'success')
                                    <i class="fas fa-check"></i>
                                @else
                                    <i class="fas fa-exclamation"></i>
                                @endif
                            </div>
                            <div>
                                <h6 class="mb-1">الأرصدة الافتتاحية</h6>
                                @if(isset($validationResults['opening_balances']['issues']) && count($validationResults['opening_balances']['issues']) > 0)
                                    @foreach($validationResults['opening_balances']['issues'] as $issue)
                                        <p class="mb-0 text-muted small">{{ $issue['message'] }}</p>
                                    @endforeach
                                @else
                                    <p class="mb-0 text-muted">جميع الحسابات لها أرصدة افتتاحية</p>
                                @endif
                            </div>
                        </div>
                        @if($validationResults['opening_balances']['status'] !== 'success')
                        <button class="btn fix-btn btn-sm" onclick="fixOpeningBalances()">
                            <i class="fas fa-tools me-1"></i>
                            إصلاح
                        </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Entries -->
        <div class="col-md-6 mb-4">
            <div class="card validation-card status-{{ $validationResults['pending_entries']['status'] }}">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="status-icon {{ $validationResults['pending_entries']['status'] }} me-3">
                            @if($validationResults['pending_entries']['status'] === 'success')
                                <i class="fas fa-check"></i>
                            @elseif($validationResults['pending_entries']['status'] === 'info')
                                <i class="fas fa-info"></i>
                            @else
                                <i class="fas fa-exclamation"></i>
                            @endif
                        </div>
                        <div>
                            <h6 class="mb-1">القيود المعلقة</h6>
                            <p class="mb-0 text-muted">{{ $validationResults['pending_entries']['message'] }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Accounts Without Type -->
        <div class="col-md-6 mb-4">
            <div class="card validation-card status-{{ $validationResults['accounts_without_type']['status'] }}">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="status-icon {{ $validationResults['accounts_without_type']['status'] }} me-3">
                            @if($validationResults['accounts_without_type']['status'] === 'success')
                                <i class="fas fa-check"></i>
                            @else
                                <i class="fas fa-exclamation"></i>
                            @endif
                        </div>
                        <div>
                            <h6 class="mb-1">أنواع الحسابات</h6>
                            <p class="mb-0 text-muted">{{ $validationResults['accounts_without_type']['message'] }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Unbalanced Entries -->
        <div class="col-md-6 mb-4">
            <div class="card validation-card status-{{ $validationResults['unbalanced_entries']['status'] }}">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="status-icon {{ $validationResults['unbalanced_entries']['status'] }} me-3">
                            @if($validationResults['unbalanced_entries']['status'] === 'success')
                                <i class="fas fa-check"></i>
                            @elseif($validationResults['unbalanced_entries']['status'] === 'info')
                                <i class="fas fa-info"></i>
                            @else
                                <i class="fas fa-exclamation"></i>
                            @endif
                        </div>
                        <div>
                            <h6 class="mb-1">القيود غير المتوازنة</h6>
                            <p class="mb-0 text-muted">{{ $validationResults['unbalanced_entries']['message'] }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Duplicate Accounts -->
        <div class="col-md-6 mb-4">
            <div class="card validation-card status-{{ $validationResults['duplicate_accounts']['status'] }}">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="status-icon {{ $validationResults['duplicate_accounts']['status'] }} me-3">
                            @if($validationResults['duplicate_accounts']['status'] === 'success')
                                <i class="fas fa-check"></i>
                            @else
                                <i class="fas fa-exclamation"></i>
                            @endif
                        </div>
                        <div>
                            <h6 class="mb-1">الحسابات المكررة</h6>
                            <p class="mb-0 text-muted">{{ $validationResults['duplicate_accounts']['message'] }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function refreshValidation() {
    window.location.reload();
}

function fixOpeningBalances() {
    if (!confirm('هل أنت متأكد من إصلاح الأرصدة الافتتاحية؟')) return;
    
    fetch('{{ route("admin.trial_balance_validation.fix_opening_balances") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            window.location.reload();
        } else {
            alert('حدث خطأ: ' + data.message);
        }
    })
    .catch(error => {
        alert('حدث خطأ في الاتصال');
        console.error(error);
    });
}

function recalculateBalances() {
    if (!confirm('هل أنت متأكد من إعادة حساب جميع الأرصدة؟ هذا قد يستغرق وقتاً طويلاً.')) return;
    
    fetch('{{ route("admin.trial_balance_validation.recalculate_balances") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            window.location.reload();
        } else {
            alert('حدث خطأ: ' + data.message);
        }
    })
    .catch(error => {
        alert('حدث خطأ في الاتصال');
        console.error(error);
    });
}
</script>
@endsection