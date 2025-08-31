<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'نظام إدارة المتجر')</title>
    
    <!-- إضافة Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" crossorigin="anonymous">
    
    <!-- إضافة Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    
    <!-- إضافة خطوط عربية -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet" crossorigin="anonymous">
    
    @stack('head')
    
    <style>
        :root {
            --sidebar-width: 280px;
            --purple-1: #667eea;
            --purple-2: #764ba2;
            /* Colors for top navbar */
            --primary: #0a0e27;           /* dark blue */
            --bg-dark: #0f172a;            /* dark background */
            --border: rgba(212, 175, 55, 0.2); /* subtle gold border */
            --primary-gold: #d4af37;       /* gold accent if needed */
        }
        body {
            font-family: 'Tajawal', sans-serif;
            background-color: #f8fafc;
            margin: 0;
            padding: 0;
            direction: rtl;
        }
        .main-content {
            transition: all 0.3s ease;
            min-height: 100vh;
            padding: 16px;
        }
        @media (max-width: 992px) {
            .main-content {
                margin-right: 0;
            }
        }
        /* فتح القوائم المنسدلة عند المرور بالماوس */
        @media (min-width: 992px){
            .navbar .dropdown:hover .dropdown-menu {
                display: block;
                margin-top: 0;
            }
        }
        /* زر فتح الشريط الجانبي للشاشات الصغيرة */
        .sidebar-open-btn {
            position: fixed;
            top: 15px;
            right: 15px;
            z-index: 1001;
            background: var(--purple-1);
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .sidebar-open-btn:hover {
            background: var(--purple-2);
            transform: scale(1.05);
        }
        @media (min-width: 993px) {
            .sidebar-open-btn { display: none; }
        }
        
        /* إصلاح الملصقات (Badges) في جميع أنحاء المشروع */
        .badge {
            display: inline-block !important;
            padding: 0.35em 0.65em !important;
            font-size: 0.75em !important;
            font-weight: 700 !important;
            line-height: 1 !important;
            text-align: center !important;
            white-space: nowrap !important;
            vertical-align: baseline !important;
            border-radius: 0.375rem !important;
            min-width: 50px !important;
        }

        .badge.bg-info {
            background-color: #0dcaf0 !important;
            color: #000 !important;
        }

        .badge.bg-success {
            background-color: #198754 !important;
            color: #fff !important;
        }

        .badge.bg-secondary {
            background-color: #6c757d !important;
            color: #fff !important;
        }

        .badge.bg-warning {
            background-color: #ffc107 !important;
            color: #000 !important;
        }

        .badge.bg-danger {
            background-color: #dc3545 !important;
            color: #fff !important;
        }

        .badge.bg-primary {
            background-color: #0d6efd !important;
            color: #fff !important;
        }

        .badge.badge-default {
            background-color: rgba(16,185,129,.15) !important;
            color: #10b981 !important;
            border: 1px solid rgba(16,185,129,.3) !important;
        }
    </style>
</head>
<body>
    <!-- شريط علوي بدل الشريط الجانبي -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(90deg, var(--primary) 0%, var(--bg-dark) 100%); border-bottom:1px solid var(--border);">
        <div class="container-fluid">
            <a class="navbar-brand text-warning" href="{{ route('dashboard') }}">
                <i class="fas fa-gem me-1"></i> محل الذهب
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav" aria-controls="topNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse w-100 align-items-center justify-content-between" id="topNav">
                <ul class="navbar-nav mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link text-light {{ request()->is('dashboard')?'active':'' }}" href="{{ route('dashboard') }}">
                            <i class="fas fa-tachometer-alt me-1"></i> لوحة التحكم
                        </a>
                    </li>

                    @canany(['Create_Sale_Invoice','Create_Purchase_Invoice','Access_Transactions'])
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-light {{ request()->is('transactions*')?'active':'' }}" href="{{ route('transactions.index') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-store me-1"></i> المبيعات
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end text-end">
                            <li><a class="dropdown-item" href="{{ route('transactions.index') }}"><i class="fas fa-list ms-1"></i>قائمة المعاملات</a></li>
                            @can('Create_Sale_Invoice')
                            <li><a class="dropdown-item" href="{{ route('transactions.create.sale') }}"><i class="fas fa-file-invoice-dollar ms-1"></i>فاتورة بيع جديدة</a></li>
                            @endcan
                            @can('Create_Purchase_Invoice')
                            <li><a class="dropdown-item" href="{{ route('transactions.create.purchase') }}"><i class="fas fa-file-invoice ms-1"></i>فاتورة شراء جديدة</a></li>
                            @endcan
                        </ul>
                    </li>
                    @endcanany

                    @canany(['Receive_Payments','Payments_Create','Payments_Delete'])
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-light {{ request()->is('payments*')?'active':'' }}" href="{{ route('payments.index') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-money-bill-wave me-1"></i> المدفوعات
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end text-end">
                            <li><a class="dropdown-item" href="{{ route('payments.index') }}"><i class="fas fa-list ms-1"></i>سجل الدفعات</a></li>
                            <li><a class="dropdown-item" href="{{ route('payments.receipt.create') }}"><i class="fas fa-hand-holding-usd ms-1"></i>سند قبض</a></li>
                            <li><a class="dropdown-item" href="{{ route('payments.disbursement.create') }}"><i class="fas fa-donate ms-1"></i>سند صرف</a></li>
                            <li><a class="dropdown-item" href="{{ route('payments.transfer.create') }}"><i class="fas fa-exchange-alt ms-1"></i>تحويل</a></li>
                        </ul>
                    </li>
                    @endcanany

                    @canany(['Manage_Products','Inventory_Create','Inventory_Edit','Inventory_Delete'])
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-light {{ request()->is('inventory*')?'active':'' }}" href="{{ route('inventory.index') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-ring me-1"></i> المخزون
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end text-end">
                            <li><a class="dropdown-item" href="{{ route('inventory.index') }}"><i class="fas fa-list ms-1"></i>قائمة المنتجات</a></li>
                            <li><a class="dropdown-item" href="{{ route('inventory.create') }}"><i class="fas fa-plus-circle ms-1"></i>إضافة منتج</a></li>
                        </ul>
                    </li>
                    @endcanany

                    @can('Manage_Accounts')
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-light {{ request()->is('accounts*')?'active':'' }}" href="{{ route('accounts.index') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-wallet me-1"></i> الحسابات
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end text-end">
                            <li><a class="dropdown-item" href="{{ route('accounts.index') }}"><i class="fas fa-list ms-1"></i>قائمة الحسابات</a></li>
                            <li><a class="dropdown-item" href="{{ route('accounts.create') }}"><i class="fas fa-user-plus ms-1"></i>إنشاء حساب</a></li>
                        </ul>
                    </li>
                    @endcan

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-light {{ request()->is('reports*')?'active':'' }}" href="{{ route('reports.index') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-chart-line me-1"></i> التقارير
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end text-end">
                            <li><a class="dropdown-item" href="{{ route('reports.index') }}"><i class="fas fa-eye ms-1"></i>نظرة عامة</a></li>
                            <li><a class="dropdown-item" href="{{ route('reports.sales') }}"><i class="fas fa-cash-register ms-1"></i>تقارير المبيعات</a></li>
                            <li><a class="dropdown-item" href="{{ route('reports.inventory') }}"><i class="fas fa-warehouse ms-1"></i>تقارير المخزون</a></li>
                        </ul>
                    </li>

                    @can('Manage_Settings')
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-light {{ request()->is('settings*')?'active':'' }}" href="{{ route('settings') }}" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-cog me-1"></i> الإعدادات
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end text-end">
                            <li><a class="dropdown-item" href="{{ route('settings') }}"><i class="fas fa-tools ms-1"></i>الإعدادات العامة</a></li>
                            <li><a class="dropdown-item" href="{{ route('settings.users') }}"><i class="fas fa-users ms-1"></i>المستخدمون</a></li>
                            <li><a class="dropdown-item" href="{{ route('settings.roles.index') }}"><i class="fas fa-user-shield ms-1"></i>المجموعات والصلاحيات</a></li>
                            <li><a class="dropdown-item" href="{{ route('settings.currencies.index') }}"><i class="fas fa-coins ms-1"></i>العملات</a></li>
                            <li><a class="dropdown-item" href="{{ route('settings.categories.index') }}"><i class="fas fa-tags ms-1"></i>التصنيفات</a></li>
                        </ul>
                    </li>
                    @endcan


                </ul>

                <div class="d-flex align-items-center gap-3">

                    
                    <span class="text-light small"><i class="fas fa-user me-1"></i>{{ optional(Auth::user())->name }}</span>
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form-top').submit();"><i class="fas fa-sign-out-alt"></i></a>
                    <form id="logout-form-top" action="{{ route('logout') }}" method="POST" style="display:none;">@csrf</form>
                </div>
            </div>
        </div>
    </nav>

    <!-- المحتوى الرئيسي -->
    <div class="main-content" style="margin-right:0;">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-1"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @yield('content')
    </div>
    
    <!-- إضافة Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    
    @stack('scripts')
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // فتح الشريط الجانبي للشاشات الصغيرة
            const sidebarOpenBtn = document.getElementById('sidebarOpenBtn');
            const sidebarContainer = document.querySelector('.sidebar-container');
            
            if (sidebarOpenBtn && sidebarContainer) {
                sidebarOpenBtn.addEventListener('click', function() {
                    sidebarContainer.classList.add('active');
                });
            }
            
            // إغلاق الشريط الجانبي عند النقر خارجه
            document.addEventListener('click', function(event) {
                if (window.innerWidth <= 992) {
                    if (!sidebarContainer.contains(event.target) && 
                        !sidebarOpenBtn.contains(event.target) && 
                        sidebarContainer.classList.contains('active')) {
                        sidebarContainer.classList.remove('active');
                    }
                }
            });
        });
    </script>
</body>
</html>