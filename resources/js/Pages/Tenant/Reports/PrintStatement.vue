<script setup>
import { onMounted } from 'vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({ 
    transactions: Object,
    client: Object,
    filters: Object,
    company: Object
});

onMounted(() => {
    setTimeout(() => { window.print(); }, 1200);
});

const formatDate = (date) => date ? new Date(date).toLocaleDateString('ar-PS') : '-';
</script>

<template>
    <Head title="كشف حساب رسمي" />
    <div class="print-page font-['Tajawal'] text-right bg-white p-[1.5cm] min-h-screen relative text-slate-900" dir="rtl">
        
        <div class="flex justify-between items-start mb-16 border-b-[6px] border-slate-900 pb-8">
            <div class="flex gap-6 items-center">
                <div class="bg-slate-900 p-3 rounded-none">
                    <img :src="company.logo" class="h-16 w-16 brightness-0 invert object-contain" alt="Logo" />
                </div>
                <div>
                    <h1 class="text-3xl font-[1000] tracking-tighter text-slate-900 leading-none mb-2">{{ company.name }}</h1>
                    <div class="flex gap-4 text-[10px] font-black text-slate-500 uppercase tracking-widest">
                        <span>{{ company.address }}</span>
                        <span class="text-slate-300">|</span>
                        <span>{{ company.phone }}</span>
                    </div>
                </div>
            </div>
            <div class="text-left">
                <h2 class="text-5xl font-[1000] text-slate-100 leading-none mb-1 select-none">LEDGER</h2>
                <div class="inline-block bg-slate-100 px-4 py-1">
                    <span class="text-[11px] font-[1000] text-slate-900 uppercase tracking-[0.3em]">وثيقة ماليّة رسميّة</span>
                </div>
            </div>
        </div>

        <div class="flex mb-12 gap-12">
            <div class="flex-1">
                <p class="text-[9px] font-[1000] text-slate-400 uppercase tracking-[0.4em] mb-3">تفاصيل جهة الحساب</p>
                <h3 class="text-3xl font-[1000] text-slate-900 underline decoration-slate-200 decoration-4 underline-offset-8 mb-6">
                    {{ client ? client.name : (filters.client_id === 'general' ? 'الصندوق العام' : 'كافة الحسابات') }}
                </h3>
                <div class="grid grid-cols-2 gap-4">
                    <div class="border-r-2 border-slate-100 pr-4">
                        <p class="text-[9px] font-black text-slate-400 uppercase mb-1">من تاريخ</p>
                        <p class="text-sm font-black text-slate-700 tabular-nums">{{ filters.from_date }}</p>
                    </div>
                    <div class="border-r-2 border-slate-100 pr-4">
                        <p class="text-[9px] font-black text-slate-400 uppercase mb-1">إلى تاريخ</p>
                        <p class="text-sm font-black text-slate-700 tabular-nums">{{ filters.to_date }}</p>
                    </div>
                </div>
            </div>

            <div class="w-[300px] bg-slate-900 p-8 text-white relative overflow-hidden group">
                <div class="relative z-10">
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-6">الرصيد المستحق النهائي</p>
                    <div class="flex items-baseline gap-2">
                        <span class="text-5xl font-[1000] tabular-nums tracking-tighter">{{ transactions.final_balance }}</span>
                        <span class="text-sm font-bold opacity-50 uppercase">ils</span>
                    </div>
                </div>
                <div class="absolute -right-4 -bottom-4 text-white/5 rotate-12">
                    <span class="material-icons text-[120px]">payments</span>
                </div>
            </div>
        </div>

        <table class="w-full mb-16">
            <thead>
                <tr class="border-y-2 border-slate-900 text-slate-900">
                    <th class="py-5 px-4 text-[10px] font-black uppercase text-center w-32">Posting Date</th>
                    <th class="py-5 px-4 text-[10px] font-black uppercase text-right">Transaction Description</th>
                    <th class="py-5 px-4 text-[10px] font-black uppercase text-center w-28">Debit (+)</th>
                    <th class="py-5 px-4 text-[10px] font-black uppercase text-center w-28">Credit (-)</th>
                    <th class="py-5 px-4 text-[10px] font-black uppercase text-left w-36 bg-slate-50">Balance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 border-b-2 border-slate-900">
                <tr v-for="tx in transactions.items" :key="tx.id" class="break-inside-avoid">
                    <td class="py-5 px-4 text-center text-[11px] font-black text-slate-400 tabular-nums">{{ tx.posting_date }}</td>
                    <td class="py-5 px-4">
                        <div class="flex flex-col">
                            <span class="text-[13px] font-[1000] text-slate-800 leading-tight">{{ tx.description }}</span>
                            <span class="text-[8px] font-black text-slate-300 uppercase mt-1 tracking-tighter">Ref: TX-00{{ tx.id }} / Internal Ledger</span>
                        </div>
                    </td>
                    <td class="py-5 px-4 text-center text-[14px] font-[1000] tabular-nums">{{ tx.type === 'debit' ? tx.amount : '-' }}</td>
                    <td class="py-5 px-4 text-center text-[14px] font-[1000] tabular-nums">{{ tx.type === 'credit' ? tx.amount : '-' }}</td>
                    <td class="py-5 px-4 text-left font-[1000] text-[16px] tabular-nums bg-slate-50/50 italic tracking-tighter border-l border-slate-100">{{ tx.running_balance }}</td>
                </tr>
            </tbody>
        </table>

        <div class="flex justify-end mb-20 px-4">
            <div class="w-64 space-y-3">
                <div class="flex justify-between items-center text-xs">
                    <span class="font-black text-slate-400 uppercase">Opening Balance</span>
                    <span class="font-[1000] tabular-nums underline decoration-slate-200">{{ transactions.opening_balance }} ₪</span>
                </div>
                <div class="flex justify-between items-center text-xs pb-3 border-b border-slate-100">
                    <span class="font-black text-slate-400 uppercase">Period Movement</span>
                    <span class="font-[1000] tabular-nums">{{ transactions.period_movement }} ₪</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-20 px-10">
            <div class="text-center">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.3em] mb-12 italic">Prepared By</p>
                <div class="h-[2px] bg-slate-900 w-full mb-2"></div>
                <p class="text-[11px] font-[1000]">قسم المحاسبة المركزية</p>
            </div>
            <div class="flex justify-center items-center">
                <div class="w-24 h-24 border-2 border-double border-slate-100 rounded-full flex items-center justify-center opacity-40 grayscale rotate-12">
                     <span class="text-[8px] font-black text-slate-300 text-center uppercase leading-tight italic">Verified &<br>Authorized<br>Document</span>
                </div>
            </div>
            <div class="text-center">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.3em] mb-12 italic">Authorized Sign</p>
                <div class="h-[2px] bg-slate-900 w-full mb-2"></div>
                <p class="text-[11px] font-[1000]">إدارة الشؤون الماليّة</p>
            </div>
        </div>

        <div class="fixed bottom-12 left-[1.5cm] right-[1.5cm] border-t-4 border-slate-900 pt-4 flex justify-between items-center text-[9px] font-black text-slate-400 uppercase tracking-[0.2em]">
            <span>{{ company.name }} © 2026 - الكشف مُعتمد إلكترونياً ولا يحتاج لختم يدوي</span>
            <span class="bg-slate-900 text-white px-3 py-1 ml-[-1.5cm]">CONFIDENTIAL</span>
        </div>

    </div>
</template>

<style>
@page { size: A4; margin: 0; }

@media print {
    body { background: white !important; margin: 0; padding: 0; }
    .no-print { display: none !important; }
    
    .bg-slate-900 { background-color: #0f172a !important; -webkit-print-color-adjust: exact; }
    .bg-slate-100 { background-color: #f1f5f9 !important; -webkit-print-color-adjust: exact; }
    .bg-slate-50 { background-color: #f8fafc !important; -webkit-print-color-adjust: exact; }
    .text-white { color: #ffffff !important; }
    .text-slate-100 { color: #f1f5f9 !important; }
}

.tabular-nums { font-variant-numeric: tabular-nums; letter-spacing: -0.5px; }

/* إضافة أنيميشن بسيط للشاشة قبل الطباعة */
.print-page {
    animation: fadeIn 0.8s ease-out;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>