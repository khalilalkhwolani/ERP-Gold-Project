// ============================================
// Sales Invoice Modal JavaScript - الخوارزمية الكاملة
// ============================================

let invoiceItems = [];
let itemCounter = 0;
let currentWarehouseId = null;

/**
 * Escape HTML special characters to prevent XSS
 */
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Initialize modal when opened
document.addEventListener('DOMContentLoaded', function() {
    const invoiceModal = document.getElementById('invoiceModal');
    
    // Initialize event listeners
    setupModalListeners();
    
    // Setup modal show event
    if (invoiceModal) {
        invoiceModal.addEventListener('show.bs.modal', function() {
            // Reset the form when modal is opened
            const form = document.getElementById('invoiceForm');
            if (form) {
                form.reset();
                form.classList.remove('was-validated');
            }
            
            // Initialize invoice defaults (including warehouse)
            initializeInvoiceDefaults();
            clearItemSearch();
        });
    }
});

/**
 * Setup modal event listeners
 */
function setupModalListeners() {
    // Invoice form inputs
    document.getElementById('invoiceDate')?.addEventListener('change', updateTotals);
    document.getElementById('currencySelect')?.addEventListener('change', updateCurrencyDisplay);
    
    // Discount and Payment inputs - trigger total update
    document.getElementById('discountPercent')?.addEventListener('input', updateTotals);
    document.getElementById('paidAmount')?.addEventListener('input', updateTotals);
    
    // Warehouse selection (important for inventory filtering)
    document.getElementById('warehouseSelect')?.addEventListener('change', function(e) {
        const value = parseInt(e.target.value);
        currentWarehouseId = !isNaN(value) ? value : null;
        clearItemSearch();
    });
    
    // Item search with debounce
    document.getElementById('itemSearch')?.addEventListener('input', debounce(function(e) {
        if (e.target.value.trim().length > 0) {
            searchItems(e.target.value);
        } else {
            clearItemSearch();
        }
    }, 500));
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const dropdown = document.getElementById('itemSearchResults');
        const searchInput = document.getElementById('itemSearch');
        const searchContainer = document.querySelector('.search-container');
        
        if (dropdown && !searchContainer?.contains(e.target)) {
            clearItemSearch();
        }
    });
    
    // Add item form submit
    document.getElementById('addItemSubmitBtn')?.addEventListener('click', addItemFromModal);
    
    // Save invoice buttons
    document.getElementById('saveInvoiceBtn')?.addEventListener('click', saveInvoice);
    document.getElementById('saveDraftBtn')?.addEventListener('click', saveDraft);
    
    // Reset form when modal is hidden
    const invoiceModal = document.getElementById('invoiceModal');
    if (invoiceModal) {
        invoiceModal.addEventListener('hidden.bs.modal', resetInvoiceModal);
    }
}

/**
 * Initialize invoice number
 */
function initializeInvoiceNumber() {
    const invoiceNumber = generateInvoiceNumber();
    document.getElementById('invoiceNumber').value = invoiceNumber;
}

/**
 * Initialize all invoice form defaults
 */
function initializeInvoiceDefaults() {
    // 1. Set invoice number
    const invoiceNumber = generateInvoiceNumber();
    const invoiceNumberField = document.getElementById('invoiceNumber');
    if (invoiceNumberField) {
        invoiceNumberField.value = invoiceNumber;
    }
    
    // 2. Set today's date
    const today = new Date().toISOString().split('T')[0];
    const invoiceDateField = document.getElementById('invoiceDate');
    if (invoiceDateField) {
        invoiceDateField.value = today;
    }
    
    // 3. Set default warehouse
    const warehouseSelect = document.getElementById('warehouseSelect');
    if (warehouseSelect) {
        const defaultWarehouse = Array.from(warehouseSelect.options).find(
            opt => opt.getAttribute('data-is-default') === 'true'
        );
        if (defaultWarehouse) {
            warehouseSelect.value = defaultWarehouse.value;
            currentWarehouseId = parseInt(defaultWarehouse.value);
        }
    }
    
    // 4. Set default currency
    const currencySelect = document.getElementById('currencySelect');
    if (currencySelect) {
        const defaultCurrency = Array.from(currencySelect.options).find(
            opt => opt.getAttribute('data-is-default') === 'true'
        );
        if (defaultCurrency) {
            currencySelect.value = defaultCurrency.value;
        }
    }
    
    // 5. Initialize payment and charges fields
    const discountPercentField = document.getElementById('discountPercent');
    if (discountPercentField) {
        discountPercentField.value = '0';
    }
    
    // Set payment account to main cashbox (from data attribute)
    const paymentAccountSelect = document.getElementById('paymentAccountSelect');
    if (paymentAccountSelect) {
        const mainAccountId = paymentAccountSelect.getAttribute('data-main-account');
        if (mainAccountId) {
            paymentAccountSelect.value = mainAccountId;
        }
    }
    
    const paidAmountField = document.getElementById('paidAmount');
    if (paidAmountField) {
        paidAmountField.value = '0';
    }
    
    // 6. Update totals display
    updateTotals();
}

