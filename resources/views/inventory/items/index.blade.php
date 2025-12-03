@extends('layouts.app')
@section('title','قائمة المخزون')
@push('head')
<style>
  /* CSS Variables - متوافق مع باقي النظام */
  :root {
    --primary: #041F28;
    --primary-dark: #0a2f3a;
    --primary-light: #1a4f5a;
    --secondary: #d4af37;
    --secondary-dark: #b8941f;
    --success: #10b981;
    --success-dark: #059669;
    --warning: #f59e0b;
    --danger: #ef4444;
    --light: #f1f5f9;
    --dark: #334155;
    --white: #ffffff;
    --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
    --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.12);
    --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.16);
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  }
  
  body {
    background-color: #f8fafc;
    font-family: 'Inter', 'Segoe UI', sans-serif;
    direction: rtl;
    color: var(--dark);
  }
  
  /* Page Header - متوافق مع باقي النظام */
  .inventory-header {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: var(--white);
    padding: 2rem;
    border-radius: 16px;
    margin-bottom: 2rem;
    text-align: center;
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
  }

  .inventory-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
  }

  .inventory-header h1 {
    margin: 0;
    font-size: 2rem;
    font-weight: 700;
    position: relative;
    z-index: 1;
  }

  .inventory-header .subtitle {
    margin-top: 0.5rem;
    opacity: 0.9;
    font-size: 1.1rem;
    position: relative;
    z-index: 1;
  }
  
  .page-header h1 {
    margin: 0;
    font-size: 1.5rem;
    font-weight: 700;
    display: flex;
    align-items: center;
  }
  
  .page-header h1 i {
    margin-left: 0.75rem;
    font-size: 1.25rem;
  }
  
  .page-header .btn {
    font-weight: 600;
    padding: 0.625rem 1.25rem;
    border-radius: 0.5rem;
    transition: var(--transition);
  }
  
  .page-header .btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-sm);
  }
  
  /* Cards */
  .card {
    border-radius: 1rem;
    border: 1px solid #e5e7eb;
    background-color: var(--white);
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
    margin-bottom: 1.5rem;
  }

  .card:hover {
    box-shadow: var(--shadow-md);
  }

  .card-header {
    background: linear-gradient(135deg, var(--light), #e2e8f0);
    border-bottom: 1px solid #e5e7eb;
    padding: 1.25rem 1.5rem;
    border-radius: 1rem 1rem 0 0;
  }

  .card-header h5 {
    margin: 0;
    font-weight: 600;
    color: var(--dark);
  }

  .card-body {
    padding: 1.5rem;
  }
  
  /* Alerts */
  .alert {
    border-radius: 0.75rem;
    padding: 1rem 1.25rem;
    border: none;
    margin-bottom: 1.5rem;
  }
  
  .alert-success {
    background-color: rgba(16, 185, 129, 0.1);
    color: var(--success);
    border-right: 4px solid var(--success);
  }
  
  /* Form Controls */
  .form-label {
    font-weight: 500;
    color: var(--dark);
    margin-bottom: 0.5rem;
  }
  
  .form-control, .form-select {
    border: 1px solid #e2e8f0;
    border-radius: 0.5rem;
    padding: 0.625rem 1rem;
    font-size: 0.875rem;
    transition: var(--transition);
  }
  
  .form-control:focus, .form-select:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    outline: none;
  }
  
  /* Buttons */
  .btn {
    border-radius: 0.5rem;
    font-weight: 500;
    padding: 0.625rem 1.25rem;
    transition: var(--transition);
  }
  
  .btn-primary {
    background-color: var(--primary);
    border-color: var(--primary);
    color: var(--white);
  }
  
  .btn-primary:hover {
    background-color: var(--primary-dark);
    border-color: var(--primary-dark);
    transform: translateY(-2px);
    box-shadow: var(--shadow-sm);
  }
  
  .btn-success {
    background-color: var(--success);
    border-color: var(--success);
    color: var(--white);
  }
  
  .btn-success:hover {
    background-color: var(--success-dark);
    border-color: var(--success-dark);
    transform: translateY(-2px);
    box-shadow: var(--shadow-sm);
  }
  
  .btn-outline-dark {
    color: var(--dark);
    border-color: var(--dark);
  }
  
  .btn-outline-dark:hover {
    background-color: var(--dark);
    color: var(--white);
  }
  
  .btn-outline-primary {
    color: var(--primary);
    border-color: var(--primary);
  }
  
  .btn-outline-primary:hover {
    background-color: var(--primary);
    color: var(--white);
  }
  
  .btn-outline-danger {
    color: var(--danger);
    border-color: var(--danger);
  }
  
  .btn-outline-danger:hover {
    background-color: var(--danger);
    color: var(--white);
  }
  
  .btn-secondary {
    background-color: var(--light);
    color: var(--dark);
    border-color: var(--light);
  }
  
  .btn-secondary:hover {
    background-color: #e2e8f0;
    border-color: #e2e8f0;
  }
  
  /* Table */
  .table {
    border-radius: 0.75rem;
    overflow: hidden;
  }
  
  .table thead th {
    background-color: var(--light);
    color: var(--dark);
    font-weight: 600;
    border-bottom: 2px solid #e2e8f0;
    padding: 0.75rem 1rem;
  }
  
  .table tbody td {
    padding: 0.75rem 1rem;
    vertical-align: middle;
  }
  
  .table-striped tbody tr:nth-of-type(odd) > td {
    background-color: rgba(241, 245, 249, 0.5);
  }
  
  .table-hover tbody tr:hover {
    background-color: rgba(59, 130, 246, 0.05);
  }
  
  /* Badges */
  .badge {
    padding: 0.375rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 500;
  }
  
  .bg-success {
    background-color: var(--success) !important;
  }
  
  .bg-secondary {
    background-color: var(--secondary) !important;
  }
  
  .bg-warning {
    background-color: var(--warning) !important;
  }
  
  .bg-danger {
    background-color: var(--danger) !important;
  }
  
  /* Modal */
  .modal-content {
    border-radius: 1rem;
    overflow: hidden;
    border: none;
    box-shadow: var(--shadow-lg);
  }
  
  .modal-header {
    background: linear-gradient(135deg, var(--success), var(--success-dark));
    color: var(--white);
    padding: 1.25rem 1.5rem;
    border: none;
  }
  
  .modal-title {
    font-weight: 600;
    display: flex;
    align-items: center;
  }
  
  .modal-title i {
    margin-left: 0.75rem;
  }
  
  .modal-body {
    padding: 1.5rem;
  }
  
  .modal-footer {
    padding: 1.25rem 1.5rem;
    border-top: 1px solid #e2e8f0;
  }
  
  /* Pagination */
  .pagination {
    justify-content: center;
    margin-top: 1.5rem;
  }
  
  .page-link {
    color: var(--primary);
    border-radius: 0.5rem;
    margin: 0 0.25rem;
    border: 1px solid #e2e8f0;
    padding: 0.5rem 0.75rem;
    transition: var(--transition);
  }
  
  .page-item.active .page-link {
    background-color: var(--primary);
    border-color: var(--primary);
  }
  
  .page-link:hover {
    background-color: var(--light);
    border-color: var(--primary);
  }
  
  /* Responsive */
  @media (max-width: 768px) {
    .page-header {
      flex-direction: column;
      align-items: flex-start;
      gap: 1rem;
    }
    
    .page-header h1 {
      font-size: 1.25rem;
    }
    
    .page-header .btn {
      width: 100%;
    }
    
    .card-body {
      padding: 1rem;
    }
    
    .table thead th, .table tbody td {
      padding: 0.5rem;
      font-size: 0.8rem;
    }
    
    .btn-sm {
      padding: 0.25rem 0.5rem;
      font-size: 0.75rem;
    }
  }
