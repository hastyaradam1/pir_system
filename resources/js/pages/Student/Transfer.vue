<script setup>
import { onMounted, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { router } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import Layout from '@/layouts/AppLayout.vue'

const page = usePage()

// Filters
const filterClass = ref(page.props.filters?.class_id || '')
const group = ref(page.props.filters?.group || '')

// Transfer target
const targetClass = ref('')

// Students selection - use page.props.students.data directly
const selectedStudents = ref([])
const selectAll = ref(false)
const loading = ref(false)

// Modal state
const showModal = ref(false)

// Show flash success from server
onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) {
    Object.values(page.props.flash.errors).forEach(err => toast.error(err))
  }
})

// Apply filters - FIXED: Use Inertia to fetch filtered data
const applyFilter = () => {
  router.get(route('student.transfer'), {
    class_id: filterClass.value,
    group: group.value
  }, {
    preserveState: true,
    preserveScroll: true
  })
  selectedStudents.value = []
  selectAll.value = false
}

// Reset filters - FIXED: Clear filters and reload
const resetFilter = () => {
  filterClass.value = ''
  group.value = ''
  
  router.get(route('student.transfer'), {}, {
    preserveState: true,
    preserveScroll: true
  })
  
  selectedStudents.value = []
  selectAll.value = false
}

// Select / deselect all visible students
const toggleAll = () => {
  selectedStudents.value = selectAll.value
    ? page.props.students.data.map(s => s.id)
    : []
}

// Open confirmation modal
const confirmTransfer = () => {
  if (!selectedStudents.value.length) {
    toast.error('تکایە خوێندکارێک دیاری بکە')
    return
  }
  if (!targetClass.value) {
    toast.error('تکایە قۆناغی نوێ هەڵبژێرە')
    return
  }
  showModal.value = true
}

// Perform transfer after confirmation
const submitTransfer = () => {
  loading.value = true
  showModal.value = false

  router.post(route('student.transfer.update'), {
    students: selectedStudents.value,
    new_class_id: parseInt(targetClass.value)
  }, {
    onFinish: () => {
      loading.value = false
    }
  })
}
</script>

<template>
<Layout>
  <div class="p-4 md:p-6" dir="rtl">
    <!-- Header -->
    <div class="flex flex-col md:flex-row items-center justify-between mb-6">
      <h2 class="text-gray-800 text-2xl md:text-3xl font-bold uppercase mb-4 md:mb-0">
        گواستنەوەی خوێندکاران
      </h2>
    </div>
    <!-- Filters -->
    <div class="mb-6 flex flex-wrap gap-3 items-center">
      <select v-model="filterClass" class="w-full md:w-48 px-4 py-2 border rounded-lg">
        <option value="">هەموو قۆناغەکان</option>
        <option v-for="cls in page.props.classes" :key="cls.id" :value="cls.id">{{ cls.class_name }}</option>
      </select>

      <select v-model="group" class="w-full md:w-1/6 px-4 py-2 border rounded-lg">
        <option value="">هەموو گرووپەکان</option>
        <option value="A">گرووپی A</option>
        <option value="B">گرووپی B</option>
        <option value="C">گرووپی C</option>
        <option value="D">گرووپی D</option>
      </select>

      <div class="flex gap-2 mt-2 md:mt-0">
        <button @click="applyFilter" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">فلتەرکردن</button>
        <button @click="resetFilter" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">ڕێکخستنەوە</button>
      </div>
    </div>
    <!-- Transfer Button -->
    <div class="flex flex-col md:flex-row justify-end px-5 items-center gap-3 my-4">
      <select v-model="targetClass" class="w-full md:w-64 px-4 py-2 border rounded-lg">
        <option value="">قۆناغی نوێ هەڵبژێرە</option>
        <option v-for="cls in page.props.classes" :key="cls.id" :value="cls.id">{{ cls.class_name }}</option>
      </select>

      <button @click="confirmTransfer" :disabled="loading"
        class="bg-green-600 text-white py-2 px-4 rounded hover:bg-green-700 disabled:opacity-50">
        🔄 گواستنەوە
      </button>
    </div>
    <!-- Students Table -->
    <div class="overflow-x-auto bg-white rounded-lg shadow-md border border-gray-200">
      <table class="min-w-full border-collapse">
        <thead class="bg-gray-600 text-white uppercase text-sm font-semibold">
          <tr>
            <th class="px-4 py-3 text-center">
              <input type="checkbox" class="form-checkbox w-5 h-5" v-model="selectAll" @change="toggleAll">
            </th>
            <th class="px-4 py-3 text-right">ناو</th>
            <th class="px-4 py-3 text-center">قۆناغ</th>
            <th class="px-4 py-3 text-center">گرووپ</th>
          </tr>
        </thead>
        <tbody>
          <!-- FIXED: Use page.props.students.data directly -->
          <tr v-for="student in page.props.students.data" :key="student.id" class="border-b hover:bg-gray-100">
            <td class="px-4 py-3 text-center">
              <input type="checkbox" class="form-checkbox w-5 h-5" v-model="selectedStudents" :value="student.id">
            </td>
            <td class="px-4 py-3">{{ student.name }}</td>
            <td class="px-4 py-3 text-center">{{ student.class?.class_name ?? '-' }}</td>
            <td class="px-4 py-3 text-center">{{ student.class?.id === 10 ? '-' : student.group }}</td>
          </tr>
          <tr v-if="!page.props.students.data?.length">
            <td colspan="4" class="p-4 text-center text-yellow-900 bg-yellow-100 rounded-lg">هیچ خوێندکارێک نەدۆزرایەوە</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4" v-html="page.props.pagination"></div>

    <!-- Confirmation Modal -->
    <div v-if="showModal" class="fixed inset-0 flex items-center justify-center bg-opacity-50 z-50">
      <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-96">
        <h3 class="text-lg font-bold mb-4 text-center">ئایا دڵنیایت؟</h3>
        <p class="mb-6 text-center">ئایا دەتەوێت خوێندکارەکان بگوازیتەوە بۆ قۆناغی نوێ؟</p>
        <div class="flex justify-between" dir="ltr">
          <button @click="submitTransfer"
            class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">🔄 گواستنەوە</button>
          <button @click="showModal = false"
            class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">پاشگەزبوونەوە</button>
        </div>
      </div>
    </div>
  </div>
</Layout>
</template>
