<script setup>
import { onMounted, onUnmounted, ref, computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
  marks: Object,
  selectedSubject: Object,
  selectedTeacher: Object,
  filter: Object,
  educationYears: Array,
  pagination: String,
  periodStart: String,
  periodEnd: String,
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
  subject_id: props.filter?.subject_id || '',
  teacher_id: props.filter?.teacher_id || '',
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
    subject_id: props.filter?.subject_id || '',
    teacher_id: props.filter?.teacher_id || '',
  }
}

const submitFilters = () => {
  Inertia.get(route('marks.index'), filters.value, {
    preserveState: true,
    preserveScroll: true,
  })
}

// Countdown Timer
const timeLeft = ref({
  days: 0,
  hours: 0,
  minutes: 0,
  seconds: 0,
  total: 0
})

let countdownInterval = null

const updateCountdown = () => {
  if (!props.periodEnd) return
  
  const now = new Date().getTime()
  const end = new Date(props.periodEnd).getTime()
  const distance = end - now
  
  if (distance < 0) {
    timeLeft.value = { days: 0, hours: 0, minutes: 0, seconds: 0, total: 0 }
    if (countdownInterval) {
      clearInterval(countdownInterval)
    }
    return
  }
  
  timeLeft.value = {
    days: Math.floor(distance / (1000 * 60 * 60 * 24)),
    hours: Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60)),
    minutes: Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60)),
    seconds: Math.floor((distance % (1000 * 60)) / 1000),
    total: distance
  }
}

const isActive = computed(() => {
  if (!props.periodStart || !props.periodEnd) return false
  const now = new Date().getTime()
  const start = new Date(props.periodStart).getTime()
  const end = new Date(props.periodEnd).getTime()
  return now >= start && now <= end
})

onMounted(() => {
  updateCountdown()
  countdownInterval = setInterval(updateCountdown, 1000)
})

onUnmounted(() => {
  if (countdownInterval) {
    clearInterval(countdownInterval)
  }
})
</script>

