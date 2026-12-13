<script setup>
import { ref, computed } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { toast } from "vue3-toastify";
import "vue3-toastify/dist/index.css";

const props = defineProps({
    subject: Object,
    student: Object,
    questions: Array,
   
})

// Kurdish labels for ratings
const ratingLabels = {
    1: 'زۆر خراپ',
    2: 'خراپ',
    3: 'مامناوەند',
    4: 'باش',
    5: 'زۆر باش'
}

// Kurdish numbers
const kurdishNumbers = {
    1: '١',
    2: '٢',
    3: '٣',
    4: '٤',
    5: '٥'
}

// Initialize ratings for all questions
const ratings = ref(
    props.questions.map(question => ({
        question_id: question.id,
        rating: 0
    }))
)

const generalNote = ref('')

const form = useForm({
    ratings: ratings.value,
    note: '',
})

// Check if all questions are rated
const allQuestionsRated = computed(() => {
    return ratings.value.every(r => r.rating > 0)
})

const setRating = (index, rating) => {
    ratings.value[index].rating = rating
    form.ratings = ratings.value
}

const getRatingLabel = (rating) => {
    return ratingLabels[rating] || ''
}

const getKurdishNumber = (num) => {
    return kurdishNumbers[num] || num
}

const submit = () => {
    if (!allQuestionsRated.value) {
        toast.info('تکایە هەموو پرسیارەکان هەڵبسەنگێنە')
        return
    }

    form.note = generalNote.value
    form.ratings = ratings.value  // Make sure ratings are updated

    form.post(route('student.feedback.store', props.subject.id), {
        preserveScroll: true,
        onSuccess: () => {
            toast.success('فیدباکەکە بەسەرکەوتووی پڕکرایەوە')
        },
        onError: (errors) => {
            console.log('Form Errors:', errors)
            
            // Show all errors
            Object.keys(errors).forEach(key => {
                toast.error(errors[key])
            })
            
            // Or show a general error message
            // toast.error('هەڵەیەک ڕوویدا لە کاتی ناردن')
        }
    })
}

</script>

