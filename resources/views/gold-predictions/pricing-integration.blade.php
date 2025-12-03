@extends('layouts.app')

@section('title', 'ربط التوقعات بنظام التسعير')

@push('styles')
<style>
.integration-card {
    border: 1px solid #e3e6f0;
    border-radius: 0.35rem;
    box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
    margin-bottom: 1.5rem;
}

.integration-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1.5rem;
    border-radius: 0.35rem 0.35rem 0 0;
}

.suggestion-card {
    border: 1px solid #e3e6f0;
    border-radius: 0.35rem;
    margin-bottom: 1rem;
    transition: all 0.3s ease;
}

.suggestion-card:hover {
    box-shadow: 0 0.25rem 1rem rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
}

.urgency-badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
}

.urgency-عاجل { background-color: #dc3545; color: white; }
.urgency-مهم { background-color: #fd7e14; color: white; }
.urgency-عادي { background-color: #20c997; color: white; }
.urgency-منخفض { background-color: #6c757d; color: white; }

.price-change-positive { color: #28a745; }
.price-change-negative { color: #dc3545; }
.price-change-neutral { color: #6c757d; }

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: white;
    border: 1px solid #e3e6f0;
    border-radius: 0.35rem;
    padding: 1.5rem;
    text-align: center;
}

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    margin-bottom: 0.5rem;
}

.loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
}

.loading-spinner {
    border: 4px solid #f3f3f3;
    border-top: 4px solid #3498db;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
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
                        <i class="fas fa-link me-3"></i>
                        ربط التوقعات بنظام التسعير
                    </h1>
                    <p>تحويل توقعات الذكاء الاصطناعي إلى أسعار ذهب واقتراحات تسعير ذكية</p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="{{ route('gold-predictions.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-right me-2"></i>
                        العودة للتوقعات
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Statistics Cards -->
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card">
                <div class="stat-number text-primary" id="totalSuggestions">-</div>
                <div class="stat-label">إجمالي الاقتراحات</div>
            </div>
            <div class="stat-card">
                <div class="stat-number text-danger" id="urgentCount">-</div>
                <div class="stat-label">اقتراحات عاجلة</div>
            </div>
            <div class="stat-card">
                <div class="stat-number text-warning" id="importantCount">-</div>
                <div class="stat-label">اقتراحات مهمة</div>
            </div>
            <div class="stat-card">
                <div class="stat-number text-success" id="increaseCount">-</div>
                <div class="stat-label">رفع الأسعار</div>
            </div>
        </div>

        <!-- Control Panel -->
        <div class="integration-card">
            <div class="integration-header">
                <h4 class="mb-0">
                    <i class="fas fa-cogs me-2"></i>
                    لوحة التحكم
                </h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="currency" class="form-label">العملة</label>
                            <select id="currency" class="form-control">
                                <option value="YER" selected>ريال يمني (YER)</option>
                                <option value="SAR">ريال سعودي (SAR)</option>
                                <option value="USD">دولار أمريكي (USD)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group mb-3">
                            <label for="conversionDate" class="form-label">تاريخ التحويل</label>
                            <input type="date" id="conversionDate" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <button type="button" class="btn btn-primary me-2" onclick="loadPriceSuggestions()">
                            <i class="fas fa-sync me-2"></i>
                            تحديث الاقتراحات
                        </button>
                        <button type="button" class="btn btn-success me-2" onclick="convertPredictionsToGoldPrices()">
                            <i class="fas fa-exchange-alt me-2"></i>
                            تحويل التوقعات لأسعار
                        </button>
                        <button type="button" class="btn btn-warning" onclick="applyAllSuggestions()" id="applyAllBtn" disabled>
                            <i class="fas fa-magic me-2"></i>
                            تطبيق جميع الاقتراحات
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Price Suggestions -->
        <div class="integration-card">
            <div class="integration-header">
                <h4 class="mb-0">
                    <i class="fas fa-lightbulb me-2"></i>
                    اقتراحات تعديل الأسعار
                </h4>
            </div>
            <div class="card-body">
                <div id="suggestionsContainer">
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-info-circle fa-2x mb-3"></i>
                        <p>اضغط على "تحديث الاقتراحات" لعرض اقتراحات التسعير الذكية</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loadingOverlay" class="loading-overlay" style="display: none;">
    <div class="text-center text-white">
        <div class="loading-spinner mb-3"></div>
        <p>جاري المعالجة...</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentSuggestions = [];

document.addEventListener('DOMContentLoaded', function() {
    // تحميل الاقتراحات تلقائياً
    loadPriceSuggestions();
});

// تحميل اقتراحات الأسعار
async function loadPriceSuggestions() {
    showLoading();
    
    try {
        const currency = document.getElementById('currency').value;
        const response = await fetch(`/api/gold-pricing-integration/price-suggestions?currency=${currency}`, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': getAuthToken(),
                'Accept': 'application/json'
            }
        });

        const data = await response.json();

        if (data.status === 'success') {
            currentSuggestions = data.data.suggestions;
            displaySuggestions(data.data.suggestions);
            updateStatistics(data.data.summary);
            document.getElementById('applyAllBtn').disabled = currentSuggestions.length === 0;
        } else {
            showNotification(data.message || 'فشل في تحميل الاقتراحات', 'error');
            displayEmptyState();
        }
    } catch (error) {
        console.error('Error loading suggestions:', error);
        showNotification('حدث خطأ في تحميل الاقتراحات', 'error');
        displayEmptyState();
    } finally {
        hideLoading();
    }
}

// عرض الاقتراحات
function displaySuggestions(suggestions) {
    const container = document.getElementById('suggestionsContainer');
    
    if (suggestions.length === 0) {
        displayEmptyState();
        return;
    }

    let html = '';
    suggestions.forEach((suggestion, index) => {
        const changeClass = suggestion.difference > 0 ? 'price-change-positive' : 
                           suggestion.difference < 0 ? 'price-change-negative' : 'price-change-neutral';
        
        html += `
            <div class="suggestion-card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-3">
                            <h6 class="mb-1">${suggestion.category_name}</h6>
                            <small class="text-muted">عيار ${suggestion.karat}</small>
                        </div>
                        <div class="col-md-2 text-center">
                            <div class="mb-1">السعر الحالي</div>
                            <strong>${suggestion.current_sell_price.toFixed(2)} ر.ي</strong>
                        </div>
                        <div class="col-md-2 text-center">
                            <div class="mb-1">السعر المتوقع</div>
                            <strong class="${changeClass}">${suggestion.predicted_price.toFixed(2)} ر.ي</strong>
                        </div>
                        <div class="col-md-2 text-center">
                            <div class="mb-1">التغيير</div>
                            <span class="${changeClass}">
                                ${suggestion.percentage_change > 0 ? '+' : ''}${suggestion.percentage_change}%
                            </span>
                        </div>
                        <div class="col-md-2 text-center">
                            <span class="urgency-badge urgency-${suggestion.urgency}">${suggestion.urgency}</span>
                        </div>
                        <div class="col-md-1 text-center">
                            <button type="button" class="btn btn-sm btn-outline-primary" 
                                    onclick="applySingleSuggestion(${index})">
                                <i class="fas fa-check"></i>
                            </button>
                        </div>
                    </div>
                    <div class="row mt-2">
                        <div class="col-12">
                            <small class="text-muted">${suggestion.suggestion}</small>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
}

// عرض حالة فارغة
function displayEmptyState() {
    const container = document.getElementById('suggestionsContainer');
    container.innerHTML = `
        <div class="text-center text-muted py-4">
            <i class="fas fa-info-circle fa-2x mb-3"></i>
            <p>لا توجد اقتراحات متاحة حالياً</p>
        </div>
    `;
}

// تحديث الإحصائيات
function updateStatistics(summary) {
    document.getElementById('totalSuggestions').textContent = summary.total_suggestions || 0;
    document.getElementById('urgentCount').textContent = summary.urgent_count || 0;
    document.getElementById('importantCount').textContent = summary.important_count || 0;
    document.getElementById('increaseCount').textContent = summary.price_increase_count || 0;
}

// تحويل التوقعات إلى أسعار ذهب
async function convertPredictionsToGoldPrices() {
    const date = document.getElementById('conversionDate').value;
    const currency = document.getElementById('currency').value;

    if (!date) {
        showNotification('يرجى اختيار تاريخ التحويل', 'error');
        return;
    }

    showLoading();

    try {
        const response = await fetch('/api/gold-pricing-integration/convert-predictions', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': getAuthToken(),
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                date: date,
                currency: currency
            })
        });

        const data = await response.json();

        if (data.status === 'success') {
            showNotification(data.message, 'success');
            // إعادة تحميل الاقتراحات
            setTimeout(() => loadPriceSuggestions(), 1000);
        } else {
            showNotification(data.message || 'فشل في تحويل التوقعات', 'error');
        }
    } catch (error) {
        console.error('Error converting predictions:', error);
        showNotification('حدث خطأ في تحويل التوقعات', 'error');
    } finally {
        hideLoading();
    }
}

// تطبيق جميع الاقتراحات
async function applyAllSuggestions() {
    if (currentSuggestions.length === 0) {
        showNotification('لا توجد اقتراحات لتطبيقها', 'error');
        return;
    }

    if (!confirm(`هل أنت متأكد من تطبيق جميع الاقتراحات (${currentSuggestions.length} اقتراح)؟`)) {
        return;
    }

    showLoading();

    try {
        const response = await fetch('/api/gold-pricing-integration/apply-suggestions', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': getAuthToken(),
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                suggestions: currentSuggestions,
                apply_margin: true
            })
        });

        const data = await response.json();

        if (data.status === 'success') {
            showNotification(data.message, 'success');
            // إعادة تحميل الاقتراحات
            setTimeout(() => loadPriceSuggestions(), 1000);
        } else {
            showNotification(data.message || 'فشل في تطبيق الاقتراحات', 'error');
        }
    } catch (error) {
        console.error('Error applying suggestions:', error);
        showNotification('حدث خطأ في تطبيق الاقتراحات', 'error');
    } finally {
        hideLoading();
    }
}

// تطبيق اقتراح واحد
async function applySingleSuggestion(index) {
    const suggestion = currentSuggestions[index];
    
    if (!suggestion) {
        showNotification('اقتراح غير صالح', 'error');
        return;
    }

    if (!confirm(`هل أنت متأكد من تطبيق هذا الاقتراح لـ ${suggestion.category_name}؟`)) {
        return;
    }

    showLoading();

    try {
        const response = await fetch('/api/gold-pricing-integration/apply-suggestions', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': getAuthToken(),
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                suggestions: [suggestion],
                apply_margin: true
            })
        });

        const data = await response.json();

        if (data.status === 'success') {
            showNotification(data.message, 'success');
            // إزالة الاقتراح من القائمة
            currentSuggestions.splice(index, 1);
            displaySuggestions(currentSuggestions);
        } else {
            showNotification(data.message || 'فشل في تطبيق الاقتراح', 'error');
        }
    } catch (error) {
        console.error('Error applying suggestion:', error);
        showNotification('حدث خطأ في تطبيق الاقتراح', 'error');
    } finally {
        hideLoading();
    }
}

// Helper functions
function showLoading() {
    document.getElementById('loadingOverlay').style.display = 'flex';
}

function hideLoading() {
    document.getElementById('loadingOverlay').style.display = 'none';
}

function getAuthToken() {
    // استخدام CSRF token بدلاً من JWT
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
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
