<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import { ref, computed, onMounted, onUnmounted } from 'vue'

type ChoiceCount = {
  value: string
  label: string
  count: number
}

type ChoiceRow = {
  id: number
  choice_1: string | null
  choice_2: string | null
  choice_3: string | null
  choice_1_label: string
  choice_2_label: string
  choice_3_label: string
  education_year: string
  updated_at: number | null
  student: {
    id: number | null
    name: string | null
    serial_number: string | null
    group: string | null
    class_name: string | null
  }
}

const props = defineProps<{
  enabled: boolean
  closesAt: string | null
  educationYear: string
  educationYears: string[]
  counts: ChoiceCount[]
  totalThirdStageStudents: number
  submittedCount: number
  choices: ChoiceRow[]
}>()

const selectedYear = ref(props.educationYear)

// ── Deadline form ──
function toLocalInput(iso: string | null): string {
  if (!iso) return ''
  const d = new Date(iso)
  // Format: YYYY-MM-DDTHH:mm (for datetime-local input)
  const pad = (n: number) => n.toString().padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
}

const deadlineForm = useForm({
  closes_at: toLocalInput(props.closesAt),
})

// ── Live countdown in admin ──
const now = ref(Date.now())
let timer: ReturnType<typeof setInterval> | null = null

onMounted(() => {
  timer = setInterval(() => { now.value = Date.now() }, 1000)
})
onUnmounted(() => { if (timer) clearInterval(timer) })

const remaining = computed(() => {
  if (!props.closesAt) return null
  const diff = new Date(props.closesAt).getTime() - now.value
  if (diff <= 0) return null
  const days = Math.floor(diff / (1000 * 60 * 60 * 24))
  const hours = Math.floor((diff / (1000 * 60 * 60)) % 24)
  const minutes = Math.floor((diff / (1000 * 60)) % 60)
  const seconds = Math.floor((diff / 1000) % 60)
  return { days, hours, minutes, seconds }
})

function pad(n: number): string {
  return n.toString().padStart(2, '0')
}

function setDeadline() {
  deadlineForm.post(route('admin.future-stage-choices.set-deadline'), {
    preserveScroll: true,
  })
}

function clearDeadline() {
  deadlineForm.closes_at = ''
  deadlineForm.post(route('admin.future-stage-choices.set-deadline'), {
    preserveScroll: true,
  })
}

function changeYear() {
  router.get(route('admin.future-stage-choices.index'), {
    education_year: selectedYear.value,
  }, {
    preserveState: true,
    preserveScroll: true,
  })
}

function downloadExcel() {
  window.open(route('admin.future-stage-choices.export', {
    education_year: selectedYear.value,
  }), '_blank')
}

