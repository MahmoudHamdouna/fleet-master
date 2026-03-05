<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    client: Object,
    transactions: Array,
    opening_balance: Number,
    filters: Object,
    is_print_mode: Boolean
});

const form = useForm({
    from: props.filters.from,
    to: props.filters.to,
});

// دالة تنسيق العملة مع معالجة الأرقام لضمان عدم ظهور "ليس رقماً"
const formatCurr = (value) => {
    const num = parseFloat(value);
    if (isNaN(num)) return '0.00 ₪';
    return new Intl.NumberFormat('ar-PS', { style: 'currency', currency: 'ILS' }).format(num);
};

// دالة تنسيق التاريخ من الصيغة المعقدة إلى YYYY-MM-DD
const formatDate = (dateString) => {
    if (!dateString) return '---';
    const date = new Date(dateString);
    return date.toISOString().split('T')[0]; // ستتحول من 2026-02-22T23... إلى 2026-02-22
};

const submitFilter = () => {
    form.get(route('clients.statement', props.client.id), { preserveState: true });
};

const printPage = () => {
    const url = route('clients.statement', props.client.id) + `?print=1&from=${form.from}&to=${form.to}`;
    window.open(url, '_blank');
};

// حساب الإجمالي النهائي من آخر حركة
const finalBalance = props.transactions.length > 0 
    ? props.transactions[props.transactions.length - 1].running_balance 
    : props.opening_balance;

if (props.is_print_mode) {
    setTimeout(() => { window.print(); window.close(); }, 1000);
}
</script>

<template>
    <Head :title="'كشف حساب: ' + client.name" />

    <component :is="is_print_mode ? 'div' : AuthenticatedLayout">
        <div :class="{'p-6 bg-slate-50 min-h-screen': !is_print_mode, 'bg-white p-0': is_print_mode}" dir="rtl">
            
            <div v-if="!is_print_mode" class="max-w-6xl mx-auto mb-6 no-print text-right">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 flex flex-wrap items-end justify-between gap-4">
                    <div class="flex gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">من تاريخ</label>
                            <input type="date" v-model="form.from" class="border-slate-200 rounded-lg text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">إلى تاريخ</label>
                            <input type="date" v-model="form.to" class="border-slate-200 rounded-lg text-sm">
                        </div>
                        <button @click="submitFilter" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 transition self-end">تحديث</button>
                    </div>
                    <button @click="printPage" class="bg-slate-800 text-white px-6 py-2 rounded-lg flex items-center gap-2">طباعة الكشف الرسمي</button>
                </div>
            </div>

            <div :class="['max-w-5xl mx-auto bg-white overflow-hidden', is_print_mode ? '' : 'rounded-3xl border shadow-lg']">
                <div class="p-8 border-b-8 border-indigo-600 bg-slate-50/50 flex justify-between items-start text-right">
                    <div>
                        <h1 class="text-3xl font-black text-slate-900">شركة ذكاء للنقل</h1>
                        <p class="text-indigo-600 font-bold mt-2 text-sm italic">Smart Logistics Solutions</p>
                    </div>
                    <div class="text-left">
                        <div class="bg-indigo-600 text-white px-4 py-1 rounded font-bold mb-2">كشف حساب مالي</div>
                        <p class="text-[10px] text-slate-400">تاريخ الاستخراج: {{ new Date().toLocaleDateString('ar-EG') }}</p>
                    </div>
                </div>

                <div class="p-8 md:p-12 text-right">
                    <div class="flex justify-between items-end mb-10 border-r-4 border-indigo-200 pr-4">
                        <div>
                            <span class="text-[10px] text-slate-400 font-bold uppercase">العميل:</span>
                            <h2 class="text-2xl font-black text-slate-800">{{ client.name }}</h2>
                            <p class="text-sm text-slate-500">{{ client.phone }} | {{ client.address }}</p>
                        </div>
                        <div class="text-left">
                            <span class="text-[10px] text-slate-400 font-bold uppercase">الفترة:</span>
                            <p class="text-sm font-bold text-slate-700">{{ form.from }} <span class="text-indigo-300">⬅</span> {{ form.to }}</p>
                        </div>
                    </div>

                    <div class="border rounded-xl overflow-hidden shadow-sm">
                        <table class="w-full text-right">
                            <thead>
                                <tr class="bg-slate-900 text-white text-xs">
                                    <th class="p-4">التاريخ</th>
                                    <th class="p-4">البيان والتفاصيل</th>
                                    <th class="p-4 text-center">مدين (+)</th>
                                    <th class="p-4 text-center">دائن (-)</th>
                                    <th class="p-4 text-left bg-slate-800">الرصيد التراكمي</th>
                                </tr>
                            </thead>
                            <tbody class="text-sm">
                                <tr class="bg-slate-50 font-bold italic text-slate-600 border-b">
                                    <td class="p-4">---</td>
                                    <td class="p-4">رصيد مدور من فترة سابقة</td>
                                    <td colspan="2" class="p-4"></td>
                                    <td class="p-4 text-left font-mono">{{ formatCurr(opening_balance) }}</td>
                                </tr>

                                <tr v-for="row in transactions" :key="row.id" class="border-b hover:bg-slate-50/50">
                                    <td class="p-4 font-mono text-xs text-slate-500">
                                        {{ formatDate(row.transaction_date || row.date || row.created_at) }}
                                    </td>
                                    <td class="p-4">
                                        <div class="font-bold text-slate-800">{{ row.description }}</div>
                                        <div v-if="row.notes" class="text-[10px] text-slate-400">{{ row.notes }}</div>
                                    </td>
                                    <td class="p-4 text-center text-rose-600 font-bold">{{ row.type === 'debit' ? formatCurr(row.amount) : '--' }}</td>
                                    <td class="p-4 text-center text-emerald-600 font-bold">{{ row.type === 'credit' ? formatCurr(row.amount) : '--' }}</td>
                                    <td class="p-4 text-left font-mono font-bold text-slate-900 bg-slate-50/30">
                                        {{ formatCurr(row.running_balance) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-8 flex justify-end">
                        <div class="w-72 bg-indigo-50 p-4 rounded-xl border border-indigo-100">
                            <div class="flex justify-between items-center">
                                <span class="text-indigo-900 font-bold">إجمالي الحساب:</span>
                                <span class="font-black text-xl text-indigo-700" dir="ltr">{{ formatCurr(finalBalance) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="is_print_mode" class="p-12 mt-10 grid grid-cols-2 gap-20 text-center border-t border-dashed">
                    <div><p class="text-xs text-slate-400 mb-16">توقيع المحاسب</p><div class="border-b w-40 mx-auto"></div></div>
                    <div><p class="text-xs text-slate-400 mb-16">ختم الشركة</p><div class="border-b w-40 mx-auto"></div></div>
                </div>
            </div>
        </div>
    </component>
</template>

<style>
@media print {
    .no-print { display: none !important; }
    body { background: white !important; }
    @page { size: A4; margin: 1cm; }
}
</style>