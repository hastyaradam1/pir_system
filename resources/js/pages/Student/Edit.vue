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
  name: page.props.student.name,
  department_id: page.props.student.department_id || page.props.selected_department_id || '',
  gender: page.props.student.gender,
  class_id: page.props.student.class_id,
  group: page.props.student.group,
  phone_number: page.props.student.phone_number,
  zh_tomar: page.props.student.zh_tomar,
  serial_number: page.props.student.serial_number,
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
  form.put(route('student.update', page.props.student.id), {
    preserveScroll: true,
    onError: (errors) => {
      Object.values(errors).forEach(err => toast.error(err))
    }
  })
}
</script>

<template>
  <Layout>
    <div class="roles p-4" dir="rtl">
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-gray-700 uppercase font-bold">دەستکاریکردنی خوێندکار</h2>
        <Link :href="route('student.index')" class="bg-gray-700 text-white text-sm uppercase py-2 px-4 flex items-center rounded">
          ↩️ 
        </Link>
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
          <label class="md:w-1/3 block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">وشەی نهێنی (تکایە تەنها گۆڕانکاری بکە)</label>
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
            <button type="submit" :disabled="form.processing" class="shadow bg-blue-500 hover:bg-blue-400 text-white font-bold py-2 px-4 rounded disabled:opacity-50">
              نوێکردنەوە
            </button>
          </div>
        </div>
      </form>
    </div>
  </Layout>
</template>
