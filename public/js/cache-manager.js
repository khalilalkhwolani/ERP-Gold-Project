/**
 * مدير الكاش - JavaScript
 * يوفر واجهة لإدارة نظام التخزين المؤقت
 */

class CacheManager {
    constructor() {
        this.apiBase = '/api/cache';
        this.token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
        this.init();
    }

    init() {
        this.bindEvents();
        this.loadStats();
    }

    bindEvents() {
        // أزرار إدارة الكاش
        document.getElementById('warmUpCache')?.addEventListener('click', () => this.warmUpCache());
        document.getElementById('warmUpCritical')?.addEventListener('click', () => this.warmUpCache(true));
        document.getElementById('clearAllCache')?.addEventListener('click', () => this.clearCache());
        document.getElementById('refreshStats')?.addEventListener('click', () => this.loadStats());

        // أزرار مسح كاش محدد
        document.querySelectorAll('[data-clear-cache]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const type = e.target.dataset.clearCache;
                this.clearCache(type);
            });
        });

        // تحديث تلقائي للإحصائيات كل 30 ثانية
        setInterval(() => this.loadStats(), 30000);
    }

    async loadStats() {
        try {
            this.showLoading('stats');
            
            const response = await fetch(`${this.apiBase}/stats`, {
                headers: {
                    'X-CSRF-TOKEN': this.token,
                    'Accept': 'application/json'
                }
            });

            const data = await response.json();
            
            if (data.success) {
                this.updateStatsDisplay(data.data);
            } else {
                this.showError('فشل في تحميل إحصائيات الكاش');
            }
        } catch (error) {
            console.error('Error loading cache stats:', error);
            this.showError('خطأ في الاتصال بالخادم');
        } finally {
            this.hideLoading('stats');
        }
    }

    async warmUpCache(criticalOnly = false) {
        try {
            this.showLoading('warmup');
            
            const response = await fetch(`${this.apiBase}/warm-up`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': this.token,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    critical_only: criticalOnly,
                    force: true
                })
            });

            const data = await response.json();
            
            if (data.success) {
                this.showSuccess(`تم تسخين الكاش بنجاح في ${data.duration} ثانية`);
                this.loadStats(); // تحديث الإحصائيات
            } else {
                this.showError(data.message || 'فشل في تسخين الكاش');
            }
        } catch (error) {
            console.error('Error warming up cache:', error);
            this.showError('خطأ في تسخين الكاش');
        } finally {
            this.hideLoading('warmup');
        }
    }

    async clearCache(type = 'all') {
        if (!confirm(`هل أنت متأكد من مسح ${type === 'all' ? 'جميع' : type} الكاش؟`)) {
            return;
        }

        try {
            this.showLoading('clear');
            
            const response = await fetch(`${this.apiBase}/clear`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': this.token,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ type })
            });

            const data = await response.json();
            
            if (data.success) {
                this.showSuccess(`تم مسح الكاش بنجاح في ${data.duration} ثانية`);
                this.loadStats(); // تحديث الإحصائيات
            } else {
                this.showError(data.message || 'فشل في مسح الكاش');
            }
        } catch (error) {
            console.error('Error clearing cache:', error);
            this.showError('خطأ في مسح الكاش');
        } finally {
            this.hideLoading('clear');
        }
    }

    updateStatsDisplay(stats) {
        const container = document.getElementById('cacheStats');
        if (!container) return;

        let html = '<div class="row">';
        
        Object.entries(stats).forEach(([name, info]) => {
            const sizeKB = (info.size / 1024).toFixed(2);
            const statusClass = info.exists ? 'success' : 'secondary';
            const statusText = info.exists ? 'موجود' : 'غير موجود';
            
            html += `
                <div class="col-md-4 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">${this.getCacheDisplayName(name)}</h6>
                            <p class="card-text">
                                <span class="badge bg-${statusClass}">${statusText}</span>
                                ${info.exists ? `<br><small class="text-muted">الحجم: ${sizeKB} KB</small>` : ''}
                            </p>
                            <button class="btn btn-sm btn-outline-danger" data-clear-cache="${name}">
                                <i class="fas fa-trash"></i> مسح
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });
        
        html += '</div>';
        container.innerHTML = html;
        
        // إعادة ربط الأحداث للأزرار الجديدة
        container.querySelectorAll('[data-clear-cache]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const type = e.target.closest('[data-clear-cache]').dataset.clearCache;
                this.clearCache(type);
            });
        });
    }

    getCacheDisplayName(name) {
        const names = {
            'accounts_tree': 'شجرة الحسابات',
            'accounts_suppliers': 'الموردين',
            'accounts_customers': 'العملاء',
            'accounts_cashbanks': 'الصناديق والبنوك',
            'accounts_all_active': 'جميع الحسابات النشطة',
            'products_active': 'المنتجات النشطة',
            'currencies_all': 'العملات',
            'warehouses_all': 'المخازن',
            'categories_all': 'الفئات'
        };
        
        return names[name] || name;
    }

    showLoading(type) {
        const button = document.getElementById(`${type}Btn`);
        if (button) {
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> جاري التحميل...';
        }
    }

    hideLoading(type) {
        const button = document.getElementById(`${type}Btn`);
        if (button) {
            button.disabled = false;
            // استعادة النص الأصلي للزر
            const originalTexts = {
                'warmup': '<i class="fas fa-fire"></i> تسخين الكاش',
                'clear': '<i class="fas fa-trash"></i> مسح الكاش',
                'stats': '<i class="fas fa-sync"></i> تحديث'
            };
            button.innerHTML = originalTexts[type] || 'تحديث';
        }
    }

    showSuccess(message) {
        this.showAlert(message, 'success');
    }

    showError(message) {
        this.showAlert(message, 'danger');
    }

    showAlert(message, type) {
        const alertContainer = document.getElementById('alertContainer') || document.body;
        
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show`;
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        alertContainer.insertBefore(alert, alertContainer.firstChild);
        
        // إزالة التنبيه تلقائياً بعد 5 ثوان
        setTimeout(() => {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 5000);
    }
}

// تهيئة مدير الكاش عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('cacheManager')) {
        new CacheManager();
    }
});