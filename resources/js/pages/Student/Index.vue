<script setup>
import { ref, onMounted, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { usePage } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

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

const showDeleteModal = ref(false)
const deleteId = ref(null)
const deleteType = ref(null) // 'safe' or 'force'
const isDeleting = ref(false)
const adminPassword = ref('') // Password input for force delete
const passwordError = ref('') // Error message for password

// Open delete modal
function confirmDelete(id) {
  deleteId.value = id
  deleteType.value = null
  adminPassword.value = ''
  passwordError.value = ''
  showDeleteModal.value = true
}

// Close modal
function closeModal() {
  showDeleteModal.value = false
  deleteId.value = null
  deleteType.value = null
  isDeleting.value = false
  adminPassword.value = ''
  passwordError.value = ''
}

// Group Update State and Methods
const showGroupModal = ref(false)
const groupStudent = ref(null)
const newGroup = ref('')
const isUpdatingGroup = ref(false)

function openGroupModal(student) {
  groupStudent.value = student
  newGroup.value = student.group
  showGroupModal.value = true
}

function closeGroupModal() {
  showGroupModal.value = false
  groupStudent.value = null
  newGroup.value = ''
}

function updateGroup() {
  if (!groupStudent.value || !newGroup.value) return
  
  isUpdatingGroup.value = true
  router.put(route('student.update-group', { student: groupStudent.value.id }), {
    group: newGroup.value
  }, {
    preserveScroll: true,
    onSuccess: () => {
      isUpdatingGroup.value = false
      closeGroupModal()
    },
    onError: (errors) => {
      isUpdatingGroup.value = false
      if (errors.group) {
        toast.error(errors.group)
      } else {
        toast.error('هەڵەیەک ڕوویدا')
      }
    }
  })
}

// Serial Modal State and Methods (Update or Copy)
const showSerialModal = ref(false)
const serialStudent = ref(null)
const editingSerialValue = ref('')
const isUpdatingSerial = ref(false)

function openSerialModal(student) {
  serialStudent.value = student
  editingSerialValue.value = student.serial_number ?? ''
  showSerialModal.value = true
}

function closeSerialModal() {
  if (isUpdatingSerial.value) return
  showSerialModal.value = false
  serialStudent.value = null
  editingSerialValue.value = ''
}

async function copySerial() {
  const value = String(editingSerialValue.value || serialStudent.value?.serial_number || '').trim()
  if (!value) {
    toast.error('هیچ سڕیاڵێک نییە بۆ کۆپیکردن')
    return
  }

  try {
    if (navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(value)
    } else {
      const textarea = document.createElement('textarea')
      textarea.value = value
      textarea.style.position = 'fixed'
      textarea.style.opacity = '0'
      document.body.appendChild(textarea)
      textarea.select()
      document.execCommand('copy')
      document.body.removeChild(textarea)
    }
    toast.success(`سڕیاڵ کۆپی کرا: ${value}`)
  } catch {
    toast.error('کۆپیکردن سەرکەوتوو نەبوو')
  }
}

function saveSerial() {
  if (!serialStudent.value || isUpdatingSerial.value) return

  const trimmed = String(editingSerialValue.value ?? '').trim()
  const current = String(serialStudent.value.serial_number ?? '').trim()

  if (!trimmed) {
    toast.error('تکایە سڕیاڵ بنووسە')
    return
  }

  if (trimmed === current) {
    closeSerialModal()
    return
  }

  isUpdatingSerial.value = true
  router.put(
    route('student.update-serial', { student: serialStudent.value.id }),
    { serial_number: trimmed },
    {
      preserveScroll: true,
      onSuccess: () => {
        isUpdatingSerial.value = false
        closeSerialModal()
      },
      onError: (errors) => {
        isUpdatingSerial.value = false
        toast.error(errors.serial_number || 'هەڵەیەک ڕوویدا')
      },
    },
  )
}

function safeDeleteStudent() {
  if (!deleteId.value) return
  
  isDeleting.value = true
  router.delete(route('student.destroy', { student: deleteId.value }), {
    preserveScroll: true,
    onSuccess: () => {
      closeModal()
    },
    onError: (errors) => {
      isDeleting.value = false
      if (errors.error) {
        toast.error(errors.error)
      }
    }
  })
}

function forceDeleteStudent() {
  if (!deleteId.value) return
  
  // Validate password before sending
  if (!adminPassword.value) {
    passwordError.value = 'وشەی نهێنی پێویستە'
    return
  }
  
  isDeleting.value = true
  passwordError.value = ''
  
  router.delete(route('student.big.destroy', { student: deleteId.value }), {
    data: {
      password: adminPassword.value
    },
    preserveScroll: true,
    onSuccess: () => {
      closeModal()
    },
    onError: (errors) => {
      isDeleting.value = false
      if (errors.password) {
        passwordError.value = 'وشەی نهێنی هەڵەیە'
        adminPassword.value = ''
      } else if (errors.error) {
        toast.error(errors.error)
      } else {
        toast.error('هەڵەیەک ڕوویدا')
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

const exportQuery = () => {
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
      <!-- Header + New Student -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <h2 class="text-gray-700 text-xl md:text-2xl font-bold uppercase">لیستی خوێندکاران</h2>
        <div class="flex flex-col sm:flex-row gap-2 w-full md:w-auto">
          <Link :href="route('student.create')"
                class="bg-green-600 text-white text-sm md:text-base uppercase py-2 px-4 flex items-center justify-center rounded w-full sm:w-auto">
            ✚ زیادکردنی خویندکار
          </Link>
          <Link :href="route('student.transfer')"
                class="bg-gray-600 text-white text-sm md:text-base uppercase py-2 px-4 flex items-center justify-center rounded w-full sm:w-auto">
              🔄 گواستنەوەی خوێندکار
          </Link>
        </div>
      </div>

      <!-- Filters Section -->
      <div class="mb-6 flex flex-wrap gap-2 text-sm md:text-base">
        <input type="text" v-model="search" placeholder="گەڕان بە ناو یان سڕیاڵ"
               class="w-full md:w-42 px-2 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

        <select v-model="selectedClass" class="w-full md:w-40 px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
          <option value="">هەموو قۆناغەکان</option>
          <option v-for="classItem in page.props.classData" :key="classItem.id" :value="classItem.id">
            {{ classItem.class_name }}
          </option>
        </select>

        <select v-model="group" class="w-full md:w-40 px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
          <option value="">گرووپەکان</option>
          <option value="A">گرووپی A</option>
          <option value="B">گرووپی B</option>
          <option value="C">گرووپی C</option>
          <option value="D">گرووپی D</option>
        </select>

        <input type="date" v-model="createdAt" class="w-full md:w-36 px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">

        <div class="flex flex-wrap gap-2 w-full md:w-auto">
          <Link :href="route('student.index') + filterQuery()"
                class="w-full md:w-auto px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-center flex justify-center items-center">
            فلتەرکردن
          </Link>

          <Link :href="route('student.index')"
                class="w-full md:w-auto px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 text-center flex justify-center items-center">
            ڕێکخستنەوە
          </Link>

          <a :href="route('student.export') + exportQuery()"
             class="w-full md:w-auto px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 flex items-center justify-center gap-2">
            📥 Excel
          </a>
          <Link :href="route('student.trashed')"
              class="w-full md:w-auto px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 flex items-center justify-center gap-2">
            🗑️ سڕاوەکان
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
              <td
                class="border px-4 py-3 text-center cursor-pointer hover:bg-gray-100 select-none"
                title="دوو جار کلیک بکە بۆ کۆپیکردن یان گۆڕینی سڕیاڵ"
                @dblclick="openSerialModal(student)"
              >
                <span>{{ student.serial_number ?? '-' }}</span>
              </td>
              <td class="border px-4 py-3 text-center">{{ student.zh_tomar ?? '-' }}</td>
              <td class="border px-4 py-3 text-center">{{ student.phone_number ?? '-' }}</td>
              <td class="border px-4 py-3 text-center cursor-pointer hover:bg-gray-100" title="دوو جار کلیک بکە بۆ گۆڕینی گرووپ" @dblclick="openGroupModal(student)">{{ student.group }}</td>
              <td class="border px-4 py-3 text-center flex justify-center gap-2">
                <Link :href="route('student.show', student.id)"
                      class="bg-blue-500 text-white px-1 py-1 rounded hover:bg-blue-600">
                  👁️
                </Link>

                <Link :href="route('student.edit', student.id)"
                      class="bg-green-600 text-white px-1 py-1 rounded hover:bg-green-700">
                  ✏️
                </Link>

                <button @click="confirmDelete(student.id)"
                        class="bg-red-600 text-white px-1 py-1 rounded hover:bg-red-700">
                  🗑️
                </button>
              </td>
            </tr>
            <tr v-if="!students.data.length">
              <td colspan="8" class="bg-blue-100 text-yellow-900 p-4 rounded-lg shadow-md text-center">
                هیچ خوێندکارێک نەدۆزرایەوە
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden">
        <div v-for="student in students.data" :key="student.id" class="bg-white shadow-md rounded-lg p-4 mb-4">
          <p class="font-semibold text-gray-700">ناو: {{ student.name }}</p>
          <p
            class="text-gray-600 cursor-pointer hover:bg-gray-100 p-1 rounded select-none"
            title="دوو جار کلیک بکە بۆ کۆپیکردن یان گۆڕینی سڕیاڵ"
            @dblclick="openSerialModal(student)"
          >
            <span>سڕیاڵ: {{ student.serial_number ?? '-' }}</span>
          </p>
          <p class="text-gray-600">ژ. تومار: {{ student.zh_tomar ?? '-' }}</p>
          <p class="text-gray-600 cursor-pointer hover:bg-gray-100 p-1 rounded inline-block" title="دوو جار کلیک بکە بۆ گۆڕینی گرووپ" @dblclick="openGroupModal(student)">گرووپ: {{ student.group }}</p>
          <div class="flex justify-end mt-2 space-x-2">
            <Link :href="route('student.show', student.id)"
                 class="bg-blue-600 text-white px-1 py-1 rounded hover:bg-blue-700">
              👁️
            </Link>

            <Link :href="route('student.edit', student.id)"
                  class="bg-green-600 text-white px-1 py-1 rounded hover:bg-green-700">
              ✏️
            </Link>

            <button @click="confirmDelete(student.id)"
                    class="bg-red-600 text-white px-1 py-1 rounded hover:bg-red-700">
              🗑️
            </button>
          </div>
        </div>
        <div v-if="!students.data.length"
             class="bg-blue-100 text-yellow-900 p-4 rounded-lg shadow-md text-center">
          هیچ خوێندکارێک نەدۆزرایەوە
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-4" v-html="pagination"></div>
      <!-- Delete Confirmation Modal -->
      <div v-if="showDeleteModal"
           class="fixed inset-0 flex items-center justify-center  bg-opacity-50 p-4 z-50">
        <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
          <h2 class="text-lg font-semibold mb-4 text-gray-800">دڵنیاکردنەوەی سڕینەوە</h2>
          
          <div v-if="!deleteType" class="space-y-4">
            <p class="text-gray-600 mb-6">کام جۆری سڕینەوە هەڵدەبژێریت؟</p>
            
            <button 
              @click="deleteType = 'safe'"
              class="w-full px-4 py-3 bg-yellow-700 text-white rounded-lg hover:bg-yellow-800 font-semibold text-center transition">
              🔒 سڕینەوەی پارێزراو (پشکنینی پەیوەندی)
            </button>
            
            <button 
              @click="deleteType = 'force'"
              class="w-full px-4 py-3 bg-red-600 text-white rounded-lg hover:bg-red-700 font-semibold text-center transition">
              ⚠️ سڕینەوەی هەمیشەیی (داتای پەیوندیدار)
            </button>
            
            <button 
              @click="closeModal"
              class="w-full px-4 py-3 bg-gray-300 text-gray-800 rounded-lg hover:bg-gray-400 transition">
              پاشگەزبوونەوە
            </button>
          </div>

          <div v-else class="space-y-4">
            <div v-if="deleteType === 'safe'" class="bg-yellow-50 border border-yellow-300 rounded p-4 mb-4">
              <p class="text-sm text-gray-700">
                <strong>سڕینەوەی پارێزراو:</strong> ئەم خوێندکارە دەسڕدرێتەوە ئەگەر هیچ تۆمارێکی پەیوەستاری (وەک پارەدان یان بەشداریکردن) نەبێت.
              </p>
              <p class="text-xs text-gray-600 mt-2">ئەگەر تۆماری پەیوەستاری هەبێت، سڕینەوەکە ڕادەگیرێت.</p>
            </div>
            
            <div v-else class="bg-red-50 border border-red-300 rounded p-4 mb-4">
              <p class="text-sm text-gray-700">
                <strong>سڕینەوەی هەمیشەیی:</strong> ئەم خوێندکارە و هەموو داتا پەیوەستەکانی (وەک پارەدان، بەشداریکردن، نمرە و ئامادەبوون) دەسڕدرێنەوە.
              </p>
              <p class="text-xs text-red-600 mt-2">⚠️ ئاگاداربە! ئەم کردارە گەڕانەوەی نییە.</p>
            </div>

            <!-- Password Input for Force Delete -->
            <div v-if="deleteType === 'force'" class="bg-white border border-gray-300 rounded p-4 mb-4">
              <label class="block text-sm font-semibold text-gray-700 mb-2">
                🔐 وشەی نهێنی بەرێوبەر
              </label>
              <input 
                v-model="adminPassword"
                type="password"
                placeholder="وشەی نهێنی تێ بنووسە"
                @keyup.enter="forceDeleteStudent"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-red-500"
              >
              <p v-if="passwordError" class="text-red-600 text-md mt-3 font-semibold">
                ❌ {{ passwordError }}
              </p>
            </div>

            <p class="text-gray-600 font-semibold">
              ئایا دڵنیایت؟
            </p>

            <div class="flex gap-2 justify-end">
              <button 
                @click="deleteType = null"
                class="px-4 py-2 bg-gray-300 text-gray-800 rounded hover:bg-gray-400 transition">
                گەڕانەوە
              </button>

              <button 
                v-if="deleteType === 'safe'"
                @click="safeDeleteStudent"
                :disabled="isDeleting"
                class="px-4 py-2 bg-yellow-500 text-white rounded hover:bg-yellow-600 disabled:bg-yellow-400 disabled:cursor-not-allowed transition">
                {{ isDeleting ? 'لەکاتی سڕینەوەدا...' : 'سڕینەوەی پارێزراو' }}
              </button>

              <button 
                v-else
                @click="forceDeleteStudent"
                :disabled="isDeleting || !adminPassword"
                class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 disabled:bg-red-400 disabled:cursor-not-allowed transition">
                {{ isDeleting ? 'لەکاتی سڕینەوەدا...' : 'سڕینەوەی هەمیشەیی' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Serial Update / Copy Modal -->
      <div
        v-if="showSerialModal"
        class="fixed inset-0 flex items-center justify-center bg-black/40 p-4 z-50"
        @click.self="closeSerialModal"
      >
        <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-md border border-gray-200" dir="rtl">
          <div class="flex items-center justify-between mb-4 border-b border-gray-100 pb-3">
            <h2 class="text-lg font-bold text-gray-800">سڕیاڵی خوێندکار</h2>
            <button
              type="button"
              @click="closeSerialModal"
              class="w-8 h-8 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-600 flex items-center justify-center font-bold cursor-pointer"
            >
              ✕
            </button>
          </div>

          <div class="mb-5 space-y-3">
            <p class="text-gray-700 font-semibold">
              ناو: <span class="font-normal text-gray-900">{{ serialStudent?.name }}</span>
            </p>

            <div>
              <label class="block text-sm font-semibold text-gray-700 mb-1.5">ژمارەی سڕیاڵ</label>
              <div class="flex items-center gap-2">
                <input
                  v-model="editingSerialValue"
                  type="text"
                  dir="ltr"
                  :disabled="isUpdatingSerial"
                  @keydown.enter.prevent="saveSerial"
                  @keydown.esc.prevent="closeSerialModal"
                  class="flex-1 px-3 py-2 border border-gray-300 rounded-lg text-center font-bold text-gray-800 focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
                <button
                  type="button"
                  @click="copySerial"
                  class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-semibold whitespace-nowrap transition cursor-pointer"
                >
                  📋 کۆپی
                </button>
              </div>
            </div>
          </div>

          <div class="flex gap-2 justify-end pt-2 border-t border-gray-100">
            <button
              type="button"
              @click="closeSerialModal"
              :disabled="isUpdatingSerial"
              class="px-4 py-2 bg-gray-200 text-gray-800 rounded-lg hover:bg-gray-300 text-sm font-semibold transition cursor-pointer"
            >
              داخستن
            </button>
            <button
              type="button"
              @click="saveSerial"
              :disabled="isUpdatingSerial"
              class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:bg-blue-400 disabled:cursor-not-allowed text-sm font-semibold transition cursor-pointer"
            >
              {{ isUpdatingSerial ? 'لەکاتی نوێکردنەوەدا...' : 'نوێکردنەوە' }}
            </button>
          </div>
        </div>
      </div>

      <!-- Group Update Modal -->
      <div v-if="showGroupModal" class="fixed inset-0 flex items-center justify-center bg-opacity-50 p-4 z-50">
        <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-full max-w-md border border-gray-200" dir="rtl">
          <h2 class="text-lg font-semibold mb-4 text-gray-800">نوێکردنەوەی گرووپی خوێندکار</h2>
          
          <div class="mb-4">
            <p class="text-gray-700 font-semibold mb-2">ناو: <span class="font-normal">{{ groupStudent?.name }}</span></p>
            <label class="block text-sm font-semibold text-gray-700 mb-2">گرووپی نوێ هەڵبژێرە</label>
            <select v-model="newGroup" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
              <option value="A">گرووپی A</option>
              <option value="B">گرووپی B</option>
              <option value="C">گرووپی C</option>
              <option value="D">گرووپی D</option>
            </select>
          </div>

          <div class="flex gap-2 justify-end">
            <button @click="closeGroupModal" class="px-4 py-2 bg-gray-300 text-gray-800 rounded hover:bg-gray-400 transition">
              پاشگەزبوونەوە
            </button>
            <button @click="updateGroup" :disabled="isUpdatingGroup" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:bg-blue-400 disabled:cursor-not-allowed transition">
              {{ isUpdatingGroup ? 'لەکاتی نوێکردنەوەدا...' : 'نوێکردنەوە' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
