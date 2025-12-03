/**
 * ========================================
 * تطبيق إدارة فواتير الشراء - JavaScript
 * ======================================== 
 */

// --- التحكم بالنوافذ المنبثقة ---

/**
 * فتح مودال محدد
 * @param {string} modalId - معرف المودال
 */
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        // إعادة تعيين الحسابات عند الفتح
        if (modalId === 'newGoldModal') calculateGrandTotal('new-gold-items-table', 'new-grand-total');
        if (modalId === 'scrapGoldModal') calculateGrandTotal('scrap-gold-items-table', 'scrap-grand-total');
    }
}

/**
 * إغلاق مودال محدد
 * @param {string} modalId - معرف المودال
 */
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
    }
}

/**
 * إغلاق المودل عند النقر خارج المحتوى
 */
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('show');
    }
}

/**
 * دالة لإظهار اختيار نوع الفاتورة
 */
function showInvoiceTypeSelection() {
    const overlay = document.getElementById('typeSelectionOverlay');
    const modal = document.getElementById('invoiceTypeModal');
    if (overlay) overlay.classList.add('show');
    if (modal) modal.classList.add('show');
}

/**
 * اختيار نوع الفاتورة وفتح النموذج المناسب
 * @param {string} type - نوع الفاتورة ('new-gold' أو 'scrap-gold')
 */
function selectInvoiceType(type) {
    const overlay = document.getElementById('typeSelectionOverlay');
    const modal = document.getElementById('invoiceTypeModal');
    if (overlay) overlay.classList.remove('show');
    if (modal) modal.classList.remove('show');
    
    if (type === 'new-gold') {
        openModal('newGoldModal');
    } else if (type === 'scrap-gold') {
        openModal('scrapGoldModal');
    }
}

/**
 * إغلاق نافذة الاختيار
 */
function closeTypeSelection() {
    const overlay = document.getElementById('typeSelectionOverlay');
    const modal = document.getElementById('invoiceTypeModal');
    if (overlay) overlay.classList.remove('show');
    if (modal) modal.classList.remove('show');
}

// --- إعدادات أولية ---

/**
 * تحميل الموردين من API
 */