/**
 * Generate unique invoice number
 */
function generateInvoiceNumber() {
    const date = new Date();
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const random = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
    return `INV-${year}${month}${day}-${random}`;
}

/**
 * Debounce function
 */
function debounce(func, wait) {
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

/**
 * Search items from API
 */
function searchItems(searchTerm) {
    if (!currentWarehouseId) {
        showToast('يرجى اختيار مستودع أولاً', 'warning');
        return;
    }

    if (searchTerm.trim() === '') {
        clearItemSearch();
        return;
    }
    
    // Show loading state
    const dropdown = document.getElementById('itemSearchResults');
    if (!dropdown) return;
    
    dropdown.style.display = 'block';
    dropdown.innerHTML = '<div class="p-2"><span class="text-muted">جاري البحث...</span></div>';

    // Call API endpoint
    fetch(`/api/sales/search-items?search=${encodeURIComponent(searchTerm)}&warehouse_id=${currentWarehouseId}`, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success && data.data.length > 0) {
            displayItemSearchResults(data.data);
        } else {
            dropdown.innerHTML = '<div class="p-2"><span class="text-danger">لا توجد نتائج</span></div>';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        dropdown.innerHTML = '<div class="p-2"><span class="text-danger">خطأ في البحث</span></div>';
    });
}

/**
 * عرض نتائج البحث
 */
function displayItemSearchResults(items) {
    const dropdown = document.getElementById('itemSearchResults');
    if (!dropdown) return;
    
    let html = '';
    items.forEach((item, index) => {
        // Create unique ID for this item
        const itemKey = `search-result-${index}`;
        
        html += `
            <div class="search-result-item p-2 border-bottom" data-item-id="${itemKey}" style="cursor: pointer; transition: background-color 0.2s;">
                <div class="d-flex justify-content-between">
                    <strong>${escapeHtml(item.code)}</strong>
                    <small class="text-muted">${escapeHtml(item.product_name)}</small>
                </div>
                <div class="small text-muted">
                    الوزن: ${escapeHtml(item.total_weight.toString())} جرام | القطع: ${escapeHtml(item.pieces_count.toString())} | العيار: ${escapeHtml(item.purity?.toString() || 'غير محدد')} | المصنعية: ${escapeHtml(item.labor_cost.toString())}
                </div>
            </div>
        `;
    });
    
    dropdown.style.display = 'block';
    dropdown.innerHTML = html || '<div class="p-2"><span class="text-danger">لا توجد نتائج</span></div>';
    
    // Add event listeners to all search result items
    items.forEach((item, index) => {
        const itemKey = `search-result-${index}`;
        const element = dropdown.querySelector(`[data-item-id="${itemKey}"]`);
        if (element) {
            element.addEventListener('click', function() {
                selectSearchItem(item.id, item.code, item.product_name, item.purity, item.total_weight, item.labor_cost);
            });
        }
    });
}

/**
 * اختيار صنف من نتائج البحث
 */
