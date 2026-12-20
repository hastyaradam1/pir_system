<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import Layout from '@/layouts/AppLayout.vue'

const props = defineProps({
  permissions: {
    type: Array,
    required: true,
  },
})

const form = useForm({
  name: '',
  selectedpermissions: [],
})

const submit = () => {
  form.post(route('role.store'), {
    onSuccess: () => {
      form.reset()
    },
    onError: () => {
      toast.error('❌ هەڵە هەیە تکایە چێک بکەوە')
    },
  })
}
</script>

<template>
  <Layout>
    <div dir="rtl" class="p-6">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-xl font-bold">دروستکردنی ڕۆڵ</h2>
        <!-- Back Button -->
        <Link :href="route('roles-permissions')" 
             class="bg-gray-800 text-white text-sm uppercase py-2 px-4 flex items-center rounded">
          ↩️
        </Link>
      </div>

      <form @submit.prevent="submit" class="bg-white shadow p-6 rounded space-y-6">
        <!-- Role Name -->
        <div>
          <label class="block mb-2">ناوی ڕۆڵ</label>
          <input v-model="form.name" type="text"
                 class="w-full border rounded p-2" />
          <div v-if="form.errors.name" class="text-red-500 text-sm">
            {{ form.errors.name }}
          </div>
        </div>

        <!-- Permissions -->
        <div>
          <label class="block mb-2">ڕێگەپێدان</label>
          <div class="grid grid-cols-2 gap-2">
            <label v-for="perm in props.permissions" :key="perm.id" class="flex items-center space-x-2">
              <input type="checkbox" :value="perm.name" v-model="form.selectedpermissions" />
              <span>{{ perm.name }}</span>
            </label>
          </div>
        </div>

        <!-- Submit -->
        <button type="submit"
                class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded">
          دروستکردن
        </button>
      </form>
    </div>
  </Layout>
</template>
