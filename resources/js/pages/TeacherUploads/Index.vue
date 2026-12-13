<script setup>
import Layout from '@/layouts/AppLayout.vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const props = defineProps({
  teacher: Object,
  educationYear: String,
  subjects: Array,
  uploads: Object,
  counts: Object,
  types: Object,
  typeMeta: Object,
  filters: Object,
  windowStatuses: Object,
  pagination: String,
})

const page = usePage()
const deleteTarget = ref(null)
const showDeleteModal = ref(false)

const activeType = ref(props.filters?.type || 'weekly_plan')
const filterForm = reactive({
  subject_id: props.filters?.subject_id || '',
  search: props.filters?.search || '',
})

const meta = computed(() => props.typeMeta?.[activeType.value] || {})
const accent = computed(() => meta.value.accent || 'emerald')
const windowStatus = computed(() => props.windowStatuses?.[activeType.value] || { allowed: true })
const canUploadNow = computed(() => windowStatus.value.allowed !== false)

const panelClass = computed(() => ({
  emerald: 'border-emerald-200 bg-emerald-50/60',
  blue: 'border-blue-200 bg-blue-50/60',
  violet: 'border-violet-200 bg-violet-50/60',
}[accent.value]))

const buttonClass = computed(() => ({
  emerald: 'bg-emerald-700 hover:bg-emerald-800',
  blue: 'bg-blue-700 hover:bg-blue-800',
  violet: 'bg-violet-700 hover:bg-violet-800',
}[accent.value]))

const form = useForm({
  type: activeType.value,
  subject_ids: [],
  title: '',
  file: null,
})

watch(
  () => page.props.flash?.success,
  (value) => {
    if (value) toast.success(value)
  }
)

watch(
  () => page.props.flash?.errors,
  (value) => {
    if (value) toast.error(value)
  }
)


watch(activeType, (type) => {
  form.reset('subject_ids', 'title', 'file')
  form.type = type
  applyFilters()
})

watch(
  () => props.filters?.type,
  (type) => {
    if (type && type !== activeType.value) {
      activeType.value = type
    }
  }
)

function switchType(type) {
  activeType.value = type
}

function applyFilters() {
  router.get(route('teacher.uploads.index'), {
    type: activeType.value,
    subject_id: filterForm.subject_id || undefined,
    search: filterForm.search || undefined,
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  })
}

function clearFilters() {
  filterForm.subject_id = ''
  filterForm.search = ''
  applyFilters()
}

function onFileSelected(event) {
  form.file = event.target.files?.[0] || null
}

function submitUpload() {
  if (!canUploadNow.value) {
    toast.error(windowStatus.value.message || 'کاتی بارکردن داخراوە')
    return
  }
  form.type = activeType.value
  form.post(route('teacher.uploads.store'), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      form.reset('subject_ids', 'title', 'file')
      form.type = activeType.value
      const input = document.getElementById('upload-file-input')
      if (input) input.value = ''
    },
    onError: (errors) => {
      const first = Object.values(errors)[0]
      toast.error(first || 'هەڵەیەک ڕویدا لە کاتی بارکردن')
    },
  })
}

function subjectStages(upload) {
  const grades = upload.subject?.grades
  if (grades?.length) {
    return grades.map((g) => g.class_name).join(', ')
  }
  return upload.grade?.class_name || '—'
}

function getSubjectDisplayName(subject) {
  if (!subject) return ''
  if (subject.grades?.length) {
    return `${subject.name} - ${subject.grades.map(g => g.class_name).join(', ')}`
  }
  if (subject.grade?.class_name) {
    return `${subject.name} - ${subject.grade.class_name}`
  }
  return subject.name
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
  router.delete(route('teacher.uploads.destroy', deleteTarget.value.id), {
    preserveScroll: true,
    onSuccess: () => closeDelete(),
    onError: () => toast.error('هەڵەیەک ڕویدا. دوبارە هەوڵ بدە!'),
  })
}
</script>

