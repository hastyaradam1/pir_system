<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { watch } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

// Props from controller
const props = defineProps({
  studentFee: Object,
  payment: Object
});

// Inertia form
const form = useForm({
  student_fee_id: props.studentFee.id,
  amount: props.payment.amount.toString(),
  payment_date: props.payment.payment_date,
  notes: props.payment.notes || ''
});

// Flash messages
const page = usePage();
watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.errors) toast.error(flash.errors);
  },
  { deep: true, immediate: true }
);

// Number formatting
function formatNumberWithCommas(value) {
  return value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

function handleAmountInput() {
  form.amount = formatNumberWithCommas(form.amount);
}

function submitForm() {
  // Remove commas before sending to server
  const rawAmount = form.amount.replace(/,/g, '');
  form.amount = rawAmount;

  form.put(route('student_fees_payment.update', props.payment.id), {
    onSuccess: () => {
      // optional: format amount again for display
      form.amount = formatNumberWithCommas(rawAmount);
    },
    onError: () => {
      // format back if validation fails
      form.amount = formatNumberWithCommas(rawAmount);
    }
  });
}
</script>

<template>
  <Layout>
    <div class="container mx-auto px-4 py-4" dir="rtl">

      <!-- Header -->
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-lg md:text-xl lg:text-2xl font-bold">گۆڕینی پارەدان</h2>
        <Link :href="route('student_fees_payment.index', { student_fee_id: studentFee.id })"
              class="bg-gray-600 text-sm md:text-base lg:text-base hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
          ↩️ 
        </Link>
      </div>

      <!-- Student Info Card -->
      <div class="bg-white shadow rounded-lg p-6 mb-6">
        <h3 class="font-bold mb-4">زانیاری خوێندکار:</h3>
        <div class="flex flex-wrap gap-2 mb-2">
          <div class="flex-1 min-w-[150px]">👤 <strong>ناو:</strong> {{ studentFee.student.name }}</div>
          <div class="flex-1 min-w-[150px]">🏫 <strong>قۆناغ:</strong> {{ studentFee.class.class_name }}</div>
          <div class="flex-1 min-w-[150px]">👥 <strong>گرووپ:</strong> {{ studentFee.student.group }}</div>
        </div>
        <div class="flex flex-wrap gap-2">
          <div class="flex-1 min-w-[150px]">💵 <strong>بڕی گشتی:</strong> {{ Number(studentFee.amount).toLocaleString() }} دینار</div>
          <div class="flex-1 min-w-[150px]">💰 <strong>پارەی دراو:</strong> {{ Number(studentFee.paid_amount).toLocaleString() }} دینار</div>
          <div class="flex-1 min-w-[150px]">💳 <strong>بڕی پارەی ماوە:</strong> {{ Number(studentFee.amount - studentFee.paid_amount).toLocaleString() }} دینار</div>
        </div>
      </div>

      <!-- Edit Payment Form -->
      <form @submit.prevent="submitForm" class="bg-white shadow rounded-lg p-6">
        <div class="mb-4 flex flex-col md:flex-row md:space-x-4">
          <div class="flex-1 mb-4 md:mb-0">
            <label class="block text-sm font-medium text-gray-700 mb-1">💵 بڕی پارەکە</label>
            <input type="text" v-model="form.amount" @input="handleAmountInput"
                   class="border rounded-lg w-full md:w-1/2 p-2" required autocomplete="off">
            <div v-if="form.errors.amount" class="text-red-600 text-sm mt-1">{{ form.errors.amount }}</div>
          </div>

          <div class="flex-1">
            <label class="block text-sm font-medium text-gray-700 mb-1">📅 بەروار</label>
            <input type="date" v-model="form.payment_date" class="border rounded-lg text-center w-full md:w-1/2 p-2" required>
            <div v-if="form.errors.payment_date" class="text-red-600 text-sm mt-1">{{ form.errors.payment_date }}</div>
          </div>
        </div>

        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">📝 تێبینی</label>
          <textarea v-model="form.notes" class="border rounded-lg w-full p-2" rows="3"></textarea>
          <div v-if="form.errors.notes" class="text-red-600 text-sm mt-1">{{ form.errors.notes }}</div>
        </div>

        <div class="flex justify-end">
          <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
            💾 نوێکردنەوە
          </button>
        </div>
      </form>
    </div>
  </Layout>
</template>
