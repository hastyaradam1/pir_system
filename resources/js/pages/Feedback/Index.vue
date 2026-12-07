<script setup>
import { Link, router } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/AppLayout.vue'
import { ref } from 'vue'

const props = defineProps({
    subjects: Array,
    grades: Array,
    availableYears: Array,
    filters: Object,
    currentEducationYear: String,
    currentSeason: String
})

const selectedEducationYear = ref(props.filters.education_year)
const selectedSeason = ref(props.filters.season)
const selectedGradeId = ref(props.filters.grade_id)

const applyFilters = () => {
    router.get(route('admin.feedback.index'), {
        education_year: selectedEducationYear.value,
        season: selectedSeason.value,
        grade_id: selectedGradeId.value
    }, {
        preserveState: true,
        preserveScroll: true
    })
}

const resetFilters = () => {
    selectedEducationYear.value = props.currentEducationYear
    selectedSeason.value = props.currentSeason
    selectedGradeId.value = null
    applyFilters()
}

const getRatingColor = (rating) => {
    if (rating >= 4.5) return 'text-green-600 bg-green-100'
    if (rating >= 3.5) return 'text-blue-600 bg-blue-100'
    if (rating >= 2.5) return 'text-yellow-600 bg-yellow-100'
    return 'text-red-600 bg-red-100'
}

const getSubjectRoute = (subjectId) => {
    return route('admin.feedback.subject', {
        subjectId: subjectId,
        education_year: selectedEducationYear.value,
        season: selectedSeason.value,
        grade_id: selectedGradeId.value
    })
}

</script>

