// AccountStatementTemplate.js

export const getStatementTemplate = (data, dates) => {
    const transactions = data.transactions || [];
    const fileName = `كشف_حساب_${data.client_name}_${dates.from || 'البداية'}_إلى_${dates.to || 'اليوم'}`;

    const format = (num) => new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(Math.abs(num || 0));

    const formatDate = (dateStr) => {
        if (!dateStr) return '-';
        const d = new Date(dateStr);
        return d.toLocaleDateString('en-GB');
    };

    const rows = transactions.map((tr, index) => `
        <tr class="${index % 2 === 0 ? 'even' : ''}">
            <td class="col-date">${formatDate(tr.date)}</td>
            <td class="col-desc">
                <div class="main-text">${tr.description}</div>
                <div class="sub-text italic">رقم المرجع: #REF-${tr.ref}</div>
            </td>
            <td class="col-money debit">${tr.debit > 0 ? format(tr.debit) : '-'}</td>
            <td class="col-money credit">${tr.credit > 0 ? format(tr.credit) : '-'}</td>
            <td class="col-money balance">${format(tr.balance)}</td>
        </tr>
    `).join('');

    return `
    <!DOCTYPE html>
    <html dir="rtl">
    <head>
        <meta charset="UTF-8">
        <title>${fileName}</title>
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Noto+Kufi+Arabic:wght@400;500;700;800&display=swap');
            
            @page {
                size: A4;
                margin: 1.5cm;
            }

            html, body { height: 100%; margin: 0; padding: 0; }

            body { 
                font-family: 'Noto Kufi Arabic', sans-serif; 
                color: #1e293b; 
                background: white; 
                line-height: 1.5;
                display: flex;
                flex-direction: column;
                -webkit-print-color-adjust: exact; 
                print-color-adjust: exact;
            }

            .content-wrapper { flex: 1 0 auto; padding: 20px; }

            .header { 
                display: flex; justify-content: space-between; align-items: flex-start; 
                border-bottom: 4px solid #0f172a; padding-bottom: 20px; margin-bottom: 30px; 
            }
            .brand h1 { margin: 0; font-size: 24px; font-weight: 800; color: #0f172a; }
            
            .summary-table {
                width: 100%; display: table; border: 1px solid #e2e8f0; border-radius: 12px;
                overflow: hidden; margin-bottom: 30px; border-spacing: 0;
            }
            .summary-cell {
                display: table-cell; padding: 15px; text-align: center; border-left: 1px solid #e2e8f0; background: #fdfdfd;
            }
            .summary-cell:last-child {
                border-left: none; background: #0f172a !important; color: white !important;
            }
            .summary-cell label { display: block; font-size: 9px; font-weight: 800; color: #64748b; margin-bottom: 5px; }
            .summary-cell .val { font-size: 18px; font-weight: 800; font-family: 'Courier New', monospace; }

            table.main-table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 50px; }
            th { 
                padding: 12px; font-size: 11px; font-weight: 800; color: #475569; 
                border-bottom: 2px solid #0f172a; text-align: right; background: #f8fafc;
            }
            td { padding: 12px; font-size: 11px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
            tr.even { background-color: #fafafa; }

            .col-date { width: 14%; } .col-desc { width: 44%; } .col-money { width: 14%; text-align: left !important; font-family: 'Courier New', monospace; font-size: 14px; font-weight: 700; }
            .col-balance { width: 14%; text-align: left !important; font-family: 'Courier New', monospace; font-size: 14px; font-weight: 900; background: #f8fafc !important; }

            .debit { color: #e11d48; } .credit { color: #10b981; }
            .main-text { font-weight: 700; color: #0f172a; }

            /* الحل السحري للتوقيع في آخر صفحة فقط وفي الأسفل */
            .footer-signatures {
                flex-shrink: 0;
                margin-top: auto; /* يدفع الحاوية للأسفل */
                padding: 40px 0 20px 0;
                display: flex;
                justify-content: space-between;
                width: 100%;
                page-break-inside: avoid;
            }

            .sig-box {
                text-align: center; width: 220px; border-top: 2px solid #0f172a;
                padding-top: 10px; font-size: 13px; font-weight: 800; color: #0f172a;
            }

            @media print {
                body, html { height: 98%; } /* يضمن تمدد الجسم لآخر الورقة */
                .footer-signatures { position: relative; bottom: 0; }
            }
        </style>
    </head>
    <body>
        <div class="content-wrapper">
            <div class="header">
                <div class="brand">
                    <h1>النخبة للنقل والخدمات اللوجستية</h1>
                    <p>قسم الإدارة المالية - كشف حساب رسمي معتمد</p>
                </div>
                <div class="meta-info" style="text-align: left; font-size: 11px;">
                    <div>تاريخ الإصدار: <strong>${new Date().toLocaleDateString('ar-PS')}</strong></div>
                    <div>النطاق: <strong>${dates.from || 'من البداية'}</strong> - <strong>${dates.to || 'اليوم'}</strong></div>
                </div>
            </div>

            <div style="margin-bottom: 20px;">
                <span style="font-size: 11px; color: #64748b; font-weight: 800;">السيد المحترم:</span>
                <div style="font-size: 20px; font-weight: 800; color: #0f172a;">${data.client_name}</div>
            </div>

            <div class="summary-table">
                <div class="summary-cell"><label>إجمالي مدين (+)</label><div class="val">${format(data.summary.total_debit)}</div></div>
                <div class="summary-cell"><label>إجمالي دائن (-)</label><div class="val">${format(data.summary.total_credit)}</div></div>
                <div class="summary-cell"><label>الرصيد النهائي</label><div class="val">${format(data.summary.final_balance)}</div></div>
            </div>

            <table class="main-table">
                <thead>
                    <tr>
                        <th class="col-date">التاريخ</th><th class="col-desc">البيان</th>
                        <th class="col-money">مدين</th><th class="col-money">دائن</th>
                        <th class="col-balance">الرصيد</th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>
        </div>

        <div class="footer-signatures">
            <div class="sig-box">ختم وتوقيع المحاسب</div>
            <div class="sig-box">اعتماد الإدارة العامة</div>
        </div>

        <script>
            window.onload = () => {
                document.title = "${fileName}";
                setTimeout(() => { window.print(); }, 500);
            };
        </script>
    </body>
    </html>
    `;
};