function formatDate(timestamp: number | null): string {
  if (!timestamp) return '-'

  return new Date(timestamp * 1000).toLocaleString('en-GB', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const rankBadgeClasses: Record<number, string> = {
  1: 'bg-amber-100 text-amber-700 border-amber-300',
  2: 'bg-slate-100 text-slate-600 border-slate-300',
  3: 'bg-orange-100 text-orange-700 border-orange-300',
}
</script>

<template>
  <Head title="ئەنجامی هەڵبژاردنی قۆناغ" />

  <AppLayout>
    <div class="mx-auto max-w-7xl space-y-6" dir="rtl">
      <!-- Header -->
      <section class="rounded-lg border border-slate-200 bg-white p-4 sm:p-6 shadow-sm">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
          <div>
            <p class="text-sm font-semibold text-blue-700">قۆناغی سێیەم</p>
            <h1 class="mt-1 text-xl sm:text-2xl font-bold text-slate-900">ئەنجامی هەڵبژاردنی قۆناغی داهاتوو</h1>
          </div>

          <div class="flex flex-col gap-3 sm:flex-row sm:items-center w-full md:w-auto">
            <select
              v-model="selectedYear"
              class="w-full sm:w-auto rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold"
              @change="changeYear"
            >
              <option v-for="year in educationYears" :key="year" :value="year">
                ساڵی خوێندن: {{ year }}
              </option>
            </select>

            <button
              type="button"
              class="w-full sm:w-auto rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 text-center"
              @click="downloadExcel"
            >
              داگرتنی Excel
            </button>
          </div>
        </div>
      </section>

      <!-- Deadline settings -->
      <section class="rounded-lg border border-slate-200 bg-white p-4 sm:p-6 shadow-sm">
        <h2 class="text-lg font-semibold text-slate-900 mb-4">کاتی داخستنی فۆڕم</h2>

        <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
          <div class="flex-1 w-full">
            <label class="block text-sm font-medium text-slate-700 mb-1">بەروار و کات</label>
            <input
              v-model="deadlineForm.closes_at"
              type="datetime-local"
              class="w-full sm:w-1/2 md:w-1/3 rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-semibold focus:border-blue-500 focus:ring-blue-500"
            />
            <p v-if="deadlineForm.errors.closes_at" class="mt-1 text-sm text-red-600">{{ deadlineForm.errors.closes_at }}</p>
          </div>

          <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
            <button
              type="button"
              :disabled="deadlineForm.processing || !deadlineForm.closes_at"
              class="w-full sm:w-auto rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:bg-slate-400 text-center"
              @click="setDeadline"
            >
              {{ deadlineForm.processing ? '...' : 'دانانی کات' }}
            </button>

            <button
              v-if="closesAt"
              type="button"
              :disabled="deadlineForm.processing"
              class="w-full sm:w-auto rounded-lg border border-red-300 bg-white px-5 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50 disabled:cursor-not-allowed disabled:text-slate-400 text-center"
              @click="clearDeadline"
            >
              لابردنی کات
            </button>
          </div>
        </div>

        <!-- Status indicator -->
        <div class="mt-4">
          <div v-if="remaining" class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 rounded-lg border border-green-200 bg-green-50 p-3">
            <span class="flex h-3 w-3 rounded-full bg-green-500 animate-pulse"></span>
            <span class="text-sm font-semibold text-green-700">فۆڕم چالاکە –</span>
            <span class="text-sm font-bold text-green-800" dir="ltr">
              <template v-if="remaining.days > 0">{{ remaining.days }} ڕۆژ و </template>
              {{ pad(remaining.hours) }}:{{ pad(remaining.minutes) }}:{{ pad(remaining.seconds) }}
              ماوە
            </span>
          </div>
          <div v-else-if="closesAt" class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 rounded-lg border border-red-200 bg-red-50 p-3">
            <span class="flex h-3 w-3 rounded-full bg-red-500"></span>
            <span class="text-sm font-semibold text-red-700">فۆڕم داخراوە – کاتی داخستن تێپەڕیوە</span>
          </div>
          <div v-else class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
            <span class="flex h-3 w-3 rounded-full bg-slate-400"></span>
            <span class="text-sm font-semibold text-slate-600">هیچ کاتێک دانەنراوە – فۆڕم ناچالاکە</span>
          </div>
        </div>
      </section>

      <!-- Summary cards -->
      <section class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-slate-200 bg-white p-4 sm:p-5 shadow-sm">
          <p class="text-sm font-medium text-slate-500">پێشکەشکراو</p>
          <p class="mt-2 text-3xl font-bold text-slate-900">{{ submittedCount }}</p>
          <p class="mt-1 text-sm text-slate-500">لە کۆی {{ totalThirdStageStudents }} خوێندکار</p>
        </div>

        <div
          v-for="item in counts"
          :key="item.value"
          class="rounded-lg border border-slate-200 bg-white p-4 sm:p-5 shadow-sm"
        >
          <p class="text-sm font-medium text-slate-500">{{ item.label }} <span class="text-xs text-slate-400">(هەڵبژاردنی یەکەم)</span></p>
          <p class="mt-2 text-3xl font-bold text-slate-900">{{ item.count }}</p>
        </div>
      </section>

      <!-- Choices table -->
      <section class="rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-4 sm:px-6 py-4">
          <h2 class="text-lg font-semibold text-slate-900">هەڵبژاردنی خوێندکاران</h2>
        </div>

        <div v-if="choices.length === 0" class="px-6 py-12 text-center text-sm text-slate-500">
          هێشتا هیچ هەڵبژاردنێک پێشکەش نەکراوە.
        </div>

        <div v-else>
          <!-- Desktop Table -->
          <div class="hidden lg:block overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-slate-100 bg-slate-50 text-slate-600">
                <th class="whitespace-nowrap px-4 py-3 text-right font-semibold">#</th>
                <th class="whitespace-nowrap px-4 py-3 text-right font-semibold">خوێندکار</th>
                <th class="whitespace-nowrap px-4 py-3 text-right font-semibold">ژمارە</th>
                <th class="whitespace-nowrap px-4 py-3 text-right font-semibold">گرووپ</th>
                <th class="whitespace-nowrap px-4 py-3 text-right font-semibold">ساڵی خوێندن</th>
                <th class="whitespace-nowrap px-4 py-3 text-center font-semibold">هەڵبژاردنی ١</th>
                <th class="whitespace-nowrap px-4 py-3 text-center font-semibold">هەڵبژاردنی ٢</th>
                <th class="whitespace-nowrap px-4 py-3 text-center font-semibold">هەڵبژاردنی ٣</th>
                <th class="whitespace-nowrap px-4 py-3 text-right font-semibold">نوێکراوەتەوە</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(row, index) in choices" :key="row.id" class="border-b border-slate-100 hover:bg-slate-50">
                <td class="whitespace-nowrap px-4 py-3.5 text-slate-500">{{ index + 1 }}</td>
                <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-slate-900">{{ row.student.name }}</td>
                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">{{ row.student.serial_number || '-' }}</td>
                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">{{ row.student.group || '-' }}</td>
                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">{{ row.education_year }}</td>
                <td class="whitespace-nowrap px-4 py-3.5 text-center">
                  <span
                    v-if="row.choice_1_label && row.choice_1_label !== '-'"
                    class="inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs font-semibold"
                    :class="rankBadgeClasses[1]"
                  >
                    <span class="font-bold">١</span>
                    {{ row.choice_1_label }}
                  </span>
                  <span v-else class="text-slate-400">-</span>
                </td>
                <td class="whitespace-nowrap px-4 py-3.5 text-center">
                  <span
                    v-if="row.choice_2_label && row.choice_2_label !== '-'"
                    class="inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs font-semibold"
                    :class="rankBadgeClasses[2]"
                  >
                    <span class="font-bold">٢</span>
                    {{ row.choice_2_label }}
                  </span>
                  <span v-else class="text-slate-400">-</span>
                </td>
                <td class="whitespace-nowrap px-4 py-3.5 text-center">
                  <span
                    v-if="row.choice_3_label && row.choice_3_label !== '-'"
                    class="inline-flex items-center gap-1 rounded-full border px-3 py-1 text-xs font-semibold"
                    :class="rankBadgeClasses[3]"
                  >
                    <span class="font-bold">٣</span>
                    {{ row.choice_3_label }}
                  </span>
                  <span v-else class="text-slate-400">-</span>
                </td>
                <td class="whitespace-nowrap px-4 py-3.5 text-slate-600">{{ formatDate(row.updated_at) }}</td>
              </tr>
            </tbody>
          </table>
          </div>

          <!-- Mobile Cards -->
          <div class="lg:hidden p-4 space-y-4 bg-slate-50">
            <div v-for="(row, index) in choices" :key="row.id" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm flex flex-col gap-3">
              <div class="flex justify-between items-center border-b border-slate-100 pb-2">
                <span class="font-bold text-slate-900">{{ row.student.name }}</span>
                <span class="text-xs font-semibold bg-slate-100 text-slate-500 px-2 py-1 rounded-full">#{{ index + 1 }}</span>
              </div>
              
              <div class="grid grid-cols-2 gap-2 text-sm">
                <div>
                  <span class="text-slate-500 block text-xs">سڕیاڵ</span>
                  <span class="font-medium text-slate-900">{{ row.student.serial_number || '-' }}</span>
                </div>
                <div>
                  <span class="text-slate-500 block text-xs">گرووپ</span>
                  <span class="font-medium text-slate-900">{{ row.student.group || '-' }}</span>
                </div>
                <div>
                  <span class="text-slate-500 block text-xs">ساڵی خوێندن</span>
                  <span class="font-medium text-slate-900">{{ row.education_year }}</span>
                </div>
                <div>
                  <span class="text-slate-500 block text-xs">نوێکراوەتەوە</span>
                  <span class="font-medium text-slate-900" dir="ltr">{{ formatDate(row.updated_at) }}</span>
                </div>
              </div>

              <div class="space-y-2 mt-2 pt-2 border-t border-slate-100">
                <div class="flex justify-between items-center text-sm">
                  <span class="text-slate-500">هەڵبژاردنی یەکەم:</span>
                  <span
                    v-if="row.choice_1_label && row.choice_1_label !== '-'"
                    class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-semibold"
                    :class="rankBadgeClasses[1]"
                  >
                    {{ row.choice_1_label }}
                  </span>
                  <span v-else class="text-slate-400">-</span>
                </div>
                <div class="flex justify-between items-center text-sm">
                  <span class="text-slate-500">هەڵبژاردنی دووەم:</span>
                  <span
                    v-if="row.choice_2_label && row.choice_2_label !== '-'"
                    class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-semibold"
                    :class="rankBadgeClasses[2]"
                  >
                    {{ row.choice_2_label }}
                  </span>
                  <span v-else class="text-slate-400">-</span>
                </div>
                <div class="flex justify-between items-center text-sm">
                  <span class="text-slate-500">هەڵبژاردنی سێیەم:</span>
                  <span
                    v-if="row.choice_3_label && row.choice_3_label !== '-'"
                    class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs font-semibold"
                    :class="rankBadgeClasses[3]"
                  >
                    {{ row.choice_3_label }}
                  </span>
                  <span v-else class="text-slate-400">-</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </AppLayout>
</template>
