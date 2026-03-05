<script setup>
import { onMounted } from 'vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    client: Object,
    transactions: Array,
    summary: Object,
    dates: Object,
});

const pageTitle = "كشف حساب - " + props.client.name;

// دالة تنسيق التاريخ ليكون YYYY/MM/DD
const formatDate = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}/${month}/${day}`;
};

// دالة تنسيق الأرقام بخانتين عشريتين
const formatNumber = (value) => {
    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(value || 0);
};

onMounted(() => {
    setTimeout(() => {
        window.print();
    }, 1000);
});
</script>
<template>
    <Head :title="pageTitle" />

    <div class="official-document" dir="rtl">
        <div class="watermark-overlay">النخبة للنقل</div>

        <table class="page-layout">
            <thead>
                <tr>
                    <td>
                        <div class="doc-header">
                            <div class="header-top">
                                <div class="right-col">
                                    <div class="main-logo">ELITE</div>
                                    <div class="company-info">
                                        <h1>النخبة للنقل والخدمات اللوجستية</h1>
                                        <p>المقر الرئيسي - قسم الإدارة المالية</p>
                                    </div>
                                </div>
                                <div class="left-col">
                                    <div class="doc-type-badge">وثيقة مالية رسمية</div>
                                    <div class="meta-data">
                                        <p><span>التاريخ:</span> {{ formatDate(new Date()) }}</p>
                                        <p><span>المرجع:</span> ACC-{{ Math.floor(Math.random() * 90000) + 10000 }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="header-bottom">
                                <div class="client-info-card">
                                    <span class="label">إلى المكرم/</span>
                                    <div class="client-name">{{ client.name }}</div>
                                </div>
                                <div class="period-box">
                                    <span>عن الفترة من: <b>{{ dates?.from ? formatDate(dates.from) : 'التأسيس' }}</b></span>
                                    <span>إلى تاريخ: <b>{{ dates?.to ? formatDate(dates.to) : 'تاريخه' }}</b></span>
                                </div>
                            </div>
                        </div>

                        <div class="summary-strip">
                            <div class="strip-item">
                                <span class="s-label">إجمالي المدين</span>
                                <span class="s-value debit">{{ formatNumber(summary.total_debit) }}</span>
                            </div>
                            <div class="strip-item separator"></div>
                            <div class="strip-item">
                                <span class="s-label">إجمالي الدائن</span>
                                <span class="s-value credit">{{ formatNumber(summary.total_credit) }}</span>
                            </div>
                            <div class="strip-item separator"></div>
                            <div class="strip-item highlight">
                                <span class="s-label">صافي الرصيد المستحق</span>
                                <span class="s-value">{{ formatNumber(summary.final_balance) }}</span>
                            </div>
                        </div>
                    </td>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>
                        <div class="table-container">
                            <table class="statement-table">
                                <thead>
                                    <tr>
                                        <th width="120">التاريخ</th>
                                        <th>البيان والتفاصيل المالية</th>
                                        <th width="110">مدين (+)</th>
                                        <th width="110">دائن (-)</th>
                                        <th width="120">الرصيد التراكمي</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(tr, index) in transactions" :key="index">
                                        <td class="col-date">{{ formatDate(tr.date) }}</td>
                                        <td class="col-desc">{{ tr.description }}</td>
                                        <td class="col-num text-debit">{{ tr.debit > 0 ? formatNumber(tr.debit) : '-' }}</td>
                                        <td class="col-num text-credit">{{ tr.credit > 0 ? formatNumber(tr.credit) : '-' }}</td>
                                        <td class="col-num col-balance">{{ formatNumber(tr.balance) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </td>
                </tr>
            </tbody>

            <tfoot>
                <tr>
                    <td><div class="footer-spacer"></div></td>
                </tr>
            </tfoot>
        </table>

        <div class="fixed-footer-signatures">
            <div class="sig-container">
                <div class="sig-box">
                    <p>المحاسب المعتمد</p>
                    <div class="signature-line"></div>
                </div>
                <div class="official-seal">
                    <div class="seal-inner">
                        ختم الاعتماد الرسمي<br>
                        OFFICIAL SEAL
                    </div>
                </div>
                <div class="sig-box">
                    <p>المصادقة الإدارية</p>
                    <div class="signature-line"></div>
                </div>
            </div>
            <div class="legal-bar">
                هذا الكشف صادر عن الأنظمة الإلكترونية لشركة النخبة ويعد وثيقة رسمية ملزمة للطرفين.
            </div>
        </div>
    </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap');

/* تنسيق الصفحة الرسمي */
@media print {
    @page { 
        margin: 0; 
        size: A4;
    }
    body { margin: 0; }
    .official-document { padding: 1.5cm 1cm; }
    /* إخفاء أي روابط أو تذييلات متصفح */
    header, footer, .no-print { display: none; }
}

.official-document {
    width: 100%;
    min-height: 297mm;
    font-family: 'Cairo', sans-serif !important;
    color: #1a1e26;
    background: #fff;
    position: relative;
    box-sizing: border-box;
}

/* العلامة المائية */
.watermark-overlay {
    position: fixed;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%) rotate(-35deg);
    font-size: 120px; font-weight: 800;
    color: rgba(226, 232, 240, 0.2);
    white-space: nowrap; pointer-events: none; z-index: 0;
}

.page-layout { width: 100%; border-collapse: collapse; position: relative; z-index: 1; }

/* الهيدر */
.doc-header { border-bottom: 3px solid #1a1e26; padding-bottom: 20px; margin-bottom: 30px; }
.header-top { display: flex; justify-content: space-between; align-items: flex-start; }
.main-logo { 
    background: #1a1e26; color: #fff; padding: 10px 20px; 
    font-size: 30px; font-weight: 800; border-radius: 4px; letter-spacing: 2px;
}
.company-info h1 { font-size: 22px; font-weight: 800; margin: 10px 0 0 0; }
.company-info p { font-size: 12px; color: #64748b; margin: 0; }

.doc-type-badge { 
    background: #f1f5f9; border-right: 5px solid #1a1e26; 
    padding: 5px 15px; font-weight: 700; font-size: 14px; text-align: left;
}
.meta-data { margin-top: 10px; font-size: 12px; text-align: left; color: #475569; }
.meta-data span { font-weight: 700; color: #1a1e26; }

.header-bottom { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 30px; }
.client-info-card .label { font-size: 12px; color: #64748b; font-weight: 600; }
.client-name { font-size: 26px; font-weight: 800; color: #1a1e26; border-bottom: 2px solid #e2e8f0; padding-bottom: 5px; }
.period-box { font-size: 12px; color: #475569; background: #f8fafc; padding: 10px; border-radius: 6px; }

/* الملخص */
.summary-strip { 
    display: flex; background: #1a1e26; color: #fff; 
    padding: 20px; border-radius: 8px; margin-bottom: 40px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}
.strip-item { flex: 1; text-align: center; }
.strip-item.separator { flex: 0; width: 1px; background: rgba(255,255,255,0.2); margin: 0 15px; }
.s-label { display: block; font-size: 11px; text-transform: uppercase; margin-bottom: 5px; opacity: 0.8; }
.s-value { font-size: 20px; font-weight: 700; font-family: 'monospace'; }
.debit { color: #fda4af; } /* وردي خفيف للمدين */
.credit { color: #6ee7b7; } /* أخضر خفيف للدائن */

/* الجدول */
.statement-table { width: 100%; border-collapse: collapse; }
.statement-table th { 
    background: #f8fafc; color: #1a1e26; padding: 12px; 
    font-size: 12px; font-weight: 800; border-bottom: 2px solid #1a1e26; text-align: right;
}
.statement-table td { padding: 12px 10px; border-bottom: 1px solid #f1f5f9; font-size: 12px; }
.col-date { color: #64748b; font-weight: 600; }
.col-desc { font-weight: 600; color: #1e293b; }
.col-num { font-family: 'Courier New', monospace; font-weight: 700; font-size: 13px; text-align: center; }
.text-debit { color: #be123c; }
.text-credit { color: #047857; }
.col-balance { background: #f8fafc; font-weight: 800; text-align: left !important; padding-left: 20px !important; }

/* التواقيع الثابتة */
.footer-spacer { height: 180px; } /* حجز مساحة في الجدول */
.fixed-footer-signatures {
    position: fixed; bottom: 0; left: 0; right: 0;
    height: 180px; background: white; padding: 20px 1.5cm;
    display: flex; flex-direction: column; justify-content: flex-end;
}
.sig-container { display: flex; justify-content: space-between; align-items: flex-end; padding-bottom: 15px; }
.sig-box { width: 220px; text-align: center; }
.sig-box p { font-weight: 800; font-size: 14px; margin-bottom: 50px; color: #1a1e26; }
.signature-line { border-top: 2px solid #1a1e26; width: 100%; }

.official-seal {
    width: 100px; height: 100px; border: 2px solid #cbd5e1; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    text-align: center; font-size: 10px; font-weight: 700; color: #94a3b8;
    transform: rotate(-15deg); border-style: double; border-width: 4px;
}
.legal-bar { 
    background: #1a1e26; color: #fff; text-align: center; 
    font-size: 10px; padding: 6px; border-radius: 4px; font-weight: 600;
}

/* إعدادات تكرار الهيدر */
thead { display: table-header-group; }
tfoot { display: table-footer-group; }
</style>