@extends('layouts.app')
@section('title','تعديل فئة منتج')
@section('content')
<div class="page-header d-flex align-items-center justify-content-between" style="background:linear-gradient(135deg,#d4af37,#997515);color:#0f172a;padding:16px;border-radius:12px">
  <h1 style="margin:0"><i class="fas fa-edit"></i> تعديل فئة منتج</h1>
</div>

<div class="card mt-3" style="border-radius:12px;border:1px solid #e5e7eb">
  <div class="card-body">
    @if ($errors->any())
      <div class="alert alert-danger">
        <ul class="mb-0">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('settings.product_types.update', $type->CategoryID) }}" class="row g-3">
      @csrf @method('PUT')
      <div class="col-md-6">
        <label class="form-label">اسم فئة المنتج</label>
        <input type="text" name="CategoryName" class="form-control" required value="{{ old('CategoryName',$type->CategoryName) }}">
      </div>
      <div class="col-12 d-flex justify-content-end">
        <a href="{{ route('settings.product_types.index') }}" class="btn btn-secondary">رجوع</a>
        <button class="btn btn-primary ms-2">حفظ</button>
      </div>
    </form>
  </div>
</div>
@endsection