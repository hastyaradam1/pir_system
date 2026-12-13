<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { router, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';
import { route } from 'ziggy-js';

const props = defineProps({
  studentFees: Object,
  classes: Array,
  filter: Object,
  educationYears: Array,
  pagination:String,
});

const page = usePage();
onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success);
  if (page.props.flash?.errors)  toast.error(page.props.flash.errors);
});

const filters = ref({
  search:         props.filter?.search || '',
  class:          props.filter?.class || '',
  education_year: props.filter?.education_year || '',
  status:         props.filter?.status || '',
});

// ✅ Fix 1: computed URL so filters stay reactive
const filterUrl = computed(() => route('student_fees.trashed', filters.value));

const resetFilters = () => {
  filters.value = { search: '', class: '', education_year: '', status: '' };
};

const showRestoreModal = ref(false);
const restoreId = ref(null);

function confirmRestore(id) {
  restoreId.value = id;
  showRestoreModal.value = true;
}

function closeModal() {
  showRestoreModal.value = false;
}

function restoreFee() {
  if (!restoreId.value) return;
  router.post(route('student_fees.restore', restoreId.value), {}, {
    preserveScroll: true,
    onSuccess: () => {
      showRestoreModal.value = false;
      restoreId.value = null;
    },
    onError: () => toast.error('هەڵەیەک ڕوویدا!'),
  });
}
</script>

<template>
  <Layout>
    <div class="container mx-auto px-2 py-4 md:px-4 md:py-8" dir="rtl">

 <!-- Header -->
<div class="mb-4 flex flex-col items-start justify-between gap-2 sm:mb-6 sm:flex-row sm:items-center">
  <h2 class="text-lg font-bold sm:text-xl md:text-2xl">🗑️ قیستە سڕێنراوەکان</h2>
  <div class="flex gap-2 flex-wrap">
    <!-- ✅ NEW: link to trashed payments page -->
    <Link :href="route('student_fees_payment.trashed')"
      class="rounded-lg bg-orange-500 px-3 py-1 text-sm text-white hover:bg-orange-600 sm:px-4 sm:py-2 sm:text-base">
      💳 پسووڵە سڕێنراوەکان
    </Link>
    <Link :href="route('student_fees.index')"
      class="rounded-lg bg-blue-600 px-3 py-1 text-sm text-white hover:bg-blue-700 sm:px-4 sm:py-2 sm:text-base">
      ↩️ گەڕانەوە
    </Link>
  </div>
