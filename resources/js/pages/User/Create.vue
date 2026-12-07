<script setup>
import Layout from '@/layouts/AppLayout.vue'
import { useForm, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { usePage } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import { watch } from 'vue'
const page = usePage();
watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.errors) toast.error(flash.errors);
  },
  { deep: true, immediate: true }
);

// Props from Inertia
const props = defineProps({
  roles: Array
})

// Form state
const form = useForm({
  name: '',
  email: '',
  password: '',
  role: '',
  selected_departments: []
})

watch(() => form.selected_departments, (newVal) => {
  if (newVal && newVal.includes('all')) {
    form.selected_departments = page.props.departments.map(d => d.id);
  }
});

// Submit handler
const submit = () => {
  form.post(route('assignrole.store'), {
    onSuccess: () => {
      form.reset()
    },
    onError: (errors) => {
      Object.values(errors).forEach(msg => toast.error('❌ ' + msg))
    }
  })
}
</script>

<template>
  <Layout>
    <div class="roles container mx-auto p-4" dir="rtl">

      <!-- Header -->
      <div class="flex items-center justify-between p-2 my-2">
        <h2 class="text-gray-700 text-base md:text-2xl uppercase font-bold">دروستکردنی ڕۆڵ & پێدانی ڕۆڵ</h2>
        <Link :href="route('assignrole.index')" class="bg-gray-700 text-white text-sm uppercase py-2 px-4 flex items-center rounded">
          ↩️
        </Link>
      </div>

      <!-- Form -->
      <div class="table w-full mt-8 bg-white rounded">
        <form @submit.prevent="submit" class="w-full max-w-lg px-6 py-12">
          <!-- Name -->
          <div class="md:flex md:items-center mb-6 text-sm md:text-base">
            <div class="md:w-1/3">
              <label class="block text-gray-900 font-bold md:text-right mb-1 md:mb-0 pr-4">ناوی بەکارهێنەر</label>
            </div>
            <div class="md:w-2/3">
              <input v-model="form.name" type="text" class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 focus:outline-none focus:bg-white focus:border-blue-500">
            </div>
          </div>

          <!-- Email -->
          <div class="md:flex md:items-center mb-6 text-sm md:text-base">
            <div class="md:w-1/3">
              <label class="block text-gray-900 font-bold md:text-right mb-1 md:mb-0 pr-4">ئیمێڵ</label>
            </div>
            <div class="md:w-2/3">
              <input v-model="form.email" type="email" class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 focus:outline-none focus:bg-white focus:border-blue-500">
            </div>
          </div>

          <!-- Password -->
          <div class="md:flex md:items-center mb-6 text-sm md:text-base">
            <div class="md:w-1/3">
              <label class="block text-gray-900 font-bold md:text-right mb-1 md:mb-0 pr-4">وشەی نهێنی</label>
            </div>
            <div class="md:w-2/3">
              <input v-model="form.password" type="password" class="bg-gray-200 border-2 border-gray-200 rounded w-full py-2 px-4 focus:outline-none focus:bg-white focus:border-blue-500">
            </div>
          </div>

          <!-- Role -->
          <div class="md:flex md:items-center mb-6 text-sm md:text-base">
            <div class="md:w-1/3">
              <label class="block text-gray-900 font-bold md:text-right mb-1 md:mb-0 pr-4">پێدانی ڕۆڵ</label>
            </div>
            <div class="md:w-2/3 block text-gray-600 font-bold relative">
              <select v-model="form.role" class="block appearance-none w-full bg-gray-200 border border-gray-200 text-gray-700 py-3 px-4 pr-8 rounded focus:outline-none focus:bg-white focus:border-gray-900">
                <option value="">--هەڵبژاردنی ڕۆڵ--</option>
                <option v-for="role in roles" :key="role.id" :value="role.name">{{ role.name }}</option>
              </select>
              <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 5.757 6.586 4.343 8z"/></svg>
              </div>
            </div>
          </div>

          <!-- Departments -->
          <div class="md:flex md:items-center mb-6 text-sm md:text-base">
            <div class="md:w-1/3">
              <label class="block text-gray-900 font-bold md:text-right mb-1 md:mb-0 pr-4">بەشەکان</label>
            </div>
            <div class="md:w-2/3 block text-gray-600 font-bold relative">
              <select multiple v-model="form.selected_departments" class="block appearance-none w-full bg-gray-200 border border-gray-200 text-gray-700 py-3 px-4 pr-8 rounded focus:outline-none focus:bg-white focus:border-gray-900" style="height: 120px;">
                <option value="all">-- هەموو بەشەکان --</option>
                <option v-for="dept in $page.props.departments" :key="dept.id" :value="dept.id">{{ dept.name }}</option>
              </select>
              <p class="text-xs text-gray-500 mt-2">بۆ دیاریکردنی زیاتر لە یەک بەش، CTRL دابگرە.</p>
            </div>
          </div>

          <!-- Submit -->
          <div class="md:flex md:items-center text-sm md:text-base">
            <div class="md:w-1/3"></div>
            <div class="md:w-2/3">
              <button type="submit" class="shadow bg-blue-500 hover:bg-blue-400 text-white font-bold py-2 px-4 rounded">
                دروستکردن
              </button>
            </div>
          </div>
        </form>
      </div>

    </div>
  </Layout>
</template>
