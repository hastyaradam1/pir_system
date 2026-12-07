<script setup>
import { Link } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/AppLayout.vue'
import { computed } from 'vue'

const props = defineProps({
  subject: Object,
  feedbackStats: Array,
  studentNotes: Array,
  gradeBreakdown: Array,
  filters: Object,
  currentEducationYear: String,
  currentSeason: String
})

const overallAverage = computed(() => {
  const total = props.feedbackStats.reduce((sum, stat) => sum + stat.average, 0)
  return props.feedbackStats.length > 0 ? (total / props.feedbackStats.length).toFixed(2) : 0
})

const getRatingColor = (rating) => {
  if (rating >= 4.5) return 'bg-green-500'
  if (rating >= 3.5) return 'bg-blue-500'
  if (rating >= 2.5) return 'bg-yellow-500'
  return 'bg-red-500'
}

const getRatingTextColor = (rating) => {
  if (rating >= 4.5) return 'text-green-600'
  if (rating >= 3.5) return 'text-blue-600'
  if (rating >= 2.5) return 'text-yellow-600'
  return 'text-red-600'
}

const getRatingLabel = (rating) => {
  if (rating >= 4.5) return 'زۆر باش'
  if (rating >= 3.5) return 'باش'
  if (rating >= 2.5) return 'مامناوەند'
  if (rating >= 1.5) return 'خراپ'
  return 'زۆر خراپ'
}

const getPercentage = (count, total) => {
  return total > 0 ? Math.round((count / total) * 100) : 0
}

const formatDate = (date) => new Date(date).toLocaleDateString('en-GB')

const getSeasonName = (season) => (season === 's1' ? 'یەکەم' : 'دووەم')

const getFilteredGradeName = () => {
  if (!props.filters.grade_id) return null
  const grade = props.gradeBreakdown.find(g => g.grade?.id === parseInt(props.filters.grade_id))
  return grade?.grade?.class_name
}

const getBackRoute = () => {
  return route('admin.feedback.index', {
    education_year: props.filters.education_year,
    season: props.filters.season,
    grade_id: props.filters.grade_id
  })
}

const printPage = () => window.print()
</script>

