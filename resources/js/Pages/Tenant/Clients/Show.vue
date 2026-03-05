<script setup>
import AppLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import Swal from 'sweetalert2';

const props = defineProps({
    client: Object,
    transactions: Object,
    financial_summary: Object,
    filters: Object
});

// إعدادات المودال والنموذج
const showModal = ref(false);

const form = useForm({
    client_id: props.client.id, // حقن رقم العميل تلقائياً
    amount: '',
    payment_date: new Date().toISOString().substr(0, 10),
    method: 'cash',
    reference_number: '',
    notes: '',
});

const toast = ref({ show: false, message: '', type: 'success' });

const triggerToast = (msg, type = 'success') => {
    toast.value.show = false; // إعادة ضبط في حال كان هناك توست ظاهر
    setTimeout(() => {
        toast.value = { show: true, message: msg, type: type };
    }, 100);

    // إغلاق تلقائي بعد 4 ثواني
    setTimeout(() => {
        toast.value.show = false;
    }, 4000);
};
// سنغير دالة الـ submitPayment لتستخدم الـ Toast الجديد
const submitPayment = () => {
    const formattedDate = form.payment_date instanceof Date 
        ? form.payment_date.toISOString().substr(0, 10) 
        : form.payment_date;

    form.transform((data) => ({
        ...data,
        payment_date: formattedDate
    })).post(route('payments.store'), {
        onSuccess: () => {
            showModal.value = false;
            form.reset('amount', 'reference_number', 'notes');
            triggerToast('تم تسجيل السند المالي وتحديث الحساب بنجاح', 'success');
        },
        onError: () => triggerToast('فشلت العملية، يرجى التحقق من المدخلات', 'error')
    });
};

// تعريف متغيرات الفلترة
const fromDate = ref(props.filters?.from_date || '');
const toDate = ref(props.filters?.to_date || '');

// دالة الفلترة الشاملة
const applyFilters = () => {
    router.get(route('clients.show', props.client.id), {
        from_date: fromDate.value,
        to_date: toDate.value,
        filter: props.filters?.type || 'all'
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    });
};

// دالة تغيير نوع الحركة
const changeType = (type) => {
    router.get(route('clients.show', props.client.id), { 
        filter: type,
        from_date: fromDate.value,
        to_date: toDate.value 
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true
    });
};

const resetFilters = () => {
    fromDate.value = '';
    toDate.value = '';
    router.get(route('clients.show', props.client.id));
};

const printNow = () => {
    window.open(route('clients.print', { 
        client: props.client.id, 
        from_date: fromDate.value, 
        to_date: toDate.value,     
        filter: props.filters?.type || 'all' 
    }), '_blank');
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('ar-PS', {
        style: 'decimal',
        minimumFractionDigits: 2
    }).format(Math.abs(value));
};

</script>

