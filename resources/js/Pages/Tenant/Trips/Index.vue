<script setup>
import { ref, watch, computed, nextTick } from "vue";
import { useForm, router, Head, usePage, Link } from "@inertiajs/vue3";
import Swal from 'sweetalert2';

import Layout from "@/Layouts/AuthenticatedLayout.vue";
import ExcelJS from "exceljs";
import { saveAs } from "file-saver";
import { getManifestTemplate } from "@/TripManifest.js";

const props = defineProps({
    trips: Object,
    export_data: Array,
    clients: Array,
    vehicles: Array,
    drivers: Array,
    filters: Object,
});

const page = usePage();
const showToast = ref(false);
const toastMessage = ref("");

const triggerToast = (msg) => {
    toastMessage.value = msg;
    showToast.value = true;
    setTimeout(() => { showToast.value = false; }, 3000);
};

// مراقبة الرسائل من السيرفر
watch(() => page.props.flash, (flash) => {
    if (flash?.success) { triggerToast(flash.success); page.props.flash.success = null; }
    if (flash?.error) { triggerToast(flash.error); page.props.flash.error = null; }
}, { deep: true });

// --- State ---
const isModalOpen = ref(false);
const isEditMode = ref(false);
const editingId = ref(null);
const search = ref(props.filters?.search || "");
const statusFilter = ref(props.filters?.status || "");
const viewDeleted = ref(props.filters?.view === 'archived');

const isOpenClient = ref(false);
const isOpenVehicle = ref(false);
const isOpenDriver = ref(false);
const isOpenStatusFilter = ref(false);
const activeStatusMenu = ref(null); // لتخزين ID الرحلة اللي القائمة تبعتها مفتوحة

// حالات البحث داخل السيلكت
const clientSearch = ref("");
const vehicleSearch = ref("");
const driverSearch = ref("");

// تصفية القوائم بناءً على البحث
const searchedClients = computed(() => {
    return props.clients.filter(c => c.name.toLowerCase().includes(clientSearch.value.toLowerCase()));
});

const searchedVehicles = computed(() => {
    return filteredVehicles.value.filter(v => v.plate_number.includes(vehicleSearch.value));
});

const searchedDrivers = computed(() => {
    return filteredDrivers.value.filter(d => d.name.toLowerCase().includes(driverSearch.value.toLowerCase()));
});

// --- Form Setup ---
const form = useForm({
    client_id: "",
    vehicle_id: "",
    driver_id: "",
    origin: "",
    destination: "",
    departure_time: "",
    status: "pending",
    total_revenue: 0,
    expenses: [
        { label: "سولار", amount: 0 },
        { label: "تصليح وصيانة", amount: 0 },
        { label: "طعام ومبيت", amount: 0 },
        { label: "رسوم طرق ومخالفات", amount: 0 },
        { label: "أخرى", amount: 0 },
    ],
    total_expenses: 0,
    notes: "",
});

// حساب إجمالي المصاريف تلقائياً
watch(() => form.expenses, (newExp) => {
    form.total_expenses = newExp.reduce((sum, item) => sum + (parseFloat(item.amount) || 0), 0);
}, { deep: true });

// --- Smart Filtering Logic ---
const filteredDrivers = computed(() => {
    let list = props.drivers || [];
    if (isEditMode.value && form.driver_id) {
        return list.filter(d => d.id == form.driver_id || d.is_available == 1);
    }
    if (form.vehicle_id) {
        const vehicle = props.vehicles.find(v => v.id == form.vehicle_id);
        if (vehicle && vehicle.driver_id) return list.filter(d => d.id == vehicle.driver_id);
    }
    return list.filter(d => d.is_available == 1);
});

const filteredVehicles = computed(() => {
    let list = props.vehicles || [];
    if (isEditMode.value && form.vehicle_id) {
        return list.filter(v => v.id == form.vehicle_id || v.is_available == 1);
    }
    if (form.driver_id) {
        const vehicle = list.filter(v => v.driver_id == form.driver_id);
        if (vehicle.length > 0) return vehicle;
    }
    return list.filter(v => v.is_available == 1);
});

// مراقبة التغييرات للتعبئة التلقائية
watch(() => form.vehicle_id, (vId) => {
    if (vId && !isEditMode.value) {
        const vehicle = props.vehicles.find((v) => v.id == vId);
        if (vehicle && vehicle.driver_id) form.driver_id = vehicle.driver_id;
    }
});

watch(() => form.driver_id, (dId) => {
    if (dId && !isEditMode.value) {
        const vehicle = props.vehicles.find((v) => v.driver_id == dId);
        if (vehicle) form.vehicle_id = vehicle.id;
    }
});

// --- Actions ---
const applyFilters = () => {
    router.get(route("trips.index"), { 
        search: search.value, 
        status: statusFilter.value,
        view: viewDeleted.value ? 'archived' : 'active'
    }, { preserveState: true, replace: true, preserveScroll: true });
};

const openAddModal = () => {
    isEditMode.value = false;
    form.reset();
    isModalOpen.value = true;
};

