<script setup>
import { ref } from "vue";
import { useForm, router, usePage, Link } from "@inertiajs/vue3";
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
  classes: Array,
  students: Array,
  filters: Object,
  educationYears: Array,
});

const search = ref(props.filters?.search || "");
const classId = ref(props.filters?.class_id || "");

const defaultEducationYear = props.educationYears.length
  ? props.educationYears[props.educationYears.length - 1]
  : '';

// 📝 Fee form - INCLUDES ALL REQUIRED FIELDS
const form = useForm({
  student_id: "",
  class_id: "",
  school_year: "",
  reason: "", // ✅ REQUIRED FIELD - WAS MISSING
  amount: "0",
  education_year: defaultEducationYear,
  notes: "", // ✅ OPTIONAL BUT INCLUDE IT
});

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
  // ✅ Convert to proper data types
  form.amount = parseFloat(cleanNumber(form.amount)) || 0;
  form.school_year = parseInt(form.school_year) || "";
}

function handleStudentChange(e) {
  const option = e.target.options[e.target.selectedIndex];
  form.class_id = option.getAttribute("data-class") || "";
}

function submitSearch() {
  router.get(route("student_free_fees.create"), {
    search: search.value,
    class_id: classId.value,
  }, {
    preserveState: true,
    preserveScroll: true,
  });
}

function resetFilters() {
  search.value = "";
  classId.value = "";
}

</script>

<template>
  <Layout>
    <div class="container mx-auto px-4 py-4" dir="rtl">
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-lg md:text-2xl font-bold">زیادکردنی قیستی خۆڕای خوێندکار</h2>
        <Link
          :href="route('student_free_fees.index')"
          class="bg-gray-600 text-white text-sm md:text-lg px-4 py-2 rounded-lg hover:bg-gray-700 transition"
        >
          ↩️
        </Link>
      </div>

      <h3 class="mb-2">دۆزینەوەی خوێندکار:</h3>
      <form @submit.prevent="submitSearch" class="mb-6 flex flex-wrap gap-4 items-center" dir="rtl">
        <input
          type="text"
          v-model="search"
          placeholder="ناوی خوێندکار"
          class="border-2 border-gray-400 rounded mx-2 p-2 w-48 sm:w-64"
        />
        <select v-model="classId" class="border-2 border-gray-400 rounded p-2 mx-2 w-40 sm:w-48">
          <option value="">هەڵبژاردنی قۆناغ</option>
          <option v-for="cls in classes" :key="cls.id" :value="cls.id" :hidden="cls.id === 10">
            {{ cls.class_name }}
          </option>
        </select>
        <button
          type="submit"
          class="bg-blue-600 text-white mr-2 px-4 py-2 rounded hover:bg-blue-700 transition"
        >
          گەڕان
        </button>
        <Link :href="route('student_free_fees.create')" preserve-state preserve-scroll @click="resetFilters"
             class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700 transition">
          ڕێکخستنەوە
        </Link>
      </form>

      <!-- 📝 Create Fee Form -->
      <form
        @submit.prevent="prepareSubmit(); form.post(route('student_free_fees.store'))"
        class="bg-white shadow rounded-lg p-6"
      >
        <!-- Row 1: Student + School Year -->
        <div class="mb-4 flex flex-col md:flex-row gap-4">
          <div class="flex-1">
            <label class="block text-sm font-medium text-gray-700 mb-1">خوێندکار <span class="text-red-500">*</span></label>
            <select
              v-model="form.student_id"
              @change="handleStudentChange"
              class="border-2 border-gray-400 rounded-lg w-full p-2"
              required
            >
              <option value="">-- هەڵبژێرە --</option>
              <option
                v-for="student in students"
                :key="student.id"
                :value="student.id"
                :data-class="student.class?.id || ''"
              >
                {{ student.name }} - {{ student.class?.class_name ?? 'بێ قۆناغ' }}
              </option>
            </select>
            <div v-if="form.errors.student_id" class="text-red-500 text-sm mt-1">
              {{ form.errors.student_id }}
            </div>
          </div>

          <input type="hidden" v-model="form.class_id" />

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

        <!-- Row 3: Reason (REQUIRED) -->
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

        <!-- Row 4: Notes (OPTIONAL) -->
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-1">تێبینی</label>
          <textarea
            v-model="form.notes"
            placeholder="تێبینی"
            rows="3"
            class="border-2 border-gray-400 rounded-lg w-full p-2"
          ></textarea>
          <div v-if="form.errors.notes" class="text-red-500 text-sm mt-1">
            {{ form.errors.notes }}
          </div>
        </div>

        <!-- Submit -->
        <div class="flex justify-center">
          <button
            type="submit"
            :disabled="form.processing"
            class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed"
          >
            {{ form.processing ? 'چاوەڕێ کە...' : '💾 هەڵگرتن' }}
          </button>
        </div>
      </form>
    </div>
  </Layout>
</template>
