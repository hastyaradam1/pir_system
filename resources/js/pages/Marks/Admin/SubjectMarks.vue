<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'

const props = defineProps({
  subjects: Array,
  teachers: Array,
  grades: Array,
  years: Array,   // expected: [{ education_year: '2025-2026' }, ...]
  filter: Object,
})

// default year: use request filter if exists, else newest year from props.years[0]
const defaultYear = props.filter?.year || (props.years?.length ? props.years[0].education_year : '')



const filters = ref({
  search: props.filter?.search || '',
  teacher_id: props.filter?.teacher_id || '',
  grade_id: props.filter?.grade_id || '',
  has_practical: props.filter?.has_practical || '',
  year: defaultYear,
})

const submitFilters = () => {
  Inertia.get(route('admin.marks.subjects_marks'), filters.value, {
    preserveState: true,
    preserveScroll: true,
  })
}

const resetFilters = () => {
  filters.value = {
    search: '',
    teacher_id: '',
    grade_id: '',
    has_practical: '',
    year: defaultYear,
  }
  Inertia.get(route('admin.marks.subjects_marks'))
}
</script>


<template>
  <Layout>
    <div class="container mx-auto px-2 md:px-4 py-4 md:py-6" dir="rtl">
      <!-- Header -->
<div class="flex justify-between items-center mb-6">
      <h1 class="text-base md:text-xl lg:text-3xl font-bold">بەڕێوەبردنی نمرەکان - هەموو بابەتەکان</h1>
<div class="flex justify-between gap-2">
        <Link 
        :href="route('student.manage.permissions')"
        class="flex items-center gap-2 bg-gray-700 hover:bg-gray-800 text-white px-4 py-2 rounded-lg transition-all duration-300 shadow-md font-semibold"
        title="ڕێگەپێدان"
      >
      ⚙️
        <span class="hidden md:inline">ڕێگەپێدان</span>
      </Link>
        <Link 
        :href="route('bord.index')"
        class="flex items-center gap-2 bg-purple-700 hover:bg-purple-800 text-white px-4 py-2 rounded-lg transition-all duration-300 shadow-md font-semibold"
        title="بۆردی ئەنجامەکان"
      >
        📊
        <span class="hidden md:inline">بۆردی ئەنجامەکان</span>
      </Link> 