const openEditModal = (trip) => {
    form.clearErrors();
    isEditMode.value = true;
    editingId.value = trip.id;
    
    // تعبئة البيانات الأساسية مع التأكد من تحويل الأنواع
    form.client_id = trip.client_id ? String(trip.client_id) : "";
    form.vehicle_id = trip.vehicle_id ? String(trip.vehicle_id) : "";
    form.driver_id = trip.driver_id ? String(trip.driver_id) : "";
    form.origin = trip.origin;
    form.destination = trip.destination;
    form.status = trip.status;
    form.total_revenue = parseFloat(trip.total_revenue) || 0;
    form.notes = trip.notes || "";
    
    // حل جذري لمشكلة المصاريف JSON في Pagination
    if (trip.expenses) {
        try {
            // التعامل مع البيانات سواء كانت String JSON أو Object جاهز
            const raw = typeof trip.expenses === 'string' ? JSON.parse(trip.expenses) : trip.expenses;
            // استخدام نسخة عميقة لضمان عدم تأثر المصفوفة الأصلية
            form.expenses = JSON.parse(JSON.stringify(raw));
        } catch (e) {
            console.error("خطأ في معالجة JSON المصاريف:", e);
        }
    }

    if (trip.departure_time) {
        form.departure_time = trip.departure_time.replace(" ", "T").substring(0, 16);
    }
    
    isModalOpen.value = true;
};

const submit = () => {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            isModalOpen.value = false;
            form.reset();
            triggerToast(isEditMode.value ? "تم التحديث بنجاح" : "تمت الإضافة بنجاح");
        },
        onError: (err) => console.log("Validation Errors:", err)
    };

    if (isEditMode.value) {
        form.put(route("trips.update", editingId.value), options);
    } else {
        form.post(route("trips.store"), options);
    }
};

const exportFinancialExcel = async () => {
    try {
        // 1. التحقق من وجود بيانات
        const dataToExport = props.export_data || props.trips.data || [];
        
        if (dataToExport.length === 0) {
            alert("لا توجد بيانات لتصديرها حالياً");
            return;
        }

        const workbook = new ExcelJS.Workbook();
        const worksheet = workbook.addWorksheet("تقرير الرحلات");

        // 2. إعداد الاتجاه من اليمين لليسار
        worksheet.views = [{ rightToLeft: true }];

        // 3. تعريف الأعمدة
        worksheet.columns = [
            { header: "رقم الرحلة", key: "trip_number", width: 15 },
            { header: "العميل", key: "client_name", width: 25 },
            { header: "السائق", key: "driver_name", width: 20 },
            { header: "الإيراد (₪)", key: "revenue", width: 15 },
            { header: "المصاريف (₪)", key: "expenses", width: 15 },
            { header: "الصافي (₪)", key: "net", width: 15 },
            { header: "الحالة", key: "status", width: 15 },
        ];

        // 4. إضافة البيانات
        dataToExport.forEach(t => {
            const r = parseFloat(t.total_revenue) || 0;
            const e = parseFloat(t.total_expenses) || 0;
            
            worksheet.addRow({
                trip_number: t.trip_number,
                client_name: t.client?.name || 'غير محدد',
                driver_name: t.driver?.name || 'غير محدد',
                revenue: r,
                expenses: e,
                net: r - e,
                status: t.status
            });
        });

        // 5. تنسيق الهيدر (اختياري لجعل الملف جميل)
        worksheet.getRow(1).font = { bold: true };
        worksheet.getRow(1).fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: 'FFE2E8F0' }
        };

        // 6. التصدير والحفظ
        const buffer = await workbook.xlsx.writeBuffer();
        const blob = new Blob([buffer], { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" });
        saveAs(blob, `تقرير_الرحلات_${new Date().toISOString().slice(0,10)}.xlsx`);

        triggerToast("تم تصدير ملف Excel بنجاح");
    } catch (error) {
        console.error("Excel Export Error:", error);
        alert("حدث خطأ أثناء محاولة تصدير الملف، تأكد من تثبيت المكتبات المطلوبة.");
    }
};


const updateStatus = (tripId, newStatus) => {
    axios.post(route('trips.status', tripId), {
        status: newStatus
    })
    .then(response => {
        Swal.fire({
            icon: 'success',
            title: 'تم التحديث',
            text: response.data.message,
            timer: 2000,
            showConfirmButton: false
        });
        router.reload();
    })
    .catch(error => {
        if (error.response && error.response.status === 422) {
            Swal.fire({
                icon: 'error',
                title: 'تنبيه حماية',
                text: error.response.data.message, // هنا تظهر رسالة "الرحلة مكتملة"
                confirmButtonColor: '#4f46e5', // لون indigo اللي بتستخدمه
                confirmButtonText: 'مفهوم'
            });
        }
    });
};

