<script setup>
import { ref } from 'vue'
import Layout from '@/layouts/AppLayout.vue'
import { Link, usePage } from '@inertiajs/vue3'

const props = defineProps({
  student: Object
})
</script>
<template>
  <Layout>
    <div class="roles p-4" dir="rtl">

      <!-- Header -->
      <div class="flex items-center justify-between my-3">
        <div>
          <h2 class="text-gray-700 text-lg md:text-2xl uppercase font-bold">زانیاری خوێندکار</h2>
        </div>
        <div class="flex flex-wrap items-center">
          <Link :href="route('student.index')" class="bg-gray-700 text-white text-base uppercase py-2 px-4 flex items-center rounded">
            <span class="font-semibold">↩️</span>
          </Link>
        </div>
      </div>

      <!-- Student Info and Subjects -->
      <div class="mt-8 bg-white rounded">
<div class="flex flex-no-wrap justify-between overflow-x-auto">


          <!-- Right: Personal Info -->
          <div class="w-full sm:w-1/2 ml-2 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div class="flex items-center text-xs md:text-base mb-4">
                <label class="w-1/4 text-gray-500 font-bold text-right pr-4">ناو :</label>
                <span class="w-3/4 text-gray-600 font-bold">{{ student.name }}</span>
              </div>
              <div class="flex items-center text-xs md:text-base mb-4">
                <label class="w-1/4 text-gray-500 font-bold text-right pr-4">ڕەگەز :</label>
                <span class="w-3/4 text-gray-600 font-bold">
                  {{ student.gender === 'male' ? 'ڕەگەزی نێر' : 'ڕەگەزی مێ' }}
                </span>
              </div>
              <div class="flex items-center text-xs md:text-base mb-4">
                <label class="w-1/4 text-gray-500 font-bold text-right pr-4">قۆناغ :</label>
                <span class="w-3/4 text-gray-600 font-bold">{{ student.class.class_name }}</span>
              </div>
              <div class="flex items-center text-xs md:text-base mb-4">
                <label class="w-1/4 text-gray-500 font-bold text-right pr-4">گرووپ :</label>
                <span class="w-3/4 text-gray-600 font-bold">{{ student.group }}</span>
              </div>
              <div class="flex items-center text-xs md:text-base mb-4">
                <label class="w-1/4 text-gray-500 font-bold text-right pr-4">سڕیاڵ :</label>
                <span class="w-3/4 text-gray-600 font-bold">{{ student.serial_number ?? 'نازانراو' }}</span>
              </div>
              <div class="flex items-center text-xs md:text-base mb-4">
                <label class="w-1/4 text-gray-500 font-bold text-right pr-4">ژمارەی مۆبایل :</label>
                <span class="w-3/4 text-gray-600 font-bold">{{ student.phone_number ?? 'نازانراو' }}</span>
              </div>
              <div class="flex items-center text-xs md:text-base mb-4">
                <label class="w-1/4 text-gray-500 font-bold text-right pr-4">ژمارەی تۆمار :</label>
                <span class="w-3/4 text-gray-600 font-bold">{{ student.zh_tomar ?? 'نازانراو' }}</span>
              </div>
            </div>
          </div>

          <!-- Left: Subjects -->
          <div class="w-full sm:w-1/2 mr-2 mb-6 text-xs md:text-base">
            <div class="flex items-center bg-gray-600">
              <div class="w-1/3 text-right text-white py-2 px-4 font-semibold">کۆدی بابەت</div>
              <div class="w-1/3 text-right text-white py-2 px-4 font-semibold">بابەت</div>
              <div class="w-1/3 text-right text-white py-2 px-4 font-semibold">مامۆستا</div>
            </div>

            <div v-for="subject in student.class.subjects" :key="subject.id" class="flex items-center justify-between border border-gray-200 mb-px">
              <div class="w-1/3 text-right text-gray-600 py-2 px-4 font-medium">{{ subject.subject_code }}</div>
              <div class="w-1/3 text-right text-gray-600 py-2 px-4 font-medium">{{ subject.name }}</div>
              <div class="w-1/3 text-right text-gray-600 py-2 px-4 font-medium">{{ subject.teacher.user.name }}</div>
            </div>
          </div>

        </div>
      </div>

    </div>
  </Layout>
</template>
