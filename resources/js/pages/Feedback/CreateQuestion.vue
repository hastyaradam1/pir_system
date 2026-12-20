<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import AdminLayout from '@/layouts/AppLayout.vue'
import { ref } from 'vue'

const form = useForm({
    question_text: '',
    is_active: true
})

const submit = () => {
    form.post(route('feedback.storeQuestion'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset()
        }
    })
}

// Character counter
const maxLength = 500
const remainingChars = ref(maxLength)

const updateCharCount = () => {
    remainingChars.value = maxLength - form.question_text.length
}
</script>

<template>
    <AdminLayout>
        <div class="md:max-w-5xl mx-auto py-4 px-0 md:px-2 " dir="rtl">
            
            <!-- Header -->
            <div class="flex justify-between items-center gap-3 mb-6 sm:mb-8">

                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800">
                        ➕زیادکردنی پرسیار
                    </h1>
                    <p class="text-gray-600 mt-1 text-sm sm:text-base">
                        پرسیارێکی نوێ بۆ فیدباک زیاد بکە
                    </p>
                </div>

                                <Link
                    :href="route('feedback.indexQuestions')"
                      class="bg-gray-600 hover:bg-gray-700 text-white px-2 py-2 rounded-lg font-semibold flex items-center gap-2"
                >
                    ↩️ گەڕانەوە
                </Link>
            </div>
            <!-- Form -->
            <form @submit.prevent="submit" class="bg-white rounded-xl shadow-lg p-6 sm:p-8">
                
                <!-- Question Text -->
                <div class="mb-6">
                    <label class="block text-sm sm:text-base font-bold text-gray-800 mb-3">
                        <span class="text-red-500">*</span>
                        دەقی پرسیار
                    </label>
                    
                    <textarea
                        v-model="form.question_text"
                        @input="updateCharCount"
                        rows="4"
                        class="w-full px-4 py-3 border-2 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all text-base resize-none"
                        :class="form.errors.question_text ? 'border-red-500' : 'border-gray-300'"
                        placeholder="نموونە: مامۆستا بە شێوەیەکی ڕوون زانیاری دەگەیەنێت"
                        :maxlength="maxLength"
                    ></textarea>
                    


                    <!-- Character Counter -->
                    <div class="flex items-center justify-between mt-2">
                        <p v-if="form.errors.question_text" class="text-red-600 text-sm">
                            {{ form.errors.question_text }}
                        </p>
                        <div v-else></div>
                    </div>
                </div>

                <!-- Active Status -->
                <div class="mb-6">
                    <label class="flex items-center gap-3 cursor-pointer bg-gray-50 p-4 rounded-lg hover:bg-gray-100 transition-colors">
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="w-5 h-5 text-purple-600 border-2 border-gray-300 rounded focus:ring-2 focus:ring-purple-500"
                        />
                        <div class="flex-1">
                            <span class="text-base font-bold text-gray-800">پرسیارەکە چالاک بکە</span>
                            <p class="text-sm text-gray-600 mt-1">
                                ئەگەر چالاک بێت، ئەم پرسیارە لە فۆرمی فیدباک دەردەکەوێت
                            </p>
                        </div>
                        <span 
                            class="px-3 py-1 rounded-full text-xs font-bold"
                            :class="form.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                        >
                            {{ form.is_active ? '✓ چالاک' : '✗ ناچالاک' }}
                        </span>
                    </label>
                </div>

                <!-- Buttons -->
                <div class="flex flex-col sm:flex-row gap-3">
                    <button
                        type="submit"
                        :disabled="!form.question_text"
                        class="flex-1 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 disabled:from-gray-400 disabled:to-gray-500 text-white px-6 py-3 rounded-lg font-bold text-base transition-all hover:scale-105 shadow-lg disabled:cursor-not-allowed disabled:hover:scale-100 flex items-center justify-center gap-2"
                    >
                        زیادکردنی پرسیار
                    </button>

                    <Link
                        :href="route('feedback.indexQuestions')"
                        class="sm:w-auto bg-gray-500 hover:bg-gray-600 text-white px-6 py-3 rounded-lg font-bold text-base transition-all hover:scale-105 shadow-lg text-center"
                    >
                        پاشگەزبوونەوە
                    </Link>
                </div>

                <!-- Form Errors -->
                <div v-if="Object.keys(form.errors).length > 0" class="mt-6 bg-red-50 border-2 border-red-200 rounded-lg p-4">
                    <div class="flex items-start gap-3">
                        <span class="text-2xl">❌</span>
                        <div>
                            <p class="text-red-800 font-bold mb-2">هەڵەکان:</p>
                            <ul class="space-y-1">
                                <li v-for="(error, key) in form.errors" :key="key" class="text-red-700 text-sm">
                                    • {{ error }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </form>


        </div>
    </AdminLayout>
</template>
