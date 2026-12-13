<script setup>
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

const page = usePage();
const futureStageEnabled = page.props.future_stage_enabled || 0;

onMounted(() => {
    if (page.props.flash?.success) toast.success(page.props.flash.success);
    if (page.props.flash?.errors) toast.error(page.props.flash.errors);
});
const props = defineProps({
    student: Object,
    subjects: Array,
    totalRecords: Number,
    absentByDay: Number,
    warningMessage: String,
    totalLoan: Number,
    totalPaid: Number,
    totalAmount: Number,
    allow_student_show_marks: Number,
    allow_student_show_results: Number,
    hasCompletedFutureStage: Boolean,
});

const progressPercent = computed(() => {
    if (props.absentByDay === 0) return 0;
    if (props.absentByDay > 0 && props.absentByDay <= 20) return props.absentByDay * 5;
    return 100;
});

const progressBarClass = computed(() => {
    if (props.absentByDay === 0) return 'bg-green-500';
    if (props.absentByDay <= 10) return 'bg-yellow-300';
    if (props.absentByDay <= 20) return 'bg-yellow-600';
    return 'bg-red-600';
});

const warningTextClass = computed(() => {
    if (props.absentByDay === 0) return 'text-black';
    if (props.absentByDay <= 10) return 'text-yellow-600';
    if (props.absentByDay <= 20) return 'text-yellow-800';
    return 'text-red-600';
});

const paidPercent = computed(() => (props.totalAmount > 0 ? Math.round((props.totalPaid / props.totalAmount) * 100) : 0));
</script>

