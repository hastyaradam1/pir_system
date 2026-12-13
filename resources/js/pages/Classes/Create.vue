<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const form = useForm({
  class_name: '',
  class_numeric: '',
  class_description: '',
})

function submitForm() {
  form.post(route('classes.store'), {
    onSuccess: () => {
      toast.success('قۆناغی نوێ تۆمارکرا!')
      form.reset()
    },
    onError: () => toast.error('هەڵە ڕویدا. تکایە دوبارە هەوڵ بدە.')
  })
}
</script>

<template>
  <Layout>
    <div class="p-4" dir="rtl">

      <!-- Header -->
      <div class="flex items-center justify-between my-2">
        <h2 class="text-gray-700 text-2xl uppercase font-bold">زیادکردنی قۆناغی نوێ</h2>
        <Link :href="route('classes.index')" class="bg-gray-700 text-white text-base uppercase py-2 px-4 flex items-center rounded">
          ↩️
        </Link>
      </div>

      <!-- Desktop Form -->
      <div class="hidden md:block bg-white rounded shadow-md p-6 ">
        
        <form @submit.prevent="submitForm" class="max-w-xl">
          <div class="mb-4 flex items-center">
            <label class="md:w-1/3 text-gray-500 font-bold">ناوی قۆناغ</label>
            <div class="md:w-2/3">
              <input v-model="form.class_name" type="text" class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 text-gray-700 focus:outline-none focus:bg-white focus:border-blue-500">
              <p v-if="form.errors.class_name" class="text-red-500 text-xs italic">{{ form.errors.class_name }}</p>
            </div>
          </div>

          <div class="mb-4 flex items-center">
            <label class="md:w-1/3 text-gray-500 font-bold">ڕێژەی تێکڕا٪</label>
            <div class="md:w-2/3">
              <input v-model="form.class_numeric" type="number" class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 text-gray-700 focus:outline-none focus:bg-white focus:border-blue-500">
              <p v-if="form.errors.class_numeric" class="text-red-500 text-xs italic">{{ form.errors.class_numeric }}</p>
            </div>
          </div>

          <div class="mb-4 flex items-center">
            <label class="md:w-1/3 text-gray-500 font-bold">وردەکاری قۆناغ</label>
            <div class="md:w-2/3">
              <input v-model="form.class_description" type="text" class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 text-gray-700 focus:outline-none focus:bg-white focus:border-blue-500">
              <p v-if="form.errors.class_description" class="text-red-500 text-xs italic">{{ form.errors.class_description }}</p>
            </div>
          </div>

          <div class="flex justify-end">
            <button type="submit" class="shadow bg-blue-500 hover:bg-blue-400 focus:shadow-outline text-white font-bold py-2 px-4 rounded">
              تۆمارکردن
            </button>
          </div>
        </form>
      </div>

      <!-- Mobile Form (Card Style) -->
      <div class="md:hidden space-y-4">
        <div class="bg-white p-4 rounded shadow-md">
          <div class="mb-3">
            <label class="block text-gray-500 font-bold mb-1">ناوی قۆناغ</label>
            <input v-model="form.class_name" type="text" class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-3 focus:outline-none focus:bg-white focus:border-blue-500">
            <p v-if="form.errors.class_name" class="text-red-500 text-xs mt-1">{{ form.errors.class_name }}</p>
          </div>

          <div class="mb-3">
            <label class="block text-gray-500 font-bold mb-1">ژمارەی خوێندکار</label>
            <input v-model="form.class_numeric" type="number" class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-3 focus:outline-none focus:bg-white focus:border-blue-500">
            <p v-if="form.errors.class_numeric" class="text-red-500 text-xs mt-1">{{ form.errors.class_numeric }}</p>
          </div>

          <div class="mb-3">
            <label class="block text-gray-500 font-bold mb-1">وردەکاری قۆناغ</label>
            <input v-model="form.class_description" type="text" class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-3 focus:outline-none focus:bg-white focus:border-blue-500">
            <p v-if="form.errors.class_description" class="text-red-500 text-xs mt-1">{{ form.errors.class_description }}</p>
          </div>

          <button @click="submitForm" class="w-full bg-blue-500 hover:bg-blue-400 text-white font-bold py-2 px-4 rounded">
            تۆمارکردن
          </button>
        </div>
      </div>

    </div>
  </Layout>
</template>
