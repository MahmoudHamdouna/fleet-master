<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { defineAsyncComponent, computed } from 'vue';

// استيراد الرسوم البيانية بشكل ديناميكي
const VueApexCharts = defineAsyncComponent(() => import('vue3-apexcharts'));

const props = defineProps({ 
    financials: Object, 
    vehicle: Object, 
    trips: Object, 
    drivers: Array 
});

// إعدادات الرسم البياني (تعريب المحاور والمصطلحات)
const chartOptions = {
    chart: { 
        type: 'area', 
        fontFamily: 'Tajawal, sans-serif', 
        toolbar: { show: false }, 
        zoom: { enabled: false } 
    },
    colors: ['#0f172a'],
    stroke: { curve: 'smooth', width: 3 },
    fill: { 
        type: 'gradient', 
        gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.01 } 
    },
    xaxis: { 
        categories: props.financials.monthly_chart.map(m => m.month),
        labels: { style: { colors: '#94a3b8', fontSize: '11px', fontWeight: 600 } },
        axisBorder: { show: false },
        axisTicks: { show: false }
    },
    yaxis: { 
        labels: { style: { colors: '#94a3b8', fontWeight: 600 } } 
    },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
    dataLabels: { enabled: false },
    tooltip: { 
        theme: 'light',
        y: { formatter: (val) => `${val.toLocaleString()} ₪` }
    }
};

const series = [{ name: 'إجمالي الإيرادات', data: props.financials.monthly_chart.map(m => m.total) }];

const fleetEfficiency = computed(() => {
    if (!props.vehicle || !props.vehicle.total) return 0;
    return ((props.vehicle.active / props.vehicle.total) * 100).toFixed(0);
});
</script>

