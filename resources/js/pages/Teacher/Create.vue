<script setup>
import { useForm } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'
import { Link } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const form = useForm({
  name: '',
  email: '',
  password: '',
  gender: '',
  can_login: true
})

function submit() {
  form.post('/teacher', {
    onSuccess: () => {
      toast.success('مامۆستا بەسەرکەوتووی زیادکرا!')
      form.reset('name', 'email', 'password', 'gender', 'can_login')
    },
    onError: () => {
      toast.error('هەڵەیەک ڕویدا! تکایە خانەکان بە درووستی پڕبکەوە.')
    }
  })
}
</script>

<template>
  <Layout>
    <div class="p-2" dir="rtl">
      <div class="flex flex-row items-center justify-between my-2">
        <h2 class="text-gray-700 text-xl md:text-2xl uppercase font-bold">زیادکردنی مامۆستا</h2>
        <Link :href="route('teacher.index')" class="bg-gray-700 text-white text-lg uppercase py-2 px-3 flex items-center rounded">
          <span class="font-semibold">↩️</span>
        </Link>
      </div>

      <div class="table w-full mt-4 bg-white rounded">
        <form @submit.prevent="submit" class="w-full max-w-xl px-6 py-12">
          <!-- Name -->
          <div class="md:flex md:items-center text-sm md:text-base mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">ناو :</label>
            </div>
            <div class="md:w-2/3">
              <input v-model="form.name" type="text"
                     class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 text-gray-700 focus:outline-none focus:bg-white focus:border-blue-500" />
              <p v-if="form.errors.name" class="text-red-500 text-xs italic">{{ form.errors.name }}</p>
            </div>
          </div>

          <!-- Email -->
          <div class="md:flex md:items-center text-sm md:text-base mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">ئیمیڵ :</label>
            </div>
            <div class="md:w-2/3">
              <input v-model="form.email" type="email"
                     class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 text-gray-700 focus:outline-none focus:bg-white focus:border-blue-500" />
              <p v-if="form.errors.email" class="text-red-500 text-xs italic">{{ form.errors.email }}</p>
            </div>
          </div>

          <!-- Password -->
          <div class="md:flex md:items-center text-sm md:text-base mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">وشەی نهێنی :</label>
            </div>
            <div class="md:w-2/3">
              <input v-model="form.password" type="password"
                     class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 text-gray-700 focus:outline-none focus:bg-white focus:border-blue-500" />
              <p v-if="form.errors.password" class="text-red-500 text-xs italic">{{ form.errors.password }}</p>
            </div>
          </div>

          <!-- Gender -->
          <div class="md:flex md:items-center text-sm md:text-base mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-2 md:mb-0 pr-4">ڕەگەز :</label>
            </div>
            <div class="md:w-2/3 flex flex-row items-center">
              <label class="block text-gray-700 font-bold mr-4">
                <input type="radio" v-model="form.gender" value="male" class="mr-2 w-4 h-4" /> ڕەگەزی نێر
              </label>
              <label class="block text-gray-700 font-bold">
                <input type="radio" v-model="form.gender" value="female" class="mr-2 w-4 h-4" /> ڕەگەزی مێ
              </label>
            </div>
            <p v-if="form.errors.gender" class="text-red-500 text-xs italic md:ml-1">{{ form.errors.gender }}</p>
          </div>

          <!-- Can Login -->
          <div class="md:flex md:items-center text-sm md:text-base mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-2 md:mb-0 pr-4">چوونەژوورەوە :</label>
            </div>
            <div class="md:w-2/3 flex flex-row items-center space-x-4">
              <label class="block text-gray-700 font-bold ml-4">
                <input type="radio" :value="true" v-model="form.can_login" class="mr-2 w-4 h-4" /> ڕێگەپێدراو (چالاک)
              </label>
              <label class="block text-gray-700 font-bold">
                <input type="radio" :value="false" v-model="form.can_login" class="mr-2 w-4 h-4" /> ناچالاک (قەدەغەکراو)
              </label>
            </div>
            <p v-if="form.errors.can_login" class="text-red-500 text-xs italic md:ml-1">{{ form.errors.can_login }}</p>
          </div>

          <!-- Submit -->
          <div class="md:flex md:items-center">
            <div class="md:w-1/3"></div>
            <div class="md:w-2/3">
              <button type="submit"
                      class="shadow bg-blue-500 hover:bg-blue-400 focus:shadow-outline focus:outline-none text-white font-bold py-2 px-4 rounded">
                زیادکردن
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </Layout>
</template>
