<script setup>
import Layout from '@/layouts/AppLayout.vue'
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { usePage, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

// Props passed from Inertia
const props = defineProps({
  role: Object,
  permissions: Array
})

// Form state
const form = useForm({
  name: props.role.name,
  selectedpermissions: props.role.permissions.map(p => p.name)
})

// Submit handler
const submit = () => {
  form.put(route('role.update', props.role.id), {
    onSuccess: () => toast.success('ڕۆڵەکە بە سەرکەوتوویی نوێکرایەوە'),
    onError: (errors) => {
      Object.values(errors).forEach(msg => toast.error(msg))
    }
  })
}
</script>

<template>
  <Layout>
    <div class="roles container mx-auto p-4" dir="rtl">

      <!-- Header -->
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-gray-700 text-lg md:text-2xl uppercase font-bold">نوێکردنەوەی ڕۆڵ</h2>
        <div class="flex gap-2">
          <Link :href=" route('role.create')" class="bg-green-500 text-white px-4 py-2 rounded">➕ ڕۆڵ</Link>
          <Link :href=" route('permission.create')" class="bg-gray-400 text-gray-700 px-4 py-2 rounded">➕ ڕێگەپێدان</Link>
          <Link :href=" route('roles-permissions')" class="bg-gray-700 text-white px-4 py-2 rounded">↩️</Link>
        </div>
      </div>

      <!-- Form -->
      <form @submit.prevent="submit" class="bg-white p-6 rounded shadow-md max-w-lg">
        <!-- Role Name -->
        <div class="mb-4">
          <label class="block text-gray-500 font-bold mb-1">ناوی ڕۆڵ</label>
          <input 
            v-model="form.name"
            type="text" 
            class="w-full px-4 py-2 border rounded focus:outline-none focus:border-blue-500"
          >
        </div>

        <!-- Permissions -->
        <div class="mb-4">
          <label class="block text-gray-500 font-bold mb-1">ڕێگەپێدان</label>
          <div class="flex flex-col gap-2">
            <label v-for="permission in permissions" :key="permission.id" class="flex items-center gap-2">
              <input 
                type="checkbox" 
                :value="permission.name"
                v-model="form.selectedpermissions"
              >
              <span>{{ permission.name }}</span>
            </label>
          </div>
        </div>

        <!-- Submit Button -->
        <div>
          <button 
            type="submit" 
            class="bg-blue-500 hover:bg-blue-400 text-white font-bold py-2 px-4 rounded"
          >
            نوێکردنەوە
          </button>
        </div>
      </form>
    </div>
  </Layout>
</template>
