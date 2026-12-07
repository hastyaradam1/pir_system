<script setup>
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Link } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'


const props = defineProps({
  attendance: Object
})

// Reactive form
const form = useForm({
  date: props.attendance.date || '',
  status: props.attendance.status || 'present',
})

// Groups (read-only display)
const groups = ref(
  Array.isArray(JSON.parse(props.attendance.group || '[]'))
    ? JSON.parse(props.attendance.group || '[]')
    : [props.attendance.group]
)

// Form submit handler
function submitForm() {
  form.put(route('admin.attendance.update', props.attendance.id), {
    onSuccess: () => {
      toast.success('نەهاتووەکە بەسەرکەوتووی نوێکرا')
    },
    onError: () => {
      toast.error('هەڵە ڕویدا! تکایە هەوڵ بدەوە')
    }
  })
}
</script>


<template>
    <Layout>
  <div class="w-full block mt-2 md:mt-4" dir="rtl">

    <div class="text-left px-3 mb-4">
      <Link :href="route('admin.attendance.index') "
        class="bg-gray-700 text-black text-xs md:text-base px-4 py-2 rounded shadow hover:bg-gray-600 transition">
        ↩️
      </Link>
    </div>

    <h2 class="text-gray-700 text-lg md:text-2xl mt-4 uppercase font-bold mx-4 text-center">
      گۆڕینی تۆماری نەهاتوو
    </h2>

    <div class="mt-4 bg-white shadow rounded-lg p-6" dir="rtl">
     <form @submit.prevent="submitForm">

        <div class="flex flex-wrap gap-4">
          <div class="w-full md:w-1/3 lg:w-1/4 text-sm md:text-base p-1">
            <label class="block text-gray-700">خوێندکار:</label>
            <input type="text" :value="props.attendance.student?.name || 'نەزانراو'" readonly
              class="px-4 py-2 border rounded w-full bg-gray-100">
          </div>

          <div class="w-full md:w-1/3 lg:w-1/4 text-sm md:text-base p-1">
            <label class="block text-gray-700">مامۆستا:</label>
            <input type="text" :value="props.attendance.teacher?.user?.name || 'نەزانراو'" readonly
              class="px-4 py-2 border rounded w-full bg-gray-100">
          </div>

          <div class="w-full md:w-1/3 lg:w-1/4 text-sm md:text-base p-1">
            <label class="block text-gray-700">پۆل:</label>
            <input type="text" :value="props.attendance.class?.class_name || 'نەزانراو'" readonly
              class="px-4 py-2 border rounded w-full bg-gray-100">
          </div>

          <div class="w-full md:w-1/3 lg:w-1/4 text-sm md:text-base p-1">
            <label class="block text-gray-700">بابەت:</label>
            <input type="text" :value="props.attendance.subject?.name || 'نەزانراو'" readonly
              class="px-4 py-2 border rounded w-full bg-gray-100">
          </div>

          <div class="w-full md:w-1/2 lg:w-1/3 text-sm md:text-base p-1">
            <label class="block text-gray-700">گرووپ:</label>
            <input type="text" :value="groups.join(', ') || 'نەزانراو'" readonly
              class="px-4 py-2 border rounded w-full bg-gray-100">
          </div>
        </div>

        <div class="flex flex-wrap gap-4 mt-4">
          <div class="w-full mt-2 p-1 md:w-1/4">
            <label class="block text-gray-700">بەروار:</label>
            <input type="date" v-model="form.date" class="px-4 py-2 text-center border rounded w-full" required>
          </div>

          <div class="w-full mt-2 p-1 md:w-1/4">
            <label class="block text-gray-700">دۆخی ئامادەبوون:</label>
            <select v-model="form.status"  class="px-4 py-2 border rounded w-full" required>
              <option value="present">ئامادەبوو</option>
              <option value="absent">نەهاتوو</option>
            </select>
          </div>
        </div>

        <div class="mt-6 text-center">
          <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded shadow hover:bg-blue-700 transition">
            نوێکردنەوەی نەهاتووەکە
          </button>
        </div>

      </form>
    </div>
  </div>
  </Layout>
</template>
