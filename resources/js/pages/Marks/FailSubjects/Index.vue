<script setup>
import { onMounted, ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const props = defineProps({
  marks: Object,
  grades: Array,
  years: Array,
  filter: Object,
  pagination: String,
})

const page = usePage()
onMounted(() => {
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success)
  }
  if (page.props.flash?.error) {
    toast.error(page.props.flash.error)
  }
})

const filters = ref({
  search: props.filter?.search || '',
  class_id: props.filter?.class_id || '',
  education_year: props.filter?.education_year || '',
})

const resetFilters = () => {
  filters.value = {
    search: '',
    class_id: '',
    education_year: '',
  }
  Inertia.get(route('admin.fail_subjects.index'))
}

const applyFilters = () => {
  Inertia.get(route('admin.fail_subjects.index'), filters.value, { preserveState: true })
}
</script>

<template>
  <Layout>
    <div class="container mx-auto px-2 md:px-4 py-4" dir="rtl">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-2">
        <h2 class="text-lg sm:text-xl md:text-2xl font-bold">بابەتە کەوتووەکان (عبور)</h2>
        <div class="flex flex-wrap gap-2">
          <Link :href="route('admin.fail_subjects.assign')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-2 rounded text-sm font-semibold transition">
            ➕ زیادکردنی بابەتی کەوتوو
          </Link>
          <Link :href="route('admin.fail_subjects.add_marks')" class="bg-green-600 hover:bg-green-700 text-white px-3 py-2 rounded text-sm font-semibold transition">
            📝 تۆمارکردنی نمرەی کەوتووەکان
          </Link>
     
        </div>
      </div>

      <!-- Filters -->
      <div class="mb-4 bg-white p-3 rounded shadow">
        <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2">
          <input v-model="filters.search" type="text" placeholder="گەڕان بۆ خوێندکار..."
            class="border rounded px-2 py-1 sm:px-3 sm:py-2 text-sm" />

          <select v-model="filters.class_id" class="border rounded px-2 py-1 sm:px-3 sm:py-2 text-sm">
            <option value="">هەموو قۆناغەکان</option>
            <option v-for="grade in grades" :key="grade.id" :value="grade.id">
              {{ grade.class_name }}
            </option>
          </select>

          <select v-model="filters.education_year" class="border rounded px-2 py-1 sm:px-3 sm:py-2 text-sm">
            <option value="">هەموو ساڵەکان</option>
            <option v-for="year in years" :key="year.education_year" :value="year.education_year">
              {{ year.education_year }}
            </option>
          </select>

          <button type="submit" class="bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700 text-sm text-center">
            🔍 فلتەرکردن
          </button>
          <button type="button" @click="resetFilters" class="bg-gray-600 text-white px-3 py-2 rounded hover:bg-gray-700 text-sm text-center">
            🔄 ڕێکخستنەوە
          </button>
               <a :href="route('admin.fail_subjects.print', { class_id: filters.class_id, education_year: filters.education_year })" target="_blank" class="bg-green-600 text-center hover:bg-green-700 text-white px-3 py-2 rounded text-sm font-semibold transition">
            🖨️ چاپکردن
          </a>
        </form>
      </div>

      <!-- Table -->
      <div class="hidden md:block overflow-x-auto bg-white rounded shadow">
        <table class="w-full border-collapse border text-sm text-center">
          <thead class="bg-gray-700 text-white">
            <tr>
              <th class="border px-4 py-3">👤 خوێندکار</th>
              <th class="border px-4 py-3">📚 بابەت</th>
              <th class="border px-4 py-3">👨‍🏫 مامۆستا</th>
              <th class="border px-4 py-3">🏫 قۆناغ</th>
              <th class="border px-4 py-3">📅 ساڵ</th>
              <th class="border px-4 py-3">نمرەی کۆتایی ساڵ</th>
              <th class="border px-4 py-3">خولی دووەم</th>
              <th class="border px-4 py-3">نمرەی کۆتایی</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(mark, index) in marks.data" :key="mark.id" class="hover:bg-blue-50 transition-colors" :class="{ 'bg-gray-50': index % 2 === 0 }">
              <td class="border px-4 py-2 font-semibold">{{ mark.student?.name }}</td>
              <td class="border px-4 py-2">{{ mark.subject?.name }}</td>
              <td class="border px-4 py-2">{{ mark.teacher?.user?.name }}</td>
              <td class="border px-4 py-2">{{ mark.grade?.class_name }}</td>
              <td class="border px-4 py-2"><span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs">{{ mark.education_year }}</span></td>
              <td class="border px-4 py-2 text-gray-700">{{ mark.n_kotay_sal }}</td>
              <td class="border px-4 py-2 font-semibold text-orange-700">{{ mark.nmray_xwly_2 }}</td>
              <td class="border px-4 py-2 font-bold text-green-700">{{ mark.final_mark }}</td>
            </tr>
            <tr v-if="marks.data.length === 0">
              <td colspan="8" class="py-8 text-center text-gray-500 text-base">هیچ داتایەک نەدۆزرایەوە</td>
            </tr>
          </tbody>
        </table>
      </div>
      
      <!-- Mobile View -->
      <div class="md:hidden space-y-3">
        <div v-for="mark in marks.data" :key="mark.id" class="bg-white rounded shadow p-4">
          <div class="flex justify-between font-bold border-b pb-2 mb-2">
            <span>{{ mark.student?.name }}</span>
            <span class="text-blue-600">{{ mark.subject?.name }}</span>
          </div>
          <div class="text-sm space-y-1">
            <div>👨‍🏫 مامۆستا: {{ mark.teacher?.user?.name }}</div>
            <div>🏫 قۆناغ: {{ mark.grade?.class_name }}</div>
            <div>📅 ساڵ: <span class="bg-blue-100 text-blue-800 px-2 py-0.5 rounded text-xs">{{ mark.education_year }}</span></div>
            <div class="mt-2 bg-gray-50 p-2 rounded">
              <div class="flex justify-between"><span>کۆتایی ساڵ:</span> <span>{{ mark.n_kotay_sal }}</span></div>
              <div class="flex justify-between font-semibold text-orange-700"><span>خولی دووەم:</span> <span>{{ mark.nmray_xwly_2 }}</span></div>
              <div class="flex justify-between font-bold text-green-700 mt-1 border-t pt-1"><span>نمرەی کۆتایی:</span> <span>{{ mark.final_mark }}</span></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-4 text-sm" v-html="pagination"></div>
    </div>
  </Layout>
</template>