<template>
    <AppLayout title="الملف المالي للعميل">
        <template #header>
            <div class="flex items-center gap-3 py-1">
                <div class="w-1 h-8 bg-indigo-600 rounded-full"></div>
                <div>
                    <h2 class="font-black text-xl text-slate-800 tracking-tight leading-none">
                        كشف الحساب التفصيلي
                    </h2>
                    <p class="text-[10px] text-slate-400 font-bold mt-1 uppercase tracking-tighter">
                        إدارة الشركاء > {{ client.name }}
                    </p>
                </div>
            </div>
        </template>

        <div class="py-8 px-4 md:px-8 bg-[#F8FAFC] font-tajawal text-right min-h-screen" dir="rtl">
            <div class="max-w-7xl mx-auto">
                
                <div class="bg-slate-900 rounded-[45px] p-8 md:p-10 mb-10 relative overflow-hidden shadow-[0_40px_80px_-15px_rgba(15,23,42,0.3)] border border-slate-800">
                    <div class="absolute top-[-20%] left-[-10%] w-96 h-96 bg-indigo-500/10 blur-[120px] rounded-full"></div>
                    
                    <div class="relative z-10 flex flex-col lg:flex-row justify-between items-center gap-8">
                        <div class="flex items-center gap-8">
                            <div class="relative group">
                                <div class="absolute -inset-1 bg-gradient-to-tr from-indigo-500 to-emerald-500 rounded-[35px] blur opacity-30 group-hover:opacity-60 transition duration-1000"></div>
                                <div class="relative w-28 h-28 rounded-[32px] bg-slate-800 border border-white/10 flex items-center justify-center text-5xl font-black text-white shadow-2xl transition-transform group-hover:scale-105">
                                    {{ client.name.charAt(0) }}
                                </div>
                            </div>
                            
                            <div>
                                <div class="flex items-center gap-4 mb-3">
                                    <h1 class="text-3xl md:text-5xl font-black text-white tracking-tighter">{{ client.name }}</h1>
                                    <span class="bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-[10px] px-4 py-1.5 rounded-full font-black tracking-widest uppercase">حساب نشط</span>
                                </div>
                                <div class="flex flex-wrap gap-4 items-center">
                                    <span class="flex items-center gap-2 text-indigo-300 font-black bg-white/5 border border-white/5 px-5 py-2 rounded-2xl text-xs backdrop-blur-md">
                                        <i class="material-icons text-sm">verified_user</i>
                                        المسؤول: {{ client.contact_person || 'غير محدد' }}
                                    </span>
                                    <span class="text-slate-400 flex items-center gap-2 text-sm font-bold opacity-80">
                                        <i class="material-icons text-sm text-rose-500">location_on</i>
                                        {{ client.address || 'غزة، فلسطين' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-4 w-full lg:w-auto self-end lg:self-center">
                            <button @click="printNow" class="flex-1 lg:flex-none bg-white/5 hover:bg-rose-500 hover:text-white border border-white/10 text-white px-8 py-5 rounded-[25px] font-black transition-all flex items-center justify-center gap-3 backdrop-blur-md group shadow-xl">
                                <i class="material-icons text-xl group-hover:animate-bounce">picture_as_pdf</i>
                                تصدير PDF
                            </button>
                            <button @click="showModal = true" class="flex-1 lg:flex-none bg-indigo-600 hover:bg-indigo-50 text-white px-10 py-5 rounded-[25px] font-black shadow-[0_20px_40px_-10px_rgba(79,70,229,0.5)] transition-all flex items-center justify-center gap-3 transform hover:-translate-y-1">
                                <i class="material-icons">add_box</i>
                                تسجيل سند قبض
                            </button>
                        </div>
                    </div>
                </div>
<Transition name="modal-fade">
    <div v-if="showModal" class="fixed inset-0 z-[100] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-md" @click="showModal = false"></div>

        <div class="relative bg-white w-full max-w-lg rounded-[32px] shadow-[0_40px_100px_-20px_rgba(0,0,0,0.3)] overflow-hidden border border-white/20 transition-all">
            
            <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-indigo-950 p-8 text-white relative">
                <div class="relative z-10">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="w-10 h-10 rounded-xl bg-indigo-500/20 backdrop-blur-md flex items-center justify-center border border-white/10">
                            <i class="material-icons text-indigo-400">account_balance_wallet</i>
                        </div>
                        <h3 class="text-xl font-black tracking-tight">إنشاء سند قبض مالي</h3>
                    </div>
                    <p class="text-slate-400 text-xs font-bold leading-relaxed">
                        أنت الآن تقوم بتسجيل دفعة لحساب: <span class="text-indigo-300">{{ client.name }}</span>
                    </p>
                </div>
                <div class="absolute top-0 left-0 w-full h-full opacity-10 pointer-events-none">
                    <svg width="100%" height="100%"><pattern id="pattern" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1" fill="currentColor"/></pattern><rect width="100%" height="100%" fill="url(#pattern)"/></svg>
                </div>
            </div>

            <form @submit.prevent="submitPayment" class="p-8 space-y-6">
                <div class="relative group">
                    <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2 block mr-1">المبلغ المطلوب تسجيله</label>
                    <div class="relative transition-all duration-300 group-focus-within:scale-[1.02]">
                        <input v-model="form.amount" type="number" step="0.01" required 
                            class="w-full bg-slate-50 border-2 border-slate-100 rounded-2xl p-5 pt-7 text-3xl font-black text-slate-900 focus:ring-0 focus:border-indigo-600 transition-all placeholder:text-slate-200" 
                            placeholder="0.00" />
                        <span class="absolute left-5 top-1/2 -translate-y-1/2 text-2xl font-black text-slate-300 group-focus-within:text-indigo-600 transition-colors">₪</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">تاريخ السند</label>
                        <div class="relative flex items-center">
    <i class="material-icons text-slate-400 text-sm z-20 mr-3 pointer-events-none">calendar_today</i>
    
    <input v-model="form.payment_date" type="date" required 
        class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl pr-10 py-3 text-sm font-bold text-slate-700 focus:border-indigo-600 transition-all z-10" />
</div>
                    </div>

                    <div class="space-y-2">
                        <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">الوسيلة</label>
                        <select v-model="form.method" 
                            class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl py-3 text-sm font-bold text-slate-700 focus:border-indigo-600 transition-all appearance-none cursor-pointer">
                            <option value="cash">💵 نقداً</option>
                            <option value="bank_transfer">🏦 حوالة</option>
                            <option value="check">✍️ شيك</option>
                        </select>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">رقم المرجع / البيان</label>
                    <input v-model="form.reference_number" type="text" placeholder="مثلاً: رقم الشيك أو رقم السند الورقي"
                        class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl py-3 px-4 text-sm font-bold text-slate-700 focus:border-indigo-600 transition-all placeholder:text-slate-300" />
                </div>

                <div class="space-y-2">
                    <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest mr-1">تفاصيل إضافية</label>
                    <textarea v-model="form.notes" rows="2" placeholder="اكتب ملاحظاتك هنا..."
                        class="w-full bg-slate-50 border-2 border-slate-100 rounded-xl py-3 px-4 text-sm font-bold text-slate-700 focus:border-indigo-600 transition-all placeholder:text-slate-300 resize-none"></textarea>
                </div>

                <div class="flex items-center gap-4 pt-4">
                    <button type="button" @click="showModal = false" 
                        class="flex-1 px-6 py-4 rounded-2xl text-sm font-black text-slate-400 hover:text-slate-600 hover:bg-slate-50 transition-all">
                        إلغاء العملية
                    </button>
                    <button type="submit" :disabled="form.processing"
                        class="flex-[2] bg-slate-900 hover:bg-indigo-600 text-white px-6 py-4 rounded-2xl font-black text-sm shadow-[0_20px_40px_-10px_rgba(15,23,42,0.3)] hover:shadow-indigo-500/40 transition-all transform hover:-translate-y-1 disabled:opacity-50 disabled:transform-none flex items-center justify-center gap-2">
                        <span v-if="form.processing" class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
                        <i v-else class="material-icons text-lg">check_circle</i>
                        {{ form.processing ? 'جاري الحفظ...' : 'تأكيد وحفظ السند' }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</Transition>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-12">
                    <div class="md:col-span-2 bg-white rounded-[45px] p-10 border border-slate-100 shadow-[0_25px_50px_-12px_rgba(0,0,0,0.03)] flex justify-between items-center group relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-2 h-full bg-slate-900 group-hover:bg-indigo-600 transition-colors"></div>
                        <div class="relative z-10">
                            <p class="text-slate-400 text-[11px] font-black uppercase tracking-[3px] mb-3">صافي الرصيد الحالي</p>
                            <h2 class="text-6xl font-black text-slate-900 tracking-tighter">
                                {{ formatCurrency(financial_summary.current_balance) }}
                                <span class="text-2xl text-indigo-600 font-black">₪</span>
                            </h2>
                            <div class="mt-4 flex items-center gap-2">
                                <span :class="['px-3 py-1 rounded-lg font-black text-[10px] uppercase shadow-sm', financial_summary.current_balance >= 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600']">
                                    {{ financial_summary.current_balance >= 0 ? 'ذمم مدينة (بدنا منه)' : 'ذمم دائنة (له عنا)' }}
                                </span>
                            </div>
                        </div>
                        <i class="material-icons text-[120px] text-slate-50 absolute -left-5 -bottom-5 rotate-12 group-hover:text-indigo-50/50 transition-colors">account_balance_wallet</i>
                    </div>

                    <div class="bg-white rounded-[45px] p-8 border border-slate-100 shadow-sm relative group transition-all hover:shadow-xl">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-500 flex items-center justify-center shadow-inner">
                                <i class="material-icons text-xl">trending_up</i>
                            </div>
                            <p class="text-slate-400 text-[10px] font-black uppercase tracking-widest mt-1">إجمالي الفواتير</p>
                        </div>
                        <h2 class="text-3xl font-black text-rose-600 tracking-tight">{{ formatCurrency(financial_summary.total_debit) }}</h2>
                        <p class="text-[10px] text-slate-300 font-bold mt-2 italic">مجموع المبالغ المطالب بها</p>
                    </div>

                    <div class="bg-white rounded-[45px] p-8 border border-slate-100 shadow-sm relative group transition-all hover:shadow-xl">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-500 flex items-center justify-center shadow-inner">
                                <i class="material-icons text-xl">payments</i>
                            </div>
                            <p class="text-slate-400 text-[10px] font-black uppercase tracking-widest mt-1">إجمالي الدفعات</p>
                        </div>
                        <h2 class="text-3xl font-black text-emerald-600 tracking-tight">{{ formatCurrency(financial_summary.total_credit) }}</h2>
                        <p class="text-[10px] text-slate-300 font-bold mt-2 italic">مجموع المبالغ المحصلة</p>
                    </div>
                </div>

                <div class="bg-white rounded-[55px] shadow-[0_50px_100px_-20px_rgba(0,0,0,0.04)] border border-slate-100 overflow-hidden">
                    <div class="p-10 border-b border-slate-50 flex flex-col md:flex-row justify-between items-center gap-8 bg-gradient-to-l from-slate-50/50 to-transparent">
                        <div>
                            <h3 class="text-2xl font-black text-slate-900 tracking-tight mb-1 flex items-center gap-3 italic">
                                <i class="material-icons text-indigo-600">history</i>
                                شريط الحركات الزمنية
                            </h3>
                            <p class="text-slate-400 text-xs font-bold mr-9 uppercase tracking-tighter">فلترة ذكية ومراقبة الرصيد التراكمي لحظياً</p>
                        </div>
                    </div>

                    <div class="bg-white px-10 py-6 border-b border-slate-50 flex flex-col lg:flex-row justify-between items-center gap-6">
                        <div class="flex bg-slate-100/50 p-1.5 rounded-[22px] border border-slate-200/50 items-center w-full lg:w-auto">
                            <button @click="changeType('all')" :class="['flex-1 lg:flex-none px-6 py-2.5 rounded-[18px] font-black text-[11px] transition-all', (!props.filters?.type || props.filters?.type === 'all') ? 'bg-slate-900 text-white shadow-lg' : 'text-slate-400 hover:text-slate-900']">الكل</button>
                            <button @click="changeType('trips')" :class="['flex-1 lg:flex-none px-6 py-2.5 rounded-[18px] font-black text-[11px] transition-all', props.filters?.type === 'trips' ? 'bg-slate-900 text-white shadow-lg' : 'text-slate-400 hover:text-slate-900']">الرحلات</button>
                            <button @click="changeType('payments')" :class="['flex-1 lg:flex-none px-6 py-2.5 rounded-[18px] font-black text-[11px] transition-all', props.filters?.type === 'payments' ? 'bg-slate-900 text-white shadow-lg' : 'text-slate-400 hover:text-slate-900']">السندات</button>
                        </div>

                        <div class="flex flex-wrap items-center gap-4 w-full lg:w-auto justify-center">
                            <div class="relative">
                                <span class="absolute -top-2 right-4 bg-white px-2 text-[9px] font-black text-slate-400 uppercase">من</span>
                                <input type="date" v-model="fromDate" @change="applyFilters" class="bg-slate-50 border-none rounded-xl px-4 py-2.5 text-xs font-bold focus:ring-2 focus:ring-indigo-500 w-40">
                            </div>
                            <div class="relative">
                                <span class="absolute -top-2 right-4 bg-white px-2 text-[9px] font-black text-slate-400 uppercase">إلى</span>
                                <input type="date" v-model="toDate" @change="applyFilters" class="bg-slate-50 border-none rounded-xl px-4 py-2.5 text-xs font-bold focus:ring-2 focus:ring-indigo-500 w-40">
                            </div>
                            <button @click="resetFilters" class="w-10 h-10 flex items-center justify-center rounded-xl bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white transition-all shadow-sm">
                                <i class="material-icons text-xl">restart_alt</i>
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto scrollbar-hide">
                        <table class="w-full text-right border-separate border-spacing-0">
                            <thead>
                                <tr class="bg-slate-50/50 backdrop-blur-md">
                                    <th class="p-8 text-[11px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100">تاريخ القيد</th>
                                    <th class="p-8 text-[11px] font-black text-slate-400 uppercase tracking-widest text-center border-b border-slate-100">المصدر والمرجع</th>
                                    <th class="p-8 text-[11px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100 text-rose-500">مدين (+)</th>
                                    <th class="p-8 text-[11px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100 text-emerald-600">دائن (-)</th>
                                    <th class="p-8 text-[11px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-100 bg-slate-100/30">الرصيد التراكمي</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50/50">
                                <tr v-for="transaction in transactions.data" :key="transaction.id" class="group hover:bg-indigo-50/40 transition-all duration-500 ease-out">
                                    <td class="p-8">
                                        <div class="text-sm font-black text-slate-900 mb-1 group-hover:text-indigo-600 transition-colors">{{ transaction.posting_date }}</div>
                                        <div class="flex items-center gap-1.5 text-[9px] font-black text-slate-400 uppercase italic">ID: {{ transaction.id }}</div>
                                    </td>
                                    <td class="p-8">
                                        <div class="flex items-center gap-4 justify-center">
                                            <div :class="[
                                                'w-14 h-14 rounded-[22px] flex items-center justify-center shadow-lg transition-all duration-500 group-hover:rotate-[15deg] group-hover:scale-110',
                                                transaction.transactionable_type.includes('Trip') ? 'bg-gradient-to-br from-blue-500 to-indigo-600 text-white' : 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white'
                                            ]">
                                                <i class="material-icons text-2xl">{{ transaction.transactionable_type.includes('Trip') ? 'local_shipping' : 'payments' }}</i>
                                            </div>
                                            <div class="text-right">
                                                <div class="text-xs font-black text-slate-800 leading-tight mb-1">
                                                    {{ transaction.transactionable_type.includes('Trip') ? 'فاتورة رحلة صادر' : 'سند قبض مالي معتمد' }}
                                                </div>
                                                <div class="text-[10px] font-bold text-slate-400 flex items-center gap-1.5 uppercase tracking-tighter">
                                                    <i class="material-icons text-[12px] opacity-70">tag</i>
                                                    {{ transaction.transactionable?.number || 'Ref-' + transaction.id }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="p-8">
                                        <div v-if="transaction.type === 'debit'" class="text-xl font-black text-rose-600 tracking-tighter">
                                            {{ formatCurrency(transaction.amount) }} <span class="text-[10px] opacity-50">₪</span>
                                        </div>
                                        <span v-else class="text-slate-200">-</span>
                                    </td>
                                    <td class="p-8">
                                        <div v-if="transaction.type === 'credit'" class="text-xl font-black text-emerald-600 tracking-tighter">
                                            {{ formatCurrency(transaction.amount) }} <span class="text-[10px] opacity-50">₪</span>
                                        </div>
                                        <span v-else class="text-slate-200">-</span>
                                    </td>
                                    <td class="p-8 bg-slate-50/10 group-hover:bg-indigo-50/20 transition-colors">
                                        <div :class="[
                                            'px-6 py-3 rounded-2xl text-[13px] font-black inline-flex items-center gap-3 border transition-all duration-500',
                                            transaction.running_balance >= 0 ? 'bg-rose-50 text-rose-700 border-rose-100' : 'bg-emerald-50 text-emerald-700 border-emerald-100'
                                        ]">
                                            {{ formatCurrency(transaction.running_balance) }}
                                            <span class="text-[9px] font-black uppercase tracking-tight opacity-70">
                                                {{ transaction.running_balance >= 0 ? '(مدين)' : '(دائن)' }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-12 bg-slate-50/50 border-t border-slate-100 flex flex-col md:flex-row justify-between items-center gap-8">
                        <div class="flex flex-col gap-1">
                            <p class="text-[11px] font-black text-slate-400 uppercase tracking-[2px] italic">
                                إجمالي السجلات: {{ transactions.total }} حركة مالية موثقة
                            </p>
                            <div class="h-1 w-24 bg-indigo-600 rounded-full group-hover:w-full transition-all duration-1000"></div>
                        </div>
                        
                        <div class="flex gap-3">
                            <Link v-for="(link, index) in transactions.links" :key="index" :href="link.url || '#'" v-html="link.label" :preserve-scroll="true"
                                class="px-6 py-3 rounded-2xl text-[10px] font-black transition-all border shadow-sm flex items-center justify-center"
                                :class="[link.active ? 'bg-slate-900 text-white border-slate-900 scale-110' : 'bg-white text-slate-400 border-slate-100 hover:bg-slate-50 hover:text-slate-900', !link.url ? 'opacity-30 cursor-not-allowed' : 'cursor-pointer']" />
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <Transition name="toast-slide">
    <div v-if="toast.show" 
        class="fixed top-8 left-1/2 -translate-x-1/2 z-[9999] w-full max-w-[420px] px-6">
        
        <div :class="[
            'relative overflow-hidden rounded-[32px] p-[2px] shadow-[0_40px_80px_-15px_rgba(0,0,0,0.35)] backdrop-blur-2xl transition-all duration-500',
            toast.type === 'success' ? 'bg-gradient-to-br from-emerald-400/20 to-emerald-600/20 border border-emerald-500/30' : 'bg-gradient-to-br from-rose-400/20 to-rose-600/20 border border-rose-500/30'
        ]">
            
            <div class="bg-white/90 rounded-[30px] p-5 flex items-center gap-5 relative overflow-hidden group">
                
                <div class="absolute inset-0 translate-x-[-100%] group-hover:translate-x-[100%] transition-transform duration-1000 bg-gradient-to-r from-transparent via-white/60 to-transparent skew-x-[-25deg]"></div>

                <div :class="[
                    'w-14 h-14 rounded-[22px] flex items-center justify-center shadow-inner relative',
                    toast.type === 'success' ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600'
                ]">
                    <i class="material-icons text-3xl transition-transform group-hover:scale-110 duration-500">
                        {{ toast.type === 'success' ? 'check_circle' : 'report' }}
                    </i>
                    <span class="absolute inset-0 rounded-[22px] animate-ping opacity-20" :class="toast.type === 'success' ? 'bg-emerald-400' : 'bg-rose-400'"></span>
                </div>
                
                <div class="flex-1 relative z-10">
                    <h4 class="text-slate-900 font-black text-[15px] mb-0.5 tracking-tight italic">
                        {{ toast.type === 'success' ? 'عملية ناجحة' : 'تنبيه النظام' }}
                    </h4>
                    <p class="text-slate-500 text-[11px] font-bold leading-relaxed opacity-80 uppercase">
                        {{ toast.message }}
                    </p>
                </div>

                <button @click="toast.show = false" class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-slate-100 transition-colors">
                    <i class="material-icons text-slate-300 text-lg">close</i>
                </button>

                <div class="absolute bottom-0 left-0 h-[3px] w-full bg-slate-100">
                    <div :class="['h-full transition-all duration-[4000ms] ease-linear', toast.type === 'success' ? 'bg-emerald-500' : 'bg-rose-500']" 
                         :style="{ width: toast.show ? '0%' : '100%' }"></div>
                </div>
            </div>
        </div>
    </div>
</Transition>
    </AppLayout>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap');

/* الأنميشن المرن - Elastic Spring Animation */
.toast-slide-enter-active {
    transition: all 0.7s cubic-bezier(0.68, -0.6, 0.32, 1.6);
}
.toast-slide-leave-active {
    transition: all 0.5s cubic-bezier(0.4, 0, 1, 1);
}
.toast-slide-enter-from {
    opacity: 0;
    transform: translate(-50%, -120px) scale(0.5) rotateX(-30deg);
}
.toast-slide-leave-to {
    opacity: 0;
    transform: translate(-50%, -40px) scale(0.9);
}

/* إضافة لمعة متحركة مستمرة (Shine Effect) */
@keyframes shine-loop {
    0% { transform: translateX(-200%) skewX(-25deg); }
    100% { transform: translateX(200%) skewX(-25deg); }
}

.bg-white\/90::after {
    content: '';
    position: absolute;
    top: 0;
    width: 60%;
    height: 100%;
    background: linear-gradient(
        to right, 
        transparent, 
        rgba(255, 255, 255, 0.8), 
        transparent
    );
    animation: shine-loop 4s infinite opacity-50;
    pointer-events: none;
}

/* تحسين الظلال لتناسب التصميم الفخم */
.shadow-\[0_40px_80px_-15px_rgba\(0\2c 0\2c 0\2c 0\.35\)\] {
    box-shadow: 0 40px 80px -15px rgba(15, 23, 42, 0.3);
}

/* إضافة لمعة خفيفة تتحرك على التوست (Shine Effect) */
@keyframes shine {
    from { left: -100%; }
    to { left: 100%; }
}
.bg-white\/90::after {
    content: '';
    position: absolute;
    top: 0;
    width: 50%;
    height: 100%;
    background: linear-gradient(to right, transparent, rgba(255,255,255,0.4), transparent);
    transform: skewX(-25deg);
    animation: shine 3s infinite;
}

.font-tajawal { font-family: 'Tajawal', sans-serif; }
/* تأثيرات دخول وخروج المودال */
.modal-fade-enter-active,
.modal-fade-leave-active {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

.modal-fade-enter-from,
.modal-fade-leave-to {
    opacity: 0;
    transform: scale(0.95) translateY(20px);
}

/* تحسين شكل المدخلات */
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

/* تأثير الـ Focus على الـ Select */
select {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2394a3b8'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: left 1rem center;
    background-size: 1.5em;
}
/* 1. إخفاء أيقونة التقويم الافتراضية مع الحفاظ على إمكانية النقر */
input[type="date"]::-webkit-calendar-picker-indicator {
    position: absolute;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    margin: 0;
    padding: 0;
    cursor: pointer;
    opacity: 0; /* مخفية تماماً */
}

/* 2. التأكد من أن أيقونتنا الخاصة تظهر فوق كل شيء */
.relative i.material-icons {
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    pointer-events: none; /* لكي لا تعيق النقر على الحقل */
    z-index: 20; /* أعلى من الـ input */
}

/* 3. تنسيق إضافي لمتصفح فايرفوكس */
input[type="date"] {
    position: relative;
    text-align: right; /* لضمان بقاء النص بعيداً عن الأيقونة */
}
/* حركة بسيطة للأزرار */
button:active {
    transform: scale(0.98);
}
/* المودال */
.modal-backdrop {
    position: fixed; inset: 0; background: rgba(15, 23, 42, 0.7);
    display: flex; align-items: center; justify-content: center; z-index: 9999;
    backdrop-filter: blur(4px);
}
.modal-card {
    background: white; width: 500px; border-radius: 24px; 
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    overflow: hidden; animation: slideUp 0.3s ease-out;
}
.modal-header { background: #f8fafc; padding: 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
.title-area h3 { margin: 0; color: #0f172a; font-weight: 800; }
.modal-body { padding: 25px; }
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.form-group.full { grid-column: span 2; }
.form-group label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; color: #1e293b; }
.form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 14px; }
.input-wrapper { position: relative; }
.input-wrapper input { padding-left: 45px; font-weight: 800; font-size: 20px; color: #0f172a; }
.currency { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-weight: bold; }
.modal-footer { padding: 20px; background: #f8fafc; display: flex; gap: 10px; border-top: 1px solid #e2e8f0; }
.btn-primary { flex: 2; background: #0f172a; color: white; border: none; padding: 14px; border-radius: 12px; font-weight: 700; cursor: pointer; }
.btn-secondary { flex: 1; background: #fff; border: 1px solid #cbd5e1; padding: 14px; border-radius: 12px; cursor: pointer; }

@keyframes slideUp { from { transform: translateY(20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
.scrollbar-hide::-webkit-scrollbar { display: none; }

</style>