<template>
    <AdminLayout>
        <div class="py-4 px-2" dir="rtl">
            
            <!-- Header -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-2 sm:mb-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800">
                        📊 ئەنجامەکانی فیدباک
                    </h1>
                    <p class="text-gray-600 mt-1 sm:mt-2 text-sm sm:text-base">
                        بینینی ئەنجامەکانی فیدباک بۆ هەموو بابەتەکان
                    </p>
                </div>
                
                <Link
                    :href="route('feedback.indexQuestions')"
                    class="w-full sm:w-auto bg-purple-600 hover:bg-purple-700 text-white px-4 sm:px-6 py-2 sm:py-3 rounded-lg font-semibold flex items-center justify-center gap-2 transition-colors text-sm sm:text-base"
                >
                    <span class="text-lg sm:text-xl">❓</span>
                    <span>بەڕێوەبردنی پرسیارەکان</span>
                </Link>
            </div>

            <!-- Filters Section -->
            <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6 mb-6 sm:mb-8">                
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <!-- Education Year -->
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-2">
                            📅 ساڵی خوێندن
                        </label>
                        <select
                            v-model="selectedEducationYear"
                            class="w-full px-3 sm:px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all text-sm sm:text-base"
                        >
                            <option 
                                v-for="year in availableYears" 
                                :key="year" 
                                :value="year"
                            >
                                {{ year }}
                            </option>
                        </select>
                    </div>

                    <!-- Season -->
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-2">
                            🌤️ وەرز
                        </label>
                        <select
                            v-model="selectedSeason"
                            class="w-full px-3 sm:px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all text-sm sm:text-base"
                        >
                            <option value="s1">وەرزی یەکەم</option>
                            <option value="s2">وەرزی دووەم</option>
                            <option value="final">کۆتای وەرز</option>
                        </select>
                    </div>

                    <!-- Grade -->
                    <div>
                        <label class="block text-xs sm:text-sm font-semibold text-gray-700 mb-2">
                            🎓 قۆناغ
                        </label>
                        <select
                            v-model="selectedGradeId"
                            class="w-full px-3 sm:px-4 py-2 border-2 border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all text-sm sm:text-base"
                        >
                            <option :value="null">هەموو قۆناغەکان</option>
                            <option v-for="grade in grades" :key="grade.id" :value="grade.id">
                                {{ grade.class_name }}
                            </option>
                        </select>
                    </div>

                    <!-- Buttons -->
                    <div class="flex sm:items-end gap-2">
                        <button
                            @click="applyFilters"
                            class="flex-1 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white px-3 sm:px-4 py-2 rounded-lg font-semibold transition-all hover:scale-105 shadow-md text-sm sm:text-base"
                        >
                            فلتەرکردن
                        </button>
                        <button
                            @click="resetFilters"
                            class="bg-gray-500 hover:bg-gray-600 text-white px-3 sm:px-4 py-2 rounded-lg font-semibold transition-all hover:scale-105 shadow-md text-sm sm:text-base"
                        >
                            ڕێکخستنەوە
                        </button>
                    </div>
                </div>

            </div>



            <!-- Desktop Table View -->
            <div class="hidden lg:block bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gradient-to-r from-purple-600 to-pink-600 text-white">
                            <tr>
                                <th class="px-6 py-4 text-right text-sm font-bold">#</th>
                                <th class="px-6 py-4 text-right text-sm font-bold">ناوی بابەت</th>
                                <th class="px-6 py-4 text-right text-sm font-bold">مامۆستا</th>
                                <th class="px-6 py-4 text-center text-sm font-bold">قۆناغ</th>
                                <th class="px-6 py-4 text-center text-sm font-bold">ژ.فیدباک</th>
                                <th class="px-6 py-4 text-center text-sm font-bold">خوێندکار</th>
                                <th class="px-6 py-4 text-center text-sm font-bold">ئاست</th>
                                <th class="px-6 py-4 text-center text-sm font-bold">کردارەکان</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <tr 
                                v-for="(subject, index) in subjects" 
                                :key="subject.id"
                                class="hover:bg-purple-50 transition-colors"
                            >
                                <td class="px-6 py-4 text-gray-700 font-semibold">
                                    {{ index + 1 }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <span class="text-2xl">📘</span>
                                        <span class="font-bold text-gray-800">{{ subject.name }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-gray-700">
                                    {{ subject.teacher?.user?.name || '-' }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="flex flex-wrap gap-1 justify-center">
                                        <span 
                                            v-for="grade in subject.grades" 
                                            :key="grade.id"
                                            class="bg-blue-100 text-blue-700 px-2 py-1 rounded-full text-xs font-semibold"
                                        >
                                            {{ grade.class_name }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="bg-purple-100 text-purple-700 px-3 py-1 rounded-full text-sm font-bold">
                                        {{ subject.total_feedbacks || 0 }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-sm font-bold">
                                        {{ subject.students_responded || 0 }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span 
                                        v-if="subject.average_rating > 0"
                                        class="px-1 py-2 rounded-lg text-lg font-bold"
                                        :class="getRatingColor(subject.average_rating)"
                                    >
                                        {{ subject.average_rating }} ⭐
                                    </span>
                                    <span v-else class="text-gray-400 text-sm">-</span>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <Link
                                        :href="getSubjectRoute(subject.id)"
                                        class="bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white px-4 py-2 rounded-lg text-sm font-semibold inline-flex items-center gap-2 transition-all hover:scale-105 shadow-md"
                                    >
                                        <span>👁️</span>
                                        <span>بینین</span>
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <div v-if="subjects.length === 0" class="text-center py-12">
                    <div class="text-6xl mb-4">📭</div>
                    <p class="text-gray-500 text-lg font-semibold mb-2">هیچ بابەتێک نییە</p>
                    <p class="text-gray-400 text-sm">
                        بۆ ئەم فلتەرە هیچ ئەنجامێک نەدۆزرایەوە
                    </p>
                </div>
            </div>

            <!-- Mobile/Tablet Card View -->
            <div class="block lg:hidden space-y-4">
                <div 
                    v-for="(subject, index) in subjects" 
                    :key="subject.id"
                    class="bg-white rounded-xl shadow-lg p-4 border-r-4 border-purple-500"
                >
                    <!-- Header -->
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-center gap-2 flex-1">
                            <span class="text-2xl">📘</span>
                            <div>
                                <h3 class="font-bold text-gray-800 text-base">{{ subject.name }}</h3>
                                <p class="text-sm text-gray-600">{{ subject.teacher?.user?.name || '-' }}</p>
                            </div>
                        </div>
                        <span class="bg-gray-100 text-gray-700 px-2 py-1 rounded-full text-xs font-bold">
                            #{{ index + 1 }}
                        </span>
                    </div>

                    <!-- Grades -->
                    <div class="mb-3">
                        <p class="text-xs text-gray-600 mb-1">قۆناغەکان:</p>
                        <div class="flex flex-wrap gap-1">
                            <span 
                                v-for="grade in subject.grades" 
                                :key="grade.id"
                                class="bg-blue-100 text-blue-700 px-2 py-1 rounded-full text-xs font-semibold"
                            >
                                {{ grade.class_name }}
                            </span>
                        </div>
                    </div>

                    <!-- Stats -->
                    <div class="grid grid-cols-3 gap-2 mb-3">
                        <div class="bg-purple-50 rounded-lg p-2 text-center">
                            <p class="text-xs text-gray-600">فیدباک</p>
                            <p class="text-lg font-bold text-purple-700">{{ subject.total_feedbacks || 0 }}</p>
                        </div>
                        <div class="bg-green-50 rounded-lg p-2 text-center">
                            <p class="text-xs text-gray-600">خوێندکار</p>
                            <p class="text-lg font-bold text-green-700">{{ subject.students_responded || 0 }}</p>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-2 text-center">
                            <p class="text-xs text-gray-600">ئاست</p>
                            <p 
                                v-if="subject.average_rating > 0"
                                class="text-lg font-bold"
                                :class="subject.average_rating >= 4 ? 'text-green-600' : subject.average_rating >= 3 ? 'text-blue-600' : 'text-yellow-600'"
                            >
                                {{ subject.average_rating }} ⭐
                            </p>
                            <p v-else class="text-sm text-gray-400">-</p>
                        </div>
                    </div>

                    <!-- Action Button -->
                    <Link
                        :href="getSubjectRoute(subject.id)"
                        class="w-full bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white px-4 py-2 rounded-lg text-sm font-semibold flex items-center justify-center gap-2 transition-all"
                    >
                        <span>👁️</span>
                        <span>بینینی وردەکاری</span>
                    </Link>
                </div>

                <!-- Empty State Mobile -->
                <div v-if="subjects.length === 0" class="text-center py-12">
                    <div class="text-5xl mb-3">📭</div>
                    <p class="text-gray-500 font-semibold mb-1">هیچ بابەتێک نییە</p>
                    <p class="text-gray-400 text-sm">
                        بۆ ئەم فلتەرە هیچ ئەنجامێک نەدۆزرایەوە
                    </p>
                </div>
            </div>

        </div>
    </AdminLayout>
</template>