</div>
    </div>


      <!-- Filters -->
      <form @submit.prevent="submitFilters" class="mb-6 bg-white rounded-lg shadow p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">

          <div>
             <label class="block text-xs font-semibold text-gray-700 mb-1">🔍 گەڕان بۆ ساڵەکی تۆمارکردن</label>
            <select v-model="filters.year" class="w-full border rounded px-3 py-2 text-sm">
              <option v-for="y in years" :key="y.education_year" :value="y.education_year">
                {{ y.education_year }}
              </option>
            </select>
          </div>

          <!-- Search -->
          <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">🔍 گەڕان بۆ بابەت</label>
            <input v-model="filters.search" type="text" placeholder="ناوی بابەت..."
              class="w-full border rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500" />
          </div>



          <!-- Teacher Filter -->
          <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">👨‍🏫 مامۆستا</label>
            <select v-model="filters.teacher_id" class="w-full border rounded px-3 py-2 text-sm">
              <option value="">هەموو مامۆستایان</option>
              <option v-for="teacher in teachers" :key="teacher.id" :value="teacher.id">
                {{ teacher.user?.name }}
              </option>
            </select>
          </div>

          <!-- Grade Filter -->
          <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">🏫 قۆناغ</label>
            <select v-model="filters.grade_id" class="w-full border rounded px-3 py-2 text-sm">
              <option value="">هەموو قۆناغەکان</option>
              <option v-for="grade in grades" :key="grade.id" :value="grade.id">
                {{ grade.class_name }}
              </option>
            </select>
          </div>

          <!-- Practical Filter -->
          <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">🔬 جۆری بابەت</label>
            <select v-model="filters.has_practical" class="w-full border rounded px-3 py-2 text-sm">
              <option value="">هەموو جۆرەکان</option>
              <option value="yes">پراکتیکی</option>
              <option value="no">تیۆری</option>
            </select>
          </div>


        </div>

        <!-- Action Buttons Row -->
        <div class="flex gap-2 mt-3">
          <button type="submit"
            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded text-sm font-semibold transition">
            🔍 فلتەرکردن
          </button>
          <button type="button" @click="resetFilters" 
            class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded text-sm font-semibold transition">
            🔄 ڕێکخستنەوە
          </button>
          <a :href="route('admin.marks.subjects_marks_zero', { year: filters.year, grade_id: filters.grade_id })" target="_blank"
             class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded flex items-center text-sm font-semibold transition">
            🚫 نەهاتووەکان
          </a>


          <div class="flex-1 text-sm text-gray-600 flex items-center justify-end">
            <span class="font-semibold">{{ subjects.length }}</span>
            <span class="mr-1">بابەت</span>
          </div>


        </div>
      </form>

      <!-- Desktop Table -->
      <div class="hidden md:block bg-white rounded-lg shadow overflow-hidden">
        <table class="w-full border-collapse text-sm">
          <thead>
            <tr class="bg-gray-700 text-white">
              <th class="border border-gray-500 px-4 py-3 text-center">#</th>
              <th class="border border-gray-500 px-4 py-3 text-right">📚 ناوی بابەت</th>
              <th class="border border-gray-500 px-4 py-3 text-center">👨‍🏫 مامۆستا</th>
              <th class="border border-gray-500 px-4 py-3 text-center">🏫 قۆناغەکان</th>
              <th class="border border-gray-500 px-4 py-3 text-center">کردارەکان</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(subject, index) in subjects" :key="subject.id" 
                class="hover:bg-blue-50 transition-colors"
                :class="{ 'bg-gray-50': index % 2 === 0 }">
              <td class="border px-4 py-3 text-center font-semibold text-gray-700">
                {{ index + 1 }}
              </td>
              <td class="border px-4 py-3">
                <div class="font-semibold text-gray-800">{{ subject.name }}</div>
                <div v-if="subject.practically" class="text-xs text-green-600 mt-1">
                  ✓ بابەتێکی پراکتیکییە
                </div>
              </td>
              <td class="border px-4 py-3 text-center">
                <div class="text-sm">{{ subject.teacher?.user?.name || '-' }}</div>
              </td>
              <td class="border px-4 py-3 text-center">
                <div class="flex flex-wrap gap-1 justify-center">
                  <span v-for="grade in subject.grades" :key="grade.id"
                        class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded">
                    {{ grade.class_name }}
                  </span>
                </div>
              </td>

              <td class="border px-4 py-3">
                <div class="flex gap-2 justify-center">
                  <Link :href="route('admin.marks.index', { subject: subject.id, education_year: filters.year })"
                        class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded text-xs font-semibold transition">
                    👁️ بینین
                  </Link>
                  <Link :href="route('admin.marks.create', { subject: subject.id, year: filters.year })"
                        class="bg-green-600 hover:bg-green-700 text-white px-3 py-1.5 rounded text-xs font-semibold transition">
                    ➕ تۆمار/دەستکاری
                  </Link>
                </div>
              </td>
            </tr>
            <tr v-if="subjects.length === 0">
              <td colspan="5" class="py-8 text-center text-gray-500">
                <div class="text-4xl mb-2">📭</div>
                <div>هیچ بابەتێک نەدۆزرایەوە</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden space-y-4">
        <div v-for="(subject, index) in subjects" :key="subject.id"
             class="bg-white rounded-lg shadow-md p-4">
          <div class="flex justify-between items-start mb-3 pb-3 border-b">
            <div class="flex-1">
              <div class="flex items-center gap-2 mb-1">
                <span class="bg-blue-600 text-white text-xs px-2 py-1 rounded font-bold">
                  {{ index + 1 }}
                </span>
                <h3 class="font-bold text-gray-800">{{ subject.name }}</h3>
              </div>
              <div v-if="subject.practically" class="text-xs text-green-600 mt-1">
                ✓ بابەتێکی پراکتیکییە
              </div>
            </div>
          </div>

          <div class="space-y-2 mb-3">
            <div class="flex items-center gap-2 text-sm">
              <span class="text-gray-600">👨‍🏫 مامۆستا:</span>
              <span class="font-medium">{{ subject.teacher?.user?.name || '-' }}</span>
            </div>
            <div class="flex items-start gap-2 text-sm">
              <span class="text-gray-600">🏫 قۆناغەکان:</span>
              <div class="flex flex-wrap gap-1">
                <span v-for="grade in subject.grades" :key="grade.id"
                      class="bg-blue-100 text-blue-800 text-xs px-2 py-0.5 rounded">
                  {{ grade.class_name }}
                </span>
              </div>
            </div>

          </div>

          <div class="flex gap-2">
            <Link :href="route('admin.marks.index', { subject: subject.id, education_year: filters.year })"
                  class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded text-center text-sm font-semibold">
              👁️ بینین
            </Link>
            <Link :href="route('admin.marks.create', { subject: subject.id, year: filters.year })"
                  class="flex-1 bg-green-600 hover:bg-green-700 text-white px-3 py-2 rounded text-center text-sm font-semibold">
              ➕ تۆمار/دەستکاری
            </Link>
          </div>
        </div>

        <div v-if="subjects.length === 0" class="text-center text-gray-500 py-8">
          <div class="text-4xl mb-2">📭</div>
          <div>هیچ بابەتێک نەدۆزرایەوە</div>
        </div>
      </div>
    </div>
  </Layout>
</template>

<style scoped>
.transition-colors {
  transition: background-color 0.2s ease;
}
</style>
