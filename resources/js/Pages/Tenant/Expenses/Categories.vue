<script setup>
import { ref, computed } from 'vue';
import { useForm, Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    categories: Array
});

const form = useForm({
    name: '',
    type: 'office' // القيمة الافتراضية
});

// تقسيم التصنيفات حسب النوع برمجياً في الواجهة
const groupedCategories = computed(() => {
    return {
        vehicle: props.categories.filter(c => c.type === 'vehicle'),
        driver: props.categories.filter(c => c.type === 'driver'),
        office: props.categories.filter(c => c.type === 'office'),
    };
});

const submit = () => {
    form.post(route('expense-categories.store'), {
        onSuccess: () => form.reset('name'),
    });
};

const deleteCategory = (id) => {
    console.log("محاولة حذف التصنيف رقم: ", id); // للفحص في الـ Console
    if (confirm('هل أنت متأكد؟')) {
        router.delete(route('expense-categories.destroy', id), {
            onBefore: () => console.log("بدأ إرسال الطلب..."),
            onSuccess: () => {
                console.log("تم الحذف بنجاح من السيرفر");
                alert("تم الحذف!");
            },
            onError: (errors) => {
                console.error("خطأ من السيرفر:", errors);
            },
            onFinish: () => console.log("انتهت العملية"),
        });
    }
};
</script>

