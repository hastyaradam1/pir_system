<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

// Props from controller
const props = defineProps({
    studentFee: Object,
    totalFees: Number,
    payments: Array,
    pagination: String,
});

const page = usePage();

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.errors) toast.error(flash.errors);
    },
    { deep: true, immediate: true } 
);

// Delete modal logic
const showDeleteModal = ref(false);
const deleteId = ref(null);

function openDeleteModal(id) {
    deleteId.value = id;
    showDeleteModal.value = true;
}

function closeDeleteModal() {
    deleteId.value = null;
    showDeleteModal.value = false;
}

// Inertia delete
function confirmDelete() {
    if (!deleteId.value) return;

    router.delete(route('student_fees_payment.destroy', deleteId.value), {
        onSuccess: () => {
        
            closeDeleteModal();
        },
        onError: (errors) => {
            toast.error('هەڵە ڕویدا لە کاتی سڕینەوە');
        }
    });
}
</script>
<template>
    <Layout>
        <div class="container mx-auto px-4 py-8" dir="rtl">
            <!-- Page Header -->
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-lg md:text-xl lg:text-2xl font-bold">لیستی پارەدان</h2>
                <Link :href="route('student_fees.index')"
                    class="bg-gray-600 text-sm md:text-base lg:text-base hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
                ↩️ 
                </Link>
            </div>

            <!-- Student Info Card -->
            <div class="bg-white shadow rounded-lg p-6 mb-6">
                <h3 class="font-bold mb-4">زانیاری خوێندکار:</h3>

                <!-- Row 1 -->
                <div class="flex flex-wrap gap-2 mb-2">
                    <div class="flex-1 min-w-[150px]">👤 <strong>ناو:</strong> {{ studentFee.student?.name }}</div>
                    <div class="flex-1 min-w-[150px]">🏫 <strong>قۆناغ:</strong> {{ studentFee.class?.class_name }}</div>
                    <div class="flex-1 min-w-[150px]">👥 <strong>گرووپ:</strong> {{ studentFee.student.group }}</div>
                </div>

                <!-- Row 2 -->
                <div class="flex flex-wrap gap-2">
                    <div class="flex-1 min-w-[150px]">💵 <strong>بڕی گشتی:</strong> {{
                        Number(studentFee.amount).toLocaleString() }} دینار</div>
                    <div class="flex-1 min-w-[150px]">💰 <strong>پارەی دراو:</strong> {{
                        Number(studentFee.paid_amount).toLocaleString() }} دینار</div>
                    <div class="flex-1 min-w-[150px]">💳 <strong>بڕی پارەی ماوە:</strong> {{ Number(studentFee.amount -
                        studentFee.paid_amount).toLocaleString() }} دینار</div>
                    <div class="flex-1 min-w-[150px]">
                        📌 <strong>دۆخ:</strong>
                        <span v-if="studentFee.status === 'unpaid'">پارەکە نەدراوە</span>
                        <span v-else-if="studentFee.status === 'partial'">پارەکە بەشێک دراوە</span>
                        <span v-else-if="studentFee.status === 'paid'">هەموو پارەکە دراوە</span>
                        <span v-else>نادۆزرایەوە</span>
                    </div>
                </div>
            </div>


            <!-- Payments Header -->
            <div class="flex justify-between mb-4 flex-wrap gap-2">
                <h3 class="text-xl font-bold">💵 پارەدانەکان</h3>
                <Link :href="route('student_fees_payment.create', { student_fee_id: studentFee.id })"
                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg">
                ➕ زیادکردنی پارەدان
                </Link>
            </div>

            <!-- Print & Count -->
            <div class="overflow-x-auto bg-white rounded border-b-4 border-gray-300 mb-4">
                <div class="flex items-center justify-between my-2 mx-4 flex-wrap gap-2">
                    <a
                    :href="route('student_fees.print', { id: studentFee.id })"
                    target="_blank"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded text-sm md:text-base"
                    >
                    🖨️ چاپکردن
                    </a>




                    <div class="p-2 text-sm md:text-base lg:text-xl">
                        <strong>ژمارەی پارەدانەکان:</strong> {{ totalFees }}
                    </div>
                </div>

                <!-- Payments Table -->
                <table class="min-w-full border text-center text-sm md:text-base">
                    <thead>
                        <tr class="bg-blue-200">
                            <th class="p-1 border">زنجیرە</th>
                            <th class="p-1 border">ژ.پسووڵە</th>
                            <th class="p-2 border">بڕ</th>
                            <th class="p-2 border">بەروار</th>
                            <th class="p-2 border">تێبینی</th>
                            <th class="p-2 border">کردارەکان</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        <tr v-for="(payment, index) in payments" :key="payment.id">
                            <td class="p-1 border">{{ index + 1 }}</td>
                            <td class="p-2 border">{{ payment.id }}</td>
                            <td class="p-2 border">{{ Number(payment.amount).toLocaleString() }}</td>
                            <td class="p-2 border">{{ payment.payment_date }}</td>
                            <td class="p-2 border">{{ (payment.notes || '-').slice(0, 30) }}{{ payment.notes &&
                                payment.notes.length > 30 ? '...' : '' }}</td>
                            <td class="p-2 border flex justify-center gap-2 flex-wrap">
                                <Link :href="route('student_fees_payment.edit', payment.id)"
                                    class="bg-blue-500 hover:bg-blue-600 text-white px-1 mx-2 py-1 rounded text-xs md:text-base">
                                ✏️ 
                                </Link>
                                <button @click="openDeleteModal(payment.id)"
                                    class="bg-red-600 hover:bg-red-700 text-white px-1 py-1 rounded text-xs md:text-base">
                                    🗑️ 
                                </button>
                            </td>
                        </tr>
                        <tr v-if="payments.length === 0">
                            <td colspan="4" class="p-2 border text-gray-500">هیچ پارەدانێک نییە</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-4" v-html="pagination"></div>

           <!-- Delete Modal -->
      <div v-if="showDeleteModal"
           class="fixed inset-0 flex items-center justify-center bg-opacity-50 z-50">
        <div class="bg-blue-100 p-6 rounded-lg max-w-sm w-full text-center shadow-lg">
          <div class="text-5xl text-red-600 mb-2">⚠️</div>
          <h2 class="font-bold text-red-600 mb-2">سڕینەوەی پسووڵەکە</h2>
          <p class="mb-4">دڵنیای دەتەوێ ئەم پسووڵەیە بسڕیتەوە؟</p>
          <div class="flex justify-center gap-2">
            <button @click="closeDeleteModal" class="px-4 py-2 bg-gray-300 rounded">نەخێر</button>
            <button @click="confirmDelete" class="px-4 py-2 bg-red-600 text-white rounded">بەڵێ، بسڕەوە</button>
          </div>
        </div>
      </div>
        </div>
    </Layout>
</template>
