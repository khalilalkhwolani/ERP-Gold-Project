@extends('layouts.app')
@section('title','قوالب المنتجات')
@section('content')
<div class="page-header d-flex align-items-center justify-content-between" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9);color:#fff;padding:16px;border-radius:12px">
  <h1 style="margin:0"><i class="fas fa-tags"></i> قوالب المنتجات</h1>
  <button class="btn btn-light" data-bs-toggle="modal" data-bs-target="#createProductTemplateModal"><i class="fas fa-plus-circle"></i> إضافة قالب منتج جديد</button>
</div>

<div class="card mt-3" style="border-radius:12px;border:1px solid #e5e7eb">
  <div class="card-body">
    @if (session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>اسم المنتج</th>
            <th>نوع المنتج</th>
            <th>العيار</th>
            <th>المصنعية الافتراضية</th>
            <th>إجراءات</th>
          </tr>
        </thead>
        <tbody>
          @forelse($products as $p)
            <tr>
              <td>{{ $p->ProductName }}</td>
              <td>{{ $p->ProductTypeName }}</td>
              <td>{{ $p->PurityName }}</td>
              <td>{{ number_format((float)$p->DefaultLaborCost, 2) }}</td>
              <td class="d-flex gap-2">
                <a class="btn btn-sm btn-outline-primary" href="{{ route('settings.products.edit', $p->ProductID) }}">تعديل</a>
                <form method="POST" action="{{ route('settings.products.destroy', $p->ProductID) }}" onsubmit="return confirm('حذف هذا القالب؟');">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-outline-danger">حذف</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted">لا توجد قوالب</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="mt-2">{{ $products->links() }}</div>
  </div>
  </div>
</div>

<!-- Modal: Create Product Template -->
<div class="modal fade" id="createProductTemplateModal" tabindex="-1" aria-labelledby="createProductTemplateModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header" style="background:#6d28d9;color:#fff">
        <h5 class="modal-title" id="createProductTemplateModalLabel">إضافة قالب منتج</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="{{ route('settings.products.store') }}" class="row g-3 p-3">
        @csrf
        <div class="col-md-6">
          <label class="form-label">اسم المنتج</label>
          <input type="text" name="ProductName" class="form-control" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">نوع المنتج</label>
          <select name="ProductTypeID" class="form-select" required>
            <option value="">— اختر —</option>
            @foreach($productTypes as $t)
              <option value="{{ $t->CategoryID }}">{{ $t->CategoryName }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">العيار</label>
          <select name="PurityID" class="form-select" required>
            <option value="">— اختر —</option>
            @foreach($purities as $p)
              <option value="{{ $p->CategoryID }}">{{ $p->CategoryName }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">المصنعية الافتراضية</label>
          <input type="number" step="0.01" name="DefaultLaborCost" class="form-control" value="0" required>
        </div>
        {{-- 
        <div class="col-md-3">
          <label class="form-label">سعر الحجر الافتراضي</label>
          <input type="number" step="0.01" name="DefaultStonePrice" class="form-control" value="0" required>
        </div>
        --}}
        <div class="col-12 d-flex justify-content-end">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
          <button class="btn btn-primary ms-2">حفظ</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection