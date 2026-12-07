<script setup>
import { ref, onMounted, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import Layout from '@/layouts/AppLayout.vue'
import { route } from 'ziggy-js'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const props = defineProps({
  students: Object,
  classes: Array,
  filters: Object,
  pagination: String
})

const page = usePage()

onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

const filters = ref({
  search: props.filters.search || '',
  class: props.filters.class || '',
  group: props.filters.group || '',
  permition_result_view: props.filters.permition_result_view || '',
  show_result_at: props.filters.show_result_at || ''
})

const resetFilters = () => {
  filters.value = {
    search: '',
    class: '',
    group: '',
    permition_result_view: '',
    show_result_at: ''
  }
}

const submitFilters = () => {
  Inertia.get(route('student.manage.permissions'), filters.value, {
    preserveState: true,
    preserveScroll: true
  })
}

/**
 * === checkboxes ===
 */
const selectedResultView = ref(
  props.students.data.reduce((acc, s) => {
    acc[s.id] = s.permition_result_view === 1 || s.permition_result_view === true
    return acc
  }, {})
)

const selectAllResultView = ref(false)

const updateSelectAllResultViewFromSelected = () => {
  const ids = Object.keys(selectedResultView.value)
  if (!ids.length) {
    selectAllResultView.value = false
    return
  }
  const allChecked = ids.every(id => selectedResultView.value[id])
  selectAllResultView.value = allChecked
}

onMounted(() => {
  updateSelectAllResultViewFromSelected()
})

const toggleSelectAllResultView = () => {
  Object.keys(selectedResultView.value).forEach(id => {
    selectedResultView.value[id] = selectAllResultView.value
  })
}

watch(
  selectedResultView,
  () => {
    updateSelectAllResultViewFromSelected()
  },
  { deep: true }
)

const formatDateTime = (value) => {
  if (!value) return 'نەبینراوە'
  try {
    const date = new Date(value)
    if (isNaN(date.getTime())) return value
    
    const yyyy = date.getFullYear()
    const mm = String(date.getMonth() + 1).padStart(2, '0')
    const dd = String(date.getDate()).padStart(2, '0')
    
    let hours = date.getHours()
    const minutes = String(date.getMinutes()).padStart(2, '0')
    const ampm = hours >= 12 ? 'PM' : 'AM'
    
    hours = hours % 12
    hours = hours ? hours : 12
    const formattedHours = String(hours).padStart(2, '0')
    
    return `${yyyy}-${mm}-${dd} ${formattedHours}:${minutes} ${ampm}`
  } catch (e) {
    return value
  }
}

// Submit all checkbox selections
const submitCheckboxes = () => {
  Inertia.post(
    route('student.update.permission'),
    {
      permition_result_view: selectedResultView.value
    },
    {
      preserveScroll: true,
      onSuccess: () => toast.success('نوێکرایەوە')
    }
  )
}
</script>

<template>
  <Layout>
    <div class="container mx-auto px-2 md:px-4 py-2" dir="rtl">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-2 gap-2">
        <h2 class="text-xl md:text-2xl font-bold">ڕێگەدان بۆ پیشاندانی ئەنجام</h2>
        <Link :href="route('admin.marks.subjects_marks')"
          class="bg-gray-600 hover:bg-gray-700 text-white px-2 py-2 rounded text-sm">
        ↩️ گەڕانەوە
        </Link>
      </div>

      <!-- Filters -->
      <form @submit.prevent="submitFilters" class="bg-white p-2 rounded shadow mb-2 flex flex-wrap gap-2 items-end">
        <input v-model="filters.search" type="text" placeholder="گەڕان بەپێی ناو..."
          class="border rounded px-2 py-2 w-full sm:w-48" />

        <select v-model="filters.class" class="border rounded px-2 py-2 w-full sm:w-40">
          <option value="">هەموو قۆناغەکان</option>
          <option v-for="cls in classes" :key="cls.id" :value="cls.id">
            {{ cls.class_name }}
          </option>
        </select>

        <select v-model="filters.group" class="border rounded px-2 py-2 w-full sm:w-40">
          <option value="">گرووپ هەلبژێرە</option>
          <option value="A"> گرووپی A</option>
          <option value="B">گرووپی B</option>
          <option value="C"> گرووپی C</option>
          <option value="D">گرووپی D</option>
        </select>
        <select v-model="filters.show_result_at" class="border rounded px-2 py-2 w-full sm:w-40">
          <option value="">⏱ بینینی کارت</option>
          <option value="not_null" class="text-green-800">کارت بینراوەکان</option>
          <option value="null" class="text-red-800">نەبینراو</option>
          <option value="debtor_seen" class="text-orange-800">کارت بینراو (قەرزار)</option>
        </select>


        <select v-model="filters.permition_result_view" class="border rounded px-2 py-2 w-full sm:w-40">
          <option value="">ڕێگەدانی کارت</option>
          <option value="1" class="text-green-800">کارت: ڕێگەپێدراو</option>
          <option value="0" class="text-red-800">کارت: ڕێگەپێنەدراوە</option>
        </select>

        <button type="submit" class="bg-blue-600 text-white px-2 py-2 rounded hover:bg-blue-700 w-full sm:w-auto">
          فلتەرکردن
        </button>

        <Link :href="route('student.manage.permissions')"
          class="bg-gray-600 text-white text-center px-2 py-2 rounded hover:bg-gray-700 w-full sm:w-auto">
        ڕێکخستنەوە
        </Link>
        <a :href="route('student.manage.print', filters
        )" target="_blank"
          class="bg-green-600 text-white text-center px-2 py-2 rounded hover:bg-green-700 w-full sm:w-auto">
          🖨️چاپکردن
        </a>
      </form>

      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto bg-white rounded shadow">
        <table class="w-full border text-base">
          <thead>
            <tr class="bg-blue-100 text-center">
              <th class="border px-2 py-1 text-right">👤 ناو</th>
              <th class="border px-2 py-1">سڕیاڵ</th>
              <th class="border px-2 py-1">🏫 قۆناغ</th>
              <th class="border px-2 py-1">👥 گرووپ</th>
              <th class="border px-2 py-1">⏱ بینینی کارت</th>
              <th class="border px-2 py-1">📌 ڕێگەدانی کارت</th>
              <th class="border px-2 py-1">
                <label class="flex items-center justify-center gap-2 cursor-pointer select-none">
                  <input class="w-7 h-7" type="checkbox" v-model="selectAllResultView" @change="toggleSelectAllResultView" />
                  <span>هەموویان</span>
                </label>
              </th>
            </tr>
          </thead>

          <tbody class="text-center">
            <tr v-for="s in students.data" :key="s.id">
              <td class="border px-2 py-1 text-right">{{ s.name }}</td>
              <td class="border px-2 py-1">{{ s.serial_number }}</td>

              <td class="border px-2 py-1">
                {{ s.class?.class_name || '-' }}
              </td>

              <td class="border px-2 py-1">{{ s.group }}</td>
              <td class="border px-2 py-1">{{ formatDateTime(s.show_result_at) }}</td>

              <!-- permition_result_view (card) -->
              <td class="border px-2 py-1">
                <span v-if="selectedResultView[s.id]" class="text-green-600 font-bold">
                  ڕێگەپێدراو
                </span>
                <span v-else class="text-red-600 font-bold">
                  ڕێگەپێنەدراوە
                </span>
              </td>

              <!-- Checkbox per student for permition_result_view -->
              <td class="border px-2 py-1">
                <input class="w-6 h-6" type="checkbox" v-model="selectedResultView[s.id]" />
              </td>
            </tr>

            <tr v-if="students.data.length === 0">
              <td colspan="6" class="py-4 text-gray-500">
                هیچ خوێندکارێک نەدۆزرایەوە
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden flex flex-col gap-2">
        <div v-for="s in students.data" :key="s.id" class="bg-white rounded shadow p-3 flex flex-col gap-1">
          <div class="flex justify-between">
            <span class="font-bold text-right">{{ s.name }}</span>
            <span>{{ s.serial_number }}</span>
          </div>
          <div>🏫 {{ s.class?.class_name || '-' }}</div>
          <div>👥 {{ s.group }}</div>
          <div>⏱ {{ formatDateTime(s.show_result_at) }}</div>
          <div>
            📌 کارت:
            <span v-if="selectedResultView[s.id]" class="text-green-600 font-bold">
              ڕێگەپێدراو
            </span>
            <span v-else class="text-red-600 font-bold">
              ڕێگەپێنەدراوە
            </span>
          </div>
          <div class="mt-2 flex flex-col gap-2">
            <label class="flex items-center gap-2">
              <input class="w-6 h-6" type="checkbox" v-model="selectedResultView[s.id]" />
              <span>ڕێگەدانی کارت</span>
            </label>
          </div>
        </div>

        <div v-if="students.data.length === 0" class="py-4 text-center text-gray-500">
          هیچ خوێندکارێک نەدۆزرایەوە
        </div>
      </div>

      <!-- Submit Button -->
      <div class="m-4 flex justify-end">
        <button @click="submitCheckboxes" class="bg-green-700 text-white px-4 py-2 rounded hover:bg-green-800">
          دەستکاریکردن
        </button>
      </div>

      <!-- Pagination -->
      <div class="mt-4" v-html="pagination"></div>
    </div>
  </Layout>
</template>
