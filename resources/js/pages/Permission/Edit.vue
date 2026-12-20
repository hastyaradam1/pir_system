<script setup>
import Layout from '@/layouts/AppLayout.vue'
import { ref } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

// Props from Inertia
const props = defineProps({
  permission: Object,
  roles: Array
})

// Initialize form with existing permission data
const form = useForm({
  name: props.permission.name,
  selectedroles: props.permission.roles.map(r => r.name) || []
})

// Submit handler
const submit = () => {
  form.put(route('permission.update', props.permission.id), {
    onSuccess: () => {
      toast.success('✅ ڕێگەپێدانەکە نوێکرایەوە بە سەرکەوتوویی')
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
        <h2 class="text-gray-700 uppercase font-bold text-lg md:text-2xl">نوێکردنەوەی ڕێگەپێدان</h2>
        <div class="flex gap-2">
          <Link :href="route('role.create')" class="bg-gray-400 text-gray-700 px-2 py-1 text-md rounded flex items-center gap-1">
            ➕ ڕۆڵەکان
          </Link>
          <Link :href="route('roles-permissions')" class="bg-gray-700 text-white px-2 py-1 text-md rounded flex items-center gap-1">
            ↩️
          </Link>
        </div>
      </div>

      <!-- Edit Form -->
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
            <label class="block text-gray-500 font-bold md:text-right mb-1 md:mb-0">ڕۆڵەکان</label>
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
              ✏️ نوێکردنەوە
            </button>
          </div>
        </div>
      </form>

    </div>
  </Layout>
</template>
