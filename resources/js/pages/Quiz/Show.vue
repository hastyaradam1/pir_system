<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    subject: Object,
    grade: Object,
    teacher: Object,
    groups: Array,
    selectedGroup: String,
    selectedSeason: String,
    groupedData: Object,
    totalQuizMarks: Object,
});

const groupFilter = ref(props.selectedGroup || 'A');
const seasonFilter = ref(props.selectedSeason || 's1'); // Default to Season 1
const totalScoreInput = ref(10);

// Function to calculate student score based on percentage
const calculateScore = (percentage) => {
    return ((percentage / 100) * totalScoreInput.value).toFixed(2);
};

const handleFilterChange = () => {
    const params = {};
    if (groupFilter.value) params.group = groupFilter.value;
    if (seasonFilter.value) params.season = seasonFilter.value;
    
    router.get(route('teacher.subject.quizzes.show', props.subject.id), params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const exportToExcel = () => {
    const params = new URLSearchParams();
    if (groupFilter.value) params.append('group', groupFilter.value);
    if (seasonFilter.value) params.append('season', seasonFilter.value);
    params.append('total_score', totalScoreInput.value);
    
    window.location.href = route('teacher.subject.quizzes.export', props.subject.id) + '?' + params.toString();
};


// Computed property to check which season to display
const showSeason1 = computed(() => seasonFilter.value === 's1');
const showSeason2 = computed(() => seasonFilter.value === 's2');
</script>

<template>
    <Layout>
        <div class="min-h-screen " dir="rtl">
            <!-- Header -->
            <div class="">
                <div class=" mx-auto md:px-4 px-1 py-4">
                    <div class="flex items-center justify-between">
                        <h1 class="text-xl font-bold text-gray-800">📚 هەڵسەنگاندنی کویزەکان</h1>
                        <div class="flex gap-2">
                            <button @click="exportToExcel"
                                class="bg-green-600 hover:bg-green-700 text-white px-2 py-2 rounded-lg transition flex items-center gap-2">
                                <span>📥</span>
                                <span class="hidden md:inline">Excel</span>
                            </button>
                            <Link :href="route('teacher.subject.quizzes', { subject: props.subject.id })"
                                class="bg-gray-700 hover:bg-gray-800 text-white px-2 py-2 rounded-lg transition">
                            ↩️
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            <div class="md:max-w-7xl mx-auto md:px-4 py-6">
                <!-- Info Cards -->
                <div class="grid grid-cols-3 md:grid-cols-3 gap-1 md:gap-4 mb-6">
                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="md:text-base text-xs text-gray-600 mb-1">مامۆستا</div>
                        <div class="font-bold text-xs md:text-base  text-gray-900">{{ teacher?.user?.name }}</div>
                    </div>
                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="md:text-base text-xs text-gray-600 mb-1">پۆل</div>
                        <div class="font-bold text-xs md:text-base  text-gray-900">{{ grade?.class_name }}</div>

                    </div>
                    <div class="bg-white rounded-lg shadow p-4">
                        <div class="md:text-base text-xs text-gray-600 mb-1">بابەت</div>
                        <div class="font-bold text-xs md:text-base  text-gray-900">{{ subject?.name }}</div>
                    </div>
                </div>

                <!-- Filters Section -->
                <div class="space-y-4 mb-6">
                    <div v-if="groups && groups.length > 0" class="bg-white rounded-lg shadow p-4">
                        <div class="space-y-4">
                            <!-- First Row: Group Filter and Score Input -->
                            <div class="flex flex-col md:flex-row  justify-between gap-4">
                                <div class="flex items-center gap-4">
                                    <label class="font-semibold text-gray-700">فلتەر بە گرووپ:</label>
                                    <select v-model="groupFilter" @change="handleFilterChange"
                                        class="border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                                        <option v-for="group in groups" :key="group" :value="group">گرووپ {{ group }}
                                        </option>
                                    </select>
                                </div>
                            <div class="flex items-center gap-2 md:gap-4 p-2 ">
                               
                                <div class="flex gap-2 md:gap-6">
                                    <label class="flex items-center gap-1 cursor-pointer">
                                        <input 
                                            type="radio" 
                                            v-model="seasonFilter" 
                                            value="s1"
                                            @change="handleFilterChange"
                                            class="w-6 h-6 text-blue-600 focus:ring-blue-500"
                                        />
                                        <span class="text-blue-800 text-md md:text-lg font-medium"> وەرزی یەکەم</span>
                                    </label>
                                    
                                    <label class="flex items-center gap-1 cursor-pointer">
                                        <input 
                                            type="radio" 
                                            v-model="seasonFilter" 
                                            value="s2"
                                            @change="handleFilterChange"
                                            class="w-6 h-6 text-green-600 focus:ring-green-500"
                                        />
                                        <span class="text-green-800 text-md md:text-lg font-medium"> وەرزی دووەم</span>
                                    </label>
                                </div>
                            </div>

                                <!-- Score Input Section -->
                                <div class="flex items-center gap-3">
                                    <label class="font-bold text-orange-800 text-base">🎯 نمرەی کۆتایی بۆ ڕۆژانە:</label>
                                    <input v-model.number="totalScoreInput" type="number" min="0" max="20" step="1"
                                        class="border-2 border-gray-300 rounded-lg px-4 py-2 text-xl font-bold text-center focus:ring-2 focus:ring-gray-500 focus:outline-none w-24" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Total Quiz Marks (Conditional based on season filter) -->
                <div v-if="totalQuizMarks" class="grid gap-2 mb-6"
                    :class="seasonFilter === 'both' ? 'grid-cols-1 md:grid-cols-2' : 'grid-cols-1'">
                    <div v-if="showSeason1" class="bg-blue-50 border-r-4 text-center border-blue-500 rounded-lg p-5">
                        <h3 class="text-md md:text-lg font-bold text-blue-800 mb-2">🌱 کۆی نمرەی کویزەکانی وەرزی یەکەم</h3>
                        <div class="text-xl  md:text-2xl font-bold text-blue-900 text-center">{{ totalQuizMarks.season1 }} نمرە
                        </div>
                    </div>

                    <div v-if="showSeason2" class="bg-green-50 border-r-4 text-center border-green-500 rounded-lg p-5">
                        <h3 class="text-md md:text-lg font-bold  text-green-800 mb-2">🌻 کۆی نمرەی کویزەکانی وەرزی دووەم</h3>
                        <div class="text-xl  md:text-2xl font-bold text-green-900 text-center">{{ totalQuizMarks.season2 }} نمرە
                        </div>
                    </div>
                </div>

                <!-- Groups with Conditional Seasons -->
                <div v-if="groupedData && Object.keys(groupedData).length > 0" class="space-y-8">
                    <div v-for="(groupData, groupName) in groupedData" :key="groupName"
                        class="bg-white rounded-lg shadow-lg p-1 md:p-6">
                        <!-- Group Header -->
                        <div
                            class="bg-gradient-to-l from-purple-100 to-indigo-100 rounded-lg p-4 mb-6 border-r-4 border-purple-500">
                            <h2 class="text-xl  md:text-2xl font-bold text-purple-900 text-center">👥 گرووپ {{ groupName }}</h2>
                            <div class="text-center text-purple-700 mt-1"> ژمارەی قوتابیان : {{ groupData.student_count
                                }}</div>
                        </div>

                        <!-- Season 1 Section (Conditional) -->
                        <div v-if="showSeason1" class="mb-8">
                            <div class="bg-blue-100 rounded-lg md:p-4 px-4 py-4 mb-4">
                                <div class="flex justify-between items-center">
                                    <h3 class="text-lg md:text-xl font-bold text-blue-900">وەرزی یەکەم</h3>
                                    <div class="text-right">
                                        <div class="text-md md:text-base text-blue-700">کۆی نمرەی کویزەکان:
                                            {{ groupData.season1.total_quiz_marks }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Season 1 Students -->
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div v-for="(studentStat, index) in groupData.students" :key="studentStat.student.id"
                                    class="bg-blue-50 rounded-lg p-4 border-r-4 border border-blue-400">
                                    <div class="font-bold text-base  text-gray-800 mb-3 border-b border-blue-200 pb-2">
                                        {{ index + 1 }}. {{ studentStat.student.name }}
                                    </div>

                                    <div class="space-y-2 text-sm">
                                        <div class="flex justify-between">
                                            <span class="text-gray-700">ژمارەی کویزی ئەنجامدراو:</span>
                                            <span class="font-bold">{{ studentStat.season1.count }} دانە</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-700"> کۆی {{ studentStat.season1.count }} کویزی
                                                ئەنجامدراو:</span>
                                            <span class="font-bold"> {{ studentStat.season1.total_possible }} نمرە
                                            </span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-700">نمرەی بەدەستهاتوو:</span>
                                            <span class="font-bold"> {{ studentStat.season1.total_marks }} نمرە لە {{
                                                studentStat.season1.total_possible }} </span>
                                        </div>

                                        <div class="bg-yellow-100 border border-yellow-400 rounded p-2 mt-2">
                                            <div class="text-sm text-yellow-800 text-center mb-1">کۆی گشتی</div>
                                            <div class="text-base text-yellow-700 text-center">
                                                {{ studentStat.season1.total_marks }} نمرە لە {{ totalQuizMarks.season1
                                                }}
                                            </div>
                                            <div class="font-bold text-yellow-900 text-center text-lg">
                                                {{ studentStat.season1.percentage_of_total_quiz_marks.toFixed(2) }}%
                                            </div>
                                        </div>

                                        <!-- Calculated Score -->
                                        <div
                                            class="bg-gradient-to-l from-orange-100 to-red-100 border-2 border-orange-200 rounded-lg p-3 mt-3">
                                            <div class="text-sm text-gray-800 text-center mb-1">نمرەی کۆتایی</div>
                                            <div class="text-center">
                                                <div class="text-2xl font-bold text-gray-900">
                                                    {{
                                                        calculateScore(studentStat.season1.percentage_of_total_quiz_marks)
                                                    }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Season 2 Section (Conditional) -->
                        <div v-if="showSeason2">
                            <div class="bg-green-100 rounded-lg md:p-4 px-4 py-4 mb-4">
                                <div class="flex justify-between items-center">
                                    <h3 class="text-lg md:text-xl font-bold text-green-900">وەرزی دووەم</h3>
                                    <div class="text-right">
                                        <div class="text-md md:text-base text-green-700">کۆی نمرەی کویزەکان:
                                            {{ groupData.season2.total_quiz_marks }}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Season 2 Students -->
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                <div v-for="(studentStat, index) in groupData.students" :key="studentStat.student.id"
                                    class="bg-green-50 rounded-lg p-4 border-r-4 border-green-400">
                                    <div class="font-bold text-base text-gray-800 mb-3 border-b border-green-200 pb-2">
                                        {{ index + 1 }}. {{ studentStat.student.name }}
                                    </div>

                                    <div class="space-y-2 text-sm">
                                        <div class="flex justify-between">
                                            <span class="text-gray-700">ژمارەی کویزی ئەنجامدراو:</span>
                                            <span class="font-bold">{{ studentStat.season2.count }} دانە</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-700"> کۆی نمرەی {{ studentStat.season2.count }} کویزی
                                                ئەنجامدراو:</span>
                                            <span class="font-bold"> {{ studentStat.season2.total_possible }} نمرە
                                            </span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="text-gray-700">نمرەی بەدەستهاتوو:</span>
                                            <span class="font-bold"> {{ studentStat.season2.total_marks }} نمرە لە {{
                                                studentStat.season2.total_possible }} </span>
                                        </div>

                                        <div class="bg-yellow-100 border border-yellow-400 rounded p-2 mt-2">
                                            <div class="text-sm text-yellow-800 text-center mb-1">کۆی گشتی</div>
                                            <div class="text-base text-yellow-700 text-center">
                                                {{ studentStat.season2.total_marks }} نمرە لە {{ totalQuizMarks.season2
                                                }}
                                            </div>
                                            <div class="font-bold text-yellow-900 text-center text-lg">
                                                {{ studentStat.season2.percentage_of_total_quiz_marks.toFixed(2) }}%
                                            </div>
                                        </div>

                                        <!-- Calculated Score -->
                                        <div
                                            class="bg-gradient-to-l from-orange-100 to-red-100 border-2 border-orange-200 rounded-lg p-3 mt-3">
                                            <div class="text-sm text-gray-800 text-center mb-1">نمرەی کۆتایی</div>
                                            <div class="text-center">
                                                <div class="text-2xl font-bold text-gray-900">
                                                    {{
                                                        calculateScore(studentStat.season2.percentage_of_total_quiz_marks)
                                                    }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="bg-white rounded-lg shadow p-12 text-center">
                    <div class="text-6xl mb-4">📚</div>
                    <p class="text-gray-500 text-lg">هیچ قوتابییەک نییە</p>
                </div>
            </div>
        </div>
    </Layout>
</template>

<style>
.transition-all {
    transition: all 0.3s ease;
}
</style>
