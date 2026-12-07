<script setup>
import { ref, computed, watch } from "vue";
import { usePage, useForm, Link } from "@inertiajs/vue3";
import { toast } from "vue3-toastify";
import "vue3-toastify/dist/index.css";
import Layout from '@/layouts/AppLayout.vue';

const props = defineProps({
  quiz: Object,
  teacher: Object,
  subject: Object,
  grade: Object,
  students: Array,
  groups: Array,
  student_marks: Array,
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

// Initialize form with existing quiz data
const form = useForm({
  quiz_date: props.quiz.quiz_date,
  quiz_title: props.quiz.quiz_title,
  season: props.quiz.season,
  quiz_mark: props.quiz.quiz_mark,
  group: '', // Will be set from selectedGroups
  student_marks: props.students.map(s => {
    const existingMark = props.student_marks.find(sm => sm.student_id === s.id);
    return {
      student_id: s.id,
      student_name: s.name,
      mark: existingMark ? existingMark.mark : '',
      mark_id: existingMark ? existingMark.id : null,
    };
  }),
  teacher_id: props.teacher.id,
  subject_id: props.subject.id,
  grade_id: props.grade.id,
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

const showModal = ref(false);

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

function confirmSubmit() {
  // Filter out students with empty marks
  form.student_marks = form.student_marks.filter(sm => sm.mark !== '' && sm.mark !== null);
  
  // Update group field from selected groups
  form.group = selectedGroups.value.sort().join(',');

  form.put(route('teacher.subject.quizzes.update', { quiz: props.quiz.id, subject: props.subject.id }), {
    preserveScroll: true,
    onSuccess: () => {
      showModal.value = false;
    },
    onError: (errors) => {
      showModal.value = false;
      Object.values(errors).forEach(err => toast.error(err));
    }
  });
}

// Group filter - Initialize with existing quiz groups
const selectedGroups = ref([]);

// Parse existing quiz group and set selected groups
if (props.quiz.group) {
  selectedGroups.value = props.quiz.group.split(',').map(g => g.trim());
} else if (props.groups.length > 0) {
  // Fallback: select all groups if quiz has no group set
  selectedGroups.value = [...props.groups];
}

const filteredStudents = computed(() => {
  if (selectedGroups.value.length === 0) return [];
  return form.student_marks.filter(sm => {
    const student = props.students.find(s => s.id === sm.student_id);
    return selectedGroups.value.includes(student?.group);
  });
});
</script>

<template>
  <!-- Your existing template remains the same -->
  <Layout>
    <div class="md:p-4 bg-gray-50 min-h-screen" dir="rtl">
      <!-- Header -->
      <div class="mx-auto">
        <div class="flex items-center justify-between mb-6">
          <h1 class="text-xl md:text-2xl font-bold text-gray-800">✏️ دەستکاریکردنی کویز</h1>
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

        <!-- Section 2: Date and Group Filters -->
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
              <span class="font-semibold text-gray-700 text-md md:text-base">گرووپ هەڵبژێرە:</span>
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
          <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full text-right text-gray-600">
              <thead class="text-sm md:text-base text-white uppercase bg-gray-700">
                <tr>
                  <th class="px-1 py-3 text-center w-5">#</th>
                  <th class="px-4 py-3">قوتابی</th>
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
                  <td class="px-6 py-4 font-semibold text-gray-800">{{ student.student_name }}</td>
                  <td class="px-2 py-4 text-right">
                    {{props.students.find(s => s.id === student.student_id)?.group}}
                  </td>
                  <td class="px-2 py-4 text-center">
                    <input ref="markInputs" type="number" min="0" :max="form.quiz_mark" step="1" v-model="student.mark"
                      @wheel.prevent
                      class="w-15 md:w-24 mx-auto border-2 text-black border-gray-600 p-2 rounded-md text-center focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                      placeholder="-" />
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
            class="w-full sm:w-auto bg-blue-600 text-white px-10 py-3 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-300 transition-all duration-300 shadow-md hover:shadow-lg font-bold text-lg disabled:bg-blue-400 disabled:cursor-not-allowed"
            :disabled="form.processing">
            <span v-if="form.processing">چاوەڕوان بە...</span>
            <span v-else>💾 نوێکردنەوەی کویز</span>
          </button>
        </div>
      </form>

      <!-- Confirmation Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center  bg-opacity-60 p-4"
        @click.self="showModal = false">
        <div
          class="bg-blue-100 p-6 sm:p-8 rounded-xl max-w-md w-full shadow-2xl text-center transform transition-all duration-300"
          :class="{ 'scale-100': showModal, 'scale-95': !showModal }">
          <h3 class="text-xl sm:text-2xl font-bold text-gray-800 mb-4">دڵنیای لە نوێکردنەوە؟</h3>
          <p class="text-gray-600 mb-6">{{ marksEnteredCount }} نمرە نوێدەکرێتەوە</p>
          <div class="flex flex-col sm:flex-row justify-center gap-4">
            <button @click="showModal = false"
              class="w-full sm:w-auto bg-gray-200 text-gray-800 px-8 py-2.5 rounded-lg hover:bg-gray-300 font-semibold transition-colors">
              پەشیمان بوونەوە
            </button>
            <button @click="confirmSubmit"
              class="w-full sm:w-auto bg-blue-600 text-white px-8 py-2.5 rounded-lg hover:bg-blue-700 font-semibold transition-colors disabled:bg-blue-400"
              :disabled="form.processing">
              بەڵێ، نوێی بکەرەوە
            </button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
