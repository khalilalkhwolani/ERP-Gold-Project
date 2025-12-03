<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول | نظام إدارة محل الذهب</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @php
        $logoCandidates = [
            'images/logo-white.png','images/logo-white.svg','images/logo_white.png',
            'images/Logo-white.png','images/LogoWhite.png','images/logo-black.png','images/logo-black.png'
        ];
        $logoPath = null;
        foreach ($logoCandidates as $cand) {
            if (file_exists(public_path($cand))) { $logoPath = asset($cand); break; }
        }
    @endphp
    <style>
        :root{
            /* لوحة ألوان جديدة متناسقة مع شعار أبيض على خلفية داكنة */
            --bg: #041F28;            /* خلفية الصفحة العامة (حسب طلبك) */
            --overlay: rgba(8, 12, 24, 0.55); /* طبقة شفافة فوق الخلفية */
            --card: rgba(15, 23, 42, 0.55);   /* بطاقة زجاجية شفافة */
            --blur: 12px;              /* مستوى الضبابية */
            --text: #e6eaf2;           /* نص أساسي فاتح */
            --muted: #b8c2d6;         /* نص ثانوي */
            --line: rgba(255,255,255,0.08);
            --gold-1: #f7e6a6;        /* تدرجات ذهبية للأزرار والحواف */
            --gold-2: #e6d28a;
            --gold-3: #d4af37;
            --accent: #e6d28a;        /* لون تركيز الحقول والأيقونات */
            --danger-bg: rgba(239,68,68,.15);
            --danger-bd: rgba(239,68,68,.35);
            --danger-tx: #ffd1d1;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            color: var(--text);
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            position: relative;
            background: var(--bg);
        }
        /* خلفية بنمط شعار بوضعية غطاء كامل وشبه شفافية */
        .bg-cover {
            position: fixed;
            inset: 0;
            background: #041F28; /* حسب طلبك */
            z-index: -2;
        }
        .bg-logo {
            position: fixed;
            inset: 0;
            background: linear-gradient(135deg, var(--gold-1), var(--gold-2) 35%, var(--gold-3) 80%);
            opacity: .06; /* أخف قليلاً لتعزيز التباين مع الحقول */
            filter: none;
            z-index: -1;
            /* إعدادات القناع */
            -webkit-mask-repeat: no-repeat;
            -webkit-mask-position: center;
            -webkit-mask-size: contain;
            mask-repeat: no-repeat;
            mask-position: center;
            mask-size: contain;
        }
        
        .login-container {
            width: 100%;
            max-width: 460px;
            background: var(--card);
            -webkit-backdrop-filter: blur(var(--blur));
            backdrop-filter: blur(var(--blur));
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 24px 52px rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(230, 210, 138, 0.18);
        }
        
        .login-header {
            background: transparent;
            padding: 28px 20px 10px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .login-header::before { display:none; }
        
        .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            z-index: 1;
        }
        
        /* شعار أمامي بتدرج ذهبي عبر قناع */
        .logo-gradient {
            width: 180px;
            height: 120px; /* اضبط الارتفاع حسب أبعاد شعارك */
            margin-bottom: 12px;
            background: linear-gradient(135deg, var(--gold-1), var(--gold-2) 40%, var(--gold-3) 85%);
            filter: drop-shadow(0 8px 20px rgba(0,0,0,.35));
            -webkit-mask-repeat: no-repeat;
            -webkit-mask-position: center;
            -webkit-mask-size: contain;
            mask-repeat: no-repeat;
            mask-position: center;
            mask-size: contain;
        }
        
        .logo-icon { display:none; }
        .logo-icon i { display:none; }
        
        .logo-text {
            font-size: 17px;
            font-weight: 700;
            color: var(--muted);
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.25);
            letter-spacing: 0.25px;
        }
        
        .login-body {
            padding: 30px 25px;
        }
        
        .login-title {
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 8px;
            text-align: center;
            color: #f5f6f8;
            letter-spacing: 0.2px;
        }
        
        .login-subtitle {
            font-size: 13px;
            color: #c9d2e2;
            text-align: center;
            margin-bottom: 22px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 14px;
            color: var(--text);
        }
        .form-label .req { color: var(--gold-2); }
        
        .form-control {
            position: relative;
        }
        
        .form-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--accent);
            font-size: 16px;
        }
        
        .form-input {
            width: 100%;
            padding: 14px 15px 14px 45px;
            background: rgba(8, 12, 24, 0.55);
            border: 1px solid rgba(230, 210, 138, 0.22);
            border-radius: 12px;
            color: var(--text);
            font-size: 15px;
            font-family: 'Tajawal', sans-serif;
            transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
            outline: none;
        }
        
        .form-input::placeholder {
            color: var(--muted);
        }
        
        .form-input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(230,210,138,0.16);
            background: rgba(10, 16, 28, 0.78);
        }
        
        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--gold-1), var(--gold-2) 35%, var(--gold-3) 80%);
            color: #0e1426;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
            box-shadow: 0 8px 18px rgba(212, 175, 55, 0.28);
            margin-top: 12px;
            font-family: 'Tajawal', sans-serif;
            letter-spacing: 0.2px;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 22px rgba(212, 175, 55, 0.38);
            filter: brightness(1.02);
        }
        
        .btn-login:active {
            transform: translateY(1px);
        }
        
        .error-message {
            background: var(--danger-bg);
            border: 1px solid var(--danger-bd);
            color: var(--danger-tx);
            padding: 12px;
            border-radius: 10px;
            font-size: 14px;
            margin-bottom: 18px;
            text-align: center;
        }
        
        .login-footer {
            text-align: center;
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid var(--line);
            font-size: 12px;
            color: var(--muted);
        }
        
        /* تأثيرات حركية */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .login-container {
            animation: fadeIn 0.6s ease forwards;
        }
        
        /* للشاشات الصغيرة */
        @media (max-width: 480px) {
            .login-container {
                max-width: 100%;
            }
            
            .login-body {
                padding: 25px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="bg-cover"></div>
    <div class="bg-logo" style="-webkit-mask-image:url('{{ $logoPath ?? asset('images/logo-black.png') }}'); mask-image:url('{{ $logoPath ?? asset('images/logo-black.png') }}');"></div>
    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <div class="logo-gradient" style="-webkit-mask-image:url('{{ $logoPath ?? asset('images/logo-black.png') }}'); mask-image:url('{{ $logoPath ?? asset('images/logo-black.png') }}');"></div>
                <div class="logo-text">نظام إدارة محل الذهب</div>
            </div>
        </div>
        
        <div class="login-body">
            <h1 class="login-title">تسجيل الدخول</h1>
            <p class="login-subtitle">أدخل بيانات حسابك للوصول إلى لوحة التحكم</p>
            
            @if($errors->any())
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
                </div>
            @endif
            
            <form method="POST" action="{{ route('login.post') }}" novalidate>
                @csrf
                <div class="form-group">
                    <label for="username" class="form-label">اسم المستخدم</label>
                    <div class="form-control">
                        <i class="fas fa-user form-icon"></i>
                        <input 
                            id="username" 
                            type="text" 
                            name="username" 
                            value="{{ old('username') }}" 
                            placeholder="أدخل اسم المستخدم" 
                            class="form-input"
                            required 
                            autofocus
                        >
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password" class="form-label">كلمة المرور</label>
                    <div class="form-control">
                        <i class="fas fa-lock form-icon"></i>
                        <input 
                            id="password" 
                            type="password" 
                            name="password" 
                            placeholder="أدخل كلمة المرور" 
                            class="form-input"
                            required
                        >
                    </div>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt" style="margin-left: 8px;"></i>
                    دخول إلى النظام
                </button>
            </form>
            
            <div class="login-footer">
                © {{ date('Y') }} نظام إدارة محل الذهب — جميع الحقوق محفوظة
            </div>
        </div>
    </div>
</body>
</html>