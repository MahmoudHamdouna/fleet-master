<script setup>
import { ref, computed } from 'vue';
import { useForm, router, Link } from '@inertiajs/vue3';
import Layout from '@/Layouts/AuthenticatedLayout.vue'; 
import debounce from 'lodash/debounce';

const props = defineProps({
    clients: Object,
    stats: Object,
    filters: Object
});

const showModal = ref(false);
const isEditing = ref(false);
const editingId = ref(null);

const form = useForm({
    name: '',
    contact_person: '',
    phone: '',
    email: '',
    address: '',
    tax_number: '',
    credit_limit: 0,
    notes: '',
    is_active: true
});

const openCreateModal = () => {
    isEditing.value = false;
    editingId.value = null;
    form.reset();
    form.clearErrors();
    showModal.value = true;
};

const openEditModal = (client) => {
    isEditing.value = true;
    editingId.value = client.id;
    form.clearErrors();
    form.name = client.name;
    form.contact_person = client.contact_person;
    form.phone = client.phone;
    form.email = client.email;
    form.address = client.address;
    form.tax_number = client.tax_number;
    form.credit_limit = client.credit_limit;
    form.notes = client.notes;
    form.is_active = !!client.is_active;
    showModal.value = true;
};

const submitForm = () => {
    const action = isEditing.value ? route('clients.update', editingId.value) : route('clients.store');
    form[isEditing.value ? 'put' : 'post'](action, {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
            form.reset();
        },
    });
}

const archiveClient = (client) => {
    if (confirm(`هل أنت متأكد من نقل "${client.name}" إلى الأرشيف؟`)) {
        router.delete(route('clients.destroy', client.id), { preserveScroll: true });
    }
};

const restoreClient = (client) => {
    if (confirm(`هل تريد استعادة "${client.name}" للقائمة النشطة؟`)) {
        router.post(route('clients.restore', client.id), {}, { preserveScroll: true });
    }
};

const forceDeleteClient = (client) => {
    if (confirm(`تحذير: حذف "${client.name}" نهائياً؟ لا يمكن التراجع.`)) {
        router.delete(route('clients.force-delete', client.id), { preserveScroll: true });
    }
};

const toggleStatus = () => {
    filterForm.value.status = filterForm.value.status === 'active' ? 'archived' : 'active';
    debouncedSearch();
};

const filterForm = ref({
    search: props.filters.search || '',
    status: props.filters.status || 'active',
});

const debouncedSearch = debounce(() => {
    router.get(route('clients.index'), 
        { search: filterForm.value.search, status: filterForm.value.status }, 
        { preserveState: true, replace: true, preserveScroll: true }
    );
}, 400);

const statsCards = computed(() => [
    { label: 'إجمالي الذمم الخارجية', value: props.stats.total_receivables, unit: '₪', icon: 'payments', color: 'text-rose-600', bg: 'bg-rose-50' },
    { label: 'الشركاء النشطين', value: props.stats.active_count, unit: 'عميل', icon: 'person_search', color: 'text-indigo-600', bg: 'bg-indigo-50' },
    { label: 'أرشيف العملاء', value: props.stats.archived_count, unit: 'سجل', icon: 'history_toggle_off', color: 'text-slate-500', bg: 'bg-slate-100' },
]);
</script>

