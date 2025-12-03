@extends('layouts.app')
@section('title', 'دليل الحسابات')
@section('content')
  <!-- Header Section -->
  <div class="page-header mb-4"
    style="background: linear-gradient(135deg, #041F28, #0a2f3a); color: white; padding: 28px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
    <div class="d-flex align-items-center justify-content-between">
      <div>
        <h1 class="d-flex align-items-center m-0">
          <i class="fas fa-sitemap me-3" style="font-size: 2rem; color: #d4af37;"></i>
          <span>دليل الحسابات</span>
        </h1>
        <p class="mt-2 mb-0 opacity-75">إدارة وتصفح هيكل الحسابات المالية</p>
      </div>
      <div class="d-none d-md-block">
        <i class="fas fa-chart-line" style="font-size: 3rem; opacity: 0.3; color: #d4af37;"></i>
      </div>
    </div>
  </div>

  <div class="container-fluid">
    <div class="row g-4">
      <!-- Right: Navigation Tree -->
      <div class="col-12 col-lg-4">
        <div class="card shadow-sm h-100" style="border-radius: 12px; border: none;">
          <div class="card-header py-3 border-bottom"
            style="border-radius: 12px 12px 0 0; background: linear-gradient(135deg, #041F28, #0a2f3a); color: white;">
            <div class="d-flex align-items-center gap-2">
              <i class="fas fa-sitemap" style="color: #d4af37;"></i>
              <h5 class="m-0 fw-bold">التصفح الشجري</h5>
            </div>
          </div>
          <div class="card-body p-4">
            <!-- Search -->
            <div class="mb-4">
              <div class="input-group">
                <span class="input-group-text bg-light"><i class="fas fa-search"></i></span>
                <input id="coaSearch" type="text" class="form-control" placeholder="ابحث بالاسم...">
              </div>
              <div id="searchResults" class="list-group mt-2 shadow-sm"
                style="max-height:220px; overflow:auto; display:none; border-radius: 8px;"></div>
            </div>
            <!-- Tree -->
            <div id="treeContainer" class="border rounded p-3 bg-light" style="max-height:520px; overflow:auto;">
              <ul id="coaTree" class="list-unstyled m-0"></ul>
            </div>
          </div>
          <div class="card-footer bg-white py-3 border-top">
            <a href="{{ route('coa.create') }}" class="btn w-100"
              style="background: #041F28; color: white; border: none;">
              <i class="fas fa-plus-circle me-2" style="color: #d4af37;"></i>
              إضافة حساب جديد
            </a>
          </div>
        </div>
      </div>

      <!-- Left: Content Area -->
      <div class="col-12 col-lg-8">
        <div class="card shadow-sm h-100" style="border-radius: 12px; border: none;">
          <div class="card-header py-3 border-bottom"
            style="border-radius: 12px 12px 0 0; background: linear-gradient(135deg, #041F28, #0a2f3a); color: white;">
            <div class="d-flex justify-content-between align-items-center">
              <div class="d-flex align-items-center gap-3">
                <div class="icon-circle" style="background: rgba(212, 175, 55, 0.2); width: 40px; height: 40px;">
                  <i id="headerIcon" class="fas fa-folder" style="color: #d4af37;"></i>
                </div>
                <div>
                  <h5 id="headerTitle" class="m-0 fw-bold">اختر حساباً من الشجرة أو استخدم البحث</h5>

                </div>
              </div>
              <div class="d-flex align-items-center gap-2">
                <a id="btnStatement" href="#" class="btn btn-outline-light disabled" tabindex="-1" aria-disabled="true">
                  <i class="fas fa-file-invoice me-1"></i>
                  كشف الحساب
                </a>
                <button id="btnQuickAddAccount" class="btn" style="background: #d4af37; color: #041F28; border: none;">
                  <i class="fas fa-plus me-1"></i>
                  إضافة حساب جديد
                </button>
              </div>
            </div>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th class="ps-4">الحساب</th>

                    <th>النوع</th>
                    <th class="text-end">الرصيد</th>
                    <th class="text-end pe-4">إجراءات</th>
                  </tr>
                </thead>
                <tbody id="childrenRows">
                  <tr id="emptyHint">
                    <td colspan="5" class="text-center py-5 text-muted">
                      <i class="fas fa-hand-pointer fs-1 d-block mb-3 opacity-50"></i>
                      <p class="mb-0">اختر حساباً من الشجرة لعرض الأبناء</p>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class="card-footer bg-white py-3 border-top">
            <div class="d-flex flex-wrap gap-2 justify-content-end">
              <button id="btnAddGroup" class="btn disabled"
                style="background: #041F28; color: white; border: none; opacity: 0.5;" tabindex="-1" aria-disabled="true">
                <i class="fas fa-folder-plus me-2" style="color: #d4af37;"></i>
                إضافة مجموعة
              </button>
              <button id="btnAddAccount" class="btn disabled"
                style="background: #d4af37; color: #041F28; border: none; opacity: 0.5;" tabindex="-1"
                aria-disabled="true">
                <i class="fas fa-plus me-2"></i>
                إضافة حساب
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: Create New Account -->
  <div class="modal fade" id="accountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content" style="border-radius: 12px; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.15);">
        <div class="modal-header border-0 pb-2"
          style="background: linear-gradient(135deg, #041F28, #0a2f3a); color: white; border-radius: 12px 12px 0 0;">
          <h5 class="modal-title fw-bold d-flex align-items-center">
            <i class="fas fa-plus-circle me-2" style="font-size: 1.2rem; color: #d4af37;"></i>
            إنشاء حساب جديد
          </h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4">
          <form id="accountForm">
            <!-- إضافة تحت حساب (المجموعة) - إجباري -->
            <div class="mb-4">
              <label class="form-label fw-bold text-dark d-flex align-items-center">
                <i class="fas fa-search text-primary me-2"></i>
                إضافة تحت حساب (المجموعة)
                <span class="text-danger ms-1">*</span>
              </label>
              <div class="position-relative">
                <input type="text" id="formParentSearch" class="form-control form-control-lg"
                  placeholder="ابحث بالاسم (مثل: العملاء) أو المعرف (مثل: 1.2.4.1)..." required
                  style="border-radius: 8px; border: 2px solid #e9ecef; transition: all 0.3s ease;"
                  onfocus="this.style.borderColor='#0d6efd'; this.style.boxShadow='0 0 0 0.2rem rgba(13,110,253,0.25)'"
                  onblur="this.style.borderColor='#e9ecef'; this.style.boxShadow='none'">
                <div id="formParentResults" class="list-group position-absolute w-100"
                  style="z-index:1056; max-height:250px; overflow:auto; display:none; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); top: 100%; margin-top: 2px;">
                </div>
              </div>
              <div class="form-text text-muted mt-2">
                <i class="fas fa-info-circle me-1"></i>
                يجب اختيار المجموعة لتحديد نوع الحساب تلقائياً
              </div>
            </div>

            <!-- اسم الحساب الجديد -->
            <div class="mb-4">
              <label class="form-label fw-bold text-dark d-flex align-items-center">
                <i class="fas fa-tag text-primary me-2"></i>
                اسم الحساب الجديد
                <span class="text-danger ms-1">*</span>
              </label>
              <input type="text" id="formName" name="name" class="form-control form-control-lg"
                placeholder="مثال: شركة الأمل التجارية" required
                style="border-radius: 8px; border: 2px solid #e9ecef; transition: all 0.3s ease;"
                onfocus="this.style.borderColor='#0d6efd'; this.style.boxShadow='0 0 0 0.2rem rgba(13,110,253,0.25)'"
                onblur="this.style.borderColor='#e9ecef'; this.style.boxShadow='none'">
            </div>

            <!-- رقم الهاتف والعنوان في سطر واحد -->
            <div class="row mb-4">
              <div class="col-md-6">
                <label class="form-label fw-bold text-dark d-flex align-items-center">
                  <i class="fas fa-phone text-primary me-2"></i>
                  رقم الهاتف
                </label>
                <input type="tel" id="formPhone" name="phone_number" class="form-control form-control-lg"
                  placeholder="مثال: 07XXXXXXXX" style="border-radius: 8px; border: 2px solid #e9ecef;">
                <div class="form-text text-muted">اختياري</div>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-dark d-flex align-items-center">
                  <i class="fas fa-map-marker-alt text-primary me-2"></i>
                  العنوان
                </label>
                <input type="text" id="formAddress" name="address" class="form-control form-control-lg"
                  placeholder="العنوان الكامل" style="border-radius: 8px; border: 2px solid #e9ecef;">
                <div class="form-text text-muted">اختياري</div>
              </div>
            </div>

            <!-- ملاحظات -->
            <div class="mb-4">
              <label class="form-label fw-bold text-dark d-flex align-items-center">
                <i class="fas fa-sticky-note text-primary me-2"></i>
                ملاحظات
              </label>
              <textarea id="formNotes" name="notes" class="form-control" rows="3" placeholder="أي ملاحظات إضافية..."
                style="border-radius: 8px; border: 2px solid #e9ecef; resize: vertical;"></textarea>
              <div class="form-text text-muted">اختياري</div>
            </div>

            <!-- حساب نشط -->
            <div class="mb-4">
              <div class="form-check form-switch d-flex align-items-center">
                <input class="form-check-input me-3" type="checkbox" id="formActive" name="is_active" checked
                  style="transform: scale(1.2);">
                <label class="form-check-label fw-bold text-dark d-flex align-items-center" for="formActive">
                  <i class="fas fa-toggle-on text-success me-2"></i>
                  حساب نشط
                </label>
              </div>
              <div class="form-text text-muted ms-5">الحساب سيكون متاحاً للاستخدام فوراً</div>
            </div>

            <!-- حقول مخفية -->
            <input type="hidden" id="formParentId" name="parent_id">
            <input type="hidden" id="formAccountType" name="account_type">
          </form>
        </div>
        <div class="modal-footer border-0 pt-0 pb-4">
          <div class="d-flex gap-2 w-100">
            <button type="button" class="btn btn-outline-secondary flex-fill" data-bs-dismiss="modal"
              style="border-radius: 8px;">
              <i class="fas fa-times me-2"></i>
              إلغاء
            </button>
            <button type="button" id="btnSaveAndNew" class="btn flex-fill"
              style="border-radius: 8px; background: #041F28; color: white; border: 1px solid #041F28;">
              <i class="fas fa-plus me-2" style="color: #d4af37;"></i>
              حفظ وإنشاء جديد
            </button>
            <button type="button" id="btnSaveAndClose" class="btn flex-fill"
              style="border-radius: 8px; background: #d4af37; color: #041F28; border: none;">
              <i class="fas fa-check me-2"></i>
              حفظ وإغلاق
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  @push('scripts')
    <script>
      (function () {
        // State
        let current = { id: null, name: null, type: null };
        let createKind = 'account'; // 'account' | 'group'
        const tree = document.getElementById('coaTree');
        const childrenRows = document.getElementById('childrenRows');
        const emptyHint = document.getElementById('emptyHint');
        const btnStatement = document.getElementById('btnStatement');
        const btnAddGroup = document.getElementById('btnAddGroup');
        const btnAddAccount = document.getElementById('btnAddAccount');
        const btnAddRoot = document.getElementById('btnAddRoot');
        const headerTitle = document.getElementById('headerTitle');
        // identifier removed

        // Modal elements
        const accountModal = new bootstrap.Modal(document.getElementById('accountModal'));
        const formParentSearch = document.getElementById('formParentSearch');
        const formParentResults = document.getElementById('formParentResults');
        const formName = document.getElementById('formName');
        const formPhone = document.getElementById('formPhone');
        const formAddress = document.getElementById('formAddress');
        const formNotes = document.getElementById('formNotes');
        const formActive = document.getElementById('formActive');
        const formParentId = document.getElementById('formParentId');
        const formAccountType = document.getElementById('formAccountType');
        const btnSaveAndNew = document.getElementById('btnSaveAndNew');
        const btnSaveAndClose = document.getElementById('btnSaveAndClose');


        // Helpers
        function iconForType(type) {
          switch (type) {
            case 'Customer': return 'fas fa-user';
            case 'Supplier': return 'fas fa-truck';
            case 'Cashbox': return 'fas fa-cash-register';
            case 'Bank': return 'fas fa-university';
            case 'Revenue': return 'fas fa-arrow-up';
            case 'Expense': return 'fas fa-arrow-down';
            case 'Asset': return 'fas fa-piggy-bank';
            case 'Liability': return 'fas fa-balance-scale';
            case 'Equity': return 'fas fa-chart-pie';
            default: return 'fas fa-folder';
          }
        }

        function typeLabel(type) {
          switch (type) {
            case 'Asset': return 'الأصول';
            case 'Liability': return 'الخصوم';
            case 'Equity': return 'حقوق الملكية';
            case 'Revenue': return 'الإيرادات';
            case 'Expense': return 'المصروفات';
            case 'Customer': return 'عميل';
            case 'Supplier': return 'مورد';
            case 'Cashbox': return 'صندوق';
            case 'Bank': return 'بنك';
            default: return type || '';
          }
        }

        function currency(n) {
          return Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function csrf() {
          const m = document.querySelector('meta[name=\'csrf-token\']');
          return m ? m.content : '';
        }

        // Tree rendering (lazy load children)
        function makeNodeEl(node) {
          const li = document.createElement('li');
          li.dataset.id = node.id;
          li.dataset.name = node.name || '';
          li.dataset.type = node.type || '';
          li.dataset.group = node.is_group ? '1' : '0';   // ⬅️ جديد
          const hasChildren = !!node.has_children;

          // caret
          const toggle = document.createElement('button');
          toggle.type = 'button';
          toggle.className = 'btn btn-sm btn-link text-decoration-none p-0 me-1';
          toggle.innerHTML = hasChildren ? '<i class="fas fa-caret-right" style="color: #041F28;"></i>' : '<i class="fas fa-circle text-muted" style="font-size:8px"></i>';
          toggle.disabled = !hasChildren;

          // label button behaves like folder item
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'btn btn-sm btn-link text-decoration-none text-start p-0';
          const folderIcon = hasChildren ? 'fas fa-folder' : iconForType(node.type);
          const iconColor = hasChildren ? '#041F28' : '#d4af37';
          btn.innerHTML = `<i class="${folderIcon} me-2" data-role="folder" style="color: ${iconColor};"></i><span class="fw-bold">${node.name}</span>`;
          const row = document.createElement('div');
          row.className = 'd-flex align-items-center';
          row.appendChild(toggle);
          row.appendChild(btn);

          const childrenUl = document.createElement('ul');
          childrenUl.className = 'list-unstyled ms-4 mt-1';

          async function toggleOpen() {
            if (!hasChildren) {
              selectAccount({ id: node.id, name: node.name, type: node.type, is_group: !!node.is_group }); // ⬅️ جديد
              return;
            }

            const icon = btn.querySelector('[data-role="folder"]');
            if (toggle.dataset.open === '1') {
              childrenUl.innerHTML = '';
              toggle.dataset.open = '0';
              toggle.innerHTML = '<i class="fas fa-caret-right" style="color: #041F28;"></i>';
              if (icon) icon.className = 'fas fa-folder me-2';
              if (icon) icon.style.color = '#041F28';
            } else {
              toggle.dataset.open = '1';
              toggle.innerHTML = '<i class="fas fa-caret-down" style="color: #041F28;"></i>';
              if (icon) icon.className = 'fas fa-folder-open me-2';
              if (icon) icon.style.color = '#d4af37';

              if (!childrenUl.hasChildNodes()) {
                childrenUl.innerHTML = '<li class="text-muted small ps-4">جاري التحميل...</li>';
                const res = await fetch(`/coa/${node.id}/children`);
                const json = await res.json().catch(() => ({ data: [] }));
                childrenUl.innerHTML = '';
                (json.data || []).forEach(ch => childrenUl.appendChild(makeNodeEl(ch)));
              }
            }

            // Always select on click
            selectAccount({ id: node.id, name: node.name, type: node.type, is_group: !!node.is_group });   // ⬅️ جديد
          }

          // Bind clicks to both caret and label
          btn.addEventListener('click', toggleOpen);
          toggle.addEventListener('click', toggleOpen);

          li.appendChild(row);
          li.appendChild(childrenUl);
          return li;
        }
        function setCreateButtonsEnabled(can) {
          [btnAddGroup, btnAddAccount].forEach(b => {
            if (!b) return;
            if (can) {
              b.classList.remove('disabled');
              b.removeAttribute('aria-disabled');
              b.style.opacity = '';
            } else {
              b.classList.add('disabled');
              b.setAttribute('aria-disabled', 'true');
              b.style.opacity = '0.5';
            }
          });
        }


        // Select account and load children into the left pane
        async function selectAccount(acc) {
          current = acc;
          headerTitle.textContent = acc.name || '—';
          
          // تفعيل أزرار الإضافة فقط إذا كان الحساب مجموعة
          setCreateButtonsEnabled(acc.is_group === true);
          
          // Update header icon
          const headerIcon = document.getElementById('headerIcon');
          headerIcon.className = iconForType(acc.type);
          headerIcon.style.color = '#d4af37';

          // load children rows
          childrenRows.innerHTML = '';
          const res = await fetch(`/coa/${acc.id}/children`);
          const json = await res.json().catch(() => ({ data: [] }));
          const list = json.data || [];

          // تفعيل زر "كشف الحساب" 
          // فقط للحسابات العادية (ليس المجموعات)
          const canShowStatement = acc.is_group !== true;
          if (canShowStatement) {
            btnStatement.classList.remove('disabled');
            btnStatement.removeAttribute('aria-disabled');
            btnStatement.href = `/reports/account-statement/${acc.id}`;
          } else {
            btnStatement.classList.add('disabled');
            btnStatement.setAttribute('aria-disabled', 'true');
          }

          if (list.length === 0) {
            childrenRows.innerHTML = `
                                                <tr>
                                                  <td colspan="5" class="text-center py-5 text-muted">
                                                    <i class="fas fa-info-circle fs-1 d-block mb-3 opacity-50"></i>
                                                    <p class="mb-0">لا توجد أبناء مباشرة</p>
                                                  </td>
                                                </tr>`;
            return;
          }

          list.forEach(ch => {
            const tr = document.createElement('tr');
            
            // تحديد ما إذا كان الزر "إضافة ابن" مفعّل أم مقيّد
            const isGroupClass = ch.is_group ? '' : 'disabled';
            const isGroupDisabled = ch.is_group ? '' : 'disabled';
            
            // إذا كان is_group = 1: عرض فقط "إضافة ابن"
            // إذا كان is_group = 0: عرض "كشف الحساب"، "تعديل"، "حذف"
            let menuItemsHtml = '';
            
            if (ch.is_group) {
              // مجموعة: عرض فقط "إضافة ابن"
              menuItemsHtml = `
                <li><button class="dropdown-item" data-action="add-child" data-parent-id="${ch.id}" data-parent-name="${ch.name || ''}" data-parent-type="${ch.type || ''}"><i class="fas fa-plus me-2"></i> إضافة ابن</button></li>
              `;
            } else {
              // حساب عادي: عرض "كشف الحساب"، "تعديل"، "حذف"
              menuItemsHtml = `
                <li><a class="dropdown-item" href="/reports/account-statement/${ch.id}"><i class="fas fa-file-invoice me-2"></i> كشف الحساب</a></li>
                <li><button class="dropdown-item" data-action="edit-account" data-account-id="${ch.id}" data-account-name="${ch.name || ''}" data-account-type="${ch.type || ''}"><i class="fas fa-edit me-2"></i> تعديل</button></li>
                <li><button class="dropdown-item text-danger" data-action="delete-account" data-account-id="${ch.id}" data-account-name="${ch.name || ''}"><i class="fas fa-trash me-2"></i> حذف</button></li>
              `;
            }

            tr.innerHTML = `
                                                <td class="ps-4">
                                                  <div class="d-flex align-items-center gap-2">
                                                    <div class="icon-circle bg-light me-2" style="width: 32px; height: 32px;">
                                                      <i class="${iconForType(ch.type)} text-secondary"></i>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 fw-bold" data-open="child">${ch.name}</button>
                                                  </div>
                                                </td>
                                                <td>${typeLabel(ch.type)}</td>
                                                <td class="text-end fw-bold">${currency(ch.balance)}</td>
                                                <td class="text-end pe-4">
                                                  <div class="dropdown">
                                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">إجراءات</button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                      ${menuItemsHtml}
                                                    </ul>
                                                  </div>
                                                </td>`;

            // clicking child name selects it
            tr.querySelector('[data-open="child"]').addEventListener('click', () => selectAccount({
              id: ch.id, name: ch.name, type: ch.type, is_group: ch.is_group
            }));

            // إذا كانت مجموعة: إضافة listener لـ "إضافة ابن"
            if (ch.is_group) {
              const addChildBtn = tr.querySelector('[data-action="add-child"]');
              if (addChildBtn) {
                addChildBtn.addEventListener('click', () => openCreateModal({
                  parentId: ch.id, parentName: ch.name, parentType: ch.type
                }));
              }
            } else {
              // حساب عادي: إضافة listeners لـ "تعديل" و"حذف"
              
              // Event listener لزر التعديل
              const editBtn = tr.querySelector('[data-action="edit-account"]');
              if (editBtn) {
                editBtn.addEventListener('click', () => {
                  const accountId = editBtn.getAttribute('data-account-id');
                  const accountName = editBtn.getAttribute('data-account-name');
                  const accountType = editBtn.getAttribute('data-account-type');
                  openEditModal({
                    id: accountId,
                    name: accountName,
                    type: accountType
                  });
                });
              }

              // Event listener لزر الحذف
              const deleteBtn = tr.querySelector('[data-action="delete-account"]');
              if (deleteBtn) {
                deleteBtn.addEventListener('click', () => {
                  const accountId = deleteBtn.getAttribute('data-account-id');
                  const accountName = deleteBtn.getAttribute('data-account-name');
                  if (confirm(`هل أنت متأكد من حذف الحساب "${accountName}"؟`)) {
                    deleteAccount(accountId);
                  }
                });
              }
            }

            childrenRows.appendChild(tr);
          });
        }

        // Modal functions
        function openCreateModal({ parentId = null, parentName = '', parentType = '' } = {}) {
          // Clear edit mode
          window.editingAccountId = null;
          
          // Clear form
          formParentSearch.value = parentId ? `${parentName} (${parentId})` : '';
          formParentSearch.disabled = false;
          formParentResults.style.display = 'none';
          formParentResults.innerHTML = '';
          formName.value = '';
          formPhone.value = '';
          formAddress.value = '';
          formNotes.value = '';
          formActive.checked = true;

          // Set parent data - use numeric ParentAccountID
          formParentId.value = parentId || '';
          formAccountType.value = parentType || '';

          // Update modal title
          const modalTitle = document.getElementById('accountModalLabel');
          if (modalTitle) {
            modalTitle.textContent = 'إنشاء حساب جديد';
          }

          // Show modal
          accountModal.show();
        }

        // Add buttons handlers
        btnAddGroup.addEventListener('click', () => {
          createKind = 'group';
          if (current && current.id) {
            openCreateModal({
              parentId: current.id,
              parentName: current.name,
              parentType: current.type
            });
          } else {
            openCreateModal();
          }
        });

        btnAddAccount.addEventListener('click', () => {
          createKind = 'account';
          if (current && current.id) {
            openCreateModal({
              parentId: current.id,
              parentName: current.name,
              parentType: current.type
            });
          } else {
            openCreateModal();
          }
        });

        if (btnAddRoot) {
          btnAddRoot.addEventListener('click', () => openCreateModal());
        }

        document.getElementById('btnQuickAddAccount').addEventListener('click', () => {
          createKind = 'account';
          openCreateModal();
        });

        // Smart Parent Search in Modal
        let parentSearchTimer = null;
        formParentSearch.addEventListener('input', () => {
          clearTimeout(parentSearchTimer);
          const q = formParentSearch.value.trim();

          if (q === '') {
            formParentResults.style.display = 'none';
            formParentResults.innerHTML = '';
            formParentId.value = '';
            formAccountType.value = '';
            return;
          }

          parentSearchTimer = setTimeout(async () => {
            try {
              const r = await fetch(`/accounts/search?q=${encodeURIComponent(q)}`);
              const j = await r.json().catch(() => ({ data: [] }));
              const list = j.data || [];

              formParentResults.innerHTML = '';
              list.forEach(item => {
                const a = document.createElement('a');
                a.href = 'javascript:void(0)';
                a.className = 'list-group-item list-group-item-action border-0';
                a.style.borderRadius = '8px';
                a.innerHTML = `
                                                    <div class="d-flex align-items-center">
                                                      <div class="icon-circle bg-light me-3" style="width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                        <i class="${iconForType(item.type)} text-primary"></i>
                                                      </div>
                                                      <div class="flex-grow-1">
                                                        <div class="fw-bold text-dark">${item.name}</div>
                                                        <div class="small text-muted">${typeLabel(item.type)}</div>
                                                      </div>
                                                      <div class="text-end">
                                                        <i class="fas fa-chevron-left text-muted"></i>
                                                      </div>
                                                    </div>`;

                a.addEventListener('click', () => {
                  // Select this as parent and auto-set account type
                  formParentSearch.value = `${item.name} (${item.id})`;
                  formParentId.value = item.id || '';
                  formAccountType.value = item.type || '';

                  // Safety: prevent choosing a leaf as parent (requires server validation too)
                  if (item.is_group === false) {
                    alert('لا يمكن اختيار حساب نهائي كأب. اختر مجموعة.');
                    formParentId.value = '';
                    return;
                  }

                  formParentResults.style.display = 'none';
                  formParentResults.innerHTML = '';
                });

                formParentResults.appendChild(a);
              });

              formParentResults.style.display = list.length ? 'block' : 'none';
            } catch (error) {
              console.error('Parent search error:', error);
              formParentResults.style.display = 'none';
            }
          }, 300);
        });

        // Hide parent results when clicking outside
        document.addEventListener('click', (e) => {
          if (!formParentSearch.contains(e.target) && !formParentResults.contains(e.target)) {
            formParentResults.style.display = 'none';
          }
        });

        // Save functions
        async function saveAccount(closeModal = true) {
          const name = formName.value.trim();
          if (!name) {
            alert('يرجى إدخال اسم الحساب');
            formName.focus();
            return false;
          }

          // Check if we're in edit mode
          const isEdit = window.editingAccountId !== null && window.editingAccountId !== undefined;
          
          // For new accounts, parent selection is required
          if (!isEdit) {
            const parentId = formParentId.value.trim();
            if (!parentId) {
              alert('يرجى اختيار المجموعة (الحساب الأب) أولاً');
              formParentSearch.focus();
              return false;
            }

            const accountType = formAccountType.value.trim();
            if (!accountType) {
              alert('خطأ: لم يتم تحديد نوع الحساب. يرجى اختيار المجموعة مرة أخرى');
              formParentSearch.focus();
              return false;
            }
          }

          const payload = new FormData();
          if (!isEdit) {
            payload.append('kind', createKind);
            payload.append('parent_id', formParentId.value.trim());
            payload.append('account_type', formAccountType.value.trim());
            if (createKind === 'group') payload.append('is_group', '1');
          }
          
          payload.append('name', name);
          payload.append('phone_number', formPhone.value.trim());
          payload.append('address', formAddress.value.trim());
          payload.append('notes', formNotes.value.trim());
          if (formActive.checked) payload.append('is_active', '1');

          try {
            const url = isEdit ? `/coa/coa/${window.editingAccountId}` : '/coa';
            const method = isEdit ? 'PATCH' : 'POST';
            
            const res = await fetch(url, {
              method: method,
              headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
              body: payload
            });

            if (!res.ok) {
              let msg = `فشل الحفظ (${res.status}).`;
              if (res.status === 403) msg = 'لا تملك صلاحية لإضافة حساب.';
              if (res.status === 409) msg = 'المعرّف مستخدم مسبقاً. أعد المحاولة مرة أخرى.';
              if (res.status === 419) msg = 'انتهت صلاحية الجلسة. حدّث الصفحة وحاول مرة أخرى.';
              
              // Try to parse JSON error response first
              try {
                const errJson = await res.json();
                if (res.status === 422 && errJson.errors) {
                  // Validation errors - display them clearly
                  const errors = [];
                  for (const field in errJson.errors) {
                    const fieldErrors = Array.isArray(errJson.errors[field]) 
                      ? errJson.errors[field] 
                      : [errJson.errors[field]];
                    errors.push(...fieldErrors);
                  }
                  msg = errors.join('\n\n');
                } else if (errJson.message) {
                  msg = errJson.message;
                }
              } catch (e) {
                // If not JSON, try text
                const t = await res.text().catch(() => '');
                if (t) msg = t;
              }
              
              console.error('Save error', res.status, msg);
              window.notifications.error(msg);
              return false;
            }

            const out = await res.json().catch(() => null);

            // عرض إشعار النجاح
            const accountName = formName.value;
            const successMsg = isEdit 
              ? `تم تعديل الحساب "${accountName}" بنجاح`
              : `تم حفظ الحساب "${accountName}" بنجاح`;
            window.notifications.success(successMsg);

            if (closeModal) {
              accountModal.hide();
            } else {
              // Clear form for new entry but keep parent selection
              const parentSearch = formParentSearch.value;
              const parentIdentifier = formParentId.value;
              const parentType = formAccountType.value;

              formName.value = '';
              formPhone.value = '';
              formAddress.value = '';
              formNotes.value = '';
              formActive.checked = true;

              // Keep parent selection
              formParentSearch.value = parentSearch;
              formParentId.value = parentIdentifier;
              formAccountType.value = parentType;

              // Focus on name field for next entry
              formName.focus();
            }

            // Refresh tree
            if (out && out.account) {
              await loadRoots();
            } else {
              if (current && current.id) {
                await selectAccount(current);
              } else {
                await loadRoots();
              }
            }

            return true;
          } catch (error) {
            console.error('Save error:', error);
            window.notifications.error('حدث خطأ أثناء الحفظ');
            return false;
          }
        }

        // Open edit modal for existing account
        async function openEditModal({ id, name, type } = {}) {
          // Mark that we're in edit mode
          window.editingAccountId = id;
          
          // Clear form
          formParentSearch.value = '';
          formParentResults.style.display = 'none';
          formParentResults.innerHTML = '';
          formName.value = name || '';
          formPhone.value = '';
          formAddress.value = '';
          formNotes.value = '';
          formActive.checked = true;
          formParentId.value = '';
          formAccountType.value = '';
          
          // Disable parent selection for edit (can't change parent)
          formParentSearch.disabled = true;
          
          // Try to load full account details from CoaController
          try {
            const res = await fetch(`/coa/${id}`);
            if (res.ok) {
              const data = await res.json();
              if (data.account) {
                const acc = data.account;
                formName.value = acc.name || name || '';
                formPhone.value = acc.phone || '';
                formAddress.value = acc.address || '';
                formNotes.value = acc.notes || '';
                formActive.checked = acc.is_active !== undefined ? !!acc.is_active : true;
              }
            }
          } catch (e) {
            console.log('Could not load full account details, using provided data');
          }
          
          // Update modal title
          const modalTitle = document.getElementById('accountModalLabel');
          if (modalTitle) {
            modalTitle.textContent = `تعديل الحساب: ${name}`;
          }
          
          // Show modal
          accountModal.show();
        }

        // Delete account
        async function deleteAccount(accountId) {
          try {
            const res = await fetch(`/coa/${accountId}`, {
              method: 'DELETE',
              headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }
            });

            if (!res.ok) {
              let msg = `فشل الحذف (${res.status}).`;
              if (res.status === 403) msg = 'لا تملك صلاحية لحذف هذا الحساب.';
              if (res.status === 409) msg = 'لا يمكن حذف الحساب لأنه يحتوي على عمليات أو أبناء.';
              if (res.status === 419) msg = 'انتهت صلاحية الجلسة. حدّث الصفحة وحاول مرة أخرى.';
              
              try {
                const errJson = await res.json();
                if (errJson.message) msg = errJson.message;
              } catch (e) {}
              
              window.notifications.error(msg);
              return false;
            }

            window.notifications.success('تم حذف الحساب بنجاح');
            
            // Refresh tree
            if (current && current.id) {
              await selectAccount(current);
            } else {
              await loadRoots();
            }

            return true;
          } catch (error) {
            console.error('Delete error:', error);
            window.notifications.error('حدث خطأ أثناء الحذف');
            return false;
          }
        }

        // Save button handlers
        btnSaveAndClose.addEventListener('click', async () => {
          btnSaveAndClose.disabled = true;
          btnSaveAndClose.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>جاري الحفظ...';

          await saveAccount(true);

          btnSaveAndClose.disabled = false;
          btnSaveAndClose.innerHTML = '<i class="fas fa-check me-2"></i>حفظ وإغلاق';
        });

        btnSaveAndNew.addEventListener('click', async () => {
          btnSaveAndNew.disabled = true;
          btnSaveAndNew.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>جاري الحفظ...';

          await saveAccount(false);

          btnSaveAndNew.disabled = false;
          btnSaveAndNew.innerHTML = '<i class="fas fa-plus me-2"></i>حفظ وإنشاء جديد';
        });


        // Main tree search
        const inputSearch = document.getElementById('coaSearch');
        const searchResults = document.getElementById('searchResults');
        let searchTimer = null;

        inputSearch.addEventListener('input', () => {
          clearTimeout(searchTimer);
          const q = inputSearch.value.trim();
          if (q === '') {
            searchResults.style.display = 'none';
            searchResults.innerHTML = '';
            return;
          }

          searchTimer = setTimeout(async () => {
            const r = await fetch(`/accounts/search?q=${encodeURIComponent(q)}`);
            const j = await r.json().catch(() => ({ data: [] }));
            const list = j.data || [];
            searchResults.innerHTML = '';

            list.forEach(item => {
              const a = document.createElement('a');
              a.href = 'javascript:void(0)';
              a.className = 'list-group-item list-group-item-action';
              a.innerHTML = `
                                                  <div class="d-flex align-items-center">
                                                    <div class="icon-circle bg-light me-3" style="width: 32px; height: 32px;">
                                                      <i class="${iconForType(item.type)} text-secondary"></i>
                                                    </div>
                                                    <div>
                                                      <div class="fw-bold">${item.name}</div>
                                                      <div class="small text-muted">${item.identifier || ''}</div>
                                                    </div>
                                                  </div>`;

              a.addEventListener('click', () => {
                searchResults.style.display = 'none';
                inputSearch.value = '';
                ensureNodeInTree(item);
                selectAccount({ id: item.id, name: item.name, type: item.type });
              });


              searchResults.appendChild(a);
            });

            searchResults.style.display = list.length ? 'block' : 'none';
          }, 250);
        });

        // Roots loading and utilities
        async function loadRoots() {
          tree.innerHTML = '<li class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary" role="status"><span class="visually-hidden">جاري التحميل...</span></div></li>';

          try {
            const res = await fetch('/coa/tree');
            const j = await res.json();
            const roots = j.data || [];
            tree.innerHTML = '';

            roots.forEach(r => tree.appendChild(makeNodeEl(r)));
            // لا نقوم بالتوسعة تلقائياً: المستخدم يفتح/يغلق بالنقر مثل المجلدات
          } catch (e) {
            tree.innerHTML = '<li class="text-danger small text-center py-3">فشل تحميل الشجرة. تحقق من الاتصال أو الصلاحيات.</li>';
          }
        }

        function ensureNodeInTree(item) {
          const existing = [...tree.querySelectorAll('li')]
            .find(li => Number(li.dataset.id) === Number(item.id));
          if (existing) return existing;

          const top = makeNodeEl({
            id: item.id,
            name: item.name,
            type: item.type || '',
            has_children: true
          });
          if (tree.firstChild && tree.firstChild.classList.contains('text-center')) tree.innerHTML = '';
          tree.appendChild(top);
          return top;
        }



        async function refreshTreeBranch(id) {
          // Find opened node and reload its children
          const li = [...tree.querySelectorAll('li')].find(x => Number(x.dataset.id) === Number(id));
          if (!li) return;

          const toggle = li.querySelector('button.btn-link');
          const childrenUl = li.querySelector('ul');
          if (!toggle || !childrenUl || toggle.disabled) return;
          if (toggle.dataset.open !== '1') return; // only if open

          childrenUl.innerHTML = '<li class="text-muted small ps-4">جاري التحديث...</li>';
          const res = await fetch(`/coa/${id}/children`);
          const json = await res.json().catch(() => ({ data: [] }));
          childrenUl.innerHTML = '';
          (json.data || []).forEach(ch => childrenUl.appendChild(makeNodeEl(ch)));
        }

        // Init
        loadRoots();
      })();
    </script>

    <style>
      .icon-circle {
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
      }

      #treeContainer {
        scrollbar-width: thin;
        scrollbar-color: #ddd #f1f1f1;
      }

      #treeContainer::-webkit-scrollbar {
        width: 6px;
      }

      #treeContainer::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 3px;
      }

      #treeContainer::-webkit-scrollbar-thumb {
        background: #ddd;
        border-radius: 3px;
      }

      #treeContainer::-webkit-scrollbar-thumb:hover {
        background: #ccc;
      }
    </style>
  @endpush
@endsection