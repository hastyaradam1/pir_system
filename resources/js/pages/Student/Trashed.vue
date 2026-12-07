<script setup>
import { ref, onMounted, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { usePage } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import axios from 'axios'

const page = usePage()

const showFlashMessage = () => {
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success)
  }
  if (page.props.flash?.error) {
    toast.error(page.props.flash.error)
  }
  if (page.props.flash?.errors) {
    toast.error(page.props.flash.errors)
  }
}

onMounted(() => {
  showFlashMessage()
})

watch(() => page.props.flash, () => {
  showFlashMessage()
}, { deep: true })

const props = defineProps({
  students: Object,
  classData: Array,
  pagination: String
})

const isRestoring = ref(false)
const showRestoreModal = ref(false)
const selectedStudent = ref(null)
const checkingDuplicate = ref(false)
const duplicateWarning = ref(false)
const duplicateName = ref('')

async function confirmRestore(student) {
  selectedStudent.value = student
  showRestoreModal.value = true
  checkingDuplicate.value = true
  duplicateWarning.value = false
  duplicateName.value = ''

  try {
    const response = await axios.get(route('student.check-restore', student.id))
    duplicateWarning.value = response.data.has_duplicate
    duplicateName.value = response.data.duplicate_name
  } catch (error) {
    console.error('Error checking duplicate:', error)
  } finally {
    checkingDuplicate.value = false
  }
}

function closeRestoreModal() {
  showRestoreModal.value = false
  selectedStudent.value = null
  isRestoring.value = false
}

function restoreStudent() {
  if (!selectedStudent.value) return

  isRestoring.value = true
  router.post(route('student.restore', selectedStudent.value.id), {}, {
    preserveScroll: true,
    onSuccess: () => {
      closeRestoreModal()
    },
    onError: (errors) => {
      isRestoring.value = false
      if (errors.error) {
        toast.error(errors.error)
      }
    }
  })
}

// Reactive filter values
const search = ref(page.props.filters?.search || '')
const selectedClass = ref(page.props.filters?.class || '')
const group = ref(page.props.filters?.group || '')
const createdAt = ref(page.props.filters?.created_at || '')

const filterQuery = () => {
  const params = new URLSearchParams()
  if (search.value) params.append('search', search.value)
  if (selectedClass.value) params.append('class', selectedClass.value)
  if (group.value) params.append('group', group.value)
  if (createdAt.value) params.append('created_at', createdAt.value)
  return '?' + params.toString()
}

</script>

