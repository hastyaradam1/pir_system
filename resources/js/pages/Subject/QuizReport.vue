<script setup>
import { ref, computed, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'

const props = defineProps({
  rows: {
    type: Array,
    default: () => [],
  },
  departments: {
    type: Array,
    default: () => [],
  },
  classes: {
    type: Array,
    default: () => [],
  },
  groups: {
    type: Array,
    default: () => [],
  },
  academic_years: {
    type: Array,
    default: () => [],
  },
  summary: {
    type: Object,
    default: () => ({
      total_quizzes: 0,
      total_rows: 0,
      unique_subjects: 0,
      zero_quiz_count: 0,
      has_quiz_count: 0,
      average_quizzes: 0,
    }),
  },
  filters: {
    type: Object,
    default: () => ({
      year: '',
      season: 'all',
      department_id: 'all',
      class_id: 'all',
      status: 'all',
      max_group_quizzes: '',
      search: '',
    }),
  },
})

// Reactive filter parameters
const selectedYear = ref(props.filters.year || '')
const selectedSeason = ref(props.filters.season || 'all')
const selectedDepartment = ref(props.filters.department_id || 'all')
const selectedClass = ref(props.filters.class_id || 'all')
const selectedStatus = ref(props.filters.status || 'all')
const maxGroupQuizzes = ref(
  props.filters.max_group_quizzes !== undefined && props.filters.max_group_quizzes !== null
    ? props.filters.max_group_quizzes
    : ''
)
const searchQuery = ref(props.filters.search || '')

// Live search inside loaded records
const clientSearch = ref('')

// Table sorting state - defaulted to subject_code
const sortColumn = ref('subject_code')
const sortDirection = ref('asc')

// Pagination
const perPage = ref(50)
const currentPage = ref(1)

// Filter classes dropdown based on selected department
const filteredClasses = computed(() => {
  if (!selectedDepartment.value || selectedDepartment.value === 'all') {
    return props.classes
  }
  return props.classes.filter(
    (c) => String(c.department_id) === String(selectedDepartment.value)
  )
})

// When department changes, if selected class is no longer in that department, reset class
watch(selectedDepartment, (newDep) => {
  if (newDep !== 'all' && selectedClass.value !== 'all') {
    const exists = props.classes.some(
      (c) => String(c.department_id) === String(newDep) && String(c.id) === String(selectedClass.value)
    )
    if (!exists) {
      selectedClass.value = 'all'
    }
  }
})

// Execute server-side filter
function applyFilters() {
  currentPage.value = 1
  router.get(
    route('admin.quizzes.report'),
    {
      year: selectedYear.value,
      season: selectedSeason.value,
      department_id: selectedDepartment.value,
      class_id: selectedClass.value,
      status: selectedStatus.value,
      max_group_quizzes: maxGroupQuizzes.value !== '' ? maxGroupQuizzes.value : undefined,
      search: searchQuery.value,
    },
    {
      preserveState: true,
      preserveScroll: true,
    }
  )
}

// Reset filters to default
function resetFilters() {
  selectedYear.value = props.academic_years?.[0]?.value || ''
  selectedSeason.value = 'all'
  selectedDepartment.value = 'all'
  selectedClass.value = 'all'
  selectedStatus.value = 'all'
  maxGroupQuizzes.value = ''
  searchQuery.value = ''
  clientSearch.value = ''
  currentPage.value = 1

  router.get(
    route('admin.quizzes.report'),
    {},
    {
      preserveState: false,
    }
  )
}

// URL for printable Blade page
const printUrl = computed(() => {
  return route('admin.quizzes.report.print', {
    year: selectedYear.value,
    season: selectedSeason.value,
    department_id: selectedDepartment.value,
    class_id: selectedClass.value,
    status: selectedStatus.value,
    max_group_quizzes: maxGroupQuizzes.value !== '' ? maxGroupQuizzes.value : undefined,
    search: searchQuery.value,
  })
})

// Client filtered & sorted rows
const processedRows = computed(() => {
  let list = [...(props.rows || [])]

  // Filter by max_group_quizzes in client if user changes input directly
  if (maxGroupQuizzes.value !== '' && maxGroupQuizzes.value !== null && !isNaN(Number(maxGroupQuizzes.value))) {
    const threshold = Number(maxGroupQuizzes.value)
    list = list.filter((r) => {
      const counts = Object.values(r.group_counts || {})
      if (!counts.length) {
        return (Number(r.displayed_count) || 0) <= threshold
      }
      return counts.every((cnt) => (Number(cnt) || 0) <= threshold)
    })
  }

  // Client-side quick search filter
  if (clientSearch.value.trim()) {
    const q = clientSearch.value.trim().toLowerCase()
    list = list.filter(
      (r) =>
        (r.subject_name && r.subject_name.toLowerCase().includes(q)) ||
        (r.subject_code && String(r.subject_code).toLowerCase().includes(q)) ||
        (r.teacher_name && r.teacher_name.toLowerCase().includes(q)) ||
        (r.class_name && r.class_name.toLowerCase().includes(q)) ||
        (r.department_name && r.department_name.toLowerCase().includes(q)) ||
        (r.group_summary && r.group_summary.toLowerCase().includes(q))
    )
  }

  // Sorting
  list.sort((a, b) => {
    let valA = a[sortColumn.value]
    let valB = b[sortColumn.value]

    if (sortColumn.value === 'subject_code') {
      valA = Number(valA) || 0
      valB = Number(valB) || 0
      return sortDirection.value === 'asc' ? valA - valB : valB - valA
    }

    if (typeof valA === 'string') {
      const cmp = valA.localeCompare(valB || '', 'ku')
      return sortDirection.value === 'asc' ? cmp : -cmp
    } else {
      valA = Number(valA) || 0
      valB = Number(valB) || 0
      return sortDirection.value === 'asc' ? valA - valB : valB - valA
    }
  })

  return list
})

// Paginated subset of rows
const paginatedRows = computed(() => {
  if (perPage.value === 'all') return processedRows.value
  const limit = Number(perPage.value)
  const start = (currentPage.value - 1) * limit
  return processedRows.value.slice(start, start + limit)
})

const totalPages = computed(() => {
  if (perPage.value === 'all') return 1
  return Math.ceil(processedRows.value.length / Number(perPage.value)) || 1
})

function toggleSort(col) {
  if (sortColumn.value === col) {
    sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc'
  } else {
    sortColumn.value = col
    sortDirection.value = 'asc'
  }
}
</script>

<template>
  <Layout>
    <div class="p-3 md:p-6 bg-gray-50 min-h-screen text-gray-800" dir="rtl">
      
      <!-- Top Header -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 bg-white p-4 rounded-xl shadow-sm border border-gray-200">
        <div>
          <div class="flex items-center gap-2">
            <span class="text-2xl md:text-3xl">📊</span>
            <h1 class="text-xl md:text-2xl font-black text-gray-800">
              ڕاپۆرتی گشتی کویزەکان
            </h1>
          </div>
        </div>

        <!-- Action buttons -->
        <div class="flex items-center gap-2 flex-wrap">
          <!-- Print Button (Blade Page) -->
          <a
            :href="printUrl"
            target="_blank"
            class="bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs md:text-sm py-2.5 px-4 rounded-lg shadow-sm flex items-center gap-2 transition duration-200"
            title="چاپکردنی ڕاپۆرت وەک لاپەڕەی فەرمی"
          >
            <span>🖨️</span>
            <span>چاپکردن</span>
          </a>

          <!-- Back to Subjects -->
          <Link
            :href="route('subject.index')"
            class="bg-gray-700 hover:bg-gray-800 text-white font-semibold text-xs md:text-sm py-2.5 px-4 rounded-lg shadow-sm flex items-center gap-1.5 transition duration-200"
          >
            <span>↩️</span>
            <span>بابەتەکان</span>
          </Link>
        </div>
      </div>

      <!-- KPI Summary Cards -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 md:gap-4 mb-6">
        <!-- Total Quizzes -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-700 text-white p-4 rounded-xl shadow-sm">
          <div class="text-xs font-medium opacity-90">کۆی گشتی کویزەکان</div>
          <div class="text-2xl md:text-3xl font-extrabold mt-1">
            {{ summary.total_quizzes?.toLocaleString() }}
          </div>
          <div class="text-[11px] opacity-80 mt-1">لە ئەنجامی فلتەرکراودا</div>
        </div>

        <!-- Unique Subjects -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200">
          <div class="text-xs font-semibold text-gray-500">کۆی بابەتەکان</div>
          <div class="text-2xl md:text-3xl font-black text-gray-800 mt-1">
            {{ summary.unique_subjects?.toLocaleString() }}
          </div>
          <div class="text-[11px] text-gray-400 mt-1">بابەتی مامۆستایانی چالاک</div>
        </div>

        <!-- Has Quizzes -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-emerald-200 bg-emerald-50/40">
          <div class="text-xs font-semibold text-emerald-700">خاوەن کویز</div>
          <div class="text-2xl md:text-3xl font-black text-emerald-600 mt-1">
            {{ summary.has_quiz_count?.toLocaleString() }}
          </div>
          <div class="text-[11px] text-emerald-600/80 mt-1">بابەتی کویز بۆ کراو</div>
        </div>

        <!-- Zero Quizzes -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-rose-200 bg-rose-50/40">
          <div class="text-xs font-semibold text-rose-700">بێ کویز</div>
          <div class="text-2xl md:text-3xl font-black text-rose-600 mt-1">
            {{ summary.zero_quiz_count?.toLocaleString() }}
          </div>
          <div class="text-[11px] text-rose-600/80 mt-1">کویزیان تۆمار نەکراوە</div>
        </div>
      </div>

      <!-- Filters Section -->
      <div class="bg-white p-4 md:p-5 rounded-xl shadow-sm border border-gray-200 mb-6">
        <div class="flex items-center gap-2 mb-4 pb-2 border-b border-gray-100">
          <span class="text-lg">🔍</span>
          <h2 class="font-bold text-gray-700 text-sm md:text-base">فلتەرکردنی ڕاپۆرت</h2>
        </div>

        <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-7 gap-3">
          <!-- Year Filter -->
          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">
              ساڵی خوێندن
            </label>
            <select
              v-model="selectedYear"
              class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white"
            >
              <option value="all">هەموو ساڵەکان</option>
              <option
                v-for="y in academic_years"
                :key="y.value"
                :value="y.value"
              >
                {{ y.label }}
              </option>
            </select>
          </div>

          <!-- Season Filter -->
          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">
              وەرزی خوێندن
            </label>
            <select
              v-model="selectedSeason"
              class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white"
            >
              <option value="all">هەموو وەرزەکان</option>
              <option value="s1">وەرزی یەکەم</option>
              <option value="s2">وەرزی دووەم</option>
            </select>
          </div>

          <!-- Department Filter -->
          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">
              بەش
            </label>
            <select
              v-model="selectedDepartment"
              class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white"
            >
              <option value="all">هەموو بەشەکان</option>
              <option
                v-for="dept in departments"
                :key="dept.id"
                :value="dept.id"
              >
                {{ dept.name }}
              </option>
            </select>
          </div>

          <!-- Class Filter -->
          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">
              قۆناغ
            </label>
            <select
              v-model="selectedClass"
              class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white"
            >
              <option value="all">هەموو قۆناغەکان</option>
              <option
                v-for="c in filteredClasses"
                :key="c.id"
                :value="c.id"
              >
                {{ c.class_name }}
              </option>
            </select>
          </div>

          <!-- Status Filter -->
          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1">
              دۆخی کویز
            </label>
            <select
              v-model="selectedStatus"
              class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white"
            >
              <option value="all">هەموو</option>
              <option value="has_quizzes">خاوەن کویز</option>
              <option value="no_quizzes">بێ کویز</option>
            </select>
          </div>

          <!-- Max Group Quizzes Input (e.g. <= 3) -->
          <div>
            <label class="block text-xs font-bold text-gray-700 mb-1" title="نیشاندانی بابەتەکان ئەگەر هەر گرووپێکیان خاوەنی ئەم ژمارە کویزە یان کەمتر بێت">
             ژمارەی کویز
            </label>
            <div class="relative">
              <input
                v-model="maxGroupQuizzes"
                type="number"
                min="0"
                placeholder="زۆرترین کویز"
                class="w-full bg-gray-50 border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-500 focus:bg-white"
              />
              <span v-if="maxGroupQuizzes !== ''" @click="maxGroupQuizzes = ''" class="absolute left-2 top-2.5 text-xs text-gray-400 hover:text-gray-600 cursor-pointer">
                ✕
              </span>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="flex items-end gap-2">
            <button
              type="submit"
              class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-3 rounded-lg text-sm transition duration-200"
            >
              فلتەرکردن
            </button>
            <button
              type="button"
              @click="resetFilters"
              class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-2 px-3 rounded-lg text-sm transition duration-200"
              title="ڕێکخستنەوەی فلتەرەکان"
            >
              ڕێکخستنەوە
            </button>
          </div>
        </form>

        <!-- Search row -->
        <div class="mt-3 pt-3 border-t border-gray-100 flex items-center gap-2">
          <span class="text-xs text-gray-500 font-bold whitespace-nowrap">گەڕانی سەرەکی:</span>
          <input
            v-model="searchQuery"
            @keyup.enter="applyFilters"
            type="text"
            placeholder="ناوی بابەت، مامۆستا یان کۆد بنووسە و ئینتەر دابگرە..."
            class="flex-1 bg-gray-50 border border-gray-300 rounded-lg px-3 py-1.5 text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white"
          />
        </div>
      </div>

      <!-- Table Section -->
      <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        
        <!-- Table Top Controls -->
        <div class="p-3 md:p-4 border-b border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-3 bg-gray-50/50">
          <div class="flex items-center gap-2 w-full sm:w-auto">
            <input
              v-model="clientSearch"
              type="text"
              placeholder="⚡ خێرا لە خشتەکەدا بگەڕێ..."
              class="w-full sm:w-72 bg-white border border-gray-300 rounded-lg px-3 py-1.5 text-xs md:text-sm focus:ring-2 focus:ring-blue-500"
            />
            <span class="text-xs text-gray-500 whitespace-nowrap font-medium">
              {{ processedRows.length }} بابەت
            </span>
          </div>

          <!-- Active Threshold Badge if active -->
          <div v-if="maxGroupQuizzes !== '' && !isNaN(Number(maxGroupQuizzes))" class="text-xs bg-amber-50 text-amber-800 border border-amber-200 px-2.5 py-1 rounded-md font-semibold flex items-center gap-1.5">
            <span>⚠️ فلتەری چالاک:</span>
            <span>هەموو گرووپەکان &le; {{ maxGroupQuizzes }} کویز</span>
          </div>

          <!-- Rows per page selector -->
          <div class="flex items-center gap-2 text-xs text-gray-600">
            <label>نیشاندان بۆ هەر پەڕەیەک:</label>
            <select
              v-model="perPage"
              class="border border-gray-300 rounded p-1 text-xs bg-white"
            >
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
              <option value="all">هەموو</option>
            </select>
          </div>
        </div>

        <!-- Desktop Table View -->
        <div class="hidden md:block overflow-x-auto">
          <table class="w-full border-collapse text-right text-sm">
            <thead class="bg-gray-100 text-gray-700 font-bold border-b border-gray-200">
              <tr>
                <th class="p-3 text-center w-12">#</th>
                <th
                  @click="toggleSort('subject_name')"
                  class="p-3 cursor-pointer hover:bg-gray-200 transition"
                >
                  <div class="flex items-center justify-between">
                    <span>ناوی بابەت</span>
                    <span v-if="sortColumn === 'subject_name'">{{ sortDirection === 'asc' ? '▲' : '▼' }}</span>
                  </div>
                </th>
                <th
                  @click="toggleSort('subject_code')"
                  class="p-3 text-center w-16 cursor-pointer hover:bg-gray-200 transition"
                >
                  <div class="flex items-center justify-center gap-1">
                    <span>کۆد</span>
                    <span v-if="sortColumn === 'subject_code'">{{ sortDirection === 'asc' ? '▲' : '▼' }}</span>
                  </div>
                </th>
                <th
                  @click="toggleSort('department_name')"
                  class="p-3 cursor-pointer hover:bg-gray-200 transition"
                >
                  <div class="flex items-center justify-between">
                    <span>بەش</span>
                    <span v-if="sortColumn === 'department_name'">{{ sortDirection === 'asc' ? '▲' : '▼' }}</span>
                  </div>
                </th>
                <th
                  @click="toggleSort('class_name')"
                  class="p-3 cursor-pointer hover:bg-gray-200 transition"
                >
                  <div class="flex items-center justify-between">
                    <span>قۆناغ</span>
                    <span v-if="sortColumn === 'class_name'">{{ sortDirection === 'asc' ? '▲' : '▼' }}</span>
                  </div>
                </th>
                <th
                  @click="toggleSort('teacher_name')"
                  class="p-3 cursor-pointer hover:bg-gray-200 transition"
                >
                  <div class="flex items-center justify-between">
                    <span>مامۆستا</span>
                    <span v-if="sortColumn === 'teacher_name'">{{ sortDirection === 'asc' ? '▲' : '▼' }}</span>
                  </div>
                </th>
                <th class="p-3 text-center min-w-[200px]">
                  <span>کویزی گرووپەکان</span>
                </th>
                <th
                  v-if="selectedSeason === 'all' || selectedSeason === 's1'"
                  @click="toggleSort('s1_count')"
                  class="p-3 text-center w-24 cursor-pointer hover:bg-gray-200 transition"
                >
                  <div class="flex items-center justify-center gap-1">
                    <span>وەرزی ١</span>
                    <span v-if="sortColumn === 's1_count'">{{ sortDirection === 'asc' ? '▲' : '▼' }}</span>
                  </div>
                </th>
                <th
                  v-if="selectedSeason === 'all' || selectedSeason === 's2'"
                  @click="toggleSort('s2_count')"
                  class="p-3 text-center w-24 cursor-pointer hover:bg-gray-200 transition"
                >
                  <div class="flex items-center justify-center gap-1">
                    <span>وەرزی ٢</span>
                    <span v-if="sortColumn === 's2_count'">{{ sortDirection === 'asc' ? '▲' : '▼' }}</span>
                  </div>
                </th>
                <th
                  @click="toggleSort('displayed_count')"
                  class="p-3 text-center w-28 cursor-pointer hover:bg-gray-200 transition"
                >
                  <div class="flex items-center justify-center gap-1">
                    <span>کۆی گشتی</span>
                    <span v-if="sortColumn === 'displayed_count'">{{ sortDirection === 'asc' ? '▲' : '▼' }}</span>
                  </div>
                </th>
                <th class="p-3 text-center w-24">کردارەکان</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-gray-700">
              <tr
                v-for="(row, idx) in paginatedRows"
                :key="row.subject_id"
                class="hover:bg-blue-50/50 transition duration-150"
              >
                <td class="p-3 text-center text-xs text-gray-500 font-mono">
                  {{ perPage === 'all' ? idx + 1 : (currentPage - 1) * perPage + idx + 1 }}
                </td>
                <td class="p-3 font-semibold text-gray-800">
                  {{ row.subject_name }}
                </td>
                <td class="p-3 text-center font-mono text-xs text-gray-600">
                  {{ row.subject_code }}
                </td>
                <td class="p-3 text-gray-600 text-xs">
                  {{ row.department_name }}
                </td>
                <td class="p-3 font-medium text-gray-700">
                  {{ row.class_name }}
                </td>
                <td class="p-3 text-gray-700 font-medium">
                  {{ row.teacher_name }}
                </td>
                <!-- Groups Column (A=2, B=1, etc.) -->
                <td class="p-3 text-center">
                  <div class="flex flex-wrap items-center justify-center gap-1.5">
                    <template v-if="row.group_counts && Object.keys(row.group_counts).length">
                      <span
                        v-for="(cnt, grp) in row.group_counts"
                        :key="grp"
                        :class="[
                          'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-bold font-mono transition',
                          maxGroupQuizzes !== '' && Number(cnt) <= Number(maxGroupQuizzes)
                            ? 'bg-amber-100 text-amber-800 border border-amber-300'
                            : cnt > 0
                              ? 'bg-indigo-50 text-indigo-700 border border-indigo-200'
                              : 'bg-gray-100 text-gray-400 border border-gray-200'
                        ]"
                      >
                        <span class="text-gray-500">{{ grp }}</span>
                        <span class="text-gray-400">=</span>
                        <span :class="cnt > 0 ? 'text-indigo-800 font-extrabold' : 'text-gray-400'">{{ cnt }}</span>
                      </span>
                    </template>
                    <span v-else class="text-xs text-gray-400">—</span>
                  </div>
                </td>
                <td v-if="selectedSeason === 'all' || selectedSeason === 's1'" class="p-3 text-center">
                  <span
                    :class="[
                      'inline-block px-2.5 py-0.5 rounded-full text-xs font-bold',
                      row.s1_count > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-400',
                    ]"
                  >
                    {{ row.s1_count }}
                  </span>
                </td>
                <td v-if="selectedSeason === 'all' || selectedSeason === 's2'" class="p-3 text-center">
                  <span
                    :class="[
                      'inline-block px-2.5 py-0.5 rounded-full text-xs font-bold',
                      row.s2_count > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-400',
                    ]"
                  >
                    {{ row.s2_count }}
                  </span>
                </td>
                <td class="p-3 text-center">
                  <span
                    :class="[
                      'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-extrabold',
                      row.displayed_count > 0
                        ? 'bg-emerald-100 text-emerald-800 border border-emerald-300'
                        : 'bg-rose-100 text-rose-800 border border-rose-300',
                    ]"
                  >
                    <span v-if="row.displayed_count > 0">✓</span>
                    <span v-else>✗</span>
                    <span>{{ row.displayed_count }} کویز</span>
                  </span>
                </td>
                <td class="p-3 text-center">
                  <a
                    :href="route('admin.subject.quizzes', { subject: row.subject_id }) + (selectedYear !== 'all' && selectedYear ? '?year=' + selectedYear : '')"
                    target="_blank"
                    class="inline-flex items-center gap-1 bg-yellow-500 hover:bg-yellow-600 text-black text-xs font-semibold py-1 px-2 rounded shadow-sm transition"
                    title="بینینی کویزەکان لە پەڕەیەکی نوێ"
                  >
                    <span>📝</span>
                    <span>کویزەکان</span>
                  </a>
                </td>
              </tr>

              <!-- Empty State -->
              <tr v-if="!paginatedRows.length">
                <td colspan="11" class="text-center py-10 text-gray-500 bg-gray-50">
                  <div class="text-4xl mb-2">📭</div>
                  <div class="font-bold text-gray-700">هیچ بابەتێک نەدۆزرایەوە</div>
                  <div class="text-xs text-gray-400 mt-1">تکایە فلتەرەکان بگۆڕە یان ژمارەی کویزەکان زیاد بکە</div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Mobile Card View -->
        <div class="md:hidden divide-y divide-gray-200">
          <div
            v-for="(row, idx) in paginatedRows"
            :key="`m-${row.subject_id}-${idx}`"
            class="p-4 space-y-2.5 bg-white"
          >
            <div class="flex items-start justify-between gap-2">
              <div>
                <div class="font-bold text-gray-800 text-sm">
                  {{ row.subject_name }}
                </div>
                <div class="text-xs text-gray-500 mt-0.5">
                  کۆد: {{ row.subject_code }} | {{ row.department_name }}
                </div>
              </div>
              <span
                :class="[
                  'px-2 py-0.5 rounded text-xs font-bold whitespace-nowrap',
                  row.displayed_count > 0
                    ? 'bg-emerald-100 text-emerald-800'
                    : 'bg-rose-100 text-rose-800',
                ]"
              >
                {{ row.displayed_count }} کویز
              </span>
            </div>

            <div class="grid grid-cols-2 gap-2 text-xs pt-1 border-t border-gray-100">
              <div>
                <span class="text-gray-400">قۆناغ:</span>
                <span class="font-semibold text-gray-700 mr-1">{{ row.class_name }}</span>
              </div>
              <div>
                <span class="text-gray-400">مامۆستا:</span>
                <span class="font-semibold text-gray-700 mr-1">{{ row.teacher_name }}</span>
              </div>
              <!-- Groups breakdown -->
              <div class="col-span-2 bg-gray-50 p-2 rounded border border-gray-100">
                <span class="text-gray-500 font-bold block mb-1">کویزی گرووپەکان:</span>
                <div class="flex flex-wrap gap-1">
                  <span
                    v-for="(cnt, grp) in row.group_counts"
                    :key="grp"
                    class="bg-white border border-gray-200 px-2 py-0.5 rounded text-xs font-mono font-bold"
                  >
                    {{ grp }}={{ cnt }}
                  </span>
                </div>
              </div>
              <div v-if="selectedSeason === 'all'">
                <span class="text-gray-400">وەرزی ١:</span>
                <span class="font-bold text-gray-800 mr-1">{{ row.s1_count }}</span>
              </div>
              <div v-if="selectedSeason === 'all'">
                <span class="text-gray-400">وەرزی ٢:</span>
                <span class="font-bold text-gray-800 mr-1">{{ row.s2_count }}</span>
              </div>
            </div>

            <div class="pt-2 flex justify-end">
              <a
                :href="route('admin.subject.quizzes', { subject: row.subject_id }) + (selectedYear !== 'all' && selectedYear ? '?year=' + selectedYear : '')"
                target="_blank"
                class="bg-yellow-500 hover:bg-yellow-600 text-black text-xs font-semibold py-1 px-3 rounded flex items-center gap-1"
              >
                <span>📝</span>
                <span>بینینی کویزەکان</span>
              </a>
            </div>
          </div>

          <div v-if="!paginatedRows.length" class="text-center py-8 text-gray-500">
            هیچ بابەتێک نەدۆزرایەوە
          </div>
        </div>

        <!-- Pagination Controls -->
        <div
          v-if="perPage !== 'all' && totalPages > 1"
          class="p-4 border-t border-gray-200 bg-gray-50 flex items-center justify-between flex-wrap gap-2 text-xs"
        >
          <div class="text-gray-600">
            پەڕەی {{ currentPage }} لە {{ totalPages }} (کۆی گشتی: {{ processedRows.length }} بابەت)
          </div>

          <div class="flex items-center gap-1">
            <button
              :disabled="currentPage === 1"
              @click="currentPage--"
              class="px-3 py-1.5 rounded border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed font-semibold"
            >
              پێشتر
            </button>
            <span class="px-2 font-mono font-bold text-gray-700">
              {{ currentPage }} / {{ totalPages }}
            </span>
            <button
              :disabled="currentPage === totalPages"
              @click="currentPage++"
              class="px-3 py-1.5 rounded border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-40 disabled:cursor-not-allowed font-semibold"
            >
              دواتر
            </button>
          </div>
        </div>

      </div>

    </div>
  </Layout>
</template>
