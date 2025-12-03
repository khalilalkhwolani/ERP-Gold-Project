/**
 * صفحة فهرس السندات - JavaScript
 * إدارة عرض وتصفية السندات مع الإحصائيات
 */

class VouchersIndex {
    constructor() {
        this.currentPage = 1;
        this.perPage = 15;
        this.filters = {
            type: '',
            status: '',
            dateFrom: '',
            dateTo: '',
            search: ''
        };
        this.deleteVoucherId = null;
        
        this.init();
    }

    init() {
        this.bindEvents();
        this.loadStatistics();
        this.loadVouchers();
    }

    bindEvents() {
        // فلاتر البحث
        $('#filter-type, #filter-status').on('change', () => this.applyFilters());
        $('#filter-date-from, #filter-date-to').on('change', () => this.applyFilters());
        $('#filter-search').on('input', this.debounce(() => this.applyFilters(), 500));
        
        // مسح الفلاتر
        $('#clear-filters').on('click', () => this.clearFilters());
        
        // تحديث البيانات
        $('#refresh-data').on('click', () => this.refreshData());
        
        // أحداث الجدول
        $(document).on('click', '.btn-view-voucher', (e) => this.viewVoucher(e));
        $(document).on('click', '.btn-edit-voucher', (e) => this.editVoucher(e));
        $(document).on('click', '.btn-delete-voucher', (e) => this.confirmDelete(e));
        $(document).on('click', '.btn-print-voucher', (e) => this.printVoucher(e));
        
        // أحداث النوافذ المنبثقة
        $('#confirm-delete').on('click', () => this.deleteVoucher());
        $('#print-voucher').on('click', () => this.printCurrentVoucher());
        
        // التنقل بين الصفحات
        $(document).on('click', '.pagination-btn', (e) => this.changePage(e));
    }

    // تحميل الإحصائيات
    async loadStatistics() {
        try {
            const response = await fetch('/vouchers/api/statistics', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.updateStatistics(data);
            } else {
                console.error('فشل في تحميل الإحصائيات');
                this.showError('فشل في تحميل الإحصائيات');
            }
        } catch (error) {
            console.error('خطأ في تحميل الإحصائيات:', error);
            this.showError('فشل في تحميل الإحصائيات');
        }
    }

    // تحديث عرض الإحصائيات
    updateStatistics(stats) {
        $('#receipts-count').html(`<strong>${this.formatNumber(stats.receipts_count)}</strong>`);
        $('#payments-count').html(`<strong>${this.formatNumber(stats.payments_count)}</strong>`);
        $('#receipts-amount').html(`<strong>${this.formatCurrency(stats.receipts_amount)}</strong>`);
        $('#payments-amount').html(`<strong>${this.formatCurrency(stats.payments_amount)}</strong>`);
    }

