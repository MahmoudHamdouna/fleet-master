<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; direction: rtl; text-align: right; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #eee; padding: 10px; font-size: 12px; }
        th { background-color: #f8f9fa; }
        .header { text-align: center; margin-bottom: 30px; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 10px; }
        .total-box { background: #f0f0f0; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>كشف حساب مالي</h1>
        <p>الجهة: {{ $client ? $client->name : 'الصندوق العام' }}</p>
        <p>الفترة: من {{ $filters['from_date'] ?? 'البداية' }} إلى {{ $filters['to_date'] ?? 'اليوم' }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>التاريخ</th>
                <th>البيان</th>
                <th>مدين</th>
                <th>دائن</th>
                <th>الرصيد التراكمي</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="4">رصيد افتتاحي ما قبل الفترة</td>
                <td>{{ $opening_balance }}</td>
            </tr>
            @foreach($transactions as $tx)
            <tr>
                <td>{{ $tx->posting_date }}</td>
                <td>{{ $tx->description }}</td>
                <td>{{ $tx->type === 'debit' ? $tx->amount : '-' }}</td>
                <td>{{ $tx->type === 'credit' ? $tx->amount : '-' }}</td>
                <td>{{ $tx->running_balance }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-box">
                <td colspan="4 text-left">الرصيد الختامي الإجمالي</td>
                <td>{{ $final_balance }} ₪</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>