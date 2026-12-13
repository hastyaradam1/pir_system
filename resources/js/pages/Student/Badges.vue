<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import axios from 'axios'
import { toPng } from 'html-to-image'
import JSZip from 'jszip'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import Layout from '@/layouts/AppLayout.vue'

interface GradeItem {
  id: number
  class_name: string
  class_numeric?: number | null
  department_id?: number | null
}

interface DepartmentItem {
  id: number
  name: string
  slug?: string
}

interface StudentBadgeItem {
  id: number
  name: string
  class_id: number
  department_id?: number | null
  zh_tomar?: string | null
  serial_number?: string | null
  phone_number?: string | null
  gender?: string | null
  blood_group?: string | null
  badge_photo?: string | null
  badge_photo_url?: string | null
  group?: string | null
  class?: GradeItem | null
  department?: DepartmentItem | null
}

const props = defineProps<{
  students: StudentBadgeItem[]
  stageOneGrades: GradeItem[]
  allGrades: GradeItem[]
  requiredStageOptions?: GradeItem[]
  departments: DepartmentItem[]
  bloodGroups: string[]
  requiredStageIds?: number[]
  selectedDepartmentId?: number | null
  defaults: {
    institute_name: string
    academic_year: string
    issue_date?: string
    expiry_date: string
    brand_code: string
    brand_subtext: string
  }
  filters: {
    class_id?: number | null
    group?: string
    search?: string
    stage_scope?: string
  }
}>()

// Local reactive copy so blood group & photo updates reflect immediately
const localStudents = ref<StudentBadgeItem[]>(props.students.map((s) => ({ ...s })))

const stageScope = ref<string>(props.filters.stage_scope || 'stage_one')
const selectedClassId = ref<string>(props.filters.class_id ? String(props.filters.class_id) : '')
const selectedGroup = ref<string>(props.filters.group || '')
const searchQuery = ref<string>(props.filters.search || '')

// Customizable badge fields matching the exact sketch
const instituteName = ref<string>(props.defaults.institute_name)
const academicYear = ref<string>(props.defaults.academic_year)
const issueDate = ref<string>(props.defaults.issue_date || '2026/10/01')
const expiryDate = ref<string>(props.defaults.expiry_date)
const brandCode = ref<string>(props.defaults.brand_code)
const brandSubtext = ref<string>(props.defaults.brand_subtext)

const theme = ref<'navy' | 'emerald' | 'royal' | 'crimson'>('navy')
const cardSize = ref<'cr80' | 'medium' | 'large'>('cr80')
const orientation = ref<'portrait' | 'landscape'>('portrait')
const showLogos = ref<boolean>(true)
const showCutMarks = ref<boolean>(true)

const selectedIds = ref<number[]>(localStudents.value.map((s) => s.id))
const activePreviewId = ref<number | null>(localStudents.value[0]?.id ?? null)
const savingStudentId = ref<number | null>(null)
const uploadingPhotoId = ref<number | null>(null)
const statusMessage = ref<string>('')
const errorMessage = ref<string>('')
const badgePreviewRef = ref<HTMLElement | null>(null)
const isExportingPng = ref<boolean>(false)
const isExportingBulk = ref<boolean>(false)
const bulkExportProgress = ref<{ current: number; total: number }>({ current: 0, total: 0 })

const selectedRequiredStageIds = ref<number[]>(
  (props.requiredStageIds ?? []).map((id) => Number(id)).filter((id) => id > 0 && id !== 10),
)
const isSavingRequiredStages = ref<boolean>(false)
const showRequiredStagesModal = ref<boolean>(false)

const requiredStagesList = computed<GradeItem[]>(() => {
  const source = props.requiredStageOptions ?? props.allGrades
  return source.filter((g) => Number(g.id) !== 10)
})

function toggleRequiredStage(stageId: number) {
  const id = Number(stageId)
  if (selectedRequiredStageIds.value.includes(id)) {
    selectedRequiredStageIds.value = selectedRequiredStageIds.value.filter((item) => item !== id)
  } else {
    selectedRequiredStageIds.value = [...selectedRequiredStageIds.value, id]
  }
}

async function saveRequiredStages() {
  isSavingRequiredStages.value = true
  try {
    const res = await axios.post(route('admin.student-badges.update-required-stages'), {
      stage_ids: selectedRequiredStageIds.value,
    })
    selectedRequiredStageIds.value = (res.data.requiredStageIds ?? []).map((id: number | string) => Number(id))
    showRequiredStagesModal.value = false
    flashStatus('قۆناغە داواکراوەکانی تۆمارکردنی وێنە و گروپی خوێن پاشەکەوت کران.')
    selectedClassId.value = ''
    applyFilters()
  } catch (err: any) {
    flashError(err?.response?.data?.message || 'هەڵە لە پاشەکەوتکردنی قۆناغە داواکراوەکان.')
  } finally {
    isSavingRequiredStages.value = false
  }
}

const activeGradesList = computed(() =>
  stageScope.value === 'stage_one' ? props.stageOneGrades : props.allGrades,
)

const selectedStudents = computed(() => {
  const idSet = new Set(selectedIds.value)
  return localStudents.value.filter((s) => idSet.has(s.id))
})

const activePreviewStudent = computed<StudentBadgeItem | null>(() => {
  if (activePreviewId.value !== null) {
    const found = localStudents.value.find((s) => s.id === activePreviewId.value)
    if (found) return found
  }
  return selectedStudents.value[0] || localStudents.value[0] || null
})

const allVisibleSelected = computed(() => {
  if (!localStudents.value.length) return false
  return localStudents.value.every((s) => selectedIds.value.includes(s.id))
})

function cleanDepartmentName(name?: string | null): string {
  const raw = (name || '').trim()
  if (!raw) return 'بەشی زانستی'
  const cleaned = raw
    .replace(/\s*[-–—]\s*(بەیانی|ئێوارە)\s*$/u, '')
    .replace(/\s+(بەیانی|ئێوارە)\s*$/u, '')
    .trim()
  return cleaned || raw
}

const palettes = {
  navy: {
    label: 'نیلی و زێڕین',
    primary: '#0f2a4a',
    primaryDark: '#07172b',
    accent: '#c59b27',
    accentLight: '#fde68a',
    tint: '#f0f5fb',
    borderSoft: '#cbd9ec',
  },
  emerald: {
    label: 'زموڕودی و زێڕین',
    primary: '#0b4635',
    primaryDark: '#05271d',
    accent: '#c59b27',
    accentLight: '#fde68a',
    tint: '#eefaf5',
    borderSoft: '#b9e4d3',
  },
  royal: {
    label: 'ڕۆیاڵ ئیندیگۆ',
    primary: '#1e1b4b',
    primaryDark: '#0f0d2e',
    accent: '#38bdf8',
    accentLight: '#bae6fd',
    tint: '#f1f3ff',
    borderSoft: '#c7d2fe',
  },
  crimson: {
    label: 'بۆردۆی فەرمی',
    primary: '#6b1229',
    primaryDark: '#3d0816',
    accent: '#c59b27',
    accentLight: '#fde68a',
    tint: '#fdf2f4',
    borderSoft: '#f3c6cf',
  },
} as const

