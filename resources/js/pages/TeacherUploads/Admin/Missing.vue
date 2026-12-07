<script setup>
import Layout from '@/layouts/AppLayout.vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const props = defineProps({
  missing: Array,
  departments: Array,
  types: Object,
  typeMeta: Object,
  filters: Object,
  windows: Array,
  classes: Array,
  subjects: Array,
  selectedWindow: Object,
  period: Object,
  stats: Object,
  serverNow: String,
  monthOptions: Array,
  available_periods: Array,
})

const page = usePage()
const expandedId = ref(null)

const form = reactive({
  department_id: props.filters?.department_id || '',
  type: props.filters?.type || 'weekly_plan',
  window_id: props.filters?.window_id || '',
  week: props.filters?.week || 'current',
  search: props.filters?.search || '',
  class_id: props.filters?.class_id || '',
  subject_id: props.filters?.subject_id || '',
  month: props.filters?.month || '',
  year: props.filters?.year || '',
  month_key: props.filters?.month ? `${props.filters.year}-${String(props.filters.month).padStart(2, '0')}` : '',
})

const isWeekly = computed(() => props.selectedWindow?.schedule_mode === 'weekly')

const departmentsList = computed(() => {
  return props.departments && props.departments.length > 0
    ? props.departments
    : (page.props.departments || page.props.nav_departments || [])
})

const filteredClasses = computed(() => {
  let list = props.classes || []
  if (form.department_id) {
    list = list.filter((c) => !c.department_id || String(c.department_id) === String(form.department_id))
  }
  return list
})

const filteredSubjects = computed(() => {
  let list = props.subjects || []
  if (form.department_id) {
    list = list.filter((s) => !s.department_id || String(s.department_id) === String(form.department_id))
  }
  if (form.class_id) {
    list = list.filter((subject) =>
      (subject.grade_ids || []).some((id) => String(id) === String(form.class_id))
    )
  }
  return list
})

watch(
  () => form.department_id,
  () => {
    if (form.class_id) {
      const stillValid = filteredClasses.value.some((c) => String(c.id) === String(form.class_id))
      if (!stillValid) form.class_id = ''
    }
    if (form.subject_id) {
      const stillValid = filteredSubjects.value.some((s) => String(s.id) === String(form.subject_id))
      if (!stillValid) form.subject_id = ''
    }
  }
)

watch(
  () => form.class_id,
  () => {
    if (!form.subject_id) return
    const stillValid = filteredSubjects.value.some((s) => String(s.id) === String(form.subject_id))
    if (!stillValid) form.subject_id = ''
  }
)

watch(
  () => props.filters,
  (newFilters) => {
    if (!newFilters) return
    form.department_id = newFilters.department_id || ''
    form.type = newFilters.type || 'weekly_plan'
    form.window_id = newFilters.window_id || ''
    form.week = newFilters.week || 'current'
    form.search = newFilters.search || ''
    form.class_id = newFilters.class_id || ''
    form.subject_id = newFilters.subject_id || ''
    form.month = newFilters.month || ''
    form.year = newFilters.year || ''
    form.month_key = newFilters.month ? `${newFilters.year}-${String(newFilters.month).padStart(2, '0')}` : ''
  },
  { deep: true }
)

onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

function applyFilters() {
  router.get(route('admin.teacher-uploads.missing'), {
    type: form.type,
    department_id: form.department_id || undefined,
    window_id: form.window_id || undefined,
    week: form.week || 'current',
    search: form.search || undefined,
    class_id: form.class_id || undefined,
    subject_id: form.subject_id || undefined,
    month: form.month || undefined,
    year: form.year || undefined,
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  })
}

function setType(type) {
  form.type = type
  form.window_id = ''
  applyFilters()
}

function setWeek(week) {
  form.week = week
  applyFilters()
}

function onDepartmentChange() {
  form.window_id = ''
  form.week = 'current'
  form.class_id = ''
  form.subject_id = ''
  applyFilters()
}

