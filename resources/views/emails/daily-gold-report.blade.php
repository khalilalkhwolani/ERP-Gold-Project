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
            max-width: 700px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .summary-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border: 1px solid #e9ecef;
        }
        .summary-number {
            font-size: 24px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 5px;
        }
        .summary-label {
            font-size: 12px;
            color: #6c757d;
        }
        .predictions-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        .predictions-table th,
        .predictions-table td {
            padding: 12px;
            text-align: center;
            border: 1px solid #dee2e6;
        }
        .predictions-table th {
            background: #f8f9fa;
            font-weight: bold;
        }
        .predictions-table tr:nth-child(even) {
            background: #f8f9fa;
        }
        .trend-indicator {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .trend-increasing {
            background: #d4edda;
            color: #155724;
        }
        .trend-decreasing {
            background: #f8d7da;
            color: #721c24;
        }
        .trend-stable {
            background: #d1ecf1;
            color: #0c5460;
        }
        .section {
            margin: 30px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .section h3 {
            margin-top: 0;
            color: #495057;
        }
        .footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #6c757d;
            font-size: 14px;
        }
        .no-data {
            text-align: center;
            color: #6c757d;
            font-style: italic;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{{ $title }}</h1>
            <p>{{ $date }} - العملة: {{ $currency }}</p>
        </div>

        <div class="content">
            <!-- ملخص التقرير -->
            <div class="section">
                <h3>ملخص التقرير</h3>
                <div class="summary-grid">
                    <div class="summary-card">
                        <div class="summary-number">{{ $summary['today_count'] }}</div>
                        <div class="summary-label">توقعات اليوم</div>
                    </div>
                    <div class="summary-card">
                        <div class="summary-number">{{ $summary['tomorrow_count'] }}</div>
                        <div class="summary-label">توقعات الغد</div>
                    </div>
                    <div class="summary-card">
                        <div class="summary-number">{{ number_format($summary['avg_today_price'] ?? 0, 2) }}</div>
                        <div class="summary-label">متوسط سعر اليوم</div>
                    </div>
                    <div class="summary-card">
                        <div class="summary-number">{{ number_format($summary['avg_tomorrow_price'] ?? 0, 2) }}</div>
                        <div class="summary-label">متوسط سعر الغد</div>
                    </div>
                </div>

                @if(isset($summary['percentage_change']))
                    <div style="text-align: center; margin-top: 15px;">
                        <span class="trend-indicator trend-{{ $summary['trend'] }}">
                            الاتجاه العام: 
                            @if($summary['trend'] === 'increasing')
                                صاعد (+{{ $summary['percentage_change'] }}%)
                            @elseif($summary['trend'] === 'decreasing')
                                هابط ({{ $summary['percentage_change'] }}%)
                            @else
                                مستقر
                            @endif
                        </span>
                    </div>
                @endif
            </div>

            <!-- توقعات اليوم -->
            @if(count($today_predictions) > 0)
                <div class="section">
                    <h3>توقعات أسعار اليوم ({{ $date }})</h3>
                    <table class="predictions-table">
                        <thead>
                            <tr>
                                <th>العيار</th>
                                <th>السعر/جرام ({{ $currency }})</th>
                                <th>سعر الأونصة (USD)</th>
                                <th>سعر الجنيه الذهب</th>
                                <th>المصدر</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($today_predictions as $prediction)
                                <tr>
                                    <td>{{ $prediction['karat'] }}</td>
                                    <td>{{ number_format($prediction['price_per_gram'], 2) }}</td>
                                    <td>{{ number_format($prediction['price_ounce_usd'] ?? 0, 2) }}</td>
                                    <td>{{ number_format($prediction['gold_pound_price'] ?? 0, 2) }}</td>
                                    <td>{{ $prediction['prediction_source'] ?? 'AI Model' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="section">
                    <h3>توقعات أسعار اليوم</h3>
                    <div class="no-data">لا توجد توقعات متاحة لهذا اليوم</div>
                </div>
            @endif

            <!-- توقعات الغد -->
            @if(count($tomorrow_predictions) > 0)
                <div class="section">
                    <h3>توقعات أسعار الغد</h3>
                    <table class="predictions-table">
                        <thead>
                            <tr>
                                <th>العيار</th>
                                <th>السعر/جرام ({{ $currency }})</th>
                                <th>سعر الأونصة (USD)</th>
                                <th>سعر الجنيه الذهب</th>
                                <th>التغيير المتوقع</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tomorrow_predictions as $prediction)
                                @php
                                    $todayPrediction = collect($today_predictions)->firstWhere('karat', $prediction['karat']);
                                    $change = $todayPrediction ? $prediction['price_per_gram'] - $todayPrediction['price_per_gram'] : 0;
                                    $changePercent = $todayPrediction && $todayPrediction['price_per_gram'] > 0 ? 
                                        ($change / $todayPrediction['price_per_gram']) * 100 : 0;
                                @endphp
                                <tr>
                                    <td>{{ $prediction['karat'] }}</td>
                                    <td>{{ number_format($prediction['price_per_gram'], 2) }}</td>
                                    <td>{{ number_format($prediction['price_ounce_usd'] ?? 0, 2) }}</td>
                                    <td>{{ number_format($prediction['gold_pound_price'] ?? 0, 2) }}</td>
                                    <td>
                                        @if($change != 0)
                                            <span style="color: {{ $change > 0 ? '#28a745' : '#dc3545' }}">
                                                {{ $change > 0 ? '+' : '' }}{{ number_format($change, 2) }}
                                                ({{ $changePercent > 0 ? '+' : '' }}{{ number_format($changePercent, 1) }}%)
                                            </span>
                                        @else
                                            <span style="color: #6c757d;">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="section">
                    <h3>توقعات أسعار الغد</h3>
                    <div class="no-data">لا توجد توقعات متاحة للغد</div>
                </div>
            @endif

            <!-- التوصيات -->
            <div class="section">
                <h3>التوصيات والملاحظات</h3>
                <ul>
                    @if($summary['trend'] === 'increasing')
                        <li><strong>اتجاه صاعد:</strong> يُنصح بمراجعة أسعار البيع للاستفادة من الارتفاع المتوقع</li>
                        <li>مراقبة السوق عن كثب لتحديد أفضل وقت لتحديث الأسعار</li>
                    @elseif($summary['trend'] === 'decreasing')
                        <li><strong>اتجاه هابط:</strong> يُنصح بالحذر في المشتريات الجديدة</li>
                        <li>مراجعة أسعار الشراء لتجنب الخسائر</li>
                    @else
                        <li><strong>اتجاه مستقر:</strong> الأسعار مستقرة نسبياً</li>
                        <li>فرصة جيدة لإعادة تقييم استراتيجية التسعير</li>
                    @endif
                    
                    <li>مراجعة مخزون الذهب الحالي وتقييم الحاجة لشراء أو بيع إضافي</li>
                    <li>إبلاغ فريق المبيعات بالتوقعات الجديدة</li>
                    <li>مراقبة العوامل الاقتصادية المؤثرة على أسعار الذهب</li>
                </ul>
            </div>

            <div style="background: #e9ecef; padding: 15px; border-radius: 5px; margin-top: 20px; text-align: center;">
                <small>
                    <strong>ملاحظة:</strong> هذه التوقعات مبنية على نماذج الذكاء الاصطناعي وتحليل البيانات التاريخية.
                    يُرجى استخدامها كمرجع مع مراعاة العوامل السوقية الأخرى.
                </small>
            </div>
        </div>

        <div class="footer">
            <p>تقرير تلقائي من نظام إدارة المجوهرات XAU</p>
            <p>تم إنشاؤه في: {{ now()->format('Y-m-d H:i:s') }}</p>
        </div>
    </div>
</body>
</html>
