@extends('layouts.app')
@section('title','فئات المنتج')
@section('content')
<div class="page-header d-flex align-items-center justify-content-between" style="background:linear-gradient(135deg,#d4af37,#997515);color:#0f172a;padding:16px;border-radius:12px">
  <h1 style="margin:0"><i class="fas fa-stream"></i> فئات المنتج</h1>
  <button class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#createProductTypeModal"><i class="fas fa-plus"></i> إضافة فئة جديدة</button>
</div>

<div class="card mt-3" style="border-radius:12px;border:1px solid #e5e7eb">
  <div class="card-body">


    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>اسم فئة المنتج</th>
            <th style="width:220px">إجراءات</th>
          </tr>
        </thead>
        <tbody>
          @forelse($types as $t)
            <tr>
              <td>{{ $t->CategoryName }}</td>
              <td class="d-flex gap-2">
                <a class="btn btn-sm btn-outline-primary" href="{{ route('settings.product_types.edit', $t->CategoryID) }}">تعديل</a>
                <form method="POST" action="{{ route('settings.product_types.destroy', $t->CategoryID) }}" onsubmit="return confirm('حذف هذه الفئة؟');">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-outline-danger">حذف</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="2" class="text-center text-muted">لا توجد فئات</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="mt-2">{{ $types->links() }}</div>
  </div>
  </div>
</div>

<!-- Modal: Create Product Type -->
<div class="modal fade" id="createProductTypeModal" tabindex="-1" aria-labelledby="createProductTypeModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="createProductTypeModalLabel">إضافة فئة منتج</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="{{ route('settings.product_types.store') }}">
        @csrf
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">اسم فئة المنتج</label>
            <input type="text" name="CategoryName" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
          <button type="submit" class="btn btn-primary">حفظ</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection