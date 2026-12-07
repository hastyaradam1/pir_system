<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Inertia } from '@inertiajs/inertia';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';
import { route } from 'ziggy-js';

const props = defineProps({
  studentFees: Object,
  classes: Array,
  filter: Object,
  educationYears: Array,
  pagination: String,
});

const page = usePage();
onMounted(() => {
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success);
  }
  if (page.props.flash?.errors) {
    toast.error(page.props.flash.errors);
  }
});

const educationYears = ref(props.educationYears || []);
const filters = ref({
  search: props.filter.search || '',
  class: props.filter.class || '',
  school_year: props.filter.school_year || '',
  education_year: props.filter.education_year || '',
  status: props.filter.status || '',
  payment_id: props.filter.payment_id || '',
});

const resetFilters = () => {
  filters.value = {
    search: '',
    class: '',
    school_year: '',
    education_year: '',
    status: '',
    payment_id: '',
  };
};

const showDeleteModal = ref(false);
const deleteId = ref(null);

function confirmDelete(id) {
  deleteId.value = id;
  showDeleteModal.value = true;
}

function closeModal() {
  showDeleteModal.value = false;
}

function deleteFee() {
  if (!deleteId.value) return;

  Inertia.delete(route('student_fees.destroy', deleteId.value), {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteModal.value = false;
      deleteId.value = null;
    },
    onError: () => {
      toast.error('هەڵەیەک ڕوویدا!');
    },
  });
}

const printUrl = computed(() => {
  return route('student_fees.print_all', {
    search: filters.value.search,
    class: filters.value.class,
    education_year: filters.value.education_year,
    school_year: filters.value.school_year,
    status: filters.value.status,
    payment_id: filters.value.payment_id,
  });
});
</script>

<template>
  <Layout>
    <div class="container mx-auto px-2 py-4 md:px-4 md:py-8" dir="rtl">
      <!-- Header -->
      <div class="mb-4 flex flex-col items-start justify-between gap-2 sm:mb-6 sm:flex-row sm:items-center">
        <h2 class="text-lg font-bold sm:text-xl md:text-2xl">لیستی قیستی خوێندکاران</h2>
        <Link :href="route('student_fees.create')"
          class="rounded-lg bg-green-600 px-3 py-1 text-sm text-white hover:bg-green-700 sm:px-4 sm:py-2 sm:text-base">
          ➕ قیستی نوێ
        </Link>
      </div>

      <!-- Filter -->
      <form @submit.prevent="submitFilters"
        class="mb-4 flex flex-wrap items-end gap-2 rounded bg-white p-3 shadow md:mb-6 md:gap-2 md:p-4">
        <input v-model="filters.search" type="text" placeholder="گەڕان بەپێی ناو"
          class="w-full rounded border px-2 py-1 text-sm sm:w-44 sm:px-3 sm:py-2 sm:text-base" />
        <input v-model="filters.payment_id" type="number" placeholder="ژ.پسووڵە"
          class="w-full rounded border px-2 py-1 text-sm sm:w-32 sm:px-3 sm:py-2 sm:text-base" />
        <select v-model="filters.class"
          class="w-full rounded border px-2 py-1 text-sm sm:w-38 sm:px-3 sm:py-2 sm:text-base">
          <option value="">قۆناغەکان</option>
          <option v-for="cls in classes" :key="cls.id" :value="cls.id" :hidden="cls.id === 10">{{ cls.class_name }}
          </option>
        </select>

        <select v-model="filters.school_year"
          class="w-full rounded border px-2 py-1 text-sm sm:w-40 sm:px-3 sm:py-2 sm:text-base">
          <option value="">پسووڵەی خوێندن</option>
          <option v-for="i in 5" :key="i" :value="i">قۆناغی {{ i }}</option>
        </select>

        <select v-model="filters.education_year"
          class="w-full rounded border px-2 py-1 text-sm sm:w-40 sm:px-3 sm:py-2 sm:text-base">
          <option value="">هەموو ساڵەکان</option>
          <option v-for="year in educationYears" :key="year" :value="year">ساڵ : {{ year }}</option>
        </select>

        <select v-model="filters.status"
          class="w-full rounded border px-2 py-1 text-sm sm:w-44 sm:px-3 sm:py-2 sm:text-base">
          <option value="">هەموو دۆخەکان</option>
          <option value="unpaid">پارەی نەدراو</option>
          <option value="partial">پارەکە بەشێک دراوە</option>
          <option value="paid">هەموو پارەکە دراوە</option>
          <option value="paid_or_partial">پارەی دراو</option>
        </select>

        <Link :href="route('student_fees.index', filters)" preserve-state preserve-scroll
          class="w-full rounded bg-green-600 px-3 py-1 text-center text-xs text-white hover:bg-green-700 sm:w-auto sm:px-2 sm:py-2 sm:text-base">
          فلتەرکردن
        </Link>

        <Link :href="route('student_fees.index')" preserve-state preserve-scroll v-on:click="resetFilters"
          class="w-full rounded bg-gray-600 px-3 py-1 text-center text-xs text-white hover:bg-gray-700 sm:w-auto sm:px-2 sm:py-2 sm:text-base">
          ڕێکخستنەوە
        </Link>

        <a :href="printUrl" target="_blank"
          class="w-full rounded bg-blue-600 px-3 py-1 text-center text-xs text-white hover:bg-blue-700 sm:w-auto sm:px-2 sm:py-2 sm:text-base">
          🖨️ چاپکردن
        </a>
        <Link :href="route('student_fees.trashed')"
          class="w-full rounded bg-red-600 px-3 py-1 text-center text-xs text-white hover:bg-red-700 sm:w-auto sm:px-2 sm:py-2 sm:text-base">
          🗑️ سڕێنراوەکان
        </Link>
      </form>

      <!-- Desktop Table -->
      <div class="hidden overflow-x-auto rounded bg-white shadow md:block">
        <table class="w-full border-collapse border border-gray-300 text-sm sm:text-base">
          <thead>
            <tr class="bg-blue-100 text-center text-xs sm:text-sm">
              <th class="border px-1 py-1">👤 خوێندکار</th>
              <th class="border px-1 py-1">🏫 قۆناغ</th>
              <th class="border px-1 py-1">📚 پسووڵەی خوێندن</th>
              <th class="border px-1 py-1">📅 ساڵی خوێندن</th>
              <th class="border py-1">#پسووڵەکان</th>
              <th class="border px-1 py-1">💵 بڕی گشتی</th>
              <th class="border px-1 py-1">💰 پارەی دراو</th>
              <th class="border px-1 py-1">💳 بڕی ماوە</th>
              <th class="border px-1 py-1">📌 دۆخ</th>
              <th class="border px-1 py-1">کردارەکان</th>
            </tr>
          </thead>
          <tbody class="text-center text-xs sm:text-sm">
            <tr v-for="fee in props.studentFees.data" :key="fee.id">
              <td class="border px-1 py-1 text-right">{{ fee.student?.name ?? '-' }}</td>
              <td class="border px-1 py-1">{{ fee.class?.class_name ?? '-' }}</td>
              <td class="border px-1 py-1">قۆناغی {{ fee.school_year }}</td>

              <td class="border px-1 py-1">{{ fee.education_year }}</td>
              <td class="border py-1">
                <div v-if="fee.payments && fee.payments.length > 0" class="flex w-24 flex-row flex-wrap justify-center">
                  <span v-for="payment in fee.payments" :key="payment.id" class="text-xs">
                    <span v-if="fee.payments.length > 1">, </span> {{ payment.id }}
                  </span>
                </div>
                <span v-else class="text-gray-400">-</span>
              </td>

              <td class="border px-2 py-1">{{ Number(fee.amount).toLocaleString() }}</td>
              <td class="border px-2 py-1">{{ Number(fee.paid_amount).toLocaleString() }}</td>
              <td class="border px-2 py-1">{{ Number(fee.amount - fee.paid_amount).toLocaleString() }}</td>
              <td class="border px-2 py-1">
                <span v-if="fee.status === 'unpaid'" class="font-semibold text-red-600">پارەکە نەدراوە</span>
                <span v-else-if="fee.status === 'partial'" class="font-semibold text-orange-500">پارەکە بەشێک
                  دراوە</span>
                <span v-else-if="fee.status === 'paid'" class="font-semibold text-green-600">هەموو پارەکە دراوە</span>
              </td>
              <td class="flex flex-wrap justify-center gap-1 border px-2 py-1">
                <Link :href="route('student_fees_payment.index', { student_fee_id: fee.id })"
                  class="rounded bg-green-600 px-2 py-1 text-xs text-white hover:bg-green-700 sm:text-sm">
                  💰 پارەدان
                </Link>
                <Link :href="route('student_fees.show', fee.id)"
                  class="rounded bg-gray-700 px-2 py-1 text-xs text-white hover:bg-gray-900 sm:text-sm">
                  📄 بینین
                </Link>
                <Link :href="route('student_fees.edit', fee.id)"
                  class="rounded bg-blue-500 px-2 py-1 text-xs text-white hover:bg-blue-600 sm:text-sm">
                  ✏️
                </Link>
                <button @click="confirmDelete(fee.id)"
                  class="rounded bg-red-600 px-2 py-1 text-xs text-white hover:bg-red-700 sm:text-sm">
                  🗑️
                </button>
              </td>
            </tr>
            <tr v-if="props.studentFees.data.length === 0">
              <td colspan="8" class="py-4 text-gray-500">هیچ تۆمارێک نەدۆزرایەوە</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="flex flex-col gap-4 md:hidden">
        <div v-for="fee in props.studentFees.data" :key="fee.id"
          class="flex flex-col gap-2 rounded bg-white p-4 shadow">
          <div class="flex justify-between">
            <span class="font-semibold">{{ fee.student?.name ?? '-' }}</span>
            <span>{{ fee.class?.class_name ?? '-' }}</span>
          </div>
          <div>📚 قۆناغی {{ fee.school_year }}</div>
          <div>📅 ساڵی خوێندن : {{ fee.education_year }}</div>
          <div>
            📝 پسووڵەکان:
            <span v-if="fee.payments && fee.payments.length > 0">
              <span v-for="(payment, index) in fee.payments" :key="payment.id">
                {{ payment.id }}<span v-if="index < fee.payments.length - 1">, </span>
              </span>
            </span>
            <span v-else class="text-gray-400">-</span>
          </div>

          <div>💵 {{ Number(fee.amount).toLocaleString() }} دینار</div>
          <div>💰 {{ Number(fee.paid_amount).toLocaleString() }} دینار</div>
          <div>💳 {{ Number(fee.amount - fee.paid_amount).toLocaleString() }} دینار</div>
          <div>
            <span v-if="fee.status === 'unpaid'" class="font-semibold text-red-600">پارەکە نەدراوە</span>
            <span v-else-if="fee.status === 'partial'" class="font-semibold text-orange-500">پارەکە بەشێک دراوە</span>
            <span v-else-if="fee.status === 'paid'" class="font-semibold text-green-600">هەموو پارەکە دراوە</span>
          </div>
          <div class="mt-2 flex flex-wrap gap-2">
            <Link :href="route('student_fees_payment.index', { student_fee_id: fee.id })"
              class="rounded bg-green-600 px-2 py-1 text-xs text-white hover:bg-green-700">
              💰 پارەدان
            </Link>
            <Link :href="route('student_fees.show', fee.id)"
              class="rounded bg-gray-700 px-2 py-1 text-xs text-white hover:bg-gray-900">
              📄 بینین
            </Link>
            <Link :href="route('student_fees.edit', fee.id)"
              class="rounded bg-blue-500 px-2 py-1 text-xs text-white hover:bg-blue-600">
              ✏️
            </Link>
            <button @click="confirmDelete(fee.id)"
              class="rounded bg-red-600 px-2 py-1 text-xs text-white hover:bg-red-700">
              🗑️ سڕینەوە
            </button>
          </div>
        </div>
        <div v-if="props.studentFees.data.length === 0" class="py-4 text-center text-gray-500">هیچ تۆمارێک نەدۆزرایەوە
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-4 text-xs sm:text-sm" v-html="props.pagination"></div>

      <!-- Delete Modal -->
      <div v-if="showDeleteModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="w-full max-w-md rounded-lg bg-blue-100 p-6 shadow-lg" dir="rtl">
          <h2 class="mb-4 text-lg font-semibold">دڵنیاکردنەوەی سڕینەوە</h2>
          <p class="mb-4">ئایا دڵنیای کە دەتەوێت ئەم خەرجیە بسڕیتەوە؟</p>
          <div class="flex justify-end gap-2">
            <button @click="closeModal" class="rounded bg-gray-300 px-4 py-2 hover:bg-gray-400">پاشگەزبوونەوە</button>
            <button @click="deleteFee" class="rounded bg-red-600 px-4 py-2 text-white hover:bg-red-700">سڕینەوە</button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
