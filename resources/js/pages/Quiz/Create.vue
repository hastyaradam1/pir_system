<script setup>
import { ref, computed, watch } from "vue";
import { usePage, useForm, Link } from "@inertiajs/vue3";
import { toast } from "vue3-toastify";
import "vue3-toastify/dist/index.css";
import Layout from '@/layouts/AppLayout.vue';

const props = defineProps({
  teacher: Object,
  subject: Object,
  grade: Object,
  students: Array,
  groups: Array,
  season: String,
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

const markInputs = ref([]);
const selectedRow = ref(null);

function focusInput(index) {
  selectedRow.value = index;
  const input = markInputs.value[index];
  if (input) {
    input.focus();
    input.select();
  }
}

const form = useForm({
  quiz_date: new Date().toISOString().slice(0, 10),
  student_marks: props.students.map(s => ({
    student_id: s.id,
    student_name: s.name,
    mark: '',
  })),
  quiz_title: '',
  quiz_mark: '',
  season: props.season,
  teacher_id: props.teacher.id,
  subject_id: props.subject.id,
  grade_id: props.grade.id,
  group: '', 
});

const formattedDate = ref("");
function updateFormattedDate() {
  const date = new Date(form.quiz_date);
  if (!isNaN(date.getTime())) {
    const day = ("0" + date.getDate()).slice(-2);
    const month = ("0" + (date.getMonth() + 1)).slice(-2);
    const year = date.getFullYear();
    formattedDate.value = `${day} / مانگی ${month} / ساڵی ${year}`;
  } else {
    formattedDate.value = "بەروار نادروستە";
  }
}
watch(() => form.quiz_date, updateFormattedDate, { immediate: true });

// Modal control
const showModal = ref(false);

// Count of marks entered
const marksEnteredCount = computed(() =>
  form.student_marks.filter(sm => sm.mark !== '' && sm.mark !== null).length
);

function triggerSubmit() {
  if (!form.quiz_date) {
    toast.error("تکایە بەرواری تاقیکردنەوە هەڵبژێرە!");
    return;
  }
  if (!form.quiz_title.trim()) {
    toast.error("تکایە ناونیشانی کویز بنووسە!");
    return;
  }
  if (!form.quiz_mark || isNaN(form.quiz_mark) || form.quiz_mark <= 0) {
    toast.error("تکایە نمرەی گشتییەک بنووسە!");
    return;
  }
  if (!form.season) {
    toast.error("تکایە وەرزێک هەڵبژێرە!");
    return;
  }
  if (selectedGroups.value.length === 0) {
    toast.error("تکایە بەلایەنیکەمەوە گرووپێک هەڵبژێرە!");
    return;
  }
  if (marksEnteredCount.value === 0) {
    toast.warning("هیچ نمرەیەک داخڵ نەکراوە!");
    return;
  }
  showModal.value = true;
}

// Confirm submit
function confirmSubmit() {
  // Filter out students with empty marks
  form.student_marks = form.student_marks.filter(sm => sm.mark !== '' && sm.mark !== null);
  
  // Store selected groups as comma-separated string (A,B or A or B)
  form.group = selectedGroups.value.sort().join(',');

  form.post(route('teacher.subject.quizzes.store', { subject: props.subject.id }), {
    onSuccess: () => {
      showModal.value = false;
      form.reset();
      selectedGroups.value = []; // Reset selected groups
    },
    onError: (errors) => {
      showModal.value = false;
      Object.values(errors).forEach(err => toast.error(err));
    }
  });
}

// Group filter & name sort
const selectedGroups = ref([]);
const nameSortOrder = ref('asc'); // null | 'asc' | 'desc'

const toggleNameSort = () => {
  if (nameSortOrder.value === null) {
    nameSortOrder.value = 'asc';
  } else if (nameSortOrder.value === 'asc') {
    nameSortOrder.value = 'desc';
  } else {
    nameSortOrder.value = null;
  }
};

const filteredStudents = computed(() => {
  if (selectedGroups.value.length === 0) return [];
  let list = form.student_marks.filter(sm => {
    const student = props.students.find(s => s.id === sm.student_id);
    return selectedGroups.value.includes(student?.group);
  });
  if (nameSortOrder.value) {
    const direction = nameSortOrder.value === 'asc' ? 1 : -1;
    list = [...list].sort((a, b) =>
      String(a.student_name || '').localeCompare(String(b.student_name || ''), ['ckb', 'ar', 'en'], {
        sensitivity: 'base',
      }) * direction
    );
  }
  return list;
});
</script>

<template>
  <Layout>
    <div class=" md:p-4 bg-gray-50 min-h-screen" dir="rtl">
      <!-- Header -->
      <div class=" mx-auto">
        <div class="flex items-center justify-between mb-6">
          <h1 class="text-xl md:text-3xl font-bold text-gray-800">📝 دروستکردنی کویزی نوێ</h1>
          <Link :href="route('teacher.subject.quizzes', { subject: props.subject.id })"
            class="bg-gray-800 text-white text-xs md:text-base uppercase py-2 px-4 flex items-center rounded-lg shadow-sm hover:bg-gray-700 transition">
          ↩️
          </Link>
        </div>
      </div>

      <form @submit.prevent="triggerSubmit"
        class="bg-white p-6 sm:p-8 rounded-2xl shadow-lg space-y-8 max-w-6xl mx-auto">

        <!-- Section 1: Teacher, Subject, Grade Info -->
        <fieldset class="border-b border-gray-200 pb-8">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
              <label class="block text-sm font-medium text-gray-600 mb-2">مامۆستا</label>
              <p class="w-full bg-gray-50 p-3 rounded-lg border border-gray-200 text-gray-800 font-medium">{{
                props.teacher.user.name }}</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-600 mb-2">وانە</label>
              <p class="w-full bg-gray-50 p-3 rounded-lg border border-gray-200 text-gray-800 font-medium">{{
                props.subject.name }}</p>
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-600 mb-2">پۆل</label>
              <p class="w-full bg-gray-50 p-3 rounded-lg border border-gray-200 text-gray-800 font-medium">{{
                props.grade.class_name }}</p>
            </div>
          </div>
        </fieldset>

        <fieldset>
          <div class="flex flex-col lg:flex-row md:items-center md:justify-between gap-8">
            <!-- Quiz Date Input -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
              <label class="font-semibold text-gray-700 whitespace-nowrap">📅 بەرواری کویز:</label>
              <input type="date" v-model="form.quiz_date"
                class="w-full sm:w-auto border-2 border-gray-300 p-2.5 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" />
              <div v-if="formattedDate"
                class="text-gray-800 bg-blue-100 px-4 py-2 flex justify-center rounded-lg text-center">
                {{ formattedDate }}
              </div>
            </div>

            <!-- Group Filter Checkboxes -->
            <div v-if="props.groups.length > 0" class="flex flex-col sm:flex-row sm:items-center gap-4 flex-wrap">
              <span class="font-semibold text-gray-700 text-md md:text-base"> گرووپ هەڵبژێرە:</span>
              <div class="flex items-center gap-x-4 gap-y-2 flex-wrap">
                <label v-for="group in props.groups" :key="group"
                  class="flex items-center gap-2 cursor-pointer p-2 rounded-lg hover:bg-gray-100 transition-colors">
                  <input type="checkbox" :value="group" v-model="selectedGroups"
                    class="w-6 h-6 rounded text-blue-600 focus:ring-2 focus:ring-offset-1 focus:ring-blue-500" />
                  <span class="text-gray-800">{{ group }}</span>
                </label>
              </div>
            </div>
          </div>
        </fieldset>
        <fieldset class="border-t border-gray-200 pt-4">
          <div class="flex flex-col gap-4 md:flex-row md:items-center justify-between md:gap-6">
            <!-- Quiz Title -->
            <div class="flex flex-col gap-2 md:flex-row md:items-center">
              <label for="quiz_title" class="font-medium whitespace-nowrap">ناونیشانی کویز:</label>
              <input type="text" v-model="form.quiz_title" id="quiz_title" placeholder="ناونیشانی کویز بنووسە"
                class="w-full md:w-64 border-2 border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" />
            </div>

            <!-- Season (Radio buttons) -->
            <div class="flex flex-row items-center gap-4 md:gap-6">
              <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" v-model="form.season" id="season1" value="s1"
                  class="w-6 h-6 text-blue-600 focus:ring-2 focus:ring-offset-1 focus:ring-blue-500 cursor-pointer" />
                <span class="font-medium">وەرزی یەکەم</span>
              </label>

              <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" v-model="form.season" id="season2" value="s2"
                  class="w-6 h-6 text-blue-600 focus:ring-2 focus:ring-offset-1 focus:ring-blue-500 cursor-pointer" />
                <span class="font-medium">وەرزی دووەم</span>
              </label>
            </div>

            <!-- Quiz Mark -->
            <div class="flex flex-col gap-2 md:flex-row md:items-center ">
              <label for="quiz_mark" class="font-medium whitespace-nowrap">نمرەی گشتی:</label>
              <input type="number" v-model="form.quiz_mark" id="quiz_mark" min="1" max="10" placeholder="نمرە بنووسە"
                class="w-full md:w-40   text-center text-md md:text-lg border-2 border-gray-300 p-2 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" />
            </div>
          </div>
        </fieldset>


        <!-- Section 3: Students Table -->
        <div class="border-t border-gray-200 pt-2">
          <div class="flex items-center justify-between mb-3">
            <span class="text-sm text-gray-600 font-medium">
              ({{ filteredStudents.length }}) قوتابی
            </span>
            <button
              type="button"
              @click="toggleNameSort"
              class="border rounded-lg px-3 py-1.5 text-sm font-semibold transition flex items-center gap-1"
              :class="
                nameSortOrder
                  ? 'bg-blue-600 text-white border-blue-600 hover:bg-blue-700'
                  : 'bg-gray-100 text-gray-700 border-gray-300 hover:bg-gray-200'
              "
              title="ڕیزکردنی ناوی خوێندکاران"
            >
              <span v-if="nameSortOrder === 'asc'">🔤 A - Z ↑</span>
              <span v-else-if="nameSortOrder === 'desc'">🔤 Z - A ↓</span>
              <span v-else>🔤 A - Z</span>
            </button>
          </div>
          <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full text-right text-gray-600">
              <thead class="text-sm md:text-base text-white uppercase bg-gray-700">
                <tr>
                  <th class="px-1 py-3 text-center w-5">#</th>
                  <th class="px-6 py-3">قوتابی</th>
                  <th class="px-2 py-3 text-right">گروپ</th>
                  <th class="px-2 py-3 text-center">نمرەکان</th>
                </tr>
              </thead>
              <tbody class="divide-y text-xs md:text-base divide-gray-200">
                <tr v-for="(student, index) in filteredStudents" :key="student.student_id" @click="focusInput(index)"
                  :class="[
                    'hover:bg-blue-100 even:bg-gray-50 transition-colors cursor-pointer',
                    selectedRow === index ? 'bg-blue-100' : ''
                  ]">
                  <td class="px-1 py-3 font-mono text-center">{{ index + 1 }}</td>
                  <td class="px-2 py-4 font-semibold text-gray-800">{{ student.student_name }}</td>
                  <td class="px-2 py-4 text-right">
                    {{props.students.find(s => s.id === student.student_id)?.group}}
                  </td>
                  <td class="px-2 py-4 text-center">
                    <input ref="markInputs" type="number" min="0" max="10" v-model="student.mark" @wheel.prevent class="w-15 md:w-24 mx-auto border-2 text-black border-gray-600 p-2 rounded-md text-center 
      focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition" placeholder="-" />
                  </td>
                </tr>

                <tr v-if="filteredStudents.length === 0">
                  <td colspan="4" class="text-center py-8 text-gray-500">
                    هیچ قوتابییەک نەدۆزرایەوە. تکایە گرووپێک هەڵبژێرە.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Submit Button -->
        <div class="text-center pt-4">
          <button type="submit"
            class="w-full sm:w-auto bg-blue-600 text-white px-10 py-3 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-300 transition-all duration-300 shadow-md hover:shadow-lg font-bold text-lg disabled:bg-blue-400 disabled:cursor-not-allowed">
            💾 تۆمارکردنی نمرەکان
          </button>
        </div>
      </form>

      <!-- Confirmation Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-opacity-60 p-4"
        @click.self="showModal = false">
        <div
          class="bg-blue-100 rounded-lgp-6 sm:p-8 rounded-xl max-w-md w-full shadow-2xl text-center transform transition-all duration-300 scale-95"
          :class="{ 'scale-100': showModal }">
          <h3 class="text-xl sm:text-2xl font-bold text-gray-800 mb-4">دڵنیای لە تۆمارکردن؟</h3>
          <div class="flex flex-col sm:flex-row justify-center gap-4">
            <button @click="showModal = false"
              class="w-full sm:w-auto bg-gray-200 text-gray-800 px-8 py-2.5 rounded-lg hover:bg-gray-300 font-semibold transition-colors">
              پەشیمان بوونەوە
            </button>
            <button @click="confirmSubmit"
              class="w-full sm:w-auto bg-blue-600 text-white px-8 py-2.5 rounded-lg hover:bg-blue-700 font-semibold transition-colors disabled:bg-blue-400"
              :disabled="form.processing">
              بەڵێ، تۆماری بکە
            </button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