<template>
    <div class="fixed bottom-10 right-10 z-[600] space-y-4 pointer-events-none" dir="rtl">
        <TransitionGroup 
            enter-active-class="transform transition ease-out duration-500" 
            enter-from-class="translate-x-20 opacity-0" 
            enter-to-class="translate-x-0 opacity-100"
            leave-active-class="transition ease-in duration-300"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0">
            
            <div v-if="$page.props.flash.error" key="error" class="bg-white border-r-8 border-rose-600 text-slate-800 px-8 py-5 rounded-[20px] shadow-[0_25px_60px_-15px_rgba(0,0,0,0.1)] flex items-center gap-5 pointer-events-auto min-w-[320px]">
                <div class="w-12 h-12 rounded-2xl bg-rose-50 flex items-center justify-center">
                    <span class="material-icons text-rose-600">error_outline</span>
                </div>
                <div class="flex-1">
                    <h4 class="text-[10px] font-bold text-rose-600 uppercase tracking-tighter">خطأ في النظام</h4>
                    <p class="text-sm font-semibold text-slate-700 leading-tight">{{ $page.props.flash.error }}</p>
                </div>
                <button @click="$page.props.flash.error = null" class="text-slate-300 hover:text-rose-600 transition-colors">×</button>
            </div>

            <div v-if="$page.props.flash.success" key="success" class="bg-white border-r-8 border-emerald-500 text-slate-800 px-8 py-5 rounded-[20px] shadow-[0_25px_60px_-15px_rgba(0,0,0,0.1)] flex items-center gap-5 pointer-events-auto min-w-[320px]">
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 flex items-center justify-center">
                    <span class="material-icons text-emerald-500">task_alt</span>
                </div>
                <div class="flex-1">
                    <h4 class="text-[10px] font-bold text-emerald-500 uppercase tracking-tighter">نجاح</h4>
                    <p class="text-sm font-semibold text-slate-700 leading-tight">{{ $page.props.flash.success }}</p>
                </div>
            </div>
        </TransitionGroup>
    </div>

    <Layout>
        <div class="min-h-screen bg-[#FDFDFE] p-6 md:p-12 font-app text-right" dir="rtl">
            
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-12 gap-8">
                <div class="relative">
                    <div class="absolute -right-6 top-0 w-1 h-full bg-indigo-600 rounded-full"></div>
                    <h1 class="text-5xl font-extrabold text-slate-900 tracking-tight leading-none">إدارة <span class="text-transparent bg-clip-text bg-gradient-to-l from-indigo-600 to-indigo-400">الشركاء</span></h1>
                    <p class="text-slate-400 font-medium text-sm mt-3 flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-indigo-500 animate-pulse"></span>
                        نظام التحكم الذكي في علاقات العملاء والبيانات المالية
                    </p>
                </div>
                
                <button @click="openCreateModal" class="group relative bg-slate-900 hover:bg-indigo-600 text-white px-10 py-5 rounded-[24px] font-bold text-sm transition-all duration-500 shadow-2xl flex items-center gap-4 overflow-hidden">
                    <div class="absolute inset-0 bg-white/10 translate-y-full group-hover:translate-y-0 transition-transform duration-500"></div>
                    <span class="material-icons">add_reaction</span> إضافة شريك استراتيجي
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
                <div v-for="(stat, i) in statsCards" :key="i" class="relative overflow-hidden bg-white p-8 rounded-[35px] border border-slate-100/60 shadow-[0_10px_40px_-15px_rgba(0,0,0,0.02)] group hover:shadow-xl hover:border-indigo-100 transition-all duration-500">
                    <div class="flex items-center justify-between relative z-10">
                        <div>
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-[2px] mb-2">{{ stat.label }}</p>
                            <h2 class="text-4xl font-extrabold text-slate-900 leading-none tracking-tighter">{{ stat.value.toLocaleString() }} <span class="text-xs font-medium text-slate-300 mr-1">{{ stat.unit }}</span></h2>
                        </div>
                        <div :class="stat.bg" class="w-16 h-16 rounded-[22px] flex items-center justify-center group-hover:rotate-[15deg] transition-transform duration-500">
                            <span class="material-icons text-3xl" :class="stat.color">{{ stat.icon }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white p-5 rounded-[30px] mb-8 flex flex-col md:flex-row gap-5 items-center shadow-sm border border-slate-100/50">
                <div class="relative flex-1 w-full group">
                    <span class="material-icons absolute right-6 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-500 transition-colors">search</span>
                    <input v-model="filterForm.search" @input="debouncedSearch" type="text" placeholder="البحث العميق (الاسم، الهاتف، الرقم الضريبي، العنوان...)" 
                           class="w-full bg-slate-50 border-none rounded-[22px] pr-16 py-5 text-sm font-semibold text-slate-600 focus:ring-[6px] focus:ring-indigo-600/5 focus:bg-white transition-all">
                </div>
                
                <button @click="toggleStatus" 
                        :class="filterForm.status === 'archived' ? 'bg-slate-900 text-white' : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100'"
                        class="px-10 py-5 rounded-[22px] text-xs font-extrabold transition-all duration-500 flex items-center gap-3 shadow-sm min-w-[200px] justify-center">
                    <span class="material-icons text-lg transition-transform" :class="filterForm.status === 'archived' ? 'rotate-0' : 'rotate-180'">
                        {{ filterForm.status === 'active' ? 'history' : 'verified_user' }}
                    </span>
                    {{ filterForm.status === 'active' ? 'الأرشيف الرقمي' : 'العملاء النشطين' }}
                </button>
            </div>

            <div class="bg-white rounded-[45px] shadow-[0_20px_60px_-20px_rgba(0,0,0,0.03)] border border-slate-100/60 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="bg-slate-50/40 text-slate-400 text-[11px] font-bold uppercase tracking-widest border-b border-slate-50">
                                <th class="p-8 text-right">ملف الشريك الأساسي</th>
                                <th class="p-8 text-right">التواصل والبيانات القانونية</th>
                                <th class="p-8 text-center">المركز المالي (₪)</th>
                                <th class="p-8 text-center">الموقع والحالة</th>
                                <th class="p-8 text-center">العمليات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50/80">
                            <tr v-for="client in clients.data" :key="client.id" class="hover:bg-indigo-50/20 transition-all group">
                                <td class="p-6">
    <div class="flex items-center gap-4">
        <div class="w-12 h-12 rounded-[18px] bg-gradient-to-br from-slate-800 to-slate-900 text-white flex items-center justify-center font-black text-xl shadow-md transform group-hover:scale-105 transition-transform shrink-0">
            {{ client.name.charAt(0) }}
        </div>
        
        <div class="flex flex-col gap-1">
            <div class="font-extrabold text-slate-800 text-base leading-none group-hover:text-indigo-600 transition-colors">
                {{ client.name }}
            </div>
            
            <div class="flex items-center gap-1.5">
                <span class="material-icons text-[14px] text-indigo-500">verified_user</span>
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-tighter">المسؤول:</span>
                <span class="text-[12px] font-bold text-slate-600">
                    {{ client.contact_person || 'غير محدد' }}
                </span>
            </div>
        </div>
    </div>
</td>

                                <td class="p-8">
                                    <div class="space-y-2">
                                        <div class="text-sm font-bold text-slate-700 flex items-center gap-3">
                                            <div class="w-7 h-7 rounded-lg bg-slate-50 flex items-center justify-center"><span class="material-icons text-sm text-indigo-500">call</span></div>
                                            {{ client.phone }}
                                        </div>
                                        <div class="text-[12px] font-medium text-slate-500 flex items-center gap-3">
                                            <div class="w-7 h-7 rounded-lg bg-slate-50 flex items-center justify-center"><span class="material-icons text-sm text-slate-400">alternate_email</span></div>
                                            {{ client.email || '— لا يوجد بريد —' }}
                                        </div>
                                        <div class="text-[10px] font-bold text-slate-400 flex items-center gap-3 mr-1">
                                            <span class="w-2 h-2 rounded-full bg-slate-200"></span>
                                            الرقم الضريبي: {{ client.tax_number || 'غير مسجل' }}
                                        </div>
                                    </div>
                                </td>

                                <td class="p-8">
                                    <div class="bg-slate-50/50 p-5 rounded-[28px] border border-slate-100 group-hover:bg-white transition-colors">
                                        <div class="flex justify-between items-end mb-3">
                                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-tighter">الرصيد الحالي</span>
                                            <span :class="(client.total_debit - client.total_credit) > client.credit_limit ? 'text-rose-600' : 'text-slate-900'" class="text-lg font-black leading-none">
                                                {{ (client.total_debit - client.total_credit).toLocaleString() }} ₪
                                            </span>
                                        </div>
                                        <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
                                            <div class="h-full transition-all duration-1000 ease-out" 
                                                 :class="(client.total_debit - client.total_credit) > client.credit_limit ? 'bg-rose-500' : 'bg-indigo-500'"
                                                 :style="{ width: Math.min(((client.total_debit - client.total_credit) / (client.credit_limit || 1)) * 100, 100) + '%' }">
                                            </div>
                                        </div>
                                        <div class="mt-2 flex justify-between items-center text-[10px] font-bold">
                                            <span class="text-slate-400 italic">سقف الائتمان</span>
                                            <span class="text-indigo-600">{{ client.credit_limit?.toLocaleString() }} ₪</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="p-8 text-center">
                                    <div class="flex flex-col items-center gap-3">
                                        <div class="flex items-center gap-2 text-[11px] font-bold text-slate-500 bg-slate-100 px-4 py-1.5 rounded-full">
                                            <span class="material-icons text-[14px]">location_on</span>
                                            {{ client.address || 'لم يحدد العنوان' }}
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span :class="client.is_active ? 'bg-emerald-500 shadow-[0_0_15px_rgba(16,185,129,0.3)]' : 'bg-rose-500 shadow-[0_0_15px_rgba(244,63,94,0.3)]'" 
                                                  class="w-2 h-2 rounded-full"></span>
                                            <span class="text-[11px] font-extrabold uppercase text-slate-600 tracking-widest">
                                                {{ client.is_active ? 'Active' : 'Locked' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="p-8">
                                    <div class="flex items-center justify-center gap-3">
                                        <template v-if="filterForm.status === 'active'">
                                            <Link :href="route('clients.show', client.id)" title="عرض كشف الحساب" class="w-11 h-11 flex items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white transition-all shadow-sm">
                                                <span class="material-icons text-xl">insights</span>
                                            </Link>
                                            <button @click="openEditModal(client)" title="تعديل بيانات الشريك" class="w-11 h-11 flex items-center justify-center rounded-2xl bg-amber-50 text-amber-500 hover:bg-amber-500 hover:text-white transition-all shadow-sm">
                                                <span class="material-icons text-xl">edit_note</span>
                                            </button>
                                            <button @click="archiveClient(client)" title="ارشفة بيانات الشريك" class="w-11 h-11 flex items-center justify-center rounded-2xl bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white transition-all shadow-sm">
                                                <span class="material-icons text-xl">archive</span>
                                            </button>
                                        </template>

                                        <template v-else>
                                            <button @click="restoreClient(client)" class="px-5 py-2.5 flex items-center gap-2 rounded-xl bg-emerald-50 text-emerald-600 hover:bg-emerald-600 hover:text-white transition-all font-bold text-xs">
                                                <span class="material-icons text-sm">settings_backup_restore</span> استعادة
                                            </button>
                                            <button @click="forceDeleteClient(client)" title="حذف هذا الشريك نهائياً" class="w-11 h-11 flex items-center justify-center rounded-2xl bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white transition-all shadow-sm">
                                                <span class="material-icons text-xl">delete_forever</span>
                                            </button>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="p-8 bg-slate-50/50 border-t border-slate-100 flex justify-between items-center px-12">
                    <p class="text-xs font-bold text-slate-400">عرض الصفحة {{ clients.current_page }} من أصل {{ clients.last_page }}</p>
                    <div class="flex gap-2">
                        <Link v-for="link in clients.links" :key="link.label" :href="link.url || '#'" v-html="link.label"
                              class="px-4 py-2.5 rounded-xl text-xs font-bold transition-all"
                              :class="link.active ? 'bg-slate-900 text-white shadow-xl scale-110' : 'bg-white text-slate-400 border border-slate-200 hover:bg-indigo-50 hover:text-indigo-600'"/>
                    </div>
                </div>
            </div>

            <div v-if="showModal" class="fixed inset-0 z-[1000] flex items-center justify-center bg-slate-900/40 backdrop-blur-xl p-4 md:p-10">
    <div class="bg-white w-full max-w-4xl max-h-[90vh] rounded-[40px] shadow-[0_50px_100px_-20px_rgba(0,0,0,0.5)] overflow-hidden animate-in fade-in zoom-in duration-500 flex flex-col">
        
        <div class="p-8 md:p-10 flex justify-between items-center border-b border-slate-50 shrink-0">
            <div>
                <h2 class="text-3xl font-extrabold text-slate-900">{{ isEditing ? 'تعديل البيانات' : 'تعريف شريك جديد' }}</h2>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[3px] mt-1 italic">إدارة ملف الشريك الاستراتيجي</p>
            </div>
            <button @click="showModal = false" class="w-12 h-12 rounded-full bg-slate-50 text-slate-400 hover:bg-rose-50 hover:text-rose-500 transition-all flex items-center justify-center shadow-inner">
                <span class="material-icons">close</span>
            </button>
        </div>

        <div class="p-6 overflow-y-auto custom-scrollbar flex-1 text-right" dir="rtl">
    <form id="clientForm" @submit.prevent="submitForm" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            
            <div class="col-span-1 md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-3 bg-slate-50/50 p-5 rounded-[25px] border border-slate-100 shadow-sm">
                <div class="input-field">
                    <label class="mb-1 text-xs">الاسم الكامل للعميل</label>
                    <input v-model="form.name" type="text" placeholder="مثلاً: شركة التوريدات" class="py-2.5 px-4 text-sm">
                    <p v-if="form.errors.name" class="text-rose-500 text-[10px] font-bold mt-1 mr-2">{{ form.errors.name }}</p>
                </div>
                <div class="input-field">
                    <label class="mb-1 text-xs">الشخص المسؤول</label>
                    <input v-model="form.contact_person" type="text" placeholder="اسم المدير" class="py-2.5 px-4 text-sm">
                </div>
                <div class="input-field">
                    <label class="mb-1 text-xs">رقم التواصل</label>
                    <input v-model="form.phone" type="text" placeholder="059-000-0000" class="py-2.5 px-4 text-sm">
                    <p v-if="form.errors.phone" class="text-rose-500 text-[10px] font-bold mt-1 mr-2">{{ form.errors.phone }}</p>
                </div>
                <div class="input-field">
                    <label class="mb-1 text-xs">البريد الإلكتروني</label>
                    <input v-model="form.email" type="email" placeholder="mail@company.com" class="py-2.5 px-4 text-sm">
                </div>
            </div>

            <div class="bg-indigo-900 p-5 rounded-[25px] text-white space-y-4 shadow-xl relative overflow-hidden h-fit">
                <div class="input-field-dark">
                    <label class="text-indigo-300 text-xs mb-1 block">سقف الائتمان (₪)</label>
                    <input v-model="form.credit_limit" type="text" step="0.01" class="bg-white/10 border-none text-white rounded-xl w-full py-2.5 px-4 text-lg font-black outline-none focus:ring-2 focus:ring-white/20 transition-all">
                </div>
                <div class="input-field-dark">
                    <label class="text-indigo-300 text-xs mb-1 block">الرقم الضريبي</label>
                    <input v-model="form.tax_number" type="text" class="bg-white/10 border-none text-white rounded-xl w-full py-2.5 px-4 font-bold outline-none focus:ring-2 focus:ring-white/20 transition-all">
                </div>
                <div class="flex items-center gap-3 bg-white/5 p-3 rounded-xl border border-white/5">
                    <input type="checkbox" v-model="form.is_active" id="active_check" class="w-5 h-5 rounded border-none bg-indigo-500 text-indigo-400 focus:ring-0 cursor-pointer">
                    <label for="active_check" class="text-xs font-bold cursor-pointer select-none">الحساب مفعل</label>
                </div>
            </div>

            <div class="col-span-1 md:col-span-3 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="input-field bg-slate-50/30 p-4 rounded-[20px] border border-slate-50">
                    <label class="mb-1 text-xs">العنوان الجغرافي</label>
                    <input v-model="form.address" type="text" placeholder="المدينة، الشارع..." class="py-2 px-0 bg-transparent border-b border-slate-200 rounded-none focus:border-indigo-500 transition-all text-sm">
                </div>
                <div class="input-field bg-slate-50/30 p-4 rounded-[20px] border border-slate-50">
                    <label class="mb-1 text-xs">ملاحظات إدارية</label>
                    <textarea v-model="form.notes" rows="1" placeholder="أية شروط..." class="py-2 px-0 bg-transparent border-b border-slate-200 rounded-none focus:border-indigo-500 transition-all text-sm resize-none"></textarea>
                </div>
            </div>
        </div>
    </form>
</div>

        <div class="px-6 py-4 border-t border-slate-50 flex justify-end items-center gap-3 bg-slate-50/30 shrink-0 rounded-b-[40px]">
    <button type="button" 
            @click="showModal = false" 
            class="px-5 py-2.5 text-xs font-bold text-slate-400 hover:text-rose-500 hover:bg-rose-50 rounded-xl transition-all">
        إلغاء العملية
    </button>

    <button type="submit" 
            form="clientForm" 
            :disabled="form.processing" 
            class="bg-indigo-600 text-white px-8 py-2.5 rounded-xl font-bold text-xs shadow-lg shadow-indigo-200 hover:bg-indigo-700 hover:-translate-y-0.5 active:translate-y-0 transition-all flex items-center gap-2">
        <span v-if="form.processing" class="material-icons text-sm animate-spin">sync</span>
        <span class="material-icons text-sm" v-else>check_circle</span>
        {{ isEditing ? 'تحديث البيانات' : 'حفظ الشريك' }}
    </button>
</div>
    </div>
</div>
        </div>
    </Layout>
</template>

<style>
/* استيراد الخطوط لتكون الصفحة ناعمة واحترافية */
@import url('https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@300;400;500;600;700&family=Inter:wght@400;600;800&display=swap');

.font-app {
    font-family: 'IBM+Plex+Sans+Arabic', 'Inter', sans-serif;
}

/* تنسيق حقول الإدخال لتكون "Soft UI" */
.input-field label {
    @apply text-[11px] font-bold text-slate-400 uppercase pr-3 block mb-3 tracking-widest;
}

.input-field input, .input-field textarea {
    @apply w-full bg-white border border-slate-200/60 rounded-[18px] px-6 py-4 text-sm font-semibold text-slate-700 focus:ring-[6px] focus:ring-indigo-600/5 focus:border-indigo-600/30 transition-all outline-none shadow-sm placeholder:text-slate-300;
}

.input-field-dark label {
    @apply text-[11px] font-bold uppercase pr-2 block mb-3 tracking-widest;
}

/* تعديل السكرول بار ليناسب التصميم */
::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}
::-webkit-scrollbar-track {
    background: #f1f1f1;
}
::-webkit-scrollbar-thumb {
    background: #e2e8f0;
    border-radius: 10px;
}
::-webkit-scrollbar-thumb:hover {
    background: #cbd5e1;
}
</style>