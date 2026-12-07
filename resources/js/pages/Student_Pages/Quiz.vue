<script setup>
import { ref, computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps({
    subject: Object,
    s1Quizzes: Array,
    s2Quizzes: Array,
    s1TotalMarksObtained: Number,
    s1TotalPossibleMarks: Number,
    s1TotalQuizMarks: Number, // NEW
    s1PercentageOfTotal: Number, // NEW
    s1CompletedCount: Number,
    s1TotalCount: Number,
    s2TotalMarksObtained: Number,
    s2TotalPossibleMarks: Number,
    s2TotalQuizMarks: Number, // NEW
    s2PercentageOfTotal: Number, // NEW
    s2CompletedCount: Number,
    s2TotalCount: Number
})

// Active tab (s1 or s2)
const activeTab = ref('s1')

// Helper functions
const getScoreClass = (percentage) => {
    if (percentage >= 90) return 'text-green-600'
    if (percentage >= 75) return 'text-blue-600'
    if (percentage >= 60) return 'text-yellow-600'
    return 'text-red-600'
}

const getBgScoreClass = (percentage) => {
    if (percentage >= 90) return 'bg-green-500'
    if (percentage >= 75) return 'bg-blue-500'
    if (percentage >= 60) return 'bg-yellow-500'
    return 'bg-red-500'
}

function formatDate(dateString) {
  const date = new Date(dateString);
  if (isNaN(date.getTime())) return "-----";
  const day = ("0" + date.getDate()).slice(-2);
  const month = ("0" + (date.getMonth() + 1)).slice(-2);
  const year = date.getFullYear();
  return `${day} / مانگی ${month} / ساڵی ${year}`;
}
</script>

<template>
    <AppLayout>
        <div class="min-h-screen bg-gray-50" dir="rtl">

            <div class="flex flex-row justify-between items-start md:items-center mt-8 px-2 gap-4">
                <h1 class="text-lg md:text-2xl font-bold text-gray-800">📝 کویزەکانی بابەت: {{ subject.name }}</h1>

                <div class="flex items-center gap-3">
                    <Link :href="route('student.subjects')"
                        class="bg-gray-800 text-white text-xs md:text-base uppercase py-2 px-4 flex items-center rounded-lg shadow-sm hover:bg-gray-700 transition">
                    ↩️
                    </Link>
                </div>
            </div>

            <div class="md:max-w-7xl mx-auto md:px-8 py-2">
                <!-- Tabs Section -->
                <div class="bg-white rounded-xl shadow-lg overflow-hidden border border-gray-200">
                    <!-- Tab Buttons -->
                    <div class="grid grid-cols-2 border-b border-gray-200">
                        <!-- S1 Tab -->
                        <button @click="activeTab = 's1'" :class="[
                            'py-3 sm:py-4 px-4 sm:px-6 text-sm md:text-base font-bold transition-all duration-300 flex items-center justify-center gap-2',
                            activeTab === 's1'
                                ? 'bg-blue-500 text-white border-b-4 border-blue-700 shadow-inner'
                                : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                        ]">
                            <span class="text-xl sm:text-2xl">📖</span>
                            <span>وەرزی یەکەم</span>
                        </button>

                        <!-- S2 Tab -->
                        <button @click="activeTab = 's2'" :class="[
                            'py-3 sm:py-4 px-4 sm:px-6 text-sm md:text-base font-bold transition-all duration-300 flex items-center justify-center gap-2',
                            activeTab === 's2'
                                ? 'bg-green-500 text-white border-b-4 border-green-700 shadow-inner'
                                : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                        ]">
                            <span class="text-xl sm:text-2xl">📖</span>
                            <span>وەرزی دووەم</span>
                        </button>
                    </div>

                    <!-- Tab Content -->
                    <div class="p-4 sm:p-6 md:p-8">

                        <!-- S1 CONTENT -->
                        <div v-if="activeTab === 's1'">

                            <!-- S1 Statistics -->
                            <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl shadow-lg p-4 sm:p-6 mb-6 border-2 border-blue-300">
                                <h3 class="text-base md:text-xl font-bold text-blue-800 mb-4 flex items-center gap-2">
                                    <span class="text-xl sm:text-2xl">📊</span>
                                    <span>کۆی گشتی وەرزی یەکەم</span>
                                </h3>

                                <!-- Stats Grid -->
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">

                                    <div class="bg-white rounded-lg p-3 sm:p-4 shadow-md hover:shadow-xl text-center transition-shadow">
                                        <p class="text-xs sm:text-sm text-gray-600 mb-2">نمرەی بەدەستهاتوو</p>
                                        <p class="text-2xl sm:text-3xl font-bold text-blue-600">{{ s1TotalMarksObtained }}</p>
                                    </div>

                                    <div class="bg-white rounded-lg p-3 sm:p-4 shadow-md hover:shadow-xl text-center transition-shadow">
                                        <p class="text-xs sm:text-sm text-gray-600 mb-2">کۆی نمرەی کویزەکان</p>
                                        <p class="text-2xl sm:text-3xl font-bold text-gray-700">{{ s1TotalQuizMarks }}</p>
                                    </div>

                                    <div class="bg-white rounded-lg p-3 sm:p-4 shadow-md hover:shadow-xl text-center transition-shadow">
                                        <p class="text-xs sm:text-sm text-gray-600 mb-2">ڕێژە لە کۆی گشتی</p>
                                        <p :class="['text-xl sm:text-2xl font-bold', getScoreClass(s1PercentageOfTotal)]">
                                            {{ s1PercentageOfTotal }}%
                                        </p>
                                    </div>

                                    <div class="bg-white rounded-lg p-3 sm:p-4 shadow-md hover:shadow-xl text-center transition-shadow">
                                        <p class="text-xs sm:text-sm text-gray-600 mb-2">کویزی ئەنجامدراو</p>
                                        <p class="text-base sm:text-xl font-bold text-indigo-600">
                                            {{ s1CompletedCount }} <span class="text-md text-gray-500"> دانە لە</span>
                                            {{ s1TotalCount }} <span class="text-md text-gray-500">کویز</span>
                                        </p>
                                    </div>

                                </div>
                            </div>

                            <!-- Section Title -->
                            <h2 class="text-lg md:text-xl font-bold text-blue-600 mb-4 border-r-4 border-blue-500 pr-4">
                                کویزەکانی وەرزی یەکەم
                            </h2>

                            <!-- S1 Quizzes List -->
                            <div v-if="s1Quizzes.length > 0" class="space-y-4">
                                <div v-for="quiz in s1Quizzes" :key="quiz.id"
                                    class="bg-white border-2 rounded-lg sm:rounded-xl p-4 sm:p-6 shadow-md hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1"
                                    :class="quiz.completed ? (quiz.status === 'pass' ? 'border-green-300 bg-green-50' : 'border-red-300 bg-red-50') : 'border-yellow-300 bg-yellow-50'">
                                    <!-- Quiz Header -->
                                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-2 mb-4">
                                        <h3 class="text-base md:text-xl font-bold text-gray-800 flex-1">{{ quiz.title }}</h3>
                                        <span class="text-xs sm:text-sm text-gray-600 bg-white px-3 py-1 rounded-lg inline-block self-start">
                                            📅 <span class="text-sm">{{ formatDate(quiz.date) }}</span>
                                        </span>
                                    </div>

                                    <!-- Quiz Completed -->
                                    <div v-if="quiz.completed" class="bg-white rounded-lg p-4 sm:p-5 border-2 border-dashed shadow-sm">
                                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">

                                            <div class="text-center p-3 sm:p-4 bg-gradient-to-br from-gray-50 to-gray-100 rounded-lg">
                                                <p class="text-xs text-gray-600 mb-2">نمرەی بەدەستهاتوو</p>
                                                <p :class="['text-xl md:text-2xl font-bold', getScoreClass(quiz.percentage)]">
                                                    {{ quiz.marks_obtained }} <span class="text-sm text-gray-500">نمرە لە</span> {{ quiz.total_marks }}
                                                </p>
                                            </div>

                                            <div class="text-center p-3 sm:p-4 bg-gradient-to-br from-gray-50 to-gray-100 rounded-lg">
                                                <p class="text-xs text-gray-600 mb-2">ڕێژەی کویزەکە</p>
                                                <p :class="['text-xl md:text-2xl font-bold mb-2', getScoreClass(quiz.percentage)]">
                                                    {{ quiz.percentage }}%
                                                </p>
                                                <div class="overflow-hidden h-2 rounded-full bg-gray-200">
                                                    <div :style="{ width: quiz.percentage + '%' }"
                                                        :class="['h-full transition-all duration-500', getBgScoreClass(quiz.percentage)]">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="text-center p-3 sm:p-4 bg-yellow-50 rounded-lg border border-yellow-300">
                                                <p class="text-xs text-yellow-800 mb-2">لە کۆی گشتی</p>
                                                <p class="text-xl md:text-2xl font-bold text-yellow-900">
                                                    {{ quiz.percentage_of_total }}%
                                                </p>
                                            </div>

                                            <div class="text-center p-3 sm:p-4 bg-gradient-to-br from-gray-50 to-gray-100 rounded-lg">
                                                <p class="text-xs text-gray-600 mb-1">دۆخ</p>
                                                <div class="flex items-center justify-center h-full ">
                                                    <p :class="['text-base md:text-lg font-bold', quiz.status === 'pass' ? 'text-green-600' : 'text-red-600']">
                                                        {{ quiz.status === 'pass' ? '✅ دەرچووە' : '❌ دەرنەچووە' }}
                                                    </p>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <!-- Quiz Not Completed -->
                                    <div v-else class="bg-gradient-to-r from-yellow-100 to-yellow-50 rounded-lg p-4 sm:p-5 border-2 border-yellow-300 shadow-md">
                                        <p class="text-yellow-900 font-bold text-center text-sm md:text-base flex items-center justify-center gap-2">
                                            <span class="text-xl">⚠️</span>
                                            <span>تۆ ئەم کویزەت ئەنجام نەداوە</span>
                                        </p>
                                    </div>

                                </div>
                            </div>

                            <!-- No S1 Quizzes -->
                            <div v-else class="text-center py-12 md:py-16 bg-white rounded-xl shadow-lg">
                                <div class="text-5xl md:text-6xl mb-4">📝</div>
                                <p class="text-lg md:text-xl text-gray-600 font-semibold mb-2">هیچ کویزێکت بۆ وەرزی یەکەم نییە</p>
                                <p class="text-xs sm:text-sm text-gray-500">کویزەکان لەلایەن مامۆستاوە زیاد دەکرێن</p>
                            </div>

                        </div>

                        <!-- S2 CONTENT -->
                        <div v-if="activeTab === 's2'">

                            <!-- S2 Statistics -->
                            <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl shadow-lg p-4 sm:p-6 mb-6 border-2 border-green-300">
                                <h3 class="text-base md:text-xl font-bold text-green-800 mb-4 flex items-center gap-2">
                                    <span class="text-xl sm:text-2xl">📊</span>
                                    <span>کۆی گشتی وەرزی دووەم</span>
                                </h3>

                                <!-- Stats Grid -->
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">

                                    <div class="bg-white rounded-lg p-3 sm:p-4 shadow-md hover:shadow-xl text-center transition-shadow">
                                        <p class="text-xs sm:text-sm text-gray-600 mb-2">نمرەی بەدەستهاتوو</p>
                                        <p class="text-2xl sm:text-3xl font-bold text-green-600">{{ s2TotalMarksObtained }}</p>
                                    </div>

                                    <div class="bg-white rounded-lg p-3 sm:p-4 shadow-md hover:shadow-xl text-center transition-shadow">
                                        <p class="text-xs sm:text-sm text-gray-600 mb-2">کۆی نمرەی کویزەکان</p>
                                        <p class="text-2xl sm:text-3xl font-bold text-gray-700">{{ s2TotalQuizMarks }}</p>
                                    </div>

                                    <div class="bg-white rounded-lg p-3 sm:p-4 shadow-md hover:shadow-xl text-center transition-shadow">
                                        <p class="text-xs sm:text-sm text-gray-600 mb-2">ڕێژە لە کۆی گشتی</p>
                                        <p :class="['text-xl sm:text-2xl font-bold', getScoreClass(s2PercentageOfTotal)]">
                                            {{ s2PercentageOfTotal }}%
                                        </p>
                                    </div>

                                    <div class="bg-white rounded-lg p-3 sm:p-4 shadow-md hover:shadow-xl text-center transition-shadow">
                                        <p class="text-xs sm:text-sm text-gray-600 mb-2">کویزی ئەنجامدراو</p>
                                        <p class="text-md sm:text-xl font-bold text-indigo-600">
                                            {{ s2CompletedCount }} <span class="text-md text-gray-500">دانە لە</span> {{ s2TotalCount }} <span class="text-md text-gray-500">کویز</span>
                                        </p>
                                    </div>

                                </div>
                            </div>

                            <!-- Section Title -->
                            <h2 class="text-lg md:text-xl font-bold text-green-600 mb-4 border-r-4 border-green-500 pr-4">
                                کویزەکانی وەرزی دووەم
                            </h2>

                            <!-- S2 Quizzes List -->
                            <div v-if="s2Quizzes.length > 0" class="space-y-4">
                                <div v-for="quiz in s2Quizzes" :key="quiz.id"
                                    class="bg-white border-2 rounded-lg sm:rounded-xl p-4 sm:p-6 shadow-md hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1"
                                    :class="quiz.completed ? (quiz.status === 'pass' ? 'border-green-300 bg-green-50' : 'border-red-300 bg-red-50') : 'border-yellow-300 bg-yellow-50'">
                                    <!-- Quiz Header -->
                                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-2 mb-4">
                                        <h3 class="text-base md:text-xl font-bold text-gray-800 flex-1">{{ quiz.title }}</h3>
                                        <span class="text-xs sm:text-sm text-gray-600 bg-white px-3 py-1 rounded-lg inline-block self-start">
                                            📅 <span class="text-sm">{{ formatDate(quiz.date) }}</span>
                                        </span>
                                    </div>

                                    <!-- Quiz Completed -->
                                    <div v-if="quiz.completed" class="bg-white rounded-lg p-4 sm:p-5 border-2 border-dashed shadow-sm">
                                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">

                                            <div class="text-center p-3 sm:p-4 bg-gradient-to-br from-gray-50 to-gray-100 rounded-lg">
                                                <p class="text-xs text-gray-600 mb-2">نمرەی بەدەستهاتوو</p>
                                                <p :class="['text-xl md:text-2xl font-bold', getScoreClass(quiz.percentage)]">
                                                    {{ quiz.marks_obtained }} <span class="text-sm text-gray-500">نمرە لە</span> {{ quiz.total_marks }}
                                                </p>
                                            </div>

                                            <div class="text-center p-3 sm:p-4 bg-gradient-to-br from-gray-50 to-gray-100 rounded-lg">
                                                <p class="text-xs text-gray-600 mb-2">ڕێژەی کویزەکە</p>
                                                <p :class="['text-xl md:text-2xl font-bold mb-2', getScoreClass(quiz.percentage)]">
                                                    {{ quiz.percentage }}%
                                                </p>
                                                <div class="overflow-hidden h-2 rounded-full bg-gray-200">
                                                    <div :style="{ width: quiz.percentage + '%' }"
                                                        :class="['h-full transition-all duration-500', getBgScoreClass(quiz.percentage)]">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="text-center p-3 sm:p-4 bg-yellow-50 rounded-lg border border-yellow-300">
                                                <p class="text-xs text-yellow-800 mb-2">لە کۆی گشتی</p>
                                                <p class="text-xl md:text-2xl font-bold text-yellow-900">
                                                    {{ quiz.percentage_of_total }}%
                                                </p>
                                            </div>

                                            <div class="text-center p-3 sm:p-4 bg-gradient-to-br from-gray-50 to-gray-100 rounded-lg">
                                                <p class="text-xs text-gray-600 mb-1">دۆخ</p>
                                                <div class="flex items-center justify-center h-full">
                                                    <p :class="['text-base md:text-lg font-bold', quiz.status === 'pass' ? 'text-green-600' : 'text-red-600']">
                                                        {{ quiz.status === 'pass' ? '✅ دەرچووە' : '❌ دەرنەچووە' }}
                                                    </p>
                                                </div>
                                            </div>

                                        </div>
                                    </div>

                                    <!-- Quiz Not Completed -->
                                    <div v-else class="bg-gradient-to-r from-yellow-100 to-yellow-50 rounded-lg p-4 sm:p-5 border-2 border-yellow-300 shadow-md">
                                        <p class="text-yellow-900 font-bold text-center text-sm md:text-base flex items-center justify-center gap-2">
                                            <span class="text-xl">⚠️</span>
                                            <span>تۆ ئەم کویزەت ئەنجام نەداوە</span>
                                        </p>
                                    </div>

                                </div>
                            </div>

                            <!-- No S2 Quizzes -->
                            <div v-else class="text-center py-12 md:py-16 bg-white rounded-xl shadow-lg">
                                <div class="text-5xl md:text-6xl mb-4">📝</div>
                                <p class="text-lg md:text-xl text-gray-600 font-semibold mb-2">هیچ کویزێکت بۆ وەرزی دووەم نییە</p>
                                <p class="text-xs sm:text-sm text-gray-500">کویزەکان لەلایەن مامۆستاوە زیاد دەکرێن</p>
                            </div>

                        </div>

                    </div>
                </div>

            </div>
        </div>
    </AppLayout>
</template>
