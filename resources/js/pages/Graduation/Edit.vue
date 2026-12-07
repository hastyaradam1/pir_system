<script setup>
import { ref, onMounted } from "vue";
import { useForm, usePage,Link } from "@inertiajs/vue3";
import Layout from "@/layouts/AppLayout.vue";
import { toast } from "vue3-toastify";
import "vue3-toastify/dist/index.css";

const page = usePage();

const props = defineProps({
  graduation: Object,
})


onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success);
  if (page.props.flash?.errors) toast.error(page.props.flash.errors);
});

const form = useForm({
  serial_number: props.graduation.serial_number || "",
  name: props.graduation.name || "",
  department: props.graduation.department || "",
  zh_tomar: props.graduation.zh_tomar || "",
  graduation_year: props.graduation.graduation_year || "",
  average_score: props.graduation.average_score || "",
  study_loans: Number(props.graduation.study_loans).toLocaleString() || 0,
});

// Loan formatting helpers
function formatNumberWithCommas(value) {
  if (value === null || value === undefined) return "";
  return value.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
}
function cleanNumber(value) {
  return value ? value.toString().replace(/,/g, "") : "";
}

// Watch input formatting
onMounted(() => {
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

// Submit Graduation Update
const submit = () => {
  form.study_loans = cleanNumber(form.study_loans);
  form.put(route("student_graduations.update", page.props.graduation.id), {
    onError: () => {
      toast.error("❌ هەڵە ڕوویدا");
    },
  });
};

const errors = page.props.errors;
</script>

<template>
  <Layout>
    <div class="container mx-auto px-4 py-8" dir="rtl">
      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <h2 class="text-lg md:text-xl lg:text-2xl font-bold">
          دەستکاری خوێندکارە کۆتایی هاتووەکان
        </h2>
        <Link
          :href="route('student_graduations.index')"
          class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition text-sm md:text-base lg:text-lg"
        >
          ↩️ 
        </Link>
      </div>

      <!-- Edit Form -->
      <form @submit.prevent="submit" class="bg-white shadow rounded-lg p-6 max-w-6xl mx-auto text-sm md:text-base lg:text-lg">
        <div class="space-y-4">

          <!-- Row 1 -->
          <div class="flex flex-col md:flex-row gap-4">
            <div class="w-full md:w-1/2">
              <label for="serial_number" class="block font-medium mt-4 mb-1"># سڕیاڵ</label>
              <input v-model="form.serial_number" type="number" id="serial_number" class="border rounded w-full px-3 py-2" required min="1" />
              <span class="text-red-500 text-sm">{{ errors.serial_number }}</span>
            </div>
            <div class="w-full md:w-1/2">
              <label for="name" class="block font-medium mt-4 mb-1">ناو</label>
              <input v-model="form.name" type="text" id="name" class="border rounded w-full px-3 py-2" required />
              <span class="text-red-500 text-sm">{{ errors.name }}</span>
            </div>
          </div>

          <!-- Row 2 -->
          <div class="flex flex-col md:flex-row gap-4">
            <div class="w-full md:w-1/2">
              <label for="department" class="block font-medium mt-4 mb-1">بەش</label>
              <select v-model="form.department" id="department" class="border rounded w-full px-3 py-2" required>
                <option value="" disabled>هەڵبژاردنی بەش</option>
                <option value="network">Network</option>
                <option value="programming">Programming</option>
                <option value="web">Web</option>
              </select>
              <span class="text-red-500 text-sm">{{ errors.department }}</span>
            </div>
            <div class="w-full md:w-1/2">
              <label for="zh_tomar" class="block font-medium mt-4 mb-1">ژمارەی تۆمار</label>
              <input v-model="form.zh_tomar" type="text" id="zh_tomar" class="border rounded w-full px-3 py-2" required />
              <span class="text-red-500 text-sm">{{ errors.zh_tomar }}</span>
            </div>
          </div>

          <!-- Row 3 -->
          <div class="flex flex-col md:flex-row gap-4">
            <div class="w-full md:w-1/2">
              <label for="graduation_year" class="block font-medium mt-4 mb-1">ساڵی کۆتایی هاتن</label>
              <select v-model="form.graduation_year" id="graduation_year" class="border rounded w-full px-3 py-2" required>
                <option v-for="year in Array.from({ length: 13 }, (_, i) => new Date().getFullYear() - i)" :key="year" :value="year">
                  {{ year }}
                </option>
              </select>
              <span class="text-red-500 text-sm">{{ errors.graduation_year }}</span>
            </div>
            <div class="w-full md:w-1/2">
              <label for="average_score" class="block font-medium mt-4 mb-1">تێکڕای نمرە</label>
              <input v-model="form.average_score" type="number" step="0.01" min="0" max="100" id="average_score" class="border rounded w-full px-3 py-2" required />
              <span class="text-red-500 text-sm">{{ errors.average_score }}</span>
            </div>
          </div>

          <!-- Row 4 -->
          <div class="flex flex-col md:flex-row gap-4">
            <div class="w-full md:w-1/2">
              <label for="study_loans" class="block font-medium mt-4 mb-1">قەرزی خوێندکار</label>
              <input v-model="form.study_loans" type="text" id="study_loans" class="border rounded w-full px-3 py-2" required />
              <span class="text-red-500 text-sm">{{ errors.study_loans }}</span>
            </div>
            <div class="w-full md:w-1/2 flex items-end justify-end">
              <button type="submit" :disabled="form.processing" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition w-full md:w-auto">
                <span v-if="form.processing">⏳ چاوەڕوانبە...</span>
                <span v-else>🔄 نوێکردنەوە</span>
              </button>
            </div>
          </div>

        </div>
      </form>
    </div>
  </Layout>
</template>
