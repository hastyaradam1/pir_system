<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { useForm, usePage, Link } from '@inertiajs/vue3';
import { watch } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

// Props from controller
const props = defineProps({
  user: Object,
  student: Object // optional, null if not a student
});

const page = usePage();

// Watch flash messages
watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
    if (flash?.msg_currentpassword) toast.error(flash.msg_currentpassword);
  },
  { deep: true, immediate: true }
);

// Form
const form = useForm({
  name: props.user.name,
  email: props.user.email,
  serial_number: props.student?.serial_number || '',
  currentpassword: '',
  newpassword: '',
  newpassword_confirmation: ''
});

// Password toggle
function togglePassword(field) {
  const input = document.getElementById(field);
  if (input.type === 'password') input.type = 'text';
  else input.type = 'password';
}
</script>

<template>
  <Layout>
    <div class="profile container mx-auto max-w-2xl px-4 py-8" dir="rtl">
      <!-- Header -->
      <div class="flex flex-wrap justify-between items-center mb-6 bg-gray-100 p-4 rounded-lg shadow">
        <h2 class="text-gray-700 text-lg uppercase font-bold">پڕۆفایل</h2>
        <Link
          :href="route('profile')"
          class="flex items-center border border-gray-600 text-gray-600 px-4 py-2 rounded-lg shadow hover:bg-gray-600 hover:text-white transition"
        >
          <span class="ml-2 text-xs md:text-md font-semibold">گەڕانەوە</span>
          <svg class="w-4 h-4 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
            <path fill="currentColor" d="M134.059 296H436c6.627 0 12-5.373 12-12v-56c0-6.627-5.373-12-12-12H134.059v-46.059c0-21.382-25.851-32.09-40.971-16.971L7.029 239.029c-9.373 9.373-9.373 24.569 0 33.941l86.059 86.059c15.119 15.119 40.971 4.411 40.971-16.971V296z"/>
          </svg>
        </Link>
      </div>

      <!-- Profile Form -->
      <div class="bg-white rounded-lg shadow p-6">
        <form @submit.prevent="form.put(route('profile.update'))" class="space-y-6">
          
<div class="flex flex-col sm:flex-row items-center gap-4">
  <label class="text-gray-700 font-semibold sm:w-1/3 w-full text-sm md:text-lg text-right">
    ناو :
  </label>

  <div class="w-full sm:w-2/3">
    <span class="w-full block p-2 border text-sm md:text-lg border-gray-300 rounded bg-gray-50">
      {{ form.name }}
    </span>

    <p v-if="form.errors.name" class="text-red-600 text-sm mt-1 block">
      {{ form.errors.name }}
    </p>
  </div>
</div>


          <!-- Email or Serial -->
          <div class="flex flex-col sm:flex-row items-center gap-4 mt-2">
            <template v-if="props.student">
              <label class="text-gray-700 font-semibold sm:w-1/3 w-full text-sm md:text-lg text-right">ژمارەی سڕیاڵ :</label>
              <input
                type="text"
                :value="props.student.serial_number"
                class="w-full sm:w-2/3 p-2 border text-sm md:text-lg border-gray-300 rounded bg-gray-100 cursor-not-allowed"
                readonly
              />
            </template>
            <template v-else>
              <label class="text-gray-700 font-semibold sm:w-1/3 w-full text-sm md:text-lg text-right">ئیمێڵ :</label>
              <div class="w-full sm:w-2/3">
                <input
                  v-model="form.email"
                  type="email"
                  class="w-full p-2 border text-sm md:text-lg border-gray-300 rounded focus:outline-none focus:ring focus:border-blue-400"
                />
                <p v-if="form.errors.email" class="text-red-600 text-sm mt-1 block">{{ form.errors.email }}</p>
              </div>
            </template>
          </div>

          <!-- Change Password -->
          <div class="border-t pt-6">
            <h3 class="font-bold text-gray-700 text-md md:text-lg text-center mb-4">گۆڕینی تێپەڕەوشە</h3>

            <!-- Current Password -->
            <div class="relative flex flex-col sm:flex-row mt-1 items-center gap-4">
              <label class="text-gray-700 font-semibold sm:w-1/3 w-full text-sm md:text-lg text-right">تێپەڕەوشەی ئێستا :</label>
              <div class="w-full sm:w-2/3 flex items-center border border-gray-300 rounded focus-within:ring focus-within:border-blue-400">
                <input id="currentpassword" v-model="form.currentpassword" type="password" class="w-full p-2 border-0 focus:outline-none"/>
                <span class="px-3 text-gray-500 cursor-pointer" @click="togglePassword('currentpassword')">🔒</span>
              </div>
              <p v-if="form.errors.currentpassword" class="text-red-600 text-sm mt-1 block sm:col-span-2">{{ form.errors.currentpassword }}</p>
            </div>

            <!-- New Password -->
            <div class="relative flex flex-col sm:flex-row mt-1 items-center gap-4">
              <label class="text-gray-700 font-semibold sm:w-1/3 w-full text-sm md:text-lg text-right">تێپەڕەوشەی نوێ :</label>
              <div class="w-full sm:w-2/3 flex items-center border border-gray-300 rounded focus-within:ring focus-within:border-blue-400">
                <input id="newpassword" v-model="form.newpassword" type="password" class="w-full p-2 border-0 focus:outline-none"/>
                <span class="px-3 text-gray-500 cursor-pointer" @click="togglePassword('newpassword')">🔒</span>
              </div>
              <p v-if="form.errors.newpassword" class="text-red-600 text-sm mt-1 block sm:col-span-2">{{ form.errors.newpassword }}</p>
            </div>

            <!-- Confirm Password -->
            <div class="relative flex flex-col sm:flex-row mt-1 items-center gap-4">
              <label class="text-gray-700 font-semibold sm:w-1/3 w-full text-sm md:text-lg text-right">دووبارەی تێپەڕەوشە :</label>
              <div class="w-full sm:w-2/3 flex items-center border border-gray-300 rounded focus-within:ring focus-within:border-blue-400">
                <input id="newpassword_confirmation" v-model="form.newpassword_confirmation" type="password" class="w-full p-2 border-0 focus:outline-none"/>
                <span class="px-3 text-gray-500 cursor-pointer" @click="togglePassword('newpassword_confirmation')">🔒</span>
              </div>
              <p v-if="form.errors.newpassword_confirmation" class="text-red-600 text-sm mt-1 block sm:col-span-2">{{ form.errors.newpassword_confirmation }}</p>
            </div>
          </div>

          <!-- Submit -->
          <div class="text-center">
            <button type="submit" class="w-full bg-blue-500 hover:bg-blue-600 text-white font-bold py-2 mt-4 px-4 rounded-lg transition">
              گۆڕین
            </button>
          </div>
        </form>
      </div>
    </div>
  </Layout>
</template>
