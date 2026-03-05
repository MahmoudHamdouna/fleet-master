<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { useForm, Head, router, Link } from "@inertiajs/vue3";
import { ref } from "vue";
import Swal from "sweetalert2";

const props = defineProps({
  vehicles: {
    type: Object,
    default: () => ({ data: [], links: [] })
  },
  drivers: Object,
  errors: Object,
  filters: Object,
  archivedCount: Number,
  isArchivedView: Boolean,
});

// إدارة القوائم المنسدلة (Dropdowns)
const activeMenuId = ref(null);


// إعدادات التنبيهات
const toast = Swal.mixin({
  toast: true,
  position: "top-right",
  showConfirmButton: false,
  timer: 3000,
  timerProgressBar: true,
});

// حالات الموديلات (Modals)
const isAddModalOpen = ref(false);
const isEditModalOpen = ref(false);
const editingVehicle = ref(null);
const imagePreview = ref(null);

// الفلاتر والبحث
const filters = ref({
  search: props.filters?.search || "",
  status: props.filters?.status || "",
  fuel_type: props.filters?.fuel_type || "",
  expiry_warning: props.filters?.expiry_warning || false,
});

// دالة الفلترة: تضمن العودة للصفحة 1 عند أي عملية بحث أو تصفية
// استيراد دالة التنظيف (إذا لم تكن متوفرة يمكنك كتابتها يدوياً)
const applyFilters = () => {
  // 1. نجهز الكائن الأساسي
  const query = {
    search: filters.value.search || null,
    status: filters.value.status || null,
    fuel_type: filters.value.fuel_type || null,
    expiry_warning: filters.value.expiry_warning ? true : null,
    view: props.isArchivedView ? "archived" : null,
    page: 1, // دائماً نعود للصفحة الأولى عند التصفية
  };

  // 2. نحذف أي مفتاح قيمته null أو فارغة تماماً ليبقى الرابط نظيفاً
  const cleanQuery = Object.fromEntries(
    Object.entries(query).filter(([_, v]) => v !== null && v !== "")
  );

  // 3. نرسل الطلب بالبيانات النظيفة فقط
  router.get(route("vehicles.index"), cleanQuery, { 
    preserveState: true, 
    replace: true, 
    preserveScroll: true 
  });
};


const toggleExpiryFilter = () => {
  filters.value.expiry_warning = !filters.value.expiry_warning;
  applyFilters();
};

const clearFilters = () => {
  filters.value = { search: "", status: "", fuel_type: "", expiry_warning: false };
  applyFilters();
};

const cleanPaginationLabel = (label) => {
    if (label.includes('Previous')) return '<span class="material-icons text-sm">chevron_right</span>';
    if (label.includes('Next')) return '<span class="material-icons text-sm">chevron_left</span>';
    return label;
};

const statusForm = useForm({
  status: null,
});

// داخل <script setup>

// 1. دالة التحديث باستخدام router مباشرة (أسرع وأضمن)
const updateStatus = (vehicle, newStatus) => {
    // إغلاق القائمة فوراً لإعطاء إيحاء بالسرعة (Optimistic UI)
    activeMenuId.value = null;

    router.patch(route("vehicles.update-status", vehicle.id), {
        status: newStatus 
    }, {
        preserveScroll: true,
        onSuccess: () => {
            toast.fire({
                icon: "success",
                title: "تم تحديث الحالة بنجاح",
            });
        },
        onError: () => {
            toast.fire({
                icon: "error",
                title: "فشل تحديث الحالة",
            });
        }
    });
};

// 2. تعديل الـ toggleStatusMenu ليكون أكثر أماناً
const toggleStatusMenu = (id) => {
    activeMenuId.value = activeMenuId.value === id ? null : id;
};

// إزالة setTimeout من closeMenu أو استخدامه بحذر
const closeMenu = () => {
    // نترك مسافة زمنية كافية للـ Click ليحدث قبل الـ Blur
    setTimeout(() => { 
        activeMenuId.value = null; 
    }, 250); 
};

