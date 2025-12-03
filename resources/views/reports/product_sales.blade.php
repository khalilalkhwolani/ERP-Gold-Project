@extends('layouts.app')
@section('title','تقرير مبيعات الأصناف')

@section('content')
<!-- Header Section -->
<div class="page-header mb-4" style="background: linear-gradient(135deg, #041F28, #0a2f3a); color: white; padding: 28px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
  <div class="d-flex align-items-center justify-content-between">
    <div>
      <h1 class="d-flex align-items-center m-0">
        <i class="fas fa-chart-bar me-3" style="font-size: 2rem; color: #d4af37;"></i>
        <span>تقرير مبيعات الأصناف</span>
      </h1>
      <p class="mt-2 mb-0 opacity-75">تحليل مبيعات الأصناف للفترة من {{ $from }} إلى {{ $to }}</p>
    </div>
    <div class="d-none d-md-block">
      <i class="fas fa-shopping-cart" style="font-size: 3rem; opacity: 0.3; color: #d4af37;"></i>
    </div>
  </div>
</div>

<!-- Filters Section -->
<div class="card mb-4" style="border-radius: 12px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
  <div class="card-header py-3 border-bottom" style="background: linear-gradient(135deg, #041F28, #0a2f3a); color: white; border-radius: 12px 12px 0 0;">
    <h5 class="m-0 fw-bold d-flex align-items-center">
      <i class="fas fa-filter me-2" style="color: #d4af37;"></i>
      تصفية التقرير
    </h5>
  </div>
  <div class="card-body p-4">
    <form method="GET" action="{{ route('reports.sales_by_product') }}">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label fw-bold">من تاريخ</label>
          <input type="date" name="from" class="form-control" value="{{ $from }}" style="border-radius: 8px;">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-bold">إلى تاريخ</label>
          <input type="date" name="to" class="form-control" value="{{ $to }}" style="border-radius: 8px;">
        </div>
        <div class="col-md-4 d-flex align-items-end">
          <button type="submit" class="btn w-100" style="background: #041F28; color: white; border: none; border-radius: 8px;">
            <i class="fas fa-search me-2" style="color: #d4af37;"></i>
            تحديث التقرير
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Results Section -->
<div class="card" style="border-radius: 12px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
  <div class="card-header py-3 border-bottom" style="background: linear-gradient(135deg, #041F28, #0a2f3a); color: white; border-radius: 12px 12px 0 0;">
    <h5 class="m-0 fw-bold d-flex align-items-center">
      <i class="fas fa-table me-2" style="color: #d4af37;"></i>
      نتائج التقرير ({{ count($rows) }} صنف)
    </h5>
  </div>
  <div class="card-body p-0">
    @if(count($rows) > 0)
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead style="background: #f8f9fa;">
          <tr>
            <th class="ps-4 fw-bold">اسم الصنف</th>
            <th class="text-center fw-bold">الكمية المباعة</th>
            <th class="text-center fw-bold">الوزن المباع (جرام)</th>
            <th class="text-end pe-4 fw-bold">إجمالي المبيعات</th>
          </tr>
        </thead>
        <tbody>
          @foreach($rows as $row)
          <tr style="transition: all 0.3s ease;">
            <td class="ps-4">
              <div class="d-flex align-items-center">
                <div class="icon-circle me-3" style="width: 40px; height: 40px; background: rgba(4, 31, 40, 0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                  <i class="fas fa-gem" style="color: #d4af37;"></i>
                </div>
                <div>
                  <div class="fw-bold text-dark">{{ $row->product }}</div>
                </div>
              </div>
            </td>
            <td class="text-center">
              <span class="badge" style="background: #041F28; color: white; padding: 8px 12px; border-radius: 20px;">
                {{ number_format($row->qty_sold) }}
              </span>
            </td>
            <td class="text-center">
              <span class="fw-bold" style="color: #d4af37;">{{ number_format($row->weight_sold, 3) }}</span>
            </td>
            <td class="text-end pe-4">
              <span class="fw-bold fs-6" style="color: #041F28;">{{ number_format($row->total_amount, 2) }}</span>
            </td>
          </tr>
          @endforeach
        </tbody>
        <tfoot style="background: #f8f9fa;">
          <tr>
            <th class="ps-4">الإجمالي</th>
            <th class="text-center">{{ number_format($rows->sum('qty_sold')) }}</th>
            <th class="text-center" style="color: #d4af37;">{{ number_format($rows->sum('weight_sold'), 3) }}</th>
            <th class="text-end pe-4" style="color: #041F28;">{{ number_format($rows->sum('total_amount'), 2) }}</th>
          </tr>
        </tfoot>
      </table>
    </div>
    @else
    <div class="text-center py-5">
      <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
      <h5 class="text-muted">لا توجد بيانات</h5>
      <p class="text-muted">لا توجد مبيعات أصناف في الفترة المحددة</p>
    </div>
    @endif
  </div>
</div>

<style>
  .icon-circle {
    transition: all 0.3s ease;
  }
  
  tr:hover .icon-circle {
    background: rgba(212, 175, 55, 0.2) !important;
    transform: scale(1.1);
  }
  
  tr:hover {
    background: rgba(4, 31, 40, 0.02);
  }
  
  .table th {
    border-bottom: 2px solid #041F28;
    color: #041F28;
  }
</style>
@endsection