const completeTrip = (id) => {
    Swal.fire({
        title: '<span class="text-2xl font-black text-slate-800">إتمام المهمة</span>',
        html: `
            <div class="flex flex-col items-center gap-4 py-2">
                <div class="w-16 h-16 bg-emerald-50 rounded-full flex items-center justify-center">
                    <span class="material-icons text-emerald-500 text-3xl">task_alt</span>
                </div>
                <p class="text-[11px] font-black text-slate-500 uppercase tracking-[2px] text-center leading-relaxed">
                    إنهاء الرحلة سيقوم <span class="text-emerald-600">بتحرير السائق والمركبة</span><br>وجعلهم متاحين لمهام جديدة
                </p>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'تأكيد الإنهاء',
        cancelButtonText: 'ليس الآن',
        reverseButtons: true,
        customClass: {
            popup: 'rounded-[40px] border-none shadow-2xl p-8 bg-white',
            confirmButton: 'bg-gradient-to-r from-emerald-500 to-teal-600 text-white px-10 py-4 rounded-2xl font-black text-xs hover:shadow-lg hover:shadow-emerald-200 transition-all mx-2 shadow-md',
            cancelButton: 'bg-slate-50 text-slate-400 px-10 py-4 rounded-2xl font-black text-xs hover:bg-slate-100 transition-all mx-2'
        },
        buttonsStyling: false,
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(route("trips.status", id), { 
                status: 'completed' 
            }, { 
                preserveScroll: true,
                onSuccess: () => {
                    // إظهار تنبيه نجاح "فخم" (Toast)
                    // Swal.fire({
                    //     toast: true,
                    //     position: 'top-start',
                    //     icon: 'success',
                    //     title: 'تم إتمام الرحلة وتحرير الموارد',
                    //     showConfirmButton: false,
                    //     timer: 3000,
                    //     timerProgressBar: true,
                    //     customClass: {
                    //         popup: 'rounded-2xl shadow-xl border-r-4 border-emerald-500'
                    //     }
                    // });
                }
            });
        }
    });
};

const deleteTrip = (tripId) => {
    Swal.fire({
        title: '<span class="text-2xl font-black text-indigo-900">نقل للأرشيف؟</span>',
        html: '<p class="text-xs font-bold text-indigo-400 uppercase tracking-widest">سيتم تنظيم الرحلة في قسم الأرشيف للرجوع إليها لاحقاً</p>',
        icon: 'info',
        iconColor: '#6366f1',
        showCancelButton: true,
        confirmButtonText: 'أرشفة الآن',
        cancelButtonText: 'بقاء في القائمة',
        reverseButtons: true,
        customClass: {
            popup: 'rounded-[35px] border-none shadow-2xl p-10',
            confirmButton: 'bg-gradient-to-r from-indigo-500 to-indigo-700 text-white px-8 py-4 rounded-2xl font-black text-xs hover:shadow-lg hover:shadow-indigo-200 transition-all mx-2',
            cancelButton: 'bg-slate-50 text-slate-400 px-8 py-4 rounded-2xl font-black text-xs hover:bg-slate-100 transition-all mx-2'
        },
        buttonsStyling: false,
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(route('trips.destroy', tripId), {}, {
                onSuccess: () => {
                    // تنبيه فخم صغير (Toast) في الزاوية
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-start',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true,
                    });
                    Toast.fire({
                        icon: 'success',
                        title: 'تمت أرشفة الرحلة بنجاح'
                    });
                }
            });
        }
    });
};

const restoreTrip = (id) => {
    router.post(route("trips.restore", id), {}, { preserveScroll: true });
};

const forceDeleteTrip = (tripId) => {
    Swal.fire({
        title: '<span class="text-2xl font-black text-slate-800">هل أنت متأكد؟</span>',
        html: '<p class="text-xs font-bold text-slate-500 uppercase tracking-widest">ستفقد بيانات هذه الرحلة نهائياً من النظام</p>',
        icon: 'warning',
        iconColor: '#ef4444',
        showCancelButton: true,
        confirmButtonText: 'نعم، احذف السجل',
        cancelButtonText: 'تراجع عن الحذف',
        reverseButtons: true,
        // تخصيص التصميم الداخلي (الفخامة هنا)
        customClass: {
            popup: 'rounded-[35px] border-none shadow-2xl p-10 backdrop-blur-md bg-white/90',
            confirmButton: 'bg-gradient-to-r from-rose-500 to-rose-600 text-white px-8 py-4 rounded-2xl font-black text-xs hover:shadow-lg hover:shadow-rose-200 transition-all mx-2',
            cancelButton: 'bg-slate-50 text-slate-400 px-8 py-4 rounded-2xl font-black text-xs hover:bg-slate-100 transition-all mx-2'
        },
        buttonsStyling: false, // لتعطيل ستايل سويت أليرت الافتراضي واستخدام كلاساتنا
        showClass: {
            popup: 'animate__animated animate__fadeInUp animate__faster'
        },
        hideClass: {
            popup: 'animate__animated animate__fadeOutDown animate__faster'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(route('trips.forceDelete', tripId), {
                onSuccess: () => {
                    // Swal.fire({
                    //     title: 'تم الحذف بنجاح',
                    //     icon: 'success',
                    //     toast: true,
                    //     position: 'top-start',
                    //     showConfirmButton: false,
                    //     timer: 3000,
                    //     timerProgressBar: true,
                    //     customClass: {
                    //         popup: 'rounded-2xl border-none shadow-xl bg-white p-4'
                    //     }
                    // });
                }
            });
        }
    });
};

// --- Helpers ---
const generateTripPDF = (trip) => {
    const printWindow = window.open("", "_blank");
    printWindow.document.write(getManifestTemplate(trip));
    printWindow.document.close();
};

const getStatusClasses = (s) => {
    const map = { 
        pending: "bg-amber-100 text-amber-700", 
        in_progress: "bg-blue-100 text-blue-700", 
        completed: "bg-emerald-100 text-emerald-700", 
        cancelled: "bg-rose-100 text-rose-700" 
    };
    return "px-4 py-1 rounded-full text-[10px] font-black " + (map[s] || "bg-slate-100");
};

const stats = computed(() => {
    const data = props.trips.data || [];
    return {
        active: data.filter(t => t.status === 'in_progress').length,
        pending: data.filter(t => t.status === 'pending').length,
        profit: data.reduce((acc, t) => acc + (parseFloat(t.total_revenue || 0) - parseFloat(t.total_expenses || 0)), 0).toFixed(2)
    };
});
</script>

<template>
    <Head title="إدارة الرحلات" />
    <Layout>
        <div class="p-8 bg-[#F8FAFC] min-h-screen font-sans text-right" dir="rtl">
            
            <div class="flex justify-between items-center mb-10">
                <div>
                    <h1 class="text-3xl font-black text-slate-800 tracking-tight">إدارة حركة الرحلات</h1>
                    <p class="text-slate-400 text-sm font-bold mt-1">تتبع العمليات اللوجستية والربحية</p>
                </div>
                <div class="flex gap-3">
                    <button @click="exportFinancialExcel" class="bg-white border border-slate-200 text-slate-700 px-6 py-4 rounded-[24px] font-black text-xs flex items-center gap-2 hover:bg-slate-50 transition-all shadow-sm">
                        <span class="material-icons text-emerald-500">description</span> تصدير البيانات (Excel)
                    </button>
                    <button @click="openAddModal" class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-4 rounded-[24px] font-black text-xs transition-all shadow-xl shadow-indigo-100 flex items-center gap-3">
                        <span class="material-icons">add_location_alt</span> إنشاء رحلة جديدة
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white p-6 rounded-[28px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center"><span class="material-icons">local_shipping</span></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase">رحلات نشطة</p><h4 class="text-xl font-black text-slate-800">{{ stats.active }}</h4></div>
                </div>
                <div class="bg-white p-6 rounded-[28px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center"><span class="material-icons">schedule</span></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase">بانتظار التحرك</p><h4 class="text-xl font-black text-slate-800">{{ stats.pending }}</h4></div>
                </div>
                <div class="bg-white p-6 rounded-[28px] border border-slate-100 shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><span class="material-icons">payments</span></div>
                    <div><p class="text-[10px] font-black text-slate-400 uppercase">صافي الأرباح المعروضة</p><h4 class="text-xl font-black text-slate-800">{{ stats.profit }} ₪</h4></div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4 mb-8">
                <div class="relative flex-1 min-w-[300px]">
                    <span class="material-icons absolute right-5 top-1/2 -translate-y-1/2 text-slate-300">search</span>
                    <input v-model="search" @input="applyFilters" type="text" placeholder="بحث برقم الرحلة، العميل، أو المسار..." class="w-full bg-white border-2 border-transparent rounded-[22px] py-4 pr-14 text-xs font-bold shadow-sm focus:ring-4 focus:ring-indigo-50 focus:border-indigo-100 transition-all" />
                </div>
                
                <div class="relative min-w-[200px]">
                    <div @click="isOpenStatusFilter = !isOpenStatusFilter" class="w-full bg-white border-2 border-transparent rounded-[22px] px-6 py-4 text-xs font-bold shadow-sm cursor-pointer flex justify-between items-center hover:border-indigo-100 transition-all">
                        <span class="flex items-center gap-2">
                            <span class="material-icons text-indigo-500 text-sm">tune</span>
                            {{ statusFilter ? (statusFilter === 'pending' ? 'بانتظار التحرك' : statusFilter === 'in_progress' ? 'قيد التنفيذ' : statusFilter === 'completed' ? 'مكتملة' : 'ملغاة') : 'كل الحالات' }}
                        </span>
                        <span class="material-icons text-slate-300 text-sm transition-transform" :class="{'rotate-180': isOpenStatusFilter}">expand_more</span>
                    </div>
                    <transition name="dropdown">
                        <div v-if="isOpenStatusFilter" class="absolute z-50 mt-2 w-full bg-white border border-slate-100 rounded-[24px] shadow-2xl overflow-hidden py-2">
                            <div v-for="s in [{id:'', n:'كل الحالات'}, {id:'pending', n:'بانتظار التحرك'}, {id:'in_progress', n:'قيد التنفيذ'}, {id:'completed', n:'مكتملة'}, {id:'cancelled', n:'ملغاة'}]" 
                                 :key="s.id" @click="statusFilter = s.id; applyFilters(); isOpenStatusFilter = false"
                                 class="px-6 py-3 text-xs font-bold text-slate-600 hover:bg-indigo-50 hover:text-indigo-600 cursor-pointer transition-colors">
                                {{ s.n }}
                            </div>
                        </div>
                    </transition>
                </div>

                <button @click="viewDeleted = !viewDeleted; applyFilters();" :class="viewDeleted ? 'bg-rose-600 text-white' : 'bg-white text-slate-500'" class="px-6 py-4 rounded-[22px] shadow-sm text-xs font-black flex items-center gap-2 transition-all active:scale-95 border-2 border-transparent">
                    <span class="material-icons text-sm">{{ viewDeleted ? "settings_backup_restore" : "archive" }}</span>
                    {{ viewDeleted ? "العودة للنشط" : "الأرشيف" }}
                </button>
            </div>

            <div class="bg-white rounded-[40px] shadow-[0_20px_50px_rgba(79,70,229,0.05)] border border-slate-100/50 overflow-hidden transition-all hover:shadow-[0_30px_60px_rgba(79,70,229,0.08)]">
    <div class="overflow-x-auto custom-scrollbar">
        <table class="w-full text-right border-collapse">
            <thead>
                <tr class="bg-slate-50/40 border-b border-slate-100">
                    <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] pr-10">معرف الرحلة</th>
                    <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px]">السائق والشاحنة</th>
                    <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px]">المسار والوقت</th>
                    <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] text-center">حالة المهمة</th>
                    <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] text-center">الملخص المالي</th>
                    <th class="p-6 text-[10px] font-black text-slate-400 uppercase tracking-[2px] text-center pl-10">إجراءات</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                <tr v-for="trip in trips.data" :key="trip.id" class="group hover:bg-indigo-50/20 transition-all duration-500">
                    <td class="p-6 pr-10">
                        <div class="flex items-center gap-4">
                            <div class="w-10 h-10 rounded-2xl bg-slate-50 flex items-center justify-center text-indigo-600 font-black text-xs group-hover:bg-white group-hover:shadow-sm transition-all">
                                #
                            </div>
                            <div class="flex flex-col">
                                <span class="text-sm font-black text-slate-800 tracking-tight">{{ trip.trip_number }}</span>
                                <span class="text-[10px] text-slate-400 font-bold flex items-center gap-1">
                                    <span class="material-icons text-[12px]">person_outline</span>
                                    {{ trip.client?.name || 'بدون عميل' }}
                                </span>
                            </div>
                        </div>
                    </td>

                    <td class="p-6">
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-black text-slate-700">{{ trip.driver?.name || 'غير محدد' }}</span>
                            </div>
                            <div class="inline-flex items-center w-fit px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-500 text-[9px] font-black italic tracking-widest border border-indigo-100/50">
                                {{ trip.vehicle?.plate_number || 'N/A' }}
                            </div>
                        </div>
                    </td>

                    <td class="p-6">
                        <div class="flex flex-col gap-1.5">
                            <div class="flex items-center gap-2 text-[11px] font-black text-slate-600">
                                <span class="bg-slate-100 px-2 py-0.5 rounded-md text-[9px] text-slate-500">من</span>
                                <span>{{ trip.origin }}</span>
                                <span class="material-icons text-[14px] text-indigo-300 mx-1">arrow_back</span>
                                <span class="bg-indigo-50 px-2 py-0.5 rounded-md text-[9px] text-indigo-500">إلى</span>
                                <span class="text-indigo-600">{{ trip.destination }}</span>
                            </div>
                            <div class="text-[9px] text-slate-400 flex items-center gap-1 font-bold mr-1">
                                <span class="material-icons text-[12px]">schedule</span>
                                {{ trip.departure_time }}
                            </div>
                        </div>
                    </td>
<td class="p-6 text-center relative">
    <div class="relative inline-block text-right group"> <div v-if="trip.status === 'completed'" 
             class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 px-3 py-1.5 bg-slate-800 text-white text-[9px] font-black rounded-lg opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none whitespace-nowrap z-[110] shadow-xl">
            لا يمكن تغيير حالة الرحلة بعد اكتمالها
            <div class="absolute top-full left-1/2 -translate-x-1/2 border-8 border-transparent border-t-slate-800"></div>
        </div>

        <button @click.stop="trip.status !== 'completed' ? (activeStatusMenu = activeStatusMenu === trip.id ? null : trip.id) : null" 
                :class="[
                    getStatusClasses(trip.status),
                    trip.status === 'completed' ? 'opacity-80 cursor-not-allowed grayscale-[0.3]' : 'hover:scale-105 active:ring-4 active:ring-slate-100'
                ]"
                class="min-w-[130px] flex items-center justify-between gap-2 px-4 py-2 rounded-[18px] text-[10px] font-black transition-all shadow-sm border-2 border-transparent">
            
            <span class="flex items-center gap-2">
                <span v-if="trip.status !== 'completed'" class="w-1.5 h-1.5 rounded-full bg-current animate-pulse"></span>
                <span v-else class="material-icons text-[12px]">lock</span>
                
                {{ trip.status === 'pending' ? 'بانتظار التحرك' : trip.status === 'in_progress' ? 'قيد التنفيذ' : trip.status === 'completed' ? 'مكتملة' : 'ملغاة' }}
            </span>

            <span v-if="trip.status !== 'completed'" 
                  class="material-icons text-[14px] transition-transform duration-300" 
                  :class="{'rotate-180': activeStatusMenu === trip.id}">expand_more</span>
        </button>

        <transition name="dropdown-fast">
            <div v-if="activeStatusMenu === trip.id && trip.status !== 'completed'" 
                 class="absolute z-[100] mt-2 w-[160px] left-1/2 -translate-x-1/2 bg-white/90 backdrop-blur-xl border border-slate-100 rounded-[22px] shadow-2xl shadow-indigo-200/50 py-2 overflow-hidden">
                
                <div v-for="opt in [
                    {val: 'pending', label: 'بانتظار التحرك', icon: 'schedule', color: 'text-amber-500', bg: 'hover:bg-amber-50'},
                    {val: 'in_progress', label: 'قيد التنفيذ', icon: 'local_shipping', color: 'text-blue-500', bg: 'hover:bg-blue-50'},
                    {val: 'completed', label: 'مكتملة', icon: 'check_circle', color: 'text-emerald-500', bg: 'hover:bg-emerald-50'},
                    {val: 'cancelled', label: 'ملغاة', icon: 'cancel', color: 'text-rose-500', bg: 'hover:bg-rose-50'}
                ]" :key="opt.val"
                @click="updateStatus(trip.id, opt.val); activeStatusMenu = null"
                class="px-4 py-2.5 text-[10px] font-black text-slate-600 flex items-center gap-3 cursor-pointer transition-all mx-1 rounded-xl"
                :class="[opt.bg, trip.status === opt.val ? 'bg-slate-50 opacity-50 pointer-events-none' : '']">
                    <span class="material-icons text-[16px]" :class="opt.color">{{ opt.icon }}</span>
                    {{ opt.label }}
                </div>
            </div>
        </transition>
    </div>
    
    <div v-if="activeStatusMenu === trip.id" @click="activeStatusMenu = null" class="fixed inset-0 z-[90]"></div>
</td>
                    <td class="p-6 text-center">
                        <div class="inline-flex items-center p-1 bg-slate-50 rounded-2xl border border-slate-100 group-hover:bg-white transition-all">
                            <div class="px-3 py-1 bg-white rounded-xl shadow-sm text-emerald-600 text-[11px] font-black">
                                {{ trip.total_revenue }} <span class="text-[8px]">₪</span>
                            </div>
                            <div class="px-3 py-1 text-rose-400 text-[11px] font-black">
                                -{{ trip.total_expenses }}
                            </div>
                        </div>
                    </td>

                    <td class="p-6 text-center pl-10">
                        <div class="flex justify-center items-center gap-2">
                            <template v-if="!viewDeleted">
                                <button v-if="trip.status !== 'completed'" @click="completeTrip(trip.id)" class="w-9 h-9 flex items-center justify-center bg-emerald-50 text-emerald-600 rounded-xl hover:bg-emerald-600 hover:text-white transition-all transform hover:-translate-y-1 shadow-sm" title="إنهاء"><span class="material-icons text-sm">check</span></button>
                                <button @click="generateTripPDF(trip)" class="w-9 h-9 flex items-center justify-center bg-slate-50 text-slate-400 rounded-xl hover:bg-slate-900 hover:text-white transition-all transform hover:-translate-y-1 shadow-sm" title="طباعة"><span class="material-icons text-sm">print</span></button>
                                <button @click="openEditModal(trip)" class="w-9 h-9 flex items-center justify-center bg-indigo-50 text-indigo-600 rounded-xl hover:bg-indigo-600 hover:text-white transition-all transform hover:-translate-y-1 shadow-sm" title="تعديل"><span class="material-icons text-sm">edit_note</span></button>
                                <button @click="deleteTrip(trip.id)" class="w-9 h-9 flex items-center justify-center bg-rose-50 text-rose-500 rounded-xl hover:bg-rose-600 hover:text-white transition-all transform hover:-translate-y-1 shadow-sm" title="أرشفة"><span class="material-icons text-sm">archive</span></button>
                            </template>
                            <template v-else>
                                <button @click="restoreTrip(trip.id)" class="w-9 h-9 flex items-center justify-center bg-emerald-50 text-emerald-600 rounded-xl hover:bg-emerald-600 hover:text-white transition-all shadow-sm" title="استعادة"><span class="material-icons text-sm">settings_backup_restore</span></button>
                                <button @click="forceDeleteTrip(trip.id)" class="w-9 h-9 flex items-center justify-center bg-rose-50 text-rose-700 rounded-xl hover:bg-rose-700 hover:text-white transition-all shadow-sm" title="حذف نهائي"><span class="material-icons text-sm">delete_forever</span></button>
                            </template>
                        </div>     
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="px-10 py-8 border-t border-slate-50 flex flex-col md:flex-row justify-between items-center gap-6 bg-slate-50/30">
            <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-indigo-400 animate-pulse"></span>
                عرض {{ trips.from }} إلى {{ trips.to }} من إجمالي {{ trips.total }} رحلة مسجلة
            </div>
            <div class="flex items-center gap-2">
                <template v-for="(link, key) in trips.links" :key="key">
                    <Link v-if="link.url" 
                          :href="link.url" 
                          class="min-w-[40px] h-10 flex items-center justify-center text-[10px] font-black rounded-2xl transition-all" 
                          :class="link.active ? 'bg-indigo-600 text-white shadow-xl shadow-indigo-200' : 'bg-white text-slate-500 border border-slate-100 hover:bg-indigo-50 hover:text-indigo-600'" 
                          preserve-scroll 
                          :data="{ search, status: statusFilter, view: viewDeleted ? 'archived' : 'active' }" 
                          v-html="link.label" />
                </template>
            </div>
        </div>
    </div>
</div>
        </div>

        <div v-if="isModalOpen" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4 text-right" dir="rtl">
    <div class="bg-white w-full max-w-4xl max-h-[95vh] rounded-[40px] shadow-2xl overflow-hidden flex flex-col">
        
        <div class="px-10 py-6 border-b border-slate-50 flex justify-between items-center">
            <h2 class="text-xl font-black text-slate-800">{{ isEditMode ? 'تعديل بيانات الرحلة' : 'إنشاء مسار رحلة جديد' }}</h2>
            <button @click="isModalOpen = false" class="w-10 h-10 rounded-xl bg-slate-50 text-slate-400 hover:text-rose-500 flex items-center justify-center transition-colors">
                <span class="material-icons">close</span>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-10 bg-white custom-scrollbar">
            <form @submit.prevent="submit" class="space-y-8">


                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    
    <div class="space-y-2 relative">
        <label class="text-[10px] font-black text-slate-400 uppercase tracking-[1px] mr-2">العميل</label>
        <div class="relative">
            <div @click="isOpenClient = !isOpenClient; if(isOpenClient) nextTick(() => $refs.clientSearchInput.focus())" 
                 class="w-full bg-slate-50 border-2 border-slate-50 rounded-[20px] p-4 text-[11px] font-black cursor-pointer flex justify-between items-center transition-all hover:bg-white hover:border-indigo-100 group">
                <div class="flex items-center gap-2 overflow-hidden">
                    <span class="material-icons text-indigo-500 text-sm">business</span>
<span class="truncate" :class="form.client_id ? 'text-slate-800' : 'text-slate-400'">                        {{ clients.find(c => c.id == form.client_id)?.name || 'العميل...' }}
                    </span>
                </div>
                <span class="material-icons text-slate-300 text-sm">expand_more</span>
            </div>
            <transition name="dropdown">
                <div v-if="isOpenClient" class="absolute z-[120] mt-2 w-full bg-white border border-slate-100 rounded-[24px] shadow-xl overflow-hidden backdrop-blur-xl">
                    <div class="p-3 bg-slate-50/50 border-b border-slate-50">
                        <input ref="clientSearchInput" v-model="clientSearch" type="text" placeholder="بحث..." 
                               class="w-full bg-white border-none rounded-xl py-2 px-3 text-[11px] font-bold shadow-sm focus:ring-2 focus:ring-indigo-500/20" @click.stop>
                    </div>
                    <div class="max-h-[180px] overflow-y-auto custom-scrollbar">
                        <div v-for="client in searchedClients" :key="client.id" @click="form.client_id = client.id; isOpenClient = false"
                             class="px-4 py-3 flex items-center justify-between hover:bg-indigo-600 group/item cursor-pointer border-b border-slate-50 last:border-none">
                            <span class="text-[11px] font-black text-slate-700 group-hover/item:text-white truncate">{{ client.name }}</span>
                            <span v-if="form.client_id == client.id" class="material-icons text-indigo-500 group-hover/item:text-white text-xs">check_circle</span>
                        </div>
                    </div>
                </div>
            </transition>
        </div>
        <div v-if="isOpenClient" @click="isOpenClient = false" class="fixed inset-0 z-[110]"></div>
    </div>

    <div class="space-y-2 relative">
        <label class="text-[10px] font-black text-slate-400 uppercase tracking-[1px] mr-2">الشاحنة</label>
        <div class="relative">
            <div @click="isOpenVehicle = !isOpenVehicle; if(isOpenVehicle) nextTick(() => $refs.vehicleSearchInput.focus())" 
                 class="w-full bg-slate-50 border-2 border-slate-50 rounded-[20px] p-4 text-[11px] font-black cursor-pointer flex justify-between items-center transition-all hover:bg-white hover:border-indigo-100 group">
                <div class="flex items-center gap-2 overflow-hidden">
                    <span class="material-icons text-indigo-500 text-sm">local_shipping</span>
                    <span class="truncate" :class="form.vehicle_id ? 'text-slate-800' : 'text-slate-400'">
                        {{ vehicles.find(v => v.id == form.vehicle_id)?.plate_number || 'اللوحة...' }}
                    </span>
                </div>
                <span class="material-icons text-slate-300 text-sm">expand_more</span>
            </div>
            <transition name="dropdown">
                <div v-if="isOpenVehicle" class="absolute z-[120] mt-2 w-full bg-white border border-slate-100 rounded-[24px] shadow-xl overflow-hidden">
                    <div class="p-3 bg-slate-50/50 border-b border-slate-50">
                        <input ref="vehicleSearchInput" v-model="vehicleSearch" type="text" placeholder="رقم اللوحة..." 
                               class="w-full bg-white border-none rounded-xl py-2 px-3 text-[11px] font-bold shadow-sm focus:ring-2 focus:ring-indigo-500/20" @click.stop>
                    </div>
                    <div class="max-h-[180px] overflow-y-auto custom-scrollbar">
                        <div v-for="v in searchedVehicles" :key="v.id" @click="form.vehicle_id = v.id; isOpenVehicle = false"
                             class="px-4 py-3 flex items-center justify-between hover:bg-indigo-600 group/item cursor-pointer border-b border-slate-50 last:border-none">
                            <span class="text-[11px] font-black text-slate-700 group-hover/item:text-white">{{ v.plate_number }}</span>
                            <span v-if="form.vehicle_id == v.id" class="material-icons text-indigo-500 group-hover/item:text-white text-xs">check_circle</span>
                        </div>
                    </div>
                </div>
            </transition>
        </div>
        <div v-if="isOpenVehicle" @click="isOpenVehicle = false" class="fixed inset-0 z-[110]"></div>
    </div>

    <div class="space-y-2 relative">
        <label class="text-[10px] font-black text-slate-400 uppercase tracking-[1px] mr-2">السائق</label>
        <div class="relative">
            <div @click="isOpenDriver = !isOpenDriver; if(isOpenDriver) nextTick(() => $refs.driverSearchInput.focus())" 
                 class="w-full bg-slate-50 border-2 border-slate-50 rounded-[20px] p-4 text-[11px] font-black cursor-pointer flex justify-between items-center transition-all hover:bg-white hover:border-emerald-100 group">
                <div class="flex items-center gap-2 overflow-hidden">
                    <span class="material-icons text-emerald-500 text-sm">person</span>
                    <span class="truncate" :class="form.driver_id ? 'text-slate-800' : 'text-slate-400'">
                        {{ drivers.find(d => d.id == form.driver_id)?.name || 'السائق...' }}
                    </span>
                </div>
                <span class="material-icons text-slate-300 text-sm">expand_more</span>
            </div>
            <transition name="dropdown">
                <div v-if="isOpenDriver" class="absolute z-[120] mt-2 w-full bg-white border border-slate-100 rounded-[24px] shadow-xl overflow-hidden">
                    <div class="p-3 bg-slate-50/50 border-b border-slate-50">
                        <input ref="driverSearchInput" v-model="driverSearch" type="text" placeholder="الاسم..." 
                               class="w-full bg-white border-none rounded-xl py-2 px-3 text-[11px] font-bold shadow-sm focus:ring-2 focus:ring-emerald-500/20" @click.stop>
                    </div>
                    <div class="max-h-[180px] overflow-y-auto custom-scrollbar">
                        <div v-for="d in searchedDrivers" :key="d.id" @click="form.driver_id = d.id; isOpenDriver = false"
                             class="px-4 py-3 flex items-center justify-between hover:bg-emerald-600 group/item cursor-pointer border-b border-slate-50 last:border-none">
                            <span class="text-[11px] font-black text-slate-700 group-hover/item:text-white truncate">{{ d.name }}</span>
                            <span v-if="form.driver_id == d.id" class="material-icons text-emerald-500 group-hover/item:text-white text-xs">verified</span>
                        </div>
                    </div>
                </div>
            </transition>
        </div>
        <div v-if="isOpenDriver" @click="isOpenDriver = false" class="fixed inset-0 z-[110]"></div>
    </div>

</div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-4">
                    <div class="space-y-2">
                        <label class="text-[11px] font-black text-slate-500 mr-2">وقت وتاريخ الانطلاق</label>
                        <input type="datetime-local" v-model="form.departure_time" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-xs font-bold focus:ring-4 focus:ring-indigo-50/50 outline-none transition-all">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[11px] font-black text-slate-500 mr-2">من (نقطة التحميل)</label>
                        <input type="text" v-model="form.origin" placeholder="موقع التحميل" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-xs font-bold focus:ring-4 focus:ring-indigo-50/50 outline-none transition-all">
                    </div>
                    <div class="space-y-2">
                        <label class="text-[11px] font-black text-slate-500 mr-2">إلى (نقطة التنزيل)</label>
                        <input type="text" v-model="form.destination" placeholder="موقع التنزيل" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-xs font-bold focus:ring-4 focus:ring-indigo-50/50 outline-none transition-all">
                    </div>
                </div>

                <div class="p-8 bg-indigo-50/30 rounded-[32px] border border-indigo-100/50">
                    <h3 class="text-sm font-black text-indigo-900 mb-6 flex items-center gap-2">
                        <span class="material-icons text-sm">payments</span>
                        التكاليف والإيرادات المالية للرحلة
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                        <div class="space-y-3">
                            <label class="text-[11px] font-black text-indigo-600 uppercase tracking-widest">إجمالي إيراد الرحلة (₪)</label>
                            <input type="number" step="0.01" v-model="form.total_revenue" class="w-full bg-white border-none rounded-2xl p-6 text-2xl font-black text-emerald-600 shadow-sm focus:ring-4 focus:ring-emerald-100/50 outline-none text-left" dir="ltr">
                        </div>
                        <div class="space-y-4">
                            <label class="text-[11px] font-black text-slate-500 uppercase">تفصيل مصاريف التشغيل</label>
                            <div class="space-y-2">
                                <div v-for="(exp, index) in form.expenses" :key="index" class="flex items-center gap-3 bg-white/60 p-2 rounded-xl border border-white">
                                    <span class="text-[10px] font-bold text-slate-400 w-24">{{ exp.label }}</span>
                                    <input type="number" step="0.1" v-model="exp.amount" class="flex-1 bg-white border-none rounded-lg p-2 text-xs font-bold shadow-sm focus:ring-2 focus:ring-indigo-100 outline-none text-left" dir="ltr">
                                </div>
                            </div>
                            <div class="pt-3 border-t border-indigo-100 flex justify-between items-center">
                                <span class="text-xs font-black text-slate-500">مجموع المصاريف:</span>
                                <span class="text-sm font-black text-rose-500">{{ form.total_expenses }} ₪</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="text-[11px] font-black text-slate-500 mr-2">ملاحظات إضافية</label>
                    <textarea v-model="form.notes" rows="3" class="w-full bg-slate-50 border-none rounded-2xl p-4 text-xs font-bold focus:ring-4 focus:ring-indigo-50/50 outline-none" placeholder="أدخل أي تفاصيل تتعلق بالحمولة..."></textarea>
                </div>
            </form>
        </div>

        <div class="px-10 py-6 border-t border-slate-50 bg-slate-50/50 flex justify-between items-center">
            <div class="flex flex-col">
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">صافي الربح المتوقع</span>
                <span class="text-xl font-black text-slate-800">{{ (form.total_revenue - form.total_expenses).toFixed(2) }} ₪</span>
            </div>
            <div class="flex gap-3">
                <button @click="isModalOpen = false" class="px-8 py-4 rounded-2xl text-xs font-black text-slate-400 hover:bg-slate-100 transition-colors">إلغاء</button>
                <button @click="submit" :disabled="form.processing" class="bg-indigo-600 text-white px-10 py-4 rounded-2xl font-black text-xs hover:bg-indigo-700 shadow-lg shadow-indigo-100 disabled:opacity-50 transition-all">
                    {{ form.processing ? 'جاري المعالجة...' : (isEditMode ? 'تحديث البيانات' : 'تأكيد وحفظ الرحلة') }}
                </button>
            </div>
        </div>
    </div>
</div>

        <Transition enter-active-class="transform transition duration-300" enter-from-class="translate-y-10 opacity-0" enter-to-class="translate-y-0 opacity-100" leave-active-class="transition duration-200" leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showToast" class="fixed bottom-10 left-1/2 -translate-x-1/2 z-[100] bg-slate-900 text-white px-8 py-4 rounded-2xl shadow-2xl flex items-center gap-3">
                <span class="material-icons text-emerald-400">check_circle</span>
                <span class="text-xs font-black">{{ toastMessage }}</span>
            </div>
        </Transition>
    </Layout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #E2E8F0; border-radius: 10px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #CBD5E1; }

input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

/* أنيميشن دخول وخروج القائمة */
.dropdown-enter-active, .dropdown-leave-active {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.dropdown-enter-from, .dropdown-leave-to {
  opacity: 0;
  transform: translateY(-10px) scale(0.95);
}

/* تحسين خيارات القائمة */
.custom-scrollbar::-webkit-scrollbar {
  width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background: #e2e8f0;
  border-radius: 10px;
}

.dropdown-fast-enter-active {
  transition: all 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.1);
}
.dropdown-fast-leave-active {
  transition: all 0.15s ease-in;
}
.dropdown-fast-enter-from {
  opacity: 0;
  transform: translate(-50%, -10px) scale(0.9);
}
.dropdown-fast-leave-to {
  opacity: 0;
  transform: translate(-50%, -5px) scale(0.95);
}

/* تعديل الـ getStatusClasses ليعطي ألوان أنعم */
.bg-amber-100 { background-color: #fffbeb !important; color: #b45309 !important; }
.bg-blue-100 { background-color: #eff6ff !important; color: #1d4ed8 !important; }
.bg-emerald-100 { background-color: #ecfdf5 !important; color: #059669 !important; }
.bg-rose-100 { background-color: #fff1f2 !important; color: #e11d48 !important; }
</style>