function selectSearchItem(itemId, itemCode, productName, purity, totalWeight, laborCost) {
    // تعبئة حقول النموذج
    document.getElementById('itemCode').value = itemCode;
    document.getElementById('itemName').value = productName;
    document.getElementById('itemQty').value = totalWeight;
    document.getElementById('purity').value = purity;
    document.getElementById('laborCost').value = laborCost;
    
    // تخزين معرف عنصر المخزون
    document.getElementById('inventoryItemId').value = itemId;
    
    // مسح نتائج البحث
    clearItemSearch();
    
    // مسح حقل البحث
    document.getElementById('itemSearch').value = '';
    
    // فتح نموذج إضافة الصنف تلقائياً
    const addItemModal = new bootstrap.Modal(document.getElementById('addItemModal'));
    addItemModal.show();
    
    // إظهار رسالة تعليمية واضحة
    showToast('✓ تم تحديد الصنف بنجاح!\nالرجاء إدخال سعر الجرام والمصنعية ثم اضغط إضافة الصنف', 'info');
}

/**
 * مسح نتائج البحث
 */
function clearItemSearch() {
    const dropdown = document.getElementById('itemSearchResults');
    if (dropdown) {
        dropdown.innerHTML = '';
        dropdown.style.display = 'none';
    }
}

/**
 * Add item from the modal form
 */
function addItemFromModal() {
    const form = document.getElementById('addItemForm');
    
    // Validate form
    if (!form.checkValidity()) {
        form.classList.add('was-validated');
        return;
    }
    
    // Get item details
    const inventoryItemId = parseInt(document.getElementById('inventoryItemId').value);
    const itemCode = document.getElementById('itemCode').value;
    const itemName = document.getElementById('itemName').value;
    const weight = parseFloat(document.getElementById('itemQty').value);
    const goldPricePerGram = parseFloat(document.getElementById('itemPrice').value);
    const purity = parseFloat(document.getElementById('purity').value);
    const laborCost = parseFloat(document.getElementById('laborCost').value) || 0;
    const stonePrice = parseFloat(document.getElementById('stonePrice').value) || 0;
    
    // Validate
    if (!inventoryItemId) {
        showToast('يرجى اختيار صنف من قائمة البحث', 'warning');
        return;
    }
    
    if (weight <= 0 || goldPricePerGram <= 0) {
        showToast('الوزن وسعر الجرام يجب أن يكونا أكبر من صفر', 'warning');
        return;
    }
    
    // Create item object with all required fields
    const item = {
        id: ++itemCounter,
        inventory_item_id: inventoryItemId,
        code: itemCode,
        name: itemName,
        weight: weight,
        gold_price_per_gram: goldPricePerGram,
        labor_cost: laborCost,
        stone_price: stonePrice
    };
    
    // Add to items array
    invoiceItems.push(item);
    
    // Add to table
    addItemToTable(item);
    
    // Update totals
    updateTotals();
    
    // Clear form
    form.reset();
    form.classList.remove('was-validated');
    document.getElementById('inventoryItemId').value = '';
    
    // Close add item modal
    const addItemModal = bootstrap.Modal.getInstance(document.getElementById('addItemModal'));
    if (addItemModal) {
        addItemModal.hide();
    }
    
    // Show success message
    showToast('تم إضافة الصنف بنجاح', 'success');
}

/**
 * Add item row to table
 */
