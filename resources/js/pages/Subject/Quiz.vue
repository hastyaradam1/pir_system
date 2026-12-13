<script setup>
import { onMounted, ref, watch } from 'vue';
import Layout from '@/layouts/AppLayout.vue'; 
import { Link, usePage, router } from '@inertiajs/vue3';
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage()

onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

const props = defineProps({
  quizzes: Array,
  subject_id: Number,
  subject: String,
  class_name: String,
  academic_years: Array,
  selected_year: Number,
});

const pages = usePage();
const selectedQuiz = ref(null);
const selectedYear = ref(props.selected_year);

function selectQuiz(quiz) {
  selectedQuiz.value = quiz;
}

// Filter by year
function filterByYear() {
  router.get(route('admin.subject.quizzes', { subject: props.subject_id }), {
    year: selectedYear.value
  }, {
    preserveState: true,
    preserveScroll: true,
  });
}

// Watch for year changes
watch(selectedYear, () => {
  filterByYear();
});
</script>

<template>
  <Layout>
    <div class="md:p-4 bg-gray-50 min-h-screen" dir="rtl">
      <!-- Header with Year Filter -->
      <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 gap-4">
        <h1 class="text-2xl md:text-2xl font-bold text-gray-800">لیستی کویزەکان و نمرەکان</h1>
        
        <div class="flex items-center gap-3">

          <Link 
            :href="route('subject.index')"
            class="bg-gray-800 text-white text-xs md:text-base uppercase py-2 px-4 flex items-center rounded-lg shadow-sm hover:bg-gray-700 transition"
          >
            ↩️
          </Link>
        </div>
      </div>

      <!-- Main container for the two tables -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <!-- Table 1: List of Quizzes -->
        <div class="bg-white p-4 rounded-lg shadow-md">

          <div class="flex items-center gap-2 border-b pb-3 mb-4">
            <label for="year-filter" class="text-md  text-gray-700 whitespace-nowrap">
              ساڵی خوێندن:
            </label>
            <select 
              id="year-filter"
              v-model="selectedYear"
              class="bg-white border-2 border-blue-500 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block p-2.5 cursor-pointer"
            >
              <option 
                v-for="year in academic_years" 
                :key="year.value" 
                :value="year.value"
              >
                {{ year.label }}
              </option>
            </select>
          </div>

          <div class="flex justify-between">
            <h2 class="text-sm md:text-lg font-semibold text-gray-700 mb-4 border-b pb-2">
              کویزەکانی: {{ props.subject }}
            </h2>
            <h3 class="text-sm md:text-lg font-semibold text-gray-700 mb-4 border-b">
              پۆل: {{ props.class_name }}
            </h3>
            <a
              :href="route('admin.subject.quizzes.pdf', { subject: pages.props.subject_id, year: selectedYear })"
              class="inline-block md:text-md text-xs bg-red-600 text-white mb-4 border-b px-2 py-2 rounded-md hover:bg-red-700"
              target="_blank"
            >
              PDF ⬇️
            </a>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-sm text-right text-gray-600">
              <thead class="text-xs text-white uppercase bg-gray-700">
                <tr>
                  <th scope="col" class="px-4 py-3">ناونیشانی کویز</th>
                  <th scope="col" class="px-4 py-3">گرووپ</th>
                  <th scope="col" class="px-4 py-3">نمرەیی گشتی</th>
                  <th scope="col" class="px-4 py-3">وەرز</th>
                  <th scope="col" class="px-4 py-3">بەروار</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td colspan="5" class="bg-blue-100 border rounded border-gray-300 text-base text-blue-800 font-bold text-center p-2 rounded-t">
                    وەرزی یەکەم
                  </td>
                </tr>

                <tr 
                  v-for="quiz in quizzes.filter(q => q.season === 's1')" 
                  :key="'s1-' + quiz.id"
                  @click="selectQuiz(quiz)" 
                  class="border-b hover:bg-gray-100 cursor-pointer"
                  :class="{ 'bg-blue-100 font-bold text-blue-900': selectedQuiz && selectedQuiz.id === quiz.id }"
                >
                  <td class="px-4 py-3">
                    {{ quiz.quiz_title.length > 10 ? quiz.quiz_title.slice(0, 10) + '...' : quiz.quiz_title }}
                  </td>
                  <td class="px-4 py-3">{{ quiz.group }}</td>
                  <td class="px-4 py-3">{{ quiz.quiz_mark }}</td>
                  <td class="px-4 py-3">{{ quiz.season }}</td>
                  <td class="px-4 py-3">{{ quiz.quiz_date }}</td>
                </tr>

                <tr v-if="!quizzes.filter(q => q.season === 's1').length">
                  <td colspan="5" class="text-center p-4 text-gray-500">هیچ کویزی وەرزی یەکەم نییە.</td>
                </tr>

                <tr>
                  <td colspan="5" class="bg-green-100 border rounded border-gray-300 text-base text-green-800 font-bold text-center p-2 rounded-t mt-3">
                    وەرزی دووەم
                  </td>
                </tr>

                <tr 
                  v-for="quiz in quizzes.filter(q => q.season === 's2')" 
                  :key="'s2-' + quiz.id"
                  @click="selectQuiz(quiz)" 
                  class="border-b hover:bg-gray-100 cursor-pointer"
                  :class="{ 'bg-green-100 font-bold text-green-900': selectedQuiz && selectedQuiz.id === quiz.id }"
                >
                  <td class="px-4 py-3">
                    {{ quiz.quiz_title.length > 10 ? quiz.quiz_title.slice(0, 10) + '...' : quiz.quiz_title }}
                  </td>
                  <td class="px-4 py-3">{{ quiz.quiz_mark }}</td>
                  <td class="px-4 py-3">{{ quiz.group }}</td>
                  <td class="px-4 py-3">{{ quiz.season }}</td>
                  <td class="px-4 py-3">{{ quiz.quiz_date }}</td>
                </tr>

                <tr v-if="!quizzes.filter(q => q.season === 's2').length">
                  <td colspan="5" class="text-center p-4 text-gray-500">هیچ کویزی وەرزی دووەم نییە.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Table 2: Student Marks for the selected quiz -->
        <div class="bg-white p-4 rounded-lg shadow-md">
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
          <div v-else>
            <h2 class="text-sm md:text-xl font-semibold text-gray-700 mb-4 border-b pb-2">
              ناونیشان: <span class="text-blue-600">{{ selectedQuiz.quiz_title }}</span>
            </h2>
            <div class="overflow-x-auto">
              <table class="w-full text-sm text-right text-gray-600">
                <thead class="text-xs md:text-base text-white uppercase bg-gray-700">
                  <tr>
                    <th scope="col" class="px-2 py-3">#</th>
                    <th scope="col" class="px-4 py-3">قوتابی</th>
                    <th scope="col" class="px-2 py-3">گرووپ</th>
                    <th scope="col" class="px-2 py-3 text-center">
                      نمرە <p>({{ selectedQuiz.quiz_mark }})</p>
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="!selectedQuiz.student_marks || selectedQuiz.student_marks.length === 0">
                    <td colspan="5" class="text-center p-4 text-gray-500">
                      هیچ نمرەیەک بۆ ئەم تاقیکردنەوەیە تۆمار نەکراوە.
                    </td>
                  </tr>
                  <tr 
                    v-for="(student, index) in selectedQuiz.student_marks" 
                    :key="student.id" 
                    class="border-b hover:bg-gray-50"
                  >
                    <td class="px-2 py-3">{{ index + 1 }}</td>
                    <td class="px-4 py-3">{{ student.student_name }}</td>
                    <td class="px-4 py-3">{{ student.student_group }}</td>
                    <td 
                      class="px-2 py-3 text-center font-mono" 
                      :class="{ 
                        'text-green-600 font-bold': student.mark >= selectedQuiz.quiz_mark / 2, 
                        'text-red-600 font-bold': student.mark < selectedQuiz.quiz_mark / 2 
                      }"
                    >
                      {{ student.mark }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
