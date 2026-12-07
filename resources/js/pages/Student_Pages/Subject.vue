<script setup>
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps({
  totalRecords: Number,
  totalDuration: Number,
  absentByDay: Number,
  color_message: String,
  warning_message: String,
  subjects: Array
})
</script>

<template>
  <AppLayout>
    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8" dir="rtl">

      <!-- Page Header: Always in one row -->
      <div class="flex flex-row items-center justify-between mb-8 gap-4">
        <!-- Title: Smaller on mobile, larger on desktop -->
        <h1 class="text-lg sm:text-2xl md:text-3xl font-bold text-gray-800">
          📖 بابەتەکان 
        </h1>
        <Link
          :href="route('home')"
          class="flex items-center gap-2 bg-slate-600 hover:bg-slate-700 text-white px-4 py-2 rounded-lg transition-colors duration-300 font-semibold text-sm"
        >
          ↩️
        </Link>
      </div>

      <!-- Stat Cards with Emojis -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">

        <div class="bg-white rounded-xl shadow-lg   p-1 flex flex-col items-center justify-center text-center transition-all duration-300 hover:scale-105 hover:shadow-2xl border-t-4 border-green-500">
          <div class="text-2xl mb-2">📅</div>
          <h4 class="text-sm font-semibold text-gray-600 mb-1">کۆی گشتی ئامادەنەبوون</h4>
          <p class="text-3xl font-bold text-gray-800">{{ totalRecords }}</p>
        </div>

        <div class="bg-white rounded-xl shadow-lg   p-1 flex flex-col items-center justify-center text-center transition-all duration-300 hover:scale-105 hover:shadow-2xl border-t-4 border-yellow-500">
          <div class="text-3xl mb-2">⏱️</div>
          <h4 class="text-sm font-semibold text-gray-600 mb-1">ماوەی وانەکان</h4>
          <p class="text-3xl font-bold text-gray-800">{{ totalDuration }} <span class="text-lg">خولەک</span></p>
        </div>

        <div class="bg-white rounded-xl shadow-lg   p-1 flex flex-col items-center justify-center text-center transition-all duration-300 hover:scale-105 hover:shadow-2xl border-t-4 border-red-500">
          <div class="text-2xl mb-2">📉</div>
          <h4 class="text-sm font-semibold text-gray-600 mb-1">کۆی نەهاتن بەڕۆژ</h4>
          <p class="text-3xl font-bold text-gray-800">{{ absentByDay.toFixed(2) }} <span class="text-lg">ڕۆژ</span></p>
        </div>

        <div
          class="rounded-xl shadow-lg p-1 flex flex-col items-center justify-center text-center transition-all duration-300 hover:scale-105 hover:shadow-2xl"
          :class="{
            'bg-green-100 text-green-800 border-t-4 border-green-500': color_message === 'green',
            'bg-yellow-100 text-yellow-800 border-t-4 border-yellow-500': color_message === 'yellow',
            'bg-red-100 text-red-800 border-t-4 border-red-500': color_message === 'red'
          }"
        >
          <div class="text-3xl mb-2">⚠️</div>
          <h4 class="text-sm font-semibold mb-1">-جۆری ئاگاداری-</h4>
          <p class="text-xs font-semibold leading-relaxed">{{ warning_message }}</p>
        </div>
      </div>

      <!-- Subjects Section -->
      <div>
        <h2 class="text-xl font-bold text-gray-700 mb-4 border-r-4 border-sky-500 pr-4">بابەتەکان</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 xl:grid-cols-5 gap-6">
          <template v-if="subjects.length > 0">
            <div
              v-for="subject in subjects"
              :key="subject.id"
              class="bg-white rounded-xl shadow-md p-5 flex flex-col text-center transition-all duration-300 hover:shadow-xl hover:-translate-y-1"
            >
              <h5 class="text-lg font-bold text-gray-800 mb-4 break-words flex-grow">
                📘 {{ subject.name }}
              </h5>
              <div class="mt-auto">
                <Link
                  :href="route('student.subject.attendance.report', subject.id)"
                  class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded-lg text-sm font-semibold transition-colors duration-300 mb-2 w-full"
                >
                  📅 ڕاپۆرتی ئامادەنەبوون
                </Link>
                <Link
                  :href="route('student.subject.quizzes', subject.id)"
                  class="inline-block bg-green-600 hover:bg-green-700 text-white px-3 py-2 rounded-lg text-sm font-semibold transition-colors duration-300 w-full"
                >
                  📝 کویزەکان
                </Link>
              </div>
            </div>
          </template>

          <div
            v-else
            class="sm:col-span-2 md:col-span-3 xl:col-span-6 text-center text-red-600 font-semibold py-12 px-4 rounded-lg border-2 border-dashed border-red-300 bg-red-50 text-base"
          >
            ⚠️ هیچ بابەتێک بۆ پۆلەکەت تۆمارنەکراوە
          </div>
        </div>
      </div>

    </div>
  </AppLayout>
</template>
