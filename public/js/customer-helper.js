(function (global) {
  // Lightweight helper to manage "new customer" inline form across pages
  const qs = (sel, ctx = document) => ctx.querySelector(sel);

  function getCsrfToken() {
    const el = qs('meta[name="csrf-token"]');
    return el ? el.getAttribute('content') : '';
  }

  function initNewCustomerForm(options) {
    const {
      addButton,
      formContainer,
      saveButton,
      cancelButton,
      inputs: { name, phone, address },
      onSelected,
    } = options;

    if (!addButton || !formContainer || !saveButton || !cancelButton || !name) return;

    function clearForm() {
      name.value = '';
      if (phone) phone.value = '';
      if (address) address.value = '';
    }

    function showForm() {
      formContainer.style.display = 'block';
      name.focus();
    }

    function hideForm() {
      formContainer.style.display = 'none';
      clearForm();
    }

    async function saveCustomer() {
      const customerName = (name.value || '').trim();
      if (!customerName) {
        dispatchAlert('يرجى إدخال اسم العميل', 'danger');
        return;
      }

      const payload = {
        AccountName: customerName,
        AccountType: 'Customer',
        PhoneNumber: (phone && phone.value.trim()) || null,
        Address: (address && address.value.trim()) || null,
        IsActive: 1,
      };

      try {
        saveButton.disabled = true;
        const original = saveButton.innerHTML;
        saveButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>جاري الحفظ...';

        const res = await fetch('/payments/api/customers', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'Accept': 'application/json',
 'X-Requested-With': 'XMLHttpRequest'
    },
             credentials: 'same-origin',
          body: JSON.stringify(payload),
});
      const data = await res.json().catch(() => ({}));

      if (res.ok && data && data.success && data.account) {
        dispatchAlert('تم إضافة العميل بنجاح', 'success');
        if (typeof onSelected === 'function') onSelected(data.account);
        hideForm();
      } else {
        const msg = (data && (data.message || (Array.isArray(data.errors) && data.errors.join(', ')))) || 'خطأ غير معروف';
        dispatchAlert('حدث خطأ في إضافة العميل: ' + msg, 'danger');
      }

      saveButton.innerHTML = original;
      saveButton.disabled = false;
    } catch (err) {
      saveButton.disabled = false;
      dispatchAlert('حدث خطأ في الاتصال', 'danger');
      // eslint-disable-next-line no-console
      console.error('save customer error:', err);
    }
  }

  addButton.addEventListener('click', showForm);
  cancelButton.addEventListener('click', hideForm);
  saveButton.addEventListener('click', saveCustomer);

  return { showForm, hideForm, clearForm };
}

  function dispatchAlert(message, type) {
  // Try to insert into .form-card if exists; otherwise append to body
  const container = qs('.form-card') || document.body;
  const alertDiv = document.createElement('div');
  alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
  alertDiv.innerHTML = `
      ${message}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
  if (qs('.form-section', container)) {
    container.insertBefore(alertDiv, qs('.form-section', container));
  } else {
    container.appendChild(alertDiv);
  }
  setTimeout(() => alertDiv.remove(), 5000);
}

global.CustomerHelper = { initNewCustomerForm };
}) (window);