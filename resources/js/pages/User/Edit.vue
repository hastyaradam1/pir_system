<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'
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

const props = defineProps({
  user: {
    type: Object,
    required: true,
    default: () => ({ id: null, name: '', email: '', roles: [] })
  },
  roles: {
    type: Array,
    default: () => []
  }
})

const form = useForm({
  name: props.user?.name || '',
  email: props.user?.email || '',
  selectedroles: props.user?.roles?.map(r => r.name) || [],
  selected_departments: props.user?.departments?.map(d => d.id) || [],
  password: '' 
});

watch(() => form.selected_departments, (newVal) => {
  if (newVal && newVal.includes('all')) {
    form.selected_departments = page.props.departments.map(d => d.id);
  }
});


// ✅ submit function
function submit() {
  form.put(route('assignrole.update', props.user.id), {
    preserveScroll: true,
    onError: (errors) => {
      Object.values(errors).forEach(msg => toast.error('❌ ' + msg))
    }
  })
}
</script>

<template>
  <Layout>
    <div class="permissions" dir="rtl">
      <div class="flex items-center p-2 justify-between my-2">
        <h2 class="text-gray-700 uppercase text-base md:text-2xl font-bold">نوێکردنەوەی بەکارهێنەر</h2>
        <div class="flex flex-wrap items-center text-md">
          <Link
            :href="route('role.create')"
            class="bg-gray-400 text-gray-700 uppercase py-1 px-4 flex items-center rounded"
          >
            ➕ <span class="text-xs font-semibold ml-1">ڕۆڵ</span>
          </Link>
          <Link
            :href="route('assignrole.index')"
            class="bg-gray-700 text-white uppercase py-1 px-4 mr-2 flex items-center rounded"
          >
            ↩️ 
          </Link>
        </div>
      </div>

      <!-- فۆرم -->
      <div class="mt-8 bg-white rounded">
        <form @submit.prevent="submit" class="w-full max-w-lg px-6 py-12">
          <!-- ناو -->
          <div class="md:flex md:items-center mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">
                ناوی بەکارهێنەر
              </label>
            </div>
            <div class="md:w-2/3">
              <input
                v-model="form.name"
                type="text"
                class="bg-gray-200 border-2 rounded w-full py-2 px-4 text-gray-700 leading-tight
                       focus:outline-none focus:bg-white focus:border-blue-500"
              />
              <div v-if="form.errors.name" class="text-red-500 text-xs italic">
                {{ form.errors.name }}
              </div>
            </div>
          </div>

          <!-- ئیمەیڵ -->
          <div class="md:flex md:items-center mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">
                ئیمەیڵ
              </label>
            </div>
            <div class="md:w-2/3">
              <input
                v-model="form.email"
                type="email"
                class="bg-gray-200 border-2 rounded w-full py-2 px-4 text-gray-700 leading-tight
                       focus:outline-none focus:bg-white focus:border-blue-500"
              />
              <div v-if="form.errors.email" class="text-red-500 text-xs italic">
                {{ form.errors.email }}
              </div>
            </div>
          </div>
          <div class="md:flex md:items-center mb-6">
        <div class="md:w-1/3">
          <label class="block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">
            تێپەڕەوشە ( ئەگەر دەتەوێت گۆڕانکاری بکەیت)
          </label>
        </div>
        <div class="md:w-2/3">
          <input
            v-model="form.password"
            type="password"
            placeholder="تێپەڕەوشەی نوێ"
            class="bg-gray-200 border-2 rounded w-full py-2 px-4 text-gray-700 leading-tight
                  focus:outline-none focus:bg-white focus:border-blue-500"
          />
          <div v-if="form.errors.password" class="text-red-500 text-xs italic">
            {{ form.errors.password }}
          </div>
        </div>
      </div>


          <!-- ڕۆڵەکان -->
          <div class="md:flex mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">
                ڕۆڵەکان
              </label>
            </div>
            <div class="md:w-2/3 block text-gray-600 font-bold">
              <div v-for="role in props.roles" :key="role.id" class="flex items-center mb-1">
                <label>
                  <input
                    type="checkbox"
                    :value="role.name"
                    v-model="form.selectedroles"
                    class="ml-2 leading-tight"
                  />
                  <span class="text-sm">{{ role.name }}</span>
                </label>
              </div>
            </div>
          </div>

          <!-- بەشەکان -->
          <div class="md:flex mb-6 text-sm md:text-base">
            <div class="md:w-1/3">
              <label class="block text-gray-500 font-bold md:text-right mb-1 md:mb-0 pr-4">
                بەشەکان
              </label>
            </div>
            <div class="md:w-2/3 block text-gray-600 font-bold relative">
              <select multiple v-model="form.selected_departments" class="block appearance-none w-full bg-gray-200 border border-gray-200 text-gray-700 py-3 px-4 pr-8 rounded focus:outline-none focus:bg-white focus:border-gray-900" style="height: 120px;">
                <option value="all">-- هەموو بەشەکان --</option>
                <option v-for="dept in $page.props.departments" :key="dept.id" :value="dept.id">{{ dept.name }}</option>
              </select>
              <p class="text-xs text-gray-500 mt-2">بۆ دیاریکردنی زیاتر لە یەک بەش، CTRL دابگرە.</p>
            </div>
          </div>

          <!-- دوگمە -->
          <div class="md:flex md:items-center">
            <div class="md:w-1/3"></div>
            <div class="md:w-2/3">
              <button
                type="submit"
                class="shadow bg-blue-500 hover:bg-blue-400 focus:shadow-outline focus:outline-none
                       text-white font-bold py-2 px-4 rounded"
              >
                نوێکردنەوە
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </Layout>
</template>
