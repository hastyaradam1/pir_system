<script setup>
import { ref, onMounted, computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Link, usePage } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import { route } from 'ziggy-js'

// Props from backend
const props = defineProps({
  permission: Object,
  student: Object,
  class: Object,
  subjects: Array,
})

// Flash messages
const page = usePage()
onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

// useForm
const form = useForm({
  student_id: props.student.id,
  start_date: props.permission.start_date,
  end_date: props.permission.end_date,
  subject_id: props.permission.subject_id || '',
  lesson_numbers: [...props.permission.lesson_numbers],
  reason: props.permission.reason,
})

// Lesson validation
const lessonError = ref(false)
function toggleLesson(lesson) {
  const index = form.lesson_numbers.indexOf(lesson)
  if (index > -1) {
    form.lesson_numbers.splice(index, 1)
  } else {
    form.lesson_numbers.push(lesson)
  }
  validateLessons()
}

function validateLessons() {
  const lessons = form.lesson_numbers.slice().sort((a, b) => a - b)
  if (
    lessons.length > 2 ||
    (lessons.length > 1 && lessons[lessons.length - 1] - lessons[0] !== lessons.length - 1)
  ) {
    lessonError.value = true
    return false
  }
  lessonError.value = false
  return true
}

// Submit form
function submitForm() {
  if (!validateLessons()) return
  form.put(route('admin.present.update', props.permission.id))
}
</script>

<template>
  <Layout>
    <div class="container mx-auto py-2" dir="rtl">
           <div class="flex items-center justify-between my-4">
        <h2 class="text-gray-700 text-base md:text-2xl font-bold">گۆڕینی مۆڵەت</h2>
        <Link :href="route('admin.present.index')" class="bg-gray-800 text-white text-sm py-2 px-4 rounded">
        ↩️
        </Link>
      </div>

      <!-- Validation Errors -->
      <div v-if="Object.keys(form.errors).length" class="flex justify-center">
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded text-center w-full max-w-lg">
          <ul>
            <li v-for="(err, key) in form.errors" :key="key">{{ err[0] }}</li>
          </ul>
        </div>
      </div>

      <form @submit.prevent="submitForm" class="bg-white p-6 shadow-md rounded-lg space-y-4">
        <!-- Student, Department, Class and Dates -->
        <div class="flex flex-wrap gap-2 md:gap-4 text-sm md:text-base">
          <div class="w-full md:flex-1 ml-2 mb-2">
            <label class="block text-gray-700 font-semibold mb-2">خوێندکار</label>
            <div class="space-y-1">
              <input type="text" :value="props.student.name" class="w-full p-2 border rounded-md bg-gray-50 font-medium" readonly>
              <div class="flex flex-wrap gap-2 text-xs">
                <span v-if="props.student.department?.name" class="bg-blue-100 text-blue-800 px-2 py-0.5 rounded font-medium">
                  بەش: {{ props.student.department.name }}
                </span>
                <span v-if="props.class?.class_name" class="bg-gray-100 text-gray-800 px-2 py-0.5 rounded font-medium">
                  قۆناغ: {{ props.class.class_name }}
                </span>
              </div>
            </div>
            <input type="hidden" v-model="form.student_id">
          </div>

          <div class="w-full md:flex-1 ml-2 mb-2">
            <label class="block text-gray-700 font-semibold mb-2">دەسپێکی بەروار</label>
            <input type="date" v-model="form.start_date" class="w-full p-2 text-center border rounded-md">
          </div>

          <div class="w-full md:flex-1 ml-2 mb-2">
            <label class="block text-gray-700 font-semibold mb-2">کۆتای بەروار (کاتی پێویست)</label>
            <input type="date" v-model="form.end_date" class="w-full p-2 border text-center rounded-md">
          </div>
        </div>

        <!-- Subject and Lessons -->
        <div class="flex flex-wrap gap-2 md:gap-4 text-sm md:text-base">
          <div class="w-full  md:flex-1 ml-2">
            <label class="block text-gray-700 font-semibold mb-2">بابەت (کاتی پێویست)</label>
            <select v-model="form.subject_id" class="w-full p-2 border rounded-md">
              <option value="">هەموو بابەتەکان</option>
              <option v-for="sub in subjects" :key="sub.id" :value="sub.id">{{ sub.name }}</option>
            </select>
            <p v-if="form.errors.subject_id" class="text-red-500 text-xs md:text-sm font-semibold mt-1">
              {{ form.errors.subject_id }}
            </p>
          </div>

          <div class="w-full md:flex-1  ml-2 mt-4 md:mt-0 text-sm md:text-base">
            <label class="block text-gray-800 font-semibold mb-2">هەڵبژاردنی وانە</label>
            <div class="flex flex-wrap gap-1">
              <label v-for="i in 6" :key="i" class="flex items-center space-x-2 bg-gray-100 p-2 rounded-lg">
                <span class="text-gray-700 text-sm">وانەی {{ i }}</span>
                <input type="checkbox" :value="i" @change="toggleLesson(i)" :checked="form.lesson_numbers.includes(i)"
                  class="w-4 mr-2 h-4 rounded border-gray-300 focus:ring-blue-500">
              </label>
            </div>
            <p v-if="lessonError" class="text-red-500 text-xs md:text-sm font-semibold mt-2">
              تەنها دەتوانیت وانەکانی یەک لە دوای یەک ھەلبژێریت، زۆرترینیان دوو وانە.
            </p>
          </div>
        </div>

        <!-- Reason -->
        <div class="mb-4 text-sm md:text-base">
          <label class="block text-gray-700 font-semibold mb-2">هۆکار (کاتی پێویست)</label>
          <textarea v-model="form.reason" class="w-full p-2 border rounded-md" rows="3"></textarea>
        </div>

        <!-- Buttons -->
        <div class="flex gap-2 flex-wrap text-sm md:text-base justify-center">
          <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition">
            نوێکردنەوە
          </button>
        </div>
      </form>
    </div>
  </Layout>
</template>