<template>
  <Layout>
    <div class="p-2" dir="rtl">
      <!-- Header -->
      <div class="flex flex-row items-center justify-between mb-6">
        <h2 class="text-gray-700 text-xl md:text-2xl font-bold uppercase">لیستی خوێندکارە سڕاوەکان (ئەرشیف)</h2>
        <div class="flex flex-col md:flex-row gap-2">
          <Link :href="route('student.index')"
                class="bg-blue-600 text-white text-sm md:text-base py-2 px-4 flex items-center rounded mt-2 md:mt-0">
           ↩️ 
          </Link>
        </div>
      </div>

      <!-- Filters Section -->
      <div class="mb-6 flex flex-wrap gap-4 text-sm md:text-base">
        <input type="text" v-model="search" placeholder="گەڕان بەپێی ناو یان سڕیاڵ"
               class="w-full md:w-48 px-2 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

        <select v-model="selectedClass" class="w-full md:w-48 px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
          <option value="">هەموو قۆناغەکان</option>
          <option v-for="classItem in page.props.classData" :key="classItem.id" :value="classItem.id">
            {{ classItem.class_name }}
          </option>
        </select>

        <select v-model="group" class="w-full md:w-1/6 px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
          <option value="">هەموو گرووپەکان</option>
          <option value="A">گرووپی A</option>
          <option value="B">گرووپی B</option>
          <option value="C">گرووپی C</option>
          <option value="D">گرووپی D</option>
        </select>

        <input type="date" v-model="createdAt" class="w-full md:w-48 px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

        <div class="flex gap-2">
          <Link :href="route('student.trashed') + filterQuery()"
                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
            فلتەرکردن
          </Link>

          <Link :href="route('student.trashed')"
                class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
            ڕێکخستنەوە
          </Link>
        </div>
      </div>

      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto bg-white rounded border-b-4 border-gray-300">
        <table class="min-w-full border-collapse border border-gray-300">
          <thead class="bg-gray-700 text-white uppercase text-sm font-semibold">
            <tr>
              <th class="border px-1 py-3">#</th>
              <th class="border px-4 py-3">ناو</th>
              <th class="border px-4 py-3">قۆناغ</th>
              <th class="border px-4 py-3">سڕیاڵ</th>
              <th class="border px-4 py-3 text-center">ژ. تومار</th>
              <th class="border px-4 py-3 text-center">ژ. مۆبایل</th>
              <th class="border px-4 py-3">گرووپ</th>
              <th class="border px-4 py-3 text-center">کردارەکان</th>
            </tr>
          </thead>
          <tbody class="text-gray-700">
            <tr v-for="(student, key) in students.data" :key="student.id" class="border">
              <td class="border px-1 py-3 text-center">{{ key + 1 }}</td>
              <td class="border px-4 py-3">{{ student.name }}</td>
              <td class="border px-4 py-3 text-center">{{ student.class?.class_name ?? '-' }}</td>
              <td class="border px-4 py-3 text-center">{{ student.serial_number ?? '-' }}</td>
              <td class="border px-4 py-3 text-center">{{ student.zh_tomar ?? '-' }}</td>
              <td class="border px-4 py-3 text-center">{{ student.phone_number ?? '-' }}</td>
              <td class="border px-4 py-3 text-center">{{ student.group }}</td>
              <td class="border px-4 py-3 text-center flex justify-center gap-2">
                <button @click="confirmRestore(student)"
                        class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700">
                  گەڕاندنەوە 🔄
                </button>
              </td>
            </tr>
            <tr v-if="!students.data.length">
              <td colspan="8" class="bg-blue-100 text-yellow-900 p-4 rounded-lg shadow-md text-center">
                هیچ خوێندکارێکی سڕاوە نەدۆزرایەوە
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden">
        <div v-for="student in students.data" :key="student.id" class="bg-white shadow-md rounded-lg p-4 mb-4">
          <p class="font-semibold text-gray-700">ناو: {{ student.name }}</p>
          <p class="text-gray-600">سڕیاڵ: {{ student.serial_number ?? '-' }}</p>
          <p class="text-gray-600">ژ. تومار: {{ student.zh_tomar ?? '-' }}</p>
          <p class="text-gray-600">گرووپ: {{ student.group }}</p>
          <div class="flex justify-end mt-2 space-x-2">
            <button @click="confirmRestore(student)"
                    class="bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700">
              گەڕاندنەوە 🔄
            </button>
          </div>
        </div>
        <div v-if="!students.data.length"
             class="bg-blue-100 text-yellow-900 p-4 rounded-lg shadow-md text-center">
          هیچ خوێندکارێکی سڕاوە نەدۆزرایەوە
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-4" v-html="pagination"></div>

      <!-- Restore Confirmation Modal -->
      <div v-if="showRestoreModal" class="fixed inset-0 flex items-center justify-center  bg-opacity-50 p-4 z-50">
        <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
          <h2 class="text-lg font-semibold mb-4 text-gray-800">دڵنیاکردنەوەی گەڕاندنەوە</h2>
          
          <div class="mb-6">
            <p class="text-gray-600 mb-2">ئایا دڵنیایت لە گەڕاندنەوەی ئەم خوێندکارە؟</p>
            <div class="bg-blue-50 border border-blue-200 p-4 rounded-lg mt-4">
              <p class="font-semibold text-gray-800 mb-2">ناوی قوتابی: <span class="font-normal text-blue-800">{{ selectedStudent.name }}</span></p>
              <p class="font-semibold text-gray-800">سڕیاڵ: <span class="font-normal text-blue-800">{{ selectedStudent.serial_number || 'نییە' }}</span></p>
            </div>
            
            <div v-if="checkingDuplicate" class="text-sm text-gray-500 mt-3 text-center">
               لێکۆڵینەوە لە ناوەکان...
            </div>
            <div v-else-if="duplicateWarning" class="bg-red-50 border border-red-200 text-red-700 p-3 rounded mt-3">
              ⚠️ ئاگاداربە: قوتابییەکی تر پێشتر تۆمارکراوە کە هەمان سڕیاڵی هەیە (ناوی قوتابییەکە: <strong>{{ duplicateName }}</strong>). ناتوانیت ئەم قوتابییە بگەڕێنیتەوە پێش گۆڕینی سڕیاڵەکەی.
            </div>
          </div>

          <div class="flex gap-2 justify-end mt-4">
            <button @click="closeRestoreModal" class="px-4 py-2 bg-gray-300 text-gray-800 rounded hover:bg-gray-400 transition">
              نەخێر (پاشگەزبوونەوە)
            </button>
            <button @click="restoreStudent" :disabled="isRestoring || checkingDuplicate || duplicateWarning" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 disabled:bg-green-400 disabled:cursor-not-allowed transition">
              {{ isRestoring ? 'لەکاتی گەڕاندنەوەدا...' : 'بەڵێ ( گەڕاندنەوە)' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
