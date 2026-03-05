<script setup>
import { ref, computed } from 'vue';
import { useForm, router, Head } from '@inertiajs/vue3';
import Layout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    payments: Object,
    clients: Array,
});

const isModalOpen = ref(false);

const form = useForm({
    client_id: '',
    amount: '',
    payment_date: new Date().toISOString().substr(0, 10),
    method: 'cash',
    reference_number: '',
    notes: '',
});

const paymentMethodsNames = {
    'cash': 'نقداً',
    'check': 'شيك',
    'bank_transfer': 'تحويل بنكي'
};

const totalReceived = computed(() => {
    return props.payments.data.reduce((acc, p) => acc + parseFloat(p.amount), 0);
});

const openCreateModal = () => {
    form.reset();
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
    form.reset();
};

const submit = () => {
    form.post(route('payments.store'), {
        onSuccess: () => closeModal(),
    });
};
</script>

<template>
    <Layout>
        <Head title="إدارة السندات" />
        <div class="p-8 bg-gray-50 min-h-screen font-sans" dir="rtl">
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
                <div>
                    <h1 class="text-3xl font-extrabold text-slate-800">التحصيلات المالية</h1>
                    <p class="text-slate-500 mt-2">تتبع المبالغ المستلمة من العملاء وإدارة السندات.</p>
                </div>
                <button @click="openCreateModal" class="flex items-center justify-center bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-xl shadow-lg transition-all transform hover:-translate-y-1">
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span class="font-bold">إصدار سند جديد</span>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100 flex items-center">
                    <div class="bg-green-100 p-4 rounded-xl ml-4 text-green-600">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    </div>
                    <div>
                        <p class="text-sm text-slate-500">تحصيلات الصفحة الحالية</p>
                        <p class="text-2xl font-black text-slate-800">{{ totalReceived.toLocaleString() }} ₪</p>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <table class="w-full text-right">
                    <thead>
                        <tr class="bg-slate-50 border-b border-gray-100">
                            <th class="p-5 font-bold text-slate-700">العميل</th>
                            <th class="p-5 font-bold text-slate-700">المبلغ</th>
                            <th class="p-5 font-bold text-slate-700">التاريخ</th>
                            <th class="p-5 font-bold text-slate-700 text-center">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        <tr v-for="payment in payments.data" :key="payment.id" class="hover:bg-indigo-50/30 transition-colors">
                            <td class="p-5">
                                <div class="font-bold text-slate-800">{{ payment.client?.name }}</div>
                                <div class="text-xs text-slate-400">#{{ payment.id }}</div>
                            </td>
                            <td class="p-5 text-green-600 font-black text-lg">
                                {{ parseFloat(payment.amount).toLocaleString() }} ₪
                            </td>
                            <td class="p-5">
                                <div class="text-slate-700">{{ payment.payment_date }}</div>
                                <span class="text-[10px] px-2 py-0.5 rounded-full font-bold bg-blue-100 text-blue-700">
                                    {{ paymentMethodsNames[payment.method] || payment.method }} 
                                </span>
                            </td>
                            <td class="p-5 text-center">
                                <span class="text-slate-400 text-sm">لا تتوفر إجراءات</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="isModalOpen" class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
            <div class="bg-white rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden">
                <div class="bg-indigo-600 p-6 text-white flex justify-between items-center">
                    <h3 class="text-xl font-bold">إصدار سند قبض جديد</h3>
                    <button @click="closeModal" class="text-white hover:text-gray-200 text-2xl">&times;</button>
                </div>
                
                <form @submit.prevent="submit" class="p-8 space-y-5">
                    <div class="space-y-1">
                        <label class="text-sm font-bold text-slate-700">العميل المستهدف</label>
                        <select v-model="form.client_id" class="w-full border-gray-200 rounded-xl p-3 shadow-sm focus:ring-indigo-500" required>
                            <option value="" disabled>اختر العميل</option>
                            <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.name }}</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-sm font-bold text-slate-700">المبلغ</label>
                            <input v-model="form.amount" type="number" step="0.01" class="w-full border-gray-200 rounded-xl p-3 shadow-sm" placeholder="0.00" required>
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-bold text-slate-700">التاريخ</label>
                            <input v-model="form.payment_date" type="date" class="w-full border-gray-200 rounded-xl p-3 shadow-sm" required>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label class="text-sm font-bold text-slate-700">طريقة الدفع</label>
                            <select v-model="form.method" class="w-full border-gray-200 rounded-xl p-3 shadow-sm">
                                <option value="cash">نقداً</option>
                                <option value="check">شيك</option>
                                <option value="bank_transfer">تحويل بنكي</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label class="text-sm font-bold text-slate-700">رقم المرجع</label>
                            <input v-model="form.reference_number" type="text" class="w-full border-gray-200 rounded-xl p-3 shadow-sm" placeholder="اختياري">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-sm font-bold text-slate-700">ملاحظات</label>
                        <textarea v-model="form.notes" rows="2" class="w-full border-gray-200 rounded-xl p-3 shadow-sm" placeholder="اكتب ملاحظاتك هنا..."></textarea>
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="submit" :disabled="form.processing" class="flex-1 bg-indigo-600 text-white py-4 rounded-2xl font-bold shadow-lg hover:bg-indigo-700 disabled:bg-gray-400 transition-all">
                            {{ form.processing ? 'جاري الحفظ...' : 'تأكيد وحفظ السند' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Layout>
</template>