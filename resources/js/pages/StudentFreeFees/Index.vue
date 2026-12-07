<script setup>
import { onMounted, ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import AppLayout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
  studentFreeFees: Object,
  educationYears: Array,
  filters: Object,
  pagination: String,
})

const page = usePage()

onMounted(() => {
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success, {
      theme: 'colored',
      autoClose: 5000,
    })
  }
  if (page.props.flash?.error) {
    toast.error(page.props.flash.error, {
      theme: 'colored',
      autoClose: false,
    })
  }
})

const educationYearsRef = ref(props.educationYears || [])
const filters = ref({
  search: props.filters?.search || '',
  school_year: props.filters?.school_year || '',
  education_year: props.filters?.education_year || '',
  reason: props.filters?.reason || '',
})

const resetFilters = () => {
  filters.value = {
    search: '',
    school_year: '',
    education_year: '',
    reason: '',
  }
  router.get(route('student_free_fees.index'))
}

const showDeleteModal = ref(false)
const deleteId = ref(null)

function confirmDelete(id) {
  deleteId.value = id
  showDeleteModal.value = true
}

function closeModal() {
  showDeleteModal.value = false
  deleteId.value = null
}

function deleteFee() {
  if (!deleteId.value) return

  router.delete(route('student_free_fees.destroy', deleteId.value), {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteModal.value = false
      deleteId.value = null
    },
    onError: () => {
      toast.error('هەڵەیەک ڕوویدا!', {
        theme: 'colored',
        autoClose: false,
      })
    },
  })
}

const applyFilters = () => {
  router.get(route('student_free_fees.index'), filters.value, {
    preserveState: true,
    preserveScroll: true,
  })
}

const printUrl = computed(() => {
  return route('student_free_fees.print', {
    search: filters.value.search,
    school_year: filters.value.school_year,
    education_year: filters.value.education_year,
    reason: filters.value.reason,
  })
})
</script>

