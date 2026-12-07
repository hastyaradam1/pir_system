<script setup>
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps({
  subject: Object,
  attendances: Array,
  totalLessons: Number,
  totalDuration: Number,
})

// Helper function to format date
const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('en-CA'); // YYYY-MM-DD format
}

// Helper to safely parse JSON
const parseJsonArray = (jsonString) => {
  try {
    const parsed = JSON.parse(jsonString);
    return Array.isArray(parsed) ? parsed.join(', ') : jsonString;
  } catch (e) {
    return jsonString; // Return original string if parsing fails
  }
}
</script>

<template>
  <AppLayout>
    <div class="max-w-7xl mx-auto  sm:px-6 lg:px-8 py-8" dir="rtl">

      <!-- Page Header -->
      <div class="flex flex-row items-center justify-between mb-8 gap-4">
        <h1 class="text-xl sm:text-3xl font-bold text-slate-800">
          📘 ڕاپۆرتی ئامادەبوون: <span class="text-sky-600">{{ subject.name }}</span>
        </h1>
        <Link
          :href="route('student.subjects')"
          class="flex items-center justify-center bg-slate-600 hover:bg-slate-700 text-white px-4 py-2 rounded-lg transition-colors duration-300 font-semibold "
        >
          ↩️
        </Link>
      </div>

      <!-- Stat Cards -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-lg p-6 flex items-center gap-5 border-l-4 border-red-500">
          <div class="text-2xl">
            ❌
          </div>
          <div>
            <h4 class="text-slate-500 font-semibold">کۆی گشتی ئامادەنەبوون</h4>
            <p class="text-3xl font-bold text-slate-800">{{ totalLessons }} <span class="text-xl">وانە</span></p>
          </div>
        </div>
        <div class="bg-white rounded-xl shadow-lg p-6 flex items-center gap-5 border-l-4 border-yellow-500">
          <div class="text-3xl">
            ⏱️
          </div>
          <div>
            <h4 class="text-slate-500 font-semibold">کۆی ماوەی ئامادەنەبوون</h4>
            <p class="text-3xl font-bold text-slate-800">{{ totalDuration }} <span class="text-xl">خولەک</span></p>
          </div>
        </div>
      </div>

      <!-- Attendance Data -->
      <div>
        <!-- Mobile Card View -->
        <div class="md:hidden space-y-4">
          <div v-if="attendances.length > 0">
            <div 
              v-for="(attendance) in attendances" 
              :key="attendance.id" 
              class="bg-white rounded-lg shadow-md overflow-hidden border-r-4"
              :class="attendance.status === 'absent' ? 'border-red-500' : 'border-green-500'"
            >
              <div class="p-4">
                <div class="flex justify-between items-center mb-4">
                  <div class="font-bold text-slate-800 text-lg">{{ formatDate(attendance.date) }}</div>
                  <span
                    v-if="attendance.status === 'absent'"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold text-red-800 bg-gradient-to-r from-red-100 to-red-200"
                  >
                    ❌ نەهاتوو
                  </span>
                  <span v-else class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold text-green-800 bg-gradient-to-r from-green-100 to-green-200">
                    ✅ ئامادە
                  </span>
                </div>
                <div class="border-t border-slate-200 pt-3 text-sm text-slate-600 space-y-2">
                  <div class="flex justify-between">
                    <span class="font-semibold text-slate-500">ژمارەی وانەکە:</span>
                    <span class="font-medium text-slate-800">وانەی ( {{ parseJsonArray(attendance.lesson_numbers) }} )</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-semibold text-slate-500">ماوەی وانە:</span>
                    <span class="font-medium text-slate-800">{{ attendance.lesson_duration }} خولەک</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="font-semibold text-slate-500">مامۆستا:</span>
                    <span class="font-medium text-slate-800">{{ attendance.teacher?.user?.name ?? '-' }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
           <!-- Mobile Empty State -->
          <div v-else class="text-center py-16 px-6 bg-white rounded-xl shadow-lg">
              <div class="text-4xl text-slate-400">📂</div>
              <h3 class="mt-2 text-lg font-semibold text-slate-800">هیچ تۆمارێک نیە</h3>
              <p class="mt-1 text-sm text-slate-500">هیچ تۆمارێکی ئامادەنەبوونت نیە بۆ ئەم بابەتە.</p>
          </div>
        </div>

        <!-- Desktop Table View -->
        <div class="overflow-x-auto hidden md:block bg-white rounded-xl shadow-lg">
            <table class="min-w-full text-sm text-right text-slate-700">
                <thead class="bg-slate-100">
                    <tr class="text-slate-600 font-semibold">
                        <th class="px-6 py-4">#</th>
                        <th class="px-6 py-4">ڕێکەوت</th>
                        <th class="px-6 py-4">باری ئامادەبوون</th>
                        <th class="px-6 py-4">ژمارەی وانەکە</th>
                        <th class="px-6 py-4">ماوەی وانە</th>
                        <th class="px-6 py-4">مامۆستا</th>
                    </tr>
                </thead>
                <tbody v-if="attendances.length > 0">
                    <tr v-for="(attendance, index) in attendances" :key="attendance.id" class="border-t border-slate-200 hover:bg-slate-50">
                        <td class="px-6 py-4 font-medium text-slate-500">{{ index + 1 }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ formatDate(attendance.date) }}</td>
                        <td class="px-6 py-4">
                            <span v-if="attendance.status === 'absent'" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                ❌ نەهاتوو
                            </span>
                            <span v-else class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                ✅ ئامادە
                            </span>
                        </td>
                        <td class="px-6 py-4">وانەی ( {{ parseJsonArray(attendance.lesson_numbers) }} )</td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ attendance.lesson_duration }} خولەک</td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ attendance.teacher?.user?.name ?? '-' }}</td>
                    </tr>
                </tbody>
                <!-- Desktop Empty State -->
                <tbody v-else>
                    <tr>
                        <td colspan="6">
                            <div class="text-center py-16 px-6">
                                <div class="text-4xl text-slate-400">📂</div>
                                <h3 class="mt-2 text-lg font-semibold text-slate-800">هیچ تۆمارێک نیە</h3>
                                <p class="mt-1 text-sm text-slate-500">هیچ تۆمارێکی ئامادەنەبوونت نیە بۆ ئەم بابەتە.</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