function addItemToTable(item) {
    const tableBody = document.getElementById('itemsTableBody');
    const emptyState = document.getElementById('emptyItemsState');
    
    // Hide empty state if visible
    if (emptyState) {
        emptyState.style.display = 'none';
    }
    
    // Create row with all gold-related fields
    const row = document.createElement('tr');
    row.setAttribute('data-item-id', item.id);
    row.setAttribute('data-inventory-item-id', item.inventory_item_id);
    row.innerHTML = `
        <td><span class="badge badge-gold">${item.id}</span></td>
        <td><strong>${item.code}</strong></td>
        <td>${item.name}</td>
        <td><input type="number" class="form-control form-control-sm item-weight" value="${item.weight}" min="0.01" step="0.01" title="الوزن (جرام)"></td>
        <td><input type="number" class="form-control form-control-sm item-gold-price" value="${item.gold_price_per_gram}" min="0" step="0.01" title="سعر الجرام"></td>
        <td><input type="number" class="form-control form-control-sm item-labor-cost" value="${item.labor_cost}" min="0" step="0.01" title="المصنعية"></td>
        <td><input type="number" class="form-control form-control-sm item-stone-price" value="${item.stone_price}" min="0" step="0.01" title="سعر الأحجار"></td>
        <td class="fw-bold text-success item-line-total">${calculateGoldItemTotal(item.weight, item.gold_price_per_gram, item.labor_cost, item.stone_price).toFixed(2)}</td>
        <td>
            <button class="btn-action btn-delete" onclick="removeItem(${item.id})">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;
    
    // Add event listeners to inputs
    const inputs = row.querySelectorAll('input');
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            const itemRow = this.closest('tr');
            updateItemRow(itemRow);
            updateTotals();
        });
    });
    
    tableBody.appendChild(row);
}

/**
 * Calculate item total for gold items
 * Formula: (weight * gold_price_per_gram) + labor_cost + stone_price
 */
function calculateGoldItemTotal(weight, goldPricePerGram, laborCost, stonePrice) {
    const goldTotal = (weight * goldPricePerGram) + (laborCost || 0) + (stonePrice || 0);
    return goldTotal;
}

/**
 * Calculate item total (legacy - for compatibility)
 */
function calculateItemTotal(qty, price, discount) {
    const subtotal = qty * price;
    const discountAmount = subtotal * (discount / 100);
    return subtotal - discountAmount;
}

/**
 * Update item row values
 */
function updateItemRow(row) {
    // For gold items
    const weight = parseFloat(row.querySelector('.item-weight')?.value) || 0;
    const goldPrice = parseFloat(row.querySelector('.item-gold-price')?.value) || 0;
    const laborCost = parseFloat(row.querySelector('.item-labor-cost')?.value) || 0;
    const stonePrice = parseFloat(row.querySelector('.item-stone-price')?.value) || 0;
    
    const total = calculateGoldItemTotal(weight, goldPrice, laborCost, stonePrice);
    const totalElement = row.querySelector('.item-line-total');
    if (totalElement) {
        totalElement.textContent = total.toFixed(2);
    }
}

/**
 * Remove item from table
 */
function removeItem(itemId) {
    if (!confirm('هل أنت متأكد من حذف هذا الصنف؟')) {
        return;
    }
    
    // Remove from array
    invoiceItems = invoiceItems.filter(item => item.id !== itemId);
    
    // Remove from table
    const row = document.querySelector(`tr[data-item-id="${itemId}"]`);
    if (row) {
        row.remove();
    }
    
    // Show empty state if no items
    const tableBody = document.getElementById('itemsTableBody');
    const emptyState = document.getElementById('emptyItemsState');
    if (tableBody.children.length === 0 && emptyState) {
        emptyState.style.display = 'block';
    }
    
    // Update totals
    updateTotals();
    
    showToast('تم حذف الصنف', 'info');
}

/**
 * Update all totals
 */
function updateTotals() {
    let subtotal = 0;
    
    // Calculate subtotal from all rows (gold items)
    const rows = document.querySelectorAll('#itemsTableBody tr');
    rows.forEach(row => {
        const weight = parseFloat(row.querySelector('.item-weight')?.value) || 0;
        const goldPrice = parseFloat(row.querySelector('.item-gold-price')?.value) || 0;
        const laborCost = parseFloat(row.querySelector('.item-labor-cost')?.value) || 0;
        const stonePrice = parseFloat(row.querySelector('.item-stone-price')?.value) || 0;
        
        const itemTotal = calculateGoldItemTotal(weight, goldPrice, laborCost, stonePrice);
        subtotal += itemTotal;
    });
    
    // Get discount and shipping
    const discountPercent = parseFloat(document.getElementById('discountPercent')?.value) || 0;
    const shippingCost = parseFloat(document.getElementById('shippingCost')?.value) || 0;
    
    // Calculate discount amount
    const discountAmount = (subtotal * discountPercent) / 100;
    
    // Calculate tax (15% on subtotal after discount)
    const taxableAmount = subtotal - discountAmount;
    const taxAmount = (taxableAmount * 15) / 100;
    
    // Calculate final total
    const grandTotal = subtotal - discountAmount + taxAmount + shippingCost;
    
    // Update display
    const subtotalElement = document.getElementById('subtotal');
    const taxElement = document.getElementById('tax');
    const discountElement = document.getElementById('discount');
    const shippingElement = document.getElementById('shipping');
    const grandTotalElement = document.getElementById('grandTotal');
    
    if (subtotalElement) subtotalElement.textContent = formatCurrency(subtotal);
    if (discountElement) discountElement.textContent = formatCurrency(discountAmount);
    if (shippingElement) shippingElement.textContent = formatCurrency(shippingCost);
    if (taxElement) taxElement.textContent = formatCurrency(taxAmount);
    if (grandTotalElement) grandTotalElement.textContent = formatCurrency(grandTotal);
}

/**
 * Format currency
 */
function formatCurrency(amount) {
    const currencySelect = document.getElementById('currencySelect');
    const selectedOption = currencySelect?.options[currencySelect.selectedIndex];
    const currencyCode = selectedOption?.getAttribute('data-currency-code') ;
    
    const currencySymbols = {
        'SAR': 'ريال',
        'USD': '$',
        'AED': 'د.إ',
        'EGP': '£'
    };
    
    const symbol = currencySymbols[currencyCode] || currencyCode;
    return amount.toFixed(2) + ' ' + symbol;
}

/**
 * Update currency display when changed
 */
function updateCurrencyDisplay() {
    updateTotals();
}

/**
 * Save invoice
 */
function saveInvoice() {
    // Validate form
    const form = document.getElementById('invoiceForm');
    if (!form.checkValidity()) {
        form.classList.add('was-validated');
        showToast('يرجى ملء جميع الحقول المطلوبة', 'warning');
        return;
    }
    
    // Validate items
    if (invoiceItems.length === 0) {
        showToast('يرجى إضافة صنف واحد على الأقل', 'warning');
        return;
    }
    
    // Prepare items array
    const items = invoiceItems.map(item => ({
        inventory_item_id: item.inventory_item_id,
        weight: parseFloat(item.weight),
        gold_price_per_gram: parseFloat(item.gold_price_per_gram),
        labor_cost: parseFloat(item.labor_cost) || 0,
        stone_price: parseFloat(item.stone_price) || 0
    }));
    
    // Show loading state
    const btn = document.getElementById('saveInvoiceBtn');
    const btnText = btn.querySelector('span');
    const spinner = btn.querySelector('.spinner-modern');
    
    btnText.style.display = 'none';
    spinner.style.display = 'inline-block';
    btn.disabled = true;
    
    // Prepare data
    const invoiceData = {
        customer_id: parseInt(document.getElementById('customerSelect').value),
        warehouse_id: parseInt(document.getElementById('warehouseSelect').value),
        currency_id: parseInt(document.getElementById('currencySelect').value),
        payment_account_id: parseInt(document.getElementById('paymentAccountSelect').value),
        transaction_date: document.getElementById('invoiceDate').value,
        paid_amount: parseFloat(document.getElementById('paidAmount').value) || 0,
        discount_percent: parseFloat(document.getElementById('discountPercent').value) || 0,
        notes: document.getElementById('invoiceNotes').value,
        items: items
    };
    
    // Send to server
    fetch('/api/sales/create', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(invoiceData)
    })
    .then(response => response.json())
    .then(data => {
        // Reset button
        btnText.style.display = 'inline';
        spinner.style.display = 'none';
        btn.disabled = false;
        
        if (data.success) {
            showToast(`تم إنشاء الفاتورة بنجاح! رقم الفاتورة: ${data.transaction_number}`, 'success');
            
            // Close modal after delay
            setTimeout(() => {
                bootstrap.Modal.getInstance(document.getElementById('invoiceModal')).hide();
                resetInvoiceModal();
                
                // Reload page or update list
                location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'حدث خطأ أثناء حفظ الفاتورة', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        
        // Reset button
        btnText.style.display = 'inline';
        spinner.style.display = 'none';
        btn.disabled = false;
        
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    });
}

/**
 * Save draft
 */
function saveDraft() {
    // Validate items
    if (invoiceItems.length === 0) {
        showToast('يرجى إضافة صنف واحد على الأقل', 'warning');
        return;
    }
    
    // Prepare data
    const invoiceData = {
        invoice_number: document.getElementById('invoiceNumber').value,
        invoice_date: document.getElementById('invoiceDate').value,
        customer_id: document.getElementById('customerSelect').value,
        warehouse_id: document.getElementById('warehouseSelect').value,
        currency_id: document.getElementById('currencySelect').value,
        payment_method: document.getElementById('paymentMethodSelect').value,
        discount_percent: parseFloat(document.getElementById('discountPercent').value) || 0,
        payment_account_id: parseInt(document.getElementById('paymentAccountSelect').value) || null,
        paid_amount: parseFloat(document.getElementById('paidAmount').value) || 0,
        notes: document.getElementById('invoiceNotes').value,
        items: invoiceItems,
        status: 'draft'
    };
    
    // Send to server
    fetch('/api/sales', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify(invoiceData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('تم حفظ المسودة بنجاح!', 'success');
            
            // Close modal after delay
            setTimeout(() => {
                bootstrap.Modal.getInstance(document.getElementById('invoiceModal')).hide();
                resetInvoiceModal();
            }, 1500);
        } else {
            showToast(data.message || 'حدث خطأ أثناء حفظ المسودة', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    });
}

/**
 * Reset invoice modal
 */
function resetInvoiceModal() {
    // Clear items
    invoiceItems = [];
    itemCounter = 0;
    
    // Clear table
    document.getElementById('itemsTableBody').innerHTML = '';
    document.getElementById('emptyItemsState').style.display = 'block';
    
    // Reset form
    document.getElementById('invoiceForm').classList.remove('was-validated');
    document.getElementById('invoiceDate').value = new Date().toISOString().split('T')[0];
    document.getElementById('invoiceNotes').value = '';
    
    // Reset payment and charges fields
    document.getElementById('discountPercent').value = '0';
    document.getElementById('paymentAccountSelect').value = '';
    document.getElementById('paidAmount').value = '0';
    
    // Reset totals
    updateTotals();
    
    // Generate new invoice number
    initializeInvoiceNumber();
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    const toastHtml = `
        <div class="alert alert-${getAlertClass(type)} alert-dismissible fade show position-fixed" style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
            <i class="fas fa-${getIconClass(type)} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    const toast = document.createElement('div');
    toast.innerHTML = toastHtml;
    document.body.appendChild(toast);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        const alert = toast.querySelector('.alert');
        if (alert) {
            alert.remove();
        }
    }, 3000);
}

