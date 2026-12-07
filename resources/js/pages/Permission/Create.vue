<script setup>
import Layout from '@/layouts/AppLayout.vue'
import { ref } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

// Props from Inertia
const props = defineProps({
  permissions: Array,
  roles: Array
})

// Form state
const form = useForm({
  name: '',
  selectedroles: []
})

// State for delete modal
const showDeleteModal = ref(false)
const selectedPermissionId = ref(null)

// Submit handler for create
const submit = () => {
  form.post(route('permission.store'), {
    onSuccess: () => {
      toast.success('✅ ڕێگەپێدانەکە دروستکرا بە سەرکەوتوویی')
      form.reset()
    },
    onError: (errors) => {
      Object.values(errors).forEach(msg => toast.error('❌ ' + msg))
    }
  })
}

// Open modal
const openModal = (id) => {
  selectedPermissionId.value = id
  showDeleteModal.value = true
}

// Close modal
const closeModal = () => {
  selectedPermissionId.value = null
  showDeleteModal.value = false
}

// Delete handler
const deletePermission = () => {
  const deleteForm = useForm()
  deleteForm.delete(route('permission.destroy', selectedPermissionId.value), {
    onSuccess: () => {
      toast.success('🗑️ ڕێگەپێدانەکە سڕایەوە')
      const index = props.permissions.findIndex(p => p.id === selectedPermissionId.value)
      if (index > -1) props.permissions.splice(index, 1)
      closeModal()
    },
    onError: (errors) => {
      Object.values(errors).forEach(msg => toast.error('❌ ' + msg))
    }
  })
}
</script>

<template>
  <Layout>
    <div class="permissions container mx-auto p-4" dir="rtl">

      <!-- Header -->
      <div class="flex items-center justify-between my-4">
        <h2 class="text-gray-700 uppercase font-bold text-lg md:text-2xl">دروستکردنی ڕێگەپێدان</h2>
        <div class="flex gap-2">
          <Link :href="route('role.create')" class="bg-gray-400 text-gray-700 px-2 py-1 text-md rounded flex items-center gap-1">
            ➕ ڕۆڵەکان
          </Link>
          <Link :href="route('roles-permissions')" class="bg-gray-700 text-white px-2 py-1 text-md rounded flex items-center gap-1">
            ↩️
          </Link>
        </div>
      </div>

      <!-- Form -->
      <form @submit.prevent="submit" class="bg-white p-6 rounded shadow-md max-w-lg">
        <!-- Permission Name -->
        <div class="mb-4 md:flex md:items-center">
          <div class="md:w-1/3">
            <label class="block text-gray-500 font-bold md:text-right mb-1 md:mb-0">ناوی ڕێگەپێدان</label>
          </div>
          <div class="md:w-2/3">
            <input 
              v-model="form.name"
              type="text" 
              class="w-full px-4 py-2 border rounded focus:outline-none focus:border-blue-500 bg-gray-200"
            >
          </div>
        </div>

        <!-- Roles Checkboxes -->
        <div class="mb-4 md:flex">
          <div class="md:w-1/3">
            <label class="block text-gray-500 font-bold md:text-right mb-1 md:mb-0">ڕۆڵ</label>
          </div>
          <div class="md:w-2/3 flex flex-col gap-2 text-gray-600 font-bold">
            <label v-for="role in roles" :key="role.id" class="flex items-center gap-2">
              <input type="checkbox" :value="role.name" v-model="form.selectedroles">
              <span class="text-sm">{{ role.name }}</span>
            </label>
          </div>
        </div>

        <!-- Submit Button -->
        <div class="md:flex md:items-center">
          <div class="md:w-1/3"></div>
          <div class="md:w-2/3">
            <button type="submit" class="bg-blue-500 hover:bg-blue-400 text-sm text-white font-bold py-2 px-4 rounded flex items-center gap-1">
              ✅ دروستکردن
            </button>
          </div>
        </div>
      </form>

      <!-- Permissions Table -->
      <div class="mt-8 bg-white rounded border-b-4 border-gray-300">
        <div class="flex uppercase text-sm font-semibold bg-gray-300 text-gray-600 rounded-tl rounded-tr">
          <div class="w-6/12 px-4 py-3">ڕێگەپێدان</div>
          <div class="w-6/12 px-4 py-3 text-center">کردارەکان</div>
        </div>
        <div v-for="permission in permissions" :key="permission.id" class="flex border-t-2 border-l-4 border-r-4 border-gray-300 text-gray-700">
          <div class="w-6/12 px-4 py-3 text-sm font-semibold text-gray-600 tracking-tight">
            {{ permission.name }}</div>
          <div class="w-6/12 flex justify-center px-3 py-2 gap-2">
            <Link :href="route('permission.edit', permission.id)" class="flex items-center gap-1 bg-green-500 rounded  text-gray-600 hover:text-blue-500">
              ✏️
            </Link>
            <button @click="openModal(permission.id)" class="flex items-center bg-red-500  rounded gap-1 text-red-600 hover:text-red-800">
              🗑️
            </button>
          </div>
        </div>
      </div>

      <!-- Delete Modal -->
      <div v-if="showDeleteModal"
           class="fixed inset-0 flex items-center justify-center bg-opacity-50 p-4">
        <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
          <h2 class="text-lg font-semibold mb-4">دڵنیاکردنەوەی سڕینەوە</h2>
          <p class="mb-4">ئایا دڵنیای کە دەتەوێت ڕێگەپێدانەکە بسڕیتەوە؟</p>
          <div class="flex justify-end gap-2">
            <button @click="closeModal" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">پاشگەزبوونەوە</button>
            <button @click="deletePermission" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">سڕینەوە</button>
          </div>
        </div>
      </div>

    </div>
  </Layout>
</template>
