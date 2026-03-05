<script setup>
import { ref, computed, watch } from 'vue';
import { useForm, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    expenses: Array,
    categories: Object, // مجمعة من الـ Controller بـ groupBy('type')
    vehicles: Array,
    drivers: Array,
    stats: Object
});

// 1. الحالة المحلية لنوع المصروف المختار (الـ Tab النشط)
const activeTab = ref('office');

const form = useForm({
    title: '',
    expense_category_id: '',
    amount: '',
    expense_date: new Date().toISOString().substr(0, 10),
    vehicle_id: '',
    driver_id: '',
    is_paid: true,
    reference_no: '',
    notes: ''
});

// 2. فلترة التصنيفات بناءً على الـ Tab المختار
const filteredCategories = computed(() => {
    return props.categories[activeTab.value] || [];
});

// 3. تصفير الحقول المرتبطة عند تغيير الـ Tab (Senior Data Integrity)
watch(activeTab, () => {
    form.expense_category_id = '';
    form.vehicle_id = '';
    form.driver_id = '';
});

// 4. بطاقات الإحصائيات (Clean Data Structure)
const summaryCards = computed(() => [
    { label: 'إجمالي المدفوع', value: props.stats.total_paid, icon: 'payments', color: 'text-emerald-600', bg: 'bg-emerald-50' },
    { label: 'ذمم غير مدفوعة', value: props.stats.total_unpaid, icon: 'account_balance_wallet', color: 'text-rose-600', bg: 'bg-rose-50' },
    { label: 'عدد السندات', value: props.stats.count, icon: 'description', color: 'text-indigo-600', bg: 'bg-indigo-50' }
]);

const submit = () => {
    form.post(route('expenses.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('title', 'amount', 'notes', 'reference_no'),
    });
};
</script>