function onClassChange() {
  if (form.subject_id) {
    const stillValid = filteredSubjects.value.some((s) => String(s.id) === String(form.subject_id))
    if (!stillValid) form.subject_id = ''
  }
  applyFilters()
}

function onMonthChange() {
  form.week = 'current'
  
  if (form.month_key) {
    const selected = props.monthOptions?.find(m => m.value === form.month_key)
    if (selected) {
      form.month = selected.month
      form.year = selected.year
    }
  } else {
    form.month = ''
    form.year = ''
  }

  applyFilters()
}

function clearFilters() {
  router.get(route('admin.teacher-uploads.missing'), { type: form.type })
}

function typeLabel(type) {
  return props.types?.[type] || type
}

function toggleExpand(id) {
  expandedId.value = expandedId.value === id ? null : id
}

function statusBadge(row) {
  if (row.done_count === 0) return { text: 'هیچ نەنێردراوە', class: 'bg-red-100 text-red-700' }
  return { text: 'بەشێکی ماوە', class: 'bg-amber-100 text-amber-800' }
}
</script>

<template>
  <Layout>
    <Head title="نەنێردراوەکان" />

    <div class="p-2 md:p-4 pb-10" dir="rtl">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
        <div>
          <h2 class="text-xl md:text-2xl font-bold text-gray-800">⚠️ نەنێردراوەکان</h2>
          <p class="text-sm text-gray-500 mt-1">
            هەر بابەتێک جیاوازە — ئەگەر مامۆستا یەک بابەتی ناردبێت، هێشتا بابەتەکانی تر وەک نەنێردراو دەردەکەون.
            ناوی مامۆستا و ناوی بابەت لێرە دەردەکەون.
          </p>
        </div>
        <Link
          :href="route('admin.teacher-uploads.index')"
          class="bg-gray-600 text-white text-sm font-semibold px-4 py-2 rounded-lg hover:bg-gray-800 transition text-center"
        >
          گەڕانەوە  
        </Link>
      </div>

      <!-- Type tabs -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-2 mb-4">
        <button
          v-for="(label, type) in types"
          :key="type"
          type="button"
          class="border rounded-xl px-4 py-3 text-right transition"
          :class="form.type === type ? 'bg-gray-800 text-white border-gray-800' : 'bg-white hover:bg-gray-50'"
          @click="setType(type)"
        >
          <span class="font-bold text-sm">{{ typeMeta?.[type]?.icon }} {{ label }}</span>
        </button>
      </div>

      <!-- Filters -->
      <div class="bg-white border rounded-xl p-4 mb-4 flex flex-col gap-3">
        <!-- Top row: Search, Department, Class, Subject -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
          <input
            v-model="form.search"
            type="text"
            placeholder="گەڕان بە ناوی مامۆستا / بابەت..."
            class="border rounded-lg px-3 py-2 text-sm"
            @keyup.enter="applyFilters"
          />

          <select v-model="form.department_id" class="border rounded-lg px-3 py-2 text-sm" @change="onDepartmentChange">
            <option value="">هەموو بەشەکان (تێکەڵە)</option>
            <option v-for="dept in departmentsList" :key="dept.id" :value="dept.id">{{ dept.name }}</option>
          </select>

          <select v-model="form.class_id" class="border rounded-lg px-3 py-2 text-sm" @change="onClassChange">
            <option value="">هەموو قۆناغەکان</option>
            <option v-for="cls in filteredClasses" :key="cls.id" :value="cls.id">{{ cls.class_name }}</option>
          </select>

          <select v-model="form.subject_id" class="border rounded-lg px-3 py-2 text-sm" @change="applyFilters">
            <option value="">هەموو بابەتەکان</option>
            <option v-for="subject in filteredSubjects" :key="subject.id" :value="subject.id">
              {{ subject.name }}
            </option>
          </select>
        </div>

        <!-- Bottom row: Window, Month, Week, Buttons -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
          <select v-model="form.window_id" class="border rounded-lg px-3 py-2 text-sm" @change="applyFilters">
            <option value="">{{ form.department_id ? 'دوایین کاتی چالاک' : 'تێکەڵەی هەموو بەشەکان (گشتی)' }}</option>
            <option v-for="w in windows" :key="w.id" :value="w.id">
              {{ w.title }}
            </option>
          </select>

          <select v-model="form.month_key" class="border rounded-lg px-3 py-2 text-sm" @change="onMonthChange">
            <option value="">ئەم مانگە</option>
            <option v-for="m in monthOptions" :key="m.value" :value="m.value">{{ m.label }}</option>
          </select>
          
          <select
            v-if="isWeekly || selectedWindow?.schedule_mode === 'weekly' || windows.some(w => w.schedule_mode === 'weekly')"
            v-model="form.week"
            class="border rounded-lg px-3 py-2 text-sm"
            @change="applyFilters"
          >
            <option value="current">مەودای ئێستا (دواین)</option>
            <option v-if="!available_periods?.length" value="previous">هەفتەی پێشوو</option>
            <option v-for="p in available_periods" :key="p.starts_at" :value="p.starts_at">
              {{ p.label }}
            </option>
          </select>
          <div v-else></div> <!-- Placeholder for grid -->

          <div class="flex gap-2">
            <button type="button" class="flex-1 bg-blue-700 hover:bg-blue-800 transition text-white text-sm font-semibold rounded-lg px-3 py-2" @click="applyFilters">
              نوێکردنەوە
            </button>
            <button type="button" class="flex-1 bg-gray-500 hover:bg-gray-600 transition text-white text-sm font-semibold rounded-lg px-3 py-2" @click="clearFilters">
              ڕێکخستنەوە
            </button>
          </div>
        </div>
      </div>

      <!-- Period info -->
      <div v-if="selectedWindow" class="mb-4 bg-blue-50 border border-blue-200 rounded-xl p-4 text-sm">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
          <div>
            <p class="font-bold text-blue-900 text-base">{{ selectedWindow.title }}</p>
            <p class="text-blue-800 mt-1">
              {{ typeLabel(selectedWindow.type) }} —
              {{ selectedWindow.schedule_label }}
            </p>
            <p v-if="period" class="text-blue-700 mt-1 font-semibold">
              📅 مەودای پشکنین: {{ period.starts_at }} → {{ period.ends_at }}
            </p>
          </div>
          <div class="text-left md:text-right">
            <span
              class="inline-block text-xs px-2 py-1 rounded-full font-semibold"
              :class="selectedWindow.is_open_now ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
            >
              {{ selectedWindow.is_open_now ? 'ئێستا کراوەیە بۆ بارکردن' : 'کات داخراوە / تەواوبوو' }}
            </span>
            <p v-if="serverNow" class="text-xs text-blue-600 mt-1">ئێستا: {{ serverNow }}</p>
          </div>
        </div>
      </div>

      <div v-else class="mb-4 bg-red-50 border border-red-200 rounded-xl p-3 text-sm text-red-700">
        هیچ کاتی بارکردن بۆ ئەم جۆرە دانەنراوە.
        <Link :href="route('admin.teacher-uploads.index', { tab: 'windows' })" class="underline font-semibold mr-1">
          کاتی بارکردن زیاد بکە
        </Link>
      </div>

      <!-- Stats -->
      <div v-if="selectedWindow" class="grid grid-cols-2 md:grid-cols-4 gap-2 mb-4">
        <div class="bg-white border rounded-xl p-3 text-center">
          <p class="text-2xl font-bold text-red-600">{{ stats?.teachers_missing || 0 }}</p>
          <p class="text-xs text-gray-600 mt-1">مامۆستا ماوە</p>
        </div>
        <div class="bg-white border rounded-xl p-3 text-center">
          <p class="text-2xl font-bold text-amber-600">{{ stats?.subjects_missing || 0 }}</p>
          <p class="text-xs text-gray-600 mt-1">بابەت ماوە</p>
        </div>
        <div class="bg-white border rounded-xl p-3 text-center">
          <p class="text-2xl font-bold text-emerald-600">{{ stats?.teachers_done || 0 }}</p>
          <p class="text-xs text-gray-600 mt-1">تەواوکراو</p>
        </div>
        <div class="bg-white border rounded-xl p-3 text-center">
          <p class="text-2xl font-bold text-gray-700">{{ stats?.teachers_total || 0 }}</p>
          <p class="text-xs text-gray-600 mt-1">کۆی مامۆستایان</p>
        </div>
      </div>

      <!-- Empty -->
      <div
        v-if="selectedWindow && !missing?.length"
        class="bg-emerald-50 border border-emerald-200 rounded-xl p-6 text-center text-emerald-800"
      >
        ✅ هەموو مامۆستایان بۆ ئەم مەودایە فایلەکانیان ناردووە
      </div>

      <!-- Teacher cards -->
      <div v-else class="space-y-3">
        <div
          v-for="(row, idx) in missing"
          :key="row.id"
          class="bg-white border rounded-xl overflow-hidden shadow-sm"
        >
          <button
            type="button"
            class="w-full text-right p-4 hover:bg-gray-50 transition"
            @click="toggleExpand(row.id)"
          >
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2">
              <div>
                <p class="font-bold text-gray-800 text-base">
                  <span class="text-gray-400 font-normal ml-2">{{ idx + 1 }}.</span>
                  {{ row.name || row.email || ('مامۆستا #' + row.id) }}
                </p>
                <p v-if="row.email && row.name !== row.email" class="text-xs text-gray-500 mt-0.5">{{ row.email }}</p>
              </div>
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs px-2 py-1 rounded-full font-semibold" :class="statusBadge(row).class">
                  {{ statusBadge(row).text }}
                </span>
                <span class="text-xs bg-red-50 text-red-700 px-2 py-1 rounded-full font-semibold">
                  {{ row.missing_count }} بابەت ماوە
                </span>
                <span class="text-xs bg-emerald-50 text-emerald-700 px-2 py-1 rounded-full">
                  {{ row.done_count }}/{{ row.subjects_count }} نێردراو
                </span>
                <span class="text-gray-400 text-sm">{{ expandedId === row.id ? '▲' : '▼' }}</span>
              </div>
            </div>

            <div class="mt-3 flex flex-wrap gap-1.5">
              <span
                v-for="s in row.missing_subjects"
                :key="'m-' + s.id"
                class="bg-red-50 text-red-800 border border-red-100 text-xs px-2.5 py-1 rounded-lg inline-flex items-center gap-1"
              >
                <span>{{ s.name }}</span>
                <span v-if="!form.department_id && s.department_name" class="text-red-500 font-normal text-[11px]">
                  ({{ s.department_name }})
                </span>
              </span>
            </div>
          </button>

          <div v-if="expandedId === row.id" class="border-t bg-gray-50 px-4 py-3">
            <p class="text-xs font-semibold text-gray-600 mb-2">هەموو بابەتەکان:</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
              <div
                v-for="s in row.subjects"
                :key="s.id"
                class="flex items-center justify-between bg-white border rounded-lg px-3 py-2 text-sm"
              >
                <span>
                  <span class="font-semibold text-gray-800">{{ s.name }}</span>
                  <span v-if="!form.department_id && s.department_name" class="text-xs text-gray-500 mr-1.5 font-normal">
                    ({{ s.department_name }})
                  </span>
                  <span v-if="s.grade_name" class="text-xs text-blue-600 mr-1 font-normal">
                    [{{ s.grade_name }}]
                  </span>
                </span>
                <span
                  class="text-xs font-semibold px-2 py-0.5 rounded-full"
                  :class="s.uploaded ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'"
                >
                  {{ s.uploaded ? 'نێردراو ✅' : 'نەنێردراو' }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <p v-if="missing?.length" class="mt-4 text-sm text-gray-600">
        پیشاندراو: {{ missing.length }} مامۆستا —
        {{ missing.reduce((sum, r) => sum + r.missing_count, 0) }} بابەتی نەنێردراو
      </p>
    </div>
  </Layout>
</template>
