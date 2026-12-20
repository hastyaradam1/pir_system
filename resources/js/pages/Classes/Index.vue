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
  classes: Object,
})

const classes = computed(() => props.classes.data || [])
</script>

<template>
  <Layout>
    <div class="p-2 sm:p-4" dir="rtl">
      <!-- Header -->
      <div class="flex justify-between items-center mb-3 sm:mb-6">
        <h2 class="text-gray-700 uppercase text-lg sm:text-xl md:text-2xl font-bold">قۆناغەکان</h2>
        <Link 
          :href="route('classes.create')"  
          class="bg-green-600 text-white text-xs sm:text-sm md:text-base uppercase py-1.5 sm:py-2 px-3 sm:px-4 flex items-center rounded"
        >
          ✚
        </Link>
      </div>

      <!-- Desktop Table -->
      <div class="hidden md:block bg-white rounded-lg shadow-md overflow-hidden border">
        <table class="w-full border-collapse">
          <thead class="bg-gray-600 text-white text-sm font-semibold">
            <tr>
              <th class="px-4 py-3 w-1/12">#</th>
              <th class="px-4 py-3 w-1/12">ڕێژەی تێکڕا٪</th>
              <th class="px-4 py-3 w-2/12">ناو</th>
              <th class="px-4 py-3 w-1/12">خوێندکاران</th>
              <th class="px-4 py-3 w-4/12">کۆدی بابەت</th>
              <th class="px-4 py-3 w-2/12">کردارەکان</th>
            </tr>
          </thead>
          <tbody class="text-gray-700 text-sm">
            <tr v-for="cls in classes" :key="cls.id" class="border-t hover:bg-gray-100">
              <td class="px-4 py-3 text-center">{{ cls.id }}</td>
              <td class="px-4 py-3 font-semibold text-center">%{{ cls.class_numeric }}</td>
              <td class="px-4 py-3 text-center">{{ cls.class_name }}</td>
              <td class="px-4 py-3 text-center">
                <span class="bg-gray-200 px-2 py-1 text-sm rounded-full">{{ cls.students_count }}</span>
              </td>
              <td class="px-4 py-3 text-center">
                <span v-for="subject in cls.subjects" :key="subject.id" class="bg-gray-200 px-2 py-1 text-sm rounded-full ml-1">
                  {{ subject.subject_code }}
                </span>
              </td>
              <td class="px-4 py-3 text-right flex justify-center space-x-2">
                <Link 
                  v-if="cls.id !== 10" 
                  :href="route('class.assign.subject', cls.id)" 
                  class="bg-blue-600 text-white px-3 py-1.5 rounded hover:bg-blue-700 transition"
                >
                  📚
                </Link>
                <Link 
                  :href="route('classes.edit', cls.id)" 
                  class="bg-green-600 text-white px-3 py-1.5 rounded hover:bg-green-700 transition"
                >
                  ✏️
                </Link>
                <Link 
                  :href="route('classes.students.sort', cls.id)" 
                  class="bg-gray-600 text-white px-3 py-1.5 rounded hover:bg-gray-700 transition"
                >
                  📊
                </Link>
              </td>
            </tr>
            <tr v-if="classes.length === 0" class="border-t">
              <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                هیچ پۆلێک بەردەست نییە.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards - RESPONSIVE SMALL SIZE -->
      <div class="md:hidden space-y-2 sm:space-y-3">
        <div 
          v-for="cls in classes" 
          :key="cls.id" 
          class="bg-white p-2 sm:p-3 shadow-md rounded-lg border"
        >
          <!-- Header -->
          <div class="flex justify-between items-center mb-2">
            <h3 class="text-sm sm:text-base font-semibold text-gray-700">
              {{ cls.class_name }}
            </h3>
            <span class="bg-gray-200 px-2 py-0.5 text-xs sm:text-sm rounded-full">
              {{ cls.students_count }} خوێندکار
            </span>
          </div>

          <!-- Percentage -->
          <div class="mb-2">
            <span class="text-xs sm:text-sm text-gray-600">
              <span class="font-semibold">ڕێژە:</span> 
              <span class="bg-blue-100 text-blue-700 px-2 py-0.5 rounded">%{{ cls.class_numeric }}</span>
            </span>
          </div>

          <!-- Subject Codes -->
          <div class="mb-2">
            <p class="text-xs sm:text-sm text-gray-600">
              <span class="font-semibold">کۆدی بابەت:</span>
            </p>
            <div class="flex flex-wrap gap-1 mt-1">
              <span 
                v-for="subject in cls.subjects" 
                :key="subject.id" 
                class="bg-gray-200 px-2 py-0.5 text-xs rounded-full"
              >
                {{ subject.subject_code }}
              </span>
            </div>
          </div>

          <!-- Actions -->
          <div class="flex gap-2 justify-end mt-3">
            <Link 
              v-if="cls.id !== 10"
              :href="route('class.assign.subject', cls.id)" 
              class="bg-blue-600 text-white px-2 sm:px-3 py-1 text-xs sm:text-sm rounded hover:bg-blue-700 transition"
            >
              📚 بابەت
            </Link>
            <Link 
              :href="route('classes.edit', cls.id)" 
              class="bg-green-600 text-white px-2 sm:px-3 py-1 text-xs sm:text-sm rounded hover:bg-green-700 transition"
            >
              ✏️ دەستکاری
            </Link>
            <Link 
              v-if="cls.id !== 10" 
              :href="route('classes.students.sort', cls.id)" 
              class="bg-gray-600 text-white px-2 sm:px-3 py-1 text-xs sm:text-sm rounded hover:bg-gray-700 transition"
            >
              📊 ڕیزبەندی
            </Link>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>

