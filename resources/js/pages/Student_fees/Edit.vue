<script setup>
import { ref, onMounted } from "vue";

import Layout from "@/layouts/AppLayout.vue";
import { useForm, Link, usePage } from "@inertiajs/vue3";
import { watch } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';
const page = usePage();
watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.errors) toast.error(flash.errors);
  },
  { deep: true, immediate: true }
);

const props = defineProps({
  studentFee: Object,
  errors: Object,
  educationYears: Array,
});

// 📝 Form (pre-filled)
const form = useForm({
  student_id: props.studentFee.student_id,
  class_id: props.studentFee.class_id,
  school_year: props.studentFee.school_year,
  amount: props.studentFee.amount?.toString() || "0",
  education_year: props.studentFee.education_year,
});

// 💰 Format numbers
function formatNumberWithCommas(value) {
  return value.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}
function cleanNumber(value) {
  return value.replace(/,/g, "");
}
function handleAmountInput(e) {
  let clean = cleanNumber(e.target.value);
  if (!/^\d*$/.test(clean)) {
    clean = clean.replace(/\D/g, "");
  }
  form.amount = formatNumberWithCommas(clean);
}
function prepareSubmit() {
  form.amount = cleanNumber(form.amount);
}

onMounted(() => {
  form.amount = formatNumberWithCommas(cleanNumber(form.amount));
});
</script>

<template>
  <Layout>
    <div class="container mx-auto px-4 py-4" dir="rtl">
      <!-- Header -->
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-lg md:text-2xl font-bold">گۆڕینی قیستی خوێندکار</h2>
        <Link
          :href="route('student_fees.index')"
          class="bg-gray-600 text-white text-sm md:text-lg px-4 py-2 rounded-lg hover:bg-gray-700 transition"
        >
          ↩️
        </Link>
      </div>

      <!-- 📝 Edit Fee Form -->
      <form
        @submit.prevent="prepareSubmit(); form.put(route('student_fees.update', props.studentFee.id))"
        class="bg-white shadow rounded-lg p-6"
      >
        <!-- Student Info (readonly) -->
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">خوێندکار</label>
          <div class="border border-gray-400 rounded-lg w-full md:w-1/2 p-2 bg-gray-100">
            {{ props.studentFee.student?.name ?? "ناوی نەدۆزرایەوە" }}
            --- قۆناغ:
            {{ props.studentFee.class?.class_name ?? "بێ قۆناغ" }}
          </div>
          <input type="hidden" v-model="form.student_id" />
        </div>

        <!-- Hidden Class -->
        <input type="hidden" v-model="form.class_id" />

        <!-- School Year -->
        <div class="mb-4">
       <label class="block text-sm font-medium text-gray-700 mb-1">پسووڵەی قۆناغی خوێندن</label>
          <select v-model="form.school_year" class="border border-gray-400 rounded-lg md:w-1/2 p-2" required>
            <option value="">-- هەڵبژێرە --</option>
            <option v-for="i in 5" :key="i" :value="i">
              قۆناغی  {{ i }}
            </option>
          </select>
        </div>
        <!-- Education Year -->
            <div class="mb-4">
              <label class="block text-sm font-medium text-gray-700 mb-1">ساڵی خوێندن</label>
              <select v-model="form.education_year" class="border border-gray-400 rounded-lg md:w-1/2 p-2" required>
                <option v-for="year in educationYears" :key="year" :value="year">
                  {{ year }}
                </option>
              </select>
            </div>
        <!-- Amount -->
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">بڕی گشتی</label>
          <input
            type="text"
            v-model="form.amount"
            @input="handleAmountInput"
            class="border border-gray-400 rounded-lg md:w-1/2 p-2"
            required
          />
        </div>

        <!-- Submit -->
        <div class="flex justify-center">
          <button
            type="submit"
            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition"
          >
            💾 نوێکردنەوە
          </button>
        </div>
      </form>
    </div>
  </Layout>
</template>
