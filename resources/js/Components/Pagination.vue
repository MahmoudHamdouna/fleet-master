<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: Array,
});
</script>

<template>
    <div v-if="links.length > 3">
        <div class="flex flex-wrap justify-center mt-8 gap-2" dir="ltr">
            <template v-for="(link, key) in links" :key="key">
                <div v-if="link.url === null" 
                     class="mr-1 mb-1 px-4 py-3 text-sm leading-4 text-slate-400 border rounded-xl bg-white cursor-not-allowed">
                     <span v-html="link.label"></span>
                </div>
                
                <Link v-else 
                      class="mr-1 mb-1 px-4 py-3 text-sm leading-4 border rounded-xl transition-all duration-300 hover:bg-indigo-50 hover:border-indigo-200 focus:border-indigo-500 focus:text-indigo-500"
                      :class="{ 'bg-indigo-600 text-white border-indigo-600 shadow-lg shadow-indigo-100': link.active, 'bg-white text-slate-600 border-slate-200': !link.active }" 
                      :href="link.url" 
                      :preserve-scroll="true">
                      <span v-html="link.label"></span>
                </Link>
            </template>
        </div>
    </div>
</template>