@extends('layouts.app')
@section('title','تقرير حركة صنف')
@section('content')
<!-- Header Section -->
<div class="page-header mb-4" style="background: linear-gradient(135deg, #0891b2, #0e7490); color: white; padding: 28px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
  <div class="d-flex align-items-center justify-content-between">
    <div>
      <h1 class="d-flex align-items-center m-0">
        <i class="fas fa-route me-3" style="font-size: 2rem;"></i>
        <span>تقرير حركة صنف</span>
      </h1>
      <p class="mt-2 mb-0 opacity-75">تتبع جميع حركات الصنف من الإضافة حتى البيع</p>
    </div>
    <div class="d-none d-md-block">
      <i class="fas fa-exchange-alt" style="font-size: 3rem; opacity: 0.3;"></i>
    </div>
  </div>
</div>

<!-- Search Card -->
<div class="card shadow-sm mb-4" style="border-radius: 12px; border: none;">
  <div class="card-header bg-light py-3" style="border-radius: 12px 12px 0 0;">
    <h4 class="mb-0 d-flex align-items-center">
      <i class="fas fa-search me-2 text-info"></i> البحث عن الصنف
    </h4>
  </div>
  <div class="card-body p-4">
    <form method="GET" class="row g-3">
      <div class="col-md-8">
        <label class="form-label fw-bold text-secondary">كود القطعة</label>
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="fas fa-barcode"></i></span>
          <input type="text" name="code" class="form-control" value="{{ $queryCode }}" placeholder="مثال: ITM-0001" required>
        </div>
      </div>
      <div class="col-md-4 d-flex align-items-end">
        <button class="btn btn-info w-100 py-2">
          <i class="fas fa-search me-2"></i> عرض التقرير
        </button>
      </div>
    </form>
  </div>
</div>

