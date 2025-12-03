<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
            direction: rtl;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .content {
            padding: 30px;
        }
        .alert-box {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 15px;
            margin: 20px 0;
        }
        .alert-urgent {
            background: #f8d7da;
            border-color: #f5c6cb;
        }
        .change-item {
            background: #f8f9fa;
            border-radius: 5px;
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid #007bff;
        }
        .change-increase {
            border-left-color: #28a745;
        }
        .change-decrease {
            border-left-color: #dc3545;
        }
        .price-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 10px 0;
        }
        .price-old {
            color: #6c757d;
            text-decoration: line-through;
        }
        .price-new {
            font-weight: bold;
            font-size: 18px;
        }
        .price-increase {
            color: #28a745;
        }
        .price-decrease {
            color: #dc3545;
        }
        .percentage {
            background: #007bff;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
        }
        .percentage-increase {
            background: #28a745;
        }
        .percentage-decrease {
            background: #dc3545;
        }
        .urgency-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .urgency-عاجل {
            background: #dc3545;
            color: white;
        }
        .urgency-مهم {
            background: #fd7e14;
            color: white;
        }
        .urgency-عادي {
            background: #20c997;
            color: white;
        }
        .footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #6c757d;
            font-size: 14px;
        }
        .timestamp {
            color: #6c757d;
            font-size: 12px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ $title }}</h1>
            <p>نظام إدارة المجوهرات XAU</p>
        </div>

        <div class="content">
            <div class="alert-box {{ collect($changes)->where('urgency', 'عاجل')->count() > 0 ? 'alert-urgent' : '' }}">
                <strong>تنبيه:</strong> تم رصد تغييرات مهمة في أسعار الذهب بالعملة {{ $currency }}.
                يُرجى مراجعة الأسعار وتحديث قوائم البيع والشراء حسب الحاجة.
            </div>

            <h3>التغييرات المرصودة:</h3>

            @foreach($changes as $change)
                <div class="change-item change-{{ $change['direction'] }}">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h4 style="margin: 0;">عيار {{ $change['karat'] }}</h4>
                        <span class="urgency-badge urgency-{{ $change['urgency'] }}">{{ $change['urgency'] }}</span>
                    </div>
                    
                    <div class="price-info">
                        <div>
                            <span class="price-old">{{ number_format($change['yesterday_price'], 2) }} {{ $currency }}</span>
                            →
                            <span class="price-new price-{{ $change['direction'] }}">
                                {{ number_format($change['today_price'], 2) }} {{ $currency }}
                            </span>
                        </div>
                        <span class="percentage percentage-{{ $change['direction'] }}">
                            {{ $change['percentage_change'] > 0 ? '+' : '' }}{{ $change['percentage_change'] }}%
                        </span>
                    </div>

                    <div style="margin-top: 10px; font-size: 14px; color: #6c757d;">
                        التغيير: {{ number_format($change['price_change'], 2) }} {{ $currency }}
                    </div>
                </div>
            @endforeach

            <div style="background: #e9ecef; padding: 15px; border-radius: 5px; margin-top: 20px;">
                <h4>التوصيات:</h4>
                <ul>
                    @if(collect($changes)->where('direction', 'increase')->count() > 0)
                        <li>مراجعة أسعار البيع للعيارات التي ارتفعت أسعارها</li>
                    @endif
                    @if(collect($changes)->where('direction', 'decrease')->count() > 0)
                        <li>مراجعة أسعار الشراء للعيارات التي انخفضت أسعارها</li>
                    @endif
                    @if(collect($changes)->where('urgency', 'عاجل')->count() > 0)
                        <li><strong>عاجل:</strong> تحديث الأسعار فوراً للتغييرات العاجلة</li>
                    @endif
                    <li>إبلاغ فريق المبيعات بالتغييرات الجديدة</li>
                    <li>مراقبة السوق لتغييرات إضافية</li>
                </ul>
            </div>

            <div class="timestamp">
                تم إرسال هذا التنبيه في: {{ $timestamp }}
            </div>
        </div>

        <div class="footer">
            <p>هذا إشعار تلقائي من نظام إدارة المجوهرات XAU</p>
            <p>للاستفسارات، يُرجى التواصل مع إدارة النظام</p>
        </div>
    </div>
</body>
</html>
