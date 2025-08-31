@extends('layouts.app')
@section('title', 'إعدادات النظام')

@push('head')
<style>
    /* -- المتغيرات الرئيسية للألوان من تصميمك -- */
    :root {
        --app-bg: #f0f2f5; /* لون خلفية الصفحة الرئيسي (فاتح) */
        --primary-dark: #1e293b; /* الكحلي الداكن المستخدم في الهيدر والبطاقات */
        --primary-gold: #d4af37; /* اللون الذهبي الرئيسي */
        --gold-hover: #e6c35c;   /* لون ذهبي أفتح عند مرور الماوس */
        --card-bg: #ffffff;     /* لون خلفية البطاقات */
        --card-border: #dee2e6; /* لون حدود البطاقات */
        --text-light: #f8fafc;  /* لون النصوص الفاتحة (على خلفية داكنة) */
        --text-dark: #343a40;   /* لون النصوص الداكنة */
        --text-muted: #6c757d;  /* لون النصوص الثانوية (الرمادي) */
    }

    /* -- تنسيق الصفحة العام -- */
    .settings-page-container {
        padding: 1rem 0;
        background-color: var(--app-bg);
    }

    /* -- قسم الهيرو (العنوان الرئيسي) -- */
    .settings-hero {
        background-color: var(--primary-dark);
        color: var(--text-light);
        padding: 20px 25px;
        border-radius: 12px; /* حواف دائرية متناسقة مع البطاقات */
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }
    .settings-hero-title h1 {
        margin: 0;
        font-size: 24px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 12px;
        color: var(--primary-gold);
    }
    .settings-hero-title .subtitle {
        color: var(--text-light);
        opacity: 0.8;
        font-size: 15px;
        margin-top: 5px;
    }
    .btn-help {
        background-color: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: var(--text-light);
        border-radius: 8px;
        padding: 8px 16px;
        font-weight: 600;
        transition: background-color 0.2s ease;
    }
    .btn-help:hover {
        background-color: rgba(255, 255, 255, 0.2);
    }

    /* -- شبكة البطاقات -- */
    .settings-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
    }

    /* -- تصميم البطاقة -- */
    .settings-card {
        background-color: var(--card-bg);
        border: 1px solid var(--card-border);
        border-radius: 12px;
        padding: 20px;
        text-align: right;
        display: flex;
        flex-direction: column;
        transition: transform 0.25s ease, box-shadow 0.25s ease;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }
    .settings-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }
    .settings-card-header {
        flex-grow: 1; /* يدفع الأزرار للأسفل */
    }
    .settings-card-header h3 {
        margin: 0 0 8px;
        color: var(--primary-dark);
        font-size: 20px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
    }
    .settings-card-header h3 i {
        color: var(--primary-gold); /* أيقونة العنوان باللون الذهبي */
    }
    .settings-card-header p {
        margin: 0 0 20px;
        color: var(--text-muted);
        font-size: 15px;
        min-height: 45px; /* يضمن أن الوصف يأخذ مساحة ثابتة */
    }
    .settings-card .actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        justify-content: flex-end;
        margin-top: auto; /* يثبت الأزرار في الأسفل */
    }

    /* -- تصميم الأزرار الذهبية -- */
    .btn-gold {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background-color: var(--primary-gold);
        color: var(--primary-dark);
        border: none;
        border-radius: 8px;
        padding: 10px 18px;
        text-decoration: none;
        font-weight: 700;
        font-size: 14px;
        transition: background-color 0.2s ease, transform 0.2s ease;
    }
    .btn-gold:hover {
        background-color: var(--gold-hover);
        color: #000;
        transform: translateY(-2px);
    }

    /* -- تصميم النافذة المنبثقة (Modal) -- */
    .modal-content { border-radius: 12px; }
    .modal-header { background-color: var(--primary-dark); color: var(--text-light); }
    .modal-header .btn-close { filter: invert(1) grayscale(100%) brightness(200%); }
    .modal-title { color: var(--primary-gold); }
</style>
@endpush

