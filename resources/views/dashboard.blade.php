@extends('layouts.app')
@section('title','لوحة التحكم')

@push('head')
<style>
    /* إضافات خاصة بلوحة التحكم */
    .dashboard-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: #ffffff;
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        border: 1px solid #e5e7eb;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 4px;
        height: 100%;
        background: #d4af37;
    }

    .stat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 1rem;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
    }

    .stat-badge {
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-size: 0.75rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.025em;
        color: white;
    }

    .stat-title {
        font-size: 0.875rem;
        color: #6b7280;
        margin: 0 0 0.25rem 0;
        font-weight: 500;
    }

    .stat-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }

    .stat-change {
        display: flex;
        align-items: center;
        gap: 0.25rem;
        margin-top: 0.5rem;
        font-size: 0.875rem;
    }

    .chart-container {
        background: #ffffff;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        border: 1px solid #e5e7eb;
        overflow: hidden;
    }

    .chart-header {
        padding: 1.5rem;
        border-bottom: 1px solid #f3f4f6;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .chart-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: #111827;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .chart-body {
        padding: 1.5rem;
    }

    .page-header {
        background: linear-gradient(135deg, #041F28, #0A3A4A);
        color: white;
        padding: 2rem;
        border-radius: 12px;
        margin-bottom: 1.5rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }

    .page-title {
        font-size: 1.875rem;
        font-weight: 700;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .page-subtitle {
        font-size: 1.125rem;
        opacity: 0.9;
        margin: 0.5rem 0 0 0;
    }

    .bg-primary { background: #041F28; }
    .bg-success { background: #10b981; }
    .bg-warning { background: #f59e0b; }
    .bg-info { background: #3b82f6; }

    .text-primary { color: #041F28; }
    .text-success { color: #10b981; }
    .text-warning { color: #f59e0b; }
    .text-info { color: #3b82f6; }
    .text-gold { color: #d4af37; }

    @media (max-width: 768px) {
        .dashboard-stats {
            grid-template-columns: 1fr;
        }

        .page-header {
            padding: 1.5rem;
        }

        .page-title {
            font-size: 1.5rem;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Header Section -->
    <div class="page-header">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h1 class="page-title">
                    <i class="fas fa-tachometer-alt text-gold"></i>
                    لوحة التحكم
                </h1>
                <p class="page-subtitle">نظرة عامة على أداء النظام والمبيعات</p>
            </div>
            <div class="d-none d-md-block text-end">
                <div class="fw-bold">{{ date('d/m/Y') }}</div>
                <div class="small opacity-75">مرحباً {{ Auth::user()->name }}</div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="dashboard-stats">
        <!-- Sales Today Card -->
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon bg-primary text-white">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <span class="stat-badge bg-primary text-white">اليوم</span>
            </div>
            <h5 class="stat-title">مبيعات اليوم</h5>
            <h3 class="stat-value text-primary">{{ number_format($todaySales ?? 0, 2) }}</h3>
            <div class="stat-change">
                <i class="fas fa-arrow-up text-success"></i>
                <span class="text-success">{{ number_format($todaySalesGrowth ?? 0, 1) }}%</span>
                <span class="text-muted">من أمس</span>
            </div>
        </div>

        <!-- Monthly Sales Card -->
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon bg-success text-white">
                    <i class="fas fa-chart-line"></i>
                </div>
                <span class="stat-badge bg-success text-white">هذا الشهر</span>
            </div>
            <h5 class="stat-title">مبيعات الشهر</h5>
            <h3 class="stat-value text-success">{{ number_format($monthlySales ?? 0, 2) }}</h3>
            <div class="stat-change">
                <i class="fas fa-arrow-up text-success"></i>
                <span class="text-success">{{ number_format($monthlySalesGrowth ?? 0, 1) }}%</span>
                <span class="text-muted">من الشهر الماضي</span>
            </div>
        </div>

        <!-- Customers Card -->
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon bg-warning text-white">
                    <i class="fas fa-users"></i>
                </div>
                <span class="stat-badge bg-warning text-white">إجمالي</span>
            </div>
            <h5 class="stat-title">العملاء</h5>
            <h3 class="stat-value text-warning">{{ number_format($totalCustomers ?? 0) }}</h3>
            <div class="stat-change">
                <i class="fas fa-plus text-success"></i>
                <span class="text-success">{{ number_format($newCustomersThisMonth ?? 0) }}</span>
                <span class="text-muted">جديد هذا الشهر</span>
            </div>
        </div>

        <!-- Inventory Card -->
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon bg-info text-white">
                    <i class="fas fa-warehouse"></i>
                </div>
                <span class="stat-badge bg-info text-white">المخزون</span>
            </div>
            <h5 class="stat-title">قيمة المخزون</h5>
            <h3 class="stat-value text-info">{{ number_format($inventoryValue ?? 0, 2) }}</h3>
            <div class="stat-change">
                <i class="fas fa-box text-muted"></i>
                <span class="text-muted">{{ number_format($totalItems ?? 0) }} عنصر</span>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Sales Chart -->
        <div class="col-lg-8">
            <div class="chart-container">
                <div class="chart-header">
                    <h4 class="chart-title">
                        <i class="fas fa-chart-area text-primary"></i>
                        المبيعات الشهرية
                    </h4>
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-sm btn-outline-primary active">6 أشهر</button>
                        <button type="button" class="btn btn-sm btn-outline-primary">سنة</button>
                    </div>
                </div>
                <div class="chart-body">
                    <canvas id="salesChart" height="100"></canvas>
                </div>
            </div>
        </div>

        <!-- Top Products -->
        <div class="col-lg-4">
            <div class="chart-container">
                <div class="chart-header">
                    <h4 class="chart-title">
                        <i class="fas fa-crown text-warning"></i>
                        أفضل المنتجات مبيعاً
                    </h4>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @foreach($topProducts as $index => $product)
                            <div class="list-group-item d-flex justify-content-between align-items-center px-4 py-3">
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-circle me-3" style="width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;">
                                        {{ $index + 1 }}
                                    </span>
                                    <div>
                                        <div class="fw-bold">{{ $product->name }}</div>
                                        <div class="small text-muted">{{ number_format($product->sold) }} قطعة</div>
                                    </div>
                                </div>
                                <span class="fw-bold text-primary">{{ number_format($product->total, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-2">
        <!-- Recent Sales -->
        <div class="col-lg-6">
            <div class="chart-container">
                <div class="chart-header">
                    <h4 class="chart-title">
                        <i class="fas fa-receipt text-success"></i>
                        آخر المبيعات
                    </h4>
                    <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-primary">عرض الكل</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">رقم الفاتورة</th>
                                    <th>العميل</th>
                                    <th class="text-end pe-4">المبلغ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentSales as $sale)
                                    <tr>
                                        <td class="ps-4">
                                            <span class="fw-bold">#{{ $sale->TransactionNumber ?? '-' }}</span>
                                        </td>
                                        <td>{{ $sale->account->AccountName ?? '-' }}</td>
                                        <td class="text-end pe-4 fw-bold">{{ number_format($sale->TotalAmount ?? 0, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-lg-6">
            <div class="chart-container">
                <div class="chart-header">
                    <h4 class="chart-title">
                        <i class="fas fa-bolt text-warning"></i>
                        إجراءات سريعة
                    </h4>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-6">
                            <a href="" class="btn btn-light w-100 py-3 d-flex flex-column align-items-center transition">
                                <i class="fas fa-shopping-cart text-primary fs-2 mb-2"></i>
                                <span>فاتورة مبيعات</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="{{ route('purchases.create') }}" class="btn btn-light w-100 py-3 d-flex flex-column align-items-center transition">
                                <i class="fas fa-shopping-bag text-success fs-2 mb-2"></i>
                                <span>فاتورة شراء</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="{{ route('inventory.items.create') }}" class="btn btn-light w-100 py-3 d-flex flex-column align-items-center transition">
                                <i class="fas fa-tag text-warning fs-2 mb-2"></i>
                                <span>إضافة صنف</span>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="{{ route('reports.index') }}" class="btn btn-light w-100 py-3 d-flex flex-column align-items-center transition">
                                <i class="fas fa-chart-line text-info fs-2 mb-2"></i>
                                <span>التقارير</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>



<!-- Chart Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('salesChart').getContext('2d');
    
    const salesChart = new Chart(ctx, {
      type: 'line',
      data: {
        labels: @json($salesChartLabels ?? []),
        datasets: [{
          label: 'المبيعات',
          data: @json($salesChartData ?? []),
          borderColor: '#041F28',
          backgroundColor: 'rgba(4, 31, 40, 0.1)',
          borderWidth: 3,
          fill: true,
          tension: 0.4,
          pointBackgroundColor: '#D4AF37',
          pointBorderColor: '#041F28',
          pointBorderWidth: 2,
          pointRadius: 5,
          pointHoverRadius: 8,
          pointHoverBackgroundColor: '#D4AF37',
          pointHoverBorderColor: '#041F28'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            display: false
          },
          tooltip: {
            backgroundColor: 'rgba(0, 0, 0, 0.7)',
            titleFont: {
              size: 14
            },
            bodyFont: {
              size: 14
            },
            padding: 10,
            displayColors: false,
            callbacks: {
              label: function(context) {
                return 'المبيعات: ' + context.parsed.y.toLocaleString() + ' ريال';
              }
            }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            grid: {
              color: 'rgba(0, 0, 0, 0.05)'
            },
            ticks: {
              callback: function(value) {
                return value.toLocaleString();
              }
            }
          },
          x: {
            grid: {
              display: false
            }
          }
        }
      }
    });
  });
</script>
@endsection