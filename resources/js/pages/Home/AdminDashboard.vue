<script setup lang="ts">
import { computed, defineProps } from 'vue'
import Layout from '@/layouts/AppLayout.vue'
import { Link } from '@inertiajs/vue3'
import { Chart as ChartJS, ArcElement, Tooltip, Legend, BarElement, CategoryScale, LinearScale, Title } from 'chart.js'
import { Doughnut, Bar } from 'vue-chartjs'

ChartJS.register(ArcElement, Tooltip, Legend, BarElement, CategoryScale, LinearScale, Title)

interface Props {
  teachersCount: number
  studentsCount: number
  subjectsCount: number
  classesCount: number
  graduatedStudentsCount: number
  totalPayLoansGraduatedStudents: number
  totalStudyLoansGraduatedStudents: number
  studentsByGender: { gender: string; total: number }[]
  recentStudents: any[]
  classesWithStudentCount: any[]
  totalFees: number
  totalPaid: number
  year: number
  totalOutstanding: number
  userRole: string
  totalExpenses: number
  monthlyExpenses: number
  yearlyExpenses: number
  expensesByType: { id: number; name: string; total_amount: number }[]
  expensesByMonth: { month_name: string; total_amount: number }[]
  expensesByYear: { year: number; total_amount: number }[]
  recentExpenses: any[]
}

const props = defineProps<Props>()

// Students Gender Chart
const genderChartData = computed(() => ({
  labels: props.studentsByGender.map(item => item.gender === 'male' ? 'نێر' : 'مێ'),
  datasets: [
    {
      backgroundColor: ['#3b82f6', '#ec4899'],
      data: props.studentsByGender.map(item => item.total),
    },
  ],
}))


// Expenses Charts
const expensesByTypeChart = computed(() => ({
  labels: props.expensesByType.map(item => item.name),
  datasets: [{
    data: props.expensesByType.map(item => item.total_amount),
    backgroundColor: ['#3b82f6', '#ec4899', '#f59e0b', '#10b981', '#8b5cf6'],
  }]
}))

const expensesTrendChart = computed(() => ({
  labels: props.expensesByMonth.map(item => item.month_name),
  datasets: [{
    label: 'خەرجی',
    data: props.expensesByMonth.map(item => item.total_amount),
    backgroundColor: '#f87171',
    borderRadius: 6,
  }]
}))

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: 'bottom'
    }
  }
}

const formatCurrency = (amount: number) => new Intl.NumberFormat('en-US').format(amount)

const paidPercentage = computed(() => {
  if (props.totalFees === 0) return 0
  return Math.round((props.totalPaid / props.totalFees) * 100)
})

const canOpenBackups = computed(() => ['Admin', 'SuperAdmin'].includes(props.userRole))
</script>

