@extends('layouts.app')
@section('title', 'إدارة أسعار الصرف')
@section('content')
<div class="container-fluid py-3">
    <!-- Page Header -->
    <div class="mb-4 p-3 rounded-3" style="background: linear-gradient(90deg, var(--primary) 0%, var(--bg-dark) 100%); color: var(--primary-gold); border: 1px solid var(--border);">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-coins"></i>
                <h4 class="m-0">إدارة أسعار الصرف</h4>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge" style="background: rgba(212,175,55,.15); color: var(--primary-gold); border: 1px solid var(--border);">
                    <i class="fas fa-calendar-day me-1"></i>{{ now()->format('d/m/Y') }}
                </span>
            </div>
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-3" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <div>{{ session('status') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Create/Update Form (Top) -->
    <div class="card border-0 shadow-sm mb-4" style="border: 1px solid var(--border);">
        <div class="card-header py-3" style="background: linear-gradient(90deg, var(--primary) 0%, var(--bg-dark) 100%); color: var(--primary-gold); border-bottom: 1px solid var(--border);">
            <h6 class="mb-0"><i class="fas fa-plus-circle me-2"></i>إضافة/تحديث سعر صرف</h6>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('settings.exchange_rates.store') }}" class="row g-3">
                @csrf
                <!-- Base Currency -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold">
                        <i class="fas fa-arrow-right me-1 text-primary"></i>من (العملة الأساسية)
                    </label>
                    <select name="base_currency_id" class="form-select" required>
                        <option value="">اختر</option>
                        @foreach($currencies as $c)
                            <option value="{{ $c->CurrencyID }}">{{ $c->CurrencyCode }} - {{ $c->CurrencyName }}</option>
                        @endforeach
                    </select>
                    @error('base_currency_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <!-- Quote Currency -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold">
                        <i class="fas fa-arrow-left me-1 text-success"></i>إلى (العملة المقابلة)
                    </label>
                    <select name="quote_currency_id" class="form-select" required>
                        <option value="">اختر</option>
                        @foreach($currencies as $c)
                            <option value="{{ $c->CurrencyID }}">{{ $c->CurrencyCode }} - {{ $c->CurrencyName }}</option>
                        @endforeach
                    </select>
                    @error('quote_currency_id')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <!-- Date -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold"><i class="fas fa-calendar-alt me-1 text-info"></i>التاريخ</label>
                    <input type="date" name="rate_date" class="form-control" required value="{{ old('rate_date', now()->toDateString()) }}">
                    @error('rate_date')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <!-- Direct Rate -->
                <div class="col-md-3">
                    <label class="form-label fw-semibold"><i class="fas fa-equals me-1 text-secondary"></i>سعر التحويل المباشر</label>
                    <input type="number" name="rate" step="0.00000001" min="0.00000001" class="form-control" placeholder="0.00000000">
                    <div class="form-text">لكل 1 من العملة الأساسية</div>
                    @error('rate')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>

                <!-- Sell Panel -->
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#fff0f0;border:1px solid var(--border)">
                        <div class="fw-bold mb-2">سعر البيع</div>
                        <div class="row g-2">
                            <div class="col-12">
                                <input type="number" name="sell_price" step="0.00000001" min="0.00000001" class="form-control" placeholder="سعر البيع">
                            </div>
                            <div class="col-6">
                                <input type="number" name="sell_min" step="0.00000001" min="0.00000001" class="form-control" placeholder="أقل سعر بيع">
                            </div>
                            <div class="col-6">
                                <input type="number" name="sell_max" step="0.00000001" min="0.00000001" class="form-control" placeholder="أعلى سعر بيع">
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Buy Panel -->
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#f0fbff;border:1px solid var(--border)">
                        <div class="fw-bold mb-2">سعر الشراء</div>
                        <div class="row g-2">
                            <div class="col-12">
                                <input type="number" name="buy_price" step="0.00000001" min="0.00000001" class="form-control" placeholder="سعر الشراء">
                            </div>
                            <div class="col-6">
                                <input type="number" name="buy_min" step="0.00000001" min="0.00000001" class="form-control" placeholder="أقل سعر شراء">
                            </div>
                            <div class="col-6">
                                <input type="number" name="buy_max" step="0.00000001" min="0.00000001" class="form-control" placeholder="أعلى سعر شراء">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notes + Submit -->
                <div class="col-md-9">
                    <label class="form-label fw-semibold mt-1"><i class="fas fa-sticky-note me-1 text-muted"></i>ملاحظات</label>
                    <input type="text" name="notes" class="form-control" maxlength="500" placeholder="ملاحظات...">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-save me-2"></i>حفظ البيانات
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Rates List (Bottom) -->
    <div class="card border-0 shadow-sm" style="border: 1px solid var(--border);">
        <div class="card-header py-3" style="background: linear-gradient(90deg, var(--primary) 0%, var(--bg-dark) 100%); color: var(--primary-gold); border-bottom: 1px solid var(--border);">
            <h6 class="mb-0"><i class="fas fa-table me-2"></i>الأسعار المسجلة</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">#</th>
                            <th>من</th>
                            <th>إلى</th>
                            <th>سعر التحويل</th>
                            <th>سعر البيع</th>
                            <th>أقل سعر بيع</th>
                            <th>أعلى سعر بيع</th>
                            <th>سعر الشراء</th>
                            <th>أقل سعر شراء</th>
                            <th>أعلى سعر شراء</th>
                            <th>المستخدم</th>
                            <th>تاريخ الإدخال</th>
                            <th class="text-center">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rates as $r)
                            <tr>
                                <td class="ps-4 fw-medium">{{ $r->id }}</td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary">{{ $r->baseCurrency?->CurrencyCode }}</span>
                                    <small class="text-muted d-block">{{ $r->baseCurrency?->CurrencyName }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-success-subtle text-success">{{ $r->quoteCurrency?->CurrencyCode }}</span>
                                    <small class="text-muted d-block">{{ $r->quoteCurrency?->CurrencyName }}</small>
                                </td>
                                <td class="fw-bold">{{ $r->rate ? number_format($r->rate, 2) : '-' }}</td>
                                <td>{{ $r->sell_price ? number_format($r->sell_price,2) : '-' }}</td>
                                <td>{{ $r->sell_min ? number_format($r->sell_min,2) : '-' }}</td>
                                <td>{{ $r->sell_max ? number_format($r->sell_max,2) : '-' }}</td>
                                <td>{{ $r->buy_price ? number_format($r->buy_price,2) : '-' }}</td>
                                <td>{{ $r->buy_min ? number_format($r->buy_min,2) : '-' }}</td>
                                <td>{{ $r->buy_max ? number_format($r->buy_max,2) : '-' }}</td>
                                <td class="small">{{ optional($r->created_by ? \App\Models\User::find($r->created_by) : null)->name ?? '-' }}</td>
                                <td>{{ \Carbon\Carbon::parse($r->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="text-center">
                                    @can('update', $r)
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('settings.exchange_rates.edit', $r) }}"><i class="fas fa-edit"></i></a>
                                    @endcan
                                    @can('delete', $r)
                                        <form action="{{ route('settings.exchange_rates.destroy', $r) }}" method="POST" style="display:inline" onsubmit="return confirm('حذف هذا السجل؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="13" class="text-center py-4 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                    لا توجد بيانات مسجلة
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white py-3">
                {{ $rates->links() }}
            </div>
        </div>
    </div>
</div>
@endsection