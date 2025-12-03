<!-- resources/views/includes/sidebar.blade.php -->
<div class="sidebar-container">
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo-container">
                <div class="settings-icon-wrapper">
                    <i class="fas fa-gem"></i>
                </div>
                <div class="logo-text">
                    <span class="main-text">نظام إدارة</span>
                    <span class="sub-text">محل الذهب</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <!-- زر إغلاق على الجوال -->
                <button class="sidebar-toggle d-lg-none" title="إغلاق">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        
        <div class="sidebar-menu">
            <ul class="menu-list">
                <li class="menu-item {{ request()->is('dashboard') ? 'active' : '' }}">
                    <a href="{{ route('dashboard') }}">
                        <div class="menu-icon-wrapper">
                            <i class="fas fa-tachometer-alt"></i>
                        </div>
                        <span>لوحة التحكم</span>
                    </a>
                </li>
                
                @php
                    $isPurchases = request()->is('purchases*');
                    $isSales = request()->is('sales*');
                    $isPayments  = request()->is('payments*') || request()->is('receipt-vouchers*') || request()->is('payment-vouchers*');
                    $isInventory = request()->is('inventory*');
                    $isAccounting = request()->is('coa*') || request()->is('accounts*') || request()->is('journal*');
                    $isReports   = request()->is('reports*');
                    $isGoldPredictions = request()->is('gold-predictions*');

                    $isSettings  = request()->is('settings*');
                @endphp
                
                @can('Create_Purchase_Invoice')
                <li class="menu-item menu-group {{ $isPurchases ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <div class="menu-icon-wrapper">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <span>المشتريات</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isPurchases ? 'max-height:300px' : '' }}">
                        <li class="{{ request()->routeIs('purchases.index') ? 'active' : '' }}">
                            <a href="{{ route('purchases.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-file-invoice-dollar"></i>
                                </div>
                                <span>فواتير الشراء</span>
                            </a>
                        </li>
                    </ul>
                </li>
                @endcan
                @can('Create_Sale_Invoice')
                <li class="menu-item menu-group {{ $isSales ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <div class="menu-icon-wrapper">
                            <i class="fas fa-cash-register"></i>
                        </div>
                        <span>المبيعات</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isSales ? 'max-height:300px' : '' }}">
                        <li class="{{ request()->routeIs('sales.index') ? 'active' : '' }}">
                            <a href="{{ route('sales.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-file-invoice"></i>
                                </div>
                                <span>فواتير المبيعات</span>
                            </a>
                        </li>
                    </ul>
                </li>
                @endcan

                <!-- السندات تم نقلها إلى قسم المدفوعات -->



                @can('Payments_Create')
                <li class="menu-item menu-group {{ $isPayments ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <div class="menu-icon-wrapper">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <span>إدارة المدفوعات</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isPayments ? 'max-height:400px' : '' }}">
                        <li class="{{ request()->routeIs('payments.index') ? 'active' : '' }}">
                            <a href="{{ route('payments.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-list"></i>
                                </div>
                                <span>جميع المدفوعات</span>
                            </a>
                        </li>
                        <!-- <li class="{{ request()->routeIs('payments.create') ? 'active' : '' }}">
                            <a href="{{ route('payments.create') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-plus"></i>
                                </div>
                                <span>إضافة دفعة لفاتورة</span>
                            </a>
                        </li> -->
                        <li class="{{ request()->routeIs('receipt-vouchers.*') ? 'active' : '' }}">
                            <a href="{{ route('receipt-vouchers.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-hand-holding-usd"></i>
                                </div>
                                <span>سندات القبض</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('payment-vouchers.*') ? 'active' : '' }}">
                            <a href="{{ route('payment-vouchers.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-money-bill-alt"></i>
                                </div>
                                <span>سندات الصرف</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('transfer-vouchers.*') ? 'active' : '' }}">
                            <a href="{{ route('transfer-vouchers.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-exchange-alt"></i>
                                </div>
                                <span>تحويل بين الحسابات</span>
                            </a>
                        </li>

                    </ul>
                </li>
                @endcan


                
                @canany(['Manage_Products','Inventory_Create','Inventory_Edit','Inventory_Delete'])
                <li class="menu-item menu-group {{ $isInventory ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <div class="menu-icon-wrapper gold-bg">
                            <i class="fas fa-ring"></i>
                        </div>
                        <span>المخزون</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isInventory ? 'max-height:400px' : '' }}">
                        <li class="{{ request()->routeIs('inventory.items.index') ? 'active' : '' }}">
                            <a href="{{ route('inventory.items.index') }}">
                                <div class="menu-icon-wrapper gold-bg">
                                    <i class="fas fa-list"></i>
                                </div>
                                <span>قائمة المخزون</span>
                            </a>
                        </li>
                        
                    </ul>
                </li>
                @endcanany
                @canany(['Manage_Accounts','Accounts_Create','Accounts_Edit','Accounts_Delete'])
                <li class="menu-item menu-group {{ $isAccounting ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <div class="menu-icon-wrapper">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <span>الحسابات العامة</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isAccounting ? 'max-height:500px' : '' }}">
                        @can('Manage_Accounts')
                        <li class="{{ request()->routeIs('coa.*') ? 'active' : '' }}">
                            <a href="{{ route('coa.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-sitemap"></i>
                                </div>
                                <span>دليل الحسابات</span>
                            </a>
                        </li>
                        @endcan
                        {{-- مؤقتاً معطلة بناءً على طلب العميل --}}
                        {{--
                        <li class="{{ request()->routeIs('accounts.index') ? 'active' : '' }}">
                            <a href="{{ route('accounts.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-address-book"></i>
                                </div>
                                <span>قائمة الحسابات</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('journal_entries.index') ? 'active' : '' }}">
                            <a href="{{ route('journal_entries.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-file-invoice"></i>
                                </div>
                                <span>القيود اليومية</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('journal_entries.create') ? 'active' : '' }}">
                            <a href="{{ route('journal_entries.create') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-plus-circle"></i>
                                </div>
                                <span>أضف قيد</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('coa.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-project-diagram"></i>
                                </div>
                                <span>مراكز التكلفة</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('coa.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-piggy-bank"></i>
                                </div>
                                <span>الأصول</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('coa.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-cog"></i>
                                </div>
                                <span>إعدادات الحسابات العامة</span>
                            </a>
                        </li>
                        --}}
                    </ul>
                </li>
                @endcanany



                @can('View_Financial_Reports')
                <li class="menu-item menu-group {{ $isReports ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <div class="menu-icon-wrapper">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <span>التقارير</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isReports ? 'max-height:600px' : '' }}">
                        <li class="{{ request()->routeIs('reports.index') ? 'active' : '' }}">
                            <a href="{{ route('reports.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-tachometer-alt"></i>
                                </div>
                                <span>لوحة التقارير</span>
                            </a>
                        </li>
                        <!-- <li class="submenu-header">تقارير المبيعات</li>
                        <li class="{{ request()->routeIs('reports.sales') ? 'active' : '' }}">
                            <a href="{{ route('reports.sales') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <span>تقرير المبيعات</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('reports.sales_by_product') ? 'active' : '' }}">
                            <a href="{{ route('reports.sales_by_product') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-boxes"></i>
                                </div>
                                <span>المبيعات حسب المنتج</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('reports.sales_by_customer') ? 'active' : '' }}">
                            <a href="{{ route('reports.sales_by_customer') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-users"></i>
                                </div>
                                <span>المبيعات حسب العميل</span>
                            </a>
                        </li> -->

                        <!-- <li class="submenu-header">تقارير المخزون</li>
                        <li class="{{ request()->routeIs('reports.inventory') ? 'active' : '' }}">
                            <a href="{{ route('reports.inventory') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-warehouse"></i>
                                </div>
                                <span>المخزون الحالي</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('reports.inventory_stock') ? 'active' : '' }}">
                            <a href="{{ route('reports.inventory_stock') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-cubes"></i>
                                </div>
                                <span>تقرير المخزون</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('reports.item_movement') ? 'active' : '' }}">
                            <a href="{{ route('reports.item_movement') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-exchange-alt"></i>
                                </div>
                                <span>حركة الأصناف</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('reports.inventory_movement') ? 'active' : '' }}">
                            <a href="{{ route('reports.inventory_movement') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-truck-moving"></i>
                                </div>
                                <span>حركة المخزون</span>
                            </a>
                        </li>
                        <li class="submenu-header">التقارير المالية</li>
                        <li class="{{ request()->routeIs('reports.profit_loss') ? 'active' : '' }}">
                            <a href="{{ route('reports.profit_loss') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-chart-pie"></i>
                                </div>
                                <span>الأرباح والخسائر</span>
                            </a>
                        </li>
                        @can('View_Sales_Profit')
                        <li class="{{ request()->routeIs('reports.sales_profit') ? 'active' : '' }}">
                            <a href="{{ route('reports.sales_profit') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <span>تقرير المبيعات والأرباح</span>
                            </a>
                        </li>
                        @endcan
                        <li class="{{ request()->routeIs('reports.income-statement') ? 'active' : '' }}">
                            <a href="{{ route('reports.income-statement') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-file-invoice"></i>
                                </div>
                                <span>قائمة الدخل</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('reports.trial_balance') ? 'active' : '' }}">
                            <a href="{{ route('reports.trial_balance') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-balance-scale"></i>
                                </div>
                                <span>ميزان المراجعة</span>
                            </a>
                        </li> -->
                        <li class="{{ request()->routeIs('reports.account_statement') ? 'active' : '' }}">
                            <a href="{{ route('reports.account_statement') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-file-invoice-dollar"></i>
                                </div>
                                <span>كشف حساب</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('reports.accounts_summary') ? 'active' : '' }}">
                            <a href="{{ route('reports.accounts_summary') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-list-alt"></i>
                                </div>
                                <span>ملخص الحسابات</span>
                            </a>
                        </li>
                    </ul>
                </li>
                @endcan

                <!-- Gold Price Predictions Section -->
                <!-- <li class="menu-item menu-group {{ $isGoldPredictions ? 'open active' : '' }}">
                    <a href="#" class="group-toggle">
                        <div class="menu-icon-wrapper">
                            <i class="fas fa-chart-area text-warning"></i>
                        </div>
                        <span>توقعات أسعار الذهب</span>
                        <i class="fas fa-chevron-down chev"></i>
                    </a>
                    <ul class="submenu" style="{{ $isGoldPredictions ? 'max-height:300px' : '' }}">
                        <li class="{{ request()->routeIs('gold-predictions.index') ? 'active' : '' }}">
                            <a href="{{ route('gold-predictions.index') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-crystal-ball"></i>
                                </div>
                                <span>التوقعات الحالية</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('gold-predictions.dashboard') ? 'active' : '' }}">
                            <a href="{{ route('gold-predictions.dashboard') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <span>لوحة المعلومات</span>
                            </a>
                        </li>
                        <li class="{{ request()->routeIs('gold-predictions.pricing-integration') ? 'active' : '' }}">
                            <a href="{{ route('gold-predictions.pricing-integration') }}">
                                <div class="menu-icon-wrapper">
                                    <i class="fas fa-link"></i>
                                </div>
                                <span>ربط التسعير</span>
                            </a>
                        </li>
                    </ul>
                </li> -->

                @can('Manage_Settings')
                <li class="menu-item {{ $isSettings ? 'active' : '' }}">
                    <a href="{{ route('settings') }}">
                        <div class="menu-icon-wrapper">
                            <i class="fas fa-cog"></i>
                        </div>
                        <span>الإعدادات</span>
                    </a>
                </li>
                @endcan
                

            </ul>
        </div>
        
        <div class="sidebar-footer">
            <div class="user-profile">
                <div class="settings-icon-wrapper">
                    <img src="{{ Auth::user()->avatar ?? asset('images/default-avatar.png') }}" alt="User Avatar">
                </div>
                <div class="user-info">
                    <div class="user-name">{{ Auth::user()->name }}</div>
                    <div class="user-role">{{ Auth::user()->role ?? 'مستخدم' }}</div>
                </div>
            </div>
            <div class="logout-section">
                <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="settings-btn">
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
    /* CSS Variables for consistent theming */
    :root {
        /* Primary Colors - simplified */
        --primary: #041F28;
        --gold: #d4af37;
        --white: #ffffff;
        --text-light: rgba(255, 255, 255, 0.9);
        --text-dim: rgba(255, 255, 255, 0.7);
        
        /* Effects */
        --shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        --transition: all 0.3s ease;
        --sidebar-width: 280px;
    }
    
    body {
        background-color: #f8fafc;
        font-family: 'Inter', 'Segoe UI', sans-serif;
        direction: rtl;
        color: #334155;
    }
    
    /* Sidebar Container */
    .sidebar-container {
        position: fixed;
        top: 0;
        right: 0;
        height: 100vh;
        width: var(--sidebar-width);
        z-index: 1000;
        transition: var(--transition);
        background-color: var(--primary) !important;
        background: var(--primary) !important;
        box-shadow: -4px 0 15px rgba(0, 0, 0, 0.3);
        overflow: hidden;
    }
    
    /* Collapsed state */
    .sidebar-container.collapsed {
        width: 80px;
    }
    
    .sidebar-container.collapsed .logo-text,
    .sidebar-container.collapsed .menu-item span,
    .sidebar-container.collapsed .menu-group .chev,
    .sidebar-container.collapsed .submenu,
    .sidebar-container.collapsed .sidebar-footer {
        display: none !important;
    }
    
    .sidebar-container.collapsed .menu-item > a,
    .sidebar-container.collapsed .menu-group > a.group-toggle {
        justify-content: center;
    }
    
    .sidebar-container.collapsed .menu-item i {
        margin-left: 0;
    }
    
    /* Sidebar */
    .sidebar {
        height: 100%;
        width: 100%;
        background: transparent;
        display: flex;
        flex-direction: column;
        overflow-y: auto;
        overflow-x: hidden;
    }
    
    /* Sidebar Header */
    .sidebar-header {
        padding: 25px 20px;
        border-bottom: 1px solid rgba(212, 175, 55, 0.4);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background-color: rgba(0, 0, 0, 0.2) !important;
        background: rgba(0, 0, 0, 0.2) !important;
    }
    
    .logo-container {
        display: flex;
        align-items: center;
    }
    
    .settings-icon-wrapper {
        width: 45px;
        height: 45px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-left: 15px;
        background-color: rgba(212, 175, 55, 0.2);
        border: 1px solid rgba(212, 175, 55, 0.3);
        transition: var(--transition);
    }
    
    .settings-icon-wrapper i {
        font-size: 1.4rem;
        color: var(--gold);
    }
    
    .settings-icon-wrapper img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }
    
    .logo-text {
        display: flex;
        flex-direction: column;
    }
    
    .logo-text .main-text {
        font-weight: 700;
        font-size: 1.2rem;
        line-height: 1.2;
        color: var(--gold) !important;
    }
    .logo-text .sub-text {
        font-size: 0.85rem;
        color: rgba(212, 175, 55, 0.8) !important;
        font-weight: 500;
    }
    
    .sidebar-toggle {
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: white;
        font-size: 1rem;
        cursor: pointer;
        padding: 8px 10px;
        border-radius: 6px;
        transition: var(--transition);
    }
    
    .sidebar-toggle:hover {
        background: rgba(255, 255, 255, 0.2);
    }
    
    /* Sidebar Menu */
    .menu-list {
        list-style: none;
        margin: 0;
        padding: 20px 0;
        flex: 1;
    }
    
    .menu-item {
        position: relative;
        margin: 4px 12px;
        border-radius: 8px;
        overflow: hidden;
        transition: var(--transition);
    }
    
    .menu-item > a,
    .menu-group > a.group-toggle {
        display: flex;
        align-items: center;
        padding: 14px;
        color: var(--text-light);
        text-decoration: none;
        transition: var(--transition);
        position: relative;
        border-radius: 8px;
        background-color: rgba(255, 255, 255, 0.05);
        border: 1px solid transparent;
    }
    
    .menu-item:hover > a,
    .menu-group:hover > a.group-toggle {
        background-color: rgba(255, 255, 255, 0.1);
        color: var(--white);
        border-color: rgba(212, 175, 55, 0.3);
    }
    
    .menu-item.active > a {
        background-color: var(--gold);
        color: var(--primary);
        font-weight: 600;
        border-color: var(--gold);
        box-shadow: var(--shadow);
    }
    
    .menu-icon-wrapper {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-left: 12px;
        flex-shrink: 0;
        background-color: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.1);
        transition: var(--transition);
    }
    
    .gold-bg {
        background-color: rgba(212, 175, 55, 0.15) !important;
        border-color: rgba(212, 175, 55, 0.3) !important;
    }
    
    .menu-icon-wrapper i {
        font-size: 1.1rem;
        color: var(--gold);
    }
    
    .menu-item span {
        font-weight: 500;
        font-size: 0.95rem;
    }
    
    .menu-group .chev {
        margin-right: auto;
        transition: transform 0.3s ease;
        color: var(--text-dim);
        font-size: 0.8rem;
    }
    
    .menu-group.open .chev {
        transform: rotate(180deg);
        color: var(--gold);
    }
    
    /* Submenu */
    .submenu {
        list-style: none;
        margin: 6px 8px 12px 8px;
        padding: 6px 6px 6px 4px;
        border-right: 2px solid rgba(212, 175, 55, 0.3);
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.3s ease;
    }
    
    .submenu li {
        margin: 3px 0;
        border-radius: 6px;
        overflow: hidden;
    }
    
    .submenu li a {
        display: flex;
        align-items: center;
        padding: 10px;
        color: var(--text-dim);
        text-decoration: none;
        border-radius: 6px;
        background-color: rgba(255, 255, 255, 0.03);
        border: 1px solid transparent;
        transition: var(--transition);
    }
    
    .submenu li:hover a {
        background-color: rgba(255, 255, 255, 0.08);
        color: var(--white);
        border-color: rgba(212, 175, 55, 0.2);
    }
    
    .submenu li.active > a {
        background-color: rgba(212, 175, 55, 0.1);
        color: var(--gold);
        font-weight: 500;
        border-color: rgba(212, 175, 55, 0.3);
    }
    
    .submenu-header {
        padding: 8px 12px;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.5);
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    /* Sidebar Footer */
    .sidebar-footer {
        padding: 20px;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        background-color: rgba(0, 0, 0, 0.2);
    }
    
    .user-profile {
        display: flex;
        align-items: center;
        padding: 12px;
        border-radius: 8px;
        background-color: rgba(255, 255, 255, 0.05);
        margin-bottom: 15px;
        border: 1px solid rgba(255, 255, 255, 0.1);
        transition: var(--transition);
    }
    
    .user-profile:hover {
        background-color: rgba(255, 255, 255, 0.08);
    }
    
    .user-info {
        flex: 1;
        min-width: 0;
    }
    
    .user-name {
        font-weight: 600;
        font-size: 0.95rem;
        line-height: 1.2;
        color: var(--gold);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .user-role {
        font-size: 0.8rem;
        color: var(--text-dim);
        margin-top: 2px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    /* Logout Button */
    .settings-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        padding: 12px;
        background-color: rgba(239, 68, 68, 0.15);
        color: #ef4444;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 500;
        font-size: 0.9rem;
        transition: var(--transition);
        border: 1px solid rgba(239, 68, 68, 0.3);
    }

    .settings-btn:hover {
        background-color: rgba(239, 68, 68, 0.25);
        color: var(--white);
        border-color: #ef4444;
    }
    
    .settings-btn i {
        margin-left: 8px;
        font-size: 0.9rem;
    }
    
    /* Responsive Design */
    @media (max-width: 992px) {
        .sidebar-container {
            width: 0;
            overflow: hidden;
        }
        
        .sidebar-container.active {
            width: var(--sidebar-width);
        }
    }
    
    @media (max-width: 768px) {
        .sidebar-header {
            padding: 20px 15px;
        }
        
        .settings-icon-wrapper {
            width: 40px;
            height: 40px;
        }
        
        .settings-icon-wrapper i {
            font-size: 1.2rem;
        }
        
        .logo-text .main-text {
            font-size: 1.1rem;
        }
        
        .logo-text .sub-text {
            font-size: 0.8rem;
        }
        
        .menu-item {
            margin: 3px 10px;
        }
        
        .menu-item > a,
        .menu-group > a.group-toggle {
            padding: 12px;
        }
        
        .menu-icon-wrapper {
            width: 32px;
            height: 32px;
        }
        
        .menu-icon-wrapper i {
            font-size: 1rem;
        }
        
        .menu-item span {
            font-size: 0.9rem;
        }
        
        .submenu li a {
            padding: 8px;
        }
        
        .sidebar-footer {
            padding: 15px;
        }
        
        .user-profile {
            padding: 10px;
        }
        
        .settings-btn {
            padding: 10px;
            font-size: 0.85rem;
        }
    }
    
    /* Scrollbar Styling */
    .sidebar::-webkit-scrollbar {
        width: 5px;
    }
    
    .sidebar::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.05);
    }
    
    .sidebar::-webkit-scrollbar-thumb {
        background: rgba(212, 175, 55, 0.3);
        border-radius: 3px;
    }
    
    .sidebar::-webkit-scrollbar-thumb:hover {
        background: rgba(212, 175, 55, 0.5);
    }

    /* Force sidebar styling to prevent conflicts */
    .sidebar-container,
    .sidebar-container * {
        box-sizing: border-box;
    }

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
</style>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Toggle sidebar for mobile
        const sidebarToggle = document.querySelector('.sidebar-toggle');
        const sidebarContainer = document.querySelector('.sidebar-container');
        
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                sidebarContainer.classList.toggle('active');
            });
        }
        
        // Close sidebar when clicking on a link
        const menuLinks = document.querySelectorAll('.menu-item a');
        menuLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 992) {
                    sidebarContainer.classList.remove('active');
                }
            });
        });
        
        // Close sidebar when clicking outside
        document.addEventListener('click', function(event) {
            if (window.innerWidth <= 992) {
                if (!sidebarContainer.contains(event.target) && 
                    !sidebarToggle.contains(event.target) && 
                    sidebarContainer.classList.contains('active')) {
                    sidebarContainer.classList.remove('active');
                }
            }
        });
        
        // Toggle menu groups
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
                    // Close any other open groups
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
        
        // Set initial height for open groups
        document.querySelectorAll('.menu-group.open .submenu').forEach(function(sm){
            sm.style.maxHeight = sm.scrollHeight + 'px';
        });
    });
</script>