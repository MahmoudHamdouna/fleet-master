<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { router, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

// --- 1. الخصائص المدخلة (Props) ---
const props = defineProps({ 
    transactions: Object, 
    clients: Array, 
    filters: Object 
});

// --- 2. الحالة (State) ---
const form = ref({
    client_id: props.filters.client_id || 'all',
    from_date: props.filters.from_date || props.transactions.filters.from_date,
    to_date: props.filters.to_date || props.transactions.filters.to_date
});

const isDropdownOpen = ref(false);
const searchQuery = ref('');

// --- 3. المنطق الحسابي والفلترة الذكية ---

// فلترة العملاء: يعرض 3 فقط في البداية، ويبحث في الكل عند الكتابة
const filteredClients = computed(() => {
    const query = searchQuery.value.toLowerCase().trim();
    if (query === '') {
        return props.clients.slice(0, 3); // عرض أول 3 عملاء فقط كمعاينة
    }
    return props.clients.filter(client => 
        client.name.toLowerCase().includes(query)
    );
});

// تحديد اسم الحساب المختار للعرض في الزر الرئيسي
const selectedClientName = computed(() => {
    if (form.value.client_id === 'all') return 'كافة الحسابات النشطة';
    if (form.value.client_id === 'general') return 'خزينة الصندوق العام';
    const client = props.clients.find(c => c.id == form.value.client_id);
    return client ? client.name : 'اختر حساباً';
});

// --- 4. الوظائف (Methods) ---

const toggleDropdown = () => {
    isDropdownOpen.value = !isDropdownOpen.value;
    if (isDropdownOpen.value) searchQuery.value = ''; 
};

const selectClient = (id) => {
    form.value.client_id = id;
    isDropdownOpen.value = false;
    searchQuery.value = '';
    search();
};

const search = () => {
    router.get(route('reports.statement'), form.value, { 
        preserveState: true,
        preserveScroll: true 
    });
};

const print = () => {
    const params = new URLSearchParams(form.value).toString();
    window.open(route('reports.statement.print') + '?' + params, '_blank');
};

// إغلاق القائمة عند الضغط خارجها
const closeDropdown = (e) => {
    if (!e.target.closest('.custom-select-container')) isDropdownOpen.value = false;
};

onMounted(() => window.addEventListener('click', closeDropdown));
onUnmounted(() => window.removeEventListener('click', closeDropdown));
</script>

<template>
    <Head title="كشف الحساب المالي" />
    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] font-['Tajawal'] text-right pb-12" dir="rtl">
            
            <div class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-slate-200 px-8 py-3 flex flex-wrap items-center justify-between shadow-sm">
                <div class="flex items-center gap-4">
                    <div class="w-11 h-11 bg-indigo-600 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-indigo-100">
                        <span class="material-icons text-2xl">account_balance_wallet</span>
                    </div>
                    <div>
                        <h1 class="text-xl font-[1000] text-slate-800 tracking-tight">كشف الحساب</h1>
                        <p class="text-[9px] text-slate-400 font-black uppercase tracking-[0.3em]">Financial Intelligence Unit</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 bg-slate-100/80 p-1.5 rounded-[1.5rem] border border-slate-200/50">
                    
                    <div class="relative custom-select-container">
                        <button @click.stop="toggleDropdown" 
                            class="flex items-center gap-3 bg-white px-5 py-2.5 rounded-2xl shadow-sm border border-slate-200 min-w-[260px] hover:border-indigo-400 transition-all active:scale-[0.98]">
                            <span class="material-icons text-indigo-600 text-lg">
                                {{ form.client_id === 'all' ? 'public' : (form.client_id === 'general' ? 'inventory_2' : 'person_search') }}
                            </span>
                            <span class="text-xs font-black text-slate-700 flex-1 truncate text-right">{{ selectedClientName }}</span>
                            <span class="material-icons text-slate-400 text-sm transition-transform" :class="{'rotate-180': isDropdownOpen}">expand_more</span>
                        </button>

                        <div v-if="isDropdownOpen" class="absolute top-full right-0 mt-3 w-[320px] bg-white rounded-[2rem] shadow-2xl border border-slate-100 py-4 z-[100] animate-in fade-in slide-in-from-top-3">
                            
                            <div class="px-4 pb-3">
                                <div class="relative flex items-center bg-slate-50 rounded-xl px-3 border border-slate-100 focus-within:border-indigo-400 focus-within:bg-white transition-all">
                                    <span class="material-icons text-slate-400 text-sm">search</span>
                                    <input v-model="searchQuery" type="text" placeholder="ابحث في العملاء..." 
                                        class="bg-transparent border-none text-xs font-bold w-full focus:ring-0 py-2.5 text-right" @click.stop />
                                </div>
                            </div>

                            <div v-if="!searchQuery" class="px-5 py-1 text-[10px] font-black text-slate-400 uppercase tracking-widest">الحسابات العامة</div>
                            <div v-if="!searchQuery">
                                <button @click="selectClient('all')" class="w-full flex items-center gap-4 px-5 py-2.5 hover:bg-indigo-50 transition-colors text-right">
                                    <div class="w-7 h-7 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center"><span class="material-icons text-xs">public</span></div>
                                    <span class="text-xs font-black text-slate-600">كافة الحسابات</span>
                                </button>
                                <button @click="selectClient('general')" class="w-full flex items-center gap-4 px-5 py-2.5 hover:bg-indigo-50 transition-colors text-right">
                                    <div class="w-7 h-7 rounded-full bg-slate-50 text-slate-600 flex items-center justify-center"><span class="material-icons text-xs">inventory_2</span></div>
                                    <span class="text-xs font-black text-slate-600">الصندوق العام</span>
                                </button>
                                <div class="my-2 border-t border-slate-50 mx-4"></div>
                            </div>

                            <div class="px-5 py-1 text-[10px] font-black text-slate-400 uppercase tracking-widest">
                                {{ searchQuery ? 'نتائج البحث' : 'مقترحات سريعة' }}
                            </div>
                            
                            <div class="max-h-[280px] overflow-y-auto custom-scrollbar">
                                <button v-for="c in filteredClients" :key="c.id" @click="selectClient(c.id)" 
                                    class="w-full flex items-center gap-4 px-5 py-3 hover:bg-indigo-50 transition-colors text-right group">
                                    <div class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-500 flex items-center justify-center text-[10px] font-black border border-indigo-100 group-hover:bg-indigo-600 group-hover:text-white transition-all">
                                        {{ c.name.charAt(0) }}
                                    </div>
                                    <span class="text-xs font-bold text-slate-600 truncate">{{ c.name }}</span>
                                </button>

                                <div v-if="!searchQuery && props.clients.length > 3" class="px-5 py-3 bg-slate-50/50 mt-2 mx-4 rounded-xl">
                                    <p class="text-[9px] text-slate-400 font-bold leading-tight">
                                        يوجد {{ props.clients.length - 3 }} عملاء آخرين، ابدأ بالكتابة للوصول إليهم...
                                    </p>
                                </div>

                                <div v-if="filteredClients.length === 0" class="p-8 text-center text-slate-400">
                                    <span class="material-icons text-3xl mb-1">person_off</span>
                                    <p class="text-[10px] font-black uppercase">لا توجد نتائج</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="h-8 w-[1px] bg-slate-200 mx-1"></div>

                    <div class="flex items-center bg-white rounded-2xl border border-slate-200 px-4 shadow-sm">
                        <span class="material-icons text-slate-300 text-sm">event</span>
                        <input type="date" v-model="form.from_date" @change="search" class="border-none text-[11px] font-black text-slate-600 focus:ring-0 py-2.5 w-32 text-center" />
                        <span class="text-slate-300 mx-2 text-[10px] font-bold uppercase">إلى</span>
                        <input type="date" v-model="form.to_date" @change="search" class="border-none text-[11px] font-black text-slate-600 focus:ring-0 py-2.5 w-32 text-center" />
                    </div>

                    <button @click="print" class="bg-slate-900 text-white w-12 h-12 rounded-2xl flex items-center justify-center hover:bg-indigo-600 transition-all shadow-xl shadow-slate-200">
                        <span class="material-icons text-xl">print</span>
                    </button>
                </div>
            </div>

            <div class="max-w-[1440px] mx-auto px-8 mt-10">
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
                    <div class="bg-white p-7 rounded-[2.5rem] border border-slate-100 shadow-xl shadow-slate-200/40 transition-transform hover:-translate-y-1">
                        <div class="flex justify-between items-start mb-4">
                            <span class="p-3 bg-slate-50 text-slate-400 rounded-2xl material-icons">history</span>
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">رصيد سابق مدور</span>
                        </div>
                        <p class="text-3xl font-[1000] text-slate-800 tabular-nums">{{ transactions.opening_balance }} <span class="text-sm font-bold opacity-30">₪</span></p>
                    </div>

                    <div class="bg-white p-7 rounded-[2.5rem] border border-slate-100 shadow-xl shadow-slate-200/40 transition-transform hover:-translate-y-1">
                        <div class="flex justify-between items-start mb-4">
                            <span class="p-3 bg-slate-50 text-slate-400 rounded-2xl material-icons">swap_vert</span>
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">صافي حركة الفترة</span>
                        </div>
                        <p class="text-3xl font-[1000] tabular-nums" :class="transactions.period_movement >= 0 ? 'text-rose-500' : 'text-emerald-500'">
                            {{ transactions.period_movement > 0 ? '+' : '' }}{{ transactions.period_movement }} <span class="text-sm font-bold opacity-30">₪</span>
                        </p>
                    </div>

                    <div class="bg-slate-900 p-7 rounded-[2.5rem] shadow-2xl shadow-indigo-200 relative overflow-hidden group">
                        <div class="absolute -right-6 -bottom-6 opacity-10 text-white"><span class="material-icons text-[12rem]">account_balance_wallet</span></div>
                        <div class="flex justify-between items-start mb-4 relative z-10">
                            <span class="p-3 bg-white/10 text-indigo-200 rounded-2xl material-icons text-xl">verified</span>
                            <span class="text-[10px] font-black text-indigo-300 uppercase tracking-widest">إجمالي المستحق النهائي</span>
                        </div>
                        <p class="text-4xl font-[1000] text-white tabular-nums relative z-10">{{ transactions.final_balance }} <span class="text-sm font-bold opacity-40 text-indigo-100">₪</span></p>
                    </div>
                </div>

                <div class="bg-white rounded-[3rem] shadow-2xl shadow-slate-200/50 border border-slate-100 overflow-hidden">
                    <table class="w-full text-right border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-100">
                                <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-widest w-40">تاريخ القيد</th>
                                <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-widest">بيان الحركة المالي</th>
                                <th class="p-6 text-center text-[10px] font-black text-rose-500 uppercase bg-rose-50/20 tracking-widest">مدين (+)</th>
                                <th class="p-6 text-center text-[10px] font-black text-emerald-500 uppercase bg-emerald-50/20 tracking-widest">دائن (-)</th>
                                <th class="p-6 text-left text-[10px] font-black text-slate-900 uppercase tracking-widest">الرصيد التراكمي</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <tr v-for="tx in transactions.paginated.data" :key="tx.id" class="group hover:bg-[#F2F6FC] transition-all">
                                <td class="p-6 whitespace-nowrap">
                                    <span class="text-[11px] font-[1000] text-slate-400 bg-slate-100/50 px-3 py-1.5 rounded-lg tabular-nums">{{ tx.posting_date }}</span>
                                </td>
                                <td class="p-6">
                                    <div class="flex items-center gap-4">
                                        <div :class="tx.type === 'debit' ? 'bg-rose-50 text-rose-500 border-rose-100' : 'bg-emerald-50 text-emerald-500 border-emerald-100'" 
                                            class="w-10 h-10 rounded-2xl flex items-center justify-center border font-black">
                                            <span class="material-icons text-sm">{{ tx.type === 'debit' ? 'north_east' : 'south_west' }}</span>
                                        </div>
                                        <div>
                                            <p class="text-sm font-[1000] text-slate-700 leading-tight mb-1 group-hover:text-indigo-600 transition-colors">{{ tx.description }}</p>
                                            <p class="text-[9px] font-black text-slate-300 uppercase tracking-tighter italic">Ref: {{ tx.transactionable_type?.split('\\').pop() }} #{{ tx.transactionable_id }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-6 text-center font-[1000] text-rose-600 text-base tabular-nums">
                                    {{ tx.type === 'debit' ? tx.amount : '-' }}
                                </td>
                                <td class="p-6 text-center font-[1000] text-emerald-600 text-base tabular-nums">
                                    {{ tx.type === 'credit' ? tx.amount : '-' }}
                                </td>
                                <td class="p-6 text-left">
                                    <div class="inline-flex flex-col items-end">
                                        <span class="text-xl font-[1000] text-slate-900 tracking-tighter tabular-nums">{{ tx.running_balance }}</span>
                                        <span class="text-[9px] font-black text-slate-300 uppercase mt-[-4px]">شيكل فلسطيني</span>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="bg-slate-50/50 p-6 flex items-center justify-between border-t border-slate-100">
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">
                            يتم عرض النتائج من {{ transactions.paginated.from }} إلى {{ transactions.paginated.to }}
                        </p>
                        <div class="flex gap-1.5">
                            <button v-for="(link, k) in transactions.paginated.links" :key="k" 
                                @click="router.get(link.url, form, { preserveState: true })"
                                v-html="link.label"
                                :disabled="!link.url"
                                :class="[
                                    'h-10 px-4 rounded-xl text-xs font-black transition-all flex items-center justify-center',
                                    link.active ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200' : 'bg-white text-slate-500 border border-slate-200 hover:bg-slate-50',
                                    !link.url ? 'opacity-30 cursor-not-allowed' : 'cursor-pointer'
                                ]"
                            ></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.tabular-nums { font-variant-numeric: tabular-nums; }

/* تخصيص السكرول بار للقائمة */
.custom-scrollbar::-webkit-scrollbar { width: 5px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #E2E8F0; border-radius: 10px; }

/* تأثيرات الانتقال (Gmail Smoothness) */
.animate-in { animation: animate-in 0.2s cubic-bezier(0, 0, 0.2, 1); }
@keyframes animate-in {
    from { opacity: 0; transform: translateY(-8px) scale(0.98); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

/* إخفاء أيقونة التاريخ الافتراضية لتحسين الشكل */
input[type="date"]::-webkit-calendar-picker-indicator {
    cursor: pointer;
    opacity: 0.6;
}
</style>