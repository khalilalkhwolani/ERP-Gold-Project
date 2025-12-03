@extends('layouts.app')

@section('title', 'توقعات أسعار الذهب')

@section('content')
<div class="container-fluid">
    <!-- Header Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body bg-gradient-primary text-white">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="h3 mb-2">
                                <i class="fas fa-chart-line me-2"></i>
                                توقعات أسعار الذهب
                            </h1>
                            <p class="mb-0 opacity-75">
                                نظام ذكي للتنبؤ بأسعار الذهب باستخدام الذكاء الاصطناعي - بالريال اليمني
                            </p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex gap-2 justify-content-end">
                                <button id="refreshBtn" class="btn btn-light btn-sm">
                                    <i class="fas fa-sync-alt me-1"></i>
                                    تحديث
                                </button>
                                <button id="settingsBtn" class="btn btn-outline-light btn-sm">
                                    <i class="fas fa-cog me-1"></i>
                                    إعدادات
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Controls Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form id="predictionForm" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label for="daysInput" class="form-label">عدد الأيام</label>
                            <select id="daysInput" class="form-select" name="days">
                                <option value="3" {{ $days == 3 ? 'selected' : '' }}>3 أيام</option>
                                <option value="7" {{ $days == 7 ? 'selected' : '' }}>أسبوع</option>
                                <option value="14" {{ $days == 14 ? 'selected' : '' }}>أسبوعين</option>
                                <option value="30" {{ $days == 30 ? 'selected' : '' }}>شهر</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="currencyInput" class="form-label">العملة</label>
                            <select id="currencyInput" class="form-select" name="currency">
                                <option value="YER" {{ $currency == 'YER' ? 'selected' : '' }}>ريال يمني</option>
                                <option value="SAR" {{ $currency == 'SAR' ? 'selected' : '' }}>ريال سعودي</option>
                                <option value="USD" {{ $currency == 'USD' ? 'selected' : '' }}>دولار أمريكي</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-1"></i>
                                عرض التوقعات
                            </button>
                        </div>
                        <div class="col-md-3">
                            <button type="button" id="updateBtn" class="btn btn-success w-100">
                                <i class="fas fa-download me-1"></i>
                                جلب توقعات جديدة
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="text-primary mb-2">
                        <i class="fas fa-database fa-2x"></i>
                    </div>
                    <h5 class="card-title">{{ $stats['total_predictions'] ?? 0 }}</h5>
                    <p class="card-text text-muted">إجمالي التوقعات</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="text-success mb-2">
                        <i class="fas fa-calendar-alt fa-2x"></i>
                    </div>
                    <h5 class="card-title">{{ $stats['latest_prediction_date'] ?? 'غير متوفر' }}</h5>
                    <p class="card-text text-muted">آخر توقع</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="text-warning mb-2">
                        <i class="fas fa-coins fa-2x"></i>
                    </div>
                    <h5 class="card-title">{{ $stats['currencies_count'] ?? 0 }}</h5>
                    <p class="card-text text-muted">العملات المدعومة</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="mb-2 {{ $apiHealth['status'] == 'online' ? 'text-success' : 'text-danger' }}">
                        <i class="fas fa-{{ $apiHealth['status'] == 'online' ? 'check-circle' : 'times-circle' }} fa-2x"></i>
                    </div>
                    <h5 class="card-title">{{ $apiHealth['status'] == 'online' ? 'متصل' : 'غير متصل' }}</h5>
                    <p class="card-text text-muted">حالة النظام</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart Section -->
    @if(!empty($predictions))
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-area me-2"></i>
                        اتجاه الأسعار - {{ $currency == 'YER' ? 'ريال يمني' : ($currency == 'SAR' ? 'ريال سعودي' : 'دولار أمريكي') }}
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="priceChart" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Predictions Cards -->
    <div class="row" id="predictionsContainer">
        @if(!empty($predictions))
            @foreach($predictions as $prediction)
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-header bg-dark text-white text-center">
                        <h5 class="mb-0">{{ $prediction['day_label'] }}</h5>
                        <small>{{ $prediction['date'] }}</small>
                    </div>
                    <div class="card-body p-0">
                        @if(isset($prediction['predictions'][$currency]))
                            @php $currencyPredictions = $prediction['predictions'][$currency]; @endphp
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <tbody>
                                        @foreach(['24', '22', '21', '18'] as $karat)
                                            @if(isset($currencyPredictions[$karat]))
                                            <tr>
                                                <td class="fw-bold">عيار {{ $karat }}</td>
                                                <td class="text-end">
                                                    <span class="badge bg-primary fs-6">
                                                        {{ number_format($currencyPredictions[$karat]['price'], 0) }}
                                                        {{ $currency == 'YER' ? 'ر.ي' : ($currency == 'SAR' ? 'ر.س' : '$') }}
                                                    </span>
                                                </td>
                                            </tr>
                                            @endif
                                        @endforeach
                                        @if(isset($currencyPredictions['21']['gold_pound_price']))
                                        <tr class="table-warning">
                                            <td class="fw-bold">الجنيه الذهب</td>
                                            <td class="text-end">
                                                <span class="badge bg-warning text-dark fs-6">
                                                    {{ number_format($currencyPredictions['21']['gold_pound_price'], 0) }}
                                                    {{ $currency == 'YER' ? 'ر.ي' : ($currency == 'SAR' ? 'ر.س' : '$') }}
                                                </span>
                                            </td>
                                        </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center p-4 text-muted">
                                <i class="fas fa-exclamation-triangle fa-2x mb-2"></i>
                                <p>لا توجد بيانات لهذه العملة</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        @else
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-chart-line fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">لا توجد توقعات متاحة</h4>
                        <p class="text-muted">اضغط على "جلب توقعات جديدة" للحصول على أحدث التوقعات</p>
                        @if(isset($error))
                            <div class="alert alert-warning mt-3">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                {{ $error }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Loading Modal -->
    <div class="modal fade" id="loadingModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center py-4">
                    <div class="spinner-border text-primary mb-3" role="status">
                        <span class="visually-hidden">جاري التحميل...</span>
                    </div>
                    <h5>جاري جلب التوقعات الجديدة...</h5>
                    <p class="text-muted mb-0">قد يستغرق هذا بضع ثوانٍ</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const loadingModal = new bootstrap.Modal(document.getElementById('loadingModal'));
    let priceChart = null;

    // Initialize chart if predictions exist
    @if(!empty($predictions))
    initializeChart();
    @endif

    // Form submission
    document.getElementById('predictionForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const params = new URLSearchParams(formData);
        window.location.href = '{{ route("gold-predictions.index") }}?' + params.toString();
    });

    // Update button
    document.getElementById('updateBtn').addEventListener('click', function() {
        updatePredictions();
    });

    // Refresh button
    document.getElementById('refreshBtn').addEventListener('click', function() {
        window.location.reload();
    });

    function updatePredictions() {
        const days = document.getElementById('daysInput').value;
        loadingModal.show();

        fetch('{{ route("api.gold-predictions.update") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ days: parseInt(days) })
        })
        .then(response => response.json())
        .then(data => {
            loadingModal.hide();
            if (data.status === 'success' || data.status === 'partial_success') {
                // Reload page to show new data
                window.location.reload();
            } else {
                alert('حدث خطأ في جلب التوقعات: ' + (data.message || 'خطأ غير معروف'));
            }
        })
        .catch(error => {
            loadingModal.hide();
            console.error('Error:', error);
            alert('حدث خطأ في الاتصال بالخادم');
        });
    }

    function initializeChart() {
        const ctx = document.getElementById('priceChart');
        if (!ctx) return;

        // Prepare chart data for YER currency
        const predictions = @json($predictions);
        const currency = '{{ $currency }}';

        const labels = predictions.map(p => p.day_label);
        const datasets = [];

        // Define colors for different karats
        const colors = {
            '24': { border: '#FFD700', background: 'rgba(255, 215, 0, 0.1)' },
            '22': { border: '#FFA500', background: 'rgba(255, 165, 0, 0.1)' },
            '21': { border: '#FF8C00', background: 'rgba(255, 140, 0, 0.1)' },
            '18': { border: '#FF6347', background: 'rgba(255, 99, 71, 0.1)' }
        };

        // Create datasets for each karat
        ['24', '22', '21', '18'].forEach(karat => {
            const data = predictions.map(p => {
                return p.predictions[currency] && p.predictions[currency][karat]
                    ? p.predictions[currency][karat].price
                    : 0;
            });

            datasets.push({
                label: `عيار ${karat}`,
                data: data,
                borderColor: colors[karat].border,
                backgroundColor: colors[karat].background,
                borderWidth: 2,
                fill: false,
                tension: 0.4
            });
        });

        priceChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: datasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    title: {
                        display: true,
                        text: 'توقعات أسعار الذهب بالريال اليمني'
                    },
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        title: {
                            display: true,
                            text: 'السعر ({{ $currency == "YER" ? "ريال يمني" : ($currency == "SAR" ? "ريال سعودي" : "دولار") }})'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'الأيام'
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                }
            }
        });
    }
});
</script>
@endpush
