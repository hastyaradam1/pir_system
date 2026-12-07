<script setup>
import { ref, watch } from 'vue';
import Layout from '@/layouts/AppLayout.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { toast } from "vue3-toastify";
import "vue3-toastify/dist/index.css";

const props = defineProps({
  quizzes: Array,
  subject_id: Number,
  subject: String,
  class_name: String,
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

const pages = usePage();
const selectedQuiz = ref(null);

// Modal states
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const showDeleteQuizModal = ref(false);
const currentMark = ref(null);
const currentQuiz = ref(null);
const editFormData = ref({
  mark: 0,
  student_name: '',
  student_group: ''
});

function selectQuiz(quiz) {
  selectedQuiz.value = quiz;
}

// Quiz delete modal functions
function openDeleteQuizModal(quiz) {
  currentQuiz.value = quiz;
  showDeleteQuizModal.value = true;
}

function closeDeleteQuizModal() {
  showDeleteQuizModal.value = false;
  currentQuiz.value = null;
}

function confirmDeleteQuiz() {
  if (currentQuiz.value) {
    router.delete(
      route('teacher.subject.quizzes.destroy', {
        quiz: currentQuiz.value.id,
      }),
      {
        preserveScroll: true,
        onSuccess: () => {
          closeDeleteQuizModal();
          selectedQuiz.value = null;
        }
      }
    );
  }
}

// Edit modal functions
function openEditModal(student) {
  currentMark.value = student;
  editFormData.value = {
    mark: student.mark,
    student_name: student.student_name,
    student_group: student.student_group
  };
  showEditModal.value = true;
}

function closeEditModal() {
  showEditModal.value = false;
  currentMark.value = null;
}

function submitEdit() {
  router.put(
    route('teacher.subject.marks.update', {
      mark: currentMark.value.id,
    }),
    editFormData.value,
    {
      preserveScroll: true,
      onSuccess: () => {
        closeEditModal();
        window.location.reload();
      }
    }
  );
}

// Student mark delete modal functions
function openDeleteModal(student) {
  currentMark.value = student;
  showDeleteModal.value = true;
}

function closeDeleteModal() {
  showDeleteModal.value = false;
  currentMark.value = null;
}

function confirmDeleteMark() {
  router.delete(
    route('teacher.subject.marks.destroy', {
      mark: currentMark.value.id,
    }),
    {
      preserveScroll: true,
      onSuccess: () => {
        closeDeleteModal();
        window.location.reload();
      }
    }
  );
}
</script>

<template>
  <Layout>
    <div class=" md:p-4 bg-gray-50 min-h-screen" dir="rtl">
      <div class="flex justify-between items-center mb-4">
        <h1 class="text-lg md:text-2xl font-bold text-gray-800 ">لیستی کویزەکان و نمرەکان</h1>
        <div class="flex space-x-2 space-x-reverse ">
          <Link :href="route('teacher.subject.quizzes.create', { subject: pages.props.subject_id })" class="bg-blue-600 text-white px-2 text-xs md:text-base py-2 rounded shadow
                 hover:bg-blue-700 transition ml-2 text-center order-2 md:order-3">
          ✚ کویز
          </Link>
          <Link :href="route('home')" class="bg-green-600 text-white px-2 text-xs md:text-base py-2 rounded shadow
                 hover:bg-green-700 transition  text-center order-2 md:order-3">
          📚 بابەتەکان
          </Link>
        </div>
      </div>

      <!-- Main container for the two tables -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="bg-white p-4 rounded-lg shadow-md">
          <div class="flex justify-between">
            <h2 class="text-xs md:text-lg font-semibold text-gray-700 mb-4 border-b pb-2">بابەت : {{ props.subject }} -
              پۆل: {{ props.class_name }}</h2>
            <div >

            <Link :href="route('teacher.subject.quizzes.show', { subject: pages.props.subject_id })"
              class="inline-block md:text-md text-xs bg-green-600 text-white mb-4 border-b px-1  py-1 md:p-2 rounded-md hover:bg-green-700"
              target="_blank">
              ئەنجام 📊
            </Link>
              <a :href="route('teacher.subject.quizzes.pdf', { subject: pages.props.subject_id })"
              class="inline-block md:text-md text-xs bg-red-600 text-white mb-4 border-b px-1 mr-1  py-1 md:p-2 rounded-md hover:bg-red-700"
              target="_blank">
              PDF ⬇️
            </a>

            </div>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm text-right text-gray-600">
              <thead class="text-xs text-white uppercase bg-gray-700">
                <tr>
                  <th scope="col" class="px-4 py-3">ناونیشانی کویز</th>
                  <th scope="col" class="px-4 py-3">نمرەیی گشتی</th>
                  <th scope="col" class="px-4 py-3">گرووپ</th>
                  <th scope="col" class="px-4 py-3">وەرز</th>
                  <th scope="col" class="px-4 py-3">بەروار</th>
                  <th scope="col" class="px-4 py-3">کردارەکان</th>
                </tr>
              </thead>

              <tbody>

                <tr>
                  <td colspan="6" class="bg-blue-100 border rounded border-gray-300 text-base text-blue-800 font-bold text-center p-2 rounded-t">
                    وەرزی یەکەم
                  </td>
                </tr>

                <tr v-for="quiz in quizzes.filter(q => q.season === 's1')" :key="'s1-' + quiz.id"
                  @click="selectQuiz(quiz)" class="border-b hover:bg-gray-100 cursor-pointer"
                  :class="{ 'bg-blue-100 font-bold text-blue-900': selectedQuiz && selectedQuiz.id === quiz.id }">
                  <td class="px-4 py-3">
                    {{ quiz.quiz_title.length > 10 ? quiz.quiz_title.slice(0, 10) + '...' : quiz.quiz_title }}
                  </td>
                  <td class="px-4 py-3">{{ quiz.quiz_mark }}</td>
                  <td class="px-4 py-3">{{ quiz.group}}</td>
                    <td class="px-4 py-3">{{ quiz.season }}</td>
                  <td class="px-4 py-3">{{ quiz.quiz_date }}</td>

                  <td class="px-4 py-3">
                    <div class="flex items-center space-x-2 space-x-reverse">
                      <Link @click.stop
                        :href="route('teacher.subject.quizzes.edit', { quiz: quiz.id, subject: pages.props.subject_id })"
                        class="bg-green-600 mx-1 text-white px-2 py-1 rounded hover:bg-green-700">
                      ✏️
                      </Link>
                      <button @click.stop="openDeleteQuizModal(quiz)"
                        class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700">
                        🗑️
                      </button>
                    </div>
                  </td>
                </tr>

                <tr v-if="!quizzes.filter(q => q.season === 's1').length">
                  <td colspan="6" class="text-center p-4 text-gray-500">هیچ کویزی وەرزی یەکەم نییە.</td>
                </tr>
                <tr>
                  <td colspan="6" class="bg-green-100 border rounded border-gray-300 text-base text-green-800 font-bold text-center p-2 rounded-t mt-3">
                    وەرزی دووەم
                  </td>
                </tr>

                <tr v-for="quiz in quizzes.filter(q => q.season === 's2')" :key="'s2-' + quiz.id"
                  @click="selectQuiz(quiz)" class="border-b hover:bg-gray-100 cursor-pointer"
                  :class="{ 'bg-green-100 font-bold text-green-900': selectedQuiz && selectedQuiz.id === quiz.id }">
                  <td class="px-4 py-3">
                    {{ quiz.quiz_title.length > 10 ? quiz.quiz_title.slice(0, 10) + '...' : quiz.quiz_title }}
                  </td>
                  <td class="px-4 py-3">{{ quiz.quiz_mark }}</td>
                  <td class="px-4 py-3">{{ quiz.group}}</td>
                   <td class="px-4 py-3">{{ quiz.season }}</td>
                  <td class="px-4 py-3">{{ quiz.quiz_date }}</td>
                  <td class="px-4 py-3">
                    <div class="flex items-center space-x-2 space-x-reverse">
                      <Link @click.stop
                        :href="route('teacher.subject.quizzes.edit', { quiz: quiz.id, subject: pages.props.subject_id })"
                        class="bg-green-600 mx-1 text-white px-2 py-1 rounded hover:bg-green-700">
                      ✏️
                      </Link>
                      <button @click.stop="openDeleteQuizModal(quiz)"
                        class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700">
                        🗑️
                      </button>
                    </div>
                  </td>
                </tr>

                <tr v-if="!quizzes.filter(q => q.season === 's2').length">
                  <td colspan="6" class="text-center p-4 text-gray-500">هیچ کویزی وەرزی دووەم نییە.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Table 2: Student Marks for the selected quiz -->
        <div class="bg-white p-4 rounded-lg shadow-md">
          <!-- This view shows BEFORE a quiz is selected -->
          <div v-if="!selectedQuiz" class="flex items-center justify-center h-full">
 <div  class="text-center text-gray-500 hidden md:block">
              <span class="text-3xl">➡️</span>
              <p class="mt-2">تکایە کویزێک لە لیستی ڕاست هەڵبژێرە بۆ بینینی نمرەی قوتابیان.</p>
            </div>
            <div  class="text-center text-gray-500 md:hidden">
              <span class="text-2xl">⬆️</span>
              <p class="mt-2 text-lg">تکایە کویزێک لە لیستی سەرەوە هەڵبژێرە بۆ بینینی نمرەی قوتابیان.</p>
            </div>
          </div>

          <!-- This view shows AFTER a quiz is selected -->
          <div v-else>
            <h2 class="text-sm md:text-xl font-semibold text-gray-700 mb-4 border-b pb-2">
              ناونیشان: <span class="text-blue-600">{{ selectedQuiz.quiz_title }}</span>
            </h2>
            <div class="overflow-x-auto">
              <table class="w-full text-sm text-right text-gray-600">
                <thead class="text-xs md:text-base text-white uppercase bg-gray-700">
                  <tr>
                    <th scope="col" class="px-2 py-3">#</th>
                    <th scope="col" class="px-4 py-3"> قوتابی</th>
                    <th scope="col" class="px-2 py-3">گرووپ</th>
                    <th scope="col" class="px-2 py-3 text-center">نمرە <p>({{ selectedQuiz.quiz_mark }})</p>
                    </th>
                    <th scope="col" class="px-2 py-3 text-center">کردارەکان</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="!selectedQuiz.student_marks || selectedQuiz.student_marks.length === 0">
                    <td colspan="5" class="text-center p-4 text-gray-500">هیچ نمرەیەک بۆ ئەم تاقیکردنەوەیە تۆمار
                      نەکراوە.</td>
                  </tr>
                  <tr v-for="(student, index) in selectedQuiz.student_marks" :key="student.id"
                    class="border-b hover:bg-gray-50">
                    <td class="px-2 py-3">{{ index + 1 }}</td>
                    <td class="px-4 py-3">{{ student.student_name }}</td>
                    <td class="px-4 py-3">{{ student.student_group }}</td>
                    <td class="px-2 py-3 text-center font-mono"
                      :class="{ 'text-green-600 font-bold': student.mark >= selectedQuiz.quiz_mark / 2, 'text-red-600 font-bold': student.mark < selectedQuiz.quiz_mark / 2 }">
                      {{ student.mark }}
                    </td>
                    <td class="px-4 py-3">
                      <div class="space-x-2 space-x-reverse text-center">
                        <button @click="openEditModal(student)"
                          class="bg-green-600 text-white px-2 py-1 mx-1  rounded hover:bg-green-700">✏️</button>
                        <button @click="openDeleteModal(student)"
                          class="bg-red-600 text-white px-2 mt-1 md:mt-0 py-1 rounded hover:bg-red-700">🗑️</button>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </div>

      <!-- Edit Mark Modal -->
      <div v-if="showEditModal"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto overflow-x-hidden  bg-opacity-50"
        @click.self="closeEditModal">
        <div class="relative w-full max-w-md p-4">
          <!-- Modal content -->
          <div class="relative bg-blue-100 rounded-lg shadow-2xl" dir="rtl">
            <!-- Modal header -->
            <div class="flex items-center justify-between p-5 border-b border-gray-200 rounded-t">
              <h3 class="text-xl font-semibold text-gray-900">
                دەستکاریکردنی نمرە
              </h3>
              <button @click="closeEditModal" type="button"
                class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 inline-flex justify-center items-center">
                <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                  <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                </svg>
              </button>
            </div>

            <!-- Modal body -->
            <div class="p-6 space-y-4">
              <div>
                <label class="block mb-2 text-sm font-medium text-gray-900">ناوی قوتابی</label>
                <input v-model="editFormData.student_name" type="text" disabled
                  class="bg-gray-100 border border-gray-300 text-gray-900 text-sm rounded-lg block w-full p-2.5 cursor-not-allowed">
              </div>
              <div>
                <label class="block mb-2 text-sm font-medium text-gray-900">نمرە لە ( {{ selectedQuiz.quiz_mark }}
                  )</label>
                <input v-model.number="editFormData.mark" type="number" :max="selectedQuiz.quiz_mark" min="0" 
                  class="bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5"
                  required>
              </div>
            </div>

            <!-- Modal footer -->
            <div class="flex items-center justify-end p-6 space-x-2 space-x-reverse border-t border-gray-200 rounded-b">
              <button @click="closeEditModal" type="button"
                class="text-gray-500 bg-white hover:bg-gray-100 mx-2 focus:ring-4 focus:outline-none focus:ring-gray-200 rounded-lg border border-gray-200 text-sm font-medium px-5 py-2.5 hover:text-gray-900">
                هەڵوەشاندنەوە
              </button>
              <button @click="submitEdit" type="button"
                class="text-white bg-blue-600 hover:bg-blue-700 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center">
                پاشەکەوتکردن
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Delete Student Mark Modal -->
      <div v-if="showDeleteModal"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto overflow-x-hidden  bg-opacity-50"
        @click.self="closeDeleteModal">
        <div class="relative w-full max-w-md p-4">
          <!-- Modal content -->
          <div class="relative bg-blue-100 rounded-lg shadow-2xl" dir="rtl">
            <!-- Modal header -->
            <div class="flex items-center justify-between p-5 border-b border-gray-200 rounded-t">
              <h3 class="text-xl font-semibold text-gray-900">
                سڕینەوەی نمرە
              </h3>
              <button @click="closeDeleteModal" type="button"
                class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 inline-flex justify-center items-center">
                <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                  <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                </svg>
              </button>
            </div>

            <!-- Modal body -->
            <div class="p-6 space-y-4">
              <div class="flex items-center space-x-3 space-x-reverse">
                <svg class="w-12 h-12 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div>
                  <p class="text-base text-gray-800 font-medium">دڵنیای لە سڕینەوەی نمرەی ئەم قوتابیە؟</p>
                  <p class="text-sm text-gray-600 mt-2">{{ currentMark?.student_name }}</p>
                  <p class="text-sm text-gray-500">نمرە: {{ currentMark?.mark }}</p>
                </div>
              </div>
            </div>

            <!-- Modal footer -->
            <div class="flex items-center justify-end p-6 space-x-2 space-x-reverse border-t border-gray-200 rounded-b">
              <button @click="closeDeleteModal" type="button"
                class="text-gray-500 bg-white hover:bg-gray-100 focus:ring-4 mx-2 focus:outline-none focus:ring-gray-200 rounded-lg border border-gray-200 text-sm font-medium px-5 py-2.5 hover:text-gray-900">
                هەڵوەشاندنەوە
              </button>
              <button @click="confirmDeleteMark" type="button"
                class="text-white bg-red-600 hover:bg-red-700 focus:ring-4 focus:outline-none focus:ring-red-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center">
                سڕینەوە
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Delete Quiz Modal -->
      <div v-if="showDeleteQuizModal"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto overflow-x-hidden  bg-opacity-50"
        @click.self="closeDeleteQuizModal">
        <div class="relative w-full max-w-md p-4">
          <!-- Modal content -->
          <div class="relative bg-blue-100 rounded-lg shadow-2xl" dir="rtl">
            <!-- Modal header -->
            <div class="flex items-center justify-between p-5 border-b border-gray-200 rounded-t">
              <h3 class="text-xl font-semibold text-gray-900">
                سڕینەوەی کویز
              </h3>
              <button @click="closeDeleteQuizModal" type="button"
                class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 inline-flex justify-center items-center">
                <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                  <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                </svg>
              </button>
            </div>

            <!-- Modal body -->
            <div class="p-6 space-y-4">
              <div class="flex items-center space-x-3 space-x-reverse">
                <svg class="w-12 h-12 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <div>
                  <p class="text-base text-gray-800 font-medium">دڵنیای لە سڕینەوەی ئەم کویزە؟</p>
                  <p class="text-sm text-gray-600 mt-2">{{ currentQuiz?.quiz_title }}</p>
                  <p class="text-sm text-gray-500">نمرەی گشتی: {{ currentQuiz?.quiz_mark }}</p>
                </div>
              </div>
            </div>

            <!-- Modal footer -->
            <div class="flex items-center justify-end p-6 space-x-2 space-x-reverse border-t border-gray-200 rounded-b">
              <button @click="closeDeleteQuizModal" type="button"
                class="text-gray-500 bg-white hover:bg-gray-100 focus:ring-4 mx-2 focus:outline-none focus:ring-gray-200 rounded-lg border border-gray-200 text-sm font-medium px-5 py-2.5 hover:text-gray-900">
                هەڵوەشاندنەوە
              </button>
              <button @click="confirmDeleteQuiz" type="button"
                class="text-white bg-red-600 hover:bg-red-700 focus:ring-4 focus:outline-none focus:ring-red-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center">
                سڕینەوە
              </button>
            </div>
          </div>
        </div>
      </div>

    </div>
  </Layout>
</template>
