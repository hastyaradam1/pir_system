<script setup>
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'

const props = defineProps({
  currentYear: String,
  educationYears: Array,
  classes: Array,
})

const selectedYear = ref(props.currentYear)
const selectedClass = ref('')

const canNavigate = computed(() => selectedYear.value && selectedClass.value)

const navigateTo = (route) => {
  if (!canNavigate.value) {
    alert('تکایە ساڵ و قۆناغ هەڵبژێرە')
    return
  }
  
  router.get(route, {
    education_year: selectedYear.value,
    class_id: selectedClass.value,
  })
}
</script>

<template>
  <Layout>
<div class="flex justify-end px-2">
   <Link :href="route('admin.marks.subjects_marks')"
          class="bg-gray-600 hover:bg-gray-700 text-white px-2 py-2 rounded text-md">
        ↩️
        </Link>
</div>
    <div class="max-w-6xl mx-auto p-4" dir="rtl">
      <!-- Header -->
      <div class=" bg-blue-800 rounded-lg shadow-lg p-6 mb-6 text-white">
        <h1 class="text-2xl md:text-3xl font-bold mb-2">📊 بۆردی ئەنجامەکان</h1>
      </div>

      <!-- Filters -->
      <div class="bg-white rounded-lg shadow-md p-4 mb-4">
        <h2 class="text-lg font-semibold mb-4 text-gray-700">🔍 هەڵبژاردنی ساڵ و قۆناغ</h2>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <!-- Education Year -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">ساڵی خوێندن</label>
            <select 
              v-model="selectedYear"
              class="w-full border-2 border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500"
            >
              <option v-for="year in educationYears" :key="year" :value="year">
                {{ year }}
              </option>
            </select>
          </div>

          <!-- Class -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">قۆناغ</label>
            <select 
              v-model="selectedClass"
              class="w-full border-2 border-gray-300 rounded-lg px-4 py-2 focus:outline-none focus:border-blue-500"
            >
              <option value="">-- هەڵبژاردنی قۆناغ --</option>
              <option v-for="cls in classes" :key="cls.id" :value="cls.id">
                {{ cls.class_name }}
              </option>
            </select>
          </div>
        </div>
      </div>

      <!-- Options Grid -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
        <!-- First Trial View -->
        <button
          @click="navigateTo(route('bord.first.trial'))"
          :disabled="!canNavigate"
          class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-all duration-300 border-2 hover:border-green-500 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <div class="flex items-center justify-center mb-4">
            <div class="bg-green-100 rounded-full p-4">
              <svg class="w-12 h-12 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
              </svg>
            </div>
          </div>
          <h3 class="text-xl font-bold text-gray-800 mb-2">بۆردی خوولی یەکەم</h3>
          <p class="text-gray-600 text-sm">بینینی ئەنجامی خوولی یەکەم</p>
        </button>

        <!-- First Trial Edit -->
        <button
          @click="navigateTo(route('bord.first.trial.edit'))"
          :disabled="!canNavigate"
          class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-all duration-300 border-2 hover:border-blue-500 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <div class="flex items-center justify-center mb-4">
            <div class="bg-blue-100 rounded-full p-4">
              <svg class="w-12 h-12 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
              </svg>
            </div>
          </div>
          <h3 class="text-xl font-bold text-gray-800 mb-2">دەستکاری بۆردی خوولی یەکەم</h3>
          <p class="text-gray-600 text-sm">دەستکاریکردنی  نمرەکانی خوولی یەکەم</p>
        </button>

        <!-- Second Trial View -->
        <button
          @click="navigateTo(route('bord.second.trial'))"
          :disabled="!canNavigate"
          class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-all duration-300 border-2 hover:border-purple-500 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <div class="flex items-center justify-center mb-4">
            <div class="bg-purple-100 rounded-full p-4">
              <svg class="w-12 h-12 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
              </svg>
            </div>
          </div>
          <h3 class="text-xl font-bold text-gray-800 mb-2">بۆردی خوولی دووەم</h3>
          <p class="text-gray-600 text-sm">بینینی ئەنجامی خوولی دووەم</p>
        </button>

        <!-- Second Trial Edit -->
        <button
          @click="navigateTo(route('bord.second.trial.edit'))"
          :disabled="!canNavigate"
          class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-all duration-300 border-2 hover:border-orange-500 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <div class="flex items-center justify-center mb-4">
            <div class="bg-orange-100 rounded-full p-4">
              <svg class="w-12 h-12 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
              </svg>
            </div>
          </div>
          <h3 class="text-xl font-bold text-gray-800 mb-2">دەستکاری بۆردی خوولی دووەم</h3>
          <p class="text-gray-600 text-sm">دەستکاریکردنی نمرەکانی خوولی دووەم</p>
        </button>

        <!-- Mark Work -->
        <button
          @click="navigateTo(route('bord.mark.work'))"
          :disabled="!canNavigate"
          class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-all duration-300 border-2 hover:border-teal-500 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <div class="flex items-center justify-center mb-4">
            <div class="bg-teal-100 rounded-full p-4">
              <svg class="w-12 h-12 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-9v14m-7 0h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
              </svg>
            </div>
          </div>
          <h3 class="text-xl font-bold text-gray-800 mb-2">چێکردنی نمرەکان</h3>
          <p class="text-gray-600 text-sm">وەرزی ١، وەرزی ٢، کۆی وەرز، سەری ساڵ، کۆتایی+بڕیار</p>
        </button>
        <!-- Report -->
        <button
          @click="navigateTo(route('bord.report'))"
          :disabled="!canNavigate"
          class="bg-white rounded-lg shadow-lg p-6 hover:shadow-xl transition-all duration-300 border-2 hover:border-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed"
        >
          <div class="flex items-center justify-center mb-4">
            <div class="bg-indigo-100 rounded-full p-4">
              <svg class="w-12 h-12 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
              </svg>
            </div>
          </div>
          <h3 class="text-xl font-bold text-gray-800 mb-2">ڕاپۆرتی بۆرد</h3>
          <p class="text-gray-600 text-sm">ڕێژەی دەرچوون و کەوتن و زانیاری گشتی</p>
        </button>
      </div>
    </div>
  </Layout>
</template>
