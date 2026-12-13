<script setup>
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

const props = defineProps({
    subjects: Array,

})
</script>


<template>
    <AppLayout>
        <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8" dir="rtl">


            <!-- Page Header: Always in one row -->
            <div class="flex flex-row items-center justify-between mb-8 gap-4">
                <!-- Title: Smaller on mobile, larger on desktop -->
                <h1 class="text-lg sm:text-2xl md:text-3xl font-bold text-gray-800">
                    📖 بابەتەکان
                </h1>
                <Link :href="route('home')"
                    class="flex items-center gap-2 bg-slate-600 hover:bg-slate-700 text-white px-4 py-2 rounded-lg transition-colors duration-300 font-semibold text-sm">
                    ↩️ گەڕانەوە
                </Link>
            </div>
            <!-- Subjects Section -->
            <div>
                <h2 class="text-xl font-bold text-gray-700 mb-4 border-r-4 border-sky-500 pr-4">بابەتەکان</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 xl:grid-cols-5 gap-6">
                    <template v-if="subjects.length > 0">
                        <div v-for="subject in subjects" :key="subject.id"
                            class="bg-white rounded-xl shadow-md p-5 flex flex-col text-center transition-all duration-300 hover:shadow-xl hover:-translate-y-1">
                            <h5 class="text-lg font-bold text-gray-800 mb-4 break-words flex-grow">
                                📘 {{ subject.name }}
                            </h5>
                            <div class="mt-auto space-y-2">
                                <Link
                                v-if="!subject.has_feedback"
                                :href="route('student.feedback.create', subject.id)"
                                class="inline-block bg-purple-600 hover:bg-purple-700 text-white px-3 py-2 rounded-lg text-sm font-semibold transition-colors duration-300 w-full"
                                >
                                💬 فیدباک پڕبکەوە
                                </Link>
                                <div v-else class="bg-green-100 text-green-700 px-3 py-2 rounded-lg text-sm font-semibold text-center w-full border-2 border-green-300">
                                ✅ فیدباکراوە
                                </div>

                            </div>
                        </div>
                    </template>


                    <div v-else
                        class="sm:col-span-2 md:col-span-3 xl:col-span-6 text-center text-red-600 font-semibold py-12 px-4 rounded-lg border-2 border-dashed border-red-300 bg-red-50 text-base">
                        ⚠️ هیچ بابەتێک بۆ پۆلەکەت تۆمارنەکراوە
                    </div>
                </div>
            </div>


        </div>
    </AppLayout>
</template>
