<!-- Page Header -->
<div class="page-header">
  <div class="container">
    <div class="row align-items-center">
      <div class="col-md-8">
        <h1 class="page-title">
          <i class="fas fa-cog text-gold"></i>
          إعدادات النظام
        </h1>
        <p class="page-subtitle">إدارة وتخصيص إعدادات النظام المالي والتشغيلي</p>
      </div>
      <div class="col-md-4 text-end">
        <div class="search-wrapper">
          <div class="input-group">
            <input type="text" class="form-control search-input" placeholder="ابحث في الإعدادات..." id="settingsSearch">
            <button class="btn btn-search" type="button">
              <i class="fas fa-search"></i>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Settings Content -->
<div class="container mb-5">
  <div class="settings-grid">
    <!-- العملات -->
    <div class="settings-item">
      <div class="settings-icon-wrapper bg-blue">
        <i class="fas fa-coins"></i>
      </div>
      <h3>العملات</h3>
      <p>إدارة العملات المستخدمة في النظام</p>
      <a href="{{ route('settings.currencies.index') }}" class="settings-btn">
        <i class="fas fa-arrow-left"></i>
        <span>إدارة العملات</span>
      </a>
    </div>
    
    <!-- المنتجات -->
    <div class="settings-item">
      <div class="settings-icon-wrapper bg-green">
        <i class="fas fa-box"></i>
      </div>
      <h3>المنتجات</h3>
      <p>إدارة المنتجات والخدمات</p>
      <a href="{{ route('settings.products.index') }}" class="settings-btn">
        <i class="fas fa-arrow-left"></i>
        <span>إدارة المنتجات</span>
      </a>
    </div>
    
    <!-- أسعار الذهب -->
    @can('manage_gold_prices')
    <div class="settings-item">
      <div class="settings-icon-wrapper bg-orange">
        <i class="fas fa-coins"></i>
      </div>
      <h3>أسعار الذهب</h3>
      <p>إدارة أسعار الذهب حسب العيارات المختلفة</p>
      <a href="{{ route('settings.gold_prices.index') }}" class="settings-btn">
        <i class="fas fa-arrow-left"></i>
        <span>إدارة الأسعار</span>
      </a>
    </div>
    @endcan
    
    <!-- الفئات -->
    <div class="settings-item">
      <div class="settings-icon-wrapper bg-teal">
        <i class="fas fa-tags"></i>
      </div>
      <h3>فئات المنتجات</h3>
      <p>تصنيف وتنظيم المنتجات</p>
      <a href="{{ route('settings.categories.index') }}" class="settings-btn">
        <i class="fas fa-arrow-left"></i>
        <span>إدارة الفئات</span>
      </a>
    </div>
    
    <!-- المستخدمين -->
    <div class="settings-item">
      <div class="settings-icon-wrapper bg-orange">
        <i class="fas fa-users"></i>
      </div>
      <h3>المستخدمين</h3>
      <p>إدارة حسابات المستخدمين</p>
      <a href="{{ route('settings.users') }}" class="settings-btn">
        <i class="fas fa-arrow-left"></i>
        <span>إدارة المستخدمين</span>
      </a>
    </div>
    
    <!-- الأدوار والصلاحيات -->
    <div class="settings-item">
      <div class="settings-icon-wrapper bg-red">
        <i class="fas fa-shield-alt"></i>
      </div>
      <h3>الأدوار والصلاحيات</h3>
      <p>إدارة أدوار وصلاحيات المستخدمين</p>
      <a href="{{ route('settings.roles.index') }}" class="settings-btn">
        <i class="fas fa-arrow-left"></i>
        <span>إدارة الأدوار</span>
      </a>
    </div>
    
    <!-- الجلسات النشطة -->
    <div class="settings-item">
      <div class="settings-icon-wrapper bg-purple">
        <i class="fas fa-clock"></i>
      </div>
      <h3>الجلسات النشطة</h3>
      <p>مراقبة الجلسات النشطة للمستخدمين</p>
      <a href="{{ route('settings.sessions') }}" class="settings-btn">
        <i class="fas fa-arrow-left"></i>
        <span>عرض الجلسات</span>
      </a>
    </div>
    
    <!-- إدارة الكاش -->
    <div class="settings-item">
      <div class="settings-icon-wrapper bg-dark">
        <i class="fas fa-memory"></i>
      </div>
      <h3>إدارة الكاش</h3>
      <p>مراقبة وإدارة التخزين المؤقت للنظام</p>
      <a href="{{ route('admin.cache.dashboard') }}" class="settings-btn">
        <i class="fas fa-arrow-left"></i>
        <span>لوحة تحكم الكاش</span>
      </a>
    </div>
  </div>