<template>
    <AppLayout>
        <div class="max-w-7xl mx-auto py-8 px-1" dir="rtl">

            <!-- Header -->
            <div class="flex flex-row items-center justify-between mb-8 gap-4">
                <h1 class="text-xl sm:text-2xl md:text-3xl font-bold text-gray-800">
                    💬 فیدباک 
                </h1>
                <Link :href="route('student.feedback')"
                    class="flex items-center gap-2 bg-slate-600 hover:bg-slate-700 text-white px-4 py-2 rounded-lg transition-colors duration-300 font-semibold text-sm">
                    ↩️ گەڕانەوە
                </Link>
            </div>

            <!-- Subject Info Card -->
            <div class="bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 mb-8 text-white">
                <div class="flex items-center gap-4">
                    <div class="text-2xl">📘</div>
                    <div class="flex-1">
                        <h2 class="text-xl font-bold mb-2">{{ subject.name }}</h2>
                        <p v-if="subject.teacher" class="text-purple-100 text-lg">
                           👨‍🏫مامۆستا: {{ subject.teacher?.user?.name }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Instructions -->
            <div class="bg-blue-50 border-r-4 border-blue-400 p-4 mb-6 rounded-lg">
                    <div>
                        <p class="text-blue-900 font-semibold mb-2 text-base">ℹ️ ڕێنمایی:</p>
                        <ul class="text-blue-800 space-y-1.5 text-base">
                            <li>• تکایە هەموو پرسیارەکان هەڵبسەنگێنە</li>
                            <li>• <span class="font-bold">١ = زۆر خراپ</span> تا <span class="font-bold">٥ = زۆر
                                    باش</span></li>
                            <li>• دەتوانیت تێبینی بنووسیت (ئارەزوومەندانە)</li>
                        </ul>
                </div>
            </div>

            <!-- Feedback Form -->
            <form @submit.prevent="submit" class="space-y-6">

                <!-- Questions Grid - 2 columns on desktop, 1 on mobile -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div v-for="(rating, index) in ratings" :key="rating.question_id"
                        class="bg-white rounded-xl shadow-md p-6 transition-all duration-300 hover:shadow-xl border-r-4 flex flex-col"
                        :class="rating.rating > 0 ? 'border-green-500 bg-green-50/30' : 'border-gray-300'">
                        <!-- Question Number and Text -->
                        <div class="mb-5">
                            <div class="flex items-start gap-3">
                                <span
                                    class="flex-shrink-0 w-11 h-11 bg-purple-600 text-white rounded-full flex items-center justify-center font-bold text-lg shadow-md">
                                    {{ getKurdishNumber(index + 1) }}
                                </span>
                                <h3 class="text-base sm:text-lg font-bold text-gray-800 flex-1 leading-relaxed pt-1.5">
                                    {{ questions[index].question_text }}
                                </h3>
                            </div>
                        </div>

                        <!-- Star Rating with Kurdish Numbers -->
                        <div class="mt-auto">
                            <!-- Stars with Kurdish Numbers Below -->
                            <div class="flex items-center justify-center gap-2 sm:gap-3 mb-4">
                                <button v-for="star in 5" :key="star" type="button" @click="setRating(index, star)"
                                    class="flex flex-col items-center gap-2 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:ring-offset-2 rounded-lg p-2 hover:bg-purple-50"
                                    :class="star === rating.rating ? 'scale-110' : 'hover:scale-110'">

                                    <!-- Kurdish Number - ONLY the selected one gets purple background -->
                                    <span
                                        class="text-lg sm:text-xl font-bold border-2 border-dashed transition-all duration-200 px-2.5 py-1 rounded-md min-w-[32px] flex items-center justify-center"
                                        :class="star === rating.rating ? 'text-white bg-purple-600 border-purple-600' : 'text-gray-500 bg-gray-100 border-gray-300'">
                                        {{ getKurdishNumber(star) }}
                                    </span>
                                </button>
                            </div>

                            <!-- Rating Label Display -->
                            <div class="text-center">
                                <p v-if="rating.rating > 0"
                                    class="text-base sm:text-lg font-bold text-green-700 bg-green-100 py-2.5 px-4 rounded-lg border-2 border-green-300">
                                    {{ getRatingLabel(rating.rating) }} ({{ getKurdishNumber(rating.rating) }} لە ٥)
                                </p>
                                <p v-else
                                    class="text-sm sm:text-base font-semibold text-red-600 bg-red-50 py-2 px-3 rounded-lg border-2 border-red-200">
                                    هەڵیبسەنگێنە
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- General Note Section -->
                <div
                    class="bg-gradient-to-r from-indigo-50 to-purple-50 rounded-xl shadow-md p-6 border-2 border-dashed border-purple-300">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="text-3xl">📝</div>
                        <h3 class="text-lg sm:text-xl font-bold text-gray-800">تێبینی</h3>
                    </div>

                    <textarea v-model="generalNote" rows="2"
                        class="w-full px-4 py-3 border-2 border-purple-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all text-base sm:text-lg resize-none"
                        placeholder="لێرە دەتوانیت هەر تێبینی، پێشنیار، یان سەرنجێک بنووسیت ..."
                        maxlength="1000"></textarea>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-center pt-4">
                    <button type="submit"
                        class="bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 disabled:from-gray-400 disabled:to-gray-500 disabled:cursor-not-allowed text-white px-10 sm:px-14 py-4 sm:py-5 rounded-2xl font-bold text-lg sm:text-xl transition-all duration-300 hover:scale-105 shadow-2xl flex items-center gap-3">
                        <span class="flex items-center gap-2">
                            <span class="text-xl">📤</span>
                            <span>ناردنی فیدباک</span>
                        </span>
                    </button>
                </div>

            </form>

        </div>
    </AppLayout>
</template>

<style scoped>
@keyframes pulse {

    0%,
    100% {
        opacity: 1;
    }

    50% {
        opacity: .5;
    }
}

@keyframes bounce-once {

    0%,
    100% {
        transform: translateY(0);
    }

    50% {
        transform: translateY(-10px);
    }
}

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

.animate-bounce-once {
    animation: bounce-once 0.6s ease-in-out;
}

/* Smooth transitions for stars */
button:active {
    transform: scale(0.95);
}
</style>
