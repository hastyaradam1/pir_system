<script setup>
import { ref } from "vue";
import { useForm, router, usePage ,Link } from "@inertiajs/vue3";
import Layout from "@/layouts/AppLayout.vue";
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
  classes: Array,
  students: Array,
  errors: Object,
  filters: Object,
  educationYears: Array,
});


// 🔎 Search filters
const search = ref(props.filters?.search || "");
const classId = ref(props.filters?.class_id || "");

// Assuming educationYears is passed as a prop
const defaultEducationYear = props.educationYears.length
  ? props.educationYears[props.educationYears.length - 3]
  : '';

// 📝 Fee form
const form = useForm({
  student_id: "",
  class_id: "",
  school_year: "",
  amount: "1000000",
  education_year: defaultEducationYear, // default = last year in array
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
  form.amount = cleanNumber(form.amount);
}

// 👤 Sync selected student → class_id
function handleStudentChange(e) {
  const option = e.target.options[e.target.selectedIndex];
  form.class_id = option.getAttribute("data-class") || "";
}

// 🔍 Search form submit
function submitSearch() {
  router.get(route("student_fees.create"), {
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
      <!-- Header -->
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-lg  md:text-2xl font-bold">زیادکردنی قیستی خوێندکار</h2>
        <Link
          :href="route('student_fees.index')"
          class="bg-gray-600 text-white text-sm  md:text-lg  px-4 py-2 rounded-lg hover:bg-gray-700 transition"
        >
          ↩️
      </Link>
      </div>

      <!-- 🔎 Search/filter form -->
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
        <Link :href="route('student_fees.create')" preserve-state preserve-scroll v-on:click="resetFilters"
             class="bg-gray-600 text-white  px-4 py-2 rounded hover:bg-gray-700 transition">
          ڕێکخستنەوە
        </Link>
      </form>

<!-- 📝 Create Fee Form -->
<form
  @submit.prevent="prepareSubmit(); form.post(route('student_fees.store'))"
  class="bg-white shadow rounded-lg p-6"
>
  <!-- Row 1: Student + School Year -->
  <div class="mb-4 flex flex-col md:flex-row gap-4">
    <!-- Student -->
    <div class="flex-1">
      <label class="block text-sm font-medium text-gray-700 mb-1">خوێندکار</label>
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
    </div>
  <input type="hidden" v-model="form.class_id" />
    <!-- School Year -->
    <div class="flex-1">
      <label class="block text-sm font-medium text-gray-700 mb-1">پسووڵەی قۆناغی خوێندن</label>
      <select v-model="form.school_year" class="border-2 border-gray-400 rounded-lg w-full p-2" required>
        <option value="">-- هەڵبژێرە --</option>
        <option v-for="i in 5" :key="i" :value="i">قۆناغی {{ i }}</option>
      </select>
    </div>
  </div>

  <!-- Row 2: Education Year + Amount -->
  <div class="mb-4 flex flex-col md:flex-row gap-4">
    <!-- Education Year -->
    <div class="flex-1">
      <label class="block text-sm font-medium text-gray-700 mb-1">ساڵی خوێندن</label>
      <select v-model="form.education_year" class="border-2 border-gray-400 rounded-lg w-full p-2" required>
        <option v-for="year in educationYears" :key="year" :value="year">
          {{ year }}
        </option>
      </select>
    </div>

    <!-- Amount -->
    <div class="flex-1">
      <label class="block text-sm font-medium text-gray-700 mb-1">بڕی گشتی</label>
      <input
        type="text"
        v-model="form.amount"
        @input="handleAmountInput"
        class="border-2 border-gray-400 rounded-lg w-full p-2"
        required
      />
    </div>
  </div>

  <!-- Submit -->
  <div class="flex justify-center">
    <button
      type="submit"
      class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition"
    >
      💾 هەڵگرتن
    </button>
  </div>
</form>

    </div>
  </Layout>
</template>
