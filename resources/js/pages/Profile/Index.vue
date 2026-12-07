<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link } from '@inertiajs/vue3';

// Props passed from controller
const props = defineProps({
  user: Object,
  student: Object, // may be null if not a student
});
</script>

<template>
  <Layout>
    <div class="max-w-3xl mx-auto bg-white p-6 rounded-lg shadow-md mt-10" dir="rtl">
      <!-- Header -->
      <div class="flex justify-between items-center border-b pb-4">
        <h2 class="text-lg md:text-2xl font-bold text-gray-700">پڕۆفایل</h2>
        <Link
          :href="route('profile.edit')"
          class="flex items-center border-2 border-blue-600 text-blue-600 px-4 py-2 rounded-lg shadow hover:bg-blue-600 hover:text-white transition"
        >
          <span class="ml-2 text-xs md:text-base font-semibold">پڕۆفایل</span>
          <svg
            class="w-5 h-5 fill-current"
            aria-hidden="true"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 512 512"
          >
            <path
              fill="currentColor"
              d="M362.7 19.3c6.2-6.2 16.4-6.2 22.6 0l48 48c6.2 6.2 6.2 16.4 0 22.6L211 312 136 320l8-75L362.7 19.3zM496 144L368 16l48-48c18.7-18.7 49.1-18.7 67.9 0l48 48c18.7 18.7 18.7 49.1 0 67.9L496 144zM0 416v96h96l284-284-96-96L0 416z"
            />
          </svg>
        </Link>
      </div>

      <!-- Profile Details -->
      <div class="flex items-center justify-between mt-6 w-full">
        <div class="w-full flex flex-wrap justify-between items-center gap-4">
          <!-- Name -->
          <div class="flex items-center">
            <label class="text-gray-700 font-semibold text-sm md:text-xl">ناو :</label>
            <span class="text-gray-700 font-bold text-sm md:text-lg ml-2">{{ props.user.name }}</span>
          </div>

          <!-- Email or Serial -->
          <div class="flex items-center">
            <template v-if="props.student">
              <label class="text-gray-700 font-semibold text-sm md:text-xl">ژمارەی سڕیاڵ :</label>
              <span class="text-gray-700 font-bold text-sm md:text-lg ml-2">{{ props.student.serial_number }}</span>
            </template>
            <template v-else>
              <label class="text-gray-700 font-semibold text-sm md:text-xl">ئیمەیڵ :</label>
              <span class="text-gray-700 font-bold text-sm md:text-lg ml-2">{{ props.user.email }}</span>
            </template>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
