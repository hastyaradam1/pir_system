<script setup>
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'

const props = defineProps({
  educationYear: String,
  classId: [String, Number],
  className: String,
  classNumeric: Number,
  stats: Object,
  topStudents: Array,
  failedStudents: Array,
  subjectStats: Array,
  teachers: Array,
  classes: Array,
  educationYears: Array,
})

const selectedYear = ref(props.educationYear)
const selectedClass = ref(props.classId)
const activeTab = ref('overview')
const selectedTeacher = ref('')
const selectedSubject = ref('')
const selectedFailedSubject = ref('')

const changeFilters = () => {
  router.get(route('bord.report'), {
    education_year: selectedYear.value,
    class_id: selectedClass.value,
  })
}

const chartPassWidth = computed(() => {
  const total = props.stats.passedCount + props.stats.failedCount
  return total === 0 ? 0 : (props.stats.passedCount / total) * 100
})
const chartFailWidth = computed(() => {
  const total = props.stats.passedCount + props.stats.failedCount
  return total === 0 ? 0 : (props.stats.failedCount / total) * 100
})

// Filtered failed students
const filteredFailedStudents = computed(() => {
  let list = props.failedStudents || []
  if (selectedFailedSubject.value) {
    list = list.filter(s => s.failing_subjects.some(subj => subj.subject_name === selectedFailedSubject.value))
  }
  return list
})

// Get subject ID for print URL (avoids Kurdish text encoding issues in URLs)
const selectedFailedSubjectId = computed(() => {
  if (!selectedFailedSubject.value) return ''
  const found = props.subjectStats?.find(s => s.name === selectedFailedSubject.value)
  return found ? found.id : ''
})

// Filtered subject stats
const filteredSubjectStats = computed(() => {
  let list = props.subjectStats || []
  if (selectedTeacher.value) {
    list = list.filter(s => s.teacher_id == selectedTeacher.value)
  }
  if (selectedSubject.value) {
    list = list.filter(s => s.id == selectedSubject.value)
  }
  return list
})

// Unique subjects for filter dropdown
const subjectOptions = computed(() => {
  let list = props.subjectStats || []
  if (selectedTeacher.value) {
    list = list.filter(s => s.teacher_id == selectedTeacher.value)
  }
  return list
})
</script>

