<script setup>
import { ref, computed, onMounted } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const props = defineProps({
  teachers: Object,
  filters: Object,
  stats: Object,
  pagination: String,
})

const page = usePage()

onMounted(() => {
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success)
  }
  if (page.props.flash?.error) {
    toast.error(page.props.flash.error)
  }
})

// Search & Filter state
const search = ref(props.filters?.search || '')
const canLoginFilter = ref(props.filters?.can_login !== undefined ? String(props.filters.can_login) : 'all')
const loadingId = ref(null)
const isBulkProcessing = ref(false)

// Bulk selection
const selectedTeachers = ref([])
const selectAll = ref(false)

function toggleSelectAll() {
  if (selectAll.value) {
    selectedTeachers.value = props.teachers?.data ? props.teachers.data.map(t => t.id) : []
  } else {
    selectedTeachers.value = []
  }
}

// Apply Filters
function applyFilters() {
  router.get(
    route('teacher.manage'),
    {
      search: search.value || undefined,
      can_login: canLoginFilter.value !== 'all' ? canLoginFilter.value : undefined,
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  )
}

function resetFilters() {
  search.value = ''
  canLoginFilter.value = 'all'
  applyFilters()
}

// Single Toggle Action
function toggleTeacherStatus(teacher) {
  loadingId.value = teacher.id
  const targetStatus = !teacher.can_login

  router.post(
    route('teacher.toggle-login', { teacher: teacher.id }),
    { can_login: targetStatus },
    {
      preserveScroll: true,
      onFinish: () => {
        loadingId.value = null
      },
      onError: () => {
        toast.error('هەڵەیەک ڕوویدا لە کاتی نوێکردنەوەی دۆخەکە!')
      },
    }
  )
}

// Bulk Modal Confirmation
const showBulkModal = ref(false)
const bulkTargetStatus = ref(true)

function confirmBulkAction(status) {
  bulkTargetStatus.value = status
  showBulkModal.value = true
}

function closeBulkModal() {
  showBulkModal.value = false
}

function executeBulkAction() {
  isBulkProcessing.value = true
  router.post(
    route('teacher.bulk-toggle-login'),
    {
      status: bulkTargetStatus.value,
      teacher_ids: selectedTeachers.value.length > 0 ? selectedTeachers.value : null,
    },
    {
      preserveScroll: true,
      onSuccess: () => {
        closeBulkModal()
        selectedTeachers.value = []
        selectAll.value = false
      },
      onError: () => {
        toast.error('هەڵەیەک ڕوویدا لە کاتی جێبەجێکردنی کردارەکەدا!')
      },
      onFinish: () => {
        isBulkProcessing.value = false
      },
    }
  )
}
</script>

<template>
  <Layout>
    <div class="p-3 md:p-6 bg-gray-50 min-h-screen text-gray-800" dir="rtl">
      <!-- Breadcrumb & Top Bar -->
      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <div>
          <h1 class="text-xl md:text-2xl font-extrabold text-gray-900 flex items-center gap-2">
            <span>🔐</span>
            <span>بەڕێوەبردنی چوونەژوورەوەی مامۆستایان</span>
          </h1>
          
        </div>

        <!-- Action buttons -->
        <div class="flex items-center gap-2">
         
          <Link
            :href="route('teacher.create')"
            class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium text-sm rounded-lg shadow-sm transition"
          >
            <span>✚</span>
            <span>مامۆستای نوێ</span>
          </Link>
           <Link
            :href="route('teacher.index')"
            class="inline-flex items-center gap-2 px-4 py-2 bg-gray-400 border border-gray-600 hover:bg-gray-500 text-gray-700 font-medium text-sm rounded-lg border border-gray-300 shadow-sm transition"
          >
            <span>↩️</span>
      
          </Link>
        </div>
      </div>

      <!-- Stat Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <!-- Total Teachers -->
        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-200 flex items-center justify-between">
          <div>
            <p class="text-xs md:text-sm font-medium text-gray-500">کۆی گشتی مامۆستایان</p>
            <p class="text-2xl md:text-3xl font-black text-gray-900 mt-1">
              {{ stats?.total ?? 0 }}
            </p>
          </div>
          <div class="w-12 h-12 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-xl shadow-inner">
            👨‍🏫
          </div>
        </div>

        <!-- Allowed to Login -->
        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-200 flex items-center justify-between">
          <div>
            <p class="text-xs md:text-sm font-medium text-gray-500">ڕێگەپێدراو (چالاک)</p>
            <p class="text-2xl md:text-3xl font-black text-emerald-600 mt-1">
              {{ stats?.allowed ?? 0 }}
            </p>
          </div>
          <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shadow-inner">
            ✅
          </div>
        </div>

        <!-- Blocked from Login -->
        <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-200 flex items-center justify-between">
          <div>
            <p class="text-xs md:text-sm font-medium text-gray-500">ناچالاککراو (ڕاگیراو)</p>
            <p class="text-2xl md:text-3xl font-black text-rose-600 mt-1">
              {{ stats?.blocked ?? 0 }}
            </p>
          </div>
          <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center text-xl shadow-inner">
            🚫
          </div>
        </div>
      </div>

      <!-- Filter and Bulk Action Card -->
      <div class="bg-white rounded-xl p-4 md:p-5 shadow-sm border border-gray-200 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <!-- Search & Filter Controls -->
          <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
            <!-- Search -->
            <div class="relative flex-1">
              <input
                v-model="search"
                @keyup.enter="applyFilters"
                type="text"
                placeholder="گەڕان بەپێی ناو یان ئیمەیڵ..."
                class="w-full pl-3 pr-9 py-2 text-sm bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:bg-white transition outline-none"
              />
              <span class="absolute right-3 top-2.5 text-gray-400 text-sm">🔍</span>
            </div>

            <!-- Status Dropdown -->
            <div class="w-full sm:w-48">
              <select
                v-model="canLoginFilter"
                @change="applyFilters"
                class="w-full py-2 px-3 text-sm bg-gray-50 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:bg-white transition outline-none"
              >
                <option value="all">هەموو دۆخەکان</option>
                <option value="1">تەنها ڕێگەپێدراوەکان (چالاک)</option>
                <option value="0">تەنها ناچالاکەکان (ڕاگیراو)</option>
              </select>
            </div>

            <!-- Search Button -->
            <button
              @click="applyFilters"
              class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition"
            >
              فلتەر
            </button>

            <!-- Reset Button -->
            <button
              v-if="search || canLoginFilter !== 'all'"
              @click="resetFilters"
              class="px-3 py-2 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm rounded-lg transition"
            >
              پاککردنەوە
            </button>
          </div>

          <!-- Bulk Actions -->
          <div class="flex flex-wrap items-center gap-2 border-t lg:border-t-0 pt-3 lg:pt-0">
            <span class="text-xs text-gray-500 ml-1">کرداری بەکۆمەڵ:</span>
            <button
              @click="confirmBulkAction(true)"
              class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold rounded-md transition flex items-center gap-1.5"
            >
              <span>✓</span>
              <span>
                {{ selectedTeachers.length > 0 ? `ڕێگەدان بە (${selectedTeachers.length}) هەڵبژێردراو` : 'ڕێگەدان بە هەمووان' }}
              </span>
            </button>
            <button
              @click="confirmBulkAction(false)"
              class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold rounded-md transition flex items-center gap-1.5"
            >
              <span>✕</span>
              <span>
                {{ selectedTeachers.length > 0 ? `ناچالاککردنی (${selectedTeachers.length}) هەڵبژێردراو` : 'ناچالاککردنی هەمووان' }}
              </span>
            </button>
          </div>
        </div>
      </div>

      <!-- Desktop Table View -->
      <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full border-collapse">
          <thead>
            <tr class="bg-gray-100 text-gray-700 text-xs font-bold uppercase tracking-wider border-b border-gray-200">
              <th class="p-4 text-right w-10">
                <input
                  type="checkbox"
                  v-model="selectAll"
                  @change="toggleSelectAll"
                  class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 cursor-pointer"
                />
              </th>
              <th class="p-4 text-right">مامۆستا</th>
              <th class="p-4 text-right">ئیمەیڵ</th>
              <th class="p-4 text-right">ڕەگەز</th>
              <th class="p-4 text-right">بابەتەکان</th>
              <th class="p-4 text-center">دۆخی چوونەژوورەوە</th>
              <th class="p-4 text-center">گۆڕینی دۆخ</th>
              <th class="p-4 text-center">کردار</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200 text-sm">
            <tr
              v-if="teachers?.data?.length"
              v-for="teacher in teachers.data"
              :key="teacher.id"
              class="hover:bg-gray-50/80 transition duration-150"
              :class="{ 'bg-rose-50/30': !teacher.can_login }"
            >
              <!-- Checkbox -->
              <td class="p-4 text-right">
                <input
                  type="checkbox"
                  :value="teacher.id"
                  v-model="selectedTeachers"
                  class="w-4 h-4 text-blue-600 rounded border-gray-300 focus:ring-blue-500 cursor-pointer"
                />
              </td>

              <!-- Name -->
              <td class="p-4">
                <div class="flex items-center gap-3">
                  <div
                    class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-sm shadow-sm"
                    :class="teacher.can_login ? 'bg-blue-100 text-blue-700' : 'bg-gray-200 text-gray-500'"
                  >
                    {{ teacher.user?.name ? teacher.user.name.charAt(0) : '?' }}
                  </div>
                  <div>
                    <span class="font-bold text-gray-900 block">{{ teacher.user?.name }}</span>
                    <span class="text-xs text-gray-500">ID: {{ teacher.id }}</span>
                  </div>
                </div>
              </td>

              <!-- Email -->
              <td class="p-4 font-mono text-xs text-gray-600" dir="ltr">
                {{ teacher.user?.email }}
              </td>

              <!-- Gender -->
              <td class="p-4 text-gray-600">
                <span v-if="teacher.gender === 'male'" class="text-blue-700 font-medium">نێر</span>
                <span v-else class="text-pink-700 font-medium">مێ</span>
              </td>

              <!-- Subjects -->
              <td class="p-4 max-w-xs">
                <div class="flex flex-wrap gap-1">
                  <span
                    v-for="subject in teacher.subjects?.slice(0, 4)"
                    :key="subject.id"
                    class="bg-gray-100 text-gray-700 text-xs px-2 py-0.5 rounded-full border border-gray-200 font-mono"
                  >
                    {{ subject.subject_code }}
                  </span>
                  <span
                    v-if="teacher.subjects?.length > 4"
                    class="bg-gray-200 text-gray-600 text-xs px-1.5 py-0.5 rounded-full font-semibold"
                  >
                    +{{ teacher.subjects.length - 4 }}
                  </span>
                  <span v-if="!teacher.subjects?.length" class="text-xs text-gray-400 italic">
                    هیچ نییە
                  </span>
                </div>
              </td>

              <!-- Login Status Badge -->
              <td class="p-4 text-center">
                <span
                  v-if="teacher.can_login"
                  class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 shadow-sm"
                >
                  <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                  <span>ڕێگەپێدراو (چالاک)</span>
                </span>
                <span
                  v-else
                  class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200 shadow-sm"
                >
                  <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                  <span>ناچالاک (ڕاگیراو)</span>
                </span>
              </td>

              <!-- Switch / Toggle Button -->
              <td class="p-4 text-center">
                <button
                  @click="toggleTeacherStatus(teacher)"
                  :disabled="loadingId === teacher.id"
                  type="button"
                  class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
                  :class="teacher.can_login ? 'bg-emerald-600' : 'bg-gray-300'"
                  :title="teacher.can_login ? 'کلیک بکە بۆ ناچالاککردن' : 'کلیک بکە بۆ چالاککردن'"
                >
                  <span
                    aria-hidden="true"
                    class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                    :class="teacher.can_login ? '-translate-x-5' : 'translate-x-0'"
                  ></span>
                </button>
              </td>

              <!-- Actions -->
              <td class="p-4 text-center">
                <Link
                  :href="route('teacher.edit', { teacher: teacher.id })"
                  class="p-1.5 text-gray-500 hover:text-blue-600 hover:bg-blue-50 rounded transition"
                  title="دەستکاری"
                >
                  ✏️
                </Link>
              </td>
            </tr>

            <!-- Empty State -->
            <tr v-else>
              <td colspan="8" class="text-center py-12 text-gray-500 bg-gray-50">
                <div class="flex flex-col items-center justify-center">
                  <span class="text-4xl mb-2">🔍</span>
                  <p class="font-bold text-base text-gray-700">هیچ مامۆستایەک نەدۆزرایەوە</p>
                  <p class="text-xs text-gray-500 mt-1">تکایە فلتەرەکان بگۆڕە یان بپشکنە</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards View -->
      <div class="md:hidden space-y-3">
        <div
          v-if="teachers?.data?.length"
          v-for="teacher in teachers.data"
          :key="teacher.id"
          class="bg-white rounded-xl p-4 shadow-sm border border-gray-200 transition"
          :class="{ 'border-rose-300 bg-rose-50/20': !teacher.can_login }"
        >
          <div class="flex items-start justify-between gap-3 mb-3">
            <div class="flex items-center gap-3">
              <div
                class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm shadow-sm"
                :class="teacher.can_login ? 'bg-blue-100 text-blue-700' : 'bg-gray-200 text-gray-500'"
              >
                {{ teacher.user?.name ? teacher.user.name.charAt(0) : '?' }}
              </div>
              <div>
                <h3 class="font-bold text-gray-900 text-base">{{ teacher.user?.name }}</h3>
                <p class="text-xs text-gray-500 font-mono" dir="ltr">{{ teacher.user?.email }}</p>
              </div>
            </div>

            <!-- Login Status Badge -->
            <span
              v-if="teacher.can_login"
              class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200"
            >
              چالاک
            </span>
            <span
              v-else
              class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-200"
            >
              ناچالاک
            </span>
          </div>

          <!-- Extra details -->
          <div class="text-xs text-gray-600 space-y-1 mb-3 bg-gray-50 p-2.5 rounded-lg">
            <p>
              <span class="font-semibold text-gray-700">ڕەگەز:</span>
              {{ teacher.gender === 'male' ? 'نێر' : 'مێ' }}
            </p>
            <div class="flex flex-wrap items-center gap-1 mt-1">
              <span class="font-semibold text-gray-700">بابەتەکان:</span>
              <span
                v-for="subject in teacher.subjects"
                :key="subject.id"
                class="bg-white text-gray-700 px-1.5 py-0.5 rounded border border-gray-200 text-xs"
              >
                {{ subject.subject_code }}
              </span>
              <span v-if="!teacher.subjects?.length" class="text-gray-400 italic">نییە</span>
            </div>
          </div>

          <!-- Action bar -->
          <div class="flex items-center justify-between pt-2 border-t border-gray-100">
            <span class="text-xs font-medium text-gray-700">چوونەژوورەوە بۆ سیستەم:</span>
            <div class="flex items-center gap-3">
              <button
                @click="toggleTeacherStatus(teacher)"
                :disabled="loadingId === teacher.id"
                type="button"
                class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                :class="teacher.can_login ? 'bg-emerald-600' : 'bg-gray-300'"
              >
                <span
                  class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                  :class="teacher.can_login ? '-translate-x-5' : 'translate-x-0'"
                ></span>
              </button>
              <Link
                :href="route('teacher.edit', { teacher: teacher.id })"
                class="text-blue-600 text-sm font-semibold p-1 hover:bg-blue-50 rounded"
              >
                دەستکاری
              </Link>
            </div>
          </div>
        </div>

        <div v-else class="bg-white rounded-xl p-8 text-center text-gray-500 border border-gray-200">
          هیچ مامۆستایەک نەدۆزرایەوە
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-6" v-html="pagination"></div>

      <!-- Confirmation Modal for Bulk Actions -->
      <div
        v-if="showBulkModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
        dir="rtl"
      >
        <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 text-right animate-in fade-in zoom-in duration-150">
          <div class="w-12 h-12 rounded-full mx-auto flex items-center justify-center mb-4 text-2xl"
               :class="bulkTargetStatus ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'">
            {{ bulkTargetStatus ? '🔓' : '🔒' }}
          </div>

          <h3 class="text-lg font-extrabold text-gray-900 text-center mb-2">
            {{ bulkTargetStatus ? 'دڵنیایت لە ڕێگەدان بە چوونەژوورەوە؟' : 'دڵنیایت لە ناچالاککردن؟' }}
          </h3>

          <p class="text-sm text-gray-600 text-center mb-6">
            {{
              selectedTeachers.length > 0
                ? `ئەم کردارە لەسەر (${selectedTeachers.length}) مامۆستای هەڵبژێردراو جێبەجێ دەبێت.`
                : 'ئەم کردارە لەسەر هەموو مامۆستایانی سیستەم جێبەجێ دەبێت.'
            }}
          </p>

          <div class="flex items-center justify-center gap-3">
            <button
              @click="closeBulkModal"
              type="button"
              class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-xl text-sm transition"
            >
              پاشگەزبوونەوە
            </button>
            <button
              @click="executeBulkAction"
              :disabled="isBulkProcessing"
              type="button"
              class="px-5 py-2.5 text-white font-semibold rounded-xl text-sm shadow transition"
              :class="bulkTargetStatus ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'"
            >
              {{ isBulkProcessing ? 'چاوەڕوانبە...' : 'بەڵێ، دڵنیام' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