const statusConfig = {
  active: { label: "نشطة الآن", class: "bg-emerald-50 text-emerald-700 border-emerald-100 hover:bg-emerald-100", dot: "bg-emerald-500" },
  in_maintenance: { label: "تحت الصيانة", class: "bg-amber-50 text-amber-700 border-amber-100 hover:bg-amber-100", dot: "bg-amber-500" },
  retired: { label: "خارج الخدمة", class: "bg-rose-50 text-rose-700 border-rose-100 hover:bg-rose-100", dot: "bg-rose-500" },
};

const getLicenseStatus = (date) => {
  if (!date) return { color: "text-slate-300", label: "غير محدد", icon: "help_outline" };
  const expiryDate = new Date(date);
  const diffDays = Math.ceil((expiryDate - new Date()) / (1000 * 60 * 60 * 24));
  if (diffDays < 0) return { color: "text-rose-600 bg-rose-50 border-rose-100", label: "منتهي!", icon: "error_outline" };
  if (diffDays <= 30) return { color: "text-amber-600 bg-amber-50 border-amber-100", label: `ينتهي خلال ${diffDays} يوم`, icon: "warning_amber" };
  return { color: "text-emerald-600 bg-emerald-50 border-emerald-100", label: "ساري", icon: "verified" };
};

// النماذج (Forms)
const form = useForm({
  plate_number: "", model: "", year: new Date().getFullYear(), color: "",
  max_payload_weight: "", fuel_type: "diesel", driver_id: null, license_image: null, license_expiry: "",
});

const editForm = useForm({
  _method: "PUT", plate_number: "", model: "", year: "", color: "",
  max_payload_weight: "", fuel_type: "", driver_id: null, license_image: null, license_expiry: "",
});

const handleImageChange = (e, targetForm) => {
  const file = e.target.files[0];
  if (file) {
    targetForm.license_image = file;
    imagePreview.value = URL.createObjectURL(file);
  }
};

const submitStore = () => {
  form.post(route("vehicles.store"), {
    forceFormData: true,
    onSuccess: () => { isAddModalOpen.value = false; form.reset(); toast.fire({ icon: "success", title: "تمت إضافة الشاحنة" }); },
  });
};

const openEditModal = (vehicle) => {
  editingVehicle.value = vehicle;
  imagePreview.value = null;
  editForm.plate_number = vehicle.plate_number;
  editForm.model = vehicle.model;
  editForm.year = vehicle.year;
  editForm.color = vehicle.color;
  editForm.max_payload_weight = vehicle.max_payload_weight;
  editForm.fuel_type = vehicle.fuel_type;
  editForm.driver_id = vehicle.driver_id;
  editForm.license_expiry = vehicle.license_expiry;
  isEditModalOpen.value = true;
};

const submitUpdate = () => {
  editForm.post(route("vehicles.update", editingVehicle.value.id), {
    forceFormData: true,
    onSuccess: () => { isEditModalOpen.value = false; toast.fire({ icon: "success", title: "تم التحديث بنجاح" }); },
  });
};

const deleteVehicle = (id) => {
  Swal.fire({ title: "نقل للأرشيف؟", icon: "warning", showCancelButton: true, confirmButtonText: "نعم، أرشفة", confirmButtonColor: "#f59e0b" })
  .then((res) => { if (res.isConfirmed) router.delete(route("vehicles.destroy", id)); });
};

const restoreVehicle = (id) => {
  router.post(route("vehicles.restore", id));
};

const forceDeleteVehicle = (id) => {
  Swal.fire({ title: "حذف نهائي؟", text: "لا يمكن التراجع!", icon: "error", showCancelButton: true, confirmButtonText: "حذف للأبد", confirmButtonColor: "#ef4444" })
  .then((res) => { if (res.isConfirmed) router.delete(route("vehicles.forceDelete", id)); });
};