<template>
    <Head title="لوحة التحكم التنفيذية" />
    <AuthenticatedLayout>
        <div class="bg-[#F8FAFC] min-h-screen font-['Tajawal'] text-slate-800 pb-12" dir="rtl">
            
            <div class="bg-white border-b border-slate-100 shadow-sm px-6 md:px-10 py-8 mb-8">
                <div class="max-w-[1600px] mx-auto flex flex-col lg:flex-row lg:justify-between lg:items-center gap-8">
                    <div>
                        <h1 class="text-3xl font-[1000] text-slate-900 tracking-tight italic">ذكاء الأسطول<span class="text-blue-600 not-italic">.</span></h1>
                        <p class="text-slate-400 text-[11px] font-black mt-2 uppercase tracking-[0.3em]">النظام المركزي لإدارة العمليات والتحليل المالي</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 w-full lg:max-w-5xl">
                        <div v-for="(kpi, index) in [
                            { label: 'صافي السيولة المتاحة', value: Number(financials.net_profit).toLocaleString(), icon: 'payments', color: 'text-emerald-500', bg: 'bg-emerald-50' },
                            { label: 'إجمالي الرحلات المنفذة', value: trips.completed, icon: 'analytics', color: 'text-blue-600', bg: 'bg-blue-50' },
                            { label: 'كفاءة جاهزية الأسطول', value: fleetEfficiency + '%', icon: 'local_shipping', color: 'text-slate-900', bg: 'bg-slate-100' },
                            { label: 'المصاريف التشغيلية', value: Number(financials.expenses).toLocaleString(), icon: 'receipt_long', color: 'text-rose-500', bg: 'bg-rose-50' }
                        ]" :key="index" class="bg-white border border-slate-100 p-5 rounded-2xl flex items-center justify-between shadow-sm hover:shadow-md transition-all duration-300">
                            <div class="flex flex-col gap-1">
                                <p class="text-slate-400 text-[10px] font-black uppercase tracking-widest">{{ kpi.label }}</p>
                                <h2 :class="['text-xl font-[1000] tabular-nums leading-none', kpi.color]">
                                    {{ kpi.value }}
                                    <span v-if="index === 0 || index === 3" class="text-[10px] font-bold text-slate-300 mr-1">₪</span>
                                </h2>
                            </div>
                            <div :class="['w-12 h-12 rounded-xl flex items-center justify-center shrink-0', kpi.bg]">
                                <span class="material-icons-outlined text-2xl" :class="kpi.color">{{ kpi.icon }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="max-w-[1600px] mx-auto px-6 md:px-10">
                
                <div class="grid grid-cols-12 gap-8 mb-10">
                    
                    <div class="col-span-12 lg:col-span-8 bg-white border border-slate-100 p-8 rounded-[2.5rem] shadow-sm">
                        <div class="flex justify-between items-center mb-10">
                            <h3 class="text-lg font-[1000] text-slate-900 uppercase italic tracking-tighter">مخطط النمو المالي</h3>
                            <div class="flex items-center gap-2 px-4 py-2 bg-slate-50 rounded-lg">
                                <span class="w-2 h-2 bg-slate-900 rounded-full animate-pulse"></span>
                                <span class="text-[10px] font-black text-slate-500 uppercase">تحليل مباشر</span>
                            </div>
                        </div>
                        <div class="h-[350px] md:h-[400px]">
                            <VueApexCharts width="100%" height="100%" :options="chartOptions" :series="series" />
                        </div>
                    </div>

                    <div class="col-span-12 lg:col-span-4 bg-white border border-slate-100 rounded-[2.5rem] shadow-sm overflow-hidden flex flex-col">
                        <div class="p-8 border-b border-slate-50 bg-slate-50/30">
                            <h3 class="text-lg font-[1000] text-slate-900 uppercase italic tracking-tighter">نخبة السائقين</h3>
                            <p class="text-[10px] font-black text-slate-400 mt-1 uppercase tracking-widest">الأكثر إنجازاً خلال الدورة الحالية</p>
                        </div>
                        <div class="flex-grow p-4 overflow-y-auto max-h-[400px] custom-scrollbar">
                            <div v-for="(driver, index) in drivers" :key="driver.id" class="flex items-center justify-between p-5 rounded-2xl hover:bg-slate-50 transition-all group">
                                <div class="flex items-center gap-4">
                                    <span class="text-[10px] font-black text-slate-200 tabular-nums">0{{ index + 1 }}</span>
                                    <div>
                                        <p class="text-sm font-[1000] text-slate-800 tracking-tight group-hover:text-blue-600 transition-colors">{{ driver.name }}</p>
                                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mt-0.5 italic">رمز السائق: {{ 500 + driver.id }}</p>
                                    </div>
                                </div>
                                <div class="text-left">
                                    <span class="text-xs font-[1000] text-slate-900 tabular-nums bg-white border border-slate-100 px-3 py-1 rounded-lg shadow-sm">{{ driver.trips_count }} رحلة</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-slate-100 rounded-[2.5rem] shadow-sm overflow-hidden border-b-8 border-b-slate-900">
                    <div class="p-8 border-b border-slate-50 flex justify-between items-center bg-white">
                        <h3 class="text-lg font-[1000] text-slate-900 uppercase italic tracking-tighter">سجل العمليات الأخير</h3>
                        <div class="flex gap-2">
                             <div class="w-2.5 h-2.5 bg-emerald-500 rounded-full"></div>
                             <div class="w-2.5 h-2.5 bg-slate-200 rounded-full"></div>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-right">
                            <thead>
                                <tr class="text-slate-400 border-b border-slate-50 bg-slate-50/20">
                                    <th class="px-8 py-6 text-[10px] font-black uppercase tracking-[0.2em]">رقم المرجع</th>
                                    <th class="px-8 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-slate-900">السائق المسؤول</th>
                                    <th class="px-8 py-6 text-[10px] font-black uppercase tracking-[0.2em]">المركبة المستخدمة</th>
                                    <th class="px-8 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-center">حالة المهمة</th>
                                    <th class="px-8 py-6 text-[10px] font-black uppercase tracking-[0.2em] text-left">التاريخ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <tr v-for="trip in trips.latest" :key="trip.id" class="hover:bg-slate-50/80 transition-all group cursor-default">
                                    <td class="px-8 py-6 text-xs font-black text-slate-400 font-mono tracking-tighter group-hover:text-slate-900 italic">#TRX-{{ 1000 + trip.id }}</td>
                                    <td class="px-8 py-6 text-xs font-[1000] text-slate-800">{{ trip.driver?.name || '---' }}</td>
                                    <td class="px-8 py-6 text-[11px] font-bold text-slate-400 uppercase italic">{{ trip.vehicle?.plate_number || 'غير محدد' }}</td>
                                    <td class="px-8 py-6 text-center">
                                        <span :class="[
                                            'px-4 py-1.5 rounded-xl text-[9px] font-[1000] uppercase tracking-widest inline-block shadow-sm border text-center min-w-[80px]',
                                            trip.status === 'completed' ? 'bg-emerald-50 text-emerald-600 border-emerald-100' : 'bg-blue-50 text-blue-600 border-blue-100'
                                        ]">
                                            {{ trip.status === 'completed' ? 'مكتملة' : 'قيد التنفيذ' }}
                                        </span>
                                    </td>
                                    <td class="px-8 py-6 text-xs text-slate-400 font-bold text-left tabular-nums italic">
                                        {{ new Date(trip.created_at).toLocaleDateString('ar-PS') }}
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

<style scoped>
.tabular-nums { font-variant-numeric: tabular-nums; }
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
</style>