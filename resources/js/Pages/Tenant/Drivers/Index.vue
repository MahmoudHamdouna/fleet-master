<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { useForm, Head, router, Link } from "@inertiajs/vue3";
import Swal from 'sweetalert2';
import { watch, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    drivers: Object, // Laravel Paginated Object
    errors: Object,
    filters: Object,
    archivedCount: Number,
    isArchivedView: Boolean,
});

// --- State Controls ---
const isFormVisible = ref(false);
const isEditModalOpen = ref(false);
const editingDriver = ref(null);
const searchTerm = ref(props.filters?.search || "");
const zoomedImage = ref(null);

// Toast Notification
const toast = Swal.mixin({
    toast: true,
    position: 'top-right',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
});

const page = usePage();
watch(() => page.props.flash?.success, (message) => {
    if (message) toast.fire({ icon: 'success', title: message });
}, { immediate: true });

// --- Functions ---
const formatDate = (dateString) => {
    if (!dateString) return "--";
    return new Date(dateString).toLocaleDateString("ar-EG", { year: "numeric", month: "short", day: "numeric" });
};

const applyFilters = () => {
    router.get(route("drivers.index"), 
        { search: searchTerm.value, view: props.isArchivedView ? "archived" : "active" },
        { preserveState: true, replace: true }
    );
};

// --- Form الإضافة (Add Form) ---
const form = useForm({
    name: "", 
    phone: "", 
    email: "", 
    identity_number: "", 
    license_number: "",
    license_expiry: "", 
    nationality: "", 
    joined_at: new Date().toISOString().substr(0, 10),
    photo: null, 
    license_image: null,
});

const submitStore = () => {
    form.post(route("drivers.store"), {
        forceFormData: true,
        onSuccess: () => { form.reset(); isFormVisible.value = false; },
    });
};

// --- Form التعديل (Edit Form) ---
const editForm = useForm({
    _method: "PUT", // ضروري لرفع الملفات في Laravel
    name: "", 
    phone: "", 
    email: "", 
    identity_number: "", 
    license_number: "",
    license_expiry: "", 
    nationality: "", 
    joined_at: "",
    photo: null, 
    license_image: null,
});

const openEditModal = (driver) => {
    editingDriver.value = driver;
    editForm.name = driver.name || "";
    editForm.phone = driver.phone || "";
    editForm.email = driver.email || "";
    editForm.identity_number = driver.identity_number || "";
    editForm.license_number = driver.license_number || "";
    editForm.license_expiry = driver.license_expiry ? driver.license_expiry.split("T")[0] : "";
    editForm.joined_at = driver.joined_at ? driver.joined_at.split("T")[0] : "";
    editForm.nationality = driver.nationality || "";
    editForm.photo = null; 
    editForm.license_image = null;
    isEditModalOpen.value = true;
};

const submitUpdate = () => {
    editForm.post(route("drivers.update", editingDriver.value.id), {
        forceFormData: true,
        onSuccess: () => (isEditModalOpen.value = false),
    });
};

const confirmAction = (title, text, icon, confirmText, callback) => {
    Swal.fire({
        title, text, icon,
        showCancelButton: true,
        confirmButtonColor: icon === 'error' ? '#ef4444' : '#4f46e5',
        confirmButtonText: confirmText,
        cancelButtonText: 'إلغاء',
        reverseButtons: true,
    }).then((result) => { if (result.isConfirmed) callback(); });
};
</script>