async function loadSuppliers() {
    try {
        const response = await fetch('/api/suppliers');
        if (!response.ok) throw new Error('Failed to load suppliers');
        const suppliers = await response.json();
        
        const select = document.getElementById('new-supplier');
        if (select) {
            select.innerHTML = '<option value="">اختر مورد</option>';
            suppliers.forEach(supplier => {
                const option = document.createElement('option');
                option.value = supplier.AccountID;
                option.textContent = supplier.AccountName;
                select.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Error loading suppliers:', error);
    }
}

/**
 * تحميل العملاء من API
 */
async function loadCustomers() {
    try {
        const response = await fetch('/api/customers');
        if (!response.ok) throw new Error('Failed to load customers');
        const customers = await response.json();
        
        const select = document.getElementById('scrap-customer');
        if (select) {
            select.innerHTML = '<option value="">اختر عميل</option>';
            let defaultCustomerId = null;
            customers.forEach(customer => {
                const option = document.createElement('option');
                option.value = customer.AccountID;
                option.textContent = customer.AccountName;
                if (!defaultCustomerId && customer.AccountName && customer.AccountName.trim() === 'عميل نقدي') {
                    defaultCustomerId = customer.AccountID;
                }
                select.appendChild(option);
            });
            if (defaultCustomerId) {
                select.value = defaultCustomerId;
            }
        }
    } catch (error) {
        console.error('Error loading customers:', error);
    }
}

/**
 * تحميل المخازن من API
 */
async function loadWarehouses() {
    try {
        const response = await fetch('/api/warehouses');
        if (!response.ok) throw new Error('Failed to load warehouses');
        const warehouses = await response.json();
        
        const newWarehouseSelect = document.getElementById('new-warehouse');
        const scrapWarehouseSelect = document.getElementById('scrap-warehouse');
        
        if (newWarehouseSelect) {
            newWarehouseSelect.innerHTML = '<option value="">اختر مخزن</option>';
            warehouses.forEach(warehouse => {
                const option = document.createElement('option');
                option.value = warehouse.WarehouseID;
                option.textContent = warehouse.WarehouseName;
                if (warehouse.IsDefault) option.selected = true;
                newWarehouseSelect.appendChild(option);
            });
        }
        
        if (scrapWarehouseSelect) {
            scrapWarehouseSelect.innerHTML = '<option value="">اختر مخزن</option>';
            warehouses.forEach(warehouse => {
                const option = document.createElement('option');
                option.value = warehouse.WarehouseID;
                option.textContent = warehouse.WarehouseName;
                if (warehouse.IsDefault) option.selected = true;
                scrapWarehouseSelect.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Error loading warehouses:', error);
    }
}

/**
 * تحميل حسابات الدفع من API
 */
async function loadCashAccounts() {
    try {
        const response = await fetch('/api/cash-accounts');
        if (!response.ok) throw new Error('Failed to load cash accounts');
        const accounts = await response.json();
        
        const newAccountSelect = document.getElementById('new-payment-account');
        const scrapAccountSelect = document.getElementById('scrap-payment-account');
        
        if (newAccountSelect) {
            newAccountSelect.innerHTML = '<option value="">اختر حساب الدفع</option>';
            accounts.forEach(account => {
                const option = document.createElement('option');
                option.value = account.AccountID;
                option.textContent = account.AccountName;
                newAccountSelect.appendChild(option);
            });
        }
        
        if (scrapAccountSelect) {
            scrapAccountSelect.innerHTML = '<option value="">اختر حساب الدفع</option>';
            accounts.forEach(account => {
                const option = document.createElement('option');
                option.value = account.AccountID;
                option.textContent = account.AccountName;
                scrapAccountSelect.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Error loading cash accounts:', error);
    }
}

/**
 * تحميل الفئات من API
 */
async function loadCategories() {
    try {
        const response = await fetch('/api/categories');
        if (!response.ok) throw new Error('Failed to load categories');
        window.categoriesData = await response.json();
        window.puritiesData = Array.isArray(window.categoriesData)
            ? window.categoriesData.filter(cat => cat.CategoryType === 'Purity')
            : [];
    } catch (error) {
        console.error('Error loading categories:', error);
    }
}

/**
 * تحميل المنتجات من API
 */
async function loadProducts() {
    try {
        const response = await fetch('/api/products');
        if (!response.ok) throw new Error('Failed to load products');
        window.productsData = await response.json();
        window.scrapProductsMap = {};
        if (Array.isArray(window.productsData)) {
            window.productsData.forEach(product => {
                const typeName = (product.ProductType || '').toString().toLowerCase();
                if (typeName.includes('scrap') || typeName.includes('كسر')) {
                    const key = String(product.PurityID ?? '');
                    if (key) {
                        window.scrapProductsMap[key] = product.ProductID;
                    }
                }
            });
        }
    } catch (error) {
        console.error('Error loading products:', error);
    }
}

/**
 * تحميل أسعار الذهب من API
 */
async function loadGoldPrices() {
    try {
        const response = await fetch('/api/gold-prices');
        if (!response.ok) throw new Error('Failed to load gold prices');
        window.goldPricesData = await response.json();
    } catch (error) {
        console.error('Error loading gold prices:', error);
    }
}

/**
 * تحميل حساب الدفع الافتراضي (الصندوق الرئيسي)
 */
async function loadDefaultCashAccount() {
    try {
        const response = await fetch('/api/default-cash-account');
        if (!response.ok) throw new Error('Failed to load default cash account');
        const account = await response.json();
        if (account && account.AccountID) {
            // تعيين الحساب الافتراضي
            setTimeout(() => {
                const newAccountSelect = document.getElementById('new-payment-account');
                const scrapAccountSelect = document.getElementById('scrap-payment-account');

                if (newAccountSelect && newAccountSelect.querySelector(`option[value="${account.AccountID}"]`)) {
                    newAccountSelect.value = account.AccountID;
                }

                if (scrapAccountSelect && scrapAccountSelect.querySelector(`option[value="${account.AccountID}"]`)) {
                    scrapAccountSelect.value = account.AccountID;
                }
            }, 100);
        }
    } catch (error) {
        console.error('Error loading default cash account:', error);
    }
}

function getScrapProductIdForPurity(purityId) {
    if (!purityId) return null;
    const key = String(purityId);
    if (window.scrapProductsMap && Object.prototype.hasOwnProperty.call(window.scrapProductsMap, key)) {
        return window.scrapProductsMap[key];
    }
    if (Array.isArray(window.productsData)) {
        const product = window.productsData.find(prod => String(prod.PurityID) === key);
        if (product) {
            if (!window.scrapProductsMap) {
                window.scrapProductsMap = {};
            }
            window.scrapProductsMap[key] = product.ProductID;
            return product.ProductID;
        }
    }
    return null;
}

function populatePuritySelect(select) {
    if (!select || select.dataset.populated === 'true') return;
    const purities = window.puritiesData || [];
    const preferredValue = select.value || select.dataset.defaultValue || '';
    select.innerHTML = '<option value="">اختر العيار</option>';
    purities.forEach((purity, index) => {
        const option = document.createElement('option');
        option.value = purity.CategoryID;
        option.textContent = purity.CategoryName;
        const productId = getScrapProductIdForPurity(purity.CategoryID);
        if (productId) {
            option.dataset.productId = productId;
        }
        if (!select.dataset.firstPurityValue && index === 0) {
            select.dataset.firstPurityValue = option.value;
        }
        select.appendChild(option);
    });
    if (preferredValue && select.querySelector(`option[value="${preferredValue}"]`)) {
        select.value = preferredValue;
    } else if (!select.value && select.dataset.firstPurityValue) {
        select.value = select.dataset.firstPurityValue;
    } else if (!select.value && select.options.length > 1) {
        select.selectedIndex = 1;
    }
    select.dataset.populated = 'true';
}

function getGoldPriceForPurity(purityId) {
    if (!purityId || !Array.isArray(window.goldPricesData)) {
        return null;
    }
    const match = window.goldPricesData.find(price => String(price.category_id) === String(purityId));
    if (match && match.buy_price_per_gram) {
        return parseFloat(match.buy_price_per_gram);
    }
    if (match && match.sell_price_per_gram) {
        return parseFloat(match.sell_price_per_gram);
    }
    return null;
}

function applyPuritySelection(row, purityId) {
    if (!row) return;
    const priceInput = row.querySelector('.price-per-gram');
    const puritySelect = row.querySelector('.purity');
    const purityOption = puritySelect?.selectedOptions?.[0] || null;
    const productId = purityOption?.dataset.productId || getScrapProductIdForPurity(purityId);
    if (purityOption && productId) {
        purityOption.dataset.productId = productId;
    }
    const price = getGoldPriceForPurity(purityId);
    if (priceInput && price !== null) {
        priceInput.value = price.toFixed(2);
    } else if (priceInput && price === null) {
        priceInput.value = '';
    }
    calculateLineTotal(row, row.closest('table')?.id || '');
}

/**
 * إعدادات الصفحة عند التحميل
 */
document.addEventListener('DOMContentLoaded', async function() {
    // تحميل البيانات الديناميكية من API
    await Promise.all([
        loadSuppliers(),
        loadCustomers(),
        loadWarehouses(),
        loadCashAccounts(),
        loadCategories(),
        loadProducts(),
        loadGoldPrices(),
        loadDefaultCashAccount()
    ]);

    // تعيين تاريخ اليوم كقيمة افتراضية
    const today = new Date().toISOString().split('T')[0];
    const newDateField = document.getElementById('new-invoice-date');
    const scrapDateField = document.getElementById('scrap-purchase-date');
    if (newDateField) newDateField.value = today;
    if (scrapDateField) scrapDateField.value = today;

    // ربط المستمعين بالصفوف الموجودة بعد التأكد من تحميل البيانات
    setTimeout(() => {
        document.querySelectorAll('.item-row').forEach(row => {
            attachRowListeners(row);
        });
    }, 100);

    // مستمع طريقة التسوية في فاتورة الكسر
    const settlementMethodInputs = document.querySelectorAll('input[name="settlement-method"]');
    settlementMethodInputs.forEach(input => {
        input.addEventListener('change', function() {
            const cashFields = document.getElementById('cash-payment-fields');
            if (this.value === 'cash' && cashFields) {
                cashFields.style.display = 'grid';
            } else if (cashFields) {
                cashFields.style.display = 'none';
            }
        });
    });

    // معالج submit لـ new-gold-form
    const newGoldForm = document.getElementById('new-gold-form');
    if (newGoldForm) {
        newGoldForm.addEventListener('submit', handleNewGoldSubmit);
    }

    // معالج submit لـ scrap-gold-form
    const scrapGoldForm = document.getElementById('scrap-gold-form');
    if (scrapGoldForm) {
        scrapGoldForm.addEventListener('submit', handleScrapGoldSubmit);
    }
});

/**
 * عرض رسائل الأخطاء
 */
function displayErrors(errors, errorContainerId) {
    const container = document.getElementById(errorContainerId);
    if (!container) return;

    if (!errors || Object.keys(errors).length === 0) {
        container.style.display = 'none';
        container.innerHTML = '';
        clearFieldErrors();
        return;
    }

    let errorHtml = '<div style="background-color: #fee; border: 1px solid #faa; border-radius: 4px; padding: 10px; margin-bottom: 10px;">';
    errorHtml += '<strong style="color: #c33;">أخطاء في البيانات:</strong><ul style="margin: 5px 0; padding-left: 20px;">';

    Object.keys(errors).forEach(field => {
        const messages = errors[field];
        if (Array.isArray(messages)) {
            messages.forEach(message => {
                errorHtml += `<li style="color: #c33; margin: 3px 0;">${message}</li>`;
            });
        }
    });

    errorHtml += '</ul></div>';
    container.innerHTML = errorHtml;
    container.style.display = 'block';

    displayFieldErrors(errors);
}

/**
 * عرض الأخطاء تحت الحقول
 */
function displayFieldErrors(errors) {
    Object.keys(errors).forEach(field => {
        const errorElement = document.getElementById(`error-${field}`);
        if (errorElement) {
            const messages = errors[field];
            if (Array.isArray(messages) && messages.length > 0) {
                errorElement.textContent = messages[0];
                errorElement.style.display = 'block';
            }
        }
    });
}

/**
 * مسح رسائل الأخطاء من جميع الحقول
 */
function clearFieldErrors() {
    document.querySelectorAll('.error-text').forEach(el => {
        el.textContent = '';
        el.style.display = 'none';
    });
}

/**
 * معالج تقديم نموذج ذهب جديد
 */
function handleNewGoldSubmit(e) {
    e.preventDefault();
    clearFieldErrors();

    const items = [];
    const rows = document.querySelectorAll('#new-gold-items-table tbody tr.item-row');

    rows.forEach(row => {
        const productId = row.querySelector('.product')?.value;
        const weight = parseFloat(row.querySelector('.weight')?.value || 0);
        const pricePerGram = parseFloat(row.querySelector('.price-per-gram')?.value || 0);
        const quantity = parseInt(row.querySelector('.quantity')?.value || 1);
        const laborCost = parseFloat(row.querySelector('.manufacturing-fee')?.value || 0);

        if (productId && weight > 0 && pricePerGram > 0) {
            items.push({
                product_id: parseInt(productId),
                quantity: quantity,
                weight: weight,
                price_per_gram: pricePerGram,
                labor_cost: laborCost,
                stone_price: 0
            });
        }
    });

    if (items.length === 0) {
        displayErrors({ 'items': ['يجب إضافة صنف واحد على الأقل'] }, 'new-gold-errors');
        return;
    }

    const grandTotal = parseFloat(document.getElementById('new-grand-total')?.value || 0);
    const paidAmount = parseFloat(document.getElementById('new-amount-paid')?.value || 0);

    const formData = new FormData(document.getElementById('new-gold-form'));
    formData.append('supplier_id', document.getElementById('new-supplier').value);
    formData.append('warehouse_id', document.getElementById('new-warehouse').value);
    formData.append('transaction_date', document.getElementById('new-invoice-date').value);
    formData.append('payment_method', 'cash');
    formData.append('cash_account_id', document.getElementById('new-payment-account').value);
    formData.append('paid_amount', paidAmount);
    formData.append('notes', document.getElementById('new-notes').value);

    items.forEach((item, index) => {
        formData.append(`items[${index}][product_id]`, item.product_id);
        formData.append(`items[${index}][quantity]`, item.quantity);
        formData.append(`items[${index}][weight]`, item.weight);
        formData.append(`items[${index}][price_per_gram]`, item.price_per_gram);
        formData.append(`items[${index}][labor_cost]`, item.labor_cost);
        formData.append(`items[${index}][stone_price]`, item.stone_price);
    });

    fetch(document.getElementById('new-gold-form').action, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (response.status === 422) {
            return response.json().then(data => {
                displayErrors(data.errors || {}, 'new-gold-errors');
                throw new Error('Validation failed');
            });
        }
        if (response.status === 400) {
            return response.json().then(data => {
                displayErrors({ 'general': [data.error || 'حدث خطأ في العملية'] }, 'new-gold-errors');
                throw new Error('Operation failed');
            });
        }
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert('تم حفظ الفاتورة بنجاح');
            closeModal('newGoldModal');
            clearFieldErrors();
            setTimeout(() => location.reload(), 500);
        } else if (data.error) {
            displayErrors({ 'general': [data.error] }, 'new-gold-errors');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (error.message !== 'Validation failed' && error.message !== 'Operation failed') {
            displayErrors({ 'general': [error.message] }, 'new-gold-errors');
        }
    });
}

/**
 * معالج تقديم نموذج ذهب كسر
 */
function handleScrapGoldSubmit(e) {
    e.preventDefault();
    clearFieldErrors();

    const items = [];
    const rows = document.querySelectorAll('#scrap-gold-items-table tbody tr.item-row');

    rows.forEach(row => {
        const weight = parseFloat(row.querySelector('.weight')?.value || 0);
        const pricePerGram = parseFloat(row.querySelector('.price-per-gram')?.value || 0);
        const quantity = 1;
        const puritySelect = row.querySelector('.purity');
        const selectedOption = puritySelect?.selectedOptions?.[0] || null;
        const productId = selectedOption?.dataset.productId || getScrapProductIdForPurity(puritySelect?.value);

        if (weight > 0 && pricePerGram > 0 && productId) {
            items.push({
                product_id: parseInt(productId),
                quantity: quantity,
                weight: weight,
                price_per_gram: pricePerGram,
                purity_id: parseInt(puritySelect.value)
            });
        }
    });

    if (items.length === 0) {
        displayErrors({ 'items': ['يجب إضافة صنف واحد على الأقل'] }, 'scrap-gold-errors');
        return;
    }

    if (items.length !== rows.length) {
        displayErrors({ 'items': ['تحقق من اختيار العيار لكل بند'] }, 'scrap-gold-errors');
        return;
    }

    const paymentType = document.querySelector('input[name="settlement-method"]:checked').value;
    const paidAmount = parseFloat(document.getElementById('scrap-amount-paid')?.value || 0);

    const formData = new FormData(document.getElementById('scrap-gold-form'));
    formData.append('customer_id', document.getElementById('scrap-customer').value);
    formData.append('warehouse_id', document.getElementById('scrap-warehouse').value);
    formData.append('transaction_date', document.getElementById('scrap-purchase-date').value);
    formData.append('payment_type', paymentType);

    if (paymentType === 'cash') {
        formData.append('cash_account_id', document.getElementById('scrap-payment-account').value);
    }

    formData.append('paid_amount', paidAmount);
    formData.append('notes', document.getElementById('scrap-notes').value);

    items.forEach((item, index) => {
        formData.append(`items[${index}][product_id]`, item.product_id);
        formData.append(`items[${index}][quantity]`, item.quantity);
        formData.append(`items[${index}][weight]`, item.weight);
        formData.append(`items[${index}][price_per_gram]`, item.price_per_gram);
    });

    fetch(document.getElementById('scrap-gold-form').action, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (response.status === 422) {
            return response.json().then(data => {
                displayErrors(data.errors || {}, 'scrap-gold-errors');
                throw new Error('Validation failed');
            });
        }
        if (response.status === 400) {
            return response.json().then(data => {
                displayErrors({ 'general': [data.error || 'حدث خطأ في العملية'] }, 'scrap-gold-errors');
                throw new Error('Operation failed');
            });
        }
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert('تم حفظ الفاتورة بنجاح');
            closeModal('scrapGoldModal');
            clearFieldErrors();
            setTimeout(() => location.reload(), 500);
        } else if (data.error) {
            displayErrors({ 'general': [data.error] }, 'scrap-gold-errors');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (error.message !== 'Validation failed' && error.message !== 'Operation failed') {
            displayErrors({ 'general': [error.message] }, 'scrap-gold-errors');
        }
    });
}

// --- إضافة صف جديد للجدول ---

/**
 * إضافة صف جديد لجدول الفاتورة
 * @param {string} tableId - معرف الجدول
 */
function addRow(tableId) {
    const container = document.getElementById(tableId);
    if (!container) return;

    if (tableId === 'scrap-gold-items-table') {
        const tbody = container.querySelector('tbody');
        if (!tbody) return;

        const newRow = document.createElement('tr');
        newRow.className = 'item-row';
        newRow.innerHTML = `
            <td>
                <select class="purity" required></select>
            </td>
            <td><input type="number" class="weight" step="0.01" placeholder="0.00"></td>
            <td><input type="number" class="price-per-gram" step="0.01" placeholder="0.00"></td>
            <td class="line-total">0.00</td>
            <td><button type="button" class="btn-remove">حذف</button></td>
        `;
        tbody.appendChild(newRow);
        attachRowListeners(newRow);
        const puritySelect = newRow.querySelector('.purity');
        if (puritySelect && puritySelect.value) {
            applyPuritySelection(newRow, puritySelect.value);
        }
    } else if (tableId === 'new-gold-items-table') {
        const tbody = container.querySelector('tbody');
        const newRow = document.createElement('tr');
        newRow.className = 'item-row';
        newRow.innerHTML = `
            <td>
                <select class="product" required>
                    <option value="">اختر المنتج</option>
                </select>
            </td>
            <td><input type="number" class="quantity" value="1" min="1"></td>
            <td><input type="number" class="weight" step="0.01" placeholder="0.00"></td>
            <td><input type="text" class="purity" readonly placeholder="-"></td>
            <td><input type="number" class="price-per-gram" step="0.01" placeholder="0.00"></td>
            <td><input type="number" class="manufacturing-fee" step="0.01" placeholder="0.00"></td>
            <td class="line-total">0.00</td>
            <td><button type="button" class="btn-remove">حذف</button></td>
        `;
        tbody.appendChild(newRow);
        attachRowListeners(newRow);
    }
}

// --- ربط المستمعين بالصفوف ---

/**
 * ربط مستمعات الأحداث بصف من الصفوف
 * @param {HTMLElement} row - عنصر الصف
 */
function attachRowListeners(row) {
    const removeBtn = row.querySelector('.btn-remove');
    if (removeBtn) {
        removeBtn.addEventListener('click', function(e) {
            e.preventDefault();
            row.remove();
            // إعادة حساب الإجمالي
            let tableId;
            if (row.closest('table')) {
                tableId = row.closest('table').id;
            } else if (row.closest('.items-grid')) {
                tableId = row.closest('.items-grid').id;
            }
            const totalFieldId = tableId === 'new-gold-items-table' ? 'new-grand-total' : 'scrap-grand-total';
            calculateGrandTotal(tableId, totalFieldId);
        });
    }

    const puritySelect = row.querySelector('.purity');
    if (puritySelect) {
        populatePuritySelect(puritySelect);
        puritySelect.addEventListener('change', function() {
            let tableId;
            if (row.closest('table')) {
                tableId = row.closest('table').id;
            } else if (row.closest('.items-grid')) {
                tableId = row.closest('.items-grid').id;
            }
            applyPuritySelection(row, this.value);
            const totalFieldId = tableId === 'new-gold-items-table' ? 'new-grand-total' : 'scrap-grand-total';
            calculateGrandTotal(tableId, totalFieldId);
        });
        if (puritySelect.value) {
            applyPuritySelection(row, puritySelect.value);
        }
    }

    const productSelect = row.querySelector('.product');
    if (productSelect) {
        // ملء خيارات المنتجات (فقط إذا كانت فارغة)
        if (productSelect.querySelectorAll('option').length <= 1) {
            if (window.productsData && window.productsData.length > 0) {
                window.productsData.forEach(product => {
                    const option = document.createElement('option');
                    option.value = product.ProductID;
                    option.textContent = product.display_name || product.ProductName;
                    option.dataset.purity = product.Purity || '';
                    option.dataset.productTypeId = product.ProductTypeID || '';
                    productSelect.appendChild(option);
                });
            } else {
                console.warn('No products data available:', window.productsData);
            }
        }

        productSelect.addEventListener('change', function() {
            // جلب العيار والسعر من بيانات المنتج والأسعار
            if (!window.productsData) {
                console.error('Products data not loaded');
                return;
            }
            
            const selectedProduct = window.productsData.find(p => p.ProductID == this.value);
            if (selectedProduct) {
                // ملء حقل العيار
                const purityInput = row.querySelector('.purity');
                if (purityInput) {
                    purityInput.value = selectedProduct.Purity || '-';
                }

                // جلب السعر من جدول الأسعار
                const productTypeId = selectedProduct.ProductTypeID;
                const pricePerGramInput = row.querySelector('.price-per-gram');
                if (productTypeId && window.goldPricesData && pricePerGramInput) {
                    const priceData = window.goldPricesData.find(p => p.category_id == productTypeId);
                    if (priceData) {
                        pricePerGramInput.value = priceData.buy_price_per_gram;
                    }
                }

                // إعادة حساب الإجمالي
                let tableId;
                if (row.closest('table')) {
                    tableId = row.closest('table').id;
                } else if (row.closest('.items-grid')) {
                    tableId = row.closest('.items-grid').id;
                }
                const totalFieldId = tableId === 'new-gold-items-table' ? 'new-grand-total' : 'scrap-grand-total';
                calculateLineTotal(row, tableId);
                calculateGrandTotal(tableId, totalFieldId);
            }
        });
    }

    const inputs = row.querySelectorAll('input[type="number"]:not(.purity), select');
    inputs.forEach(input => {
        input.addEventListener('change', function() {
            let tableId;
            if (row.closest('table')) {
                tableId = row.closest('table').id;
            } else if (row.closest('.items-grid')) {
                tableId = row.closest('.items-grid').id;
            }
            const totalFieldId = tableId === 'new-gold-items-table' ? 'new-grand-total' : 'scrap-grand-total';
            calculateLineTotal(row, tableId);
            calculateGrandTotal(tableId, totalFieldId);

            // حساب المبلغ المتبقي إذا كان موجوداً
            if (tableId === 'new-gold-items-table') {
                updateRemainingAmount();
            }
        });
    });
}

// --- حساب إجمالي السطر ---

/**
 * حساب إجمالي السطر الواحد
 * @param {HTMLElement} row - عنصر الصف
 * @param {string} tableId - معرف الجدول
 */
function calculateLineTotal(row, tableId) {
    const lineTotal = row.querySelector('.line-total');
    if (!lineTotal) return;

    let total = 0;

    if (tableId === 'new-gold-items-table') {
        const weight = parseFloat(row.querySelector('.weight')?.value || 0);
        const pricePerGram = parseFloat(row.querySelector('.price-per-gram')?.value || 0);
        const manufacturingFee = parseFloat(row.querySelector('.manufacturing-fee')?.value || 0);

        total = (weight * pricePerGram) + manufacturingFee;
    } else if (tableId === 'scrap-gold-items-table') {
        const weight = parseFloat(row.querySelector('.weight')?.value || 0);
        const pricePerGram = parseFloat(row.querySelector('.price-per-gram')?.value || 0);

        total = weight * pricePerGram;
    }

    lineTotal.textContent = total.toFixed(2);
}

// --- حساب الإجمالي النهائي ---

/**
 * حساب الإجمالي النهائي للفاتورة
 * @param {string} tableId - معرف الجدول
 * @param {string} totalFieldId - معرف حقل الإجمالي
 */
function calculateGrandTotal(tableId, totalFieldId) {
    const table = document.getElementById(tableId);
    const totalField = document.getElementById(totalFieldId);
    if (!table || !totalField) return;

    const rows = table.querySelectorAll('.item-row');
    let grandTotal = 0;

    rows.forEach(row => {
        const lineTotalCell = row.querySelector('.line-total');
        let lineTotalValue = 0;
        if (lineTotalCell) {
            if (lineTotalCell.textContent && lineTotalCell.textContent.trim() !== '') {
                lineTotalValue = parseFloat(lineTotalCell.textContent) || 0;
            } else if (lineTotalCell.dataset.value) {
                lineTotalValue = parseFloat(lineTotalCell.dataset.value) || 0;
            }
        }
        grandTotal += lineTotalValue;
    });

    totalField.value = grandTotal.toFixed(2);
}

// --- حساب المبلغ المتبقي ---

/**
 * تحديث المبلغ المتبقي
 */
function updateRemainingAmount() {
    const grandTotal = parseFloat(document.getElementById('new-grand-total')?.value || 0);
    const amountPaid = parseFloat(document.getElementById('new-amount-paid')?.value || 0);
    const remainingField = document.getElementById('new-amount-remaining');

    if (remainingField) {
        remainingField.value = (grandTotal - amountPaid).toFixed(2);
    }
}

// --- ربط حساب المبلغ المتبقي بحقل المبلغ المدفوع ---

/**
 * ربط مستمع حساب المبلغ المتبقي
 */
document.addEventListener('DOMContentLoaded', function() {
    const amountPaidField = document.getElementById('new-amount-paid');
    if (amountPaidField) {
        amountPaidField.addEventListener('input', updateRemainingAmount);
    }
});