<template>

    <Head title="إدارة تصنيفات المصاريف" />

    <AuthenticatedLayout>
        <div class="p-8 space-y-8 bg-[#F8FAFC] min-h-screen text-right" dir="rtl">
            <div
                class="bg-white p-6 md:p-8 rounded-[40px] shadow-[0_20px_50px_rgba(0,0,0,0.04)] border border-gray-50 flex flex-col lg:flex-row justify-between items-center gap-6">
                <div class="flex items-center gap-5 shrink-0">
                    <div
                        class="w-14 h-14 bg-slate-900 rounded-[22px] flex items-center justify-center shadow-lg rotate-2">
                        <span class="material-icons text-white text-2xl -rotate-2">category</span>
                    </div>
                    <div>
                        <h1 class="text-2xl font-[950] text-slate-800 tracking-tight leading-none">هيكلة المصاريف</h1>
                        <p
                            class="text-[10px] font-black text-slate-400 mt-2 uppercase tracking-[0.3em] flex items-center gap-2">
                            <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full animate-pulse"></span>
                            إدارة مراكز التكلفة
                        </p>
                    </div>
                </div>

                <form @submit.prevent="submit"
                    class="flex flex-wrap lg:flex-nowrap gap-3 w-full lg:w-auto bg-slate-100/50 p-2 rounded-[28px] border border-slate-200/50">
                    <div class="relative flex-1 lg:w-64">
                        <input v-model="form.name" type="text" placeholder="اسم التصنيف..."
                            class="w-full h-[54px] bg-white border-none rounded-[20px] px-5 pr-11 font-bold text-slate-700 shadow-sm placeholder:text-slate-300 focus:ring-2 focus:ring-indigo-500/20 transition-all">
                        <span
                            class="material-icons absolute right-4 top-1/2 -translate-y-1/2 text-slate-300 text-xl">label</span>
                    </div>

                    <div class="relative flex-1 lg:w-60 group">
                        <select v-model="form.type"
                            class="w-full h-[54px] bg-white border-none rounded-[20px] py-0 pr-11 pl-4 font-black text-indigo-600 shadow-sm appearance-none cursor-pointer focus:ring-2 focus:ring-indigo-500/20 transition-all leading-[54px] overflow-hidden">
                            <option value="office" class="py-2">🏢 إداري / عام</option>
                            <option value="vehicle" class="py-2">🚛 مرتبط بالشاحنات</option>
                            <option value="driver" class="py-2">👤 مرتبط بالسائقين</option>
                        </select>

                    </div>

                    <button :disabled="form.processing"
                        class="h-[54px] bg-slate-900 text-white px-8 rounded-[20px] font-black text-[11px] uppercase tracking-[0.15em] hover:bg-indigo-600 transition-all active:scale-95 shadow-lg shadow-slate-200 disabled:opacity-50 flex items-center justify-center gap-2 shrink-0">
                        <span>إضافة التصنيف</span>
                        <span class="material-icons text-sm">add_circle</span>
                    </button>
                </form>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                <div class="space-y-4">
                    <div class="flex items-center gap-3 px-4">
                        <div
                            class="w-10 h-10 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center shadow-sm">
                            <span class="material-icons text-sm">local_shipping</span>
                        </div>
                        <h3 class="font-black text-slate-700 uppercase tracking-tighter">تصنيفات الشاحنات</h3>
                    </div>

                    <div v-for="cat in groupedCategories.vehicle" :key="cat.id"
                        class="group bg-white p-6 rounded-[30px] border border-white shadow-sm hover:shadow-xl hover:shadow-indigo-100/50 transition-all relative overflow-hidden">
                        <div class="flex justify-between items-start relative z-10">
                            <div>
                                <h4 class="font-black text-slate-800 text-lg">{{ cat.name }}</h4>
                                <div class="mt-2 space-y-1">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">إجمالي الصرف: <span
                                            class="text-indigo-600">{{ cat.total_spent || 0 }} ₪</span></p>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">عدد السندات: <span
                                            class="text-slate-600">{{ cat.expenses_count }}</span></p>
                                </div>
                            </div>
                            <button @click="deleteCategory(cat.id)"
                                class="opacity-0 group-hover:opacity-100 p-2 text-slate-300 hover:text-rose-500 transition-all">
                                <span class="material-icons text-sm">delete_outline</span>
                            </button>
                        </div>
                        <div class="absolute -bottom-2 -left-2 text-indigo-50/30 font-black text-5xl select-none">{{
                            cat.expenses_count }}</div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center gap-3 px-4">
                        <div
                            class="w-10 h-10 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center shadow-sm">
                            <span class="material-icons text-sm">badge</span>
                        </div>
                        <h3 class="font-black text-slate-700 uppercase tracking-tighter">تصنيفات الموظفين</h3>
                    </div>

                    <div v-for="cat in groupedCategories.driver" :key="cat.id"
                        class="group bg-white p-6 rounded-[30px] border border-white shadow-sm hover:shadow-xl hover:shadow-emerald-100/50 transition-all relative overflow-hidden">
                        <div class="flex justify-between items-start relative z-10">
                            <div>
                                <h4 class="font-black text-slate-800 text-lg">{{ cat.name }}</h4>
                                <div class="mt-2 space-y-1">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">إجمالي الصرف: <span
                                            class="text-emerald-600">{{ cat.total_spent || 0 }} ₪</span></p>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">سندات نشطة: <span
                                            class="text-slate-600">{{ cat.expenses_count }}</span></p>
                                </div>
                            </div>
                            <button @click="deleteCategory(cat.id)"
                                class="opacity-0 group-hover:opacity-100 p-2 text-slate-300 hover:text-rose-500 transition-all">
                                <span class="material-icons text-sm">delete_outline</span>
                            </button>
                        </div>
                        <div class="absolute -bottom-2 -left-2 text-emerald-50/30 font-black text-5xl select-none">{{
                            cat.expenses_count }}</div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center gap-3 px-4">
                        <div
                            class="w-10 h-10 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center shadow-sm">
                            <span class="material-icons text-sm">business</span>
                        </div>
                        <h3 class="font-black text-slate-700 uppercase tracking-tighter">مصاريف إدارية وعامة</h3>
                    </div>

                    <div v-for="cat in groupedCategories.office" :key="cat.id"
                        class="group bg-white p-6 rounded-[30px] border border-white shadow-sm hover:shadow-xl hover:shadow-amber-100/50 transition-all relative overflow-hidden">
                        <div class="flex justify-between items-start relative z-10">
                            <div>
                                <h4 class="font-black text-slate-800 text-lg">{{ cat.name }}</h4>
                                <div class="mt-2 space-y-1">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">إجمالي الصرف: <span
                                            class="text-amber-600">{{ cat.total_spent || 0 }} ₪</span></p>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase">عمليات مسجلة: <span
                                            class="text-slate-600">{{ cat.expenses_count }}</span></p>
                                </div>
                            </div>
                            <button @click="deleteCategory(cat.id)"
                                class="opacity-0 group-hover:opacity-100 p-2 text-slate-300 hover:text-rose-500 transition-all">
                                <span class="material-icons text-sm">delete_outline</span>
                            </button>
                        </div>
                        <div class="absolute -bottom-2 -left-2 text-amber-50/30 font-black text-5xl select-none">{{
                            cat.expenses_count }}</div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>