<template>
    <Head title="إدارة السائقين" />
    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#f8fafc] py-8 px-4 text-right font-sans" dir="rtl">
            <div class="max-w-[1600px] mx-auto">
                
                <div class="mb-10 flex flex-col md:flex-row justify-between items-center gap-6">
                    <h1 class="text-3xl font-black text-slate-800 flex items-center gap-4">
                        <div class="p-3 bg-indigo-600 rounded-2xl shadow-lg shadow-indigo-100">
                            <span class="material-icons text-white">local_shipping</span>
                        </div>
                        منظومة السائقين المحترفة
                    </h1>
                    <button v-if="!isArchivedView" @click="isFormVisible = !isFormVisible"
                        class="px-8 py-4 rounded-2xl font-black flex items-center gap-3 transition-all shadow-xl border cursor-pointer active:scale-95"
                        :class="isFormVisible ? 'bg-red-50 border-red-200 text-red-600' : 'bg-indigo-600 border-indigo-700 text-white shadow-indigo-200'">
                        <span class="material-icons">{{ isFormVisible ? "close" : "person_add" }}</span>
                        <span>{{ isFormVisible ? "إلغاء العملية" : "إضافة سائق جديد" }}</span>
                    </button>
                </div>

                <transition name="slide">
                    <div v-if="isFormVisible" class="bg-white p-10 rounded-[3rem] shadow-2xl border border-slate-100 mb-10 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-2 h-full bg-indigo-600"></div>
                        <h3 class="text-xl font-black text-slate-700 mb-8 flex items-center gap-2">
                            <span class="material-icons text-indigo-500">edit_document</span>
                            بيانات السائق الجديد
                        </h3>
                        <form @submit.prevent="submitStore">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-10">
                                <div v-for="(label, field) in { 
                                    name: 'الاسم الكامل', 
                                    phone: 'رقم الجوال',
                                    nationality: 'الجنسية', 
                                    identity_number: 'رقم الهوية / الإقامة', 
                                    license_number: 'رقم الرخصة' 
                                }" :key="field">
                                    <label class="block text-sm font-bold text-slate-500 mb-2 mr-1">{{ label }}</label>
                                    <input v-model="form[field]" type="text" 
                                        :class="errors[field] ? 'border-red-300 bg-red-50 ring-red-50' : 'border-slate-200 bg-slate-50 focus:ring-4 focus:ring-indigo-100'"
                                        class="w-full rounded-2xl p-4 border focus:bg-white outline-none font-bold transition-all shadow-sm" />
                                    <p v-if="errors[field]" class="text-red-500 text-[10px] mt-2 font-bold">{{ errors[field] }}</p>
                                </div>

                                <div v-for="(label, field) in { 
                                    email: 'البريد الإلكتروني', 
                                    license_expiry: 'تاريخ انتهاء الرخصة',
                                    joined_at: 'تاريخ التعيين'
                                }" :key="field">
                                    <label class="block text-sm font-bold text-slate-500 mb-2 mr-1">{{ label }}</label>
                                    <input v-model="form[field]" :type="field.includes('at') || field.includes('expiry') ? 'date' : 'text'" 
                                        :class="errors[field] ? 'border-red-300 bg-red-50' : 'border-slate-200 bg-slate-50'"
                                        class="w-full rounded-2xl p-4 border outline-none font-bold shadow-sm" />
                                    <p v-if="errors[field]" class="text-red-500 text-[10px] mt-2 font-bold">{{ errors[field] }}</p>
                                </div>

                                <div class="col-span-1 md:col-span-2" v-for="(label, field) in { photo: 'الصورة الشخصية', license_image: 'صورة الرخصة' }" :key="field">
                                    <label class="block text-sm font-bold text-slate-500 mb-2 mr-1">{{ label }}</label>
                                    <div class="relative group">
                                        <input type="file" @input="form[field] = $event.target.files[0]" class="hidden" :id="field + '-add'" accept="image/*" />
                                        <label :for="field + '-add'" class="flex items-center justify-between px-6 h-[65px] bg-slate-50 border-2 border-dashed border-slate-200 rounded-2xl cursor-pointer group-hover:border-indigo-400 group-hover:bg-indigo-50 transition-all">
                                            <span class="text-sm font-bold text-slate-500">{{ form[field] ? form[field].name : 'اضغط لاختيار ملف...' }}</span>
                                            <span class="material-icons text-slate-400 group-hover:text-indigo-500">cloud_upload</span>
                                        </label>
                                    </div>
                                    <p v-if="errors[field]" class="text-red-500 text-[10px] mt-2 font-bold">{{ errors[field] }}</p>
                                </div>
                            </div>

                            <div class="flex justify-center pt-6 border-t">
                                <button type="submit" :disabled="form.processing" class="w-full md:w-96 h-16 bg-indigo-600 text-white rounded-2xl font-black text-xl shadow-2xl hover:bg-indigo-700 transition-all active:scale-95 flex items-center justify-center gap-3">
                                    <span v-if="form.processing" class="animate-spin material-icons">sync</span>
                                    <span v-else class="material-icons">check_circle</span>
                                    حفظ البيانات والوثائق
                                </button>
                            </div>
                        </form>
                    </div>
                </transition>

                <div class="flex flex-col md:flex-row gap-4 mb-8">
                    <div class="relative flex-1">
                        <span class="material-icons absolute right-5 top-1/2 -translate-y-1/2 text-slate-300">search</span>
                        <input v-model="searchTerm" @input="applyFilters" type="text" placeholder="ابحث بكل البيانات..." 
                            class="w-full bg-white border-none rounded-2xl py-5 pr-14 pl-6 shadow-sm focus:ring-2 focus:ring-indigo-500 outline-none font-bold text-slate-600" />
                    </div>
                    <button @click="router.get(route('drivers.index'), { view: isArchivedView ? 'active' : 'archived' })"
                        class="px-10 py-5 rounded-2xl font-black shadow-md border border-slate-100 flex items-center gap-3 transition-all hover:scale-105"
                        :class="isArchivedView ? 'bg-amber-500 text-white' : 'bg-white text-slate-500'">
                        <span class="material-icons">{{ isArchivedView ? 'groups' : 'archive' }}</span>
                        {{ isArchivedView ? 'السائقين النشطين' : 'الأرشيف (' + archivedCount + ')' }}
                    </button>
                </div>

                <div class="bg-white rounded-[2rem] shadow-xl border border-slate-100 overflow-hidden">
    <table class="w-full text-right border-collapse table-fixed">
        <thead>
            <tr class="bg-slate-50/50 text-slate-400 text-[11px] font-black uppercase tracking-wider">
                <th class="p-4 w-[22%]">السائق</th>
                <th class="p-4 w-[18%]">التواصل</th>
                <th class="p-4 w-[18%] text-center">الهوية / الجنسية</th>
                <th class="p-4 w-[18%] text-center">بيانات الرخصة</th>
                <th class="p-4 w-[12%] text-center">الوثيقة</th>
                <th class="p-4 w-[12%] text-left">التحكم</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
            <tr v-for="driver in drivers.data" :key="driver.id" class="hover:bg-indigo-50/30 transition-all group">
                <td class="p-4">
                    <div class="flex items-center gap-3">
                        <div @click="zoomedImage = driver.photo_path ? '/storage/'+driver.photo_path : null" 
                            class="w-12 h-12 rounded-xl border-2 border-white shadow-sm overflow-hidden cursor-zoom-in shrink-0">
                            <img v-if="driver.photo_path" :src="'/storage/' + driver.photo_path" class="w-full h-full object-cover" />
                            <div v-else class="w-full h-full bg-slate-100 flex items-center justify-center text-slate-300"><span class="material-icons text-xl">person</span></div>
                        </div>
                        <div class="truncate">
                            <div class="font-black text-slate-800 text-sm leading-tight truncate">{{ driver.name }}</div>
                            <div class="text-[9px] text-indigo-500 font-black mt-0.5 uppercase">انضم: {{ formatDate(driver.joined_at) }}</div>
                        </div>
                    </div>
                </td>
                <td class="p-4">
                    <div class="font-black text-slate-700 text-xs">{{ driver.phone }}</div>
                    <div class="text-[10px] text-slate-500 truncate">{{ driver.email || 'بدون إيميل' }}</div>
                </td>
                <td class="p-4 text-center">
                    <div class="font-black text-slate-700 text-xs tracking-wider">{{ driver.identity_number }}</div>
                    <div class="text-[9px] bg-indigo-50 text-indigo-600 px-2 py-0.5 rounded-full inline-block mt-1 font-black">{{ driver.nationality || '---' }}</div>
                </td>
                <td class="p-4 text-center">
                    <div class="text-[11px] font-black text-slate-600">رقم: {{ driver.license_number }}</div>
                    <div class="text-[10px] font-black mt-1 inline-flex items-center gap-1" :class="new Date(driver.license_expiry) < new Date() ? 'text-red-500' : 'text-emerald-600'">
                        {{ formatDate(driver.license_expiry) }}
                    </div>
                </td>
                <td class="p-4 text-center">
                    <div v-if="driver.license_image_path" @click="zoomedImage = '/storage/' + driver.license_image_path" 
                        class="w-12 h-8 mx-auto rounded-lg border shadow-sm cursor-zoom-in overflow-hidden">
                        <img :src="'/storage/' + driver.license_image_path" class="w-full h-full object-cover" />
                    </div>
                    <span v-else class="text-[9px] text-slate-300 italic font-bold">لا يوجد</span>
                </td>
                <td class="p-4 text-left">
                    <div class="flex justify-start gap-1.5">
                        <template v-if="!isArchivedView">
                            <button @click="openEditModal(driver)" class="text-indigo-600 p-2 hover:bg-indigo-50 rounded-xl transition-all"><span class="material-icons text-lg">edit</span></button>
                            <button @click="confirmAction('أرشفة السائق؟', '', 'warning', 'نعم', () => router.delete(route('drivers.destroy', driver.id)))" class="text-slate-300 p-2 hover:text-red-500 transition-all"><span class="material-icons text-lg">archive</span></button>
                        </template>
                        <template v-else>
                            <button @click="confirmAction('استعادة؟', '', 'question', 'نعم', () => router.post(route('drivers.restore', driver.id)))" class="text-emerald-600 p-2 hover:bg-emerald-50 rounded-xl transition-all"><span class="material-icons text-lg">restore</span></button>
                            <button @click="confirmAction('حذف نهائي؟', '', 'error', 'حذف', () => router.delete(route('drivers.forceDelete', driver.id)))" class="text-red-400 p-2 hover:text-red-600 transition-all"><span class="material-icons text-lg">delete_forever</span></button>
                        </template>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <div v-if="drivers.links.length > 3" class="p-5 bg-slate-50/50 border-t flex justify-between items-center">
        <span class="text-xs font-bold text-slate-400 uppercase">إجمالي: {{ drivers.total }}</span>
        <div class="flex gap-1.5">
            <template v-for="(link, i) in drivers.links" :key="i">
                <Link v-if="link.url" :href="link.url" 
                    class="w-9 h-9 flex items-center justify-center rounded-xl text-xs font-black transition-all border"
                    :class="link.active ? 'bg-indigo-600 text-white border-indigo-600 shadow-md' : 'bg-white text-slate-500 border-slate-100 hover:bg-indigo-50'">
                    <span v-html="link.label"></span>
                </Link>
                <span v-else v-html="link.label" class="w-9 h-9 flex items-center justify-center text-slate-200 text-xs"></span>
            </template>
        </div>
    </div>
