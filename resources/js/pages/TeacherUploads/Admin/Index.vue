<script setup>
import Layout from '@/layouts/AppLayout.vue'
import WindowsPanel from '@/pages/TeacherUploads/Admin/WindowsPanel.vue'
import DateRangePicker from '@/components/DateRangePicker.vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import axios from 'axios'

const props = defineProps({
  uploads: Object,
  pagination: String,
  filters: Object,
  departments: Array,
  educationYears: Array,
  types: Object,
  typeMeta: Object,
  counts: Object,
  teachers: Array,
  classes: Array,
  subjects: Array,
  currentEducationYear: String,
  windows: Array,
  weekdays: Object,
  tab: String,
  serverNow: String,
})

const page = usePage()
const showDeleteModal = ref(false)
const deleteTarget = ref(null)
const activeTab = ref(props.tab === 'windows' ? 'windows' : 'files')

const form = reactive({
  department_id: props.filters?.department_id || '',
  education_year: props.filters?.education_year || '',
  type: props.filters?.type || '',
  teacher_id: props.filters?.teacher_id || '',
  class_id: props.filters?.class_id || '',
  subject_id: props.filters?.subject_id || '',
  search: props.filters?.search || '',
  start_date: props.filters?.start_date || '',
  end_date: props.filters?.end_date || '',
})

onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.error || page.props.flash?.errors) {
    toast.error(page.props.flash.error || page.props.flash.errors)
  }
})

watch(
  () => page.props.flash,
  (flash) => {
    if (!flash) return
    if (flash.success) toast.success(flash.success)
    if (flash.error || flash.errors) toast.error(flash.error || flash.errors)
  },
  { deep: true }
)

watch(
  () => props.filters,
  (filters) => {
    if (!filters) return
    form.department_id = filters.department_id || ''
    form.education_year = filters.education_year || ''
    form.type = filters.type || ''
    form.teacher_id = filters.teacher_id || ''
    form.class_id = filters.class_id || ''
    form.subject_id = filters.subject_id || ''
    form.search = filters.search || ''
    form.start_date = filters.start_date || ''
    form.end_date = filters.end_date || ''
  },
  { deep: true }
)

watch(
  () => props.tab,
  (tab) => {
    activeTab.value = tab === 'windows' ? 'windows' : 'files'
  }
)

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

function setTab(tab) {
  activeTab.value = tab
  router.get(route('admin.teacher-uploads.index'), {
    tab,
    ...(tab === 'files' ? { ...form } : {}),
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  })
}

function applyFilters() {
  router.get(route('admin.teacher-uploads.index'), { tab: 'files', ...form }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  })
}

function setType(type) {
  form.type = type
  applyFilters()
}

function typeLabel(type) {
  return props.types?.[type] || type
}

function typeBadgeClass(type) {
  return {
    weekly_plan: 'bg-emerald-100 text-emerald-800',
    exam_paper: 'bg-blue-100 text-blue-800',
    lecture_program: 'bg-violet-100 text-violet-800',
  }[type] || 'bg-gray-100 text-gray-700'
}

function openDelete(upload) {
  deleteTarget.value = upload
  showDeleteModal.value = true
}

function closeDelete() {
  showDeleteModal.value = false
  deleteTarget.value = null
}

function confirmDelete() {
  if (!deleteTarget.value) return
  router.delete(route('admin.teacher-uploads.destroy', deleteTarget.value.id), {
    preserveScroll: true,
    onSuccess: () => closeDelete(),
    onError: () => toast.error('هەڵەیەک ڕویدا. دوبارە هەوڵ بدە!'),
  })
}

function clearFilters() {
  form.department_id = ''
  form.education_year = ''
  form.type = ''
  form.teacher_id = ''
  form.class_id = ''
  form.subject_id = ''
  form.search = ''
  form.start_date = ''
  form.end_date = ''
  applyFilters()
}

const isDownloading = ref(false)

