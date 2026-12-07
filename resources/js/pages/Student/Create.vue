<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import Layout from '@/layouts/AppLayout.vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage()

// Toast flash messages
onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

// Form with useForm
const form = useForm({
  name: '',
  department_id: page.props.selected_department_id || (page.props.departments?.[0]?.id ?? ''),
  gender: '',
  class_id: '',
  group: '',
  zh_tomar: '',
  phone_number: '',
  serial_number: '',
  password: '',
  password_confirmation: ''
})

const departmentsList = computed(() => {
  return page.props.departments && page.props.departments.length > 0
    ? page.props.departments
    : (page.props.nav_departments || [])
})

// Filter classes dynamically based on selected department
const filteredClasses = computed(() => {
  if (!form.department_id) return page.props.classes || []
  const matches = (page.props.classes || []).filter(c => c.department_id == form.department_id)
  return matches.length > 0 ? matches : (page.props.classes || [])
})

// Reset class if not matching the selected department
watch(() => form.department_id, (newDept, oldDept) => {
  if (oldDept !== undefined && oldDept !== newDept) {
    const isValid = filteredClasses.value.some(c => c.id === form.class_id)
    if (!isValid) {
      form.class_id = ''
    }
  }
})

// Submit form
const submitForm = () => {
  form.post(route('student.store'), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset()
    },
    onError: (errors) => {
      Object.values(errors).forEach(err => toast.error(err))
    }
  })
}

// Excel Import
const showExcelModal = ref(false)
const excelForm = useForm({ file: null, department_id: '' })

function submitExcel() {
  if (!excelForm.file) return toast.error('تکایە فایلی ئێکزڵ هەڵبژێرە!')

  excelForm.post(route('students.import'), {
    onSuccess: () => {
      excelForm.reset()
      showExcelModal.value = false
    },
    onError: () => toast.error('هەڵە ڕوویدا لە کاتی تۆمارکردن')
  })
}
</script>