<template>
  <Layout>
    <Head title="بارکردنی فایلەکان" />

    <div class="block w-full max-w-7xl mx-auto mt-4 px-2 md:px-6 lg:px-12 md:mt-6 pb-10" dir="rtl">
      <div class="flex items-center justify-between gap-3 mb-5">
        <div>
          <h1 class="text-gray-800 font-bold text-lg md:text-2xl">📤 بارکردنی فایلەکان</h1>
        </div>
        <Link
          :href="route('home')"
          class="bg-gray-600 text-white text-sm font-semibold px-4 py-2 rounded-lg hover:bg-gray-800 text-center whitespace-nowrap"
        >
          گەڕانەوە
        </Link>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mb-5">
        <button
          v-for="(label, type) in types"
          :key="type"
          type="button"
          class="border rounded-xl px-4 py-3 text-right transition"
          :class="activeType === type
            ? ({
                weekly_plan: 'bg-emerald-700 text-white border-emerald-700',
                exam_paper: 'bg-blue-700 text-white border-blue-700',
                lecture_program: 'bg-violet-700 text-white border-violet-700',
              }[type])
            : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
          @click="switchType(type)"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="font-bold text-sm md:text-base">
              {{ typeMeta[type]?.icon }} {{ label }}
            </span>
            <span
              class="text-xs px-2 py-0.5 rounded-full"
              :class="activeType === type ? 'bg-white/20' : 'bg-gray-100 text-gray-600'"
            >
              {{ counts?.[type] || 0 }}
            </span>
          </div>
        </button>
      </div>

      <div class="border rounded-2xl p-4 md:p-5 mb-5 shadow-sm" :class="panelClass">
        <div class="mb-4">
          <h2 class="font-bold text-gray-800 text-lg">
            {{ meta.icon }} بارکردنی {{ meta.label }}
          </h2>
          <p class="text-sm text-gray-600 mt-1">{{ meta.hint }}</p>

          <div
            v-if="windowStatus.window || windowStatus.message"
            class="mt-3 text-sm rounded-lg px-3 py-2"
            :class="canUploadNow
              ? 'bg-white/80 border border-emerald-200 text-emerald-800'
              : 'bg-red-50 border border-red-200 text-red-700'"
          >
            <template v-if="canUploadNow && windowStatus.period">
              ✅ کاتی بارکردن کراوەیە:
              {{ windowStatus.period.starts_at }} → {{ windowStatus.period.ends_at }}
              <span v-if="windowStatus.window?.title"> ({{ windowStatus.window.title }})</span>
            </template>
            <template v-else-if="canUploadNow">
              ✅ دەتوانیت باربکەیت
            </template>
            <template v-else>
              ⛔ {{ windowStatus.message || 'کاتی بارکردن داخراوە' }}
              <span v-if="windowStatus.period">
                — دوا مەودا: {{ windowStatus.period.starts_at }} → {{ windowStatus.period.ends_at }}
              </span>
            </template>
          </div>
        </div>

        <form class="grid grid-cols-1 md:grid-cols-2 gap-3" @submit.prevent="submitUpload">
          <fieldset :disabled="!canUploadNow" class="contents">
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">ناونیشان *</label>
            <input
              v-model="form.title"
              type="text"
              class="w-full border rounded-lg px-3 py-2 text-sm bg-white"
              :placeholder="meta.titlePlaceholder"
              required
            />
            <p v-if="form.errors.title" class="text-xs text-red-600 mt-1">{{ form.errors.title }}</p>
          </div>

          <div class="md:col-span-2">
            <label class="block text-sm font-semibold text-gray-700 mb-2">بابەت هەڵبژێرە *</label>
            <div class="flex flex-wrap gap-2">
              <label 
                v-for="subject in subjects" 
                :key="subject.id" 
                class="cursor-pointer border rounded-xl px-4 py-2 text-sm transition-all flex items-center gap-2 select-none"
                :class="form.subject_ids.includes(subject.id) 
                  ? 'bg-blue-50 border-blue-600 text-blue-800 shadow-sm font-medium' 
                  : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50 hover:border-blue-300'"
              >
                <input type="checkbox" :value="subject.id" v-model="form.subject_ids" class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                <span>{{ getSubjectDisplayName(subject) }}</span>
              </label>
            </div>
            <p v-if="form.errors.subject_ids" class="text-xs text-red-600 mt-1">{{ form.errors.subject_ids }}</p>
          </div>

          <div class="md:col-span-2">
            <label class="block text-sm font-semibold text-gray-700 mb-1">فایل *</label>
            <input
              id="upload-file-input"
              type="file"
              accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.ppt,.pptx,.zip,.rar,.7z"
              class="w-full border rounded-lg px-3 py-2 text-sm bg-white"
              required
              @change="onFileSelected"
            />
            <p class="text-[11px] text-gray-500 mt-1">PDF, DOC, DOCX, JPG, PNG, PPT, PPTX, ZIP, RAR, 7Z — تا ٥٠MB</p>
            <p v-if="form.errors.file" class="text-xs text-red-600 mt-1">{{ form.errors.file }}</p>
          </div>

          <div class="md:col-span-2 flex justify-end">
            <button
              type="submit"
              class="text-white text-sm font-semibold px-5 py-2.5 rounded-lg transition disabled:opacity-60 disabled:cursor-not-allowed"
              :class="buttonClass"
              :disabled="form.processing || !canUploadNow || form.subject_ids.length === 0"
            >
              {{ form.processing ? 'بارکردن...' : '➕ بارکردنی فایل' }}
            </button>
          </div>
          </fieldset>
        </form>
      </div>

      <div class="bg-white border rounded-xl p-3 mb-4 grid grid-cols-1 md:grid-cols-3 gap-2">
        <input
          v-model="filterForm.search"
          type="text"
          placeholder="گەڕان بە ناونیشان..."
          class="border rounded-lg px-3 py-2 text-sm"
          @keyup.enter="applyFilters"
        />
        <select v-model="filterForm.subject_id" class="border rounded-lg px-3 py-2 text-sm">
          <option value="">هەموو بابەتەکان</option>
          <option v-for="subject in subjects" :key="subject.id" :value="subject.id">
            {{ getSubjectDisplayName(subject) }}
          </option>
        </select>
        <div class="flex gap-2">
          <button type="button" class="flex-1 bg-gray-800 text-white text-sm rounded-lg px-3 py-2" @click="applyFilters">
            فلتەر
          </button>
          <button type="button" class="flex-1 bg-gray-200 text-gray-700 text-sm rounded-lg px-3 py-2" @click="clearFilters">
            پاککردنەوە
          </button>
        </div>
      </div>

      <div class="bg-white border rounded-xl overflow-hidden">
        <div class="px-4 py-3 border-b bg-gray-50 flex items-center justify-between">
          <h3 class="font-bold text-gray-800">فایلە بارکراوەکان — {{ meta.label }}</h3>
          <span class="text-xs text-gray-500">{{ uploads?.total || 0 }} فایل</span>
        </div>

        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-sm border-collapse">
            <thead class="bg-gray-700 text-white">
              <tr>
                <th class="p-3 text-right">ناونیشان</th>
                <th class="p-3 text-right">بابەت</th>
                <th class="p-3 text-right">قۆناغ</th>
                <th class="p-3 text-right">فایل</th>
                <th class="p-3 text-right">بەرواری بارکردن</th>
                <th class="p-3 text-center">کردار</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="!uploads?.data?.length">
                <td colspan="6" class="p-6 text-center text-gray-500">هیچ فایلێک بۆ ئەم جۆرە نییە</td>
              </tr>
              <tr
                v-for="upload in uploads?.data || []"
                :key="upload.id"
                class="border-t hover:bg-gray-50"
              >
                <td class="p-3 font-semibold text-gray-800">{{ upload.title }}</td>
                <td class="p-3">
                  {{ upload.subject?.name }}
            
                </td>
                <td class="p-3">{{ subjectStages(upload) }}</td>
                <td class="p-3 truncate max-w-[160px]" :title="upload.original_name">
                  {{ upload.original_name }}
                </td>
                <td class="p-3 text-gray-600">{{ upload.uploaded_at || upload.created_at }}</td>
                <td class="p-3">
                  <div class="flex justify-center gap-2">
                    <a
                      :href="route('teacher.uploads.download', upload.id)"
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

        <div class="md:hidden divide-y">
          <div v-for="upload in uploads?.data || []" :key="upload.id" class="p-3">
            <p class="font-bold text-gray-800">{{ upload.title }}</p>
            <p class="text-sm text-gray-600 mt-1">
              {{ upload.subject?.name }} — {{ subjectStages(upload) }}
            </p>
            <p class="text-xs text-gray-500 mt-1">📅 {{ upload.uploaded_at || upload.created_at }}</p>
            <p class="text-xs truncate mt-1">📄 {{ upload.original_name }}</p>
            <div class="flex gap-2 mt-2">
              <a
                :href="route('teacher.uploads.download', upload.id)"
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
          <p v-if="!uploads?.data?.length" class="p-4 text-center text-gray-500">هیچ فایلێک نییە</p>
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-4" v-html="pagination"></div>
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
