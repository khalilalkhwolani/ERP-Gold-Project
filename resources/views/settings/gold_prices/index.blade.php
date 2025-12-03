@extends('layouts.app')
@section('title', 'أسعار الذهب - الإعدادات')
@section('content')
<div class="container-fluid">
    <div class="card shadow-sm">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-coins text-warning"></i>
                <h5 class="mb-0">إدارة أسعار الذهب اليومية</h5>
                <span class="badge bg-warning text-dark">مركزي</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <label for="price-date" class="fw-bold mb-0">التاريخ</label>
                <input type="date" id="price-date" class="form-control form-control-sm" style="max-width: 220px;" value="{{ $date }}" />
            </div>
        </div>
        <div class="card-body">
            <div class="mb-3 text-muted small">
                يتم استخدام هذه الأسعار تلقائياً في فواتير المبيعات (سعر البيع) والمشتريات/الكسر (سعر الشراء).
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th style="width:25%">العيار</th>
                            <th style="width:20%">سعر الشراء (جرام)</th>
                            <th style="width:20%">سعر البيع (جرام)</th>
                            <th style="width:25%">آخر تحديث</th>
                            <th style="width:10%">إجراء</th>
                        </tr>
                    </thead>
                    <tbody id="prices-body">
                        @foreach($rows as $row)
                            <tr data-category-id="{{ $row['category']->CategoryID }}" data-category-name="{{ $row['category']->CategoryName }}">
                                <td class="fw-semibold"><i class="fas fa-gem text-warning me-1"></i>{{ $row['category']->CategoryName }}</td>
                                <td class="buy-price">
                                    @if($row['buy'] !== null)
                                        <span class="badge bg-success">{{ number_format($row['buy'], 2) }}</span>
                                    @else
                                        <span class="badge bg-secondary">غير مسجل</span>
                                    @endif
                                </td>
                                <td class="sell-price">
                                    @if($row['sell'] !== null)
                                        <span class="badge bg-primary">{{ number_format($row['sell'], 2) }}</span>
                                    @else
                                        <span class="badge bg-secondary">غير مسجل</span>
                                    @endif
                                </td>
                                <td>
                                    @if($row['last_user'])
                                        <span class="text-dark fw-semibold">{{ $row['last_user'] }}</span>
                                        <span class="text-muted small">— {{ optional($row['last_at'])->format('Y-m-d H:i') }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <button class="btn btn-outline-primary btn-sm" onclick="openPriceModal(this)">
                                        <i class="fas fa-edit"></i>
                                        تحديث السعر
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

<!-- Modal -->
<div class="modal fade" id="priceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-edit text-primary me-2"></i>تحديث سعر العيار</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label fw-semibold">العيار</label>
                <input type="text" id="modal-category-name" class="form-control" readonly>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">التاريخ</label>
                <input type="text" id="modal-date" class="form-control" readonly>
            </div>
            <div class="col-6">
                <label class="form-label">سعر الشراء الجديد (جرام)</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-arrow-down text-success"></i></span>
                    <input type="number" step="0.01" min="0" id="modal-buy" class="form-control" placeholder="0.00">
                </div>
            </div>
            <div class="col-6">
                <label class="form-label">سعر البيع الجديد (جرام)</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-arrow-up text-primary"></i></span>
                    <input type="number" step="0.01" min="0" id="modal-sell" class="form-control" placeholder="0.00">
                </div>
            </div>
        </div>
        <input type="hidden" id="modal-category-id">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
        <button type="button" class="btn btn-success" onclick="savePrice()">
            <i class="fas fa-save me-1"></i> حفظ التغييرات
        </button>
      </div>
    </div>
  </div>
</div>

<script>
    const dateInput = document.getElementById('price-date');
    function refreshForDate(){
        const d = dateInput.value;
        const url = new URL(window.location.href);
        url.searchParams.set('date', d);
        window.location.href = url.toString();
    }
    dateInput.addEventListener('change', refreshForDate);

    let priceModal;
    document.addEventListener('DOMContentLoaded', function(){
        priceModal = new bootstrap.Modal(document.getElementById('priceModal'));
    });

    function openPriceModal(btn){
        const tr = btn.closest('tr');
        const catId = tr.getAttribute('data-category-id');
        const catName = tr.getAttribute('data-category-name');
        document.getElementById('modal-category-id').value = catId;
        document.getElementById('modal-category-name').value = catName;
        document.getElementById('modal-date').value = document.getElementById('price-date').value;
        document.getElementById('modal-buy').value = '';
        document.getElementById('modal-sell').value = '';
        priceModal.show();
    }

    async function savePrice(){
        const payload = {
            category_id: document.getElementById('modal-category-id').value,
            price_date: document.getElementById('modal-date').value,
            buy_price_per_gram: document.getElementById('modal-buy').value || null,
            sell_price_per_gram: document.getElementById('modal-sell').value || null,
            _token: '{{ csrf_token() }}'
        };

        const resp = await fetch('{{ route('settings.gold_prices.save') }}', {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        if (resp.ok){
            priceModal.hide();
            refreshForDate();
        } else {
            try { const data = await resp.json(); alert(data.message || 'فشل الحفظ'); } catch(e){ alert('فشل الحفظ'); }
        }
    }
</script>
@endsection