<template>
    <Head title="سندات الصرف" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] p-4 lg:p-10 text-right font-['Tajawal',sans-serif]" dir="rtl">
            
            <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                <div v-for="card in summaryCards" :key="card.label" 
                    class="bg-white p-6 rounded-[32px] border border-gray-100 shadow-sm flex items-center justify-between">
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">{{ card.label }}</p>
                        <p class="text-2xl font-[950] text-slate-800 mt-1">
                            {{ new Intl.NumberFormat().format(card.value) }} <span class="text-xs text-slate-400 font-bold">₪</span>
                        </p>
                    </div>
                    <div :class="[card.bg, card.color]" class="w-14 h-14 rounded-2xl flex items-center justify-center transition-transform hover:scale-110">
                        <span class="material-icons text-2xl">{{ card.icon }}</span>
                    </div>
                </div>
            </div>

            <div class="max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8">
                
                <div class="lg:col-span-4 space-y-6">
                    <div class="bg-white p-8 rounded-[40px] shadow-sm border border-gray-50 overflow-hidden relative">
                        <div class="mb-8">
                            <h2 class="text-xl font-[950] text-slate-800 tracking-tight">ترحيل سند صرف</h2>
                            <p class="text-xs text-slate-400 font-bold mt-1 uppercase tracking-tighter">إدارة التدفقات النقدية</p>
                        </div>

                        <form @submit.prevent="submit" class="space-y-6">
                            
                            <div>
                                <label class="text-[11px] font-black text-slate-500 mr-2 uppercase tracking-widest">1. تحديد الجهة</label>
                                <div class="grid grid-cols-3 gap-2 mt-2 bg-slate-100 p-1.5 rounded-[22px]">
                                    <button v-for="(label, type) in { office: 'إداري', vehicle: 'شاحنة', driver: 'سائق' }" 
                                        :key="type" type="button" @click="activeTab = type"
                                        :class="activeTab === type ? 'bg-white shadow-md text-indigo-600 scale-100' : 'text-slate-500 hover:text-slate-800 scale-95'"
                                        class="py-3 rounded-[18px] text-xs font-[900] transition-all duration-300">
                                        {{ label }}
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label class="text-[11px] font-black text-slate-500 mr-2 uppercase tracking-widest">2. نوع المصروف</label>
                                    <select v-model="form.expense_category_id" 
                                        class="w-full h-[56px] bg-slate-50 border-none rounded-2xl px-5 mt-2 font-bold text-slate-700 shadow-inner focus:ring-2 focus:ring-indigo-500/10 appearance-none cursor-pointer">
                                        <option value="">-- اختر التصنيف --</option>
                                        <option v-for="cat in filteredCategories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
                                    </select>
                                </div>

                                <transition name="slide-down">
                                    <div v-if="activeTab === 'vehicle'" class="p-4 bg-indigo-50/50 rounded-3xl border border-indigo-100 border-dashed">
                                        <label class="text-[10px] font-black text-indigo-500 mr-1 uppercase">رقم الشاحنة المرتبط</label>
                                        <select v-model="form.vehicle_id" class="w-full h-[48px] bg-white border-none rounded-xl px-4 mt-2 font-bold text-slate-700 shadow-sm focus:ring-2 focus:ring-indigo-500/10">
                                            <option value="">-- اختر الشاحنة --</option>
                                            <option v-for="v in vehicles" :key="v.id" :value="v.id">{{ v.plate_number }}</option>
                                        </select>
                                    </div>
                                    <div v-else-if="activeTab === 'driver'" class="p-4 bg-emerald-50/50 rounded-3xl border border-emerald-100 border-dashed">
                                        <label class="text-[10px] font-black text-emerald-500 mr-1 uppercase">اسم السائق المرتبط</label>
                                        <select v-model="form.driver_id" class="w-full h-[48px] bg-white border-none rounded-xl px-4 mt-2 font-bold text-slate-700 shadow-sm focus:ring-2 focus:ring-emerald-500/10">
                                            <option value="">-- اختر السائق --</option>
                                            <option v-for="d in drivers" :key="d.id" :value="d.id">{{ d.name }}</option>
                                        </select>
                                    </div>
                                </transition>
                            </div>

                            <div class="space-y-4 border-t border-slate-50 pt-6">
                                <div>
                                    <label class="text-[11px] font-black text-slate-500 mr-2 uppercase">3. التفاصيل المالية</label>
                                    <input v-model="form.title" type="text" placeholder="وصف المصروف..."
                                        class="w-full h-[56px] bg-slate-50 border-none rounded-2xl px-5 mt-2 font-bold shadow-inner focus:ring-2 focus:ring-indigo-500/10">
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <input v-model="form.amount" type="number" step="0.01" placeholder="المبلغ"
                                        class="h-[56px] bg-slate-50 border-none rounded-2xl px-5 font-[900] text-lg text-indigo-600 shadow-inner">
                                    <input v-model="form.expense_date" type="date"
                                        class="h-[56px] bg-slate-50 border-none rounded-2xl px-5 font-bold text-slate-500 shadow-inner">
                                </div>
                            </div>

                            <div @click="form.is_paid = !form.is_paid" 
                                class="flex items-center justify-between p-4 bg-slate-50 rounded-2xl cursor-pointer hover:bg-slate-100 transition-all border border-transparent hover:border-slate-200">
                                <div class="flex items-center gap-3">
                                    <span class="material-icons text-slate-400">{{ form.is_paid ? 'check_circle' : 'pending' }}</span>
                                    <span class="font-black text-xs text-slate-600">{{ form.is_paid ? 'مدفوع نقداً' : 'ذمة / غير مدفوع' }}</span>
                                </div>
                                <div :class="form.is_paid ? 'bg-indigo-600' : 'bg-slate-300'" class="w-10 h-6 rounded-full relative transition-all">
                                    <div :class="form.is_paid ? 'left-1' : 'left-5'" class="absolute top-1 w-4 h-4 bg-white rounded-full transition-all shadow-sm"></div>
                                </div>
                            </div>

                            <button :disabled="form.processing" 
                                class="w-full bg-slate-900 text-white h-[64px] rounded-[24px] font-[900] text-xs uppercase tracking-[0.2em] shadow-xl shadow-slate-200 hover:bg-indigo-600 transition-all active:scale-95 disabled:opacity-50 flex items-center justify-center gap-3">
                                <span class="material-icons text-sm">auto_awesome</span>
                                {{ form.processing ? 'جاري الحفظ...' : 'ترحيل السند' }}
                            </button>
                        </form>
                    </div>
                </div>

                <div class="lg:col-span-8 space-y-4">
                    <div class="bg-white rounded-[40px] shadow-sm border border-gray-50 overflow-hidden min-h-[600px] flex flex-col">
                        <div class="p-8 border-b border-slate-50 flex justify-between items-center bg-white/50 backdrop-blur-md sticky top-0 z-10">
                            <h3 class="font-[950] text-slate-800 text-lg">سجل المصاريف الأخير</h3>
                            <div class="flex gap-2">
                                <span class="text-[10px] bg-indigo-50 text-indigo-600 px-4 py-1.5 rounded-full font-black uppercase tracking-widest">
                                    {{ expenses.length }} عملية
                                </span>
                            </div>
                        </div>
                        
                        <div class="overflow-x-auto">
                            <table class="w-full text-right border-collapse">
                                <thead class="bg-slate-50/50">
                                    <tr>
                                        <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-widest">التفاصيل</th>
                                        <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">التصنيف</th>
                                        <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-widest text-left">المبلغ الصافي</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <tr v-for="exp in expenses" :key="exp.id" class="hover:bg-slate-50/50 transition-all group">
                                        <td class="p-6">
                                            <p class="text-[10px] font-black text-indigo-400 mb-1 tracking-widest">{{ exp.expense_date }}</p>
                                            <p class="font-bold text-slate-800">{{ exp.title }}</p>
                                            <div class="flex items-center gap-2 mt-2" v-if="exp.vehicle || exp.driver">
                                                <span class="w-1 h-1 bg-slate-200 rounded-full"></span>
                                                <span class="text-[11px] font-bold text-slate-400">
                                                    {{ exp.vehicle ? '🚛 ' + exp.vehicle.plate_number : '👤 ' + exp.driver.name }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="p-6 text-center">
                                            <span class="bg-white border border-slate-100 shadow-sm text-slate-600 px-4 py-1.5 rounded-xl text-[10px] font-[900] uppercase tracking-tighter">
                                                {{ exp.category.name }}
                                            </span>
                                        </td>
                                        <td class="p-6 text-left">
                                            <p class="text-2xl font-[950] text-slate-900 tracking-tighter">{{ exp.amount }} <small class="text-xs">₪</small></p>
                                            <div class="flex items-center justify-end gap-1 mt-1">
                                                <div :class="exp.is_paid ? 'bg-emerald-500' : 'bg-rose-500'" class="w-1.5 h-1.5 rounded-full animate-pulse"></div>
                                                <span :class="exp.is_paid ? 'text-emerald-600' : 'text-rose-600'" class="text-[10px] font-[900] uppercase">
                                                    {{ exp.is_paid ? 'كاش' : 'ذمة' }}
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.slide-down-enter-active, .slide-down-leave-active { transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); }
.slide-down-enter-from, .slide-down-leave-to { opacity: 0; transform: translateY(-20px); }

::-webkit-scrollbar { width: 6px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
</style>