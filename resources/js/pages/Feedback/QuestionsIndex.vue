<script setup>
import { Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { ref } from 'vue'

const props = defineProps({
    questions: Array
})

const toggleForm = useForm({})

// Edit Modal State
const showEditModal = ref(false)
const editingQuestion = ref(null)
const editForm = useForm({
    question_text: '',
    is_active: true
})

// Delete Modal State
const showDeleteModal = ref(false)
const deletingQuestion = ref(null)

// Toggle Status
const toggleStatus = (questionId) => {
    toggleForm.post(route('feedback.toggleQuestion', questionId), {
        preserveScroll: true
    })
}

// Open Edit Modal
const openEditModal = (question) => {
    editingQuestion.value = question
    editForm.question_text = question.question_text
    editForm.is_active = question.is_active
    showEditModal.value = true
}

// Close Edit Modal
const closeEditModal = () => {
    showEditModal.value = false
    editingQuestion.value = null
    editForm.reset()
    editForm.clearErrors()
}

// Submit Edit
const submitEdit = () => {
    editForm.put(route('feedback.updateQuestion', editingQuestion.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            closeEditModal()
        }
    })
}

// Open Delete Modal
const openDeleteModal = (question) => {
    deletingQuestion.value = question
    showDeleteModal.value = true
}

// Close Delete Modal
const closeDeleteModal = () => {
    showDeleteModal.value = false
    deletingQuestion.value = null
}

// Confirm Delete
const confirmDelete = () => {
    useForm({}).delete(route('feedback.deleteQuestion', deletingQuestion.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            closeDeleteModal()
        }
    })
}

const toKurdishNumber = (num) => {
    const kurdishDigits = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩']
    return String(num).split('').map(digit => 
        /\d/.test(digit) ? kurdishDigits[parseInt(digit)] : digit
    ).join('')
}

const maxLength = 500
const remainingChars = ref(maxLength)

const updateCharCount = () => {
    remainingChars.value = maxLength - editForm.question_text.length
}
</script>