<template>
  <Layout>
    <div class="max-w-7xl mx-auto p-3 md:p-6" dir="rtl">
        <div class="flex justify-end mb-3">
              <Link :href="route('bord.index')"
              class="text-center bg-gray-200 hover:bg-gray-300 text-gray-800 px-2 py-2 rounded-lg text-sm font-semibold transition cursor-pointer">
              ↩️ گەڕانەوە
            </Link>
        </div>
      <!-- Header -->
      <div class="bg-gradient-to-l from-indigo-700 via-blue-700 to-blue-800 rounded-2xl shadow-xl p-5 md:p-8 mb-6 text-white relative overflow-hidden">
        <div class="absolute top-0 left-0 w-72 h-72 bg-white/5 rounded-full -translate-x-1/2 -translate-y-1/2"></div>
        <div class="absolute bottom-0 right-0 w-56 h-56 bg-white/5 rounded-full translate-x-1/3 translate-y-1/3"></div>

        <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
          <div>
            <h1 class="text-2xl md:text-3xl font-extrabold mb-1 flex items-center gap-2">📊 ڕاپۆرتی گشتی بۆرد</h1>
            <p class="text-blue-200 text-sm md:text-base">ئامارەکانی ڕێژەی دەرچوون و کەوتن و زانیاری گشتی</p>
          </div>
          <div class="flex items-center gap-2">
            <div class="bg-white/15 backdrop-blur-sm px-5 py-2.5 rounded-xl border border-white/20 text-center">
              <div class="text-xs text-blue-200 mb-0.5">قۆناغ</div>
              <div class="text-lg font-bold">{{ className }}</div>
            </div>
            <div class="bg-white/15 backdrop-blur-sm px-5 py-2.5 rounded-xl border border-white/20 text-center">
              <div class="text-xs text-blue-200 mb-0.5">ساڵ</div>
              <div class="text-lg font-bold">{{ educationYear }}</div>
            </div>
          </div>
        </div>

        <!-- Filters row -->
        <div class="relative z-10 mt-5 grid grid-cols-2 sm:grid-cols-3 gap-3 max-w-2xl">
          <div>
            <label class="block text-xs font-semibold text-blue-200 mb-1">ساڵی خوێندن</label>
            <select v-model="selectedYear" @change="changeFilters"
              class="w-full bg-white/10 border border-white/30 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-white/50">
              <option v-for="y in educationYears" :key="y" :value="y" class="text-black">{{ y }}</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-blue-200 mb-1">قۆناغ</label>
            <select v-model="selectedClass" @change="changeFilters"
              class="w-full bg-white/10 border border-white/30 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-white/50">
              <option v-for="cls in classes" :key="cls.id" :value="cls.id" class="text-black">{{ cls.class_name }}</option>
            </select>
          </div>
          <div class="flex items-end gap-2">
            <a :href="route('bord.report.print', { education_year: selectedYear, class_id: selectedClass, section: activeTab })"
              target="_blank"
              class="flex-1 text-center bg-emerald-500/30 hover:bg-emerald-500/50 border border-emerald-300/50 text-white px-3 py-2 rounded-lg text-sm font-semibold transition">
              🖨️ چاپکردن
            </a>
          </div>
        </div>
      </div>

      <!-- Stats Cards -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-xl shadow-md p-5 border-r-4 border-blue-500 hover:shadow-lg transition-shadow">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-gray-500 mb-1">کۆی خوێندکاران</p>
              <p class="text-3xl font-extrabold text-gray-800">{{ stats.totalStudents }}</p>
            </div>
            <div class="bg-blue-100 p-3 rounded-full">
              <svg class="w-7 h-7 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
          </div>
        </div>
        <div class="bg-white rounded-xl shadow-md p-5 border-r-4 border-emerald-500 hover:shadow-lg transition-shadow">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-gray-500 mb-1">دەرچووەکان ✅</p>
              <p class="text-3xl font-extrabold text-emerald-600">{{ stats.passedCount }}</p>
            </div>
            <div class="bg-emerald-100 p-3 rounded-full">
              <svg class="w-7 h-7 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
          </div>
          <div class="mt-3 w-full bg-gray-200 rounded-full h-2.5">
            <div class="bg-emerald-500 h-2.5 rounded-full transition-all duration-700" :style="{ width: stats.passPercentage + '%' }"></div>
          </div>
          <p class="text-xs text-emerald-600 font-bold mt-1.5">{{ stats.passPercentage }}%</p>
        </div>
        <div class="bg-white rounded-xl shadow-md p-5 border-r-4 border-rose-500 hover:shadow-lg transition-shadow">
          <div class="flex items-center justify-between">
            <div>
              <p class="text-xs font-semibold text-gray-500 mb-1">کەوتووەکان ❌</p>
              <p class="text-3xl font-extrabold text-rose-600">{{ stats.failedCount }}</p>
            </div>
            <div class="bg-rose-100 p-3 rounded-full">
              <svg class="w-7 h-7 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
          </div>
          <div class="mt-3 w-full bg-gray-200 rounded-full h-2.5">
            <div class="bg-rose-500 h-2.5 rounded-full transition-all duration-700" :style="{ width: stats.failPercentage + '%' }"></div>
          </div>
          <p class="text-xs text-rose-600 font-bold mt-1.5">{{ stats.failPercentage }}%</p>
        </div>
      </div>

      <!-- Visual Bar Chart -->
      <div class="bg-white rounded-xl shadow-md p-5 mb-6" v-if="stats.passedCount + stats.failedCount > 0">
        <h3 class="text-sm font-bold text-gray-700 mb-3">ڕێژەی دەرچوون و کەوتن</h3>
        <div class="flex rounded-full overflow-hidden h-10 bg-gray-200">
          <div class="bg-gradient-to-l from-emerald-500 to-green-500 flex items-center justify-center text-white text-xs font-bold transition-all duration-700"
            :style="{ width: chartPassWidth + '%' }">
            <span v-if="chartPassWidth > 15">{{ stats.passPercentage }}% دەرچوو</span>
          </div>
          <div class="bg-gradient-to-l from-rose-500 to-red-500 flex items-center justify-center text-white text-xs font-bold transition-all duration-700"
            :style="{ width: chartFailWidth + '%' }">
            <span v-if="chartFailWidth > 15">{{ stats.failPercentage }}% کەوتوو</span>
          </div>
        </div>
        <div class="flex justify-between mt-2 text-xs text-gray-500">
          <div class="flex items-center gap-1"><span class="w-3 h-3 bg-emerald-500 rounded-full inline-block"></span> دەرچوو ({{ stats.passedCount }})</div>
          <div class="flex items-center gap-1"><span class="w-3 h-3 bg-rose-500 rounded-full inline-block"></span> کەوتوو ({{ stats.failedCount }})</div>
        </div>
      </div>

      <!-- Tabs -->
      <div class="flex flex-wrap gap-2 mb-4 border-2 border-gray-200 rounded-xl p-2">
        <button @click="activeTab = 'overview'"
          :class="activeTab === 'overview' ? 'bg-blue-600 text-white shadow-md' : 'bg-white text-gray-700 hover:bg-gray-100'"
          class="px-4 py-2 rounded-xl text-sm font-bold transition-all">
          🏆 ١٠ یەکەمەکان
        </button>
        <button @click="activeTab = 'failed'"
          :class="activeTab === 'failed' ? 'bg-rose-600 text-white shadow-md' : 'bg-white text-gray-700 hover:bg-gray-100'"
          class="px-4 py-2 rounded-xl text-sm font-bold transition-all">
          ❌ کەوتووەکان ({{ stats.failedCount }})
        </button>
        <button @click="activeTab = 'subjects'"
          :class="activeTab === 'subjects' ? 'bg-violet-600 text-white shadow-md' : 'bg-white text-gray-700 hover:bg-gray-100'"
          class="px-4 py-2 rounded-xl text-sm font-bold transition-all">
          📚 بابەتەکان
        </button>
      </div>

      <!-- ===== Tab: Top Students ===== -->
      <div v-show="activeTab === 'overview'" class="bg-white rounded-xl shadow-md overflow-hidden border border-gray-100">
        <div class="bg-gradient-to-l from-amber-50 to-yellow-50 border-b border-gray-200 px-5 py-4 flex items-center gap-2">
          <span class="text-2xl">🏆</span>
          <h2 class="text-lg font-bold text-gray-800">١٠ یەکەمەکانی قۆناغ</h2>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-right text-gray-700">
            <thead class="text-xs text-gray-600 bg-gray-50 border-b">
              <tr>
                <th class="px-4 py-3 font-bold w-12">#</th>
                <th class="px-4 py-3 font-bold">ناوی خوێندکار</th>
                <th class="px-4 py-3 font-bold">گروپ</th>
                <th class="px-4 py-3 font-bold">کۆی نمرە لە ١٠٠</th>
                <th class="px-4 py-3 font-bold text-center">کۆی (یەکە × نمرە)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="topStudents.length === 0">
                <td colspan="5" class="px-4 py-8 text-center text-gray-400 font-medium">هیچ داتایەک نییە</td>
              </tr>
              <tr v-for="(s, i) in topStudents" :key="i"
                  class="border-b last:border-b-0 hover:bg-blue-50/50 transition-colors"
                  :class="{ 'bg-amber-50/40': i < 3 }">
                <td class="px-4 py-3 font-bold text-center">
                  <span v-if="i === 0" class="text-xl">🥇</span>
                  <span v-else-if="i === 1" class="text-xl">🥈</span>
                  <span v-else-if="i === 2" class="text-xl">🥉</span>
                  <span v-else class="text-gray-500">{{ i + 1 }}</span>
                </td>
                <td class="px-4 py-3 font-semibold text-gray-900">{{ s.name }}</td>
                <td class="px-4 py-3"><span class="bg-gray-200 text-gray-700 text-xs font-semibold px-2 py-0.5 rounded">{{ s.group }}</span></td>
                <td class="px-4 py-3 font-bold text-blue-700">{{ ((s.unit_100 *100)/classNumeric).toFixed(2)}}</td>
                <td class="px-4 py-3 text-center font-semibold text-gray-600">{{ s.sum_unit_final_mark }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ===== Tab: Failed Students ===== -->
      <div v-show="activeTab === 'failed'" class="space-y-4">
        <!-- Failed Students Filters & Actions -->
        <div class="bg-white rounded-xl shadow-md p-4 border border-gray-100 flex flex-col sm:flex-row justify-between items-end gap-4">
          <div class="w-full sm:w-64">
            <label class="block text-xs font-bold text-gray-600 mb-1">فلتەر بە بابەت</label>
            <select v-model="selectedFailedSubject"
              class="w-full border-2 border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-rose-500">
              <option value="">هەموو بابەتەکان</option>
              <option v-for="s in subjectStats" :key="s.id" :value="s.name">{{ s.name }}</option>
            </select>
          </div>
          <div>
            <a :href="route('bord.report.print', { education_year: selectedYear, class_id: selectedClass, section: 'failed' }) + (selectedFailedSubjectId ? '&subject_id=' + selectedFailedSubjectId : '')"
              target="_blank"
              class="inline-flex items-center gap-2 bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 rounded-lg text-sm font-bold transition shadow-sm">
              🖨️ چاپکردنی کەوتووەکان
            </a>
          </div>
        </div>

        <div class="bg-white rounded-xl shadow-md overflow-hidden border border-gray-100">
          <div class="bg-gradient-to-l from-rose-50 to-red-50 border-b border-gray-200 px-5 py-4 flex items-center gap-2">
            <span class="text-2xl">📋</span>
            <h2 class="text-lg font-bold text-gray-800">لیستی خوێندکارە کەوتووەکان (<span dir="ltr">{{ filteredFailedStudents.length }}</span>)</h2>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm text-right text-gray-700">
              <thead class="text-xs text-gray-600 bg-gray-50 border-b">
                <tr>
                  <th class="px-4 py-3 font-bold w-12">#</th>
                  <th class="px-4 py-3 font-bold">ناوی خوێندکار</th>
                  <th class="px-4 py-3 font-bold">گروپ</th>
                  <th class="px-4 py-3 font-bold">بابەتە کەوتووەکان</th>
                  <th class="px-4 py-3 font-bold text-center">ژ.کەوتن</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="filteredFailedStudents.length === 0">
                  <td colspan="5" class="px-4 py-8 text-center text-gray-400 font-medium">هیچ خوێندکارێکی کەوتوو نییە 🎉</td>
                </tr>
                <tr v-for="(s, i) in filteredFailedStudents" :key="i" class="border-b last:border-b-0 hover:bg-rose-50/50 transition-colors">
                <td class="px-4 py-3 font-bold text-center text-gray-500">{{ i + 1 }}</td>
                <td class="px-4 py-3 font-semibold text-gray-900">{{ s.name }}</td>
                <td class="px-4 py-3"><span class="bg-gray-200 text-gray-700 text-xs font-semibold px-2 py-0.5 rounded">{{ s.group }}</span></td>
                <td class="px-4 py-3">
                  <div class="flex flex-wrap gap-1">
                    <template v-for="(subj, si) in s.failing_subjects" :key="si">
                      <span v-if="!selectedFailedSubject || subj.subject_name === selectedFailedSubject"
                        class="inline-flex items-center gap-1 bg-rose-100 text-rose-700 text-xs font-semibold px-2 py-0.5 rounded-full">
                        {{ subj.subject_name }} ({{ Number(subj.mark).toFixed(0) }})
                      </span>
                    </template>
                  </div>
                </td>
                <td class="px-4 py-3 text-center">
                  <span class="bg-rose-600 text-white text-xs font-bold px-2.5 py-1 rounded-full">{{ s.failing_count }}</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
      </div>

      <!-- ===== Tab: Per-Subject Stats ===== -->
      <div v-show="activeTab === 'subjects'">
        <!-- Subject/Teacher Filters -->
        <div class="bg-white rounded-xl shadow-md p-4 mb-4 border border-gray-100">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-w-xl">
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">فلتەر بە مامۆستا</label>
              <select v-model="selectedTeacher"
                class="w-full border-2 border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-violet-500">
                <option value="">هەموو مامۆستاکان</option>
                <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-600 mb-1">فلتەر بە بابەت</label>
              <select v-model="selectedSubject"
                class="w-full border-2 border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-violet-500">
                <option value="">هەموو بابەتەکان</option>
                <option v-for="s in subjectOptions" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>
          </div>
        </div>

        <div class="bg-white rounded-xl shadow-md overflow-hidden border border-gray-100">
          <div class="bg-gradient-to-l from-violet-50 to-purple-50 border-b border-gray-200 px-5 py-4 flex items-center gap-2">
            <span class="text-2xl">📚</span>
            <h2 class="text-lg font-bold text-gray-800">ئامارەی بابەتەکان</h2>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm text-right text-gray-700">
              <thead class="text-xs text-gray-600 bg-gray-50 border-b">
                <tr>
                  <th class="px-4 py-3 font-bold w-12">#</th>
                  <th class="px-4 py-3 font-bold">بابەت</th>
                  <th class="px-4 py-3 font-bold">مامۆستا</th>
                  <th class="px-4 py-3 font-bold text-center">دەرچوو</th>
                  <th class="px-4 py-3 font-bold text-center">کەوتوو</th>
                  <th class="px-4 py-3 font-bold text-center">کۆ</th>
                  <th class="px-4 py-3 font-bold">ڕێژەی دەرچوون</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="filteredSubjectStats.length === 0">
                  <td colspan="7" class="px-4 py-8 text-center text-gray-400 font-medium">هیچ داتایەک نییە</td>
                </tr>
                <tr v-for="(s, i) in filteredSubjectStats" :key="s.id" class="border-b last:border-b-0 hover:bg-violet-50/50 transition-colors">
                  <td class="px-4 py-3 font-bold text-center text-gray-500">{{ i + 1 }}</td>
                  <td class="px-4 py-3 font-semibold text-gray-900">{{ s.name }}</td>
                  <td class="px-4 py-3 text-gray-600">{{ s.teacher_name }}</td>
                  <td class="px-4 py-3 text-center">
                    <span class="bg-emerald-100 text-emerald-700 text-xs font-bold px-2 py-0.5 rounded-full">{{ s.passed }}</span>
                  </td>
                  <td class="px-4 py-3 text-center">
                    <span class="bg-rose-100 text-rose-700 text-xs font-bold px-2 py-0.5 rounded-full">{{ s.failed }}</span>
                  </td>
                  <td class="px-4 py-3 text-center font-semibold">{{ s.total }}</td>
                  <td class="px-4 py-3">
                    <div class="flex items-center gap-2">
                      <div class="flex-1 bg-gray-200 rounded-full h-3 overflow-hidden">
                        <div class="h-3 rounded-full transition-all duration-500"
                          :class="s.pass_pct >= 70 ? 'bg-emerald-500' : s.pass_pct >= 50 ? 'bg-amber-500' : 'bg-rose-500'"
                          :style="{ width: s.pass_pct + '%' }"></div>
                      </div>
                      <span class="text-xs font-bold w-12 text-left"
                        :class="s.pass_pct >= 70 ? 'text-emerald-600' : s.pass_pct >= 50 ? 'text-amber-600' : 'text-rose-600'">
                        {{ s.pass_pct }}%
                      </span>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </Layout>
</template>