</div>
            </div>
        </div>

        <transition name="fade">
            <div v-if="isEditModalOpen" class="fixed inset-0 z-[150] flex items-center justify-center bg-slate-900/60 backdrop-blur-md p-6">
                <div class="bg-white rounded-[4rem] shadow-2xl w-full max-w-5xl max-h-[95vh] overflow-hidden flex flex-col text-right">
                    <div class="p-10 border-b flex justify-between items-center bg-white sticky top-0 z-10">
                        <div>
                            <h3 class="text-3xl font-black text-slate-800">تعديل الملف الوظيفي</h3>
                            <p class="text-slate-400 font-bold">تحديث بيانات: {{ editingDriver.name }}</p>
                        </div>
                        <button @click="isEditModalOpen = false" class="text-slate-300 hover:text-red-500 transition-colors"><span class="material-icons text-5xl">cancel</span></button>
                    </div>
                    <form @submit.prevent="submitUpdate" class="p-12 overflow-y-auto">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mb-12">
                            <div v-for="(label, field) in { 
    name: 'الاسم', phone: 'الجوال', email: 'الإيميل', 
    identity_number: 'الهوية', license_number: 'الرخصة', nationality: 'الجنسية',
    license_expiry: 'انتهاء الرخصة', joined_at: 'التعيين'
}" :key="field">
    <label class="block text-xs font-black text-slate-400 mb-2 uppercase tracking-widest mr-1">{{ label }}</label>
    
    <input v-model="editForm[field]" 
        :type="(field === 'license_expiry' || field === 'joined_at') ? 'date' : 'text'" 
        class="w-full bg-slate-50 border-slate-200 rounded-2xl p-4 border outline-none focus:ring-4 focus:ring-indigo-50 font-black text-slate-700 shadow-sm" />
    
    <p v-if="errors[field]" class="text-red-500 text-[10px] mt-2 font-black uppercase">{{ errors[field] }}</p>
