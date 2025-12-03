@extends('layouts.app')
@section('title', 'لوحة التقارير')
@push('head')
<style>
  /* CSS Variables */
  :root {
    --primary: #041F28;
    --primary-dark: #0a2f3a;
    --secondary: #1a4f5a;
    --success: #10b981;
    --success-dark: #059669;
    --warning: #f59e0b;
    --warning-dark: #d97706;
    --info: #0ea5e9;
    --info-dark: #0284c7;
    --gold: #d4af37;
    --gold-dark: #b8941f;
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
  
  /* Header Styles */
  .page-header {
    margin-bottom: 1.5rem;
  }
  
  .header-gradient {
    background: linear-gradient(135deg, var(--info), var(--secondary));
    border-radius: 1rem;
    padding: 1.5rem;
    box-shadow: var(--shadow-md);
    transition: var(--transition);
  }
  
  .header-gradient:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-lg);
  }
  
  /* Stats Cards */
  .stats-card {
    background-color: var(--white);
    border-radius: 1rem;
    border: none;
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
    height: 100%;
    overflow: hidden;
    position: relative;
  }
  
  .stats-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: linear-gradient(to bottom, var(--primary), var(--secondary));
    transform: scaleY(0);
    transform-origin: bottom;
    transition: transform 0.5s ease;
  }
  
  .stats-card:hover::before {
    transform: scaleY(1);
  }
  
  .stats-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
  }
  
  .stats-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    transition: var(--transition);
  }
  
  .stats-card:hover .stats-icon {
    transform: scale(1.1);
  }
  
  .icon-success {
    background-color: rgba(16, 185, 129, 0.1);
    color: var(--success);
  }
  
  .icon-warning {
    background-color: rgba(245, 158, 11, 0.1);
    color: var(--warning);
  }
  
  .icon-primary {
    background-color: rgba(67, 97, 238, 0.1);
    color: var(--primary);
  }
  
  .icon-info {
    background-color: rgba(14, 165, 233, 0.1);
    color: var(--info);
  }
  
  /* Report Categories */
  .report-category {
    background-color: var(--white);
    border-radius: 1rem;
    border: none;
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
    height: 100%;
    overflow: hidden;
  }
  
  .report-category::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, var(--primary), var(--secondary));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.5s ease;
  }
  
  .report-category:hover::before {
    transform: scaleX(1);
  }
  
  .report-category:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
  }
  
  .report-category .card-header {
    border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    padding: 1rem 1.5rem;
    background-color: rgba(0, 0, 0, 0.02);
  }
  
  .report-category .card-body {
    padding: 1.5rem;
  }
  
  /* Buttons */
  .btn {
    border-radius: 0.5rem;
    font-weight: 500;
    padding: 0.75rem 1rem;
    transition: var(--transition);
    text-align: start;
    position: relative;
    overflow: hidden;
  }
  
  .btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, rgba(255, 255, 255, 0), rgba(255, 255, 255, 0.2));
    transform: translateX(-100%);
    transition: transform 0.6s ease;
  }
  
  .btn:hover::before {
    transform: translateX(0);
  }
  
  .btn:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
  }
  
  .btn-outline-primary {
    color: var(--primary);
    border-color: var(--primary);
  }
  
  .btn-outline-primary:hover {
    background-color: var(--primary);
    color: var(--white);
    border-color: var(--primary);
  }
  
  .btn-outline-warning {
    color: var(--warning);
    border-color: var(--warning);
  }
  
  .btn-outline-warning:hover {
    background-color: var(--warning);
    color: var(--white);
    border-color: var(--warning);
  }

  /* Report Cards */
  .report-card-link {
    text-decoration: none;
    display: block;
    transition: var(--transition);
  }

  .report-card-link:hover {
    transform: translateY(-5px);
    text-decoration: none;
  }

  .report-card {
    padding: 1.5rem;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    transition: var(--transition);
    height: 100%;
    display: flex;
    align-items: center;
    position: relative;
    overflow: hidden;
  }

  .report-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.2) 0%, transparent 50%);
    pointer-events: none;
  }

  .report-card-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-left: 1rem;
    flex-shrink: 0;
  }

  .report-card-icon i {
    font-size: 1.8rem;
    color: rgba(255, 255, 255, 0.9);
  }

  .report-card-content {
    flex: 1;
  }

  .report-card-title {
    font-size: 1.1rem;
    font-weight: 700;
    margin-bottom: 0.25rem;
    color: rgba(255, 255, 255, 0.95);
  }

  .report-card-desc {
    font-size: 0.875rem;
    margin-bottom: 0;
    color: rgba(255, 255, 255, 0.7);
  }

  .report-card:hover {
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
  }

  .report-section-icon {
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
  }

  /* Responsive */
  @media (max-width: 768px) {
    .header-gradient {
      padding: 1rem;
    }

    .header-gradient h1 {
      font-size: 1.25rem;
    }

    .header-gradient p {
      font-size: 0.875rem;
    }

    .stats-card {
      margin-bottom: 1rem;
    }

    .btn {
      padding: 0.5rem 0.75rem;
      font-size: 0.875rem;
    }

    .report-card {
      padding: 1rem;
      flex-direction: column;
      text-align: center;
    }

    .report-card-icon {
      margin-left: 0;
      margin-bottom: 1rem;
    }

    .report-section-icon {
      width: 40px;
      height: 40px;
    }

    .report-section-icon i {
      font-size: 1.2rem;
    }
  }
