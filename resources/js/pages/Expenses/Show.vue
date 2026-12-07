<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';

const props = defineProps({
    expense: Object,
});

</script>

<template>
    <Layout>
        <div class="max-w-4xl mx-auto bg-white rounded-2xl shadow-lg p-6 mt-3">
            <div class="mb-6 flex flex-col items-start justify-between gap-2 md:flex-row md:items-center">
                <h2 class="text-2xl font-bold"> زانیاری خەرجی </h2>
                <Link :href="route('expenses.index')"
                    class="rounded bg-gray-600 px-4 py-2 text-white transition hover:bg-gray-700">↩️</Link>
            </div>



            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="p-4 bg-gray-50 rounded-xl">
                    <p class="text-gray-500 font-semibold">ژمارەی وەسڵ</p>
                    <p class="text-lg font-bold text-gray-800">{{ props.expense.receipt_number || '-' }}</p>
                </div>

                <div class="p-4 bg-gray-50 rounded-xl">
                    <p class="text-gray-500 font-semibold">جۆری خەرجی</p>
                    <p class="text-lg font-bold text-gray-800">{{ props.expense.type?.name || '-' }}</p>
                </div>
                <div class="p-4 bg-gray-50 rounded-xl">
                    <p class="text-gray-500 font-semibold">ناونیشان</p>
                    <p class="text-lg text-gray-700">{{ props.expense.location || '-' }}</p>
                </div>
                <div class="p-4 bg-gray-50 rounded-xl">
                    <p class="text-gray-500 font-semibold">کڕیار</p>
                    <p class="text-lg text-gray-700">{{ props.expense.customer || '-' }}</p>
                </div>

                <div class="p-4 bg-gray-50 rounded-xl">
                    <p class="text-gray-500 font-semibold">باسکردن</p>
                    <p class="text-lg text-gray-700">{{ props.expense.description || '-' }}</p>
                </div>

                <div class="p-4 bg-gray-50 rounded-xl">
                    <p class="text-gray-500 font-semibold">بڕ</p>
                    <p class="text-xl font-extrabold text-green-600">{{ props.expense.amount || '0' }} دینار</p>
                </div>

                <div class="p-4 bg-gray-50 rounded-xl">
                    <p class="text-gray-500 font-semibold">بەروار</p>
                    <p class="text-lg">{{ props.expense.expense_date }}</p>
                </div>
            </div>

            <div class="mt-8 flex justify-center gap-4">
                <Link :href="route('expenses.edit', props.expense.id)"
                    class="px-5 py-2 bg-blue-600 text-white rounded-lg shadow hover:bg-blue-700 transition">
                ✏️ گۆڕانکاری
                </Link>
            </div>
        </div>
    </Layout>
</template>

<style scoped>
@media (max-width: 768px) {

    input,
    textarea {
        width: 100% !important;
    }
}
</style>