</style>
@endpush

@section('content')
<div class="container-fluid">
  <!-- Page Header -->
  <div class="inventory-header">
    <h1>
      <i class="fas fa-warehouse me-2"></i>
      قائمة المخزون
    </h1>
    <div class="subtitle">إدارة وعرض جميع قطع الذهب في المخزون</div>
  </div>

  <!-- Main Card -->
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0">
        <i class="fas fa-search me-2"></i>
        البحث والفلترة
      </h5>
      <!-- <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
          <i class="fas fa-boxes me-2"></i>
          إضافة مخزون
        </button>
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addSingleItemModal">
          <i class="fas fa-gem me-2"></i>
          إضافة قطعة منفردة
        </button>
      </div> -->
    </div>
    <div class="card-body">
      <!-- Search Form -->
      <form method="GET" action="{{ route('inventory.items.index') }}" class="row g-3 mb-4">
        <div class="col-md-3">
          <label class="form-label">بحث بالكود</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-barcode"></i></span>
            <input type="text" name="code" value="{{ $searchCode }}" class="form-control" placeholder="مثال: X123">
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">نوع المنتج</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-tag"></i></span>
            <select name="product_type" class="form-select">
              <option value="">الكل</option>
              @foreach($allProductTypes as $pt)
                <option value="{{ $pt->CategoryID }}" {{ (string)$productType===(string)$pt->CategoryID?'selected':'' }}>{{ $pt->CategoryName }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">العيار</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-gem"></i></span>
            <select name="purity_id" class="form-select">
              <option value="">الكل</option>
              @foreach($purities as $pu)
                <option value="{{ $pu->CategoryID }}" {{ (string)$purityId===(string)$pu->CategoryID?'selected':'' }}>{{ $pu->CategoryName }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="col-md-3">
          <label class="form-label">المستودع</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-warehouse"></i></span>
            <select name="warehouse_id" class="form-select">
              <option value="">الكل</option>
              @foreach($warehouses as $w)
                <option value="{{ $w->WarehouseID }}" {{ (string)$warehouseId===(string)$w->WarehouseID?'selected':'' }}>{{ $w->WarehouseName }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="col-12 d-flex justify-content-end">
          <button class="btn btn-primary">
            <i class="fas fa-search me-2"></i> تطبيق الفلاتر
          </button>
          <a href="{{ route('inventory.items.index') }}" class="btn btn-secondary ms-2">
            <i class="fas fa-redo me-2"></i> إعادة تعيين
          </a>
        </div>
      </form>

      <!-- Statistics Cards -->
      <div class="row mb-4">
        <div class="col-md-6">
          <div class="card" style="background: linear-gradient(135deg, #041F28 0%, #0a2f3a 100%); color: white;">
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                <h6 class="mb-1" style="opacity: 0.9;">إجمالي القطع</h6>
                <h3 class="mb-0">{{ $totalItems }}</h3>
              </div>
              <div class="text-center">
                <i class="fas fa-boxes" style="font-size: 2.5rem; opacity: 0.5;"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="card" style="background: linear-gradient(135deg, #d4af37 0%, #b8941f 100%); color: white;">
            <div class="card-body d-flex justify-content-between align-items-center">
              <div>
                <h6 class="mb-1" style="opacity: 0.9;">إجمالي الوزن (غرام)</h6>
                <h3 class="mb-0">{{ number_format($totalWeight, 3) }}</h3>
              </div>
              <div class="text-center">
                <i class="fas fa-weight" style="font-size: 2.5rem; opacity: 0.5;"></i>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Results Card -->
  <div class="card mt-3">
    <div class="card-header">
      <h5 class="mb-0">
        <i class="fas fa-list me-2"></i>
        نتائج البحث
      </h5>
    </div>
    <div class="card-body">
      @if(count($organizedData) > 0)
        <!-- Organized Inventory Display -->
        @foreach($organizedData as $section)
          <div class="card mb-4" style="border-left: 4px solid #d4af37;">
            <!-- Section Header -->
            <div class="card-header" style="background: linear-gradient(135deg, #f1f5f9, #e2e8f0);">
              <div class="row align-items-center">
                <div class="col-md-8">
                  <h5 class="mb-0" style="color: #041F28;">
                    <i class="fas fa-folder-open" style="color: #d4af37;"></i>
                    {{ $section['type_name'] }}
                  </h5>
                </div>
                <div class="col-md-4 text-end">
                  <span class="badge bg-warning text-dark me-2">
                    {{ $section['total_items'] }} قطعة
                  </span>
                  <span class="badge" style="background-color: #041F28;">
                    {{ number_format($section['total_weight'], 3) }} غ
                  </span>
                </div>
              </div>
            </div>

            <div class="card-body p-0">
              <!-- Purities within Type -->
              @foreach($section['purities'] as $purity)
                <div class="accordion mb-0" id="accordion-{{ $section['type_id'] }}-{{ $purity['purity_id'] }}">
                  <div class="card border-bottom">
                    <div class="card-header p-0" id="heading-{{ $section['type_id'] }}-{{ $purity['purity_id'] }}">
                      <button class="btn btn-link btn-block text-start p-3 collapsed w-100 text-decoration-none" 
                              type="button" 
                              data-bs-toggle="collapse" 
                              data-bs-target="#collapse-{{ $section['type_id'] }}-{{ $purity['purity_id'] }}"
                              aria-expanded="false" 
                              aria-controls="collapse-{{ $section['type_id'] }}-{{ $purity['purity_id'] }}"
                              style="color: #041F28; text-align: right;">
                        <div class="row align-items-center w-100">
                          <div class="col-md-1">
                            <i class="fas fa-chevron-down text-muted"></i>
                          </div>
                          <div class="col-md-3">
                            <span class="fw-bold">{{ $purity['purity_name'] }}</span>
                          </div>
                          <div class="col-md-8 text-end">
                            <span class="badge bg-light text-dark me-2">
                              العدد: <strong>{{ $purity['items_count'] }}</strong>
                            </span>
                            <span class="badge bg-light text-dark">
                              الوزن: <strong>{{ number_format($purity['total_weight'], 3) }}</strong> غ
                            </span>
                          </div>
                        </div>
                      </button>
                    </div>

                    <div id="collapse-{{ $section['type_id'] }}-{{ $purity['purity_id'] }}" 
                         class="collapse" 
                         aria-labelledby="heading-{{ $section['type_id'] }}-{{ $purity['purity_id'] }}"
                         data-bs-parent="#accordion-{{ $section['type_id'] }}-{{ $purity['purity_id'] }}">
                      <div class="card-body p-0">
                        <!-- Items Table -->
                        <div class="table-responsive">
                          <table class="table table-sm table-hover mb-0">
                            <thead style="background-color: #f1f5f9;">
                              <tr>
                                <th style="width: 8%;">كود القطعة</th>
                                <th style="width: 10%;">النوع</th>
                                <th style="width: 8%;">العيار</th>
                                <th style="width: 8%;">الوزن الصافي</th>
                                <th style="width: 7%;">عدد</th>
                                <th style="width: 9%;">سعر الجرام</th>
                                <th style="width: 11%;">المقابل (ريال)</th>
                                <th style="width: 11%;">الممول</th>
                                <th style="width: 10%;">المستودع</th>
                                <th style="width: 10%;">الإجراءات</th>
                              </tr>
                            </thead>
                            <tbody>
                              @foreach($purity['items'] as $item)
                                <tr>
                                  <td>
                                    <span class="badge" style="background-color: #041F28;">
                                      {{ $item->ItemCode }}
                                    </span>
                                  </td>
                                  <td>{{ $item->ProductName }}</td>
                                  <td>
                                    <span class="badge bg-warning text-dark">
                                      {{ $item->PurityName }}
                                    </span>
                                  </td>
                                  <td>
                                    <strong style="color: #10b981;">
                                      {{ number_format((float)$item->NetGoldWeight, 3) }} غ
                                    </strong>
                                  </td>
                                  <td>
                                    <span class="badge bg-light text-dark border border-secondary rounded-pill px-3 py-1">
                                      {{ (int)($item->PiecesCount ?? 0) }}
                                    </span>
                                  </td>
                                  <td>
                                    @if($item->GoldPrice)
                                      <span class="badge bg-secondary text-white">{{ number_format((float)$item->GoldPrice, 0) }}</span>
                                    @else
                                      <span class="text-muted small">—</span>
                                    @endif
                                  </td>
                                  <td>
                                    <strong style="color: #d4af37;">
                                      @php
                                        $value = ((float)$item->NetGoldWeight ?? 0) * ((float)$item->GoldPrice ?? 0);
                                      @endphp
                                      {{ number_format($value, 2) }}
                                    </strong>
                                  </td>
                                  <td>
                                    @if($item->CreditAccountName)
                                      <span class="badge bg-warning text-dark">{{ $item->CreditAccountName }}</span>
                                    @else
                                      <span class="text-muted small">—</span>
                                    @endif
                                  </td>
                                  <td>{{ $item->WarehouseName }}</td>
                                  <td class="d-flex gap-2">
                                    <a href="{{ route('inventory.items.show', $item->ItemID) }}" class="btn btn-sm btn-outline-dark" title="عرض">
                                      <i class="fas fa-eye"></i>
                                    </a>
                                    <button class="btn btn-sm btn-outline-primary edit-btn" title="تعديل"
                                      data-item-id="{{ $item->ItemID }}"
                                      data-item-code="{{ $item->ItemCode }}"
                                      data-product-id="{{ $item->ProductID }}"
                                      data-warehouse-id="{{ $item->WarehouseID }}"
                                      data-total-weight="{{ $item->TotalWeight }}"
                                      data-pieces-count="{{ $item->PiecesCount ?? 1 }}"
                                      data-stone-weight="{{ $item->StoneWeight }}"
                                      data-labor-cost="{{ $item->LaborCost }}"
                                      data-stone-price="{{ $item->StonePrice }}"
                                      data-price-per-gram="{{ $item->GoldPrice ?? 0 }}">
                                      <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger delete-btn" title="حذف" data-item-id="{{ $item->ItemID }}" data-item-code="{{ $item->ItemCode }}" data-pieces-count="{{ $item->PiecesCount ?? 1 }}">
                                      <i class="fas fa-trash"></i>
                                    </button>
                                  </td>
                                </tr>
                              @endforeach
                            </tbody>
                          </table>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        @endforeach
      @else
        <div class="text-center text-muted py-5">
          <i class="fas fa-inbox fa-3x mb-3"></i>
          <p class="fs-5">لا توجد قطع متاحة بناءً على معايير البحث الحالية</p>
        </div>
      @endif
    </div>
  </div>
</div>





<script>
  function initializeModal({
    codeInput,
    productSelect,
    laborInput,
    stonePriceInput,
    totalWeightInput,
    piecesInput,
    stoneWeightInput,
    netWeightInput,
    modalId
  }) {
    function generateItemCode(input){
      if (!input) return;
      const timestamp = Date.now().toString().slice(-2);
      const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
      input.value = `ITEM-${timestamp}${random}`;
    }

    function recalcNet(twInput, swInput, netInput){
      if (!twInput || !netInput) return;
      const tw = parseFloat(twInput.value || '0');
      const sw = parseFloat(swInput?.value || '0');
      const net = Math.max(0, tw - sw);
      netInput.value = net.toFixed(3);
    }

    if (productSelect && laborInput) {
      productSelect.addEventListener('change', function(){
        const opt = productSelect.options[productSelect.selectedIndex];
        if (!opt) return;
        if (!laborInput.value) {
          laborInput.value = opt.getAttribute('data-labor') || '';
        }
        if (stonePriceInput && !stonePriceInput.value) {
          stonePriceInput.value = opt.getAttribute('data-stone') || '';
        }
      });
    }

    if (totalWeightInput) {
      totalWeightInput.addEventListener('input', function(){
        recalcNet(totalWeightInput, stoneWeightInput, netWeightInput);
      });
    }

    if (stoneWeightInput) {
      stoneWeightInput.addEventListener('input', function(){
        recalcNet(totalWeightInput, stoneWeightInput, netWeightInput);
      });
    }

    if (piecesInput) {
      piecesInput.addEventListener('input', function(){
        const val = parseInt(piecesInput.value || '1', 10);
        if (val < 1) piecesInput.value = 1;
      });
    }

    document.addEventListener('shown.bs.modal', function(e){
      if (e.target && e.target.id === modalId) {
        generateItemCode(codeInput);
        recalcNet(totalWeightInput, stoneWeightInput, netWeightInput);
      }
    });
  }

  initializeModal({
    codeInput: document.getElementById('modalItemCode'),
    productSelect: document.getElementById('modalProductID'),
    laborInput: document.getElementById('modalLaborCost'),
    stonePriceInput: document.getElementById('modalStonePrice'),
    totalWeightInput: document.getElementById('modalTotalWeight'),
    piecesInput: document.getElementById('modalPiecesCount'),
    stoneWeightInput: document.getElementById('modalStoneWeight'),
    netWeightInput: document.getElementById('modalNetGoldWeight'),
    modalId: 'addItemModal'
  });

  initializeModal({
    codeInput: document.getElementById('singleModalItemCode'),
    productSelect: document.getElementById('singleModalProductID'),
    laborInput: null,
    stonePriceInput: null,
    totalWeightInput: document.getElementById('singleModalTotalWeight'),
    piecesInput: null,
    stoneWeightInput: document.getElementById('singleModalStoneWeight'),
    netWeightInput: document.getElementById('singleModalNetGoldWeight'),
    modalId: 'addSingleItemModal'
  });
  
  // Edit Item Modal Handler
  (function(){
    const editItemCodeInput = document.getElementById('editModalItemCode');
    const editProductSel = document.getElementById('editModalProductID');
    const editLabor = document.getElementById('editModalLaborCost');
    const editTotalW = document.getElementById('editModalTotalWeight');
    const editStoneW = document.getElementById('editModalStoneWeight');
    const editNetW = document.getElementById('editModalNetGoldWeight');
    
    console.log('Edit modal IIFE initialized', {
      editTotalW, editStoneW, editNetW, editProductSel, editLabor
    });
    
    function editUpdateDefaults(){
      const opt = editProductSel && editProductSel.options[editProductSel.selectedIndex];
      if (!opt) return;
      if (editLabor && !editLabor.value) editLabor.value = opt.getAttribute('data-labor') || '';
    }
    
    function editRecalcNet(){
      if (!editTotalW || !editNetW) return;
      const tw = parseFloat(editTotalW.value || '0');
      const sw = editStoneW ? parseFloat(editStoneW.value || '0') : 0;
      const net = Math.max(0, tw - sw);
      editNetW.value = net.toFixed(3);
      console.log('🔄 Edit: Net weight recalculated:', { tw, sw, net });
    }
    
    // Attach event listeners
    if (editProductSel) { 
      editProductSel.addEventListener('change', editUpdateDefaults); 
      console.log('✅ Product change listener attached');
    }
    if (editTotalW) { 
      editTotalW.addEventListener('input', function(e) {
        console.log('📝 TotalWeight input fired:', e.target.value);
        editRecalcNet();
      });
      editTotalW.addEventListener('change', function(e) {
        console.log('📝 TotalWeight change fired:', e.target.value);
        editRecalcNet();
      });
      console.log('✅ TotalWeight listeners attached (input + change)');
    }
    if (editStoneW) { 
      editStoneW.addEventListener('input', function(e) {
        console.log('📝 StoneWeight input fired:', e.target.value);
        editRecalcNet();
      });
      editStoneW.addEventListener('change', function(e) {
        console.log('📝 StoneWeight change fired:', e.target.value);
        editRecalcNet();
      });
      console.log('✅ StoneWeight listeners attached (input + change)');
    }
    
    // Initialize when edit modal is opened
    document.addEventListener('shown.bs.modal', function(e){
      if (e.target && e.target.id === 'editItemModal'){
        console.log('🎯 Edit modal opened');
        editUpdateDefaults();
        editRecalcNet();
      }
    });
  })();

  // Handle Edit Button
  document.addEventListener('click', function(e) {
    if (e.target.closest('.edit-btn')) {
      e.preventDefault();
      const btn = e.target.closest('.edit-btn');
      const itemId = btn.getAttribute('data-item-id');
      const itemCode = btn.getAttribute('data-item-code');
      const productId = btn.getAttribute('data-product-id');
      const warehouseId = btn.getAttribute('data-warehouse-id');
      const totalWeight = btn.getAttribute('data-total-weight');
      const piecesCount = btn.getAttribute('data-pieces-count');
      const stoneWeight = btn.getAttribute('data-stone-weight');
      const laborCost = btn.getAttribute('data-labor-cost');
      const stonePrice = btn.getAttribute('data-stone-price');
      const pricePerGram = btn.getAttribute('data-price-per-gram');

      
      // Fill the edit form
      document.getElementById('editModalItemCode').value = itemCode;
      document.getElementById('editModalItemID').value = itemId;
      document.getElementById('editModalProductID').value = productId;
      document.getElementById('editModalWarehouseID').value = warehouseId;
      document.getElementById('editModalTotalWeight').value = totalWeight;
      document.getElementById('editModalPiecesCount').value = piecesCount || 1;
      document.getElementById('editModalStoneWeight').value = stoneWeight;
      document.getElementById('editModalLaborCost').value = laborCost;
      document.getElementById('editModalStonePrice').value = stonePrice;
      
      // Update form action - ensure proper format
      const updateUrl = `{{ route('inventory.items.update', ['id' => ':id']) }}`.replace(':id', itemId);
      document.getElementById('editItemForm').action = updateUrl;
      
      console.log('Form action URL:', updateUrl);
      
      // Calculate net weight manually (input event won't fire when setting value via JS)
      const tw = parseFloat(totalWeight || '0');
      const sw = parseFloat(stoneWeight || '0');
      const net = Math.max(0, tw - sw);
      document.getElementById('editModalNetGoldWeight').value = net.toFixed(3);
      
      // Show modal
      const editModal = new bootstrap.Modal(document.getElementById('editItemModal'));
      editModal.show();
    }
  });

  // Handle Edit Form Submission
  const editItemForm = document.getElementById('editItemForm');
  if (editItemForm) {
    editItemForm.addEventListener('submit', function(e) {
      e.preventDefault();
      console.log('Edit form submitted');
      console.log('Form action:', this.action);
      console.log('Form method:', this.method);
      
      // Validate form
      if (!this.checkValidity()) {
        e.stopPropagation();
        this.classList.add('was-validated');
        return false;
      }
      
      // Submit form using fetch to see any errors
      const formData = new FormData(this);
      const action = this.action;
      
      fetch(action, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
        },
        body: formData
      })
      .then(response => {
        console.log('Response status:', response.status);
        if (response.ok || response.status === 302 || response.status === 303) {
          // Redirect to current page to refresh and show message
          window.location.href = window.location.href;
        } else {
          return response.text().then(text => {
            console.error('Error response:', text);
            throw new Error('فشل التحديث');
          });
        }
      })
      .catch(error => {
        console.error('Fetch error:', error);
        alert('خطأ في التحديث: ' + error.message);
      });
      
      return false;
    });
  }

  // Handle Delete Button
  document.addEventListener('click', function(e) {
    if (e.target.closest('.delete-btn')) {
      e.preventDefault();
      const btn = e.target.closest('.delete-btn');
      const itemId = btn.getAttribute('data-item-id');
      const itemCode = btn.getAttribute('data-item-code');
      
      console.log('Delete clicked:', itemId, itemCode);
      
      // Show confirmation modal
      document.getElementById('deleteItemCode').textContent = itemCode;
      document.getElementById('deleteItemForm').action = `{{ route('inventory.items.destroy', ':id') }}`.replace(':id', itemId);
      
      console.log('Form action:', document.getElementById('deleteItemForm').action);
      
      const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
      deleteModal.show();
    }
    
    // Handle Delete Confirmation using delegation
    if (e.target.id === 'confirmDeleteBtn') {
      e.preventDefault();
      console.log('Confirm delete clicked');
      const form = document.getElementById('deleteItemForm');
      console.log('Submitting form:', form.action);
      form.submit();
    }
  });
</script>

<!-- Modal: Edit Item -->
<div class="modal fade" id="editItemModal" tabindex="-1" aria-labelledby="editItemModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header" style="background: linear-gradient(135deg, #3b82f6, #1d4ed8); color: white;">
        <h5 class="modal-title" id="editItemModalLabel">
          <i class="fas fa-edit me-2"></i>تعديل قطعة ذهب
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" id="editItemForm" enctype="application/x-www-form-urlencoded">
        @csrf
        @method('PUT')
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">كود القطعة</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-barcode"></i></span>
                <input type="text" id="editModalItemCode" class="form-control" readonly required>
                <input type="hidden" id="editModalItemID" name="ItemID">
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label">قالب المنتج</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-gem"></i></span>
                <select name="ProductID" id="editModalProductID" class="form-select" required>
                  <option value="">— اختر —</option>
                  @foreach($products as $p)
                    <option value="{{ $p->ProductID }}" data-labor="{{ (float)$p->DefaultLaborCost }}" data-purity="{{ $p->PurityName ?? 'بدون عيار' }}">{{ $p->ProductName }} - {{ $p->PurityName ?? 'بدون عيار' }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label">المستودع</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-warehouse"></i></span>
                <select name="WarehouseID" id="editModalWarehouseID" class="form-select" required>
                  @foreach($warehouses as $w)
                    <option value="{{ $w->WarehouseID }}">{{ $w->WarehouseName }}</option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label">الوزن الإجمالي (غم)</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-weight"></i></span>
                <input type="number" step="0.001" name="TotalWeight" id="editModalTotalWeight" class="form-control" required>
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label">عدد القطع</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-layer-group"></i></span>
                <input type="number" name="PiecesCount" id="editModalPiecesCount" class="form-control" min="1" value="1" required>
              </div>
            </div>
            <div class="col-md-4" hidden>
              <label class="form-label">وزن الحجر (غم)</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-gem"></i></span>
                <input type="number" step="0.001" name="StoneWeight" id="editModalStoneWeight" class="form-control" value="0.000">
              </div>
            </div>
            <div class="col-md-4">
              <label class="form-label">وزن الذهب الصافي</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-coins"></i></span>
                <input type="text" id="editModalNetGoldWeight" class="form-control" value="0.000" readonly>
              </div>
            </div>
            <div class="col-md-4" hidden>
              <label class="form-label">تكلفة المصنعية</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-tools"></i></span>
                <input type="number" step="0.01" name="LaborCost" id="editModalLaborCost" class="form-control">
              </div>
            </div>
            <div class="col-md-4" hidden>
              <label class="form-label">سعر الحجر</label>
              <div class="input-group">
                <span class="input-group-text"><i class="fas fa-gem"></i></span>
                <input type="number" step="0.01" name="StonePrice" id="editModalStonePrice" class="form-control">
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="fas fa-times"></i> إلغاء
          </button>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> حفظ التعديلات
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal: Delete Confirmation -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="deleteConfirmModalLabel">
          <i class="fas fa-trash-alt me-2"></i>تأكيد الحذف
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-0">
          هل أنت متأكد من حذف القطعة <strong id="deleteItemCode"></strong>؟
        </p>
        <p class="text-muted small mt-2 mb-0">
          <i class="fas fa-exclamation-triangle me-1"></i>هذا الإجراء لا يمكن التراجع عنه
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
          <i class="fas fa-times me-2"></i>إلغاء
        </button>
        <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
          <i class="fas fa-trash me-2"></i>نعم، احذف
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Hidden Form for Delete -->
<form id="deleteItemForm" method="POST" style="display: none;">
  @csrf
  @method('DELETE')
</form>

@endsection