</div>


      <!-- Filters -->
      <!-- ✅ Fix 2: use filterUrl computed instead of filters.value directly -->
      <form @submit.prevent class="mb-4 flex flex-wrap items-end gap-2 rounded bg-white p-3 shadow md:mb-6 md:p-4">
        <input v-model="filters.search" type="text" placeholder="گەڕان بەپێی ناو"
          class="w-full rounded border px-2 py-2 text-sm sm:w-44" />

        <select v-model="filters.class"
          class="w-full rounded border px-2 py-2 text-sm sm:w-38">
          <option value="">قۆناغەکان</option>
          <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.class_name }}</option>
        </select>

        <select v-model="filters.education_year"
          class="w-full rounded border px-2 py-2 text-sm sm:w-40">
          <option value="">هەموو ساڵەکان</option>
          <option v-for="year in educationYears" :key="year" :value="year">ساڵ : {{ year }}</option>
        </select>

        <select v-model="filters.status"
          class="w-full rounded border px-2 py-2 text-sm sm:w-44">
          <option value="">هەموو دۆخەکان</option>
          <option value="unpaid">پارەی نەدراو</option>
          <option value="partial">پارەکە بەشێک دراوە</option>
          <option value="paid">هەموو پارەکە دراوە</option>
        </select>

        <Link :href="filterUrl" preserve-state preserve-scroll
          class="rounded bg-red-600 px-3 py-1 text-xs text-white hover:bg-red-700 sm:px-2 sm:py-2 sm:text-base">
          فلتەرکردن
        </Link>

        <Link :href="route('student_fees.trashed')" preserve-state preserve-scroll @click="resetFilters"
          class="rounded bg-gray-600 px-3 py-1 text-xs text-white hover:bg-gray-700 sm:px-2 sm:py-2 sm:text-base">
          ڕێکخستنەوە
        </Link>
      </form>

      <!-- Desktop Table -->
      <div class="hidden overflow-x-auto rounded bg-white shadow md:block">
        <table class="w-full border-collapse border border-gray-300 text-sm">
          <thead>
            <tr class="bg-red-100 text-center text-xs sm:text-sm">
              <th class="border px-1 py-1">👤 خوێندکار</th>
              <th class="border px-1 py-1">🏫 قۆناغ</th>
              <th class="border px-1 py-1">📚 پسووڵەی خوێندن</th>
              <th class="border px-1 py-1">📅 ساڵی خوێندن</th>
              <th class="border px-1 py-1">💵 بڕی گشتی</th>
              <th class="border px-1 py-1">💰 پارەی دراو</th>
              <th class="border px-1 py-1">📌 دۆخ</th>
              <th class="border px-1 py-1">🗓️ کاتی سڕینەوە</th>
              <th class="border px-1 py-1">کردارەکان</th>
            </tr>
          </thead>
          <tbody class="text-center text-xs sm:text-sm">
            <tr v-for="fee in props.studentFees.data" :key="fee.id" class="hover:bg-red-50">
              <td class="border px-1 py-1 text-right">{{ fee.student?.name }}</td>
              <td class="border px-1 py-1">{{ fee.class?.class_name }}</td>
              <td class="border px-1 py-1">قۆناغی {{ fee.school_year }}</td>
              <td class="border px-1 py-1">{{ fee.education_year }}</td>
              <td class="border px-2 py-1">{{ Number(fee.amount).toLocaleString() }}</td>
              <td class="border px-2 py-1">{{ Number(fee.paid_amount).toLocaleString() }}</td>
              <td class="border px-2 py-1">
                <span v-if="fee.status === 'unpaid'" class="font-semibold text-red-600">پارەکە نەدراوە</span>
                <span v-else-if="fee.status === 'partial'" class="font-semibold text-orange-500">بەشێک دراوە</span>
                <span v-else-if="fee.status === 'paid'" class="font-semibold text-green-600">هەموو دراوە</span>
              </td>
              <!-- ✅ Show deleted_at date -->
              <td class="border px-2 py-1 text-red-500 text-xs">{{ fee.deleted_at?.slice(0, 10) }}</td>
              <td class="border px-2 py-1">
                <button @click="confirmRestore(fee.id)"
                  class="rounded bg-green-600 px-2 py-1 text-xs text-white hover:bg-green-700">
                  ♻️ گەڕێنرایەوە
                </button>
              </td>
            </tr>
            <tr v-if="props.studentFees.data.length === 0">
              <td colspan="9" class="py-4 text-gray-500">هیچ تۆمارێکی سڕێنراو نەدۆزرایەوە</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="flex flex-col gap-4 md:hidden">
        <div v-for="fee in props.studentFees.data" :key="fee.id"
          class="flex flex-col gap-2 rounded border-r-4 border-red-400 bg-white p-4 shadow">
          <div class="flex justify-between">
            <span class="font-semibold">{{ fee.student?.name }}</span>
            <span>{{ fee.class?.class_name }}</span>
          </div>
          <div>📚 قۆناغی {{ fee.school_year }}</div>
          <div>📅 ساڵی خوێندن : {{ fee.education_year }}</div>
          <div>💵 {{ Number(fee.amount).toLocaleString() }} دینار</div>
          <div>💰 {{ Number(fee.paid_amount).toLocaleString() }} دینار</div>
          <div class="text-xs text-red-500">🗓️ سڕێنرا: {{ fee.deleted_at?.slice(0, 10) }}</div>
          <div class="mt-2">
            <button @click="confirmRestore(fee.id)"
              class="rounded bg-green-600 px-3 py-1 text-xs text-white hover:bg-green-700">
              ♻️ گەڕێنرایەوە
            </button>
          </div>
        </div>
        <div v-if="props.studentFees.data.length === 0" class="py-4 text-center text-gray-500">
          هیچ تۆمارێکی سڕێنراو نەدۆزرایەوە
        </div>
      </div>

 <div class="mt-4 text-xs sm:text-sm" v-html="props.pagination"></div>
      <!-- Restore Modal -->
      <div v-if="showRestoreModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <div class="w-full max-w-md rounded-lg bg-green-100 p-6 shadow-lg" dir="rtl">
          <h2 class="mb-4 text-lg font-semibold">دڵنیاکردنەوەی گەڕێنرایەوە</h2>
          <p class="mb-4">ئایا دڵنیای کە دەتەوێت ئەم قیستە و پارەدانەکانی بگەڕێنیتەوە؟</p>
          <div class="flex justify-end gap-2">
            <button @click="closeModal"
              class="rounded bg-gray-300 px-4 py-2 hover:bg-gray-400">پاشگەزبوونەوە</button>
            <button @click="restoreFee"
              class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">
              ♻️ گەڕێنرایەوە
            </button>
          </div>
        </div>
      </div>

    </div>
  </Layout>
</template>

    

    