<template>
    <AppLayout>
        <div class="py-2 px-2" dir="rtl">
            
            <!-- Header -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-8">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800">
                        ❓ بەڕێوەبردنی پرسیارەکان
                    </h1>
                    <p class="text-gray-600 mt-2 text-sm sm:text-base">
                        زیادکردن و دەستکاریکردنی پرسیارەکانی فیدباک
                    </p>
                </div>
                
                <div class="flex gap-3 w-full sm:w-auto">
                    <Link
                        :href="route('feedback.createQuestion')"
                        class="flex-1 sm:flex-none bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 text-white px-4 py-2 rounded-lg font-semibold flex items-center justify-center gap-2 text-sm"
                    >
                        <span class="text-xl">➕</span>
                        <span>پرسیاری نوێ</span>
                    </Link>
                    <Link
                        :href="route('admin.feedback.index')"
                        class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg font-semibold flex items-center gap-2 text-sm"
                    >
                        ↩️ گەڕانەوە
                    </Link>
                </div>
            </div>

            <!-- Questions List -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="p-4 sm:p-6 bg-gradient-to-r from-purple-600 to-pink-600">
                    <h2 class="text-lg sm:text-xl font-bold text-white flex items-center gap-2">
                        <span>📋</span>
                        <span>لیستی پرسیارەکان ({{ toKurdishNumber(questions.length) }})</span>
                    </h2>
                </div>

                <div class="divide-y divide-gray-200">
                    <div
                        v-for="(question, index) in questions"
                        :key="question.id"
                        class="p-4 sm:p-6 hover:bg-gray-50 transition-colors"
                    >
                        <div class="flex flex-col sm:flex-row items-start gap-4">
                            <!-- Number -->
                            <div class="flex-shrink-0 w-10 h-10 sm:w-12 sm:h-12 bg-purple-600 text-white rounded-full flex items-center justify-center font-bold text-base sm:text-lg">
                                {{ toKurdishNumber(index + 1) }}
                            </div>

                            <!-- Question Text -->
                            <div class="flex-1 min-w-0">
                                <p class="text-base sm:text-lg font-bold text-gray-800 leading-relaxed break-words">
                                    {{ question.question_text }}
                                </p>
                                <div class="flex items-center gap-4 mt-3">
                                    <span 
                                        class="px-3 py-1 rounded-full text-xs sm:text-sm font-semibold"
                                        :class="question.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                                    >
                                        {{ question.is_active ? '✅ چالاک' : '❌ ناچالاک' }}
                                    </span>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full sm:w-auto">
                                <button
                                    @click="openEditModal(question)"
                                    class="flex-1 sm:flex-none px-3 sm:px-4 py-2 bg-blue-100 hover:bg-blue-200 text-blue-700 rounded-lg font-semibold text-xs sm:text-sm transition-colors"
                                >
                                    ✏️ دەستکاری
                                </button>

                                <button
                                    @click="toggleStatus(question.id)"
                                    class="flex-1 sm:flex-none px-3 sm:px-4 py-2 rounded-lg font-semibold text-xs sm:text-sm transition-colors"
                                    :class="question.is_active ? 'bg-yellow-100 hover:bg-yellow-200 text-yellow-700' : 'bg-green-100 hover:bg-green-200 text-green-700'"
                                >
                                    {{ question.is_active ? '🔒 ناچالاکی بکە' : '✅چالاکی بکە' }}
                                </button>

                                <button
                                    @click="openDeleteModal(question)"
                                    class="flex-1 sm:flex-none px-3 sm:px-4 py-2 bg-red-100 hover:bg-red-200 text-red-700 rounded-lg font-semibold text-xs sm:text-sm transition-colors"
                                >
                                    🗑️ سڕینەوە
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="questions.length === 0" class="text-center py-16">
                    <div class="text-6xl mb-4">❓</div>
                    <p class="text-gray-500 text-lg font-semibold mb-4">هیچ پرسیارێک نییە</p>
                    <Link
                        :href="route('feedback.createQuestion')"
                        class="inline-block bg-purple-600 hover:bg-purple-700 text-white px-6 py-3 rounded-lg font-semibold"
                    >
                        پرسیاری یەکەم زیاد بکە
                    </Link>
                </div>
            </div>

        </div>

        <!-- Edit Modal -->
        <div v-if="showEditModal"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto  bg-opacity-50"
            @click.self="closeEditModal">
            <div class="relative w-full max-w-2xl p-4 m-4">
                <!-- Modal content -->
                <div class="relative bg-white rounded-lg shadow-2xl" dir="rtl">
                    <!-- Modal header -->
                    <div class="flex items-center justify-between p-5 border-b border-gray-200 rounded-t">
                        <h3 class="text-xl font-bold text-gray-900">
                            ✏️ دەستکاریکردنی پرسیار
                        </h3>
                        <button @click="closeEditModal" type="button"
                            class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 inline-flex justify-center items-center">
                            <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                            </svg>
                        </button>
                    </div>

                    <!-- Modal body -->
                    <form @submit.prevent="submitEdit" class="p-6 space-y-4">
                        <!-- Question Text -->
                        <div>
                            <label class="block text-sm font-bold text-gray-800 mb-2">
                                <span class="text-red-500">*</span>
                                دەقی پرسیار
                            </label>
                            
                            <textarea
                                v-model="editForm.question_text"
                                @input="updateCharCount"
                                rows="4"
                                class="w-full px-4 py-3 border-2 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all text-base resize-none"
                                :class="editForm.errors.question_text ? 'border-red-500' : 'border-gray-300'"
                                :maxlength="maxLength"
                            ></textarea>

                            <div class="flex items-center justify-between mt-2">
                                <p v-if="editForm.errors.question_text" class="text-red-600 text-sm">
                                    {{ editForm.errors.question_text }}
                                </p>
                                <div v-else></div>
                            </div>
                        </div>

                        <!-- Active Status -->
                        <div>
                            <label class="flex items-center gap-3 cursor-pointer bg-gray-50 p-4 rounded-lg hover:bg-gray-100 transition-colors">
                                <input
                                    v-model="editForm.is_active"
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
                                    :class="editForm.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                                >
                                    {{ editForm.is_active ? '✓ چالاک' : '✗ ناچالاک' }}
                                </span>
                            </label>
                        </div>

                        <!-- Modal footer -->
                        <div class="flex items-center justify-end gap-2 pt-4 border-t border-gray-200">
                            <button @click="closeEditModal" type="button"
                                class="text-gray-900 bg-gray-200 hover:bg-gray-300 focus:ring-4 focus:outline-none focus:ring-gray-200 rounded-lg border border-gray-200 text-sm font-medium px-5 py-2.5 hover:text-gray-900">
                                هەڵوەشاندنەوە
                            </button>
                            <button type="submit"
                                :disabled="editForm.processing"
                                class="text-white bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 disabled:from-gray-400 disabled:to-gray-500 focus:ring-4 focus:outline-none focus:ring-purple-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center disabled:cursor-not-allowed">
                                {{ editForm.processing ? 'تکایە چاوەڕێ بە...' : '✓ نوێکردنەوە' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Delete Modal -->
        <div v-if="showDeleteModal"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto  bg-opacity-50"
            @click.self="closeDeleteModal">
            <div class="relative w-full max-w-lg p-4">
                <!-- Modal content -->
                <div class="relative bg-blue-100 rounded-lg shadow-2xl" dir="rtl">
                    <!-- Modal header -->
                    <div class="flex items-center justify-between p-5 border-b border-gray-200 rounded-t">
                        <h3 class="text-xl font-semibold text-gray-900">
                            🗑️ سڕینەوەی پرسیار
                        </h3>
                        <button @click="closeDeleteModal" type="button"
                            class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 inline-flex justify-center items-center">
                            <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                            </svg>
                        </button>
                    </div>

                    <!-- Modal body -->
                    <div class="p-6 space-y-4">
                        <div class="flex items-start space-x-3 space-x-reverse">
                            <svg class="w-12 h-12 text-red-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div>
                                <p class="text-base text-gray-800 font-bold mb-2">دڵنیای لە سڕینەوەی ئەم پرسیارە؟</p>
                                <p class="text-sm text-gray-700 bg-white p-3 rounded-lg leading-relaxed">
                                    {{ deletingQuestion?.question_text }}
                                </p>
                                <p class="text-xs text-red-600 mt-2 font-semibold">
                                    ⚠️ ئەم کردارە ناگەڕێتەوە!
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Modal footer -->
                    <div class="flex items-center justify-end p-6 space-x-2 space-x-reverse border-t border-gray-200 rounded-b">
                        <button @click="closeDeleteModal" type="button"
                            class="text-gray-500 bg-white mx-2 hover:bg-gray-100 focus:ring-4 focus:outline-none focus:ring-gray-200 rounded-lg border border-gray-200 text-sm font-medium px-5 py-2.5 hover:text-gray-900">
                            هەڵوەشاندنەوە
                        </button>
                        <button @click="confirmDelete" type="button"
                            class="text-white bg-red-600 hover:bg-red-700 focus:ring-4 focus:outline-none focus:ring-red-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center">
                            🗑️ سڕینەوە
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
