<script setup>
import { ref } from "vue";
import { useForm, usePage, Link } from "@inertiajs/vue3";
import Layout from "@/layouts/AppLayout.vue";
import { watch } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

const page = usePage();

watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
  },
  { deep: true, immediate: true }
);

const props = defineProps({
  studentFreeFee: Object,
  students: Array,
  educationYears: Array,
});


const form = useForm({
  student_id: props.studentFreeFee.student_id,
  reason: props.studentFreeFee.reason,
  school_year: props.studentFreeFee.school_year,
  education_year: props.studentFreeFee.education_year,
  amount: formatNumberWithCommas(props.studentFreeFee.amount.toString()),
  notes: props.studentFreeFee.notes || "",
});

// 💰 Format numbers with commas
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
  form.amount = parseFloat(cleanNumber(form.amount)) || 0;
  form.school_year = parseInt(form.school_year) || "";
}

</script>

<template>
  <Layout>
    <div class="container mx-auto px-4 py-4" dir="rtl">
      <!-- Header -->
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-lg md:text-2xl font-bold">دەستکاریکردنی قیستی خۆڕای خوێندکار</h2>
        <Link
          :href="route('student_free_fees.index', studentFreeFee.id)"
          class="bg-gray-600 text-white text-sm md:text-lg px-4 py-2 rounded-lg hover:bg-gray-700 transition"
        >
          ↩️
        </Link>
      </div>

      <!-- 📝 Edit Fee Form -->
      <form
        @submit.prevent="prepareSubmit(); form.put(route('student_free_fees.update', studentFreeFee.id))"
        class="bg-white shadow rounded-lg p-6"
      >
        <!-- Row 1: Student + School Year -->
        <div class="mb-4 flex flex-col md:flex-row gap-4">
          <div class="flex-1">
            <label class="block text-sm font-medium text-gray-700 mb-1">خوێندکار <span class="text-red-500">*</span></label>
<input
  type="text"
  :value="students.find(s => s.id === form.student_id)?.name || ''"
  class="border-2 border-gray-400 rounded-lg w-full p-2 bg-gray-100 cursor-not-allowed"
  readonly
/>

            <div v-if="form.errors.student_id" class="text-red-500 text-sm mt-1">
              {{ form.errors.student_id }}
            </div>
          </div>

          <div class="flex-1">
            <label class="block text-sm font-medium text-gray-700 mb-1">پسووڵەی قۆناغی خوێندن <span class="text-red-500">*</span></label>
            <select v-model="form.school_year" class="border-2 border-gray-400 rounded-lg w-full p-2" required>
              <option value="">-- هەڵبژێرە --</option>
              <option v-for="i in 5" :key="i" :value="i">قۆناغی {{ i }}</option>
            </select>
            <div v-if="form.errors.school_year" class="text-red-500 text-sm mt-1">
              {{ form.errors.school_year }}
            </div>
          </div>
        </div>

        <!-- Row 2: Education Year + Amount -->
        <div class="mb-4 flex flex-col md:flex-row gap-4">
          <div class="flex-1">
            <label class="block text-sm font-medium text-gray-700 mb-1">ساڵی خوێندن <span class="text-red-500">*</span></label>
            <select v-model="form.education_year" class="border-2 border-gray-400 rounded-lg w-full p-2" required>
              <option v-for="year in educationYears" :key="year" :value="year">
                {{ year }}
              </option>
            </select>
            <div v-if="form.errors.education_year" class="text-red-500 text-sm mt-1">
              {{ form.errors.education_year }}
            </div>
          </div>

          <div class="flex-1">
            <label class="block text-sm font-medium text-gray-700 mb-1">بڕی گشتی <span class="text-red-500">*</span></label>
            <input
              type="text"
              v-model="form.amount"
              @input="handleAmountInput"
              class="border-2 border-gray-400 rounded-lg w-full p-2"
              required
            />
            <div v-if="form.errors.amount" class="text-red-500 text-sm mt-1">
              {{ form.errors.amount }}
            </div>
          </div>
        </div>

        <!-- Row 3: Reason -->
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">هۆکار <span class="text-red-500">*</span></label>
          <input
            type="text"
            v-model="form.reason"
            placeholder="هۆکاری بنووسە"
            class="border-2 border-gray-400 rounded-lg w-full p-2"
            required
          />
          <div v-if="form.errors.reason" class="text-red-500 text-sm mt-1">
            {{ form.errors.reason }}
          </div>
        </div>

        <!-- Row 4: Notes -->
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">تێبینی</label>
          <textarea
            v-model="form.notes"
            placeholder="تێبینی "
            rows="3"
            class="border-2 border-gray-400 rounded-lg w-full p-2"
          ></textarea>
          <div v-if="form.errors.notes" class="text-red-500 text-sm mt-1">
            {{ form.errors.notes }}
          </div>
        </div>

        <!-- Submit Buttons -->
        <div class="flex justify-center gap-4">
          <button
            type="submit"
            :disabled="form.processing"
            class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {{ form.processing ? 'چاوەڕێ کە...' : '💾 نوێکردنەوە' }}
          </button>
        </div>
      </form>
    </div>
  </Layout>
</template>