<template>
  <AppLayout title="کرێی خۆڕای خوێندکار">
    <template #header>
      <h2 class="font-semibold text-xl text-gray-800 leading-tight">
        بەڕێوەبردنی کرێی خۆڕای خوێندکاران
      </h2>
    </template>

    <div class="container mx-auto px-2 md:px-4 py-4 md:py-8" dir="rtl">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 sm:mb-6 gap-2">
        <h3 class="text-lg sm:text-xl md:text-2xl font-bold text-gray-800">
          لیستی کرێی خۆڕای خوێندکاران
        </h3>
        <Link
          :href="route('student_free_fees.create')"
          class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 sm:px-4 sm:py-2 rounded-lg text-sm sm:text-base font-medium"
        >
          ➕ تۆماری نوێ
        </Link>
      </div>

      <!-- Filter Form -->
      <form
        @submit.prevent="applyFilters"
        class="mb-4 md:mb-6 bg-white p-3 md:p-4 rounded shadow flex flex-wrap gap-2 md:gap-2 items-end"
      >
        <div class="w-full sm:w-48">
          <input
            v-model="filters.search"
            type="text"
            placeholder="گەڕان بۆ خوێندکار"
            class="w-full border border-gray-300 rounded px-2 py-1 sm:px-3 sm:py-2 text-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
          />
        </div>

        <div class="w-full sm:w-40">
          <select
            v-model="filters.school_year"
            class="w-full border border-gray-300 rounded px-2 py-1 sm:px-3 sm:py-2 text-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            <option value="">قۆناغی خوێندن</option>
            <option v-for="i in 5" :key="i" :value="i">قۆناغی {{ i }}</option>
          </select>
        </div>

        <div class="w-full sm:w-40">
          <select
            v-model="filters.education_year"
            class="w-full border border-gray-300 rounded px-2 py-1 sm:px-3 sm:py-2 text-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
          >
            <option value="">ساڵی خوێندن</option>
            <option v-for="year in educationYearsRef" :key="year" :value="year">
              {{ year }}
            </option>
          </select>
        </div>

        <div class="w-full sm:w-44">
          <input
            v-model="filters.reason"
            type="text"
            placeholder="هۆکار..."
            class="w-full border border-gray-300 rounded px-2 py-1 sm:px-3 sm:py-2 text-md focus:outline-none focus:ring-2 focus:ring-indigo-500"
          />
        </div>

        <button
          type="submit"
          class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 sm:px-3 sm:py-2 rounded text-xs sm:text-sm w-full sm:w-auto font-medium"
        >
          🔍 فلتەرکردن
        </button>

        <button
          type="button"
          @click="resetFilters"
          class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-1 sm:px-3 sm:py-2 rounded text-xs sm:text-sm w-full sm:w-auto font-medium"
        >
          ڕێکخستنەوە
        </button>

        <a
          :href="printUrl"
          target="_blank"
          class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 sm:px-3 sm:py-2 rounded text-xs sm:text-sm w-full sm:w-auto text-center font-medium"
        >
          🖨️ چاپکردن
        </a>
      </form>

      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto bg-white rounded shadow">
        <table class="w-full border-collapse border border-gray-300 text-sm">
          <thead>
            <tr class="bg-blue-100 text-center">
              <th class="border border-gray-300 px-3 py-2 font-semibold">👤 خوێندکار</th>
              <th class="border border-gray-300 px-3 py-2 font-semibold">📌 هۆکار</th>
              <th class="border border-gray-300 px-3 py-2 font-semibold">📚 قۆناغی خوێندن</th>
              <th class="border border-gray-300 px-3 py-2 font-semibold">📅 ساڵی خوێندن</th>
              <th class="border border-gray-300 px-3 py-2 font-semibold">💵 بڕی پارە</th>
              <th class="border border-gray-300 px-3 py-2 font-semibold">📝 تێبینی</th>
              <th class="border border-gray-300 px-3 py-2 font-semibold">کردارەکان</th>
            </tr>
          </thead>
          <tbody class="text-center text-sm">
            <tr v-for="fee in studentFreeFees.data" :key="fee.id" class="hover:bg-gray-50 border-b">
              <td class="border border-gray-300 px-3 py-2 text-right">{{ fee.student.name }}</td>
              <td class="border border-gray-300 px-3 py-2">{{ fee.reason }}</td>
              <td class="border border-gray-300 px-3 py-2">قۆناغی {{ fee.school_year }}</td>
              <td class="border border-gray-300 px-3 py-2">{{ fee.education_year }}</td>
              <td class="border border-gray-300 px-3 py-2 font-semibold">{{ Number(fee.amount).toLocaleString() }}</td>
              <td class="border border-gray-300 px-3 py-2 text-center text-xs">
                <span v-if="fee.notes" class="truncate block" :title="fee.notes">{{ fee.notes }}</span>
                <span v-else class="text-gray-400">—</span>
              </td>
              <td class="border border-gray-300 px-3 py-2">
                <div class="flex flex-wrap gap-1 justify-center">
                  <Link
                    :href="route('student_free_fees.edit', fee.id)"
                    class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-2 rounded text-xs font-medium"
                  >
                    ✏️ دەستکاری
                  </Link>
                  <button
                    @click="confirmDelete(fee.id)"
                    class="bg-red-600 hover:bg-red-700 text-white px-2 py-2 rounded text-xs font-medium"
                  >
                    🗑️ سڕینەوە
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="studentFreeFees.data.length === 0">
              <td colspan="7" class="py-6 text-center text-gray-500">هیچ تۆمارێک نەدۆزرایەوە</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden flex flex-col gap-3">
        <div
          v-for="fee in studentFreeFees.data"
          :key="fee.id"
          class="bg-white rounded shadow p-4 border-r-4 border-indigo-500"
        >
          <div class="flex justify-between items-start mb-2">
            <div>
              <p class="font-bold text-gray-900">{{ fee.student.name }}</p>
              <p class="text-xs text-gray-500">{{ fee.reason }}</p>
            </div>
          </div>

          <div class="grid grid-cols-2 gap-2 mb-3 text-xs text-gray-600">
            <div>
              <p class="font-semibold text-gray-700">📚 قۆناغی خوێندن</p>
              <p>قۆناغی {{ fee.school_year }}</p>
            </div>
            <div>
              <p class="font-semibold text-gray-700">📅 ساڵی خوێندن</p>
              <p>{{ fee.education_year }}</p>
            </div>
          </div>

          <div class="mb-3 pb-3 border-b">
            <p class="font-semibold text-gray-700 mb-1">💵 بڕی پارە</p>
            <p class="text-lg font-bold text-indigo-600">{{ Number(fee.amount).toLocaleString() }}</p>
          </div>

          <div v-if="fee.notes" class="mb-3 pb-3 border-b">
            <p class="font-semibold text-gray-700 text-xs mb-1">📝 تێبینی</p>
            <p class="text-xs text-gray-600">{{ fee.notes }}</p>
          </div>

          <div class="flex flex-wrap gap-2 mt-3">
            <Link
              :href="route('student_free_fees.edit', fee.id)"
              class="flex-1 min-w-fit bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-xs font-medium text-center"
            >
              ✏️ دەستکاری
            </Link>
            <button
              @click="confirmDelete(fee.id)"
              class="flex-1 min-w-fit bg-red-600 hover:bg-red-700 text-white px-2 py-1 rounded text-xs font-medium"
            >
              🗑️ سڕینەوە
            </button>
          </div>
        </div>

        <div v-if="studentFreeFees.data.length === 0" class="text-gray-500 text-center py-8">
          هیچ تۆمارێک نەدۆزرایەوە
        </div>
      </div>

      <!-- Pagination -->
      <div v-if="pagination" class="mt-6 flex justify-center">
        <div class="text-xs sm:text-sm" v-html="pagination"></div>
      </div>
    </div>

    <!-- Delete Modal -->
    <div
      v-if="showDeleteModal"
      class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 p-4 z-50"
    >
      <div class="bg-white rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
        <h2 class="text-lg font-semibold mb-4 text-gray-900">پشتڕاستکردنەوەی سڕینەوە</h2>
        <p class="mb-6 text-gray-600">
          دڵنیایت دەتەوێت ئەم تۆمارەی بەخشینی کرێی خوێندکارە بسڕیتەوە؟
        </p>
        <div class="flex justify-end gap-3">
          <button
            @click="closeModal"
            class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400 font-medium"
          >
            پاشگەزبوونەوە
          </button>
          <button
            @click="deleteFee"
            class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 font-medium"
          >
            سڕینەوە
          </button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
