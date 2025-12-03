<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'نظام إدارة محل الذهب')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- إضافة Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous">

    <!-- jQuery (مطلوب مؤقتًا لدعم سكربت مودال المبيعات الحالي) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>

    <!-- إضافة Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">

    <!-- إضافة خطوط عربية -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- نظام التصميم الموحد -->
    <link rel="stylesheet" href="{{ asset('css/design-system.css') }}">

    <!-- نظام التنبيهات الموحد -->
    <link rel="stylesheet" href="{{ asset('css/unified-notifications.css') }}">
    <script src="{{ asset('js/unified-notifications.js') }}" defer></script>

    <!-- تكوين JavaScript العام -->
    @include('layouts.app-config')

    @stack('head')
    
    <style>
        :root {
            --sidebar-width: 280px;
            --purple-1: #667eea;
            --purple-2: #764ba2;
            /* Colors for top navbar */
            --primary: #041F28;           /* dark blue */
            --bg-dark: #041F28;            /* dark background */
            --border: rgba(212, 175, 55, 0.2); /* subtle gold border */
            --primary-gold: #d4af37;       /* gold accent if needed */
            --gold-1: #f7e6a6;             /* gradient gold set */
            --gold-2: #e6d28a;
            --gold-3: #d4af37;
            --glass-bg: rgba(4, 31, 40, .55); /* glassy bluish */
            --glass-border: rgba(212, 175, 55, .18);
            --glass-blur: 10px;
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

        /* زر طي/توسيع خارجي دائم على سطح المكتب */
        .sidebar-collapse-fab {
            position: fixed;
            top: 50%;
            right: calc(var(--sidebar-width) - 12px);
            transform: translateY(-50%);
            z-index: 1002;
            width: 28px; height: 56px;
            border-radius: 14px 0 0 14px;
            background: #ffffff;
            color: #041F28;
            border: 1px solid rgba(0,0,0,.1);
            box-shadow: 0 6px 18px rgba(0,0,0,.15);
            display: none; /* ظاهر فقط على سطح المكتب */
            align-items: center; justify-content: center;
            cursor: pointer; transition: all .2s ease;
        }
        .sidebar-collapse-fab:hover { box-shadow: 0 8px 22px rgba(0,0,0,.2); }
        .sidebar-collapse-fab i { font-size: 16px; }
        @media (min-width: 993px) { .sidebar-collapse-fab { display: inline-flex; } }
        /* عندما يكون الشريط مطويًا نقل الزر للحد الأيمن */
        .sidebar-collapsed .sidebar-collapse-fab { right: 60px; }
        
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

        /* عناوين فرعية في القائمة الجانبية */
        .submenu-header {
            padding: 8px 16px !important;
            font-size: 0.75rem !important;
            font-weight: 600 !important;
            color: #6c757d !important;
            text-transform: uppercase !important;
            letter-spacing: 0.5px !important;
            margin-top: 8px !important;
            border-bottom: 1px solid #e9ecef !important;
            background: transparent !important;
        }
        
        .submenu-header:first-child {
            margin-top: 0 !important;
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
        /* شريط علوي فاخر */
        .navbar-luxe{
            position: sticky; top:0; z-index:1000;
            background: #041F28; /* لون ثابت كما طلبت */
            -webkit-backdrop-filter: blur(var(--glass-blur));
            backdrop-filter: blur(var(--glass-blur));
            border-bottom: 1px solid var(--glass-border);
            box-shadow: 0 10px 28px rgba(0,0,0,.25);
        }
        .navbar-luxe .navbar-brand{
            font-weight:800; letter-spacing:.3px;
            background: linear-gradient(135deg, var(--gold-1), var(--gold-2) 40%, var(--gold-3) 85%);
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .navbar-luxe .navbar-brand img{ filter: drop-shadow(0 4px 10px rgba(0,0,0,.35)); }
        .navbar-luxe .navbar-nav .nav-link{
            color:#e9edf2 !important; font-weight:700; padding: .6rem 1rem; position:relative;
        }
        .navbar-luxe .navbar-nav .nav-link::after{
            content:""; position:absolute; right:1rem; left:1rem; bottom:4px; height:2px;
            background: linear-gradient(90deg, transparent, var(--gold-2), transparent);
            transform: scaleX(0); transform-origin: center; transition: transform .25s ease;
        }
        .navbar-luxe .navbar-nav .nav-link:hover::after{ transform: scaleX(1); }
        .navbar-luxe .navbar-nav .nav-link.active{
            color:#ffe9a6 !important;
        }
        .navbar-luxe .navbar-nav .nav-link.active::after{ transform: scaleX(1); height:3px; background: linear-gradient(90deg, transparent, var(--gold-1), var(--gold-3), transparent); }
        .navbar-luxe .dropdown-menu{
            background: rgba(4,31,40,.95); border:1px solid var(--glass-border); border-radius:.75rem;
            box-shadow: 0 16px 32px rgba(0,0,0,.35);
        }
        .navbar-luxe .dropdown-item{ color:#e9edf2; font-weight:600; }
        .navbar-luxe .dropdown-item:hover{ background: rgba(212,175,55,.12); color:#ffe9a6; }

        /* Fix sidebar header styling conflicts */
        .sidebar-container .sidebar-header {
            background: rgba(0, 0, 0, 0.2) !important;
            background-color: rgba(0, 0, 0, 0.2) !important;
        }

        .sidebar-container .logo-text .main-text {
            color: #d4af37 !important;
        }

        .sidebar-container .logo-text .sub-text {
            color: rgba(212, 175, 55, 0.8) !important;
        }

        .sidebar-container .settings-icon-wrapper i {
            color: #d4af37 !important;
        }

        /* Force English numbers while keeping RTL layout */
        body {
            direction: rtl;
            text-align: right;
        }

        /* English numbers only - keep RTL direction for text */
        .number-english,
        input[type="number"],
        .amount,
        .currency,
        .price,
        .total,
        .balance,
        .stats-value,
        .voucher-number-display,
        .amount-input,
        .badge,
        .fw-bold .number,
        .text-success .number,
        .text-primary .number,
        .text-warning .number,
        .text-danger .number {
            font-family: 'Inter', 'Segoe UI', 'Arial', sans-serif !important;
            font-variant-numeric: lining-nums tabular-nums !important;
            unicode-bidi: embed;
        }

        /* Table cells with numbers - keep RTL but force English numerals */
        table td .fw-bold,
        table td .text-success,
        table td .badge,
        .stats-value,
        .amount-display,
        .price-display,
        .total-display,
        .balance-display {
            font-family: 'Inter', 'Segoe UI', 'Arial', sans-serif !important;
            font-variant-numeric: tabular-nums lining-nums !important;
            unicode-bidi: embed;
        }

        /* Input fields - numbers in English but RTL layout */
        input[type="number"],
        input[type="text"].number-input {
            font-family: 'Inter', 'Segoe UI', 'Arial', sans-serif !important;
            font-variant-numeric: lining-nums !important;
            unicode-bidi: embed;
        }
    </style>
</head>
<body>
    <!-- زر فتح الشريط الجانبي للشاشات الصغيرة -->
    <button id="sidebarOpenBtn" class="sidebar-open-btn" title="القائمة">
        <i class="fas fa-bars"></i>
    </button>

    <!-- الشريط الجانبي -->
    @include('includes.sidebar')

    <!-- زر طي/توسيع خارجي لسطح المكتب -->
    <button id="sidebarCollapseFab" class="sidebar-collapse-fab" title="طي/توسيع">
        <i class="fas fa-angle-double-right"></i>
    </button>

    <!-- المحتوى الرئيسي -->
    <div class="main-content" style="margin-right: var(--sidebar-width);">
        @yield('content')
    </div>

    <!-- حاوي التنبيهات الموحد -->
    <div id="toast-container" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;"></div>

    <!-- إضافة Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    
    @stack('scripts')
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // فتح الشريط الجانبي للشاشات الصغيرة
            const sidebarOpenBtn = document.getElementById('sidebarOpenBtn');
            const sidebarContainer = document.querySelector('.sidebar-container');
            const fab = document.getElementById('sidebarCollapseFab');
            const main = document.querySelector('.main-content');
            
            if (sidebarOpenBtn && sidebarContainer) {
                sidebarOpenBtn.addEventListener('click', function() {
                    sidebarContainer.classList.add('active');
                });
            }

            // زر الطي/التوسيع الخارجي لسطح المكتب
            if (fab && sidebarContainer) {
                fab.addEventListener('click', function(){
                    sidebarContainer.classList.toggle('collapsed');
                    document.body.classList.toggle('sidebar-collapsed');
                    // تحريك المحتوى + تبديل الأيقونة
                    if (sidebarContainer.classList.contains('collapsed')) {
                        main.style.marginRight = '72px';
                        fab.innerHTML = '<i class="fas fa-angle-double-left"></i>';
                    } else {
                        main.style.marginRight = 'var(--sidebar-width)';
                        fab.innerHTML = '<i class="fas fa-angle-double-right"></i>';
                    }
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

        // إعداد رسائل Laravel session للتنبيهات الموحدة
        window.laravelSession = {
            @if(session('success'))
                success: @json(session('success')),
            @endif
            @if(session('error'))
                error: @json(session('error')),
            @endif
            @if(session('warning'))
                warning: @json(session('warning')),
            @endif
            @if(session('info'))
                info: @json(session('info')),
            @endif
        };
    </script>
</body>
</html>