</div>

<style>
  /* System-wide CSS Variables - Matching Payments Page */
  :root {
    /* Primary Colors */
    --primary: #041F28;
    --primary-dark: #0a2f3a;
    --primary-light: #1a4f5a;

    /* Secondary Colors */
    --secondary: #d4af37;
    --secondary-dark: #b8941f;

    /* Accent Colors */
    --accent: #d4af37;
    --accent-dark: #b8941f;

    /* Status Colors */
    --success: #10b981;
    --success-light: #4ade80;
    --warning: #f59e0b;
    --danger: #ef4444;
    --danger-light: #f87171;
    --info: #3b82f6;

    /* Neutral Colors */
    --dark: #1f2937;
    --dark-light: #334155;
    --gray: #6b7280;
    --gray-light: #9ca3af;
    --light: #f3f4f6;
    --lighter: #f9fafb;
    --white: #ffffff;

    /* Special Colors */
    --gold: #d4af37;
    --gold-dark: #b8941f;
    --gold-light: #e5c873;
    --purple: #c084fc;
    --teal: #2dd4bf;
    --blue: #3b82f6;
    --green: #10b981;
    --orange: #f59e0b;
    --red: #ef4444;

    /* Shadows */
    --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
    --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.12);
    --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.16);
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  }
  
  body {
    background-color: var(--lighter);
    font-family: 'Inter', 'Segoe UI', sans-serif;
    direction: rtl;
    color: var(--dark);
  }

  /* Page Header - Matching Payments Page */
  .page-header {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: var(--white);
    padding: 2rem 0;
    margin-bottom: 2rem;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    position: relative;
    overflow: hidden;
  }

  .page-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
  }

  .page-header h1 {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
    display: flex;
    align-items: center;
    gap: 1rem;
    position: relative;
    z-index: 1;
  }

  .page-header p {
    font-size: 1.1rem;
    opacity: 0.9;
    margin-bottom: 0;
    position: relative;
    z-index: 1;
  }

  /* Search Wrapper */
  .search-wrapper {
    position: relative;
    z-index: 1;
  }

  .search-input {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: var(--white);
    border-radius: var(--radius-md) 0 0 var(--radius-md);
    padding: 0.75rem 1rem;
    font-size: 0.9rem;
    backdrop-filter: blur(10px);
  }

  .search-input::placeholder {
    color: rgba(255, 255, 255, 0.7);
  }

  .search-input:focus {
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(255, 255, 255, 0.4);
    color: var(--white);
    box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.1);
  }

  .btn-search {
    background: rgba(255, 255, 255, 0.2);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: var(--white);
    border-radius: 0 var(--radius-md) var(--radius-md) 0;
    padding: 0.75rem 1rem;
    transition: var(--transition-normal);
    backdrop-filter: blur(10px);
  }

  .btn-search:hover {
    background: rgba(255, 255, 255, 0.3);
    border-color: rgba(255, 255, 255, 0.4);
    color: var(--white);
    transform: translateY(-1px);
  }
  
  /* Settings Grid */
  .settings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.5rem;
  }
  
  /* Settings Item */
  .settings-item {
    background-color: var(--white);
    border-radius: 1rem;
    padding: 1.5rem;
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    position: relative;
    overflow: hidden;
  }
  
  .settings-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, var(--primary), var(--blue));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.5s ease;
  }
  
  .settings-item:hover::before {
    transform: scaleX(1);
  }
  
  .settings-item:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
  }
  
  /* Settings Icon Wrapper */
  .settings-icon-wrapper {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1.25rem;
    position: relative;
    transition: var(--transition);
  }
  
  .settings-icon-wrapper i {
    font-size: 2rem;
    color: white;
  }
  
  .settings-item:hover .settings-icon-wrapper {
    transform: scale(1.1);
  }
  
  /* Icon Background Colors */
  .bg-blue { background-color: var(--blue); }
  .bg-green { background-color: var(--green); }
  .bg-teal { background-color: var(--teal); }
  .bg-orange { background-color: var(--orange); }
  .bg-red { background-color: var(--red); }
  .bg-purple { background-color: var(--purple); }
  .bg-dark { background-color: var(--dark); }
  
  /* Settings Item Content */
  .settings-item h3 {
    font-size: 1.25rem;
    font-weight: 600;
    margin: 0 0 0.5rem;
    color: var(--dark);
  }
  
  .settings-item p {
    color: #64748b;
    margin: 0 0 1.25rem;
    font-size: 0.875rem;
    line-height: 1.5;
    flex-grow: 1;
  }
  
  /* Settings Button */
  .settings-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.625rem 1.25rem;
    background-color: var(--light);
    color: var(--dark);
    border-radius: 0.5rem;
    text-decoration: none;
    font-weight: 500;
    font-size: 0.875rem;
    transition: var(--transition);
    width: 100%;
  }
  
  .settings-btn i {
    margin-left: 0.5rem;
    transition: var(--transition);
  }
  
  .settings-btn:hover {
    background-color: var(--primary);
    color: white;
  }
  
  .settings-btn:hover i {
    transform: translateX(-5px);
  }
  
  /* Responsive Design */
  @media (max-width: 768px) {
    .settings-grid {
      grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
      gap: 1rem;
    }
    
    .settings-icon-wrapper {
      width: 70px;
      height: 70px;
    }
    
    .settings-icon-wrapper i {
      font-size: 1.75rem;
    }
    
    .settings-item h3 {
      font-size: 1.125rem;
    }
    
    .settings-item p {
      font-size: 0.8rem;
    }
    
    .settings-title {
      font-size: 1.5rem;
    }
    
    .settings-subtitle {
      font-size: 0.9rem;
    }
  }
  
  @media (max-width: 576px) {
    .settings-grid {
      grid-template-columns: 1fr;
    }
    
    .settings-item {
      padding: 1.25rem;
    }
    
    .settings-icon-wrapper {
      width: 60px;
      height: 60px;
    }
    
    .settings-icon-wrapper i {
      font-size: 1.5rem;
    }
    
    .settings-item h3 {
      font-size: 1rem;
    }
    
    .settings-item p {
      font-size: 0.8rem;
      margin-bottom: 1rem;
    }
    
    .settings-btn {
      padding: 0.5rem 1rem;
      font-size: 0.8rem;
    }
  }
  
  /* Animation */
  .settings-item {
    animation: fadeInUp 0.5s ease forwards;
    opacity: 0;
  }
  
  .settings-item:nth-child(1) { animation-delay: 0.1s; }
  .settings-item:nth-child(2) { animation-delay: 0.2s; }
  .settings-item:nth-child(3) { animation-delay: 0.3s; }
  .settings-item:nth-child(4) { animation-delay: 0.4s; }
  .settings-item:nth-child(5) { animation-delay: 0.5s; }
  .settings-item:nth-child(6) { animation-delay: 0.6s; }
  .settings-item:nth-child(7) { animation-delay: 0.7s; }
  .settings-item:nth-child(8) { animation-delay: 0.8s; }
  
  @keyframes fadeInUp {
    from {
      opacity: 0;
      transform: translateY(20px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }
</style>