<template>
  <AdminLayout>
    <div class="print-root py-4 px-2" dir="rtl">
      <!-- Top actions (won't print) -->
      <div class="flex justify-between items-center gap-3 mb-4 no-print">
        <h1 class="text-2xl sm:text-3xl font-bold text-gray-800">📊 فیدباک</h1>

        <div class="flex gap-2">
          <button
            type="button"
            @click="printPage"
            class="flex items-center gap-2 bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold text-sm transition-colors"
          >
            🖨️ چاپ 
          </button>

          <Link
            :href="getBackRoute()"
            class="flex items-center gap-2 bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg font-semibold text-sm transition-colors"
          >
            ↩️ گەڕانەوە
          </Link>
        </div>
      </div>

      <!-- Everything inside this will be printed -->
      <div class="print-area">
        <!-- Subject Info -->
        <div class="bg-gradient-to-r from-purple-600 to-pink-600 rounded-xl shadow-lg p-4 sm:p-6 text-white print-card mb-6">
          <div class="flex items-start gap-3">
            <span class="text-3xl sm:text-4xl">📘</span>
            <div class="flex-1">
              <h2 class="text-xl sm:text-2xl font-bold mb-2">{{ subject.name }}</h2>
              <p v-if="subject.teacher" class=" text-sm sm:text-base">
                👨‍🏫 مامۆستا: {{ subject.teacher?.user?.name }}
              </p>

              <div class="flex flex-wrap gap-3 text-sm mt-3">
                <span class="bg-white px-3 py-1 rounded-full text-blue-800 font-semibold print-badge">
                  📅 {{ filters.education_year }}
                </span>
                <span class="bg-white px-3 py-1 rounded-full text-blue-800 font-semibold print-badge">
                  🌤️ وەرزی {{ getSeasonName(filters.season) }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Overall Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6">
          <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 border-r-4 border-purple-500 print-card break-avoid">
            <p class="text-gray-600 text-xs sm:text-sm font-semibold">نرخی گشتی</p>
            <p class="text-2xl sm:text-3xl font-bold mt-1" :class="getRatingTextColor(overallAverage)">
              {{ overallAverage }} ⭐
            </p>
            <p class="text-xs text-gray-500 mt-1">{{ getRatingLabel(overallAverage) }}</p>
          </div>

          <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 border-r-4 border-green-500 print-card break-avoid">
            <p class="text-gray-600 text-xs sm:text-sm font-semibold">کۆی وەڵامەکان</p>
            <p class="text-2xl sm:text-3xl font-bold text-gray-800 mt-1">
              {{ feedbackStats.reduce((sum, s) => sum + s.total_responses, 0) }}
            </p>
          </div>

          <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 border-r-4 border-blue-500 print-card break-avoid">
            <p class="text-gray-600 text-xs sm:text-sm font-semibold">ژمارەی پرسیار</p>
            <p class="text-2xl sm:text-3xl font-bold text-gray-800 mt-1">
              {{ feedbackStats.length }}
            </p>
          </div>

          <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 border-r-4 border-orange-500 print-card break-avoid">
            <p class="text-gray-600 text-xs sm:text-sm font-semibold">تێبینی</p>
            <p class="text-2xl sm:text-3xl font-bold text-gray-800 mt-1">
              {{ studentNotes.length }}
            </p>
          </div>
        </div>

        <!-- Questions Stats -->
        <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6 mb-6 print-card">
          <h3 class="text-lg sm:text-xl font-bold text-gray-800 mb-4">📈 ئامارەکانی پرسیارەکان</h3>

          <div class="space-y-4">
            <div
              v-for="(stat, index) in feedbackStats"
              :key="stat.question.id"
              class="bg-gradient-to-r from-gray-50 to-white rounded-xl p-4 sm:p-6 border-2 border-gray-200 print-card-inner break-avoid"
            >
              <div class="flex items-start gap-3 mb-3">
                <span class="flex-shrink-0 w-10 h-10 bg-purple-600 text-white rounded-full flex items-center justify-center font-bold no-print-color">
                  {{ index + 1 }}
                </span>

                <div class="flex-1">
                  <h4 class="font-bold text-gray-800 text-base sm:text-lg mb-2">
                    {{ stat.question.question_text }}
                  </h4>

                  <div class="flex flex-wrap items-center gap-3">
                    <span
                      class="px-3 py-1 rounded-lg text-base font-bold print-badge"
                      :class="getRatingTextColor(stat.average)"
                    >
                      {{ stat.average }} ⭐
                    </span>
                    <span class="text-sm text-gray-600">{{ stat.total_responses }} وەڵام</span>
                    <span class="text-xs text-gray-600 border px-2 py-1 rounded print-badge">
                      {{ getRatingLabel(stat.average) }}
                    </span>
                  </div>
                </div>
              </div>

              <!-- Rating breakdown -->
              <div class="space-y-2">
                <div v-for="rating in [5,4,3,2,1]" :key="rating" class="flex items-center gap-3">
                  <span class="text-sm font-semibold text-gray-700 w-20">{{ rating }} ستێرە</span>

                  <div class="flex-1 h-4 bg-gray-200 rounded-full overflow-hidden print-bar">
                    <div
                      class="h-full"
                      :class="getRatingColor(rating)"
                      :style="{ width: getPercentage(stat.ratings_breakdown[rating], stat.total_responses) + '%' }"
                    />
                  </div>

                  <span class="text-sm font-bold text-gray-700 w-12 text-left">
                    {{ stat.ratings_breakdown[rating] }}
                  </span>
                </div>
              </div>
            </div>
          </div>

          <div v-if="feedbackStats.length === 0" class="text-center text-gray-500 py-10">
            📭 هیچ فیدباکێک نییە
          </div>
        </div>

        <!-- Student Notes -->
        <div v-if="studentNotes.length > 0" class="bg-white rounded-xl shadow-lg p-4 sm:p-6 print-card">
          <h3 class="text-lg sm:text-xl font-bold text-gray-800 mb-4">
            📝 تێبینیەکانی خوێندکاران ({{ studentNotes.length }})
          </h3>

          <div class="space-y-3">
            <div
              v-for="(note,index) in studentNotes"
              :key="note.student_id"
              class="bg-gradient-to-r from-blue-50 to-purple-50 rounded-lg p-4 border-r-4 border-purple-500 print-card-inner break-avoid"
            >
              <div class="flex items-center justify-between gap-2 mb-2">
                <div class="font-semibold text-gray-800">
                 {{ index+1 }} - 👤
                </div>
                <div class="text-xs text-gray-500">{{ formatDate(note.created_at) }}</div>
              </div>

              <p class="text-gray-700 text-sm leading-relaxed">
                {{ note.note }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<style>
/* ===== A4 Print Setup ===== */
@page {
  size: A4 portrait;  /* or: A4 landscape [web:215] */
  margin: 5mm;
}

@media print {
  /* 1) Hide layout chrome (sidebar/navbar) - update selectors if needed */
  aside,
  nav,
  header,
  .sidebar,
  .app-sidebar,
  .main-sidebar,
  .navbar,
  .topbar,
  .no-print {
    display: none !important; /* hide on print [web:233] */
  }

  /* 2) Make the printed root fill the page */
  html, body {
    background: #fff !important;
    color: #000 !important;
    width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
    font-size: 11px;
    line-height: 1.2;
  }

  /* 3) Force content containers to full width (fix “content shifted right”) */
  .print-root,
  .print-area,
  main,
  #app,
  #content,
  .content,
  .container,
  .container-fluid,
  .mx-auto {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
  }

  /* If your layout uses left padding for sidebar, remove it */
  .pl-64, .pl-72, .pl-56, .ml-64, .ml-72, .ml-56 {
    padding-left: 0 !important;
    margin-left: 0 !important;
  }

  /* 4) Remove gradients/shadows for clean printing */
  * { box-shadow: none !important; text-shadow: none !important; }
  .bg-gradient-to-r { background: #fff !important; }
  .text-white { color: #000 !important; }

  /* 5) Avoid splitting cards across pages */
  .break-avoid {
    break-inside: avoid;
    page-break-inside: avoid;
  }
}

</style>
