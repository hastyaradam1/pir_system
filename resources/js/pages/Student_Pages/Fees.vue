<script setup>
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps({
  student: Object,
  totalLoan: Number,
})

// Helper function to format currency
const formatCurrency = (amount) => {
  return new Intl.NumberFormat('en-US').format(amount);
}

// Helper function to format date
const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString('en-CA'); // YYYY-MM-DD format
}
</script>

<template>
  <AppLayout>
    <div class="max-w-7xl mx-auto px-1 sm:px-1 lg:px-8 pt-8" dir="rtl">

      <!-- Page Header -->
      <div class="flex flex-row items-center justify-between mb-2 md:mb-6 gap-4">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-800">
          📂 زانیاری خەرجی خوێندکار
        </h1>
        <Link :href="route('home')"
          class="flex items-center justify-center bg-slate-600 hover:bg-slate-700 text-white px-4 py-2 rounded-lg transition-colors duration-300 font-semibold ">
        ↩️
        </Link>
      </div>

      <!-- Combined Student Info & Loan Card -->
      <div class="bg-white rounded-xl shadow-lg p-6 mb-6 flex flex-col lg:flex-row gap-6 items-start">

        <!-- Student Profile Section (Main content) -->
        <div class="flex-grow w-full">
          <h2 class="text-xl font-bold text-slate-800 mb-2 border-b pb-3 flex items-center gap-3">
            <span>👨‍🎓</span>
            <span>زانیاری قوتابی</span>
          </h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5 text-md">
            <div class="flex items-center gap-3">
              <span class="text-slate-400">👨‍🎓</span>
              <span class="font-semibold text-slate-500">ناو:</span>
              <span class="text-slate-800">{{ student.name }}</span>
            </div>
            <div class="flex items-center gap-3">
              <span class="text-slate-400">🏫</span>
              <span class="font-semibold text-slate-500">پۆل:</span>
              <span class="text-slate-800">{{ student.class?.class_name ?? 'N/A' }}</span>
            </div>
            <div class="flex items-center gap-3">
              <span class="text-slate-400">⚧️</span>
              <span class="font-semibold text-slate-500">ڕەگەز:</span>
              <span class="text-slate-800">
                <span v-if="student.gender === 'male'">نێر</span>
                <span v-else-if="student.gender === 'female'">مێ</span>
                <span v-else>نەناسراو</span>
              </span>
            </div>
            <div class="flex items-center gap-3">
              <span class="text-slate-400">👥</span>
              <span class="font-semibold text-slate-500">گرووپ:</span>
              <span class="text-slate-800">{{ student.group ?? 'N/A' }}</span>
            </div>
          </div>
        </div>

        <!-- Vertical Divider for Desktop -->
        <div class="hidden lg:block w-px bg-slate-200 self-stretch"></div>

        <!-- Total Loan Section (Sidebar) -->
        <div
          class="w-full lg:w-auto lg:min-w-[220px] text-white  rounded-xl p-2 md:p-4 flex flex-col justify-center items-center text-center flex-shrink-0"
          :class="{
            'bg-blue-700': totalLoan > 0,
            'bg-green-600': totalLoan <= 0
          }">
          <template v-if="totalLoan > 0">
            <h3 class="font-bold mb-1 text-white">
              کۆی گشتی قەرز
            </h3>
            <div class="text-2xl font-bold">
              {{ formatCurrency(totalLoan) }}
            </div>
            <div class="text-md text-white">
              دینار
            </div>
          </template>
          <template v-else>
            <div class="text-2xl py-2 mb-1">✅</div>
            <h3 class="font-bold text-white">
              قەرزی لەسەر نیە
            </h3>
          </template>
        </div>
      </div>

      <!-- Fee Details Section -->
      <div class="bg-white rounded-xl shadow-lg p-1">
        <h3 class="text-xl font-bold text-slate-800  border-b py-3 flex items-center gap-3">
          <span>💰</span>
          <span>زانیاری پارەدانەکان</span>
        </h3>

        <div v-if="student.fees && student.fees.length">
          <!-- Mobile Timeline View -->
          <div class="md:hidden">
            <div v-for="fee in student.fees" :key="fee.id" class="mb-8 p-2 last:mb-0">
              <!-- Fee Card -->
              <div class="mb-4 p-4 bg-slate-100 rounded-xl border-t-1 border-t-black shadow-sm space-y-1">
                <div class="flex justify-between items-center text-sm">
                  <span class="font-semibold text-slate-600">پسووڵەی خوێندن:</span>
                  <span class="font-bold text-slate-700">قۆناغی {{ fee.school_year }}</span>
                </div>
                <div class="flex justify-between items-center text-sm">
                  <span class="font-semibold text-slate-600">ساڵی خوێندن:</span>
                  <span class="font-bold text-slate-700"> {{ fee.education_year }}</span>
                </div>
                <div class="text-sm font-semibold text-red-700 border-t border-slate-200 pt-2">
                  قەرزی خوێندن: {{ formatCurrency(fee.amount - fee.paid_amount) }} دینار
                </div>
              </div>

              <!-- Timeline Payments -->
              <ul v-if="fee.payments && fee.payments.length"
                class="relative border-b-2 border-slate-400    space-y-6">
                <li v-for="payment in fee.payments" :key="payment.id" class="relative">
                  <span
                    class="absolute -right-[15px] -top-[25px] flex items-center justify-center w-8 h-8 bg-sky-100 text-sky-600 rounded-full ring-4 ring-white">
                    💳
                  </span>

                  <!-- Payment Card -->
                  <div class="p-3 bg-white border rounded-lg shadow-md">
                    <time class="block text-sm font-medium text-slate-500">
                      🗓️ : {{ formatDate(payment.payment_date) }}
                    </time>
                  </div>
                  
                </li>
              </ul>

              <!-- Empty State -->
              <div v-else class="text-center border-b-2 border-b-black text-slate-500 text-sm bg-slate-50 py-4 rounded-lg">
                🚫 هیچ پارەیەک نەدراوە.
              </div>
            </div>
          </div>


          <!-- Desktop Table View -->
          <div class="overflow-x-auto hidden md:block">
            <table class="min-w-full text-sm text-right text-slate-700">
              <thead class="bg-slate-100">
                <tr class="text-slate-600 font-semibold">
                  <th class="px-6 py-4 text-center">📑 پسووڵەی خوێندن</th>
                  <th class="px-6 py-4 text-center">🗓️ ساڵی خوێندن</th>
                  <th class="px-6 py-4 text-center">💰 قەرزی ماوەی خوێندن </th>
                  <th class="px-6 py-4 text-right">🗓️ بەرواری پارەدانەکان</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="fee in student.fees" :key="fee.id" class="border-t border-slate-200 hover:bg-slate-50">
                  <td class="px-6 py-4 text-center font-semibold">قۆناغی {{ fee.school_year }}</td>
                  <td class="px-6 py-4 text-center font-semibold">{{ fee.education_year }}</td>
                  <td class="px-6 py-4 text-center font-bold text-red-600">{{ formatCurrency(fee.amount - fee.paid_amount)
                    }}
                    دینار</td>
                  <td class="px-6 py-4">
                    <ul v-if="fee.payments && fee.payments.length" class="space-y-2 max-h-40 overflow-y-auto">
                      <li v-for="payment in fee.payments" :key="payment.id"
                        class="flex items-center gap-3 text-slate-600">
                        <span>🗓️ {{ formatDate(payment.payment_date) }}</span>
                      </li>
                    </ul>
                    <span v-else class="text-slate-500">🚫 هیچ پارەیەک نەدراوە.</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div v-else class="text-center py-16 px-6">
          <div class="text-5xl text-slate-400">📂</div>
          <h3 class="mt-2 text-lg font-semibold text-slate-800">هیچ زانیارییەک نیە</h3>
          <p class="mt-1 text-sm text-slate-500">هیچ زانیارییەکی پارەدان بۆ ئەم قوتابیە تۆمار نەکراوە.</p>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