</div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 p-10 bg-indigo-50/50 rounded-[3rem] mb-12 border-2 border-dashed border-indigo-100">
                            <div v-for="(label, field) in { photo: 'الصورة الشخصية', license_image: 'صورة الرخصة' }" :key="field">
                                <label class="block text-xs font-black text-indigo-500 mb-4 text-center uppercase tracking-widest">{{ label }} الجديدة (اختياري)</label>
                                <div class="relative">
                                    <input type="file" @input="editForm[field] = $event.target.files[0]" class="hidden" :id="field + '-edit'" accept="image/*" />
                                    <label :for="field + '-edit'" class="flex items-center justify-center gap-4 w-full bg-white border border-indigo-100 rounded-2xl h-[70px] cursor-pointer hover:shadow-xl transition-all border-solid">
                                        <span class="material-icons text-indigo-400 text-3xl">add_photo_alternate</span>
                                        <span class="text-sm font-black text-slate-600 truncate max-w-[200px]">{{ editForm[field] ? editForm[field].name : 'تغيير الوثيقة...' }}</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-5 sticky bottom-0 bg-white pt-4">
                            <button type="submit" :disabled="editForm.processing" class="flex-[2] h-20 rounded-[2rem] bg-indigo-600 text-white font-black text-2xl hover:bg-indigo-700 shadow-2xl shadow-indigo-200 transition-all active:scale-95 flex items-center justify-center gap-3">
                                <span v-if="editForm.processing" class="animate-spin material-icons">sync</span>
                                <span v-else class="material-icons text-3xl">save</span>
                                حفظ التحديثات النهائية
                            </button>
                            <button @click="isEditModalOpen = false" type="button" class="flex-1 h-20 rounded-[2rem] bg-slate-100 text-slate-500 font-black text-2xl hover:bg-slate-200 transition-all">إلغاء</button>
                        </div>
                    </form>
                </div>
            </div>
        </transition>

        <transition name="fade">
            <div v-if="zoomedImage" @click="zoomedImage = null" class="fixed inset-0 z-[200] bg-slate-950/95 backdrop-blur-2xl flex items-center justify-center cursor-zoom-out p-12">
                <div class="relative group max-w-5xl">
                    <img :src="zoomedImage" class="max-w-full max-h-[85vh] rounded-3xl shadow-[0_0_100px_rgba(0,0,0,0.5)] border-4 border-white/10 object-contain" />
                    <div class="absolute -top-16 left-1/2 -translate-x-1/2 bg-white/10 px-8 py-3 rounded-full text-white font-black backdrop-blur-md border border-white/20 flex items-center gap-2">
                        <span class="material-icons">close</span> اضغط للإغلاق
                    </div>
                </div>
            </div>
        </transition>

    </AuthenticatedLayout>
</template>

<style scoped>
.slide-enter-active, .slide-leave-active { transition: all 0.6s cubic-bezier(0.34, 1.56, 0.64, 1); max-height: 1200px; }
.slide-enter-from, .slide-leave-to { max-height: 0; opacity: 0; transform: scale(0.98) translateY(-20px); }

.fade-enter-active, .fade-leave-active { transition: all 0.4s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

::-webkit-scrollbar { width: 8px; }
::-webkit-scrollbar-track { background: #f8fafc; }
::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
</style>