<script setup>
import { ref, onMounted } from "vue";
import { Link, useForm, usePage } from "@inertiajs/vue3";
import Layout from "@/layouts/AppLayout.vue";
import { toast } from "vue3-toastify";
import "vue3-toastify/dist/index.css";

const page = usePage();

// --- Graduation Form ---
const form = useForm({
  serial_number: "",
  name: "",
  department: "",
  zh_tomar: "",
  graduation_year: "",
  average_score: "",
  study_loans: "0",
});

// --- Import Form ---
const importForm = useForm({ file: null });
const fileInput = ref(null);

// Loan formatting helpers
function formatNumberWithCommas(value) {
  if (value === null || value === undefined) return "";
  return value.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}
function cleanNumber(value) {
  return value ? value.toString().replace(/,/g, "") : "";
}

// Handle flash messages and input formatting
onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success);
  if (page.props.flash?.errors) toast.error(page.props.flash.errors);

  const input = document.getElementById("study_loans");
  if (input) {
    input.value = formatNumberWithCommas(cleanNumber(input.value));

    input.addEventListener("input", function () {
      let clean = cleanNumber(this.value);
      if (!/^\d*\.?\d*$/.test(clean)) clean = clean.replace(/[^\d.]/g, "");
      this.value = formatNumberWithCommas(clean);
      form.study_loans = clean;
    });
  }
});

// Submit Graduation
const submit = () => {
  form.study_loans = cleanNumber(form.study_loans);
  form.post(route("student_graduations.store"), {
    onSuccess: () => {
      form.reset();
    },
    onError: () => {
      toast.error("❌ هەڵەیەک ڕوویدا");
    },
  });
};

// Submit Import
const submitImport = () => {
  if (!importForm.file) return toast.error("تکایە فایلی ئێکزڵ هەڵبژێرە!");
  const data = new FormData();
  data.append("file", importForm.file);

  importForm.post(route("student_graduation.import"), {
    data,
    onStart: () => (importForm.processing = true),
    onFinish: () => (importForm.processing = false),
    onSuccess: () => {
      toast.success("📥 خوێندکارە دەرچوەکان بە سەرکەوتووی زیادکرا!");
      importForm.file = null;
      if (fileInput.value) fileInput.value.value = null;
    },
    onError: () => toast.error("❌ هەڵەیەک ڕوویدا"),
  });
};

// Validation errors
const errors = page.props.errors;
</script>

