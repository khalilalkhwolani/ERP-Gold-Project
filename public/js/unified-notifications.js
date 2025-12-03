/**
 * نظام التنبيهات الموحد
 * يوفر نظام إشعارات موحد عبر جميع صفحات التطبيق
 */

class UnifiedNotifications {
    constructor() {
        this.toastContainer = null;
        this.init();
    }

    init() {
        // إنشاء حاوي التنبيهات إذا لم يكن موجوداً
        if (!document.getElementById('toast-container')) {
            this.createToastContainer();
        }
        this.toastContainer = document.getElementById('toast-container');
    }

    createToastContainer() {
        const container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container position-fixed top-0 end-0 p-3';
        container.style.zIndex = '9999';
        document.body.appendChild(container);
    }

    /**
     * عرض تنبيه
     * @param {string} message - نص الرسالة
     * @param {string} type - نوع التنبيه: success, error, warning, info
     * @param {number} duration - مدة العرض بالميلي ثانية (افتراضي: 5000)
     */
    show(message, type = 'info', duration = 5000) {
        // إزالة التنبيهات المكررة
        this.removeDuplicates(message);

        const toast = this.createToast(message, type, duration);
        this.toastContainer.appendChild(toast);

        // تفعيل التنبيه
        const bsToast = new bootstrap.Toast(toast, {
            autohide: true,
            delay: duration
        });
        
        bsToast.show();

        // إزالة التنبيه بعد انتهاء المدة
        toast.addEventListener('hidden.bs.toast', () => {
            toast.remove();
        });

        return bsToast;
    }

    createToast(message, type, duration) {
        const toastId = 'toast-' + Date.now() + '-' + Math.random().toString(36).substr(2, 9);
        
        const typeConfig = {
            success: {
                bgClass: 'bg-success',
                textClass: 'text-white',
                icon: 'fas fa-check-circle',
                title: 'نجح'
            },
            error: {
                bgClass: 'bg-danger',
                textClass: 'text-white',
                icon: 'fas fa-exclamation-circle',
                title: 'خطأ'
            },
            warning: {
                bgClass: 'bg-warning',
                textClass: 'text-dark',
                icon: 'fas fa-exclamation-triangle',
                title: 'تحذير'
            },
            info: {
                bgClass: 'bg-info',
                textClass: 'text-white',
                icon: 'fas fa-info-circle',
                title: 'معلومات'
            }
        };

        const config = typeConfig[type] || typeConfig.info;

        const toast = document.createElement('div');
        toast.id = toastId;
        toast.className = `toast align-items-center ${config.bgClass} ${config.textClass} border-0 shadow-lg`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.setAttribute('aria-atomic', 'true');
        toast.setAttribute('data-message', message); // لتجنب التكرار

        toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">
                    <i class="${config.icon} me-2"></i>
                    ${message}
                </div>
                <button type="button" class="btn-close ${config.textClass === 'text-white' ? 'btn-close-white' : ''} me-2 m-auto" 
                        data-bs-dismiss="toast" aria-label="إغلاق"></button>
            </div>
        `;

        return toast;
    }

    /**
     * إزالة التنبيهات المكررة
     */
    removeDuplicates(message) {
        const existingToasts = this.toastContainer.querySelectorAll('.toast[data-message]');
        existingToasts.forEach(toast => {
            if (toast.getAttribute('data-message') === message) {
                toast.remove();
            }
        });
    }

    /**
     * إزالة جميع التنبيهات
     */
    clearAll() {
        const toasts = this.toastContainer.querySelectorAll('.toast');
        toasts.forEach(toast => {
            const bsToast = bootstrap.Toast.getInstance(toast);
            if (bsToast) {
                bsToast.hide();
            } else {
                toast.remove();
            }
        });
    }

    // طرق مختصرة للأنواع المختلفة
    success(message, duration = 5000) {
        return this.show(message, 'success', duration);
    }

    error(message, duration = 7000) {
        return this.show(message, 'error', duration);
    }

    warning(message, duration = 6000) {
        return this.show(message, 'warning', duration);
    }

    info(message, duration = 5000) {
        return this.show(message, 'info', duration);
    }
}

// إنشاء مثيل عام
window.notifications = new UnifiedNotifications();

// دوال مساعدة للتوافق مع الكود الموجود
window.showNotification = function(message, type = 'info', duration = 5000) {
    return window.notifications.show(message, type, duration);
};

window.showToast = function(type, message, duration = 5000) {
    return window.notifications.show(message, type, duration);
};

window.showAlert = function(message, type = 'info', duration = 5000) {
    return window.notifications.show(message, type, duration);
};

// تصدير للاستخدام كوحدة
if (typeof module !== 'undefined' && module.exports) {
    module.exports = UnifiedNotifications;
}

// تهيئة تلقائية عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function() {
    // التأكد من وجود Bootstrap
    if (typeof bootstrap === 'undefined') {
        console.warn('Bootstrap غير محمل. نظام التنبيهات قد لا يعمل بشكل صحيح.');
    }
    
    // عرض رسائل Laravel session إذا وجدت
    if (typeof window.laravelSession !== 'undefined') {
        if (window.laravelSession.success) {
            window.notifications.success(window.laravelSession.success);
        }
        if (window.laravelSession.error) {
            window.notifications.error(window.laravelSession.error);
        }
        if (window.laravelSession.warning) {
            window.laravelSession.warning.forEach(msg => {
                window.notifications.warning(msg);
            });
        }
        if (window.laravelSession.info) {
            window.notifications.info(window.laravelSession.info);
        }
    }
});
