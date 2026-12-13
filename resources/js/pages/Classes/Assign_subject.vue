<script setup>
import { ref, computed, onMounted } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage()

// Show flash messages
onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

// Props
const props = defineProps({
  subjects: Object,
  assigned: Object,
  classid: Number
})

// Reactive group selection
const selectedGroup = ref('A')

// Collect selected subjects
const selectedSubjects = ref([])

// Pre-check already assigned subjects
onMounted(() => {
  if (props.assigned.subjects) {
    selectedSubjects.value = props.assigned.subjects.map(s => s.id)
  }
})

// Handle form submission
function submitSubjects() {
  Inertia.post(route('store.class.assign.subject', props.classid), {
    selectedsubjects: selectedSubjects.value
  })
}
</script>

<template>
  <Layout>
    <div class="p-4" dir="rtl">

      <!-- Header -->
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-gray-700 uppercase text-lg font-bold">پێدانی بابەتەکان بە قۆناغەکان</h2>
        <Link :href="route('classes.index')" class="bg-gray-700 text-white text-base uppercase py-2 px-4 flex items-center rounded hover:bg-gray-800">
            ↩️ 
        </Link>
      </div>

      <!-- Form -->
      <form @submit.prevent="submitSubjects" class="bg-white p-6 rounded shadow-md space-y-6">
        <div v-for="(groupedSubjects, code) in props.subjects" :key="code" class="p-4 bg-gray-50 rounded shadow">
          <h3 class="font-bold text-gray-800 mb-2">کۆد: {{ code }}</h3>
          <div class="flex flex-wrap gap-4">
            <label v-for="subject in groupedSubjects" :key="subject.id" class="flex items-center bg-gray-100 p-2 rounded shadow">
              <input type="checkbox" class="ml-2" :value="subject.id" v-model="selectedSubjects">
              <span class="text-sm">{{ subject.name }}</span>
            </label>
          </div>
        </div>

        <div class="text-center mt-6">
          <button type="submit" class="bg-blue-500 text-white px-6 py-2 rounded hover:bg-blue-600">پێدانی بابەتەکان</button>
        </div>
      </form>

      <!-- Students Table -->
      <div class="mt-12">
        <h2 class="text-gray-700 uppercase text-lg font-bold mb-2">خوێندکار</h2>
        <div class="flex bg-gray-600 text-white font-semibold">
          <div class="w-1/3 py-2 px-4 text-right">ناو</div>
          <div class="w-1/3 py-2 px-4 text-left">قۆناغ</div>
          <div class="w-1/3 py-2 px-4 text-left">گروپ</div>
        </div>
        <div v-for="student in props.assigned.students" :key="student.id" class="flex border-b border-gray-200">
          <div class="w-1/3 py-2 px-4 text-right text-gray-700">{{ student.name }}</div>
          <div class="w-1/3 py-2 px-4 text-left text-gray-700">{{ student.class?.class_name ?? '-' }}</div>
          <div class="w-1/3 py-2 px-4 text-left text-gray-700">{{ student.group }}</div>
        </div>
      </div>

    </div>
  </Layout>
</template>
