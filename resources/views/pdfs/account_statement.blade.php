<!DOCTYPE html>
<html dir="rtl">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        @font-face {
            font-family: 'Cairo';
            src: url("{{ storage_path('fonts/Cairo-Regular.ttf') }}") format("truetype");
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'Cairo';
            src: url("{{ storage_path('fonts/Cairo-Bold.ttf') }}") format("truetype");
            font-weight: bold;
        }

        body { 
            font-family: 'Cairo', sans-serif !important; 
            direction: rtl; 
            text-align: right; 
            font-size: 12px;
            color: #333;
            margin: 0;
            padding: 0;
            
        }

        .header { border-bottom: 3px solid #1e293b; padding-bottom: 10px; margin-bottom: 20px; }
        .company-name { font-size: 22px; font-weight: bold; color: #1e293b; }
        
        /* Summary Table */
        .summary-table { width: 100%; margin-bottom: 30px; border-collapse: collapse; }
        .summary-table td { padding: 15px; text-align: center; border: 1px solid #e2e8f0; width: 33.33%; }
        .summary-table .label { font-size: 10px; color: #64748b; margin-bottom: 5px; display: block; }
        .summary-table .value { font-size: 16px; font-weight: bold; }
        .final-balance { background: #1e293b; color: white; }

        /* Main Table */
        table.main-table { width: 100%; border-collapse: collapse; }
        table.main-table th { background: #f8fafc; padding: 10px; border-bottom: 2px solid #1e293b; font-size: 11px; text-align: right; }
        table.main-table td { padding: 10px; border-bottom: 1px solid #f1f5f9; font-size: 10px; }
        
        .debit { color: #e11d48; text-align: center; }
        .credit { color: #10b981; text-align: center; }
        .balance-cell { font-weight: bold; text-align: left; background-color: #fcfcfc; }

        /* Footer Signatures */
        .footer-signatures { margin-top: 50px; width: 100%; }
        .sig-box {
            width: 40%;
            text-align: center;
            border-top: 1px solid #333;
            padding-top: 10px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td style="text-align: right; border: none;">
                    <div class="company-name">النخبة للنقل والخدمات</div>
                    <p style="margin:2px 0 0 0;">كشف حساب مالي رسمي</p>
                </td>
                <td style="text-align: left; border: none; font-size: 10px;">
                    <p style="margin:0;">التاريخ: {{ date('Y/m/d') }}</p>
                    <p style="margin:5px 0 0 0;">الفترة: {{ $dates['from'] ?? 'البداية' }} - {{ $dates['to'] ?? 'تاريخه' }}</p>
                </td>
            </tr>
        </table>
    </div>

    <div style="margin-bottom: 15px;">
        <strong>إلى السيد المحترم: </strong> {{ $client_name }}
    </div>

    <table class="summary-table">
        <tr>
            <td>
                <span class="label">إجمالي مدين</span>
                <div class="value debit">{{ number_format($summary['total_debit'], 2) }}</div>
            </td>
            <td>
                <span class="label">إجمالي دائن</span>
                <div class="value credit">{{ number_format($summary['total_credit'], 2) }}</div>
            </td>
            <td class="final-balance">
                <span class="label" style="color:#cbd5e1">الرصيد النهائي</span>
                <div class="value">{{ number_format($summary['final_balance'], 2) }}</div>
            </td>
        </tr>
    </table>

    <table class="main-table">
        <thead>
            <tr>
                <th width="15%">التاريخ</th>
                <th width="45%">البيان</th>
                <th width="13%">مدين</th>
                <th width="13%">دائن</th>
                <th width="14%" style="text-align: left;">الرصيد</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transactions as $tr)
            <tr>
                <td>{{ $tr['date'] }}</td>
                <td>{{ $tr['description'] }}</td>
                <td class="debit">{{ $tr['debit'] > 0 ? number_format($tr['debit'], 2) : '-' }}</td>
                <td class="credit">{{ $tr['credit'] > 0 ? number_format($tr['credit'], 2) : '-' }}</td>
                <td class="balance-cell">{{ number_format($tr['balance'], 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="footer-signatures">
        <tr>
            <td class="sig-box">ختم وتوقيع المحاسب</td>
            <td width="20%"></td>
            <td class="sig-box">اعتماد الإدارة العامة</td>
        </tr>
    </table>
</body>
</html>