/**
 * Get alert class for toast
 */
function getAlertClass(type) {
    const classes = {
        'success': 'success',
        'error': 'danger',
        'warning': 'warning',
        'info': 'info'
    };
    return classes[type] || 'info';
}

/**
 * Get icon class for toast
 */
function getIconClass(type) {
    const icons = {
        'success': 'check-circle',
        'error': 'exclamation-circle',
        'warning': 'exclamation-triangle',
        'info': 'info-circle'
    };
    return icons[type] || 'info-circle';
}

/**
 * Search/Filter functions for the sales list
 */
function searchSales() {
    const searchTerm = document.getElementById('searchTerm')?.value || '';
    const dateFrom = document.getElementById('dateFrom')?.value || '';
    const dateTo = document.getElementById('dateTo')?.value || '';
    const customer = document.getElementById('customerFilter')?.value || '';
    const paymentStatus = document.getElementById('paymentStatusFilter')?.value || '';
    
    // Build query
    const params = new URLSearchParams();
    if (searchTerm) params.append('search', searchTerm);
    if (dateFrom) params.append('date_from', dateFrom);
    if (dateTo) params.append('date_to', dateTo);
    if (customer) params.append('customer', customer);
    if (paymentStatus) params.append('payment_status', paymentStatus);
    
    // Fetch results
    fetch(`/api/sales?${params.toString()}`)
        .then(response => response.json())
        .then(data => {
            displaySalesResults(data);
        })
        .catch(error => console.error('Error:', error));
}

function clearFilters() {
    document.getElementById('searchTerm').value = '';
    document.getElementById('dateFrom').value = new Date().toISOString().split('T')[0].split('-')[0] + '-01-01';
    document.getElementById('dateTo').value = new Date().toISOString().split('T')[0];
    document.getElementById('customerFilter').value = '';
    document.getElementById('paymentStatusFilter').value = '';
    
    searchSales();
}

function refreshSales() {
    searchSales();
}

function exportSales() {
    // Implement export functionality
    showToast('يتم إعداد التصدير...', 'info');
}

function displaySalesResults(data) {
    // Update table with results
    console.log('Sales results:', data);
}