<template>
  <Layout>
    <div class="container mx-auto px-4 py-8" dir="rtl">
      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <h2 class="text-lg md:text-xl lg:text-2xl font-bold">
          زیادکردنی خوێندکارە کۆتایی هاتووەکان
        </h2>
        <div class="flex items-center gap-2">
          <a
            :href="route('student_graduation.import.template')"
            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition text-sm md:text-base flex items-center gap-1 shadow-sm"
          >
            📥نموونە
          </a>
          <Link
            :href="route('student_graduations.index')"
            class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition text-sm md:text-base lg:text-lg"
          >
            ↩️
          </Link>
        </div>
      </div>

      <!-- Import Form (Admin only) -->
      <div v-if="page.props.auth.user?.role === 'Admin' || page.props.auth.user?.role === 'SuperAdmin'">
        <form @submit.prevent="submitImport" class="max-w-md m-4 p-6 bg-white rounded shadow-md">
          <div class="flex items-center justify-between mb-2">
            <label class="font-semibold text-gray-700 text-sm">فایلی ئێکزڵەکە هەڵبژێرە</label>
          </div>
          <input
            type="file"
            ref="fileInput"
            @change="importForm.file = $event.target.files[0]"
            accept=".xlsx,.xls"
            class="block w-full text-sm text-gray-600
                   file:mr-4 file:py-2 file:px-4
                   file:rounded file:border-0
                   file:text-sm file:font-semibold
                   file:bg-blue-100 file:text-blue-700
                   hover:file:bg-blue-200 mb-4"
            required
          />
          <button
            type="submit"
            :disabled="importForm.processing"
            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded flex items-center justify-center gap-2"
          >
            <span v-if="!importForm.processing">تۆمارکردن</span>
            <span v-else class="flex items-center gap-2">
              <svg
                class="animate-spin h-5 w-5 text-white"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
              >
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
              </svg>
              <span>چاککردن...</span>
            </span>
          </button>
        </form>
      </div>


      <!-- Create Form -->
      <form
        @submit.prevent="submit"
        class="bg-white shadow rounded-lg p-6 max-w-6xl mx-auto text-sm md:text-base lg:text-lg"
        id="grad-form"
      >
        <div class="space-y-4">
          <!-- Row 1 -->
          <div class="flex flex-col md:flex-row gap-4">
            <div class="w-full mx-2 md:w-1/2">
              <label for="serial_number" class="block font-medium mt-4 mb-1"
                ># سڕیاڵ</label
              >
              <input
                v-model="form.serial_number"
                type="number"
                id="serial_number"
                class="border-2  rounded w-full px-3 py-2"
                required
                min="1"
              />
            </div>
            <div class="w-full mx-2 md:w-1/2">
              <label for="name" class="block font-medium mt-4 mb-1">ناو</label>
              <input
                v-model="form.name"
                type="text"
                id="name"
                class="border-2 rounded w-full px-3 py-2"
                required
              />
            </div>
          </div>

          <!-- Row 2 -->
          <div class="flex flex-col md:flex-row gap-4">
            <div class="w-full mx-2 md:w-1/2">
              <label for="department" class="block font-medium mt-4 mb-1"
                >بەش</label
              >
              <select
                v-model="form.department"
                id="department"
                class="border-2 rounded w-full px-3 py-2"
                required
              >
                <option disabled value="">هەڵبژاردنی بەش</option>
                <option value="network">Network</option>
                <option value="programming">Programming</option>
                <option value="web">Web</option>
              </select>
            </div>
            <div class="w-full mx-2 md:w-1/2">
              <label for="zh_tomar" class="block font-medium mt-4 mb-1"
                >ژمارەی تۆمار</label
              >
              <input
                v-model="form.zh_tomar"
                type="text"
                id="zh_tomar"
                class="border-2 rounded w-full px-3 py-2"
                required
              />
            </div>
          </div>

          <!-- Row 3 -->
          <div class="flex flex-col md:flex-row gap-4">
            <div class="w-full mx-2 md:w-1/2">
              <label for="graduation_year" class="block font-medium mt-4 mb-1"
                >ساڵی کۆتایی هاتن</label
              >
              <select
                v-model="form.graduation_year"
                id="graduation_year"
                class="border-2 rounded w-full px-3 py-2"
                required
              >
                <option value="">هەموو ساڵەکان</option>
                <option
                  v-for="year in Array.from({ length: 12 }, (_, i) => new Date().getFullYear() - i)"
                  :key="year"
                  :value="year"
                >
                  {{ year }}
                </option>
              </select>
            </div>

            <div class="w-full mx-2 md:w-1/2">
              <label for="average_score" class="block font-medium mt-4 mb-1"
                >تێکڕای نمرە</label
              >
              <input
                v-model="form.average_score"
                type="number"
                step="0.01"
                min="0"
                max="100"
                id="average_score"
                class="border-2 rounded w-full px-3 py-2"
                required
              />
            </div>
          </div>

          <!-- Row 4 -->
          <div class="flex flex-col md:flex-row gap-4">
            <div class="w-full mx-2 md:w-1/2">
              <label for="study_loans" class="block font-medium mt-4 mb-1"
                >قەرزی خوێندکار</label
              >
              <input
                v-model="form.study_loans"
                type="text"
                id="study_loans"
                class="border-2 rounded w-full px-3 py-2"
                required
              />
            </div>

            <!-- Save Button -->
            <div class="w-full md:w-1/2 mx-2 flex items-end justify-end">
              <button
                type="submit"
                :disabled="form.processing"
                class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition w-full md:w-auto flex items-center justify-center"
              >
                <!-- Spinner -->
                <svg
                  v-if="form.processing"
                  class="animate-spin h-5 w-5 text-white mr-2"
                  xmlns="http://www.w3.org/2000/svg"
                  fill="none"
                  viewBox="0 0 24 24"
                >
                  <circle
                    class="opacity-25"
                    cx="12"
                    cy="12"
                    r="10"
                    stroke="currentColor"
                    stroke-width="4"
                  ></circle>
                  <path
                    class="opacity-75"
                    fill="currentColor"
                    d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                  ></path>
                </svg>
                <span v-if="form.processing">چاوەڕوانبە...</span>
                <span v-else>💾 هەڵگرتن</span>
              </button>
            </div>
          </div>
        </div>
      </form>
    </div>
  </Layout>
</template>