async function downloadZip() {
  if (!form.start_date || !form.end_date) {
    toast.warning('تکایە سەرەتا مەودای بەروار دیاری بکە')
    return
  }

  isDownloading.value = true

  try {
    const params = {
      department_id: form.department_id,
      education_year: form.education_year,
      type: form.type,
      teacher_id: form.teacher_id,
      class_id: form.class_id,
      subject_id: form.subject_id,
      search: form.search,
      start_date: form.start_date,
      end_date: form.end_date,
    }

    const response = await axios.get(route('admin.teacher-uploads.download-zip'), {
      params,
      responseType: 'blob',
    })

    let filename = `teacher_uploads_${form.start_date}_to_${form.end_date}.zip`
    const disposition = response.headers?.['content-disposition'] || response.headers?.['Content-Disposition']
    if (disposition) {
      const match = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/)
      if (match && match[1]) {
        filename = match[1].replace(/['"]/g, '').trim()
      }
    }

    const blob = new Blob([response.data], { type: 'application/zip' })
    const downloadUrl = window.URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = downloadUrl
    link.setAttribute('download', filename)
    document.body.appendChild(link)
    link.click()
    link.remove()
    window.URL.revokeObjectURL(downloadUrl)

    toast.success('فایلەکانی ZIP بە سەرکەوتوویی داگیران')
  } catch (error) {
    let message = 'هەڵەیەک ڕوویدا لە کاتی داگرتنی فایلی ZIP'
    if (error.response?.data instanceof Blob) {
      try {
        const text = await error.response.data.text()
        const json = JSON.parse(text)
        if (json?.message) message = json.message
      } catch {
        // ignore JSON parse error
      }
    } else if (error.response?.data?.message) {
      message = error.response.data.message
    }
    toast.error(message)
  } finally {
    isDownloading.value = false
  }
}
</script>

<template>
  <Layout>
    <Head title="فایلەکان" />

    <div class="p-2 md:p-4 pb-10" dir="rtl">
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 my-2 mb-4">
        <div>
          <h2 class="text-gray-700 text-xl md:text-2xl font-bold">📁 فایلەکان</h2>
          <p class="text-sm text-gray-500 mt-1">بەڕێوەبردنی فایلەکان و کاتی بارکردن</p>
        </div>
        <div class="flex flex-wrap gap-2 items-center">
          <Link
            :href="route('admin.teacher-uploads.missing')"
            class="text-sm bg-amber-100 border border-amber-700 text-amber-900 px-3 py-1.5 rounded-lg hover:bg-amber-200"
          >
            ⚠️ نەنێردراوەکان
          </Link>
          <Link
            :href="route('admin.teacher-uploads.report')"
            class="text-sm bg-emerald-100 border border-emerald-700 text-emerald-900 px-3 py-1.5 rounded-lg hover:bg-emerald-200"
          >
            📊 ڕاپۆرتی مانگانە
          </Link>
          <p class="text-sm text-gray-500 bg-gray-100 border border-gray-200 px-3 py-1 rounded">ساڵی ئێستا: {{ currentEducationYear }}</p>
        </div>
      </div>

      <!-- Tabs -->
      <div class="flex gap-2 mb-4">
        <button
          type="button"
          class="px-4 py-2 rounded-lg text-sm font-semibold border transition"
          :class="activeTab === 'files' ? 'bg-gray-800 text-white border-gray-800' : 'bg-white text-gray-700 border-gray-200'"
          @click="setTab('files')"
        >
          📁 فایلەکان
        </button>
        <button
          type="button"
          class="px-4 py-2 rounded-lg text-sm font-semibold border transition"
          :class="activeTab === 'windows' ? 'bg-gray-800 text-white border-gray-800' : 'bg-white text-gray-700 border-gray-200'"
          @click="setTab('windows')"
        >
          ⏰ کاتی بارکردن
        </button>
      </div>

      <!-- Files tab -->
      <div v-show="activeTab === 'files'">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-2 mb-4">
          <button
            type="button"
            class="border rounded-xl px-3 py-3 text-right transition"
            :class="!form.type ? 'bg-gray-800 text-white border-gray-800' : 'bg-white hover:bg-gray-50'"
            @click="setType('')"
          >
            <div class="font-bold text-sm">هەموو جۆرەکان</div>
            <div class="text-xs mt-1 opacity-80">{{ counts?.all || 0 }} فایل</div>
          </button>
          <button
            v-for="(label, type) in types"
            :key="type"
            type="button"
            class="border rounded-xl px-3 py-3 text-right transition"
            :class="form.type === type
              ? ({
                  weekly_plan: 'bg-emerald-700 text-white border-emerald-700',
                  exam_paper: 'bg-blue-700 text-white border-blue-700',
                  lecture_program: 'bg-violet-700 text-white border-violet-700',
                }[type])
              : 'bg-white hover:bg-gray-50'"
            @click="setType(type)"
          >
            <div class="font-bold text-sm">{{ typeMeta[type]?.icon }} {{ label }}</div>
            <div class="text-xs mt-1 opacity-80">{{ counts?.[type] || 0 }} فایل</div>
          </button>
        </div>

        <div class="bg-white border rounded-xl p-3 mb-4 space-y-3">
          <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-7 gap-2 items-center">
            <input
              v-model="form.search"
              type="text"
              placeholder="گەڕان بە ناونیشان..."
              class="border rounded-lg px-2 py-2 text-sm focus:ring-1 focus:ring-blue-500 focus:outline-none"
              @keyup.enter="applyFilters"
            />
            <select v-model="form.department_id" class="border rounded-lg px-2 py-2 text-sm focus:ring-1 focus:ring-blue-500 focus:outline-none" @change="applyFilters">
              <option value="">هەموو بەشەکان</option>
              <option v-for="dept in departmentsList" :key="dept.id" :value="dept.id">{{ dept.name }}</option>
            </select>
            <select v-model="form.education_year" class="border rounded-lg px-2 py-2 text-sm focus:ring-1 focus:ring-blue-500 focus:outline-none" @change="applyFilters">
              <option value="">هەموو ساڵەکان</option>
              <option v-for="year in educationYears" :key="year" :value="year">{{ year }}</option>
            </select>
            <select v-model="form.teacher_id" class="border rounded-lg px-2 py-2 text-sm focus:ring-1 focus:ring-blue-500 focus:outline-none" @change="applyFilters">
              <option value="">هەموو مامۆستاکان</option>
              <option v-for="teacher in teachers" :key="teacher.id" :value="teacher.id">{{ teacher.name }}</option>
            </select>
            <select v-model="form.class_id" class="border rounded-lg px-2 py-2 text-sm focus:ring-1 focus:ring-blue-500 focus:outline-none" @change="applyFilters">
              <option value="">هەموو قۆناغەکان</option>
              <option v-for="cls in filteredClasses" :key="cls.id" :value="cls.id">{{ cls.class_name }}</option>
            </select>
            <select v-model="form.subject_id" class="border rounded-lg px-2 py-2 text-sm focus:ring-1 focus:ring-blue-500 focus:outline-none" @change="applyFilters">
              <option value="">هەموو بابەتەکان</option>
              <option v-for="subject in filteredSubjects" :key="subject.id" :value="subject.id">
                {{ subject.name }} 
              </option>
            </select>
            <div>
              <DateRangePicker
                v-model:startDate="form.start_date"
                v-model:endDate="form.end_date"
                placeholder="مەودای بەروار"
                class="w-full"
              />
            </div>
          </div>

          <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2 pt-2 border-t border-gray-100">
            <div class="flex gap-2">
              <button
                type="button"
                class="bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-lg px-4 py-2 transition cursor-pointer"
                @click="applyFilters"
              >
                🔍 فلتەر
              </button>
              <button
                type="button"
                class="bg-gray-600 hover:bg-gray-700 text-white text-sm font-medium rounded-lg px-4 py-2 transition cursor-pointer"
                @click="clearFilters"
              >
                ڕێکخستنەوە
              </button>
            </div>

            <div>
              <button
                type="button"
                :disabled="isDownloading"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-sm font-semibold rounded-lg px-4 py-2 transition shadow-sm cursor-pointer"
                :title="form.start_date && form.end_date ? 'داگرتنی فایلەکانی ئەم مەودایە بە یەک فایلی ZIP' : 'سەرەتا مەودای بەروار دیاری بکە'"
                @click="downloadZip"
              >
                <svg
                  v-if="isDownloading"
                  class="animate-spin h-4 w-4 text-white"
                  xmlns="http://www.w3.org/2000/svg"
                  fill="none"
                  viewBox="0 0 24 24"
                >
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span v-else>📥</span>
                <span>{{ isDownloading ? 'ئامادەکردنی ZIP...' : 'داگرتن بە ZIP' }}</span>
              </button>
            </div>
          </div>
        </div>

        <div class="hidden md:block bg-white rounded-xl border overflow-x-auto">
          <table class="w-full border-collapse text-sm">
            <thead class="bg-gray-700 text-white">
              <tr>
                <th class="p-3 text-right">ناونیشان</th>
                <th class="p-3 text-right">جۆر</th>
                <th class="p-3 text-right">بەش</th>
                <th class="p-3 text-right">مامۆستا</th>
                <th class="p-3 text-right">بابەت</th>
                <th class="p-3 text-right">قۆناغ</th>
                <th class="p-3 text-right">فایل</th>
                <th class="p-3 text-right">بەرواری بارکردن</th>
                <th class="p-3 text-right">ساڵ</th>
                <th class="p-3 text-center">کردار</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!uploads?.data?.length">
                <td colspan="10" class="p-6 text-center text-gray-500">هیچ تۆمارێک نییە</td>
              </tr>
              <tr
                v-for="upload in uploads?.data || []"
                :key="upload.id"
                class="border-t border-gray-200 hover:bg-gray-50"
              >
                <td class="p-3 font-semibold">{{ upload.title }}</td>
                <td class="p-3">
                  <span class="text-xs px-2 py-1 rounded-full font-semibold" :class="typeBadgeClass(upload.type)">
                    {{ typeLabel(upload.type) }}
                  </span>
                </td>
                <td class="p-3 text-gray-700">{{ upload.department?.name || '—' }}</td>
                <td class="p-3">{{ upload.teacher?.user?.name }}</td>
                <td class="p-3">
                  {{ upload.subject?.name }}
                  <span class="text-gray-500">({{ upload.subject?.subject_code }})</span>
                </td>
                <td class="p-3">{{ upload.grade?.class_name }}</td>
                <td class="p-3 truncate max-w-[140px]" :title="upload.original_name">{{ upload.original_name }}</td>
                <td class="p-3 text-gray-600">{{ upload.uploaded_at || upload.created_at }}</td>
                <td class="p-3">{{ upload.education_year }}</td>
                <td class="p-3">
                  <div class="flex justify-center gap-2">
                    <a
                      :href="route('admin.teacher-uploads.download', upload.id)"
                      class="bg-blue-600 text-white text-xs px-3 py-1 rounded hover:bg-blue-700"
                    >
                      داگرتن
                    </a>
                    <button
                      type="button"
                      class="bg-red-600 text-white text-xs px-3 py-1 rounded hover:bg-red-700"
                      @click="openDelete(upload)"
                    >
                      سڕینەوە
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="md:hidden space-y-3">
          <div
            v-for="upload in uploads?.data || []"
            :key="upload.id"
            class="bg-white border rounded-xl p-3"
          >
            <div class="flex items-start justify-between gap-2">
              <p class="font-bold text-gray-800">{{ upload.title }}</p>
              <span class="text-[11px] px-2 py-0.5 rounded-full font-semibold whitespace-nowrap" :class="typeBadgeClass(upload.type)">
                {{ typeLabel(upload.type) }}
              </span>
            </div>
            <div v-if="upload.department" class="text-xs text-blue-700 font-medium mt-1">
              {{ upload.department.name }}
            </div>
            <p class="text-sm text-gray-700 mt-1">{{ upload.teacher?.user?.name }}</p>
            <p class="text-sm text-gray-600">{{ upload.subject?.name }} — {{ upload.grade?.class_name }}</p>
            <p class="text-xs text-gray-500 mt-1">📅 {{ upload.uploaded_at || upload.created_at }} | {{ upload.education_year }}</p>
            <p class="text-xs truncate mt-1">📄 {{ upload.original_name }}</p>
            <div class="flex gap-2 mt-2">
              <a
                :href="route('admin.teacher-uploads.download', upload.id)"
                class="bg-blue-600 text-white text-xs px-3 py-1 rounded"
              >
                داگرتن
              </a>
              <button
                type="button"
                class="bg-red-600 text-white text-xs px-3 py-1 rounded"
                @click="openDelete(upload)"
              >
                سڕینەوە
              </button>
            </div>
          </div>
          <p v-if="!uploads?.data?.length" class="text-center text-gray-500 py-4">هیچ تۆمارێک نییە</p>
        </div>

        <div v-if="pagination" class="mt-4" v-html="pagination"></div>
      </div>

      <!-- Windows tab -->
      <div v-show="activeTab === 'windows'">
        <WindowsPanel
          :windows="windows || []"
          :departments="departmentsList || []"
          :types="types"
          :weekdays="weekdays || {}"
          :current-education-year="currentEducationYear"
          :server-now="serverNow"
        />
      </div>
    </div>

    <div
      v-if="showDeleteModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4"
      dir="rtl"
    >
      <div class="bg-white rounded-lg p-5 w-full max-w-md shadow-lg">
        <h3 class="font-bold text-lg mb-2">سڕینەوەی فایل</h3>
        <p class="text-sm text-gray-600 mb-4">
          دڵنیایت لە سڕینەوەی «{{ deleteTarget?.title }}»؟
        </p>
        <div class="flex justify-end gap-2">
          <button type="button" class="px-4 py-2 rounded bg-gray-200" @click="closeDelete">پاشگەزبوونەوە</button>
          <button type="button" class="px-4 py-2 rounded bg-red-600 text-white" @click="confirmDelete">سڕینەوە</button>
        </div>
      </div>
    </div>
  </Layout>
</template>
