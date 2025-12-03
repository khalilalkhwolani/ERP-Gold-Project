{{-- تكوين JavaScript العام للتطبيق --}}
<script>
    // تكوين المسارات الأساسية
    window.AppConfig = {
        baseUrl: '{{ url('/') }}',
        apiUrl: '{{ url('/api') }}',
        authUrl: '{{ url('/auth') }}',
        
        // مسارات API المختلفة
        endpoints: {
            // المبيعات
            sales: {
                search: '{{ url('/api/sales/search') }}',
                customers: '{{ url('/api/sales/lookup/customers') }}',
                store: '{{ url('/api/sales') }}',
                show: '{{ url('/api/sales') }}', // + /{id}
                update: '{{ url('/api/sales') }}', // + /{id}
                delete: '{{ url('/api/sales') }}', // + /{id}
            },
            
            // المشتريات
            purchases: {
                search: '{{ url('/api/purchases/search') }}',
                suppliers: '{{ url('/api/purchases/lookup/suppliers') }}',
                store: '{{ url('/api/purchases') }}',
                show: '{{ url('/api/purchases') }}', // + /{id}
                update: '{{ url('/api/purchases') }}', // + /{id}
                delete: '{{ url('/api/purchases') }}', // + /{id}
            },
            
            // سندات القبض
            receiptVouchers: {
                list: '{{ url('/receipt-vouchers/api/vouchers') }}',
                statistics: '{{ url('/receipt-vouchers/api/statistics') }}',
                store: '{{ url('/receipt-vouchers') }}',
                show: '{{ url('/receipt-vouchers') }}', // + /{id}
                update: '{{ url('/receipt-vouchers') }}', // + /{id}
                delete: '{{ url('/receipt-vouchers') }}', // + /{id}
                post: '{{ url('/receipt-vouchers') }}', // + /{id}/post
                unpost: '{{ url('/receipt-vouchers') }}', // + /{id}/unpost
                nextNumber: '{{ url('/receipt-vouchers/api/next-voucher-number') }}',
                searchAccounts: '{{ url('/receipt-vouchers/api/search-accounts') }}',
            },
            
            // سندات الصرف
            paymentVouchers: {
                list: '{{ url('/payment-vouchers/api/vouchers') }}',
                statistics: '{{ url('/payment-vouchers/api/statistics') }}',
                store: '{{ url('/payment-vouchers') }}',
                show: '{{ url('/payment-vouchers') }}', // + /{id}
                update: '{{ url('/payment-vouchers') }}', // + /{id}
                delete: '{{ url('/payment-vouchers') }}', // + /{id}
                post: '{{ url('/payment-vouchers') }}', // + /{id}/post
                unpost: '{{ url('/payment-vouchers') }}', // + /{id}/unpost
                nextNumber: '{{ url('/payment-vouchers/api/next-voucher-number') }}',
                searchAccounts: '{{ url('/payment-vouchers/api/search-accounts') }}',
            },
            
            // البيانات المرجعية
            currencies: '{{ url('/api/currencies') }}',
            cashAccounts: '{{ url('/api/cash-accounts') }}',
            accounts: '{{ url('/api/accounts') }}',
            
            // المصادقة
            auth: {
                jwt: '{{ url('/auth/jwt') }}',
                login: '{{ url('/login') }}',
                logout: '{{ url('/logout') }}',
                refresh: '{{ url('/api/refresh') }}',
            }
        },
        
        // إعدادات CSRF
        csrfToken: '{{ csrf_token() }}',
        
        // إعدادات اللغة والتنسيق
        locale: 'ar',
        currency: 'YER',
        dateFormat: 'YYYY-MM-DD',
        timeFormat: 'HH:mm:ss',
        
        // دوال مساعدة
        helpers: {
            // بناء URL كامل
            url: function(path) {
                return this.baseUrl + (path.startsWith('/') ? path : '/' + path);
            },
            
            // بناء URL لـ API
            apiUrl: function(path) {
                return this.apiUrl + (path.startsWith('/') ? path : '/' + path);
            },
            
            // إعداد headers افتراضية للطلبات
            getHeaders: function(includeAuth = false) {
                const headers = {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': this.csrfToken
                };
                
                if (includeAuth) {
                    const token = localStorage.getItem('auth_token');
                    if (token) {
                        headers['Authorization'] = 'Bearer ' + token;
                    }
                }
                
                return headers;
            },
            
            // تنسيق التاريخ
            formatDate: function(date, format = null) {
                if (!date) return '-';
                
                try {
                    const d = new Date(date);
                    if (format === 'time') {
                        return d.toLocaleString('ar-SA', {
                            year: 'numeric',
                            month: '2-digit',
                            day: '2-digit',
                            hour: '2-digit',
                            minute: '2-digit'
                        });
                    }
                    return d.toLocaleDateString('ar-SA');
                } catch (e) {
                    return '-';
                }
            },
            
            // تنسيق الأرقام
            formatNumber: function(number, decimals = 2) {
                if (number === null || number === undefined) return '0.00';
                return parseFloat(number).toLocaleString('en-US', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                });
            },
            
            // Show error messages
            showError: function(message) {
                console.error('Error:', message);
                // Can add notification system here
                alert('Error: ' + message);
            },
            
            // عرض رسائل النجاح
            showSuccess: function(message) {
                console.log('نجح:', message);
                // يمكن إضافة نظام إشعارات هنا
                alert('تم بنجاح: ' + message);
            }
        }
    };
    
    // دوال مساعدة عامة
    window.formatDateTime = AppConfig.helpers.formatDate;
    window.formatNumber = AppConfig.helpers.formatNumber;
    window.showError = AppConfig.helpers.showError;
    window.showSuccess = AppConfig.helpers.showSuccess;
    
    // تمرير رسائل Laravel session إلى JavaScript
    window.laravelSession = {
        success: @json(session('success')),
        error: @json(session('error')),
        warning: @json(session('warning', [])),
        info: @json(session('info'))
    };
</script>
