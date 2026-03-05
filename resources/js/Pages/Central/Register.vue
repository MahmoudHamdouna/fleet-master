<script setup>
import { useForm } from "@inertiajs/vue3";

const form = useForm({
    name: "",
    domain: "",
});

const submit = () => {
    form.post("/central/register");
};
</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-gray-100">
        <form
            @submit.prevent="submit"
            class="p-8 bg-white shadow-lg rounded-lg w-96"
        >
            <h2 class="text-2xl font-bold mb-6">Register Your Fleet Company</h2>

            <div class="mb-4">
                <label class="block mb-2">Company Name</label>
                <input
                    v-model="form.name"
                    type="text"
                    class="w-full border p-2 rounded"
                    placeholder="e.g. Fast Speed"
                />
            </div>

            <div class="mb-4">
                <label class="block mb-2">Domain (.lvh.me)</label>
                <input
                    v-model="form.domain"
                    type="text"
                    class="w-full border p-2 rounded"
                    placeholder="e.g. fast.lvh.me"
                />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full bg-blue-600 text-white py-2 rounded"
            >
                {{ form.processing ? "Creating System..." : "Launch My Fleet" }}
            </button>
        </form>
    </div>
</template>
