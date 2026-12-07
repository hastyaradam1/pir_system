<script setup>
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import { useForm } from '@inertiajs/vue3'

// Props passed from controller
const props = defineProps({
  teacher: Object
})

// Form fields
const form = useForm({
  name: props.teacher.user?.name || '',
  email: props.teacher.user?.email || '',
  gender: props.teacher.gender || 'male',
  can_login: props.teacher.can_login ?? true
})

// Submit form
function updateTeacher() {
  form.put(route('teacher.update', props.teacher.id), {
    onSuccess: () => {
      toast.success('مامۆستاکە بەسەرکەوتووی نوێکرا!')
    },
    onError: () => {
      toast.error('هەڵەیەک ڕویدا، دوبارە هەوڵ بدە!')
    }
  })
}
</script>

<template>
  <Layout>
    <div class="roles p-2" dir="rtl">
      <div class="flex items-center justify-between my-2">
        <h2 class="text-gray-700 text-lg md:text-2xl uppercase font-bold">نوێکردنەوەی مامۆستا</h2>
        <a :href="route('teacher.index')" class="bg-gray-700 text-white text-md uppercase py-2 px-4 flex items-center rounded">
          ↩️
        </a>
      </div>

      <div class="table w-full mt-4 bg-white rounded max-w-xl px-6 py-6">
        <!-- Name -->
        <div class="md:flex md:items-center mb-6">
          <div class="md:w-1/3">
            <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">ناو :</label>
          </div>
          <div class="md:w-2/3">
            <input v-model="form.name" type="text"
              class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 focus:outline-none focus:bg-white focus:border-blue-500">
            <p v-if="form.errors.name" class="text-red-500 text-xs italic">{{ form.errors.name }}</p>
          </div>
        </div>

        <!-- Email -->
        <div class="md:flex md:items-center mb-6">
          <div class="md:w-1/3">
            <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">ئیمیڵ :</label>
          </div>
          <div class="md:w-2/3">
            <input v-model="form.email" type="email"
              class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 focus:outline-none focus:bg-white focus:border-blue-500">
            <p v-if="form.errors.email" class="text-red-500 text-xs italic">{{ form.errors.email }}</p>
          </div>
        </div>

        <!-- Gender -->
        <div class="md:flex md:items-center mb-6">
          <div class="md:w-1/3">
            <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">ڕەگەز :</label>
          </div>
          <div class="md:w-2/3 flex space-x-4">
            <label class="text-gray-700 font-bold ml-4">
              <input type="radio" v-model="form.gender" value="male" class="mr-2 w-4 h-4">
              ڕەگەزی نێر
            </label>
            <label class="text-gray-700 font-bold">
              <input type="radio" v-model="form.gender" value="female" class="mr-2 w-4 h-4">
              ڕەگەزی مێ
            </label>
          </div>
          <p v-if="form.errors.gender" class="text-red-500 text-xs italic">{{ form.errors.gender }}</p>
        </div>

        <!-- Can Login -->
        <div class="md:flex md:items-center mb-6">
          <div class="md:w-1/3">
            <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">چوونەژوورەوە :</label>
          </div>
          <div class="md:w-2/3 flex space-x-4">
            <label class="text-gray-700 font-bold ml-4">
              <input type="radio" :value="true" v-model="form.can_login" class="mr-2 w-4 h-4">
              ڕێگەپێدراو (چالاک)
            </label>
            <label class="text-gray-700 font-bold">
              <input type="radio" :value="false" v-model="form.can_login" class="mr-2 w-4 h-4">
              ناچالاک (قەدەغەکراو)
            </label>
          </div>
          <p v-if="form.errors.can_login" class="text-red-500 text-xs italic">{{ form.errors.can_login }}</p>
        </div>

        <!-- Button -->
        <div class="md:flex md:items-center">
          <div class="md:w-1/3"></div>
          <div class="md:w-2/3">
            <button @click.prevent="updateTeacher"
              class="shadow bg-blue-500 hover:bg-blue-400 focus:shadow-outline focus:outline-none text-white font-bold py-2 px-4 rounded">
              نوێکردنەوە
            </button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
