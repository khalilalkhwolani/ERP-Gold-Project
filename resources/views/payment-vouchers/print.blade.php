<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>طباعة سند صرف</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html, body {
            width: 100%;
            height: 100%;
            font-family: 'Arial', sans-serif;
            direction: rtl;
            background: #fff;
        }

        @page {
            size: A4;
            margin: 0.5cm;
        }

        @media print {
            body {
                margin: 0;
                padding: 0;
            }

            .no-print {
                display: none !important;
            }

            .page {
                page-break-after: always;
            }
        }

        .print-controls {
            position: fixed;
            top: 20px;
            left: 20px;
            background: white;
            z-index: 1000;
            padding: 10px;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .print-btn {
            padding: 8px 16px;
            background: #041F28;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            margin-right: 10px;
        }

        .print-btn:hover {
            background: #0a2f3a;
        }

        .close-btn {
            padding: 8px 16px;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .close-btn:hover {
            background: #dc2626;
        }

        .document {
            width: 210mm;
            height: 297mm;
            margin: 0 auto;
            padding: 20mm;
            background: white;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            font-size: 11pt;
            line-height: 1.6;
            color: #000;
        }

        /* Header */
        .header {
            text-align: center;
            border-bottom: 3px solid #041F28;
            padding-bottom: 10mm;
            margin-bottom: 10mm;
        }

        .company-name {
            font-size: 16pt;
            font-weight: bold;
            color: #041F28;
            margin-bottom: 2mm;
        }

        .company-info {
            font-size: 9pt;
            color: #666;
            margin-bottom: 5mm;
        }

        .document-title {
            font-size: 14pt;
            font-weight: bold;
            color: #d4af37;
            margin: 5mm 0;
        }

        /* Main Content */
        .content {
            margin-bottom: 10mm;
        }

        .section {
            margin-bottom: 8mm;
        }

        .section-title {
            font-weight: bold;
            color: #041F28;
            border-bottom: 2px solid #d4af37;
            padding-bottom: 2mm;
            margin-bottom: 4mm;
            font-size: 11pt;
        }

        .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3mm;
            align-items: flex-start;
        }

        .col {
            flex: 1;
        }

        .col-label {
            font-weight: bold;
            color: #041F28;
            width: 35%;
            margin-left: 20px;
        }

        .col-value {
            width: 65%;
            border-bottom: 1px dotted #999;
            padding-bottom: 2mm;
            min-height: 6mm;
            display: flex;
            align-items: center;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin: 5mm 0;
        }

        .table th {
            background: #f8f9fa;
            border: 1px solid #e2e8f0;
            padding: 4mm;
            text-align: right;
            font-weight: bold;
            font-size: 9pt;
        }

        .table td {
            border: 1px solid #e2e8f0;
            padding: 4mm;
            text-align: right;
            font-size: 9pt;
        }

        .badge {
            display: inline-block;
            padding: 2mm 4mm;
            border-radius: 3px;
            font-size: 9pt;
            font-weight: bold;
        }

        .badge-primary {
            background: #041F28;
            color: white;
        }

        .badge-warning {
            background: #f59e0b;
            color: white;
        }

        .badge-success {
            background: #10b981;
            color: white;
        }

        .value-box {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.1) 0%, rgba(212, 175, 55, 0.05) 100%);
            border: 2px solid #d4af37;
            padding: 8mm;
            margin: 8mm 0;
            text-align: center;
            border-radius: 4px;
        }

        .value-amount {
            font-size: 18pt;
            font-weight: bold;
            color: #d4af37;
            margin: 3mm 0;
        }

        .value-label {
            font-size: 9pt;
            color: #666;
        }

        /* Signatures */
        .signatures {
            margin-top: 15mm;
            display: flex;
            justify-content: space-between;
            gap: 10mm;
        }

        .signature-block {
            flex: 1;
            text-align: center;
        }

        .signature-line {
            border-top: 1px solid #000;
            margin-top: 20mm;
            padding-top: 3mm;
            font-weight: bold;
            font-size: 9pt;
        }

        .signature-title {
            font-size: 9pt;
            color: #666;
            margin-top: 2mm;
        }

        /* Footer */
        .footer {
            border-top: 2px solid #041F28;
            padding-top: 5mm;
            margin-top: 10mm;
            text-align: center;
            font-size: 8pt;
            color: #666;
        }

        .print-info {
            text-align: center;
            font-size: 8pt;
            color: #999;
            margin-top: 3mm;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- Print Controls -->
    <div class="print-controls no-print">
        <button class="print-btn" onclick="window.print()">
            <i class="fas fa-print"></i> طباعة
        </button>
        <button class="close-btn" onclick="window.close()">إغلاق</button>
    </div>

    <!-- Document -->
    <div class="document">
        <!-- Header -->
        <div class="header">
            <div class="company-name">🏪 خزاتم</div>
            <div class="company-info">محل الذهب والمجوهرات</div>
            <div class="document-title">سند صرف</div>
        </div>

        <!-- Main Content -->
        <div class="content">
            <!-- Header Info -->
            <div class="section">
                <div class="row">
                    <div class="col">
                        <div class="col-label">رقم السند:</div>
                        <div class="col-value">_________________________</div>
                    </div>
                    <div class="col">
                        <div class="col-label">التاريخ:</div>
                        <div class="col-value">_________________________</div>
                    </div>
                </div>
            </div>

            <!-- From Section -->
            <div class="section">
                <div class="section-title">من حساب</div>
                <div class="row">
                    <div class="col">
                        <div class="col-label">اسم الحساب:</div>
                        <div class="col-value">_________________________</div>
                    </div>
                    <div class="col">
                        <div class="col-label">رقم الحساب:</div>
                        <div class="col-value">_________________________</div>
                    </div>
                </div>
            </div>

            <!-- To Section -->
            <div class="section">
                <div class="section-title">إلى حساب</div>
                <div class="row">
                    <div class="col">
                        <div class="col-label">اسم الحساب:</div>
                        <div class="col-value">_________________________</div>
                    </div>
                    <div class="col">
                        <div class="col-label">رقم الحساب:</div>
                        <div class="col-value">_________________________</div>
                    </div>
                </div>
            </div>

            <!-- Amount Section -->
            <div class="section">
                <div class="section-title">بيانات الصرف</div>
                <div class="value-box">
                    <div class="value-label">المبلغ المصروف</div>
                    <div class="value-amount">_________________________</div>
                    <div style="font-size: 9pt; color: #999; margin-top: 2mm;">
                        ريال يمني
                    </div>
                </div>
            </div>

            <!-- Details -->
            <div class="section">
                <div class="row">
                    <div class="col">
                        <div class="col-label">طريقة الصرف:</div>
                        <div class="col-value">_________________________</div>
                    </div>
                    <div class="col">
                        <div class="col-label">المرجع:</div>
                        <div class="col-value">_________________________</div>
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div class="section">
                <div class="section-title">الوصف/البيان</div>
                <div style="border: 1px solid #e2e8f0; padding: 6mm; min-height: 30mm; text-align: right; line-height: 1.8;">
                    _____________________________________________________________<br>
                    _____________________________________________________________<br>
                    _____________________________________________________________<br>
                    _____________________________________________________________
                </div>
            </div>

            <!-- Notes -->
            <div class="section">
                <div class="row">
                    <div class="col">
                        <div class="col-label">ملاحظات:</div>
                        <div class="col-value">_________________________</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Signatures -->
        <div class="signatures">
            <div class="signature-block">
                <div class="signature-line"></div>
                <div class="signature-title">المسؤول عن الحساب</div>
            </div>
            <div class="signature-block">
                <div class="signature-line"></div>
                <div class="signature-title">المحاسب</div>
            </div>
            <div class="signature-block">
                <div class="signature-line"></div>
                <div class="signature-title">المدير</div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>هذا السند صحيح من حيث البيان والمبلغ والتوقيعات</p>
            <div class="print-info">
                تم الطباعة: {{ now()->format('Y-m-d H:i:s') }}
            </div>
        </div>
    </div>
</body>
</html>