@if($item)
<!-- Item Details Card -->
<div class="card shadow-sm mb-4" style="border-radius: 12px; border: none;">
  <div class="card-header bg-info text-white py-3" style="border-radius: 12px 12px 0 0;">
    <h4 class="mb-0 d-flex align-items-center">
      <i class="fas fa-info-circle me-2"></i> معلومات القطعة
    </h4>
  </div>
  <div class="card-body p-4">
    <div class="row g-4">
      <div class="col-md-6 col-lg-3">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="icon-circle bg-info bg-opacity-10 me-3">
            <i class="fas fa-barcode text-info"></i>
          </div>
          <div>
            <div class="small text-muted">الكود</div>
            <div class="fw-bold">{{ $item->ItemCode }}</div>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-3">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="icon-circle bg-primary bg-opacity-10 me-3">
            <i class="fas fa-tag text-primary"></i>
          </div>
          <div>
            <div class="small text-muted">الصنف</div>
            <div class="fw-bold">{{ $item->ProductName }}</div>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-3">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="icon-circle bg-warning bg-opacity-10 me-3">
            <i class="fas fa-warehouse text-warning"></i>
          </div>
          <div>
            <div class="small text-muted">المستودع</div>
            <div class="fw-bold">{{ $item->WarehouseName }}</div>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-3">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="icon-circle bg-success bg-opacity-10 me-3">
            <i class="fas fa-certificate text-success"></i>
          </div>
          <div>
            <div class="small text-muted">العيار</div>
            <div class="fw-bold">{{ $item->PurityName }}</div>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-3">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="icon-circle bg-danger bg-opacity-10 me-3">
            <i class="fas fa-weight text-danger"></i>
          </div>
          <div>
            <div class="small text-muted">الوزن الصافي</div>
            <div class="fw-bold">{{ number_format((float)$item->NetGoldWeight,3) }}</div>
          </div>
        </div>
      </div>
      <div class="col-md-6 col-lg-3">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="icon-circle bg-purple bg-opacity-10 me-3">
            <i class="fas fa-tools text-purple"></i>
          </div>
          <div>
            <div class="small text-muted">المصنعية</div>
            <div class="fw-bold">{{ number_format((float)$item->LaborCost,2) }}</div>
          </div>
        </div>
      </div>
      {{-- 
      <div class="col-md-6 col-lg-3">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="icon-circle bg-secondary bg-opacity-10 me-3">
            <i class="fas fa-gem text-secondary"></i>
          </div>
          <div>
            <div class="small text-muted">سعر الحجر</div>
            <div class="fw-bold">{{ number_format((float)$item->StonePrice,2) }}</div>
          </div>
        </div>
      </div>
      --}}
      <div class="col-md-6 col-lg-3">
        <div class="d-flex align-items-center p-3 bg-light rounded">
          <div class="icon-circle bg-dark bg-opacity-10 me-3">
            <i class="fas fa-calendar text-dark"></i>
          </div>
          <div>
            <div class="small text-muted">تاريخ الإضافة</div>
            <div class="fw-bold">{{ $item->DateAdded }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Movement Summary Card -->
@if($movements->count() > 0)
<div class="card shadow-sm mb-4" style="border-radius: 12px; border: none;">
  <div class="card-header bg-light py-3" style="border-radius: 12px 12px 0 0;">
    <h4 class="mb-0 d-flex align-items-center">
      <i class="fas fa-chart-pie me-2 text-info"></i> ملخص الحركات
    </h4>
  </div>
  <div class="card-body p-4">
    <div class="row g-3">
      <div class="col-md-4">
        <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
          <div>
            <div class="small text-muted">إجمالي الحركات</div>
            <div class="fw-bold fs-5">{{ $movements->count() }}</div>
          </div>
          <i class="fas fa-list-alt text-info fs-3"></i>
        </div>
      </div>
      <div class="col-md-4">
        <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
          <div>
            <div class="small text-muted">أول حركة</div>
            <div class="fw-bold">{{ $movements->last()->date }}</div>
          </div>
          <i class="fas fa-history text-warning fs-3"></i>
        </div>
      </div>
      <div class="col-md-4">
        <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
          <div>
            <div class="small text-muted">آخر حركة</div>
            <div class="fw-bold">{{ $movements->first()->date }}</div>
          </div>
          <i class="fas fa-clock text-success fs-3"></i>
        </div>
      </div>
    </div>
  </div>
</div>
@endif

<!-- Movements Table -->
<div class="card shadow-sm" style="border-radius: 12px; border: none;">
  <div class="card-header bg-white py-3 border-bottom" style="border-radius: 12px 12px 0 0;">
    <div class="d-flex justify-content-between align-items-center">
      <h4 class="mb-0 d-flex align-items-center">
        <i class="fas fa-table me-2 text-info"></i> تفاصيل الحركات
      </h4>
      <span class="badge bg-info">{{ $movements->count() }} حركة</span>
    </div>
  </div>
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th class="ps-4">النوع</th>
            <th>التاريخ</th>
            <th>مرجع</th>
            <th class="pe-4">ملاحظة</th>
          </tr>
        </thead>
        <tbody>
          @forelse($movements as $m)
            <tr>
              <td class="ps-4">
                @php
                  $badgeClass = '';
                  $icon = '';
                  switch($m->type) {
                    case 'إضافة':
                      $badgeClass = 'bg-success';
                      $icon = 'fa-plus-circle';
                      break;
                    case 'بيع':
                      $badgeClass = 'bg-danger';
                      $icon = 'fa-shopping-cart';
                      break;
                    case 'تحويل':
                      $badgeClass = 'bg-warning';
                      $icon = 'fa-exchange-alt';
                      break;
                    case 'تعديل':
                      $badgeClass = 'bg-info';
                      $icon = 'fa-edit';
                      break;
                    default:
                      $badgeClass = 'bg-secondary';
                      $icon = 'fa-circle';
                  }
                @endphp
                <span class="badge {{ $badgeClass }} fw-normal">
                  <i class="fas {{ $icon }} me-1"></i> {{ $m->type }}
                </span>
              </td>
              <td>
                <div class="fw-bold">{{ \Carbon\Carbon::parse($m->date)->format('Y-m-d') }}</div>
                <div class="small text-muted">{{ \Carbon\Carbon::parse($m->date)->format('H:i') }}</div>
              </td>
              <td>
                @if($m->ref)
                  <span class="badge bg-light text-dark fw-normal">{{ $m->ref }}</span>
                @else
                  <span class="text-muted">-</span>
                @endif
              </td>
              <td class="pe-4">{{ $m->note }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="text-center py-5 text-muted">
                <i class="fas fa-inbox fs-1 d-block mb-3"></i>
                لا توجد حركات مسجلة لهذه القطعة
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@elseif($queryCode)
<div class="alert alert-warning d-flex align-items-center mt-4" style="border-radius: 12px;">
  <i class="fas fa-exclamation-triangle me-3 fs-4"></i>
  <div>
    <h5 class="alert-heading mb-1">لم يتم العثور على القطعة</h5>
    <p class="mb-0">تأكد من صحة كود القطعة وحاول مرة أخرى.</p>
  </div>
</div>
@endif

<!-- Custom Styles -->
<style>
  .icon-circle {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  
  .bg-purple {
    background-color: #8b5cf6 !important;
  }
  
  .text-purple {
    color: #8b5cf6 !important;
  }
</style>
@endsection