@section('content')
<div class="container-fluid settings-page-container">
    <!-- Hero -->
    <div class="settings-hero">
        <div class="settings-hero-title">
            <h1><i class="fas fa-cogs"></i> إعدادات النظام</h1>
            <div class="subtitle">تخصيص أساسيات النظام: المستخدمون، الصلاحيات، العملات، الفئات وأسعار الصرف.</div>
        </div>
        <button type="button" class="btn btn-help" data-bs-toggle="modal" data-bs-target="#settingsHelpModal">
            <i class="fas fa-question-circle"></i> مساعدة
        </button>
    </div>

    <!-- Cards Grid -->
    <div class="settings-grid">
        <!-- Users & Permissions Card -->
        <div class="settings-card">
            <div class="settings-card-header">
                <h3>المستخدمون والصلاحيات <i class="fas fa-users-cog"></i></h3>
                <p>إدارة المستخدمين والمجموعات وتحديد صلاحيات الوصول لكل دور.</p>
            </div>
            <div class="actions">
                <a href="{{ route('settings.users') }}" class="btn-gold"><i class="fas fa-user-plus"></i> إدارة المستخدمين</a>
                <a href="{{ route('settings.roles.index') }}" class="btn-gold"><i class="fas fa-user-shield"></i> الأدوار والصلاحيات</a>
                <a href="{{ route('settings.sessions.index') }}" class="btn-gold"><i class="fas fa-plug"></i> الجلسات النشطة</a>
            </div>
        </div>

        <!-- Currencies Card -->
        <div class="settings-card">
            <div class="settings-card-header">
                <h3>العملات <i class="fas fa-coins"></i></h3>
                <p>تعريف وإدارة العملات المستخدمة في النظام وتعيين العملة الافتراضية.</p>
            </div>
            <div class="actions">
                <a href="{{ route('settings.currencies.index') }}" class="btn-gold"><i class="fas fa-dollar-sign"></i> إدارة العملات</a>
            </div>
        </div>

        <!-- Exchange Rates Card -->
        <div class="settings-card">
            <div class="settings-card-header">
                <h3>أسعار الصرف <i class="fas fa-exchange-alt"></i></h3>
                <p>تسجيل أسعار التحويل والبيع والشراء وحدودها لكل زوج عملات.</p>
            </div>
            <div class="actions">
                <a href="{{ route('settings.exchange_rates.index') }}" class="btn-gold"><i class="fas fa-table"></i> عرض الأسعار</a>
            </div>
        </div>

        <!-- Categories Card -->
        <div class="settings-card">
            <div class="settings-card-header">
                <h3>الفئات <i class="fas fa-tags"></i></h3>
                <p>إنشاء وتحديث فئات المنتجات لتسهيل تنظيم المخزون والتقارير.</p>
            </div>
            <div class="actions">
                <a href="{{ route('settings.categories.index') }}" class="btn-gold"><i class="fas fa-stream"></i> إدارة الفئات</a>
            </div>
        </div>
    </div>

    <!-- Help Modal -->
    <div class="modal fade" id="settingsHelpModal" tabindex="-1" aria-labelledby="settingsHelpModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="settingsHelpModalLabel">مساعدة: قسم الإعدادات</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body" style="line-height:1.9">
            <p><strong>الغرض:</strong> قسم حساس لإدارة قواعد عمل النظام. يُنصح أن يستخدمه مدير النظام فقط.</p>
            <ul>
              <li><strong>المستخدمون والصلاحيات:</strong> إنشاء المستخدمين، تعيين الأدوار والصلاحيات.</li>
              <li><strong>العملات:</strong> تعريف العملات المعتمدة وتحديد الافتراضي.</li>
              <li><strong>أسعار الصرف:</strong> إضافة وتحديث أسعار التحويل والبيع والشراء.</li>
              <li><strong>الفئات:</strong> تنظيم فئات المنتجات لتسهيل الإدخال والتقارير.</li>
            </ul>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
          </div>
        </div>
      </div>
    </div>
</div>
@endsection
