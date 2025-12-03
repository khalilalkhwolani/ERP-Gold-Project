@extends('layouts.app')
@section('title','تعديل قالب منتج')
@section('content')
<div class="page-header d-flex align-items-center justify-content-between" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9);color:#fff;padding:16px;border-radius:12px">
  <h1 style="margin:0"><i class="fas fa-edit"></i> تعديل قالب منتج</h1>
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

    <form method="POST" action="{{ route('settings.products.update', $product->ProductID) }}" class="row g-3">
      @csrf @method('PUT')
      <div class="col-md-6">
        <label class="form-label">اسم المنتج</label>
        <input type="text" name="ProductName" class="form-control" required value="{{ old('ProductName', $product->ProductName) }}">
      </div>
      <div class="col-md-3">
        <label class="form-label">نوع المنتج</label>
        <select name="ProductTypeID" class="form-select" required>
          @foreach($productTypes as $t)
            <option value="{{ $t->CategoryID }}" {{ (int)old('ProductTypeID',$product->ProductTypeID)===(int)$t->CategoryID?'selected':'' }}>{{ $t->CategoryName }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">العيار</label>
        <select name="PurityID" class="form-select" required>
          @foreach($purities as $p)
            <option value="{{ $p->CategoryID }}" {{ (int)old('PurityID',$product->PurityID)===(int)$p->CategoryID?'selected':'' }}>{{ $p->CategoryName }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label">المصنعية الافتراضية</label>
        <input type="number" step="0.01" name="DefaultLaborCost" class="form-control" value="{{ old('DefaultLaborCost', $product->DefaultLaborCost) }}" required>
      </div>
      {{-- 
      <div class="col-md-3">
        <label class="form-label">سعر الحجر الافتراضي</label>
        <input type="number" step="0.01" name="DefaultStonePrice" class="form-control" value="{{ old('DefaultStonePrice', $product->DefaultStonePrice) }}" required>
      </div>
      --}}
      <div class="col-12 d-flex justify-content-end">
        <a href="{{ route('settings.products.index') }}" class="btn btn-secondary">رجوع</a>
        <button class="btn btn-primary ms-2">حفظ</button>
      </div>
    </form>
  </div>
</div>
@endsection