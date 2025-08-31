<!-- resources/views/includes/sidebar.blade.php -->
<div class="sidebar-container">
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo-container">
                <div class="logo">
                    <i class="fas fa-gem"></i>
                </div>
                <div class="logo-text">
                    <span class="main-text">نظام إدارة</span>
                    <span class="sub-text">محل الذهب</span>
                </div>
            </div>
            <button class="sidebar-toggle d-lg-none">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <div class="sidebar-menu">
            <ul class="menu-list">
                <li class="menu-item {{ request()->is('dashboard') ? 'active' : '' }}">
                    <a href="{{ route('dashboard') }}">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>لوحة التحكم</span>
                    </a>
                </li>
                @php
                    $isSales     = request()->is('transactions*');
                    $isPayments  = request()->is('payments*');
                    $isInventory = request()->is('inventory*');
                    $isAccounts  = request()->is('accounts*');
                    $isReports   = request()->is('reports*');
                    $isSettings  = request()->is('settings*');
                @endphp
                @canany(['Create_Sale_Invoice','Create_Purchase_Invoice','Access_Transactions'])
                <li class="menu-item menu-group {{ $isSales ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <i class="fas fa-store"></i>
                        <span>المبيعات</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isSales ? 'max-height:500px' : '' }}">
                        <li class="{{ request()->routeIs('transactions.index') ? 'active' : '' }}">
                            <a href="{{ route('transactions.index') }}">
                                <i class="fas fa-list"></i>
                                <span>قائمة المعاملات</span>
                            </a>
                        </li>
                        @can('Create_Sale_Invoice')
                        <li class="{{ request()->routeIs('transactions.create.sale') ? 'active' : '' }}">
                            <a href="{{ route('transactions.create.sale') }}">
                                <i class="fas fa-file-invoice-dollar"></i>
                                <span>فاتورة بيع جديدة</span>
                            </a>
                        </li>
                        @endcan
                        @can('Create_Purchase_Invoice')
                        <li class="{{ request()->routeIs('transactions.create.purchase') ? 'active' : '' }}">
                            <a href="{{ route('transactions.create.purchase') }}">
                                <i class="fas fa-file-invoice"></i>
                                <span>فاتورة شراء جديدة</span>
                            </a>
                        </li>
                        @endcan
                    </ul>
                </li>
                @endcanany
                @canany(['Receive_Payments','Payments_Create','Payments_Delete'])
                <li class="menu-item menu-group {{ $isPayments ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>المدفوعات</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isPayments ? 'max-height:500px' : '' }}">
                        <li class="{{ request()->routeIs('payments.index') ? 'active' : '' }}">
                            <a href="{{ route('payments.index') }}">
                                <i class="fas fa-list"></i>
                                <span>سجل الدفعات</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('payments.receipt.create') ? 'active' : '' }}">
                            <a href="{{ route('payments.receipt.create') }}">
                                <i class="fas fa-hand-holding-usd"></i>
                                <span>سند قبض</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('payments.disbursement.create') ? 'active' : '' }}">
                            <a href="{{ route('payments.disbursement.create') }}">
                                <i class="fas fa-donate"></i>
                                <span>سند صرف</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('payments.transfer.create') ? 'active' : '' }}">
                            <a href="{{ route('payments.transfer.create') }}">
                                <i class="fas fa-exchange-alt"></i>
                                <span>تحويل</span>
                            </a>
                        </li>
                    </ul>
                </li>
                @endcanany
                @canany(['Manage_Products','Inventory_Create','Inventory_Edit','Inventory_Delete'])
                <li class="menu-item menu-group {{ $isInventory ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <i class="fas fa-ring"></i>
                        <span>المخزون</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isInventory ? 'max-height:400px' : '' }}">
                        <li class="{{ request()->routeIs('inventory.index') ? 'active' : '' }}">
                            <a href="{{ route('inventory.index') }}">
                                <i class="fas fa-list"></i>
                                <span>قائمة المنتجات</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('inventory.create') ? 'active' : '' }}">
                            <a href="{{ route('inventory.create') }}">
                                <i class="fas fa-plus-circle"></i>
                                <span>إضافة منتج</span>
                            </a>
                        </li>
                    </ul>
                </li>
                @endcanany
                @canany(['Manage_Accounts','Accounts_Create','Accounts_Edit','Accounts_Delete'])
                <li class="menu-item menu-group {{ $isAccounts ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <i class="fas fa-wallet"></i>
                        <span>الحسابات</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isAccounts ? 'max-height:400px' : '' }}">
                        <li class="{{ request()->routeIs('accounts.index') ? 'active' : '' }}">
                            <a href="{{ route('accounts.index') }}">
                                <i class="fas fa-list"></i>
                                <span>قائمة الحسابات</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('accounts.create') ? 'active' : '' }}">
                            <a href="{{ route('accounts.create') }}">
                                <i class="fas fa-user-plus"></i>
                                <span>إنشاء حساب</span>
                            </a>
                        </li>
                    </ul>
                </li>
                @endcanany
                @can('View_Financial_Reports')
                <li class="menu-item menu-group {{ $isReports ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <i class="fas fa-chart-line"></i>
                        <span>التقارير</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isReports ? 'max-height:500px' : '' }}">
                        <li class="{{ request()->routeIs('reports.index') ? 'active' : '' }}">
                            <a href="{{ route('reports.index') }}">
                                <i class="fas fa-eye"></i>
                                <span>نظرة عامة</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('reports.sales') ? 'active' : '' }}">
                            <a href="{{ route('reports.sales') }}">
                                <i class="fas fa-cash-register"></i>
                                <span>تقارير المبيعات</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('reports.inventory') ? 'active' : '' }}">
                            <a href="{{ route('reports.inventory') }}">
                                <i class="fas fa-warehouse"></i>
                                <span>تقارير المخزون</span>
                            </a>
                        </li>
                    </ul>
                </li>
                @endcan
                @can('Manage_Settings')
                <li class="menu-item menu-group {{ $isSettings ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <i class="fas fa-cog"></i>
                        <span>الإعدادات</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isSettings ? 'max-height:600px' : '' }}">
                        <li class="{{ request()->routeIs('settings') ? 'active' : '' }}">
                            <a href="{{ route('settings') }}">
                                <i class="fas fa-tools"></i>
                                <span>الإعدادات العامة</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('settings.users') ? 'active' : '' }}">
                            <a href="{{ route('settings.users') }}">
                                <i class="fas fa-users"></i>
                                <span>المستخدمون</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('settings.roles.index') ? 'active' : '' }}">
                            <a href="{{ route('settings.roles.index') }}">
                                <i class="fas fa-user-shield"></i>
                                <span>المجموعات والصلاحيات</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('settings.currencies.index') ? 'active' : '' }}">
                            <a href="{{ route('settings.currencies.index') }}">
                                <i class="fas fa-coins"></i>
                                <span>العملات</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('settings.categories.index') ? 'active' : '' }}">
                            <a href="{{ route('settings.categories.index') }}">
                                <i class="fas fa-tags"></i>
                                <span>التصنيفات</span>
                            </a>
                        </li>
                    </ul>
                </li>
                @endcan
            </ul>
        </div>
        
        <div class="sidebar-footer">
            <div class="user-profile">
                <div class="user-avatar">
                    <img src="{{ Auth::user()->avatar ?? asset('images/default-avatar.png') }}" alt="User Avatar">
                </div>
                <div class="user-info">
                    <div class="user-name">{{ Auth::user()->name }}</div>
                    <div class="user-role">{{ Auth::user()->role ?? 'مستخدم' }}</div>
                </div>
            </div>
            <div class="logout-section">
                <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>تسجيل الخروج</span>
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                    @csrf
                </form>
            </div>
        </div>
    </div>