    // تحميل السندات
    async loadVouchers() {
        this.showLoading();

        try {
            const params = {
                page: this.currentPage,
                per_page: this.perPage,
                ...this.filters
            };

            const response = await $.ajax({
                url: '/vouchers/api/vouchers',
                method: 'GET',
                data: params,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            if (response.success) {
                this.renderVouchers(response.data.data || response.data);
                this.renderPagination(response.data);
                this.updateTotalCount(response.data.total || response.data.length);
            } else if (Array.isArray(response)) {
                // إذا كانت الاستجابة مصفوفة مباشرة
                this.renderVouchers(response);
                this.updateTotalCount(response.length);
            } else {
                this.showError(response.message || 'فشل في تحميل السندات');
            }
        } catch (error) {
            console.error('خطأ في تحميل السندات:', error);
            this.showError('فشل في تحميل السندات');
        } finally {
            this.hideLoading();
        }
    }

    // عرض السندات في الجدول
    renderVouchers(vouchers) {
        const tbody = $('#vouchers-table tbody');
        tbody.empty();

        if (vouchers.length === 0) {
            $('#empty-state').show();
            $('#vouchers-table').hide();
            $('#pagination-container').hide();
            return;
        }

        $('#empty-state').hide();
        $('#vouchers-table').show();
        $('#pagination-container').show();

        vouchers.forEach(voucher => {
            const row = this.createVoucherRow(voucher);
            tbody.append(row);
        });
    }

    // إنشاء صف السند
    createVoucherRow(voucher) {
        const typeClass = voucher.type === 'receipt' ? 'success' : 'warning';
        const typeText = voucher.type === 'receipt' ? 'قبض' : 'صرف';
        const typeIcon = voucher.type === 'receipt' ? 'fa-arrow-down' : 'fa-arrow-up';
        
        const statusClass = voucher.status === 'active' ? 'success' : 'danger';
        const statusText = voucher.status === 'active' ? 'نشط' : 'ملغي';
        
        return `
            <tr class="voucher-row" data-voucher-id="${voucher.id}">
                <td class="fw-medium">
                    <span class="text-primary">${voucher.voucher_number}</span>
                </td>
                <td>
                    <span class="badge bg-${typeClass} bg-opacity-10 text-${typeClass} px-2 py-1">
                        <i class="fas ${typeIcon} me-1"></i>${typeText}
                    </span>
                </td>
                <td class="text-muted small">
                    ${this.formatDate(voucher.voucher_date)}
                </td>
                <td class="fw-bold text-dark">
                    ${this.formatCurrency(voucher.amount)}
                </td>
                <td>
                    <span class="badge bg-info bg-opacity-10 text-info">
                        ${voucher.currency_code}
                    </span>
                </td>
                <td class="text-truncate" style="max-width: 150px;" title="${voucher.account_name}">
                    ${voucher.account_name}
                </td>
                <td class="text-truncate" style="max-width: 200px;" title="${voucher.description || 'لا يوجد وصف'}">
                    ${voucher.description || '<span class="text-muted">لا يوجد وصف</span>'}
                </td>
                <td>
                    <span class="badge bg-${statusClass} bg-opacity-10 text-${statusClass}">
                        ${statusText}
                    </span>
                </td>
                <td class="text-center">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-primary btn-view-voucher" 
                                data-voucher-id="${voucher.id}" title="عرض التفاصيل">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button type="button" class="btn btn-outline-success btn-edit-voucher" 
                                data-voucher-id="${voucher.id}" title="تعديل">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-outline-info btn-print-voucher" 
                                data-voucher-id="${voucher.id}" title="طباعة">
                            <i class="fas fa-print"></i>
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-delete-voucher" 
                                data-voucher-id="${voucher.id}" title="حذف">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    // عرض التنقل بين الصفحات
    renderPagination(data) {
        if (!data.last_page || data.last_page <= 1) {
            $('#pagination-container').hide();
            return;
        }

        $('#pagination-container').show();
        $('#showing-from').text(data.from || 0);
        $('#showing-to').text(data.to || 0);
        $('#total-records').text(data.total || 0);

        const nav = $('#pagination-nav');
        nav.empty();

        const currentPage = data.current_page || 1;
        const lastPage = data.last_page || 1;

        let paginationHtml = '<ul class="pagination pagination-sm mb-0">';

        // زر السابق
        if (currentPage > 1) {
            paginationHtml += `<li class="page-item">
                <a class="page-link pagination-btn" href="#" data-page="${currentPage - 1}">
                    <i class="fas fa-chevron-right"></i>
                </a>
            </li>`;
        }

        // أرقام الصفحات
        const startPage = Math.max(1, currentPage - 2);
        const endPage = Math.min(lastPage, currentPage + 2);

        if (startPage > 1) {
            paginationHtml += `<li class="page-item">
                <a class="page-link pagination-btn" href="#" data-page="1">1</a>
            </li>`;
            if (startPage > 2) {
                paginationHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }

        for (let i = startPage; i <= endPage; i++) {
            const activeClass = i === currentPage ? 'active' : '';
            paginationHtml += `<li class="page-item ${activeClass}">
                <a class="page-link pagination-btn" href="#" data-page="${i}">${i}</a>
            </li>`;
        }

        if (endPage < lastPage) {
            if (endPage < lastPage - 1) {
                paginationHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
            paginationHtml += `<li class="page-item">
                <a class="page-link pagination-btn" href="#" data-page="${lastPage}">${lastPage}</a>
            </li>`;
        }

        // زر التالي
        if (currentPage < lastPage) {
            paginationHtml += `<li class="page-item">
                <a class="page-link pagination-btn" href="#" data-page="${currentPage + 1}">
                    <i class="fas fa-chevron-left"></i>
                </a>
            </li>`;
        }

        paginationHtml += '</ul>';
        nav.html(paginationHtml);
    }

    // عرض تفاصيل السند
    async viewVoucher(e) {
        const voucherId = $(e.currentTarget).data('voucher-id');

        $('#voucherDetailsModal').modal('show');
        $('#details-loading').show();
        $('#voucher-details-content').children().not('#details-loading').hide();

        try {
            const response = await $.ajax({
                url: `/vouchers/${voucherId}`,
                method: 'GET',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            if (response.success) {
                this.renderVoucherDetails(response.data);
            } else {
                this.showError('فشل في تحميل تفاصيل السند');
            }
        } catch (error) {
            console.error('خطأ في تحميل تفاصيل السند:', error);
            this.showError('فشل في تحميل تفاصيل السند');
        } finally {
            $('#details-loading').hide();
        }
    }

    // عرض تفاصيل السند في النافذة المنبثقة
    renderVoucherDetails(voucher) {
        const typeText = voucher.type === 'receipt' ? 'سند قبض' : 'سند صرف';
        const typeClass = voucher.type === 'receipt' ? 'success' : 'warning';
        const statusText = voucher.status === 'active' ? 'نشط' : 'ملغي';
        const statusClass = voucher.status === 'active' ? 'success' : 'danger';

        const detailsHtml = `
            <div class="p-4">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h4 class="text-${typeClass} mb-3">
                            <i class="fas fa-file-invoice me-2"></i>
                            ${typeText} رقم ${voucher.voucher_number}
                        </h4>
                    </div>
                    <div class="col-md-6 text-end">
                        <span class="badge bg-${statusClass} bg-opacity-10 text-${statusClass} px-3 py-2 fs-6">
                            ${statusText}
                        </span>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <h6 class="card-title text-muted mb-3">
                                    <i class="fas fa-info-circle me-1"></i>
                                    معلومات أساسية
                                </h6>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <small class="text-muted">رقم السند:</small>
                                        <div class="fw-bold">${voucher.voucher_number}</div>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">التاريخ:</small>
                                        <div class="fw-bold">${this.formatDate(voucher.voucher_date)}</div>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">المبلغ:</small>
                                        <div class="fw-bold text-primary">${this.formatCurrency(voucher.amount)}</div>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">العملة:</small>
                                        <div class="fw-bold">${voucher.currency_code}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <h6 class="card-title text-muted mb-3">
                                    <i class="fas fa-user me-1"></i>
                                    معلومات الحساب
                                </h6>
                                <div class="mb-2">
                                    <small class="text-muted">اسم الحساب:</small>
                                    <div class="fw-bold">${voucher.account_name}</div>
                                </div>
                                <div class="mb-2">
                                    <small class="text-muted">نوع الحساب:</small>
                                    <div class="fw-bold">${voucher.account_type}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                ${voucher.description ? `
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <h6 class="card-title text-muted mb-2">
                                    <i class="fas fa-comment me-1"></i>
                                    الوصف
                                </h6>
                                <p class="mb-0">${voucher.description}</p>
                            </div>
                        </div>
                    </div>
                </div>
                ` : ''}

                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <h6 class="card-title text-muted mb-3">
                                    <i class="fas fa-clock me-1"></i>
                                    معلومات إضافية
                                </h6>
                                <div class="row g-2 small">
                                    <div class="col-md-6">
                                        <span class="text-muted">تاريخ الإنشاء:</span>
                                        <span class="fw-medium">${this.formatDateTime(voucher.created_at)}</span>
                                    </div>
                                    <div class="col-md-6">
                                        <span class="text-muted">آخر تحديث:</span>
                                        <span class="fw-medium">${this.formatDateTime(voucher.updated_at)}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        $('#voucher-details-content').html(detailsHtml);
        $('#edit-voucher').data('voucher-id', voucher.id).show();
    }

    // تأكيد الحذف
    confirmDelete(e) {
        const voucherId = $(e.currentTarget).data('voucher-id');
        const voucherRow = $(e.currentTarget).closest('tr');
        const voucherNumber = voucherRow.find('td:first').text().trim();
        const voucherType = voucherRow.find('.badge:first').text().trim();
        const voucherAmount = voucherRow.find('td:nth-child(4)').text().trim();

        this.deleteVoucherId = voucherId;

        const infoHtml = `
            <div class="text-start">
                <div class="mb-2"><strong>رقم السند:</strong> ${voucherNumber}</div>
                <div class="mb-2"><strong>النوع:</strong> ${voucherType}</div>
                <div class="mb-2"><strong>المبلغ:</strong> ${voucherAmount}</div>
            </div>
        `;

        $('#delete-voucher-info').html(infoHtml);
        $('#deleteConfirmModal').modal('show');
    }

    // حذف السند
    async deleteVoucher() {
        if (!this.deleteVoucherId) return;

        const deleteBtn = $('#confirm-delete');
        const originalText = deleteBtn.html();

        deleteBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>جاري الحذف...');

        try {
            const response = await $.ajax({
                url: `/vouchers/${this.deleteVoucherId}`,
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            if (response.success) {
                $('#deleteConfirmModal').modal('hide');
                this.showSuccess('تم حذف السند بنجاح');
                this.loadVouchers();
                this.loadStatistics();
            } else {
                this.showError(response.message || 'فشل في حذف السند');
            }
        } catch (error) {
            console.error('خطأ في حذف السند:', error);
            this.showError('فشل في حذف السند');
        } finally {
            deleteBtn.prop('disabled', false).html(originalText);
            this.deleteVoucherId = null;
        }
    }

    // تطبيق الفلاتر
    applyFilters() {
        this.filters = {
            type: $('#filter-type').val(),
            status: $('#filter-status').val(),
            dateFrom: $('#filter-date-from').val(),
            dateTo: $('#filter-date-to').val(),
            search: $('#filter-search').val()
        };
        
        this.currentPage = 1;
        this.loadVouchers();
    }

    // مسح الفلاتر
    clearFilters() {
        $('#filter-type, #filter-status').val('');
        $('#filter-date-from, #filter-date-to, #filter-search').val('');
        this.applyFilters();
    }

    // تحديث البيانات
    refreshData() {
        this.loadStatistics();
        this.loadVouchers();
        this.showSuccess('تم تحديث البيانات');
    }

    // تحرير السند
    editVoucher(e) {
        const voucherId = $(e.currentTarget).data('voucher-id');
        const voucherRow = $(e.currentTarget).closest('tr');
        const voucherType = voucherRow.find('.badge:first').text().trim().includes('قبض') ? 'receipt' : 'payment';

        // توجيه إلى صفحة التحرير المناسبة
        const editUrl = voucherType === 'receipt'
            ? `/vouchers/receipt/${voucherId}/edit`
            : `/vouchers/payment/${voucherId}/edit`;

        window.location.href = editUrl;
    }

    // طباعة السند
    printVoucher(e) {
        const voucherId = $(e.currentTarget).data('voucher-id');

        // فتح نافذة طباعة جديدة
        const printUrl = `/vouchers/${voucherId}/print`;
        const printWindow = window.open(printUrl, '_blank', 'width=800,height=600');

        if (printWindow) {
            printWindow.focus();
        } else {
            this.showError('فشل في فتح نافذة الطباعة. يرجى السماح بالنوافذ المنبثقة.');
        }
    }

    // طباعة السند الحالي من النافذة المنبثقة
    printCurrentVoucher() {
        const voucherId = $('#edit-voucher').data('voucher-id');
        if (voucherId) {
            this.printVoucher({ currentTarget: $('<div>').data('voucher-id', voucherId) });
        }
    }

    // تغيير الصفحة
    changePage(e) {
        e.preventDefault();
        const page = $(e.currentTarget).data('page');
        if (page && page !== this.currentPage) {
            this.currentPage = page;
            this.loadVouchers();
        }
    }

    // عرض حالة التحميل
    showLoading() {
        $('#loading-spinner').show();
        $('#vouchers-table, #empty-state, #pagination-container').hide();
    }

    // إخفاء حالة التحميل
    hideLoading() {
        $('#loading-spinner').hide();
    }

    // تحديث عدد السندات الإجمالي
    updateTotalCount(total) {
        $('#total-vouchers').text(this.formatNumber(total));
    }

    // عرض رسالة نجاح
    showSuccess(message) {
        // يمكن استخدام مكتبة التنبيهات المتاحة في النظام
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: 'نجح',
                text: message,
                timer: 3000,
                showConfirmButton: false
            });
        } else {
            alert(message);
        }
    }

    // عرض رسالة خطأ
    showError(message) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'خطأ',
                text: message
            });
        } else {
            alert(message);
        }
    }

    // تنسيق الأرقام
    formatNumber(number) {
        return new Intl.NumberFormat('ar-SA').format(number || 0);
    }

    // تنسيق العملة
    formatCurrency(amount) {
        return new Intl.NumberFormat('ar-SA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(amount || 0);
    }

    // تنسيق التاريخ
    formatDate(dateString) {
        if (!dateString) return '-';
        const date = new Date(dateString);
        return date.toLocaleDateString('ar-SA');
    }

    // تنسيق التاريخ والوقت
    formatDateTime(dateString) {
        if (!dateString) return '-';
        const date = new Date(dateString);
        return date.toLocaleString('ar-SA');
    }

    // تأخير تنفيذ الدالة (debounce)
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
}

// تشغيل الكلاس عند تحميل الصفحة
$(document).ready(function() {
    new VouchersIndex();
});