<template>
  <Layout>
    <div class="container mx-auto px-2 md:px-4 py-4 " dir="rtl">
      


      <!-- Period Ended Warning -->
      <div v-if="periodEnd && !isActive && timeLeft.total === 0" class="mb-4 bg-red-100 border-2 border-red-400 text-red-800 rounded-lg p-4">
        <div class="flex items-center gap-2">
          <span class="text-2xl">🔒</span>
          <span class="font-semibold">ماوەی دەستکاریکردنی نمرەکان کۆتایی هاتووە</span>
        </div>
      </div>

      <!-- Header -->
      <div class="flex flex-row justify-between items-start sm:items-center mb-2 sm:mb-6 gap-2">
        <h2 class="text-lg sm:text-xl md:text-2xl font-bold">لیستی نمرەکان</h2>

        <div class="flex gap-2">
          <Link v-if="selectedSubject && selectedTeacher"
            :href="route('marks.create', { subject_id: selectedSubject.id, teacher_id: selectedTeacher.id })"
            class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 sm:px-4 sm:py-2 rounded-lg text-sm sm:text-base"
          >
            ➕ نمرەکان
          </Link>
          <Link
            :href="route('home')"
            class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-1 sm:px-4 sm:py-2 rounded-lg text-sm sm:text-base"
          >
             ↩️
          </Link>
        </div>
      </div>
      <div v-if="periodEnd && isActive">
        <div class="flex flex-row items-center justify-center gap-3 mb-2">
          <div class="flex items-center gap-2">
            <span class="text-md">⏰</span>
            <span class="font-semibold text-sm md:text-base">کاتی ماوەی دەستکاریکردنی نمرەکان:</span>
          </div>
          
          <div class="flex gap-2 sm:gap-3">
            <div class="bg-gray-100 bg-opacity-20 rounded-lg px-3 py-2 text-center min-w-[60px]">
              <div class="text-xs md:text-base font-bold">{{ timeLeft.days }} ڕۆژ</div>
          
            </div>
            <div class="bg-gray-100 bg-opacity-20 rounded-lg px-3 py-2 text-center min-w-[60px]">
              <div class="text-xs md:text-base font-bold">{{ String(timeLeft.hours).padStart(2, '0') }} کاتژمێر</div>
          
            </div>
            <div class="bg-gray-100 bg-opacity-20 rounded-lg px-3 py-2 text-center min-w-[60px]">
              <div class="text-xs md:text-base font-bold">{{ String(timeLeft.minutes).padStart(2, '0') }} خولەک</div>
          
            </div>
            <div class="bg-gray-100 bg-opacity-20 rounded-lg px-3 py-2 text-center min-w-[60px]">
              <div class="text-xs md:text-base font-bold">{{ String(timeLeft.seconds).padStart(2, '0') }} چرکە</div>
            </div>
          </div>
        </div>
      </div>
      <!-- Selected Subject Info -->
      <div v-if="selectedSubject" class="mb-2 bg-blue-50 border border-blue-200 rounded-lg p-3">
        <div class="flex flex-wrap items-center gap-2 text-sm md:text-base">
          <span class="text-blue-700 font-semibold">📚 بابەت:</span>
          <span class="text-gray-800 font-medium">{{ selectedSubject.name }}</span>
          <span v-if="selectedTeacher" class="text-blue-700 font-semibold mr-4">👨‍🏫 مامۆستا:</span>
          <span v-if="selectedTeacher" class="text-gray-800">{{ selectedTeacher.user?.name }}</span>
          <span class="text-blue-700 font-semibold mr-4">🏫 قۆناغەکان:</span>
          <span class="text-gray-800">
            <span v-for="(grade, index) in selectedSubject.grades" :key="grade.id">
              {{ grade.class_name }}<span v-if="index < selectedSubject.grades.length - 1">, </span>
            </span>
          </span>
        </div>
      </div>

      <!-- Filter Form -->
      <form @submit.prevent="submitFilters" class="mb-2 md:mb-6 bg-white p-3 md:p-4 rounded shadow flex flex-wrap gap-2 md:gap-2 items-end">
        <input v-model="filters.search" type="text" placeholder="گەڕان بۆ ناوی خوێندکار"
          class="border rounded px-2 py-1 sm:px-3 sm:py-2 w-full sm:w-44 text-sm sm:text-base"/>

        <select v-model="filters.group"
          class="border rounded px-2 py-1 sm:px-3 sm:py-2 w-full sm:w-48 text-sm sm:text-base">
          <option value="">هەموو گرووپەکان</option>
          <option value="A">گرووپی A</option>
          <option value="B">گرووپی B</option>
          <option value="C">گرووپی C</option>
          <option value="D">گرووپی D</option>
        </select>

        <Link :href="route('marks.index', filters)" preserve-state preserve-scroll
          class="bg-blue-600 text-white px-3 py-1 sm:px-2 sm:py-2 rounded hover:bg-blue-700 text-xs sm:text-base w-full sm:w-auto text-center">
          فلتەرکردن
        </Link>

        <Link :href="route('marks.index', { subject_id: filters.subject_id, teacher_id: filters.teacher_id , group: filters.group })"
          preserve-state preserve-scroll @click="resetFilters"
          class="bg-gray-600 text-white px-3 py-1 sm:px-2 sm:py-2 rounded hover:bg-gray-700 text-xs sm:text-base w-full sm:w-auto text-center">
          ڕێکخستنەوە
        </Link>

        <a
          :href="route('marks.export', filters)"
          target="_blank"
          class="bg-green-700 hover:bg-green-800 text-white px-3 py-1 sm:px-2 sm:py-2 rounded text-xs sm:text-base w-full sm:w-auto text-center"
        >
          📥 excel
        </a>
      </form>

      <!-- Rest of your existing table and cards code... -->
      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto bg-white rounded shadow">
        <table class="w-full border-collapse border border-gray-300 text-sm sm:text-base">
          <thead>
            <tr class="bg-blue-100 text-center text-md">
              <th class="border px-2 py-1">#</th>
              <th class="border px-2 py-1">👤 خوێندکار</th>
              <th class="border px-2 py-1">📚 گرووپ</th>
              <th class="border px-2 py-1">📅 ساڵ</th>
              <th class="border px-2 py-1">📝 خولی یەکەم</th>
              <th class="border px-2 py-1">📝 خولی دووەم</th>
              <th class="border px-2 py-1">تێکڕای وەرزەکان (40)</th>
              <th class="border px-2 py-1">📝 تێبینی</th>
            </tr>
          </thead>
          <tbody class="text-center text-xs sm:text-sm">
            <tr v-for="(mark, index) in marks.data" :key="mark.id" class="hover:bg-gray-50">
              <td class="border px-2 py-1">{{ marks.from + index }}</td>
              <td class="border px-2 py-1">{{ mark.student?.name }}</td>
              <td class="border px-2 py-1">{{ mark.student?.group || '-' }}</td>
              <td class="border px-2 py-1">{{ mark.education_year }}</td>
              <td class="border px-2 py-1">
                <span class="font-semibold text-lg text-green-800">{{ formatMarkValue(mark.season1) }}</span>
                <div class="text-sm space-x-3 text-gray-500 mt-1">
                  <span>ڕۆژانە: {{ formatMarkValue(mark.rozhana_s1) }}</span>
                  <span v-if="mark.subject?.practically">پراکتیکی: {{ formatMarkValue(mark.practically_s1) }}</span>
                  <span>تیۆری: {{ formatMarkValue(mark.theory_s1) }}</span>
                </div>
              </td>
              <td class="border px-2 py-1">
                <span class="font-semibold text-lg text-orange-800">{{ formatMarkValue(mark.season2) }}</span>
                <div class="text-sm space-x-3 text-gray-500 mt-1">
                  <span>ڕۆژانە: {{ formatMarkValue(mark.rozhana_s2) }}</span>
                  <span v-if="mark.subject?.practically">پراکتیکی: {{ formatMarkValue(mark.practically_s2) }}</span>
                  <span>تیۆری: {{ formatMarkValue(mark.theory_s2) }}</span>
                </div>
              </td>
              <td class="border px-2 py-1">
                <span class="font-bold text-lg text-blue-800">{{ formatMarkValue(mark.total_season) }}</span>
              </td>
              <td class="border px-2 py-1">{{ mark.student_notes || '-' }}</td>
            </tr>
            <tr v-if="marks.data.length === 0">
              <td colspan="8" class="py-4 text-gray-500">هیچ تۆمارێک نەدۆزرایەوە</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden flex flex-col gap-4">
        <div v-for="mark in marks.data" :key="mark.id"
          class="bg-white rounded shadow p-4 flex flex-col gap-2">
          <div class="flex justify-between font-semibold border-b pb-2">
            <span>{{ mark.student?.name }}</span>
          </div>
          <div>🏫 پۆل: {{ mark.grade?.name || mark.student?.class?.class_name }}</div>
          <div>📚 گرووپ: {{ mark.student?.group || '-' }}</div>
          <div>📅 ساڵی خوێندن: {{ mark.education_year }}</div>

          <div class="bg-green-50 p-2 rounded mt-2">
            <div class="font-semibold text-sm mb-1 text-green-700">خولی یەکەم: {{ formatMarkValue(mark.season1) }}</div>
            <div class="text-xs text-gray-600">
              ڕۆژانە: {{ formatMarkValue(mark.rozhana_s1) }} | 
              <span v-if="mark.subject?.practically">پراکتیکی: {{ formatMarkValue(mark.practically_s1) }} | </span>
              تیۆری: {{ formatMarkValue(mark.theory_s1) }}
            </div>
          </div>

          <div class="bg-orange-50 p-2 rounded">
            <div class="font-semibold text-sm mb-1 text-orange-700">خولی دووەم: {{ formatMarkValue(mark.season2) }}</div>
            <div class="text-xs text-gray-600">
              ڕۆژانە: {{ formatMarkValue(mark.rozhana_s2) }} | 
              <span v-if="mark.subject?.practically">پراکتیکی: {{ formatMarkValue(mark.practically_s2) }} | </span>
              تیۆری: {{ formatMarkValue(mark.theory_s2) }}
            </div>
          </div>
          <div class="font-bold text-blue-700 text-lg mt-2">کۆی گشتی: {{ formatMarkValue(mark.total_season) }}</div>
          <div>📝 تێبینی: {{ mark.student_notes || '-' }}</div>
        </div>
        <div v-if="marks.data.length === 0" class="text-gray-500 text-center py-4">
          هیچ تۆمارێک نەدۆزرایەوە
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-4 text-xs sm:text-sm" v-html="pagination"></div>
    </div>
  </Layout>
</template>