</style>
@endpush

@section('content')
<div class="container-fluid">
  <!-- Header -->
  <div class="page-header">
    <div class="header-gradient">
      <div class="d-flex align-items-center justify-content-between">
        <div>
          <h1 class="d-flex align-items-center m-0 text-white">
            <i class="fas fa-chart-line me-3" style="font-size: 2rem;"></i>
            <span>لوحة التقارير</span>
          </h1>
          <p class="mt-2 mb-0 text-white-75">نظرة مباشرة على أداء النظام</p>
        </div>
        <div class="d-none d-md-block">
          <i class="fas fa-chart-area text-white" style="font-size: 3.5rem; opacity: 0.2;"></i>
        </div>
      </div>
    </div>
  </div>

  <!-- Live Stats -->
  <div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
      <div class="card stats-card h-100">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted">مبيعات اليوم</span>
            <div class="stats-icon icon-success">
              <i class="fas fa-cash-register"></i>
            </div>
          </div>
          <div class="h4 mb-0 fw-bold">{{ number_format((float)($todaySales ?? 0),2) }}</div>
          <div class="small text-muted mt-2">
            <i class="fas fa-arrow-up text-success"></i> زيادة عن الأمس
          </div>
        </div>
      </div>
    </div>
    
    <div class="col-md-3 col-sm-6">
      <div class="card stats-card h-100">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted">مشتريات اليوم</span>
            <div class="stats-icon icon-warning">
              <i class="fas fa-shopping-cart"></i>
            </div>
          </div>
          <div class="h4 mb-0 fw-bold">{{ number_format((float)($todayPurchases ?? 0),2) }}</div>
          <div class="small text-muted mt-2">
            <i class="fas fa-arrow-down text-danger"></i> انخفاض عن الأمس
          </div>
        </div>
      </div>
    </div>
    

    
    <div class="col-md-3 col-sm-6">
      <div class="card stats-card h-100">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted">قيمة المخزون (تكلفة)</span>
            <div class="stats-icon icon-info">
              <i class="fas fa-warehouse"></i>
            </div>
          </div>
          <div class="h6 mb-0 fw-bold">{{ number_format((float)($inventory['value_cost'] ?? 0),2) }}</div>
          <div class="small text-muted mt-2">
            {{ $inventory['count'] ?? 0 }} قطعة • {{ number_format((float)($inventory['net_weight'] ?? 0),3) }} جم
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Secondary Stats -->
  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <div class="card stats-card h-100">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted">مبيعات الشهر حتى اليوم</span>
            <div class="stats-icon icon-success">
              <i class="fas fa-chart-line"></i>
            </div>
          </div>
          <div class="h5 mb-0 fw-bold">{{ number_format((float)($mtdSales ?? 0),2) }}</div>
          <div class="progress mt-2" style="height: 5px;">
            <div class="progress-bar bg-success" role="progressbar" style="width: 75%"></div>
          </div>
          <div class="small text-muted mt-1">75% من هدف الشهر</div>
        </div>
      </div>
    </div>
    
    <div class="col-md-6">
      <div class="card stats-card h-100">
        <div class="card-body">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted">مشتريات الشهر حتى اليوم</span>
            <div class="stats-icon icon-warning">
              <i class="fas fa-chart-line"></i>
            </div>
          </div>
          <div class="h5 mb-0 fw-bold">{{ number_format((float)($mtdPurchases ?? 0),2) }}</div>
          <div class="progress mt-2" style="height: 5px;">
            <div class="progress-bar bg-warning" role="progressbar" style="width: 60%"></div>
          </div>
          <div class="small text-muted mt-1">60% من ميزانية الشهر</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Reports Categories -->
  <div class="row g-4 mb-5">
    <!-- التقارير المالية -->
    <div class="col-12">
      <div class="d-flex align-items-center mb-3">
        <div class="report-section-icon me-3" style="background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: white; width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
          <i class="fas fa-chart-pie" style="font-size: 1.5rem;"></i>
        </div>
        <h4 class="mb-0" style="color: var(--primary); font-weight: 700;">التقارير المالية</h4>
      </div>
      <div class="row g-3">
        @can('View_Income_Statement')
        <div class="col-md-3">
          <a href="{{ route('reports.income-statement') }}" class="report-card-link">
            <div class="report-card" style="background: linear-gradient(135deg, #3b82f6, #1e40af); color: white;">
              <div class="report-card-icon">
                <i class="fas fa-chart-line"></i>
              </div>
              <div class="report-card-content">
                <h6 class="report-card-title">قائمة الدخل</h6>
                <p class="report-card-desc">الأرباح والخسائر</p>
              </div>
            </div>
          </a>
        </div>
        @endcan
        @can('View_Trial_Balance')
        <div class="col-md-3">
          <a href="{{ route('reports.trial_balance') }}" class="report-card-link">
            <div class="report-card" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); color: white;">
              <div class="report-card-icon">
                <i class="fas fa-balance-scale"></i>
              </div>
              <div class="report-card-content">
                <h6 class="report-card-title">ميزان المراجعة</h6>
                <p class="report-card-desc">توازن الحسابات</p>
              </div>
            </div>
          </a>
        </div>
        @endcan
        @can('View_Accounts_Summary')
        <div class="col-md-3">
          <a href="{{ route('reports.accounts_summary') }}" class="report-card-link">
            <div class="report-card" style="background: linear-gradient(135deg, #10b981, #059669); color: white;">
              <div class="report-card-icon">
                <i class="fas fa-list-ol"></i>
              </div>
              <div class="report-card-content">
                <h6 class="report-card-title">قائمة الحسابات</h6>
                <p class="report-card-desc">كل الحسابات</p>
              </div>
            </div>
          </a>
        </div>
        @endcan
        @can('View_Account_Statement')
        <div class="col-md-3">
          <a href="{{ route('reports.account_statement') }}" class="report-card-link">
            <div class="report-card" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: white;">
              <div class="report-card-icon">
                <i class="fas fa-file-invoice-dollar"></i>
              </div>
              <div class="report-card-content">
                <h6 class="report-card-title">كشف الحساب</h6>
                <p class="report-card-desc">حركات الحساب</p>
              </div>
            </div>
          </a>
        </div>
        @endcan
      </div>
    </div>

    <!-- تقارير المخزون -->
    <div class="col-12">
      <div class="d-flex align-items-center mb-3">
        <div class="report-section-icon me-3" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: white; width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
          <i class="fas fa-warehouse" style="font-size: 1.5rem;"></i>
        </div>
        <h4 class="mb-0" style="color: #f59e0b; font-weight: 700;">تقارير المخزون</h4>
      </div>
      <div class="row g-3">
        @can('View_Inventory_Stock')
        <div class="col-md-6">
          <a href="{{ route('reports.inventory_stock') }}" class="report-card-link">
            <div class="report-card" style="background: linear-gradient(135deg, #f59e0b, #d97706); color: white;">
              <div class="report-card-icon">
                <i class="fas fa-boxes"></i>
              </div>
              <div class="report-card-content">
                <h6 class="report-card-title">أرصدة المخزون الحالي</h6>
                <p class="report-card-desc">جرد المخزون المتاح</p>
              </div>
            </div>
          </a>
        </div>
        @endcan
        @can('View_Inventory_Movement')
        <div class="col-md-6">
          <a href="{{ route('reports.inventory_movement') }}" class="report-card-link">
            <div class="report-card" style="background: linear-gradient(135deg, #10b981, #059669); color: white;">
              <div class="report-card-icon">
                <i class="fas fa-history"></i>
              </div>
              <div class="report-card-content">
                <h6 class="report-card-title">حركة المخزون المفصل</h6>
                <p class="report-card-desc">تتبع دورة حياة الأصناف</p>
              </div>
            </div>
          </a>
        </div>
        @endcan
      </div>
    </div>


  </div>
</div>
@endsection