const currentPalette = computed(() => palettes[theme.value])

const page = usePage()

const showFlashMessage = () => {
  const flash = page.props.flash as any
  if (flash?.success) {
    toast.success(flash.success)
  }
  if (flash?.error) {
    toast.error(flash.error)
  }
  if (flash?.errors) {
    toast.error(flash.errors)
  }
}

watch(
  () => page.props.flash,
  () => {
    showFlashMessage()
  },
  { deep: true, immediate: true },
)

function flashStatus(msg: string) {
  errorMessage.value = ''
  statusMessage.value = msg
  toast.success(msg)
  window.setTimeout(() => {
    if (statusMessage.value === msg) statusMessage.value = ''
  }, 2400)
}

function flashError(msg: string) {
  statusMessage.value = ''
  errorMessage.value = msg
  toast.error(msg)
  window.setTimeout(() => {
    if (errorMessage.value === msg) errorMessage.value = ''
  }, 3500)
}

function applyFilters() {
  router.get(
    route('admin.student-badges.index'),
    {
      stage_scope: stageScope.value,
      class_id: selectedClassId.value || undefined,
      group: selectedGroup.value || undefined,
      search: searchQuery.value.trim() || undefined,
    },
    {
      preserveState: false,
      preserveScroll: true,
    },
  )
}

function resetFilters() {
  stageScope.value = 'stage_one'
  selectedClassId.value = ''
  selectedGroup.value = ''
  searchQuery.value = ''
  router.get(route('admin.student-badges.index'), { stage_scope: 'stage_one' })
}

function toggleStudent(id: number) {
  if (selectedIds.value.includes(id)) {
    selectedIds.value = selectedIds.value.filter((item) => item !== id)
  } else {
    selectedIds.value = [...selectedIds.value, id]
  }
}

function toggleSelectAll() {
  if (allVisibleSelected.value) {
    selectedIds.value = []
  } else {
    selectedIds.value = localStudents.value.map((s) => s.id)
  }
}

function selectForPreview(student: StudentBadgeItem) {
  activePreviewId.value = student.id
}

async function updateBloodGroup(student: StudentBadgeItem, bloodGroup: string) {
  savingStudentId.value = student.id
  try {
    const res = await axios.post(route('admin.student-badges.update-info', { student: student.id }), {
      blood_group: bloodGroup || null,
    })
    student.blood_group = res.data.blood_group
    flashStatus(`گروپی خوێنی ${student.name} پاشەکەوت کرا.`)
  } catch (err: any) {
    flashError(err?.response?.data?.message || 'هەڵە لە پاشەکەوتکردنی گروپی خوێن.')
  } finally {
    savingStudentId.value = null
  }
}

async function handlePhotoUpload(student: StudentBadgeItem, event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return

  uploadingPhotoId.value = student.id
  try {
    const formData = new FormData()
    formData.append('photo', file)

    const res = await axios.post(
      route('admin.student-badges.update-info', { student: student.id }),
      formData,
      { headers: { 'Content-Type': 'multipart/form-data' } },
    )

    student.badge_photo = res.data.badge_photo
    student.badge_photo_url = res.data.badge_photo_url
    activePreviewId.value = student.id
    flashStatus(`وێنەی ${student.name} بە سەرکەوتوویی بارکرا.`)
  } catch (err: any) {
    flashError(err?.response?.data?.message || 'هەڵە لە بارکردنی وێنەکە.')
  } finally {
    uploadingPhotoId.value = null
    input.value = ''
  }
}

async function removePhoto(student: StudentBadgeItem) {
  uploadingPhotoId.value = student.id
  try {
    await axios.delete(route('admin.student-badges.delete-photo', { student: student.id }))
    student.badge_photo = null
    student.badge_photo_url = null
    flashStatus(`وێنەی ${student.name} سڕایەوە.`)
  } catch (err: any) {
    flashError(err?.response?.data?.message || 'هەڵە لە سڕینەوەی وێنەکە.')
  } finally {
    uploadingPhotoId.value = null
  }
}

async function waitForBadgeRender(el: HTMLElement): Promise<void> {
  await nextTick()
  await new Promise<void>((resolve) => requestAnimationFrame(() => requestAnimationFrame(() => resolve())))
  const images = Array.from(el.querySelectorAll('img'))
  await Promise.all(
    images.map((img) => {
      if (img.complete && img.naturalWidth > 0) return Promise.resolve()
      return new Promise<void>((resolve) => {
        const done = () => {
          img.removeEventListener('load', done)
          img.removeEventListener('error', done)
          resolve()
        }
        img.addEventListener('load', done, { once: true })
        img.addEventListener('error', done, { once: true })
        window.setTimeout(done, 4000)
      })
    }),
  )
}

