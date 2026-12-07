<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, ref } from 'vue'
import axios from 'axios'
import { route } from 'ziggy-js'

type BackupItem = {
  path: string
  name: string
  size: number
  lastModified: number
}

const props = defineProps<{
  backupDisk: string
  backupName: string
  destination: string
  backups: BackupItem[]
  backupEnabled: boolean
}>()

const page = usePage()
const processing = ref(false)
const backupEnabled = ref(props.backupEnabled)
const togglingBackup = ref(false)
const deletingPath = ref<string | null>(null)
const confirmDeletePath = ref<string | null>(null)

// Progress tracking
const progressPercent = ref(0)
const progressMessage = ref('')
const progressFailed = ref(false)
let pollTimer: ReturnType<typeof setInterval> | null = null

const flashSuccess = computed(() => page.props.flash?.success as string | undefined)
const flashError = computed(() => (page.props.flash?.error ?? page.props.flash?.errors) as string | undefined)

function formatDate(timestamp: number): string {
  return new Date(timestamp * 1000).toLocaleString('en-GB', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}

function formatSize(bytes: number): string {
  const mb = bytes / 1024 / 1024
  if (mb < 1) {
    return `${(bytes / 1024).toFixed(1)} KB`
  }
  return `${mb.toFixed(2)} MB`
}

function startPolling() {
  stopPolling()
  pollTimer = setInterval(async () => {
    try {
      const res = await axios.get(route('backups.progress'))
      const data = res.data

      progressPercent.value = data.percent ?? 0
      progressMessage.value = data.message ?? ''
      progressFailed.value = data.failed ?? false

      // Stop polling when done or failed
      if (!data.active && (data.percent >= 100 || data.failed)) {
        stopPolling()
      }
    } catch {
      // ignore fetch errors during polling
    }
  }, 1000)
}

function stopPolling() {
  if (pollTimer) {
    clearInterval(pollTimer)
    pollTimer = null
  }
}

onBeforeUnmount(() => {
  stopPolling()
})

async function runBackup() {
  if (processing.value || !backupEnabled.value) return

  processing.value = true
  progressPercent.value = 0
  progressMessage.value = 'دەستپێکردنی باکئەپ...'
  progressFailed.value = false

  // Start polling for progress
  startPolling()

  try {
    const res = await axios.post(route('backups.telegram.run'), {})
    const data = res.data

    stopPolling()

    if (data.ok) {
      progressPercent.value = 100
      progressMessage.value = 'باکئەپ تەواو بوو!'
      // Reload the page to refresh the backup list
      setTimeout(() => {
        router.reload({ only: ['backups'] })
        processing.value = false
        // Reset progress after a moment
        setTimeout(() => {
          progressPercent.value = 0
          progressMessage.value = ''
        }, 3000)
      }, 1500)
    } else {
      progressFailed.value = true
      progressMessage.value = data.message || 'هەڵەیەک ڕوویدا'
      processing.value = false
    }
  } catch (error: any) {
    stopPolling()
    progressFailed.value = true
    const serverMessage = error?.response?.data?.message
    progressMessage.value = 'هەڵەی تۆڕ — تکایە دووبارە هەوڵ بدەوە'
    if (serverMessage) progressMessage.value = serverMessage
    processing.value = false
  }
}

async function toggleBackup() {
  if (togglingBackup.value || processing.value) return

  togglingBackup.value = true

  try {
    const nextValue = !backupEnabled.value
    const res = await axios.post(route('backups.toggle'), { enabled: nextValue })
    backupEnabled.value = !!res.data.enabled
  } finally {
    togglingBackup.value = false
  }
}

function downloadBackup(path: string) {
  window.open(route('backups.download', { path }), '_blank')
}

function confirmDelete(path: string) {
  confirmDeletePath.value = path
}

function cancelDelete() {
  confirmDeletePath.value = null
}

function deleteBackup(path: string) {
  deletingPath.value = path
  confirmDeletePath.value = null

  router.delete(route('backups.destroy'), {
    data: { path },
    preserveScroll: true,
    onFinish: () => {
      deletingPath.value = null
    },
  })
}
</script>

<template>
  <Head title="باکئەپەکان" />

  <AppLayout>
    <div class="mx-auto max-w-5xl space-y-6" dir="rtl">
      <!-- Header + Action -->
      <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <h1 class="text-2xl font-bold text-slate-900">بەڕێوەبردنی باکئەپ</h1>
            <p class="mt-1 text-sm text-slate-600">
              باکئەپی داتابەیس کە تەنها بۆ ئەدمینەکانە و بە نهێنی دەنێردرێت لە ڕێگەی بۆتی تێلێگرام.
            </p>
          </div>

          <div class="flex w-full flex-col gap-3 sm:w-auto sm:items-end">
          <button
            type="button"
            :disabled="togglingBackup || processing"
            class="inline-flex items-center justify-between gap-3 rounded-lg border px-4 py-2 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-70"
            :class="backupEnabled ? 'border-green-200 bg-green-50 text-green-700' : 'border-red-200 bg-red-50 text-red-700'"
            @click="toggleBackup"
          >
            <span>{{ backupEnabled ? 'Backup ON' : 'Backup OFF' }}</span>
            <span class="relative h-6 w-11 rounded-full transition" :class="backupEnabled ? 'bg-green-500' : 'bg-slate-300'">
              <span class="absolute top-1 h-4 w-4 rounded-full bg-white shadow transition" :class="backupEnabled ? 'left-1' : 'left-6'" />
            </span>
          </button>

          <button
            type="button"
            :disabled="processing || !backupEnabled"
            class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:bg-slate-400 sm:w-auto"
            @click="runBackup"
          >
            <svg v-if="processing" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
            </svg>
            {{ processing ? 'باکئەپ لە کاردایە...' : 'باکئەپ بنێرە بۆ تێلێگرام' }}
          </button>
          </div>
        </div>

        <!-- Progress Bar -->
        <div
          v-if="processing || progressPercent > 0"
          class="mt-5 overflow-hidden rounded-xl border bg-slate-50 p-4 transition-all duration-300"
          :class="{
            'border-blue-200': !progressFailed && progressPercent < 100,
            'border-green-200': progressPercent === 100,
            'border-red-200': progressFailed,
          }"
        >
          <!-- Percent + Message -->
          <div class="mb-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
              <!-- Spinner while active -->
              <svg
                v-if="processing && !progressFailed && progressPercent < 100"
                class="h-5 w-5 animate-spin text-blue-600"
                viewBox="0 0 24 24"
                fill="none"
              >
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
              </svg>
              <!-- Check on success -->
              <svg
                v-else-if="progressPercent === 100"
                xmlns="http://www.w3.org/2000/svg"
                class="h-5 w-5 text-green-600"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
              >
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <!-- X on failure -->
              <svg
                v-else-if="progressFailed"
                xmlns="http://www.w3.org/2000/svg"
                class="h-5 w-5 text-red-600"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
              >
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>

              <span
                class="text-sm font-medium"
                :class="{
                  'text-blue-800': !progressFailed && progressPercent < 100,
                  'text-green-800': progressPercent === 100,
                  'text-red-800': progressFailed,
                }"
              >
                {{ progressMessage }}
              </span>
            </div>

            <span
              class="text-lg font-bold tabular-nums"
              :class="{
                'text-blue-700': !progressFailed && progressPercent < 100,
                'text-green-700': progressPercent === 100,
                'text-red-700': progressFailed,
              }"
            >
              {{ progressPercent }}%
            </span>
          </div>

          <!-- Bar -->
          <div class="h-3 w-full overflow-hidden rounded-full bg-slate-200">
            <div
              class="h-full rounded-full transition-all duration-500 ease-out"
              :class="{
                'bg-gradient-to-r from-blue-500 to-blue-600': !progressFailed && progressPercent < 100,
                'bg-gradient-to-r from-green-500 to-green-600': progressPercent === 100,
                'bg-gradient-to-r from-red-500 to-red-600': progressFailed,
              }"
              :style="{ width: `${progressPercent}%` }"
            />
          </div>
        </div>

        <!-- Flash Messages -->
        <div v-if="flashSuccess && !processing" class="mt-5 flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          {{ flashSuccess }}
        </div>

        <div v-if="flashError && !processing" class="mt-5 flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          {{ flashError }}
        </div>
      </section>

      <!-- Info Cards -->
      <section class="grid gap-4 md:grid-cols-2">
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
          <p class="text-sm font-medium text-slate-500">کۆی باکئەپەکان</p>
          <p class="mt-2 text-2xl font-bold text-slate-900">{{ backups.length }}</p>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
          <p class="text-sm font-medium text-slate-500">شوێنی ناردن</p>
          <p class="mt-2 text-lg font-semibold text-slate-900">{{ destination }}</p>
        </div>
      </section>

      <!-- Backup List -->
      <section class="rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-6 py-4">
          <h2 class="text-lg font-semibold text-slate-900">لیستی باکئەپەکان</h2>
        </div>

        <!-- Empty State -->
        <div v-if="backups.length === 0" class="px-6 py-12 text-center">
          <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-12 w-12 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
          </svg>
          <p class="mt-4 text-sm text-slate-500">هێشتا هیچ باکئەپێک نەدۆزرایەوە</p>
        </div>

        <!-- Table -->
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-slate-100 bg-slate-50 text-slate-600">
                <th class="whitespace-nowrap px-6 py-3 text-right font-semibold">#</th>
                <th class="whitespace-nowrap px-6 py-3 text-right font-semibold">ناوی فایل</th>
                <th class="whitespace-nowrap px-6 py-3 text-right font-semibold">بەروار</th>
                <th class="whitespace-nowrap px-6 py-3 text-right font-semibold">قەبارە</th>
                <th class="whitespace-nowrap px-6 py-3 text-center font-semibold">کردارەکان</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(backup, index) in backups"
                :key="backup.path"
                class="border-b border-slate-100 transition-colors hover:bg-slate-50"
              >
                <td class="whitespace-nowrap px-6 py-3.5 text-slate-500">{{ index + 1 }}</td>
                <td class="whitespace-nowrap px-6 py-3.5">
                  <div class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 shrink-0 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                    </svg>
                    <span class="font-medium text-slate-900">{{ backup.name }}</span>
                  </div>
                </td>
                <td class="whitespace-nowrap px-6 py-3.5 text-slate-600">{{ formatDate(backup.lastModified) }}</td>
                <td class="whitespace-nowrap px-6 py-3.5 text-slate-600">{{ formatSize(backup.size) }}</td>
                <td class="whitespace-nowrap px-6 py-3.5">
                  <div class="flex items-center justify-center gap-2">
                    <!-- Download -->
                    <button
                      type="button"
                      class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100"
                      title="داگرتن"
                      @click="downloadBackup(backup.path)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                      </svg>
                      داگرتن
                    </button>

                    <!-- Delete -->
                    <button
                      v-if="confirmDeletePath !== backup.path"
                      type="button"
                      :disabled="deletingPath === backup.path"
                      class="inline-flex items-center gap-1 rounded-md bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100 disabled:opacity-50"
                      title="سڕینەوە"
                      @click="confirmDelete(backup.path)"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                      </svg>
                      سڕینەوە
                    </button>

                    <!-- Confirm Delete -->
                    <div v-else class="flex items-center gap-1">
                      <button
                        type="button"
                        class="rounded-md bg-red-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-red-700"
                        @click="deleteBackup(backup.path)"
                      >
                        دڵنیایت؟
                      </button>
                      <button
                        type="button"
                        class="rounded-md bg-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-300"
                        @click="cancelDelete"
                      >
                        نەخێر
                      </button>
                    </div>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </AppLayout>
</template>