<template>
  <Layout>
      <div class="mx-auto w-full max-w-7xl overflow-x-hidden px-2 py-4 sm:px-6 sm:py-6 lg:px-8 lg:py-8" dir="rtl">
      <!-- Header -->
      <div class="mb-5 flex flex-col gap-3 sm:mb-8 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-xl font-bold leading-tight text-slate-800 sm:text-3xl">داشبۆردی سەرەکی</h1>

        <Link
          v-if="canOpenBackups"
          :href="route('backups.index')"
          class="inline-flex w-full items-center justify-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow transition hover:bg-slate-700 sm:w-auto sm:text-base"
        >
          باکئەپکردن
        </Link>
      </div>

      <!-- Stat Cards -->
      <div class="mb-6 grid min-w-0 grid-cols-1 gap-3 sm:mb-8 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4 lg:gap-6">
        <div
          class="flex min-h-24 items-center gap-3 rounded-xl bg-white p-4 shadow-lg transition-all duration-300 hover:shadow-2xl sm:gap-5 sm:p-6 sm:hover:-translate-y-1">
          <div class="text-3xl sm:text-4xl flex-shrink-0">👨‍🎓</div>
          <div class="min-w-0 flex-1">
            <h4 class="break-words text-xs font-semibold leading-snug text-slate-500 sm:text-sm md:text-base">کۆی گشتی خوێندکاران</h4>
            <p class="break-words text-xl font-bold leading-tight text-slate-800 sm:text-2xl lg:text-3xl">{{ studentsCount }}</p>
          </div>
        </div>
        <div
          class="flex min-h-24 items-center gap-3 rounded-xl bg-white p-4 shadow-lg transition-all duration-300 hover:shadow-2xl sm:gap-5 sm:p-6 sm:hover:-translate-y-1">
          <div class="text-3xl sm:text-4xl flex-shrink-0">👩‍🏫</div>
          <div class="min-w-0 flex-1">
            <h4 class="break-words text-sm font-semibold leading-snug text-slate-500 sm:text-base">مامۆستایان</h4>
            <p class="break-words text-2xl font-bold leading-tight text-slate-800 sm:text-3xl">{{ teachersCount }}</p>
          </div>
        </div>
        <div
          class="flex min-h-24 items-center gap-3 rounded-xl bg-white p-4 shadow-lg transition-all duration-300 hover:shadow-2xl sm:gap-5 sm:p-6 sm:hover:-translate-y-1">
          <div class="text-3xl sm:text-4xl flex-shrink-0">📚</div>
          <div class="min-w-0 flex-1">
            <h4 class="break-words text-sm font-semibold leading-snug text-slate-500 sm:text-base">بابەتەکان</h4>
            <p class="break-words text-2xl font-bold leading-tight text-slate-800 sm:text-3xl">{{ subjectsCount }}</p>
          </div>
        </div>
        <div
          class="flex min-h-24 items-center gap-3 rounded-xl bg-white p-4 shadow-lg transition-all duration-300 hover:shadow-2xl sm:gap-5 sm:p-6 sm:hover:-translate-y-1">
          <div class="text-3xl sm:text-4xl flex-shrink-0">🏫</div>
          <div class="min-w-0 flex-1">
            <h4 class="break-words text-sm font-semibold leading-snug text-slate-500 sm:text-base">قۆناغەکان</h4>
            <p class="break-words text-2xl font-bold leading-tight text-slate-800 sm:text-3xl">{{ classesCount }}</p>
          </div>
        </div>
      </div>

      <!-- Charts Section -->
      <div class="mb-6 grid min-w-0 grid-cols-1 gap-4 sm:mb-8 sm:gap-6 lg:grid-cols-3 lg:gap-8">
        <div
          class="w-full overflow-hidden rounded-xl bg-white p-4 shadow-lg sm:p-6"
          :class="!['Administration', 'Admin'].includes(userRole) ? 'lg:col-span-1' : 'lg:col-span-3'"
        >
          <h3 class="text-base sm:text-lg font-bold text-slate-800 mb-4">دابەشبوونی ڕەگەز</h3>
         <div class="relative h-48 w-full sm:h-64">
            <Doughnut :data="genderChartData" :options="chartOptions" />
          </div>
        </div>

       <div v-if="!['Administration', 'Admin'].includes(userRole)"
        class="lg:col-span-2 bg-white p-4 sm:p-6 rounded-xl shadow-lg w-full overflow-hidden">
          <h3 class="text-base sm:text-lg font-bold text-slate-800 mb-4">پوختەی دارایی</h3>
          <div class="space-y-4 sm:space-y-5">
            <div class="flex flex-col gap-1 rounded-lg bg-slate-50/70 p-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
              <span class="min-w-0 break-words text-sm font-semibold text-slate-500 sm:text-base">کۆی گشتی پارەی خوێندن</span>
              <span class="break-all text-base font-bold text-green-600 sm:text-left sm:text-xl">{{ formatCurrency(totalFees) }} دینار</span>
            </div>
            <div class="flex flex-col gap-1 rounded-lg bg-slate-50/70 p-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
              <span class="min-w-0 break-words text-sm font-semibold text-slate-500 sm:text-base">کۆی گشتی پارەی وەرگیراو</span>
              <span class="break-all text-base font-bold text-green-600 sm:text-left sm:text-xl">{{ formatCurrency(totalPaid) }} دینار</span>
            </div>
            <div class="flex flex-col gap-1 rounded-lg bg-slate-50/70 p-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
              <span class="min-w-0 break-words text-sm font-semibold text-slate-500 sm:text-base">کۆی گشتی قەرزەکان</span>
              <span class="break-all text-base font-bold text-red-600 sm:text-left sm:text-xl">{{ formatCurrency(totalOutstanding) }} دینار</span>
            </div>
            <div class="pt-2 sm:pt-0">
              <div class="flex justify-between items-center mb-1 sm:mb-2">
                <span class="text-xs sm:text-sm font-semibold text-slate-500">ڕێژەی پارەدان</span>
                <span class="text-xs sm:text-sm font-bold text-sky-600">{{ paidPercentage }}%</span>
              </div>
              <div class="w-full bg-slate-200 rounded-full h-2 sm:h-2.5">
                <div class="bg-sky-500 h-2 sm:h-2.5 rounded-full" :style="{ width: paidPercentage + '%' }"></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div v-if="!['Administration', 'Admin'].includes(userRole)" class="mb-6 sm:mb-8 w-full overflow-hidden">
         <h2 class="text-xl sm:text-2xl font-bold text-slate-800 mb-4">خوێندکارە دەرچووەکان</h2>
         <div class="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-6 lg:grid-cols-3">
          <div
            class="flex min-h-32 w-full flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-r from-red-700 to-blue-700 p-4 text-white shadow-lg transition hover:shadow-2xl sm:p-5 sm:hover:scale-[1.02]">
            <div class="text-2xl sm:text-4xl mb-2 sm:mb-4 flex items-center gap-2">
              <span class="flex-shrink-0">🎓</span>
              <span class="min-w-0 break-words text-sm leading-snug sm:text-lg">خوێندکارە دەرچووەکان</span>
            </div>
            <div class="min-w-0">
              <p class="break-words text-center text-4xl font-bold leading-tight sm:text-5xl">{{ graduatedStudentsCount }}</p>
            </div>
          </div>
           <div
            class="flex min-h-32 w-full flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-r from-red-700 to-blue-700 p-4 text-white shadow-lg transition hover:shadow-2xl sm:p-5 sm:hover:scale-[1.02]">
            <div class="text-2xl sm:text-3xl mb-2 sm:mb-4 flex items-center gap-2">
              <span class="flex-shrink-0">💸</span>
              <span class="min-w-0 break-words text-sm leading-snug sm:text-lg">خوێندکارە دەرچووەکان</span>
            </div>
            <div class="min-w-0">
              <h4 class="mb-1 break-words text-xs font-semibold text-white sm:text-base">کۆی قەرزی </h4>
              <p class="break-all text-base font-bold leading-tight sm:text-xl xl:text-2xl">{{ formatCurrency(totalStudyLoansGraduatedStudents) }} دینار</p>
            </div>
          </div>
           <div
            class="flex min-h-32 w-full flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-r from-red-700 to-blue-700 p-4 text-white shadow-lg transition hover:shadow-2xl sm:p-5 sm:hover:scale-[1.02]">
           <div class="text-2xl sm:text-3xl mb-2 sm:mb-4 flex items-center gap-2">
              <span class="flex-shrink-0">💸</span>
              <span class="min-w-0 break-words text-sm leading-snug sm:text-lg">خوێندکارە دەرچووەکان</span>
            </div>
            <div class="min-w-0">
              <h4 class="mb-1 break-words text-xs font-semibold text-white sm:text-base">پارەی وەرگیراو</h4>
              <p class="break-all text-base font-bold leading-tight sm:text-xl xl:text-2xl">{{ formatCurrency(totalPayLoansGraduatedStudents) }} دینار</p>
            </div>
          </div>
       </div>
      

        <h2 class="text-xl sm:text-2xl font-bold text-slate-800 mb-4 mt-6 sm:mt-8">داشبۆردی خەرجیەکان</h2>
        <div class="mb-6 grid min-w-0 grid-cols-1 gap-4 sm:mb-8 sm:grid-cols-2 sm:gap-6 lg:grid-cols-4">
          <div
            class="flex min-h-32 w-full flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-600 to-purple-700 p-4 text-white shadow-lg transition hover:shadow-2xl sm:p-5 sm:hover:scale-[1.02]">
            <div class="text-3xl sm:text-4xl mb-4">💸</div>
            <div class="min-w-0">
              <h4 class="break-words text-xs font-semibold text-white sm:text-base">کۆی خەرجیەکان</h4>
              <p class="break-all text-base font-bold leading-tight sm:text-xl xl:text-2xl">{{ formatCurrency(totalExpenses) }} دینار</p>
            </div>
          </div>

          <!-- Yearly Expenses Cards -->
          <div v-for="expense in expensesByYear" :key="expense.year"
            class="flex min-h-32 w-full flex-col justify-between overflow-hidden rounded-2xl bg-gradient-to-r from-indigo-600 to-purple-700 p-4 text-white shadow-lg transition hover:shadow-2xl sm:p-5 sm:hover:scale-[1.02]">
            <div class="flex items-center justify-between mb-4 gap-2">
              <div class="text-3xl sm:text-4xl flex-shrink-0">💰</div>
              <div class="text-right min-w-0">
                <p class="break-words text-base font-semibold sm:text-lg"> {{ expense.year }} </p>
              </div>
            </div>
            <div class="min-w-0">
              <p class="mt-1 break-words text-xs opacity-80 sm:text-sm">کۆی خەرجیەکان</p>
              <p class="break-all text-base font-bold leading-tight sm:text-xl xl:text-2xl">{{ formatCurrency(expense.total_amount) }} دینار</p>
            </div>
          </div>

        </div>

        <!-- Expenses Charts -->
        <div class="mb-6 grid min-w-0 grid-cols-1 gap-4 sm:mb-8 sm:gap-6 lg:grid-cols-2 lg:gap-8">
          <div class="bg-white p-4 sm:p-6 rounded-xl shadow-lg w-full overflow-hidden">
            <h3 class="text-base sm:text-lg font-bold text-slate-800 mb-4">خەرجی بەپێی جۆر</h3>
          <div class="relative h-48 w-full sm:h-64">
              <Doughnut :data="expensesByTypeChart" :options="chartOptions" />
            </div>
          </div>
          <div class="bg-white p-4 sm:p-6 rounded-xl shadow-lg w-full overflow-hidden">
            <h3 class="text-base sm:text-lg font-bold text-slate-800 mb-4">خەرجی مانگەکانی ساڵی ( {{ year }} )</h3>
          <div class="relative h-48 w-full sm:h-64">
              <Bar :data="expensesTrendChart" :options="chartOptions" />
            </div>
          </div>
        </div>

        <!-- Recent Expenses Table -->
        <div class="bg-white p-4 sm:p-6 rounded-xl shadow-lg mb-6 sm:mb-8 w-full overflow-hidden">
          <h3 class="text-base sm:text-lg font-bold text-slate-800 mb-4">تازەترین خەرجیەکان</h3>
          <div class="divide-y divide-slate-100 sm:hidden">
            <div v-for="expense in recentExpenses" :key="expense.id" class="py-3 first:pt-0 last:pb-0">
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <p class="text-xs font-semibold text-slate-500">ژمارەی پسووڵە</p>
                  <p class="mt-1 break-words font-semibold text-slate-800">{{ expense.receipt_number }}</p>
                </div>
                <span class="shrink-0 text-xs font-semibold text-slate-500">{{ expense.expense_date }}</span>
              </div>
              <div class="mt-3 grid grid-cols-1 gap-2 text-sm">
                <div class="flex items-center justify-between gap-3">
                  <span class="font-semibold text-slate-500">جۆر</span>
                  <span class="min-w-0 break-words text-left text-slate-700">{{ expense.type.name }}</span>
                </div>
                <div class="flex items-center justify-between gap-3">
                  <span class="font-semibold text-slate-500">پارە</span>
                  <span class="break-all text-left font-bold text-slate-800">{{ formatCurrency(expense.amount) }}</span>
                </div>
              </div>
            </div>
            <div v-if="!recentExpenses || recentExpenses.length === 0" class="py-4 text-center text-slate-500">
              هیچ خەرجییەک نەدۆزرایەوە.
            </div>
          </div>
          <div class="w-full overflow-x-auto">
            <table class="min-w-[700px] text-right text-sm">
              <thead class="text-slate-500 bg-slate-50/50 sm:bg-transparent">
                <tr>
                  <th class="py-2 sm:py-3 pr-2 sm:pr-4 font-semibold whitespace-nowrap">ژمارەی پسووڵە</th>
                  <th class="py-2 sm:py-3 px-2 sm:px-4 font-semibold whitespace-nowrap">جۆر</th>
                  <th class="py-2 sm:py-3 px-2 sm:px-4 font-semibold text-center whitespace-nowrap">پارە</th>
                  <th class="py-2 sm:py-3 px-2 sm:px-4 font-semibold whitespace-nowrap">ڕێکەوت</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="expense in recentExpenses" :key="expense.id" class="hover:bg-slate-50/50 transition-colors">
                  <td class="py-2 sm:py-3 pr-2 sm:pr-4 font-medium text-slate-700 whitespace-nowrap">{{ expense.receipt_number }}</td>
                  <td class="py-2 sm:py-3 px-2 sm:px-4 text-slate-700 whitespace-nowrap">{{ expense.type.name }}</td>
                  <td class="py-2 sm:py-3 px-2 sm:px-4 text-center font-bold text-slate-800 whitespace-nowrap break-all">{{ formatCurrency(expense.amount) }}</td>
                  <td class="py-2 sm:py-3 px-2 sm:px-4 text-slate-700 whitespace-nowrap">{{ expense.expense_date }}</td>
                </tr>
                <tr v-if="!recentExpenses || recentExpenses.length === 0">
                  <td colspan="4" class="py-4 text-center text-slate-500">هیچ خەرجییەک نەدۆزرایەوە.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <!-- Recent Students & Classes -->
      <div v-if="userRole === 'Admin' || userRole === 'SuperAdmin'" class="grid min-w-0 grid-cols-1 gap-4 sm:gap-6 lg:grid-cols-3 lg:gap-8">
        <div class="lg:col-span-1 bg-white p-4 sm:p-6 rounded-xl shadow-lg mb-6 lg:mb-0 w-full overflow-hidden">
          <h3 class="text-base sm:text-lg font-bold text-slate-800 mb-4">تازەترین خوێندکاران</h3>
          <ul class="space-y-3 sm:space-y-4">
            <li v-for="student in recentStudents" :key="student.id" class="flex items-center gap-3 sm:gap-4">
              <div
                class="bg-slate-100 text-slate-600 font-bold rounded-full h-10 w-10 min-w-[2.5rem] flex items-center justify-center">
                {{ student.name.charAt(0) }}
              </div>
              <div class="min-w-0 flex-1">
                <div class="font-semibold text-slate-700 truncate">{{ student.name }}</div>
                <div class="text-xs sm:text-sm text-slate-500 truncate">{{ student.class?.class_name ?? 'N/A' }}</div>
              </div>
            </li>
            <li v-if="!recentStudents || recentStudents.length === 0" class="text-center text-slate-500 py-2">
              هیچ خوێندکارێک نەدۆزرایەوە.
            </li>
          </ul>
        </div>
        <div class="lg:col-span-2 bg-white p-4 sm:p-6 rounded-xl shadow-lg w-full overflow-hidden">
          <h3 class="text-base sm:text-lg font-bold text-slate-800 mb-4">پۆلەکان بەپێی خوێندکار</h3>
          <div class="divide-y divide-slate-100 sm:hidden">
            <div v-for="cls in classesWithStudentCount" :key="cls.id" class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
              <span class="min-w-0 break-words font-medium text-slate-700">{{ cls.class_name }}</span>
              <span class="shrink-0 rounded-full bg-slate-100 px-3 py-1 text-sm font-bold text-slate-800">{{ cls.students_count }}</span>
            </div>
            <div v-if="!classesWithStudentCount || classesWithStudentCount.length === 0" class="py-4 text-center text-slate-500">
              هیچ پۆلێک نەدۆزرایەوە.
            </div>
          </div>
          <div class="w-full overflow-x-auto">
            <table class="min-w-[500px] text-right text-sm">
              <thead class="text-slate-500 bg-slate-50/50 sm:bg-transparent">
                <tr>
                  <th class="py-2 sm:py-3 pr-2 sm:pr-4 font-semibold whitespace-nowrap">ناوی پۆل</th>
                  <th class="py-2 sm:py-3 px-2 sm:px-4 font-semibold text-center whitespace-nowrap">ژمارەی خوێندکار</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="cls in classesWithStudentCount" :key="cls.id" class="hover:bg-slate-50/50 transition-colors">
                  <td class="py-2 sm:py-3 pr-2 sm:pr-4 font-medium text-slate-700 whitespace-nowrap">{{ cls.class_name }}</td>
                  <td class="py-2 sm:py-3 px-2 sm:px-4 text-center font-bold text-slate-800 whitespace-nowrap">{{ cls.students_count }}</td>
                </tr>
                <tr v-if="!classesWithStudentCount || classesWithStudentCount.length === 0">
                  <td colspan="2" class="py-4 text-center text-slate-500">هیچ پۆلێک نەدۆزرایەوە.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