function buildBadgeFilename(student: StudentBadgeItem, usedNames: Set<string>): string {
  const idPart = (student.serial_number || String(student.id)).toString().trim()
  const cleanName = (student.name || '')
    .trim()
    .replace(/[\\/:*?"<>|]+/g, '')
    .replace(/\s+/g, '_')
  const base = cleanName ? `${idPart}-${cleanName}` : `badge-${idPart}`
  let candidate = `${base}.png`
  let counter = 2
  while (usedNames.has(candidate)) {
    candidate = `${base}-${counter}.png`
    counter++
  }
  usedNames.add(candidate)
  return candidate
}

async function downloadPreviewPng() {
  if (!badgePreviewRef.value || !activePreviewStudent.value || isExportingBulk.value) return
  isExportingPng.value = true
  try {
    const dataUrl = await toPng(badgePreviewRef.value, {
      cacheBust: true,
      pixelRatio: 4,
      backgroundColor: '#ffffff',
    })
    const link = document.createElement('a')
    link.download = `badge-${activePreviewStudent.value.serial_number || activePreviewStudent.value.id}.png`
    link.href = dataUrl
    link.click()
  } catch {
    flashError('هەڵە لە هەناردەکردنی وێنەی باج.')
  } finally {
    isExportingPng.value = false
  }
}

async function downloadAllBadgesZip() {
  const targets = selectedStudents.value
  if (targets.length === 0 || isExportingBulk.value || isExportingPng.value) return

  const previousPreviewId = activePreviewId.value
  isExportingBulk.value = true
  bulkExportProgress.value = { current: 0, total: targets.length }

  try {
    const zip = new JSZip()
    const usedNames = new Set<string>()

    for (let i = 0; i < targets.length; i++) {
      const student = targets[i]
      activePreviewId.value = student.id
      await nextTick()

      if (!badgePreviewRef.value) continue
      await waitForBadgeRender(badgePreviewRef.value)

      const dataUrl = await toPng(badgePreviewRef.value, {
        cacheBust: true,
        pixelRatio: 4,
        backgroundColor: '#ffffff',
      })
      const base64Data = dataUrl.split(',')[1]
      if (base64Data) {
        zip.file(buildBadgeFilename(student, usedNames), base64Data, { base64: true })
      }

      bulkExportProgress.value = { current: i + 1, total: targets.length }
    }

    const blob = await zip.generateAsync({ type: 'blob' })
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `student-badges-${targets.length}.zip`
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    window.setTimeout(() => URL.revokeObjectURL(url), 1000)
  } catch {
    flashError('هەڵە لە هەناردەکردنی کۆمەڵە وێنەی باجەکان.')
  } finally {
    activePreviewId.value = previousPreviewId
    isExportingBulk.value = false
    bulkExportProgress.value = { current: 0, total: 0 }
  }
}

function openPrintSheet() {
  const params = new URLSearchParams()
  if (selectedIds.value.length > 0) {
    params.set('ids', selectedIds.value.join(','))
  } else {
    params.set('ids', 'none')
  }

  params.set('institute_name', instituteName.value)
  params.set('academic_year', academicYear.value)
  params.set('issue_date', issueDate.value)
  params.set('expiry_date', expiryDate.value)
  params.set('brand_code', brandCode.value)
  params.set('brand_subtext', brandSubtext.value)
  params.set('theme', theme.value)
  params.set('card_size', cardSize.value)
  params.set('orientation', orientation.value)
  params.set('show_logos', showLogos.value ? '1' : '0')
  params.set('show_cut_marks', showCutMarks.value ? '1' : '0')

  const url = `${route('admin.student-badges.print')}?${params.toString()}`
  window.open(url, '_blank', 'noopener,noreferrer')
}
</script>

<template>
  <Head title="دروستکردنی باجی قۆناغی یەکەم" />
  <Layout>
    <div class="p-3 sm:p-5 space-y-5" dir="rtl">
      <!-- Top Header -->
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 bg-white px-5 py-4 rounded-2xl border border-slate-200 shadow-sm">
        <div class="min-w-0">
          <h1 class="text-lg sm:text-xl font-bold text-slate-800 truncate">
             باجی خوێندکاران
          </h1>
          <p class="text-xs sm:text-sm text-slate-500 mt-0.5 truncate">
            دیزاین، پرێنتی A4 و داگرتنی PNG
          </p>
        </div>

        <div class="flex flex-wrap lg:flex-nowrap items-center gap-2.5 shrink-0">
          <button
            type="button"
            @click="showRequiredStagesModal = true"
            class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-800 font-semibold text-sm whitespace-nowrap shadow-xs transition cursor-pointer"
          >
            قۆناغەکان ({{ selectedRequiredStageIds.length }})
          </button>

          <button
            type="button"
            @click="downloadAllBadgesZip"
            :disabled="selectedStudents.length === 0 || isExportingBulk || isExportingPng"
            class="px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 text-white font-semibold text-sm whitespace-nowrap shadow transition cursor-pointer"
          >
            <span v-if="isExportingBulk">
              داگرتن... ({{ bulkExportProgress.current }} / {{ bulkExportProgress.total }})
            </span>
            <span v-else>
              داگرتن ZIP ({{ selectedStudents.length }})
            </span>
          </button>

          <button
            type="button"
            @click="openPrintSheet"
            :disabled="selectedStudents.length === 0 || isExportingBulk"
            class="px-4 py-2.5 rounded-xl bg-[#0f2a4a] hover:bg-[#091c33] disabled:opacity-50 text-white font-semibold text-sm whitespace-nowrap shadow transition cursor-pointer"
          >
            پرێنت ({{ selectedStudents.length }})
          </button>
        </div>
      </div>

      <!-- Inline status feedback -->
      <div v-if="statusMessage" class="px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
        {{ statusMessage }}
      </div>
      <div v-if="errorMessage" class="px-4 py-2.5 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold">
        {{ errorMessage }}
      </div>

      <!-- Main Workspace -->
      <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
        <!-- Controls & Table (7 cols) -->
        <div class="xl:col-span-7 space-y-5">
          <!-- Filters Card -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <h2 class="font-bold text-slate-800 text-base">فلتەری خوێندکاران</h2>
              <span class="text-xs px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold">
                {{ localStudents.length }} خوێندکار
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">مەودای قۆناغ</label>
                <select
                  v-model="stageScope"
                  @change="applyFilters"
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800 bg-white focus:ring-2 focus:ring-blue-500"
                >
                  <option value="stage_one">قۆناغە هەڵبژێردراوەکان</option>
                  <option value="all">هەموو قۆناغەکان</option>
                </select>
              </div>

              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">قۆناغ / پۆل</label>
                <select
                  v-model="selectedClassId"
                  @change="applyFilters"
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800 bg-white focus:ring-2 focus:ring-blue-500"
                >
                  <option value="">هەموو</option>
                  <option v-for="g in activeGradesList" :key="g.id" :value="String(g.id)">
                    {{ g.class_name }}
                  </option>
                </select>
              </div>

              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">گرووپ</label>
                <select
                  v-model="selectedGroup"
                  @change="applyFilters"
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800 bg-white focus:ring-2 focus:ring-blue-500"
                >
                  <option value="">هەموو گرووپەکان</option>
                  <option value="A">گرووپی A</option>
                  <option value="B">گرووپی B</option>
                  <option value="C">گرووپی C</option>
                  <option value="D">گرووپی D</option>
                </select>
              </div>

              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">گەڕان</label>
                <input
                  v-model="searchQuery"
                  @keyup.enter="applyFilters"
                  type="text"
                  placeholder="ناو، سڕیاڵ..."
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:ring-2 focus:ring-blue-500"
                />
              </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
              <div class="flex items-center gap-2">
                <button
                  type="button"
                  @click="applyFilters"
                  class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold cursor-pointer"
                >
                  فلتەرکردن
                </button>
                <button
                  type="button"
                  @click="resetFilters"
                  class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold cursor-pointer"
                >
                  ڕێکخستنەوە
                </button>
              </div>

              <button
                type="button"
                @click="toggleSelectAll"
                class="text-xs font-semibold text-[#0f2a4a] hover:underline cursor-pointer"
              >
                {{ allVisibleSelected ? 'لابردنی هەموو هەڵبژێردراوەکان' : 'هەڵبژاردنی هەمووان' }}
              </button>
            </div>
          </div>

          <!-- Badge Customization Card -->
          <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <h2 class="font-bold text-slate-800 text-base border-b border-slate-100 pb-3">
              ڕێکخستنی دەق و دیزاینی باج
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">ناوی پەیمانگە</label>
                <input
                  v-model="instituteName"
                  type="text"
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800"
                />
              </div>

              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">ساڵی خوێندن</label>
                <input
                  v-model="academicYear"
                  type="text"
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800"
                />
              </div>

              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">بەرواری دەرچوون</label>
                <input
                  v-model="issueDate"
                  type="text"
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800"
                />
              </div>

              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">بەرواری بەسەرچوون</label>
                <input
                  v-model="expiryDate"
                  type="text"
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800"
                />
              </div>

              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">کۆدی ناوەڕاست (براند)</label>
                <input
                  v-model="brandCode"
                  type="text"
                  dir="ltr"
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800 text-center font-bold tracking-widest"
                />
              </div>

              <div class="sm:col-span-2">
                <label class="block text-sm font-bold text-slate-700 mb-1.5">ژێرنووسی براند (ئارەزوومەندانە)</label>
                <input
                  v-model="brandSubtext"
                  type="text"
                  dir="ltr"
                  class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm text-slate-800 text-center"
                />
              </div>
            </div>

            <!-- Theme Picker -->
            <div>
              <label class="block text-sm font-bold text-slate-700 mb-2">ڕەنگی فەرمی باج</label>
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                <button
                  v-for="(p, key) in palettes"
                  :key="key"
                  type="button"
                  @click="theme = key"
                  :class="theme === key ? 'ring-2 ring-offset-1 ring-slate-800 bg-slate-50' : 'bg-white hover:bg-slate-50'"
                  class="flex items-center justify-center gap-2 py-2.5 px-2.5 rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 cursor-pointer transition"
                >
                  <span class="w-3.5 h-3.5 rounded-full shrink-0" :style="{ backgroundColor: p.primary, border: `2px solid ${p.accent}` }"></span>
                  <span>{{ p.label }}</span>
                </button>
              </div>
            </div>

            <!-- Orientation Picker -->
            <div>
              <label class="block text-sm font-bold text-slate-700 mb-2">شێوازی باج (ستوونی / ئاسۆیی)</label>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <button
                  type="button"
                  @click="orientation = 'portrait'"
                  :class="orientation === 'portrait' ? 'ring-2 ring-[#0f2a4a] bg-blue-50 text-[#0f2a4a]' : 'bg-slate-50 text-slate-600'"
                  class="py-2.5 px-3 rounded-xl border border-slate-200 text-sm font-semibold cursor-pointer transition"
                >
                  ستوونی (Portrait)
                </button>
                <button
                  type="button"
                  @click="orientation = 'landscape'"
                  :class="orientation === 'landscape' ? 'ring-2 ring-[#0f2a4a] bg-blue-50 text-[#0f2a4a]' : 'bg-slate-50 text-slate-600'"
                  class="py-2.5 px-3 rounded-xl border border-slate-200 text-sm font-semibold cursor-pointer transition"
                >
                  ئاسۆیی — قەبارەی ماستەرکارت (Landscape)
                </button>
              </div>
            </div>

            <!-- Card Size Picker -->
            <div>
              <label class="block text-sm font-bold text-slate-700 mb-2">قەبارەی پرێنت لەسەر A4</label>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                <button
                  type="button"
                  @click="cardSize = 'cr80'"
                  :class="cardSize === 'cr80' ? 'ring-2 ring-[#0f2a4a] bg-blue-50 text-[#0f2a4a]' : 'bg-slate-50 text-slate-600'"
                  class="py-2.5 px-3 rounded-xl border border-slate-200 text-sm font-semibold cursor-pointer"
                >
                  ستاندارد ID (٩ باج / پەڕە)
                </button>
                <button
                  type="button"
                  @click="cardSize = 'medium'"
                  :class="cardSize === 'medium' ? 'ring-2 ring-[#0f2a4a] bg-blue-50 text-[#0f2a4a]' : 'bg-slate-50 text-slate-600'"
                  class="py-2.5 px-3 rounded-xl border border-slate-200 text-sm font-semibold cursor-pointer"
                >
                  مامناوەند (٦ باج / پەڕە)
                </button>
                <button
                  type="button"
                  @click="cardSize = 'large'"
                  :class="cardSize === 'large' ? 'ring-2 ring-[#0f2a4a] bg-blue-50 text-[#0f2a4a]' : 'bg-slate-50 text-slate-600'"
                  class="py-2.5 px-3 rounded-xl border border-slate-200 text-sm font-semibold cursor-pointer"
                >
                  گەورە (٤ باج / پەڕە)
                </button>
              </div>
            </div>

            <div class="flex flex-wrap gap-5 pt-1 text-sm font-semibold text-slate-700">
              <label class="inline-flex items-center gap-2 cursor-pointer">
                <input v-model="showLogos" type="checkbox" class="w-4 h-4 rounded border-slate-300" />
                <span>پیشاندانی لۆگۆکان لە سەرەوەی باج</span>
              </label>
              <label class="inline-flex items-center gap-2 cursor-pointer">
                <input v-model="showCutMarks" type="checkbox" class="w-4 h-4 rounded border-slate-300" />
                <span>هێڵی بڕین (Cut Marks) بۆ مەقەس</span>
              </label>
            </div>
          </div>

          <!-- Students Table with Inline Blood Group & Photo Upload -->
          <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
              <div>
                <h2 class="font-bold text-slate-800 text-sm sm:text-base">خوێندکاران (دیاریکردنی وێنە و گروپی خوێن)</h2>
                <p class="text-[11px] text-slate-500">کلیک لە هەر خوێندکارێک بکە بۆ بینینی باجەکەی لە لای چەپ.</p>
              </div>
              <span class="text-xs font-semibold text-[#0f2a4a]">هەڵبژێردراو: {{ selectedIds.length }}</span>
            </div>

            <div class="overflow-x-auto max-h-[460px]">
              <table class="min-w-full text-sm text-right border-collapse">
                <thead class="bg-slate-800 text-white sticky top-0 z-10 text-xs">
                  <tr>
                    <th class="px-2.5 py-2.5 w-9 text-center">
                      <input
                        type="checkbox"
                        :checked="allVisibleSelected"
                        @change="toggleSelectAll"
                        class="rounded border-slate-300 cursor-pointer"
                      />
                    </th>
                    <th class="px-3 py-2.5">خوێندکار</th>
                    <th class="px-2.5 py-2.5 text-center">بەش</th>
                    <th class="px-2.5 py-2.5 text-center w-24">گروپی خوێن</th>
                    <th class="px-2.5 py-2.5 text-center w-28">وێنە</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                  <tr
                    v-for="student in localStudents"
                    :key="student.id"
                    @click="selectForPreview(student)"
                    :class="activePreviewStudent?.id === student.id ? 'bg-blue-50/90' : 'hover:bg-slate-50'"
                    class="transition cursor-pointer"
                  >
                    <td class="px-2.5 py-2 text-center" @click.stop>
                      <input
                        type="checkbox"
                        :checked="selectedIds.includes(student.id)"
                        @change="toggleStudent(student.id)"
                        class="rounded border-slate-300 cursor-pointer"
                      />
                    </td>
                    <td class="px-3 py-2">
                      <div class="font-semibold text-slate-900 leading-tight">{{ student.name }}</div>
                      <div class="text-[11px] text-slate-400">
                        {{ student.class?.class_name ?? 'قۆناغی یەکەم' }}
                        <span v-if="student.group"> · گرووپ {{ student.group }}</span>
                      </div>
                    </td>
                    <td class="px-2.5 py-2 text-center text-xs text-slate-600">
                      {{ student.department?.name ?? '—' }}
                    </td>
                    <td class="px-2.5 py-2 text-center" @click.stop>
                      <select
                        :value="student.blood_group || ''"
                        :disabled="savingStudentId === student.id"
                        @change="updateBloodGroup(student, ($event.target as HTMLSelectElement).value)"
                        dir="ltr"
                        class="w-20 rounded-lg border border-slate-300 px-1.5 py-1 text-xs font-bold text-center text-red-800 bg-white focus:ring-2 focus:ring-blue-500"
                      >
                        <option value="">—</option>
                        <option v-for="bg in bloodGroups" :key="bg" :value="bg">{{ bg }}</option>
                      </select>
                    </td>
                    <td class="px-2.5 py-2 text-center" @click.stop>
                      <div class="flex items-center justify-center gap-1.5">
                        <img
                          v-if="student.badge_photo_url"
                          :src="student.badge_photo_url"
                          alt="وێنە"
                          class="w-8 h-9 rounded object-cover border border-slate-300"
                        />
                        <label
                          class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-semibold cursor-pointer"
                        >
                          {{ uploadingPhotoId === student.id ? '...' : (student.badge_photo_url ? 'گۆڕین' : 'بارکردن') }}
                          <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="hidden"
                            @change="handlePhotoUpload(student, $event)"
                          />
                        </label>
                      </div>
                    </td>
                  </tr>
                  <tr v-if="localStudents.length === 0">
                    <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                      هیچ خوێندکارێک بەپێی فلتەری دیاریکراو نەدۆزرایەوە.
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Right: Live Luxury Badge Preview (5 cols) -->
        <div class="xl:col-span-5">
          <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm sticky top-20 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
              <div>
                <h2 class="font-bold text-slate-800 text-base">پێشبینینی ڕاستەوخۆی باج</h2>
                <p class="text-xs text-slate-500">هاوشێوەی تەواوی چاپ و پرێنتی کۆتایی</p>
              </div>
              <button
                v-if="activePreviewStudent"
                type="button"
                @click="downloadPreviewPng"
                :disabled="isExportingPng || isExportingBulk"
                class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 disabled:opacity-50 text-slate-800 text-xs font-semibold cursor-pointer transition"
              >
                {{ isExportingPng ? 'چاوەڕوان بە...' : 'داگرتنی PNG' }}
              </button>
            </div>

            <div v-if="activePreviewStudent" class="flex flex-col items-center gap-4 py-2">
              <!-- Lanyard visual presentation wrapper -->
              <div class="p-4 rounded-2xl bg-gradient-to-b from-slate-100 to-slate-200/70 border border-slate-200/80 shadow-inner flex flex-col items-center">
                <!-- Subtle lanyard punch indicator (preview only) -->
                <div class="w-12 h-2 rounded-full bg-slate-300/90 border border-slate-400/40 mb-2.5"></div>

                <!-- ACTUAL BADGE CARD (1:1 parity with print view) -->
                <div
                  ref="badgePreviewRef"
                  dir="rtl"
                  :class="
                    orientation === 'landscape'
                      ? 'w-[456px] max-w-full h-[288px] rounded-[18px]'
                      : 'w-[290px] h-[456px] rounded-[18px]'
                  "
                  class="relative bg-white overflow-hidden flex flex-col justify-between shadow-xl select-none transition-all duration-200"
                  :style="{
                    border: `2.5px solid ${currentPalette.primary}`,
                    fontFamily: `'NRT', Tahoma, sans-serif`,
                  }"
                >
                  <!-- Subtle Watermark -->
                  <div
                    class="absolute inset-0 pointer-events-none"
                    style="background: center 58% / 60% auto no-repeat url('/images/logo/images.png'); opacity: 0.045; z-index: 0;"
                  ></div>

                  <!-- Soft radial tint -->
                  <div
                    class="absolute inset-0 pointer-events-none"
                    :style="{
                      background: `radial-gradient(circle at 15% 80%, ${currentPalette.tint} 0%, transparent 55%)`,
                      opacity: 0.75,
                      zIndex: 0,
                    }"
                  ></div>

                  <!-- PORTRAIT LAYOUT -->
                  <template v-if="orientation === 'portrait'">
                  <!-- 1. Top Header Band + ساڵی خوێندن -->
                  <div
                    class="relative z-10 px-3.5 pt-3 pb-3 text-white text-center"
                    :style="{
                      background: `linear-gradient(145deg, ${currentPalette.primary} 0%, ${currentPalette.primaryDark} 100%)`,
                      borderBottom: `3px solid ${currentPalette.accent}`,
                    }"
                  >
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <img
                          v-if="showLogos"
                          src="/images/logo/wazarat_logo.png"
                          alt="لۆگۆی وەزارەت"
                          class="w-9 h-9 object-contain bg-white rounded-md p-0.5 shrink-0"
                        />
                        <div class="flex-1 text-center text-[13px] font-bold leading-snug">
                          {{ instituteName }}
                        </div>
                        <img
                          v-if="showLogos"
                          src="/images/logo/images.png"
                          alt="لۆگۆی پەیمانگە"
                          class="w-9 h-9 object-contain bg-white rounded-full p-0.5 shrink-0"
                        />
                    </div>

                    <div
                      class="inline-flex items-center justify-center gap-1.5 rounded-full px-3.5 py-0.5 text-[12px]"
                      style="background: rgba(255,255,255,0.14); border: 1px solid rgba(255,255,255,0.32);"
                    >
                      <span>ساڵی خوێندن:</span>
                      <span
                        dir="ltr"
                        class="font-bold tracking-wider"
                        :style="{ color: currentPalette.accentLight, fontFamily: `'Segoe UI', Arial, sans-serif` }"
                      >{{ academicYear }}</span>
                    </div>
                  </div>

                  <!-- 2. Body -->
                  <div class="relative z-10 flex-1 px-4 py-4 flex flex-col justify-between gap-3">
                    <!-- Hero Row: Right (ناو + بەش) | Left (چوارگۆشەی وێنە []) -->
                    <div class="flex items-stretch justify-between gap-3">
                      <div class="flex-1 min-w-0 flex flex-col justify-center gap-3">
                        <div
                          class="pr-2.5 flex flex-col gap-0.5"
                          :style="{ borderRight: `3px solid ${currentPalette.accent}` }"
                        >
                          <span class="text-[11px] text-slate-500">ناو</span>
                          <span class="text-[15px] font-bold text-slate-900 leading-snug break-words">
                            {{ activePreviewStudent.name }}
                          </span>
                        </div>

                        <div
                          class="pr-2.5 flex flex-col gap-0.5"
                          :style="{ borderRight: `3px solid ${currentPalette.accent}` }"
                        >
                          <span class="text-[11px] text-slate-500">بەش</span>
                          <span
                            class="text-[14px] font-bold leading-snug break-words"
                            :style="{ color: currentPalette.primary }"
                          >
                            {{ cleanDepartmentName(activePreviewStudent.department?.name) }}
                          </span>
                        </div>
                      </div>

                      <!-- Photo Box [] + Serial Number -->
                      <div class="shrink-0 flex flex-col items-center gap-1.5">
                        <div
                          class="w-[92px] h-[116px] rounded-xl p-1 bg-white shadow-md flex items-center justify-center overflow-hidden"
                          :style="{ border: `2px solid ${currentPalette.primary}` }"
                        >
                          <img
                            v-if="activePreviewStudent.badge_photo_url"
                            :src="activePreviewStudent.badge_photo_url"
                            :alt="activePreviewStudent.name"
                            class="w-full h-full object-cover rounded-lg"
                          />
                          <div
                            v-else
                            class="w-full h-full rounded-lg bg-gradient-to-b from-slate-50 to-slate-200 border border-dashed border-slate-400 flex flex-col items-center justify-center text-slate-500 gap-1"
                          >
                            <svg class="w-8 h-8 opacity-55" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z" />
                            </svg>
                            <span class="text-[10px] font-semibold">وێنە</span>
                          </div>
                        </div>
                        <div
                          dir="ltr"
                          class="w-full text-center px-2 py-0.5 rounded-md text-[10.5px] font-extrabold tracking-wider"
                          :style="{
                            backgroundColor: currentPalette.tint,
                            color: currentPalette.primary,
                            border: `1px solid ${currentPalette.borderSoft}`,
                            fontFamily: `'Segoe UI', Arial, sans-serif`,
                          }"
                        >
                          ID: {{ activePreviewStudent.serial_number || '—' }}
                        </div>
                      </div>
                    </div>

                    <!-- Blood Group Strip: گروپی خوێن -->
                    <div
                      class="flex items-center justify-between rounded-xl px-3.5 py-2"
                      :style="{
                        backgroundColor: currentPalette.tint,
                        border: `1.2px solid ${currentPalette.borderSoft}`,
                      }"
                    >
                      <div class="flex items-center gap-1.5 text-[13px] font-bold" :style="{ color: currentPalette.primary }">
                        <svg class="w-4 h-4 text-red-700 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                          <path d="M12 2.25c-.45 0-.87.22-1.13.59C9.1 5.36 5.25 10.75 5.25 14.5a6.75 6.75 0 0013.5 0c0-3.75-3.85-9.14-5.62-11.66a1.38 1.38 0 00-1.13-.59z" />
                        </svg>
                        <span>گروپی خوێن</span>
                      </div>
                      <span
                        dir="ltr"
                        class="min-w-[54px] text-center px-3 py-0.5 rounded-lg bg-white border border-red-200 text-red-800 font-extrabold text-[15px] tracking-wide"
                        style="font-family: 'Segoe UI', Arial, sans-serif;"
                      >
                        {{ activePreviewStudent.blood_group || '—' }}
                      </span>
                    </div>

                    <!-- Centerpiece Monogram: PIR -->
                    <div class="text-center py-1 flex flex-col items-center justify-center">
                      <div class="flex items-center justify-center gap-3 w-full">
                        <span
                          class="flex-1 h-[1.5px]"
                          :style="{ background: `linear-gradient(90deg, transparent, ${currentPalette.accent}, transparent)` }"
                        ></span>
                        <span
                          dir="ltr"
                          class="text-[38px] font-extrabold leading-none tracking-[5px] pl-[5px]"
                          :style="{
                            color: currentPalette.primary,
                            fontFamily: `Georgia, 'Times New Roman', serif`,
                          }"
                        >
                          {{ brandCode }}
                        </span>
                        <span
                          class="flex-1 h-[1.5px]"
                          :style="{ background: `linear-gradient(90deg, transparent, ${currentPalette.accent}, transparent)` }"
                        ></span>
                      </div>
                      <div
                        v-if="brandSubtext"
                        dir="ltr"
                        class="text-[8.5px] tracking-[2px] text-slate-500 uppercase mt-1"
                        style="font-family: 'Segoe UI', Arial, sans-serif;"
                      >
                        {{ brandSubtext }}
                      </div>
                    </div>
                  </div>

                  <!-- 3. Bottom Footer: بەرواری دەرچوون + بەسەرچوون -->
                  <div
                    class="relative z-10 px-3.5 py-2 text-white flex items-center justify-between gap-2 text-[10.5px]"
                    :style="{
                      background: `linear-gradient(135deg, ${currentPalette.primary} 0%, ${currentPalette.primaryDark} 100%)`,
                      borderTop: `2.5px solid ${currentPalette.accent}`,
                    }"
                  >
                    <div class="flex flex-col items-start leading-tight">
                      <span class="opacity-80 text-[9px]">بەرواری دەرچوون</span>
                      <span
                        dir="ltr"
                        class="font-bold text-[11px] tracking-wider"
                        :style="{ color: '#ffffff', fontFamily: `'Segoe UI', Arial, sans-serif` }"
                      >
                        {{ issueDate }}
                      </span>
                    </div>
                    <div class="flex flex-col items-end leading-tight">
                      <span class="opacity-80 text-[9px]">بەرواری بەسەرچوون</span>
                      <span
                        dir="ltr"
                        class="font-bold text-[11px] tracking-wider"
                        :style="{ color: currentPalette.accentLight, fontFamily: `'Segoe UI', Arial, sans-serif` }"
                      >
                        {{ expiryDate }}
                      </span>
                    </div>
                  </div>
                  </template>

                  <!-- LANDSCAPE LAYOUT (MasterCard / CR80 Horizontal: 85.6:54 ratio) -->
                  <template v-else>
                    <!-- Decorative Corner Geometric Glow & Metallic Right Edge -->
                    <div
                      class="absolute inset-0 pointer-events-none"
                      :style="{
                        background: `linear-gradient(125deg, ${currentPalette.tint} 0%, transparent 42%, ${currentPalette.tint} 100%)`,
                        opacity: 0.65,
                        zIndex: 0,
                      }"
                    ></div>
                    <div
                      class="absolute top-0 right-0 bottom-0 w-[4px] pointer-events-none z-20"
                      :style="{
                        background: `linear-gradient(180deg, ${currentPalette.accentLight} 0%, ${currentPalette.accent} 55%, ${currentPalette.primaryDark} 100%)`,
                      }"
                    ></div>

                    <!-- 1. Executive Header Band -->
                    <div
                      class="relative z-10 px-4 py-2.5 text-white flex items-center justify-between gap-2.5 overflow-hidden"
                      :style="{
                        background: `linear-gradient(135deg, ${currentPalette.primaryDark} 0%, ${currentPalette.primary} 55%, ${currentPalette.primaryDark} 100%)`,
                        borderBottom: `2.5px solid ${currentPalette.accent}`,
                      }"
                    >
                      <!-- Subtle diagonal sheen -->
                      <div
                        class="absolute inset-0 pointer-events-none"
                        style="background: linear-gradient(115deg, rgba(255,255,255,0.12) 0%, transparent 45%, rgba(255,255,255,0.05) 100%);"
                      ></div>

                      <img
                        v-if="showLogos"
                        src="/images/logo/wazarat_logo.png"
                        alt="لۆگۆی وەزارەت"
                        class="relative z-10 w-9 h-9 object-contain bg-white rounded-md p-0.5 shadow-sm shrink-0"
                        :style="{ border: `1.5px solid ${currentPalette.accent}` }"
                      />
                      <div class="relative z-10 flex-1 text-center min-w-0">
                        <div class="text-[14px] font-bold leading-tight tracking-wide truncate drop-shadow-xs">
                          {{ instituteName }}
                        </div>
                        <div
                          class="inline-flex items-center justify-center gap-1.5 mt-1 px-3 py-0.5 rounded-full text-[11px]"
                          style="background: rgba(255,255,255,0.13); border: 1px solid rgba(255,255,255,0.28);"
                        >
                          <span class="opacity-90">ساڵی خوێندن:</span>
                          <span
                            dir="ltr"
                            class="font-bold tracking-wider"
                            :style="{ color: currentPalette.accentLight, fontFamily: `'Segoe UI', Arial, sans-serif` }"
                          >{{ academicYear }}</span>
                        </div>
                      </div>
                      <img
                        v-if="showLogos"
                        src="/images/logo/images.png"
                        alt="لۆگۆی پەیمانگە"
                        class="relative z-10 w-9 h-9 object-contain bg-white rounded-full p-0.5 shadow-sm shrink-0"
                        :style="{ border: `1.5px solid ${currentPalette.accent}` }"
                      />
                    </div>

                    <!-- 2. Body (Right: Info + Blood Group | Left: Framed Photo) -->
                    <div class="relative z-10 flex-1 px-4 py-3 flex items-center justify-between gap-4">
                      <div class="flex-1 min-w-0 flex flex-col justify-between gap-2.5">
                        <!-- Name -->
                        <div
                          class="pr-2.5 flex flex-col"
                          :style="{ borderRight: `3px solid ${currentPalette.accent}` }"
                        >
                          <span class="text-[10px] font-semibold text-slate-400 leading-none">ناو</span>
                          <span class="text-[15.5px] font-extrabold text-slate-900 leading-snug line-clamp-2 mt-0.5">
                            {{ activePreviewStudent.name }}
                          </span>
                        </div>

                        <!-- Department -->
                        <div
                          class="pr-2.5 flex flex-col"
                          :style="{ borderRight: `3px solid ${currentPalette.primary}` }"
                        >
                          <span class="text-[10px] font-semibold text-slate-400 leading-none">بەش</span>
                          <span
                            class="text-[13.5px] font-bold leading-snug truncate mt-0.5"
                            :style="{ color: currentPalette.primary }"
                          >
                            {{ cleanDepartmentName(activePreviewStudent.department?.name) }}
                          </span>
                        </div>

                        <!-- Blood Group Pill -->
                        <div
                          class="flex items-center justify-between rounded-xl px-3 py-1.5 shadow-2xs"
                          :style="{
                            background: `linear-gradient(90deg, #ffffff 0%, ${currentPalette.tint} 100%)`,
                            border: `1.2px solid ${currentPalette.borderSoft}`,
                          }"
                        >
                          <div class="flex items-center gap-1.5 text-[12px] font-bold" :style="{ color: currentPalette.primary }">
                            <svg class="w-4 h-4 text-red-600 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                              <path d="M12 2.25c-.45 0-.87.22-1.13.59C9.1 5.36 5.25 10.75 5.25 14.5a6.75 6.75 0 0013.5 0c0-3.75-3.85-9.14-5.62-11.66a1.38 1.38 0 00-1.13-.59z" />
                            </svg>
                            <span>گروپی خوێن</span>
                          </div>
                          <span
                            dir="ltr"
                            class="min-w-[46px] text-center px-2.5 py-0.5 rounded-lg bg-white border border-red-200 text-red-700 font-extrabold text-[13.5px] tracking-wide shadow-2xs"
                            style="font-family: 'Segoe UI', Arial, sans-serif;"
                          >
                            {{ activePreviewStudent.blood_group || '—' }}
                          </span>
                        </div>
                      </div>

                      <!-- Double-Framed Portrait Photo + Serial Number -->
                      <div class="shrink-0 flex flex-col items-center gap-1.5">
                        <div
                          class="w-[94px] h-[112px] rounded-xl p-1 bg-white shadow-md flex items-center justify-center overflow-hidden"
                          :style="{
                            border: `2px solid ${currentPalette.primary}`,
                            boxShadow: `0 4px 12px rgba(15, 23, 42, 0.14), 0 0 0 2px ${currentPalette.accent}40`,
                          }"
                        >
                          <img
                            v-if="activePreviewStudent.badge_photo_url"
                            :src="activePreviewStudent.badge_photo_url"
                            :alt="activePreviewStudent.name"
                            class="w-full h-full object-cover rounded-lg"
                          />
                          <div
                            v-else
                            class="w-full h-full rounded-lg bg-gradient-to-b from-slate-50 to-slate-200 border border-dashed border-slate-400 flex flex-col items-center justify-center text-slate-500 gap-1"
                          >
                            <svg class="w-7 h-7 opacity-55" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.5 20.118a7.5 7.5 0 0115 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.5-1.632z" />
                            </svg>
                            <span class="text-[10px] font-semibold">وێنە</span>
                          </div>
                        </div>
                        <div
                          dir="ltr"
                          class="w-full text-center px-2 py-0.5 rounded-md text-[10.5px] font-extrabold tracking-wider"
                          :style="{
                            backgroundColor: currentPalette.tint,
                            color: currentPalette.primary,
                            border: `1px solid ${currentPalette.borderSoft}`,
                            fontFamily: `'Segoe UI', Arial, sans-serif`,
                          }"
                        >
                          ID: {{ activePreviewStudent.serial_number || '—' }}
                        </div>
                      </div>
                    </div>

                    <!-- 3. Sleek Footer Bar: Issue Date + Expiry + Subtext -->
                    <div
                      class="relative z-10 px-3.5 py-1.5 text-white flex items-center justify-between gap-2 text-[10px]"
                      :style="{
                        background: `linear-gradient(135deg, ${currentPalette.primaryDark} 0%, ${currentPalette.primary} 100%)`,
                        borderTop: `2px solid ${currentPalette.accent}`,
                      }"
                    >
                      <div class="flex items-center gap-2.5">
                        <div class="flex items-center gap-1">
                          <span class="opacity-85">دەرچوون:</span>
                          <span
                            dir="ltr"
                            class="font-bold text-[10.5px] tracking-wider px-1.5 py-0.5 rounded"
                            :style="{
                              color: '#ffffff',
                              background: 'rgba(255,255,255,0.1)',
                              fontFamily: `'Segoe UI', Arial, sans-serif`,
                            }"
                          >
                            {{ issueDate }}
                          </span>
                        </div>
                        <div class="flex items-center gap-1">
                          <span class="opacity-85">بەسەرچوون:</span>
                          <span
                            dir="ltr"
                            class="font-bold text-[10.5px] tracking-wider px-1.5 py-0.5 rounded"
                            :style="{
                              color: currentPalette.accentLight,
                              background: 'rgba(255,255,255,0.1)',
                              fontFamily: `'Segoe UI', Arial, sans-serif`,
                            }"
                          >
                            {{ expiryDate }}
                          </span>
                        </div>
                      </div>

                      <span
                        v-if="brandSubtext"
                        dir="ltr"
                        class="text-[8.5px] font-semibold tracking-[0.8px] text-white/90 uppercase truncate"
                        style="font-family: 'Segoe UI', Arial, sans-serif;"
                      >
                        {{ brandSubtext }}
                      </span>
                    </div>
                  </template>
                </div>
              </div>

              <!-- Quick Edit Bar for Active Previewed Student -->
              <div class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                <div class="flex items-center gap-2">
                  <span class="font-semibold text-slate-600">گروپی خوێن:</span>
                  <select
                    :value="activePreviewStudent.blood_group || ''"
                    @change="updateBloodGroup(activePreviewStudent, ($event.target as HTMLSelectElement).value)"
                    dir="ltr"
                    class="rounded-lg border border-slate-300 px-2 py-1 text-xs font-bold text-red-800 bg-white"
                  >
                    <option value="">—</option>
                    <option v-for="bg in bloodGroups" :key="bg" :value="bg">{{ bg }}</option>
                  </select>
                </div>

                <div class="flex items-center gap-2">
                  <label class="px-3 py-1.5 rounded-lg bg-[#0f2a4a] hover:bg-[#091c33] text-white font-semibold cursor-pointer transition">
                    {{ activePreviewStudent.badge_photo_url ? 'گۆڕینی وێنە' : 'بارکردنی وێنە' }}
                    <input
                      type="file"
                      accept="image/jpeg,image/png,image/webp"
                      class="hidden"
                      @change="handlePhotoUpload(activePreviewStudent, $event)"
                    />
                  </label>

                  <button
                    v-if="activePreviewStudent.badge_photo_url"
                    type="button"
                    @click="removePhoto(activePreviewStudent)"
                    class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 font-semibold cursor-pointer transition"
                  >
                    لابردن
                  </button>
                </div>
              </div>
            </div>

            <div v-else class="py-12 text-center text-sm text-slate-500">
              هیچ خوێندکارێک لەم لیستەدا نییە بۆ پێشبینین.
            </div>
          </div>
        </div>
      </div>
      <!-- Required Stages Modal -->
      <Teleport to="body">
        <div
          v-if="showRequiredStagesModal"
          dir="rtl"
          class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
          @click.self="showRequiredStagesModal = false"
        >
          <div
            class="w-full max-w-2xl bg-white p-5 sm:p-6 rounded-2xl border border-slate-200 shadow-xl space-y-4 max-h-[85vh] overflow-y-auto"
            role="dialog"
            aria-modal="true"
          >
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-3.5">
              <div>
                <h2 class="font-bold text-slate-800 text-base sm:text-lg">
                  قۆناغە پێویستەکان بۆ تۆمارکردنی گروپی خوێن و وێنە
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                  تەنها خوێندکارانی قۆناغە هەڵبژێردراوەکان ناچار دەکرێن پێش چوونەژوورەوە گروپی خوێن و وێنەی ڕاستەوخۆ تۆمار بکەن.
                </p>
              </div>
              <button
                type="button"
                @click="showRequiredStagesModal = false"
                class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center font-bold transition cursor-pointer shrink-0"
              >
                ✕
              </button>
            </div>

            <div class="flex flex-wrap gap-2.5">
              <label
                v-for="g in requiredStagesList"
                :key="g.id"
                class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2 text-xs sm:text-sm font-semibold cursor-pointer transition select-none"
                :class="
                  selectedRequiredStageIds.includes(Number(g.id))
                    ? 'bg-blue-50 border-[#0f2a4a] text-[#0f2a4a]'
                    : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'
                "
              >
                <input
                  type="checkbox"
                  :checked="selectedRequiredStageIds.includes(Number(g.id))"
                  @change="toggleRequiredStage(Number(g.id))"
                  class="w-4 h-4 rounded border-slate-300 text-[#0f2a4a] focus:ring-[#0f2a4a]"
                />
                <span>{{ g.class_name }}</span>
              </label>
            </div>

            <p class="text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5">
              ئەگەر هیچ قۆناغێک هەڵنەبژێردرێت، هیچ قۆناغێک ناچار ناکرێت بۆ پڕکردنەوەی ئەم فۆرمە لە کاتی چوونەژوورەوەدا.
            </p>

            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
              <button
                type="button"
                @click="showRequiredStagesModal = false"
                :disabled="isSavingRequiredStages"
                class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold transition cursor-pointer disabled:opacity-50"
              >
                داخستن
              </button>
              <button
                type="button"
                @click="saveRequiredStages"
                :disabled="isSavingRequiredStages"
                class="px-5 py-2 rounded-xl bg-[#0f2a4a] hover:bg-[#091c33] disabled:opacity-50 text-white text-xs sm:text-sm font-semibold transition cursor-pointer"
              >
                {{ isSavingRequiredStages ? 'پاشەکەوتکردن...' : 'پاشەکەوتکردنی قۆناغەکان' }}
              </button>
            </div>
          </div>
        </div>
      </Teleport>
    </div>
  </Layout>
</template>
