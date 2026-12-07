<script setup>
import { onMounted, ref, computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
  marks: Object,
  subject: Object,
  selectedTeacher: Object,
  filter: Object,
  pagination: String,
  educationYears: Array, // Add this prop
})

const page = usePage()
onMounted(() => {
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success)
  }
  if (page.props.flash?.errors) {
    toast.error(page.props.flash.errors)
  }
})

const filters = ref({
  search: props.filter?.search || '',
  group: props.filter?.group || '',
  teacher_id: props.filter?.teacher_id || '',
  education_year: props.filter?.education_year || props.educationYears?.[props.educationYears.length - 1] || '',
})

const formatMarkValue = (value) => {
  if (value === null || value === undefined || value === '') return '-'

  const number = Number(value)
  if (!Number.isFinite(number)) return value

  return Number.isInteger(number) ? number : Number(number.toFixed(1))
}

const resetFilters = () => {
  filters.value = {
    search: '',
    group: '',
    teacher_id: '',
    education_year: props.educationYears?.[props.educationYears.length - 1] || '',
  }
}
const isProject = computed(() => {
  return props.subject?.name?.toLowerCase().includes('project')
})
</script>

<template>
  <Layout>
    <div class="container mx-auto px-2 md:px-4 py-4" dir="rtl">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-2">
        <div>
          <h2 class="text-lg sm:text-xl md:text-2xl font-bold">نمرەکانی بابەت: {{ subject.name }}</h2>
          <div class="text-sm text-gray-600 mt-1">
            <span v-if="selectedTeacher">👨‍🏫 {{ selectedTeacher.user?.name }}</span>
            <span class="mx-2">|</span>
            <span>🏫 قۆناغەکان: 
              <span v-for="(grade, i) in subject.grades" :key="grade.id">
                {{ grade.class_name }}<span v-if="i < subject.grades.length - 1">, </span>
              </span>
            </span>
          </div>
        </div>
        <div class="flex gap-2">

          <Link :href="route('admin.marks.create', { subject: subject.id, year: filter?.education_year })"
            class="bg-green-600 hover:bg-green-700 text-white px-3 py-2 rounded text-sm">
            ➕ تۆمار/دەستکاری
          </Link><Link :href="route('admin.marks.subjects_marks', {year: filter?.education_year})"
            class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-2 rounded text-sm">
            ↩️ گەڕانەوە
          </Link>
        </div>
      </div>

      <!-- Filters -->
      <div class="mb-4 bg-white p-3 rounded shadow">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-2">
          <!-- Search -->
          <input v-model="filters.search" type="text" placeholder="گەڕان بۆ ناوی خوێندکار"
            class="border rounded px-2 py-1 sm:px-3 sm:py-2 text-sm" />

          <!-- Group Filter -->
          <select v-model="filters.group" class="border rounded px-2 py-1 sm:px-3 sm:py-2 text-sm">
            <option value="">هەموو گرووپەکان</option>
            <option value="A">A</option>
            <option value="B">B</option>
            <option value="C">C</option>
            <option value="D">D</option>
          </select>

          <!-- Education Year Filter -->
          <select v-model="filters.education_year" class="border rounded px-2 py-1 sm:px-3 sm:py-2 text-sm">
            <option v-for="year in educationYears" :key="year" :value="year">
              {{ year }}
            </option>
          </select>

          <!-- Filter Button -->
          <Link :href="route('admin.marks.index', { subject: subject.id, ...filters })"
            class="bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700 text-sm text-center">
            🔍 فلتەرکردن
          </Link>

          <!-- Reset Button -->
          <Link :href="route('admin.marks.index', { subject: subject.id })" @click="resetFilters"
            class="bg-gray-600 text-white px-3 py-2 rounded hover:bg-gray-700 text-sm text-center">
            🔄 ڕێکخستنەوە
          </Link>

            <a :href="route('admin.marks.export', { subject: subject.id, ...filters })" target="_blank"
            class="bg-green-700 hover:bg-green-800 text-white px-3 py-2 rounded text-sm inline-block text-center">
            📥  Excel
        </a>
        <a :href="route('admin.marks.pdf', { subject: subject.id, ...filters })" target="_blank"
            class="bg-blue-700 hover:bg-blue-800 text-white px-3 py-2 rounded text-sm inline-block text-center">
            📥  PDF
        </a>
        </div>

      </div>

      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto bg-white rounded shadow">
        <table class="w-full border-collapse border text-sm">
          <thead>
            <tr class="bg-gray-600 text-white text-center">
              <th class="border px-2 py-2">#</th>
              <th class="border px-2 py-2">👤 خوێندکار</th>
              <th class="border px-2 py-2">📚 گرووپ</th>
              <th class="border px-2 py-2">📅 ساڵ</th>
              <th v-if="!isProject" class="border px-2 py-2">📝 وەرزی یەکەم</th>
              <th v-if="!isProject" class="border px-2 py-2">📝 وەرزی دووەم</th>
              <th v-if="!isProject" class="border px-2 py-2">تێکڕا (40)</th>
              <th class="border px-2 py-2">تێبینی</th>
              <th class="border px-2 py-2">💯 نمرەی کۆتایی</th>
            </tr>
          </thead>
          <tbody class="text-center text-xs sm:text-sm">
            <tr v-for="(mark, index) in marks.data" :key="mark.id" 
                class="hover:bg-gray-50"
                :class="{ 'bg-gray-50': index % 2 === 0 }">
              <td class="border px-2 py-2">{{ marks.from + index }}</td>
              <td class="border px-2 py-2">{{ mark.student?.name }}</td>
              <td class="border px-2 py-2">{{ mark.student?.group || '-' }}</td>
              <td class="border px-2 py-2">
                <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded">
                  {{ mark.education_year }}
                </span>
              </td>
              <td v-if="!isProject" class="border px-2 py-2">
                <span class="font-semibold text-lg text-green-800">{{ formatMarkValue(mark.season1) }}</span>
                <div class="text-xs text-gray-500 mt-1">
                  <span>ڕۆژانە: {{ formatMarkValue(mark.rozhana_s1) }}</span>
                  <span v-if="subject.practically"> | پڕاکتیکی: {{ formatMarkValue(mark.practically_s1) }}</span>
                  <span> | تیۆری: {{ formatMarkValue(mark.theory_s1) }}</span>
                </div>
              </td>
              <td v-if="!isProject" class="border px-2 py-2">
                <span class="font-semibold text-lg text-orange-800">{{ formatMarkValue(mark.season2) }}</span>
                <div class="text-xs text-gray-500 mt-1">
                  <span>ڕۆژانە: {{ formatMarkValue(mark.rozhana_s2) }}</span>
                  <span v-if="subject.practically"> | پڕاکتیکی: {{ formatMarkValue(mark.practically_s2) }}</span>
                  <span> | تیۆری: {{ formatMarkValue(mark.theory_s2) }}</span>
                </div>
              </td>
              <td v-if="!isProject" class="border px-2 py-2">
                <span class="font-bold text-lg text-blue-800">{{ formatMarkValue(mark.total_season) }}</span>
              </td>
              <td class="border px-2 py-2">
                <div v-if="mark.student_notes"> {{ mark.student_notes || '-'}}</div>
              </td>
              <td class="border px-2 py-2">
                <span class="font-bold text-lg text-lime-800">{{ formatMarkValue(mark.final_mark) }}</span></td>
            </tr>
            <tr v-if="marks.data.length === 0">
              <td colspan="9" class="py-4 text-gray-500">هیچ نمرەیەک نەدۆزرایەوە</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden space-y-3">
        <div v-for="mark in marks.data" :key="mark.id"
          class="bg-white rounded shadow p-3">
          <div class="flex justify-between font-semibold border-b pb-2 mb-2">
            <span>{{ mark.student?.name }}</span>
            <span v-if="!isProject" class="text-blue-700">{{ formatMarkValue(mark.total_season) }}</span>
          </div>
          <div class="text-xs space-y-1">
            <div>📚 گرووپ: {{ mark.student?.group || '-' }}</div>
            <div>📅 ساڵ: <span class="bg-blue-100 text-blue-800 px-2 py-0.5 rounded">{{ mark.education_year }}</span></div>
            <div v-if="!isProject" class="bg-green-50 p-2 rounded mt-2">
              <div class="font-semibold text-green-700">خولی یەکەم: {{ formatMarkValue(mark.season1) }}</div>
              <div class="text-gray-600">ڕۆژانە: {{ formatMarkValue(mark.rozhana_s1) }} | تیۆری: {{ formatMarkValue(mark.theory_s1) }}</div>
            </div>
            <div v-if="!isProject" class="bg-orange-50 p-2 rounded mt-1">
              <div class="font-semibold text-orange-700">خولی دووەم: {{ formatMarkValue(mark.season2) }}</div>
              <div class="text-gray-600">ڕۆژانە: {{ formatMarkValue(mark.rozhana_s2) }} | تیۆری: {{ formatMarkValue(mark.theory_s2) }}</div>
            </div>
            <div v-if="!isProject" class="bg-yellow-50 p-2 rounded mt-1">
              نمرەی وەرزەکان (40): {{ formatMarkValue(mark.total_season) }}
            </div>
           
            <div class="bg-blue-50 p-2 rounded mt-1">
              <div class="font-semibold text-blue-700">تێبینی: {{ mark.student_notes || '-' }}</div>
            </div>
            <div class="bg-lime-50 p-2 rounded mt-1">نمرەی کۆتایی: {{ formatMarkValue(mark.final_mark) }}</div>
          
          </div>
        </div>
        <div v-if="marks.data.length === 0" class="text-center text-gray-500 py-4">
          هیچ نمرەیەک نەدۆزرایەوە
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-4 text-xs sm:text-sm" v-html="pagination"></div>
    </div>
  </Layout>
</template>
