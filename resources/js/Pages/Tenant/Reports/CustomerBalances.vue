<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import * as XLSX from 'xlsx';
import { utils, writeFile } from 'xlsx';

const props = defineProps({
    customers: Array,
    grand_total: Number
});

const search = ref('');
const hideZeroBalances = ref(false); // فلتر الحسابات الصفرية

// التصحيح في الجزء بتاع الـ script
const filteredCustomers = computed(() => {
    return props.customers.filter(c => {
        // شرط البحث بالاسم أو الجوال
        const matchesSearch = c.name.toLowerCase().includes(search.value.toLowerCase()) || 
        (c.phone && c.phone.includes(search.value));
        
        const isNotZero = hideZeroBalances.value ? Math.abs(c.balance) > 0.01 : true; // شرط إخفاء الأرصدة الصفرية

        return matchesSearch && isNotZero;
    });
});

const formatCurr = (v) => new Intl.NumberFormat('ar-PS', { style: 'currency', currency: 'ILS' }).format(v);
// وظيفة التصدير لإكسل
const exportToExcel = () => {
    const dataToExport = filteredCustomers.value.map(c => ({
        "اسم العميل": c.name,
        "الجوال": c.phone || '---',
        "إجمالي مدين": c.total_debit || 0,
        "إجمالي دائن": c.total_credit || 0,
        "الرصيد الحالي": c.balance
    }));

    // نستخدم utils و writeFile مباشرة بدون كلمة XLSX.
    const ws = utils.json_to_sheet(dataToExport);
    const wb = utils.book_new();
    utils.book_append_sheet(wb, ws, "أرصدة العملاء");
    
    // تأكد من إضافة الامتداد .xlsx
    writeFile(wb, `تقرير_الأرصدة_${new Date().toLocaleDateString('en-GB')}.xlsx`);
};
</script>

<template>
    <Head title="أرصدة العملاء" />

    <AuthenticatedLayout>
        <div class="py-12 text-right" dir="rtl">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h2 class="text-2xl font-black text-gray-800">تقرير أرصدة العملاء الإجمالي</h2>
                        <p class="text-sm text-gray-500">مجموع ديون السوق: <span class="font-bold text-indigo-600">{{ formatCurr(grand_total) }}</span></p>
                    </div>
                    <button @click="exportToExcel" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 rounded-xl flex items-center gap-2 transition shadow-lg shadow-emerald-100 font-bold">
                         تصدير Excel
                    </button>
                </div>

                <div class="bg-white shadow-sm border border-gray-100 rounded-3xl overflow-hidden">
                    <div class="p-6 bg-gray-50/50 border-b border-gray-100 flex flex-wrap justify-between items-center gap-4">
                        <div class="relative w-full md:w-96">
                            <input v-model="search" type="text" placeholder="ابحث باسم العميل أو رقم الجوال..." 
                                   class="w-full border-gray-200 rounded-2xl pr-10 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                            <span class="absolute right-3 top-2.5 text-gray-400">🔍</span>
                        </div>

                        <label class="flex items-center gap-3 cursor-pointer group">
                            <input type="checkbox" v-model="hideZeroBalances" 
                                   class="w-5 h-5 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                            <span class="text-sm font-bold text-gray-600 group-hover:text-indigo-600 transition">إخفاء الحسابات المسواة (الصفرية)</span>
                        </label>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-slate-900 text-white text-xs uppercase tracking-wider text-right">
                                    <th class="p-5 font-bold">العميل</th>
                                    <th class="p-5 text-center font-bold">إجمالي السحبيات</th>
                                    <th class="p-5 text-center font-bold">إجمالي المدفوعات</th>
                                    <th class="p-5 text-left font-bold bg-slate-800">الرصيد النهائي</th>
                                    <th class="p-5 text-center font-bold">العمليات</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="client in filteredCustomers" :key="client.id" class="hover:bg-indigo-50/30 transition group">
                                    <td class="p-5">
                                        <div class="font-black text-gray-800 group-hover:text-indigo-700 transition">{{ client.name }}</div>
                                        <div class="text-xs text-gray-400">{{ client.phone || 'بدون رقم' }}</div>
                                    </td>
                                    <td class="p-5 text-center text-rose-500 font-mono font-bold">{{ formatCurr(client.total_debit || 0) }}</td>
                                    <td class="p-5 text-center text-emerald-500 font-mono font-bold">{{ formatCurr(client.total_credit || 0) }}</td>
                                    <td :class="['p-5 text-left font-mono font-black text-lg', client.balance > 0 ? 'text-rose-700' : 'text-emerald-700']">
                                        {{ formatCurr(client.balance) }}
                                    </td>
                                    <td class="p-5 text-center">
                                        <Link :href="route('clients.statement', client.id)" 
                                              class="inline-flex items-center px-4 py-2 bg-white border border-gray-200 rounded-xl text-xs font-bold text-gray-700 hover:bg-gray-50 shadow-sm transition">
                                            📊 كشف تفصيلي
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>