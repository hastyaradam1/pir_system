<script setup>
import { ref, onMounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { usePage } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage()

onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.error) toast.error(page.props.flash.error)
})

const form = ref({
  name: '',
  description: '',
})

const errors = ref({})
const loading = ref(false)

function submit() {
  loading.value = true
  errors.value = {}

  router.post(route('department.store'), form.value, {
    preserveScroll: true,
    onError: (errs) => {
      errors.value = errs
      loading.value = false
    },
    onSuccess: () => {
      loading.value = false
    },
  })
}
</script>

<template>
  <Layout>
    <div class="p-2" dir="rtl">
      <div class="flex flex-row items-center justify-between my-2">
        <h2 class="text-gray-700 text-xl md:text-2xl uppercase font-bold">زیادکردنی بەشی نوێ</h2>
        <Link :href="route('department.index')"
          class="bg-gray-600 text-white text-sm md:text-base py-2 px-4 flex items-center rounded">
         گەڕانەوە
        </Link>
      </div>

      <div class="bg-white shadow-md rounded-lg p-6 max-w-2xl mx-auto">
        <form @submit.prevent="submit">
          <div class="mb-4">
            <label for="name" class="block font-medium text-gray-700 mb-1">ناوی بەش <span class="text-red-500">*</span></label>
            <input
              v-model="form.name"
              id="name"
              type="text"
              class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
              placeholder="ناوی بەش بنووسە"
            />
            <span v-if="errors.name" class="text-red-500 text-sm">{{ errors.name }}</span>
          </div>

          <div class="mb-4">
            <label for="description" class="block font-medium text-gray-700 mb-1">وەسف</label>
            <textarea
              v-model="form.description"
              id="description"
              rows="3"
              class="w-full border rounded px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500"
              placeholder="وەسفی بەش (ئارەزوومەندانە)"
            ></textarea>
            <span v-if="errors.description" class="text-red-500 text-sm">{{ errors.description }}</span>
          </div>

          <div class="flex justify-end space-x-2">
            <button type="submit" :disabled="loading"
              class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:opacity-50">
              {{ loading ? 'چاوەڕێ...' : 'پاشەکەوتکردن' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Layout>
</template>