<template>
  <Layout>
    <div class="roles p-4" dir="rtl">
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-gray-700 uppercase font-bold">زیادکردنی خوێندکار</h2>
        <div class="flex items-center gap-2">
          <a 
            :href="route('students.import.template')"
            class="bg-blue-600 hover:bg-blue-700 text-white text-sm py-2 px-4 flex items-center gap-1 rounded transition shadow-sm"
          >
            📥نموونە
          </a>
          <button 
            type="button" 
            @click="showExcelModal = true"
            class="bg-green-600 hover:bg-green-700 text-white text-sm py-2 px-4 flex items-center gap-1 rounded transition"
          >
            📊 هاوردەکردنی ئێکزڵ
          </button>
          <Link :href="route('student.index')" class="bg-gray-700 text-white text-sm uppercase py-2 px-4 flex items-center rounded">
            ↩️ 
          </Link>
        </div>
      </div>

      <form @submit.prevent="submitForm" class="w-full max-w-xl px-6 py-12 bg-white rounded shadow-md">
        <!-- Name -->
        <div class="md:flex md:items-center mb-6">
          <label class="md:w-1/3 block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">ناو</label>
          <div class="md:w-2/3">
            <input v-model="form.name" type="text"
              class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 focus:outline-none focus:bg-white focus:border-blue-500">
            <p v-if="form.errors.name" class="text-red-500 text-xs italic">{{ form.errors.name }}</p>
          </div>
        </div>

        <!-- Department -->
        <div class="md:flex md:items-center mb-6">
          <label class="md:w-1/3 block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">بەش</label>
          <div class="md:w-2/3 relative">
            <select v-model="form.department_id"
              class="block w-full bg-gray-200 border border-gray-200 text-gray-700 py-3 px-4 pr-8 rounded focus:outline-none focus:bg-white focus:border-gray-500">
              <option value="">--هەڵبژاردنی بەش--</option>
              <option v-for="dept in departmentsList" :key="dept.id" :value="dept.id">{{ dept.name }}</option>
            </select>
            <p v-if="form.errors.department_id" class="text-red-500 text-xs italic">{{ form.errors.department_id }}</p>
          </div>
        </div>

        <!-- Gender -->
        <div class="md:flex md:items-center mb-6">
          <label class="md:w-1/3 block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">ڕەگەز</label>
          <div class="md:w-2/3 flex gap-4">
            <label>
              <input type="radio" v-model="form.gender" value="male" class="mr-2"> ڕەگەزی نێر
            </label>
            <label>
              <input type="radio" v-model="form.gender" value="female" class="mr-2"> ڕەگەزی مێ
            </label>
          </div>
          <p v-if="form.errors.gender" class="text-red-500 text-xs italic">{{ form.errors.gender }}</p>
        </div>

        <!-- Class -->
        <div class="md:flex md:items-center mb-6">
          <label class="md:w-1/3 block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">پێدانی قۆناغ</label>
          <div class="md:w-2/3 relative">
            <select v-model="form.class_id"
              class="block w-full bg-gray-200 border border-gray-200 text-gray-700 py-3 px-4 pr-8 rounded focus:outline-none focus:bg-white focus:border-gray-500">
              <option value="">--هەڵبژاردنی قۆناغ--</option>
              <option v-for="cls in filteredClasses" :key="cls.id" :value="cls.id">{{ cls.class_name }}</option>
            </select>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
            </div>
            <p v-if="form.errors.class_id" class="text-red-500 text-xs italic">{{ form.errors.class_id }}</p>
          </div>
        </div>

        <!-- Group -->
        <div class="md:flex md:items-center mb-6">
          <label class="md:w-1/3 block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">گرووپ</label>
          <div class="md:w-2/3">
            <select v-model="form.group" class="block w-full bg-gray-200 border border-gray-200 text-gray-700 py-3 px-4 rounded focus:outline-none focus:bg-white focus:border-gray-500">
              <option value="">--هەڵبژاردنی گرووپ--</option>
              <option value="A">گروپی A</option>
              <option value="B">گروپی B</option>
              <option value="C">گروپی C</option>
              <option value="D">گروپی D</option>
            </select>
            <p v-if="form.errors.group" class="text-red-500 text-xs italic">{{ form.errors.group }}</p>
          </div>
        </div>
  
        <!-- zh_tomar -->
        <div class="md:flex md:items-center mb-6">
          <label class="md:w-1/3 block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">ژمارەی تۆمار</label>
          <div class="md:w-2/3">
            <input v-model="form.zh_tomar" type="text"
              class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 focus:outline-none focus:bg-white focus:border-blue-500">
            <p v-if="form.errors.zh_tomar" class="text-red-500 text-xs italic">{{ form.errors.zh_tomar }}</p>
          </div>
        </div>

        <!-- phone_number -->
        <div class="md:flex md:items-center text-sm md:text-base mb-6">
          <div class="md:w-1/3"><label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">ژمارەی مۆبایل</label></div>
          <div class="md:w-2/3">
            <input v-model="form.phone_number" type="text" class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 focus:outline-none focus:bg-white focus:border-blue-500">
            <p v-if="form.errors.phone_number" class="text-red-500 text-xs italic">{{ form.errors.phone_number }}</p>
          </div>
        </div>
        
        <!-- Serial Number -->
        <div class="md:flex md:items-center mb-6">
          <label class="md:w-1/3 block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">سڕیاڵ</label>
          <div class="md:w-2/3">
            <input v-model="form.serial_number" type="text"
              class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 focus:outline-none focus:bg-white focus:border-blue-500">
            <p v-if="form.errors.serial_number" class="text-red-500 text-xs italic">{{ form.errors.serial_number }}</p>
          </div>
        </div>

        <!-- Password -->
        <div class="md:flex md:items-center mb-6">
          <label class="md:w-1/3 block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">وشەی نهێنی</label>
          <div class="md:w-2/3">
            <input v-model="form.password" type="password"
              class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 focus:outline-none focus:bg-white focus:border-blue-500">
            <p v-if="form.errors.password" class="text-red-500 text-xs italic">{{ form.errors.password }}</p>
          </div>
        </div>

        <!-- Password Confirmation -->
        <div class="md:flex md:items-center mb-6">
          <label class="md:w-1/3 block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">دووبارە وشەی نهێنی</label>
          <div class="md:w-2/3">
            <input v-model="form.password_confirmation" type="password"
              class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 focus:outline-none focus:bg-white focus:border-blue-500">
            <p v-if="form.errors.password_confirmation" class="text-red-500 text-xs italic">{{ form.errors.password_confirmation }}</p>
          </div>
        </div>

        <div class="md:flex md:items-center text-sm md:text-base">
          <div class="md:w-1/3"></div>
          <div class="md:w-2/3">
            <button type="submit" :disabled="form.processing" class="shadow bg-blue-500 hover:bg-blue-400 text-white font-bold py-2 px-4 rounded">
              تۆمارکردن
            </button>
          </div>
        </div>
      </form>

      <!-- Excel Import Modal -->
      <div v-if="showExcelModal" class="fixed inset-0 bg-opacity-50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full p-6 relative">
          <div class="flex items-center justify-between pb-3 border-b mb-4">
            <h3 class="text-lg font-bold text-gray-800">هاوردەکردنی خوێندکار بە فایلی ئێکزڵ</h3>
            <button @click="showExcelModal = false" class="text-gray-400 hover:text-gray-600 text-xl font-bold">&times;</button>
          </div>

          <form @submit.prevent="submitExcel">
            <div class="mb-4">
              <div class="flex items-center justify-between mb-2">
                <label class="font-semibold text-gray-700 text-sm">فایلی ئێکزڵەکە هەڵبژێرە (.xlsx, .xls)</label>
                <a :href="route('students.import.template')" 
                   class="text-xs text-blue-600 hover:text-blue-800 font-semibold underline flex items-center gap-1">
                  📥 فایلی نموونە (Template)
                </a>
              </div>
              <input type="file" @change="excelForm.file = $event.target.files[0]" accept=".xlsx,.xls"
                class="block w-full text-sm text-gray-600
                       file:mr-4 file:py-2 file:px-4
                       file:rounded file:border-0
                       file:text-sm file:font-semibold
                       file:bg-blue-100 file:text-blue-700
                       hover:file:bg-blue-200 mb-4" required>
            </div>

            <div class="mb-6">
              <label class="block mb-1 text-sm font-semibold text-gray-700">بەش (ئارەزوومەندانە)</label>
              <select v-model="excelForm.department_id" class="block w-full bg-gray-200 border border-gray-200 text-gray-700 py-2 px-3 rounded focus:outline-none focus:bg-white focus:border-gray-500">
                <option value="">--هەمان بەشی ئێستا--</option>
                <option v-for="dept in departmentsList" :key="dept.id" :value="dept.id">{{ dept.name }}</option>
              </select>
            </div>

            <div class="flex items-center justify-end gap-2">
              <button type="button" @click="showExcelModal = false" class="bg-gray-300 hover:bg-gray-400 text-gray-800 py-2 px-4 rounded font-bold">
                داخستن
              </button>
              <button type="submit" :disabled="excelForm.processing"
                class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded flex items-center justify-center gap-2">
                <span v-if="!excelForm.processing">تۆمارکردن</span>
                <span v-else class="flex items-center gap-2">
                  <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                  </svg>
                  <span>چاککردن...</span>
                </span>
              </button>
            </div>
          </form>
        </div>
      </div>

    </div>
  </Layout>
</template>