const toggleArchiveView = () => {
  router.get(route("vehicles.index"), { view: props.isArchivedView ? "active" : "archived" });
};
</script>

<template>
  <Head title="إدارة الأسطول" />
  <AuthenticatedLayout>
            <div class="min-h-screen bg-[#f8fafc] py-8 px-4 text-right font-sans" dir="rtl">

    <div class="max-w-7xl mx-auto py-8 px-6 text-right" dir="rtl">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-10">
        <div>
          <h1 class="text-3xl font-black text-slate-800 tracking-tight">إدارة الأسطول</h1>
          <p class="text-slate-400 text-sm mt-1">عرض وتحرير بيانات الشاحنات والسائقين</p>
        </div>
        <button v-if="!isArchivedView" @click="isAddModalOpen = true; imagePreview = null" class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-3 rounded-2xl font-bold flex items-center gap-2 transition-all shadow-lg shadow-indigo-100">
          <span class="material-icons text-sm">add</span>
          <span>إضافة شاحنة</span>
        </button>
      </div>

      <div class="bg-white/60 backdrop-blur-md rounded-[28px] p-3 mb-8 border border-slate-100 shadow-sm flex flex-wrap items-center gap-4">
        <div class="relative flex-1 min-w-[240px]">
          <span class="material-icons absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
          <input v-model="filters.search" @input="applyFilters" type="text" placeholder="رقم اللوحة، الموديل..." class="w-full bg-white border-slate-100 rounded-2xl py-3 pr-11 text-xs font-bold focus:ring-4 focus:ring-indigo-50 transition-all placeholder:text-slate-300" />
        </div>
        
        <button @click="toggleExpiryFilter" :class="filters.expiry_warning ? 'bg-rose-600 text-white shadow-lg shadow-rose-200' : 'bg-white text-rose-500 border-rose-100 hover:bg-rose-50'" class="px-5 py-2.5 rounded-2xl text-[10px] font-black border flex items-center gap-2 transition-all">
          <span class="material-icons text-[16px]">{{ filters.expiry_warning ? "notifications_active" : "notification_important" }}</span>
          <span>تنبيهات التراخيص</span>
        </button>

        <div class="flex items-center bg-slate-100/50 p-1 rounded-2xl gap-1">
          <button @click="filters.status = ''; applyFilters();" :class="filters.status === '' ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-400'" class="px-4 py-2 rounded-xl text-[10px] font-black transition-all">الكل</button>
          <button v-for="(config, key) in statusConfig" :key="key" @click="filters.status = key; applyFilters();" :class="filters.status === key ? 'bg-white shadow-sm' : 'text-slate-400'" class="px-4 py-2 rounded-xl text-[10px] font-black transition-all flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full" :class="config.dot"></span> {{ config.label }}
          </button>
        </div>

        <div class="relative">
          <select v-model="filters.fuel_type" @change="applyFilters" class="bg-white border-slate-100 rounded-2xl py-3 px-8 text-[10px] font-black text-slate-600 appearance-none focus:ring-4 focus:ring-indigo-50 transition-all cursor-pointer">
            <option value="">كل أنواع الوقود</option>
            <option value="diesel">ديزل</option>
            <option value="gasoline">بنزين</option>
            <option value="electric">كهرباء</option>
          </select>
          <span class="material-icons absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400 pointer-events-none">local_gas_station</span>
        </div>

        <button v-if="filters.search || filters.status || filters.fuel_type" @click="clearFilters" class="w-10 h-10 flex items-center justify-center rounded-2xl bg-rose-50 text-rose-500 hover:bg-rose-100 transition-colors shadow-none border-none"><span class="material-icons text-sm">filter_alt_off</span></button>
      </div>

      <div v-if="archivedCount > 0 || isArchivedView" :class="isArchivedView ? 'bg-amber-50 border-amber-200' : 'bg-slate-50 border-slate-200'" class="mb-6 p-4 rounded-2xl border flex justify-between items-center transition-all">
        <div class="flex items-center gap-3">
          <span class="material-icons text-amber-500">inventory_2</span>
          <div>
            <p class="text-sm font-bold text-slate-800">{{ isArchivedView ? "أنت تستعرض الأرشيف حالياً" : "يوجد مركبات مؤرشفة" }}</p>
            <p class="text-[10px] text-slate-500 font-medium">عدد المركبات في الأرشيف: {{ archivedCount }}</p>
          </div>
        </div>
        <button @click="toggleArchiveView" class="bg-white border text-slate-700 text-xs font-black px-4 py-2 rounded-xl hover:bg-slate-50 transition shadow-sm">
          {{ isArchivedView ? "العودة للمركبات النشطة" : "فتح الأرشيف" }}
        </button>
      </div>

      <div class="bg-white rounded-[32px] shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full text-right">
          <thead>
            <tr class="bg-slate-50/50 border-b border-slate-50">
              <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">المركبة والموديل</th>
              <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">المواصفات</th>
              <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">السائق</th>
              <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">الرخصة</th>
              <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">انتهاء الترخيص</th>
              <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">الحالة</th>
              <th class="p-6"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-50">
            <tr v-for="vehicle in vehicles.data" :key="vehicle.id" class="hover:bg-slate-50/80 transition-colors group">
              <td class="p-6">
                <div class="flex items-center gap-4">
                  <div :class="isArchivedView ? 'bg-amber-100 text-amber-600' : 'bg-slate-100 text-slate-500'" class="w-12 h-12 rounded-2xl flex items-center justify-center group-hover:bg-indigo-600 group-hover:text-white transition-all">
                    <span class="material-icons">local_shipping</span>
                  </div>
                  <div>
                    <div class="font-black text-slate-700 text-base leading-tight">{{ vehicle.plate_number }}</div>
                    <div class="text-xs text-slate-400 mt-1 font-medium">{{ vehicle.model }} • {{ vehicle.year }}</div>
                  </div>
                </div>
              </td>
              <td class="p-6 text-center">
                <span class="bg-slate-100 text-slate-600 text-[10px] font-bold px-2 py-1 rounded-md uppercase">{{ vehicle.fuel_type }}</span>
                <div class="text-[11px] text-slate-500 mt-1 font-bold">{{ vehicle.max_payload_weight }} طن</div>
              </td>
              <td class="p-6 text-center">
                <div v-if="vehicle.driver" class="inline-flex items-center gap-2 bg-indigo-50 px-3 py-1 rounded-full border border-indigo-100 font-bold text-xs text-indigo-700">{{ vehicle.driver.name }}</div>
                <span v-else class="text-[10px] text-slate-300 italic">غير مخصص</span>
              </td>
              <td class="p-6 text-center">
                <img v-if="vehicle.license_image_path" :src="'/storage/' + vehicle.license_image_path" class="w-10 h-10 object-cover rounded-xl border-2 border-white shadow-md mx-auto" />
                <span v-else class="material-icons text-slate-100">image_not_supported</span>
              </td>
              <td class="p-6 text-center">
                <div v-if="vehicle.license_expiry" :class="getLicenseStatus(vehicle.license_expiry).color" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-[10px] font-black">
                  <span class="material-icons text-[14px]">{{ getLicenseStatus(vehicle.license_expiry).icon }}</span>
                  <span>{{ vehicle.license_expiry }}</span>
                </div>
                <span v-else class="text-[10px] text-slate-300 italic">لا يوجد تاريخ</span>
              </td>
              <td class="p-6 text-center">
                <div class="group relative inline-block text-right">
                  <button 
                    @click="toggleStatusMenu(vehicle.id)"
                    @blur="closeMenu"
                    :class="statusConfig[vehicle.status]?.class" 
                    class="flex items-center gap-2 px-4 py-2 rounded-2xl text-[11px] font-black border transition-all active:scale-95 shadow-sm focus:outline-none"
                  >
                    <span class="w-2 h-2 rounded-full animate-pulse" :class="statusConfig[vehicle.status]?.dot"></span>
                    {{ statusConfig[vehicle.status]?.label }}
                    <span class="material-icons text-[14px] opacity-40">expand_more</span>
                  </button>
                  <div v-if="activeMenuId === vehicle.id" 
     class="absolute z-30 mt-2 w-40 bg-white border border-slate-100 rounded-2xl shadow-2xl p-2 animate-in fade-in zoom-in">
    
    <button v-for="(config, key) in statusConfig" 
            :key="key" 
            @mousedown="updateStatus(vehicle, key)" 
            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl hover:bg-slate-50 transition-colors text-right font-bold text-[11px] text-slate-600">
        <span class="w-2 h-2 rounded-full" :class="config.dot"></span> 
        {{ config.label }}
    </button>
