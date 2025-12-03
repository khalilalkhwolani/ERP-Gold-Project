@extends('layouts.app')

@section('title', 'لوحة معلومات توقعات الذهب')

@push('styles')
<style>
.dashboard-card {
    border: 1px solid #e3e6f0;
    border-radius: 0.35rem;
    box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
    margin-bottom: 1.5rem;
    transition: all 0.3s ease;
}

.dashboard-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.25rem 2rem rgba(58, 59, 69, 0.2);
}

.dashboard-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1.5rem;
    border-radius: 0.35rem 0.35rem 0 0;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    border: 1px solid #e3e6f0;
    border-radius: 0.35rem;
    padding: 1.5rem;
    text-align: center;
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 0.25rem 1rem rgba(0, 0, 0, 0.1);
}

.stat-number {
    font-size: 2.5rem;
    font-weight: bold;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #6c757d;
    font-size: 0.9rem;
}

.stat-primary { color: #007bff; }
.stat-success { color: #28a745; }
.stat-warning { color: #ffc107; }
.stat-danger { color: #dc3545; }
.stat-info { color: #17a2b8; }

.chart-container {
    position: relative;
    height: 400px;
    margin: 1rem 0;
}

.prediction-table {
    width: 100%;
    border-collapse: collapse;
}

.prediction-table th,
.prediction-table td {
    padding: 0.75rem;
    text-align: center;
    border: 1px solid #dee2e6;
}

.prediction-table th {
    background: #f8f9fa;
    font-weight: bold;
}

.prediction-table tr:nth-child(even) {
    background: #f8f9fa;
}

.trend-up { color: #28a745; }
.trend-down { color: #dc3545; }
.trend-stable { color: #6c757d; }

.loading-spinner {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 3px solid #f3f3f3;
    border-top: 3px solid #3498db;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.refresh-btn {
    position: relative;
}

.refresh-btn.loading .fa-sync {
    animation: spin 1s linear infinite;
}

.alert-box {
    background: #d4edda;
    border: 1px solid #c3e6cb;
    border-radius: 0.35rem;
    padding: 1rem;
    margin: 1rem 0;
}

.alert-warning {
    background: #fff3cd;
    border-color: #ffeaa7;
}

.alert-danger {
    background: #f8d7da;
    border-color: #f5c6cb;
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
                        <i class="fas fa-tachometer-alt me-3"></i>
                        لوحة معلومات توقعات الذهب
                    </h1>
                    <p>نظرة شاملة على توقعات أسعار الذهب والإحصائيات المهمة</p>
                </div>
                <div class="col-md-4 text-end">
                    <button type="button" class="btn btn-primary refresh-btn" onclick="refreshDashboard()">
                        <i class="fas fa-sync me-2"></i>
                        تحديث البيانات
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Statistics Cards -->
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card">
                <div class="stat-number stat-primary" id="totalPredictions">-</div>
                <div class="stat-label">إجمالي التوقعات</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-success" id="todayPredictions">-</div>
                <div class="stat-label">توقعات اليوم</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-warning" id="tomorrowPredictions">-</div>
                <div class="stat-label">توقعات الغد</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-info" id="avgPrice">-</div>
                <div class="stat-label">متوسط السعر (ر.ي)</div>
            </div>
            <div class="stat-card">
                <div class="stat-number stat-danger" id="priceChange">-</div>
                <div class="stat-label">التغيير اليومي (%)</div>
            </div>
        </div>

        <!-- API Status Alert -->
        <div id="apiStatusAlert" class="alert-box alert-warning" style="display: none;">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <span id="apiStatusMessage">جاري فحص حالة API...</span>
        </div>

        <!-- Price Trends Chart -->
        <div class="dashboard-card">
            <div class="dashboard-header">
                <h4 class="mb-0">
                    <i class="fas fa-chart-line me-2"></i>
                    اتجاهات الأسعار (آخر 7 أيام)
                </h4>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="priceChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Current Predictions Table -->
        <div class="dashboard-card">
            <div class="dashboard-header">
                <h4 class="mb-0">
                    <i class="fas fa-table me-2"></i>
                    التوقعات الحالية
                </h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="prediction-table" id="predictionsTable">
                        <thead>
                            <tr>
                                <th>العيار</th>
                                <th>السعر الحالي (ر.ي)</th>
                                <th>توقع الغد (ر.ي)</th>
                                <th>التغيير</th>
                                <th>الاتجاه</th>
                                <th>آخر تحديث</th>
                            </tr>
                        </thead>
                        <tbody id="predictionsTableBody">
                            <tr>
                                <td colspan="6" class="text-center">
                                    <div class="loading-spinner"></div>
                                    جاري تحميل البيانات...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="dashboard-card">
            <div class="dashboard-header">
                <h4 class="mb-0">
                    <i class="fas fa-bolt me-2"></i>
                    إجراءات سريعة
                </h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="{{ route('gold-predictions.index') }}" class="btn btn-outline-primary w-100">
                            <i class="fas fa-list me-2"></i>
                            عرض جميع التوقعات
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <a href="{{ route('gold-predictions.pricing-integration') }}" class="btn btn-outline-success w-100">
                            <i class="fas fa-link me-2"></i>
                            ربط التسعير
                        </a>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button type="button" class="btn btn-outline-warning w-100" onclick="updatePredictions()">
                            <i class="fas fa-sync me-2"></i>
                            تحديث التوقعات
                        </button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button type="button" class="btn btn-outline-info w-100" onclick="exportReport()">
                            <i class="fas fa-download me-2"></i>
                            تصدير تقرير
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let priceChart = null;

document.addEventListener('DOMContentLoaded', function() {
    initializeDashboard();
});

async function initializeDashboard() {
    await Promise.all([
        loadStatistics(),
        loadPredictions(),
        loadPriceChart(),
        checkApiStatus()
    ]);
}

async function loadStatistics() {
    try {
        const response = await fetch('/api/gold-predictions/stats', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const data = await response.json();

        if (data.status === 'success') {
            const stats = data.data;
            document.getElementById('totalPredictions').textContent = stats.total_predictions || 0;
            document.getElementById('todayPredictions').textContent = stats.today_predictions || 0;
            document.getElementById('tomorrowPredictions').textContent = stats.tomorrow_predictions || 0;
            document.getElementById('avgPrice').textContent = stats.avg_price ? stats.avg_price.toFixed(2) : '-';
            
            const changeElement = document.getElementById('priceChange');
            if (stats.daily_change !== undefined && stats.daily_change !== null) {
                changeElement.textContent = (stats.daily_change > 0 ? '+' : '') + stats.daily_change.toFixed(2) + '%';
                changeElement.className = `stat-number ${stats.daily_change > 0 ? 'stat-success' : stats.daily_change < 0 ? 'stat-danger' : 'stat-info'}`;
            } else {
                changeElement.textContent = '-';
                changeElement.className = 'stat-number stat-info';
            }
        }
    } catch (error) {
        console.error('Error loading statistics:', error);
    }
}

async function loadPredictions() {
    try {
        const response = await fetch('/api/dashboard/predictions?days=2&currency=YER', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const data = await response.json();

        if (data.status === 'success') {
            displayPredictions(data.data.predictions);
        } else {
            displayEmptyPredictions();
        }
    } catch (error) {
        console.error('Error loading predictions:', error);
        displayEmptyPredictions();
    }
}

function displayPredictions(predictions) {
    const tbody = document.getElementById('predictionsTableBody');
    
    if (predictions.length === 0) {
        displayEmptyPredictions();
        return;
    }

    let html = '';
    predictions.forEach(prediction => {
        const trend = prediction.trend || 'stable';
        const trendIcon = trend === 'up' ? 'fa-arrow-up trend-up' : 
                         trend === 'down' ? 'fa-arrow-down trend-down' : 
                         'fa-minus trend-stable';

        html += `
            <tr>
                <td>${prediction.karat || '-'}</td>
                <td>${prediction.price_per_gram ? prediction.price_per_gram.toFixed(2) : '-'}</td>
                <td>${prediction.tomorrow_price ? prediction.tomorrow_price.toFixed(2) : '-'}</td>
                <td>${prediction.change ? (prediction.change > 0 ? '+' : '') + prediction.change.toFixed(2) + '%' : '-'}</td>
                <td><i class="fas ${trendIcon}"></i></td>
                <td>${prediction.prediction_date ? new Date(prediction.prediction_date).toLocaleDateString('ar-SA') : '-'}</td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

function displayEmptyPredictions() {
    const tbody = document.getElementById('predictionsTableBody');
    tbody.innerHTML = `
        <tr>
            <td colspan="6" class="text-center text-muted">
                <i class="fas fa-info-circle me-2"></i>
                لا توجد توقعات متاحة حالياً
            </td>
        </tr>
    `;
}

async function loadPriceChart() {
    try {
        const response = await fetch('/api/gold-predictions/?days=7', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const data = await response.json();

        if (data.status === 'success') {
            createPriceChart(data.data.predictions);
        }
    } catch (error) {
        console.error('Error loading chart data:', error);
    }
}

function createPriceChart(predictions) {
    const ctx = document.getElementById('priceChart').getContext('2d');
    
    // تجميع البيانات حسب التاريخ والعيار
    const chartData = {};
    const karats = ['18', '21', '22', '24'];
    
    predictions.forEach(prediction => {
        const date = prediction.prediction_date;
        if (!chartData[date]) {
            chartData[date] = {};
        }
        chartData[date][prediction.karat] = prediction.price_per_gram;
    });

    const dates = Object.keys(chartData).sort();
    const datasets = karats.map((karat, index) => {
        const colors = ['#007bff', '#28a745', '#ffc107', '#dc3545'];
        return {
            label: `عيار ${karat}`,
            data: dates.map(date => chartData[date][karat] || null),
            borderColor: colors[index],
            backgroundColor: colors[index] + '20',
            fill: false,
            tension: 0.1
        };
    });

    if (priceChart) {
        priceChart.destroy();
    }

    priceChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: dates.map(date => new Date(date).toLocaleDateString('ar-SA')),
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'اتجاهات أسعار الذهب'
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
                        text: 'السعر (ر.ي)'
                    }
                }
            }
        }
    });
}

async function checkApiStatus() {
    try {
        const response = await fetch('/api/gold-predictions/health', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const data = await response.json();
        const alertBox = document.getElementById('apiStatusAlert');
        const messageSpan = document.getElementById('apiStatusMessage');

        if (data.status === 'success' && data.data.api_status === 'online') {
            alertBox.className = 'alert-box';
            alertBox.style.display = 'block';
            messageSpan.textContent = 'API متصل وجاهز للعمل';
            setTimeout(() => {
                alertBox.style.display = 'none';
            }, 3000);
        } else {
            alertBox.className = 'alert-box alert-danger';
            alertBox.style.display = 'block';
            messageSpan.textContent = 'تحذير: API غير متاح حالياً';
        }
    } catch (error) {
        const alertBox = document.getElementById('apiStatusAlert');
        const messageSpan = document.getElementById('apiStatusMessage');
        alertBox.className = 'alert-box alert-danger';
        alertBox.style.display = 'block';
        messageSpan.textContent = 'خطأ في الاتصال بـ API';
    }
}

async function refreshDashboard() {
    const refreshBtn = document.querySelector('.refresh-btn');
    refreshBtn.classList.add('loading');
    
    try {
        await initializeDashboard();
        showNotification('تم تحديث البيانات بنجاح', 'success');
    } catch (error) {
        showNotification('حدث خطأ في تحديث البيانات', 'error');
    } finally {
        refreshBtn.classList.remove('loading');
    }
}

async function updatePredictions() {
    try {
        const response = await fetch('/api/gold-predictions/update', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        });

        const data = await response.json();

        if (data.status === 'success') {
            showNotification(data.message, 'success');
            setTimeout(() => refreshDashboard(), 1000);
        } else {
            showNotification(data.message || 'فشل في تحديث التوقعات', 'error');
        }
    } catch (error) {
        showNotification('حدث خطأ في تحديث التوقعات', 'error');
    }
}

function exportReport() {
    // يمكن تطوير هذه الوظيفة لاحقاً
    showNotification('ميزة التصدير قيد التطوير', 'info');
}

function showNotification(message, type = 'info') {
    // استخدام نظام التنبيهات الموجود في التطبيق
    if (typeof window.showAlert === 'function') {
        window.showAlert(message, type);
    } else {
        alert(message);
    }
}
</script>
@endpush