</div>
<style>
    /* ألوان فاخرة تناسب محل الذهب */
    :root {
        --primary: #0a0e27;           /* أزرق داكن فاخر */
        --primary-gold: #d4af37;       /* ذهبي فاتح */
        --secondary-gold: #b8941f;     /* ذهبي غامق */
        --accent: #e5c873;             /* ذهبي باهت */
        --text-primary: #f8f9fa;       /* نص أبيض */
        --text-secondary: #c9cdd6;     /* نص رمادي فاتح */
        --bg-dark: #0f172a;            /* خلفية داكنة */
        --bg-card: #1e293b;            /* خلفية البطاقات */
        --bg-hover: #1a2332;           /* خلفية عند التمرير */
        --border: rgba(212, 175, 55, 0.2); /* حدود ذهبية شفافة */
        --sidebar-width: 260px;
    }
    
    /* الشريط الجانبي */
    .sidebar-container {
        position: fixed;
        top: 0;
        right: 0;
        height: 100vh;
        width: var(--sidebar-width);
        z-index: 1000;
        transition: all 0.3s ease;
        pointer-events: auto;
        background: linear-gradient(180deg, var(--primary) 0%, var(--bg-dark) 100%);
    }
    
    .sidebar {
        height: 100%;
        width: 100%;
        background: linear-gradient(180deg, var(--primary) 0%, var(--bg-dark) 100%);
        color: var(--text-primary);
        display: flex;
        flex-direction: column;
        box-shadow: -4px 0 20px rgba(0,0,0,0.4);
        overflow-y: auto;
        overflow-x: hidden;
        border-left: 1px solid var(--border);
    }
    
    /* رأس الشريط الجانبي */
    .sidebar-header {
        padding: 20px;
        border-bottom: 1px solid var(--border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: rgba(10, 14, 39, 0.6);
        backdrop-filter: blur(10px);
    }
    
    .logo-container {
        display: flex;
        align-items: center;
    }
    
    .logo {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, var(--primary-gold), var(--secondary-gold));
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-left: 15px;
        font-size: 18px;
        color: var(--primary);
        box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
        border: 1px solid var(--accent);
    }
    
    .logo-text { 
        display: flex; 
        flex-direction: column; 
    }
    
    .logo-text .main-text { 
        font-weight: 700; 
        font-size: 18px; 
        line-height: 1.2;
        color: var(--text-primary);
        text-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    
    .logo-text .sub-text { 
        font-size: 13px; 
        color: var(--primary-gold);
        font-weight: 500;
    }
    
    .sidebar-toggle {
        background: rgba(255,255,255,0.1); 
        border: 1px solid var(--border); 
        color: var(--text-primary); 
        font-size: 14px; 
        cursor: pointer; 
        padding: 8px 10px; 
        border-radius: 8px; 
        transition: all 0.2s ease;
        backdrop-filter: blur(5px);
    }
    
    .sidebar-toggle:hover { 
        background: rgba(212, 175, 55, 0.2); 
        color: var(--primary-gold);
        border-color: var(--primary-gold);
    }
    
    /* قائمة الشريط الجانبي */
    .menu-list { 
        list-style: none; 
        margin: 0; 
        padding: 20px 0;
        flex: 1;
    }
    
    .menu-item { 
        position: relative;
        margin: 5px 15px;
        border-radius: 8px;
        overflow: hidden;
    }
    
    .menu-item > a, 
    .menu-group > a.group-toggle {
        display: flex;
        align-items: center;
        padding: 12px 15px;
        color: var(--text-primary);
        text-decoration: none;
        transition: all 0.3s ease;
        position: relative;
        border-radius: 8px;
        background: rgba(255,255,255,0.05);
        border: 1px solid rgba(255,255,255,0.05);
        overflow: hidden;
    }
    
    .menu-item > a::before,
    .menu-group > a.group-toggle::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 0;
        height: 100%;
        background: linear-gradient(90deg, rgba(212, 175, 55, 0.1), rgba(212, 175, 55, 0.3));
        transition: width 0.3s ease;
        z-index: 0;
    }
    
    .menu-item:hover > a::before,
    .menu-group:hover > a.group-toggle::before {
        width: 100%;
    }
    
    .menu-item:hover > a,
    .menu-group:hover > a.group-toggle {
        color: var(--primary-gold);
        background: rgba(255,255,255,0.08);
        border-color: rgba(212, 175, 55, 0.3);
        transform: translateX(-5px);
    }
    
    .menu-item.active > a { 
        background: rgba(212, 175, 55, 0.15); 
        color: var(--primary-gold);
        font-weight: 600;
        border: 1px solid var(--primary-gold);
        box-shadow: 0 0 15px rgba(212, 175, 55, 0.2);
    }
    
    .menu-item.active > a::before {
        width: 5px;
        background: var(--primary-gold);
    }
    
    .menu-item i { 
        margin-left: 15px; 
        font-size: 18px; 
        width: 20px; 
        text-align: center;
        transition: all 0.3s ease;
        position: relative;
        z-index: 1;
    }
    
    .menu-item:hover i,
    .menu-item.active i {
        color: var(--primary-gold);
        transform: scale(1.1);
    }
    
    .menu-item span { 
        font-weight: 500;
        font-size: 14px;
        position: relative;
        z-index: 1;
    }
    
    .menu-group .chev {
        margin-right: auto;
        transition: transform 0.3s ease;
        color: var(--text-secondary);
    }
    
    .menu-group.open .chev { 
        transform: rotate(180deg); 
        color: var(--primary-gold);
    }
    
    .submenu {
        list-style: none;
        margin: 8px 10px 15px 10px;
        padding: 8px 8px 8px 5px;
        border-right: 2px solid var(--border);
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.3s ease;
        border-radius: 0 8px 8px 0;
    }
    
    .submenu li {
        margin: 5px 0;
        border-radius: 6px;
        overflow: hidden;
    }
    
    .submenu li a {
        display: flex;
        align-items: center;
        padding: 10px 12px;
        color: var(--text-secondary);
        text-decoration: none;
        border-radius: 6px;
        background: rgba(255,255,255,0.03);
        border: 1px solid rgba(255,255,255,0.05);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    
    .submenu li a::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 0;
        height: 100%;
        background: rgba(212, 175, 55, 0.1);
        transition: width 0.3s ease;
        z-index: 0;
    }
    
    .submenu li:hover a::before {
        width: 100%;
    }
    
    .submenu li:hover a {
        color: var(--primary-gold);
        background: rgba(255,255,255,0.08);
        border-color: rgba(212, 175, 55, 0.2);
        transform: translateX(-3px);
    }
    
    .submenu li.active > a {
        background: rgba(212, 175, 55, 0.15);
        border-color: var(--primary-gold);
        color: var(--primary-gold);
        font-weight: 500;
        box-shadow: 0 0 10px rgba(212, 175, 55, 0.15);
    }
    
    .submenu li i {
        margin-left: 10px;
        font-size: 16px;
    }
    
    /* تذييل الشريط الجانبي */
    .sidebar-footer { 
        padding: 20px;
        border-top: 1px solid var(--border);
        background: rgba(10, 14, 39, 0.4);
        backdrop-filter: blur(10px);
        margin-top: auto;
    }
    
    .user-profile { 
        display: flex; 
        align-items: center;
        padding: 15px;
        border-radius: 12px;
        background: rgba(255,255,255,0.05);
        transition: all 0.3s ease;
        margin-bottom: 15px;
        border: 1px solid var(--border);
    }
    
    .user-profile:hover {
        background: rgba(212, 175, 55, 0.1);
        border-color: var(--primary-gold);
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(212, 175, 55, 0.2);
    }
    
    .user-avatar { 
        width: 50px; 
        height: 50px; 
        border-radius: 50%; 
        overflow: hidden; 
        margin-left: 15px; 
        border: 2px solid var(--primary-gold);
        box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
        flex-shrink: 0;
    }
    
    .user-avatar img { 
        width: 100%; 
        height: 100%; 
        object-fit: cover;
    }
    
    .user-info { 
        flex: 1; 
        min-width: 0;
    }
    
    .user-name { 
        font-weight: 600; 
        font-size: 16px; 
        line-height: 1.2;
        color: var(--text-primary);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .user-role { 
        font-size: 13px; 
        color: var(--primary-gold);
        margin-top: 3px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    /* زر تسجيل الخروج */
    .logout-section {
        display: flex;
        justify-content: center;
    }
    
    .logout-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        padding: 12px 15px;
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.8), rgba(220, 38, 38, 0.8));
        color: white;
        text-decoration: none;
        border-radius: 10px;
        font-weight: 600;
        font-size: 14px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
        border: 1px solid rgba(239, 68, 68, 0.4);
        backdrop-filter: blur(5px);
    }
    
    .logout-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(239, 68, 68, 0.4);
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.9), rgba(220, 38, 38, 0.9));
    }
    
    .logout-btn:active {
        transform: translateY(-1px);
    }
    
    .logout-btn i {
        margin-left: 10px;
        font-size: 16px;
    }
    
    /* للشاشات الصغيرة */
    @media (max-width: 992px) {
        .sidebar-container { 
            width: 0; 
            overflow: hidden; 
        }
        
        .sidebar-container.active { 
            width: var(--sidebar-width); 
        }
    }
    
    /* تحسين التمرير */
    .sidebar::-webkit-scrollbar {
        width: 6px;
    }
    
    .sidebar::-webkit-scrollbar-track {
        background: rgba(212, 175, 55, 0.05);
        border-radius: 3px;
    }
    
    .sidebar::-webkit-scrollbar-thumb {
        background: var(--primary-gold);
        border-radius: 3px;
    }
    
    .sidebar::-webkit-scrollbar-thumb:hover {
        background: var(--secondary-gold);
    }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // تبديل الشريط الجانبي للشاشات الصغيرة
        const sidebarToggle = document.querySelector('.sidebar-toggle');
        const sidebarContainer = document.querySelector('.sidebar-container');
        
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                sidebarContainer.classList.toggle('active');
            });
        }
        
        // إغلاق الشريط الجانبي عند النقر على رابط
        const menuLinks = document.querySelectorAll('.menu-item a');
        menuLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 992) {
                    sidebarContainer.classList.remove('active');
                }
            });
        });
        
        // إغلاق الشريط الجانبي عند النقر خارجها
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 992) {
                if (!sidebarContainer.contains(event.target) && 
                    !sidebarToggle.contains(event.target) && 
                    sidebarContainer.classList.contains('active')) {
                    sidebarContainer.classList.remove('active');
                }
            }
        });
        
        // توسيع/طي مجموعات القوائم
        document.querySelectorAll('.menu-group > a.group-toggle').forEach(function(toggle) {
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                const parent = this.closest('.menu-group');
                const submenu = parent.querySelector('.submenu');
                const isOpen = parent.classList.contains('open');
                
                if (isOpen) {
                    submenu.style.maxHeight = '0px';
                    parent.classList.remove('open');
                } else {
                    // أغلق أي مجموعة مفتوحة أخرى (اختياري)
                    document.querySelectorAll('.menu-group.open').forEach(function(openItem){
                        openItem.classList.remove('open');
                        const sm = openItem.querySelector('.submenu');
                        if (sm) sm.style.maxHeight = '0px';
                    });
                    
                    parent.classList.add('open');
                    submenu.style.maxHeight = submenu.scrollHeight + 'px';
                }
            });
        });
        
        // عند التحميل: اضبط ارتفاع القوائم المفتوحة عبر السيرفر
        document.querySelectorAll('.menu-group.open .submenu').forEach(function(sm){
            sm.style.maxHeight = sm.scrollHeight + 'px';
        });
    });
</script>