<template>
    <AppLayout>
        <div class="mx-auto mt-6 max-w-7xl px-4" dir="rtl">
            <!-- Welcome Card 3D subtle -->
            <div
                class="mb-6 transform rounded-3xl bg-gradient-to-tr from-blue-50 to-blue-100 p-8 text-center shadow-lg transition-transform duration-300 hover:scale-101">
                <h1 class="mb-2 text-2xl font-extrabold text-green-700 md:text-3xl">بەخێربێیت</h1>
                <h1 class="mb-2 text-2xl font-bold text-blue-700 md:text-3xl">{{ student.name }}</h1>
                <p class="text-sm text-gray-700 md:text-lg">
                    🏫 پۆل: {{ student.class?.class_name || 'نەناسراو' }} | 🧑‍🎓 ڕەگەز:
                    {{ student.gender === 'male' ? 'نێر' : student.gender === 'female' ? 'مێ' : 'نەناسراو' }}
                    <span v-if="student.class?.id !== 10">|📚 بابەتەکان: {{ subjects.length }}</span>
                </p>
            </div>

            <!-- Three Cards in One Row -->
            <div v-if="student.class?.id !== 10" class="mb-6 grid grid-cols-1 gap-6 md:grid-cols-4">
                <div v-if="student.class?.id === 3 && futureStageEnabled == 1"
                    class="flex transform flex-col rounded-3xl border border-cyan-300 bg-white p-6 shadow-lg transition duration-300 hover:-translate-y-1 hover:scale-105">
                    <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-cyan-700">
                        هەڵبژاردنی قۆناغی داهاتوو
                    </h2>
                    <div class="mb-4 flex-grow rounded-2xl bg-cyan-50 p-6 text-center">
                        <div class="mb-2 text-3xl font-bold text-cyan-700">3</div>
                        <div class="text-sm text-gray-600">پڕۆگرامسازی، وێب دیزاین، یان نێتۆرک</div>
                    </div>
                    <Link :href="route('student.future-stage.create')"
                        class="mt-auto block transform rounded-full bg-cyan-700 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-md transition-all duration-300 hover:scale-105 hover:bg-cyan-800">
                        هەڵبژاردن بکە
                    </Link>
                </div>

                <!-- Marks Card -->
                <div v-if="allow_student_show_marks == 1"
                    class="flex transform flex-col rounded-3xl border border-purple-300 bg-white p-6 shadow-lg transition duration-300 hover:-translate-y-1 hover:scale-105">
                    <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-purple-600">
                        <span>📊</span>
                        <Link :href="route('student.marks')" class="hover:underline"> نمرەکانم </Link>
                    </h2>

                    <div
                        class="mb-4 flex-grow rounded-2xl bg-gradient-to-br from-purple-50 to-purple-100 p-6 text-center">
                        <div class="mb-2 text-4xl font-bold text-purple-700">{{ subjects.length }}</div>
                        <div class="text-sm text-gray-600">کۆی بابەتەکان</div>
                    </div>

                    <Link v-if="student?.allow_show_result == 1" :href="route('student.marks')"
                        class="mt-auto block transform rounded-full bg-purple-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-md transition-all duration-300 hover:scale-105 hover:bg-purple-700">
                        بینینی نمرەکان
                    </Link>
                    <Link v-else :href="route('student.feedback')"
                        class="mt-auto block transform rounded-full bg-purple-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-md transition-all duration-300 hover:scale-105 hover:bg-purple-700">
                        فیدباک پڕبکەوە
                    </Link>
                </div>

                <!-- Attendance Card -->
                <div
                    class="flex transform flex-col rounded-3xl border border-blue-300 bg-white p-6 shadow-lg transition duration-300 hover:-translate-y-1 hover:scale-105">
                    <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-blue-600">
                        <span>📅</span>
                        <Link :href="route('student.subjects')" class="hover:underline"> ئامادەنەبوون </Link>
                    </h2>

                    <div class="flex-grow">
                        <div class="mb-4 space-y-3">
                            <p :class="['text-sm font-semibold', warningTextClass]">{{ warningMessage }}</p>
                            <div class="flex justify-between text-sm">
                                <span class="font-semibold text-gray-700">کۆی وانە:</span>
                                <span class="font-bold text-blue-600">{{ totalRecords }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="font-semibold text-gray-700">بەڕۆژ:</span>
                                <span class="font-bold text-blue-600">{{ absentByDay.toFixed(1) }}</span>
                            </div>
                        </div>

                        <div class="mb-3 h-4 w-full overflow-hidden rounded-full bg-gray-200 shadow-inner">
                            <div :class="['h-4 transition-all duration-500', progressBarClass]"
                                :style="{ width: progressPercent + '%' }"></div>
                        </div>

                        <p :class="['mb-4 text-center text-sm font-semibold', warningTextClass]">{{
                            progressPercent.toFixed(0) }}%</p>
                    </div>

                    <Link :href="route('student.subjects')"
                        class="mt-auto block transform rounded-full bg-blue-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-md transition-all duration-300 hover:scale-105 hover:bg-blue-700">
                        بینینی ئامادەنەبوون
                    </Link>
                </div>

                <!-- Fees Card -->
                <div
                    class="flex transform flex-col rounded-3xl border border-green-300 bg-white p-6 shadow-lg transition duration-300 hover:-translate-y-1 hover:scale-105">
                    <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-green-600">
                        <span>💰</span>
                        <Link :href="route('student.fees')" class="hover:underline"> خەرجی خوێندن </Link>
                    </h2>

                    <div class="flex-grow">
                        <div class="mb-4 space-y-3">
                            <div class="text-md flex justify-between">
                                <span class="font-semibold text-gray-700">کۆی قەرز:</span>
                                <span class="font-bold text-red-600">{{ totalLoan.toLocaleString() }}</span>
                            </div>
                        </div>

                        <div class="mb-3 h-4 w-full overflow-hidden rounded-full bg-gray-200 shadow-inner">
                            <div class="h-4 bg-green-600 transition-all duration-500"
                                :style="{ width: paidPercent + '%' }"></div>
                        </div>

                        <p class="mb-4 text-center text-sm font-semibold text-green-600">پارەدان: {{ paidPercent }}%</p>
                    </div>

                    <Link :href="route('student.fees')"
                        class="mt-auto block transform rounded-full bg-green-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-md transition-all duration-300 hover:scale-105 hover:bg-green-700">
                        بینینی خەرجی
                    </Link>
                </div>
                <!-- Result Card -->
                <div v-if="allow_student_show_results == 1 && student?.allow_show_result == 1 && student?.permition_result_view == 1 && student?.library_status == 1 && student?.accounting_status == 1 && hasCompletedFutureStage"
                    class="flex transform flex-col rounded-3xl border border-indigo-300 bg-white p-6 shadow-lg transition duration-300 hover:-translate-y-1 hover:scale-105">
                    <h2 class="mb-4 flex items-center gap-2 text-lg font-semibold text-indigo-600">
                        <span>🎓</span>
                        کارتی ئەنجام
                    </h2>
                    <div
                        class="mb-4 flex-grow rounded-2xl bg-gradient-to-br from-indigo-50 to-indigo-100 p-6 text-center">
                        <div class="mb-2 text-3xl font-bold text-indigo-700">🎉</div>
                        <div class="text-sm text-gray-600">بینینی کارتی کۆتایی و ئەنجامەکانت</div>
                    </div>

                    <Link :href="route('student.result')"
                        class="mt-auto block transform rounded-full bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-md transition-all duration-300 hover:scale-105 hover:bg-indigo-700">
                        بینینی کارتی ئەنجام
                    </Link>
                </div>

                <!-- Blocked Message Card - Show when any status is not active -->
                <div v-else-if="allow_student_show_results == 1"
                    class="flex transform flex-col rounded-3xl border border-red-300 bg-white p-6 shadow-lg">
                    <h2 class="mb-4 flex items-center gap-2 text-md font-semibold text-red-600">
                        <span>🚫</span>
                        ڕێگەت پێنەدراوە کارت بینینیت
                    </h2>
                    <div class="mb-4 flex-grow rounded-2xl bg-gradient-to-br from-red-50 to-red-100 p-6">
                        <div class="mb-4 text-3xl text-center">⚠️</div>
                        <div class="text-sm text-gray-700 space-y-2">
                            <p class="font-semibold text-center mb-3">تکایە ئەم بابەتانە چارەسەر بکە:</p>

                            <!-- Allow Show Result Status -->
                            <div v-if="student?.allow_show_result != 1"
                                class="flex items-center gap-2 bg-red-50 p-2 rounded">
                                <span class="text-red-600 font-bold">✗</span>
                                <span class="text-red-700">فیدباک: ناچالاکە (فیدباک بکە)</span>
                            </div>
                            <div v-else class="flex items-center gap-2 bg-green-50 p-2 rounded">
                                <span class="text-green-600 font-bold">✓</span>
                                <span class="text-green-700">فیدباک: چالاکە</span>
                            </div>

                            <!-- Permition Result View Status -->
                            <div v-if="student?.permition_result_view != 1"
                                class="flex items-center gap-2 bg-red-50 p-2 rounded">
                                <span class="text-red-600 font-bold">✗</span>
                                <span class="text-red-700">ڕێگەدانی کارت: ناچالاکە (پەیوەندی بە بەشی کارگێڕی بکە)</span>
                            </div>


                            <!-- Library Status -->
                            <div v-if="student?.library_status != 1"
                                class="flex items-center gap-2 bg-red-50 p-2 rounded">
                                <span class="text-red-600 font-bold">✗</span>
                                <span class="text-red-700">کتێبخانە: ناچالاکە (پەیوەندی بە کتێبخانە بکە)</span>
                            </div>
                            <div v-else class="flex items-center gap-2 bg-green-50 p-2 rounded">
                                <span class="text-green-600 font-bold">✓</span>
                                <span class="text-green-700">کتێبخانە: چالاکە</span>
                            </div>

                            <!-- Accounting Status -->
                            <div v-if="student?.accounting_status != 1"
                                class="flex items-center gap-2 bg-red-50 p-2 rounded">
                                <span class="text-red-600 font-bold">✗</span>
                                <span class="text-red-700">ژمێریاری: ناچالاکە (پەیوەندی بە بەشی ژمێریاری بکە)</span>
                            </div>
                            <div v-else class="flex items-center gap-2 bg-green-50 p-2 rounded">
                                <span class="text-green-600 font-bold">✓</span>
                                <span class="text-green-700">ژمێریاری: چالاکە</span>
                            </div>

                            <!-- Future Stage Choice Status (Stage 3 only) -->
                            <div v-if="student?.class?.id === 3 && futureStageEnabled == 1">
                                <div v-if="!hasCompletedFutureStage"
                                    class="flex items-center gap-2 bg-red-50 p-2 rounded">
                                    <span class="text-red-600 font-bold">✗</span>
                                    <span class="text-red-700">هەڵبژاردنی قۆناغ: ناتەواوە ( قۆناغی داهاتوو هەڵبژێرە)</span>
                                </div>
                                <div v-else class="flex items-center gap-2 bg-green-50 p-2 rounded">
                                    <span class="text-green-600 font-bold">✓</span>
                                    <span class="text-green-700">قۆناغی داهاتوو هەڵبژاردن: تەواوە</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Show Future Stage button if stage choices not completed (Stage 3 only) -->
                    <Link v-if="student?.class?.id === 3 && futureStageEnabled == 1 && !hasCompletedFutureStage" :href="route('student.future-stage.create')"
                        class="mt-auto block transform rounded-full bg-cyan-700 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-md transition-all duration-300 hover:scale-105 hover:bg-cyan-800">
                        هەڵبژاردنی قۆناغی داهاتوو بکە
                    </Link>

                    <!-- Show Feedback button if feedback is not active -->
                    <Link v-else-if="student?.allow_show_result != 1" :href="route('student.feedback')"
                        class="mt-auto block transform rounded-full bg-orange-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-md transition-all duration-300 hover:scale-105 hover:bg-orange-700">
                        فیدباک بکە
                    </Link>

                    <!-- Show Result button if all statuses are active (shouldn't happen in this block, but safe to keep) -->
                    <Link
                        v-else-if="student?.allow_show_result == 1 && student?.library_status == 1 && student?.accounting_status == 1 && hasCompletedFutureStage && student?.permition_result_view == 1"
                        :href="route('student.result')"
                        class="mt-auto block transform rounded-full bg-green-600 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-md transition-all duration-300 hover:scale-105 hover:bg-green-700">
                        بینینی کارتی ئەنجام
                    </Link>

                </div>


            </div>
            <div v-else
                class="hover:scale-100.8 transform rounded-3xl border border-green-300 bg-white p-6 shadow-lg transition duration-300 hover:-translate-y-0.25">
                <h2 class="mb-4 text-xl font-semibold text-green-600">
                    <Link :href="route('student.fees')" class="hover:underline">💰 ڕاپۆرتی خەرجی خوێندن</Link>
                </h2>

                <div class="mb-4">
                    <span class="font-semibold">💸 کۆی قەرز:</span>
                    <span class="text-red-800">{{ totalLoan.toLocaleString() }}</span> دینار
                </div>

                <div class="h-6 w-full overflow-hidden rounded-full bg-gray-200 shadow-inner">
                    <div class="h-6 bg-green-600 transition-all duration-500" :style="{ width: paidPercent + '%' }">
                    </div>
                </div>

                <p class="mt-2 text-sm font-semibold text-green-600">پارەدان: {{ paidPercent }}%</p>
            </div>
        </div>
    </AppLayout>
</template>