</div>
                </div>
              </td>
              <td class="p-6 text-left">
                <div class="flex justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                  <template v-if="isArchivedView">
                    <button @click="restoreVehicle(vehicle.id)" class="w-10 h-10 rounded-xl bg-green-50 text-green-600 hover:bg-green-600 hover:text-white transition-all"><span class="material-icons text-sm">settings_backup_restore</span></button>
                    <button @click="forceDeleteVehicle(vehicle.id)" class="w-10 h-10 rounded-xl bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition-all"><span class="material-icons text-sm">delete_forever</span></button>
                  </template>
                  <template v-else>
                    <button @click="openEditModal(vehicle)" class="w-10 h-10 rounded-xl bg-slate-50 text-slate-400 hover:bg-indigo-600 hover:text-white transition-all shadow-sm"><span class="material-icons text-sm">edit</span></button>
                    <button @click="deleteVehicle(vehicle.id)" class="w-10 h-10 rounded-xl bg-slate-50 text-slate-400 hover:bg-amber-500 hover:text-white transition-all shadow-sm"><span class="material-icons text-sm">inventory_2</span></button>
                  </template>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <div v-if="vehicles?.links && vehicles.links.length > 3" 
     class="flex items-center justify-between px-8 py-6 bg-slate-50/50 border-t border-slate-100/80">
    
    <div class="hidden md:block">
        <p class="text-[11px] font-black text-slate-400 uppercase tracking-widest">
            عرض <span class="text-indigo-600">{{ vehicles.from }}</span> إلى <span class="text-indigo-600">{{ vehicles.to }}</span> من أصل <span class="text-slate-600">{{ vehicles.total }}</span> مركبة
        </p>
    </div>

    <div class="flex items-center gap-1.5">
        <template v-for="(link, k) in vehicles.links" :key="k">
            <div v-if="link.url === null" 
                 class="min-w-[38px] h-[38px] flex items-center justify-center text-slate-400 text-xs font-bold" 
                 v-html="link.label">
            </div>

            <Link v-else 
                  :href="link.url" 
                  class="min-w-[38px] h-[38px] flex items-center justify-center rounded-xl text-xs font-black transition-all duration-300 border" 
                  :class="[
                      link.active 
                      ? 'bg-indigo-600 text-white border-indigo-600 shadow-lg shadow-indigo-100 scale-110 z-10' 
                      : 'bg-white text-slate-500 border-slate-200 hover:border-indigo-300 hover:text-indigo-600 hover:bg-indigo-50/30'
                  ]" 
                  preserve-scroll>
                <span v-html="cleanPaginationLabel(link.label)"></span>
            </Link>
        </template>
    </div>
