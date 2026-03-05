<script setup>
import { ref } from "vue";
import { Link, usePage, Head } from "@inertiajs/vue3";

const isSidebarOpen = ref(true);
const page = usePage();

// بيانات من الـ Shared Data
const tenantName = page.props.tenant?.name || 'سك سك نقل';
const userName = page.props.auth.user.name;

// دالة لفحص الرابط النشط لتمييز الأزرار
const isRouteActive = (routeName) => {
    return route().current(routeName + '.*');
};
</script>

<template>
    <div class="min-h-screen bg-gray-100 flex" dir="rtl">
        <Head :title="tenantName" />

        <aside 
            :class="isSidebarOpen ? 'w-64' : 'w-20'"
            class="fixed inset-y-0 right-0 bg-slate-900 text-white transition-all duration-300 flex flex-col z-50 shadow-2xl"
        >
            <div class="h-16 flex items-center px-4 border-b border-slate-800 bg-slate-950/40">
                <div class="w-10 h-10 bg-blue-600 rounded-xl flex-shrink-0 flex items-center justify-center shadow-lg shadow-blue-900/20">
                    <span class="material-icons text-white">local_shipping</span>
                </div>
                <span v-if="isSidebarOpen" class="mr-3 font-black text-lg tracking-tight truncate transition-all duration-300">
                    {{ tenantName }}
                </span>
            </div>

            <nav class="flex-1 mt-4 p-3 space-y-1 overflow-y-auto custom-scrollbar">
                
                <p v-if="isSidebarOpen" class="px-4 text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2">العامة</p>
                <Link :href="route('dashboard')" 
                    :class="isRouteActive('dashboard') ? 'bg-blue-600 text-white shadow-lg' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                    class="flex items-center p-3 rounded-xl transition-all duration-200 group">
                    <span class="material-icons text-[22px]">dashboard</span>
                    <span v-if="isSidebarOpen" class="mr-3 font-bold text-sm">لوحة التحكم</span>
                </Link>

                <div class="pt-4">
                    <p v-if="isSidebarOpen" class="px-4 text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2">إدارة النقل</p>
                    
                    <Link :href="route('trips.index')" 
                        :class="isRouteActive('trips') ? 'bg-blue-600 text-white shadow-lg' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                        class="flex items-center p-3 rounded-xl transition-all mb-1">
                        <span class="material-icons text-[22px]">explore</span>
                        <span v-if="isSidebarOpen" class="mr-3 font-bold text-sm">الرحلات (النقل)</span>
                    </Link>

                    <Link :href="route('vehicles.index')" 
                        :class="isRouteActive('vehicles') ? 'bg-blue-600 text-white shadow-lg' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                        class="flex items-center p-3 rounded-xl transition-all mb-1">
                        <span class="material-icons text-[22px]">local_shipping</span>
                        <span v-if="isSidebarOpen" class="mr-3 font-bold text-sm">الأسطول (الشاحنات)</span>
                    </Link>

                    <Link :href="route('drivers.index')" 
                        :class="isRouteActive('drivers') ? 'bg-blue-600 text-white shadow-lg' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                        class="flex items-center p-3 rounded-xl transition-all">
                        <span class="material-icons text-[22px]">person_pin</span>
                        <span v-if="isSidebarOpen" class="mr-3 font-bold text-sm">السائقين</span>
                    </Link>
                </div>

                <div class="pt-4">
                    <p v-if="isSidebarOpen" class="px-4 text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2">الحسابات والمالية</p>
                    
                    <Link :href="route('clients.index')" 
                        :class="isRouteActive('clients') ? 'bg-blue-600 text-white shadow-lg' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                        class="flex items-center p-3 rounded-xl transition-all mb-1">
                        <span class="material-icons text-[22px]">groups</span>
                        <span v-if="isSidebarOpen" class="mr-3 font-bold text-sm">العملاء</span>
                    </Link>

                    <Link :href="route('payments.index')" 
                        :class="isRouteActive('payments') ? 'bg-blue-600 text-white shadow-lg' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                        class="flex items-center p-3 rounded-xl transition-all mb-1">
                        <span class="material-icons text-[22px]">payments</span>
                        <span v-if="isSidebarOpen" class="mr-3 font-bold text-sm">سندات القبض</span>
                    </Link>

                    <Link :href="route('reports.customer-balances')" 
                        :class="isRouteActive('reports') ? 'bg-blue-600 text-white shadow-lg' : 'text-slate-400 hover:bg-slate-800 hover:text-white'"
                        class="flex items-center p-3 rounded-xl transition-all">
                        <span class="material-icons text-[22px]">analytics</span>
                        <span v-if="isSidebarOpen" class="mr-3 font-bold text-sm">تقارير الأرصدة</span>
                    </Link>
                </div>
            </nav>

            <div class="p-4 border-t border-slate-800 bg-slate-950/30">
                <div class="flex items-center mb-4" v-if="isSidebarOpen">
                    <div class="w-8 h-8 rounded-full bg-slate-700 flex items-center justify-center text-[10px] font-bold">
                        {{ userName.charAt(0) }}
                    </div>
                    <div class="mr-2 overflow-hidden text-right">
                        <p class="text-xs font-bold truncate">{{ userName }}</p>
                        <p class="text-[9px] text-slate-500">مسؤول النظام</p>
                    </div>
                </div>
                <Link :href="route('logout')" method="post" as="button"
                    class="flex items-center w-full p-2 text-rose-400 hover:bg-rose-900/20 rounded-lg transition-all group">
                    <span class="material-icons text-[20px]">logout</span>
                    <span v-if="isSidebarOpen" class="mr-2 font-bold text-xs">خروج</span>
                </Link>
            </div>
        </aside>

        <div 
            class="flex-1 flex flex-col min-w-0 transition-all duration-300"
            :style="{ marginRight: isSidebarOpen ? '256px' : '80px' }"
        >
            <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-8 sticky top-0 z-40 shadow-sm">
                <button @click="isSidebarOpen = !isSidebarOpen" class="p-2 rounded-lg text-slate-500 hover:bg-slate-50 transition-all">
                    <span class="material-icons">{{ isSidebarOpen ? 'menu_open' : 'menu' }}</span>
                </button>

                <div class="flex items-center gap-4">
                    <div class="h-8 w-px bg-gray-100 mx-2"></div>
                    <span class="text-sm font-bold text-slate-700">تاريخ اليوم: {{ new Date().toLocaleDateString('ar-PS') }}</span>
                </div>
            </header>

            <main class="p-8">
                <div class="max-w-[1600px] mx-auto">
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>

<style>
@import url("https://fonts.googleapis.com/icon?family=Material+Icons");

/* سكرول بار أنيق للـ Sidebar */
.custom-scrollbar::-webkit-scrollbar { width: 3px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }

/* تأثيرات الانتقال للمحتوى */
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>