</div>
      </div>
    </div>
    </div>
    

    <div v-if="isAddModalOpen || isEditModalOpen" class="fixed inset-0 z-50 flex items-center justify-end bg-slate-900/40 backdrop-blur-sm">
      <div class="h-full w-full max-w-md bg-white shadow-2xl p-8 flex flex-col animate-slide-left border-none">
        <div class="flex items-center justify-between mb-8 border-b pb-4">
          <h3 class="text-xl font-black text-slate-800">{{ isEditModalOpen ? "تعديل بيانات الشاحنة" : "إضافة شاحنة جديدة" }}</h3>
          <button @click="isAddModalOpen = false; isEditModalOpen = false; imagePreview = null" class="w-10 h-10 rounded-full hover:bg-slate-100 text-slate-400 flex items-center justify-center transition-colors"><span class="material-icons">close</span></button>
        </div>

        <form @submit.prevent="isEditModalOpen ? submitUpdate() : submitStore()" class="flex-1 space-y-5 overflow-y-auto pr-2 custom-scroll">
          <div>
            <label class="block text-[10px] font-black text-slate-400 mb-2 uppercase tracking-widest text-right">رقم اللوحة</label>
            <input v-model="(isEditModalOpen ? editForm : form).plate_number" type="text" placeholder="1234 ABC" :class="{'ring-2 ring-rose-500 border-rose-500': (isEditModalOpen ? editForm.errors.plate_number : form.errors.plate_number)}" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-sm focus:ring-4 focus:ring-indigo-100 transition-all shadow-none" />
            <p v-if="isEditModalOpen ? editForm.errors.plate_number : form.errors.plate_number" class="text-rose-500 text-[10px] font-bold mt-1 mr-2">{{ isEditModalOpen ? editForm.errors.plate_number : form.errors.plate_number }}</p>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-[10px] font-black text-slate-400 mb-2 uppercase tracking-widest text-right">الموديل</label>
              <input v-model="(isEditModalOpen ? editForm : form).model" type="text" placeholder="Mercedes" :class="{'ring-2 ring-rose-500 border-rose-500': (isEditModalOpen ? editForm.errors.model : form.errors.model)}" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-sm focus:ring-4 focus:ring-indigo-100 shadow-none" />
              <p v-if="isEditModalOpen ? editForm.errors.model : form.errors.model" class="text-rose-500 text-[10px] font-bold mt-1 mr-2">{{ isEditModalOpen ? editForm.errors.model : form.errors.model }}</p>
            </div>
            <div>
              <label class="block text-[10px] font-black text-slate-400 mb-2 uppercase tracking-widest text-right">سنة الصنع</label>
              <input v-model="(isEditModalOpen ? editForm : form).year" type="number" :class="{'ring-2 ring-rose-500 border-rose-500': (isEditModalOpen ? editForm.errors.year : form.errors.year)}" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-sm focus:ring-4 focus:ring-indigo-100 shadow-none" />
              <p v-if="isEditModalOpen ? editForm.errors.year : form.errors.year" class="text-rose-500 text-[10px] font-bold mt-1 mr-2">{{ isEditModalOpen ? editForm.errors.year : form.errors.year }}</p>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-[10px] font-black text-slate-400 mb-2 uppercase tracking-widest text-right">اللون</label>
              <input v-model="(isEditModalOpen ? editForm : form).color" type="text" placeholder="أبيض" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-sm focus:ring-4 focus:ring-indigo-100 shadow-none" />
            </div>
            <div>
              <label class="block text-[10px] font-black text-slate-400 mb-2 uppercase tracking-widest text-right">السائق</label>
              <select v-model="(isEditModalOpen ? editForm : form).driver_id" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-sm focus:ring-4 focus:ring-indigo-100 appearance-none shadow-none">
                <option :value="null">بدون سائق</option>
                <option v-for="driver in drivers" :key="driver.id" :value="driver.id">{{ driver.name }}</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-[10px] font-black text-slate-400 mb-2 uppercase tracking-widest text-right">نوع الوقود</label>
              <select v-model="(isEditModalOpen ? editForm : form).fuel_type" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-sm focus:ring-4 focus:ring-indigo-100 appearance-none shadow-none">
                <option value="diesel">ديزل</option>
                <option value="gasoline">بنزين</option>
                <option value="electric">كهرباء</option>
              </select>
            </div>
            <div>
              <label class="block text-[10px] font-black text-slate-400 mb-2 uppercase tracking-widest text-right">أقصى حمولة (طن)</label>
              <input v-model="(isEditModalOpen ? editForm : form).max_payload_weight" type="number" step="0.1" :class="{'ring-2 ring-rose-500 border-rose-500': (isEditModalOpen ? editForm.errors.max_payload_weight : form.errors.max_payload_weight)}" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-sm focus:ring-4 focus:ring-indigo-100 shadow-none" />
              <p v-if="isEditModalOpen ? editForm.errors.max_payload_weight : form.errors.max_payload_weight" class="text-rose-500 text-[10px] font-bold mt-1 mr-2">{{ isEditModalOpen ? editForm.errors.max_payload_weight : form.errors.max_payload_weight }}</p>
            </div>
          </div>

          <div>
            <label class="block text-[10px] font-black text-slate-400 mb-2 uppercase tracking-widest text-right">تاريخ انتهاء الترخيص</label>
            <div class="relative">
              <input v-model="(isEditModalOpen ? editForm : form).license_expiry" type="date" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-sm focus:ring-4 focus:ring-indigo-100 shadow-none" />
              <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 pointer-events-none">calendar_today</span>
            </div>
          </div>

          <div>
            <label class="block text-[10px] font-black text-slate-400 mb-2 uppercase tracking-widest text-right">صورة الرخصة</label>
            <div class="relative w-full h-48 bg-slate-100 rounded-2xl overflow-hidden border-2 border-slate-200 group/img">
              <img v-if="imagePreview" :src="imagePreview" class="w-full h-full object-cover" />
              <img v-else-if="editingVehicle?.license_image_path && isEditModalOpen" :src="'/storage/' + editingVehicle.license_image_path" class="w-full h-full object-cover" />
              <div v-else class="flex flex-col items-center justify-center h-full text-slate-300">
                <span class="material-icons text-5xl">image_not_supported</span>
                <p class="text-[10px] mt-2 font-bold italic">اسحب الصورة أو اضغط هنا</p>
              </div>
              <label class="absolute inset-0 bg-black/20 hover:bg-black/40 flex items-center justify-center opacity-0 hover:opacity-100 transition-all cursor-pointer">
                <input type="file" @change="(e) => handleImageChange(e, isEditModalOpen ? editForm : form)" class="hidden" />
                <div class="bg-white/90 p-3 rounded-xl flex items-center gap-2 shadow-xl">
                  <span class="material-icons text-indigo-600">add_a_photo</span>
                  <span class="text-xs font-black text-slate-700 uppercase">اختيار صورة</span>
                </div>
              </label>
            </div>
          </div>

          <div class="flex gap-3 pt-6 border-t mt-auto">
            <button type="submit" class="flex-1 bg-indigo-600 text-white py-4 rounded-2xl font-black text-sm shadow-xl shadow-indigo-100 hover:bg-indigo-700 transition-all active:scale-95">
              {{ isEditModalOpen ? "حفظ التغييرات" : "إضافة للأسطول" }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<style scoped>
.animate-slide-left { animation: slideLeft 0.5s cubic-bezier(0.16, 1, 0.3, 1); }
@keyframes slideLeft { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
.custom-scroll::-webkit-scrollbar { width: 4px; }
.custom-scroll::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
.animate-in { animation: transitionIn 0.2s ease-out; }
@keyframes transitionIn { from { opacity: 0; transform: translateY(-10px) scale(0.95); } to { opacity: 1; transform: translateY(0) scale(1); } }
.animate-pulse { animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
@keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.4; } }
</style>