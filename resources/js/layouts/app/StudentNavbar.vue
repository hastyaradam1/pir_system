<script setup lang="ts">
import { ref, computed } from 'vue';
import { Link, usePage, router } from '@inertiajs/vue3';
import { Inertia } from '@inertiajs/inertia';
import { route } from 'ziggy-js'

const page = usePage();
const user = page.props.auth?.user || null;
const allow_student_show_marks = page.props.allow_student_show_marks || 0;
const allow_show_result = page.props.allow_show_result || 0;
const allow_student_show_results = page.props.allow_student_show_results || 0;
const future_stage_enabled = page.props.future_stage_enabled || 0;
const student = page.props.student || null;

// Department filter
const departments = computed(() => (page.props as any).departments || [])
const selectedDepartmentId = computed(() => (page.props as any).selected_department_id as number | null)


console.log(student);




// Dropdown & mobile menu state
const profileDropdown = ref(false);
const mobileMenu = ref(false);

// Functions
const toggleProfileDropdown = () => profileDropdown.value = !profileDropdown.value;
const toggleMobileMenu = () => mobileMenu.value = !mobileMenu.value;

const logout = (event: Event) => {
  event.preventDefault();
  Inertia.post(route('logout'));
};
</script>

<template>
  <div dir="ltr" class="bg-blue-800 fixed top-0 left-0 right-0 h-16 flex items-center px-4 sm:px-6 shadow z-50">


    <!-- Left side: Profile -->
    <div class="mr-auto relative text-white" v-if="user">
      <div @click.stop="toggleProfileDropdown" class="flex items-center cursor-pointer select-none">
        <p class="text-sm font-semibold leading-none">{{ user.name }}</p>
        <span class="ml-1 text-gray-200">▼</span>
      </div>
      <div v-show="profileDropdown"
        class="absolute bg-blue-700 rounded-b shadow-lg mt-4 w-40 left-0 z-50 text-right border border-blue-600">
        <div class="px-4 py-3 border-b border-blue-600">
          <Link :href="route('profile')" class="block text-gray-200 hover:text-white font-semibold mb-2">
            👤 پرۆفایل
          </Link>
          <button @click="logout" class="w-full text-right text-gray-200 hover:text-white font-semibold">
            🛑 چوونەدەروە
          </button>
        </div>
      </div>
    </div>


    <!-- Right side: Nav links & Logo -->
    <div class="flex items-center text-white ml-auto">

      <!-- Nav Links for large screens -->
      <div class="hidden sm:flex space-x-4 space-x-reverse mr-4">
        <Link v-if="allow_student_show_results == 1 && allow_show_result == 1 && student?.library_status == 1 && student?.accounting_status == 1" :href="route('student.result')"
          class="block py-2 text-gray-200 font-semibold hover:text-white">
          📝 کارتی ئەنجامەکان
        </Link>
        <Link v-if="allow_student_show_results == 1 && allow_show_result == 0 && user?.student_class_id !== 10 "
          :href="route('student.feedback')" class="block py-2 text-gray-200 font-semibold hover:text-white">
          فیدباک بکە
        </Link>
        <p v-if="allow_student_show_results == 1 && allow_show_result == 1 && user?.student_class_id !== 10 && student?.library_status == 1 && student?.accounting_status ==0" class="block py-2 text-gray-200 font-semibold hover:text-white">
          🚫  ژمێریاری (ناچالاکە)
        </p>
        <p v-if="allow_student_show_results == 1 && allow_show_result == 1 && user?.student_class_id !== 10 && student?.library_status == 0 && student?.accounting_status ==1" class="block py-2 text-gray-200 font-semibold hover:text-white">
          🚫  کتێبخانە (ناچالاکە)
        </p>
        <p v-if="allow_student_show_results == 1 && allow_show_result == 1 && user?.student_class_id !== 10 && student?.library_status == 0 && student?.accounting_status ==0" class="block py-2 text-gray-200 font-semibold hover:text-white">
          🚫  ژمێریاری و کتێبخانە (ناچالاکە)
        </p>

        <Link v-if="user?.student_class_id == 3 && future_stage_enabled == 1" :href="route('student.future-stage.create')"
          class="flex items-center text-md font-semibold hover:text-white">
          هەڵبژاردنی قۆناغ
        </Link>
        <Link :href="route('student.fees')" class="flex items-center text-md font-semibold hover:text-white">
          💰 پارەدانەکان
        </Link>
        <Link v-if="user?.student_class_id !== 10" :href="route('student.subjects')"
          class="flex items-center text-md mx-4 font-semibold hover:text-white">
          📚 بابەتەکان
        </Link>
        <Link v-if="user?.student_class_id !== 10 && allow_student_show_marks == 1 && allow_show_result == 1" :href="route('student.marks')"
          class="flex items-center mx-3 text-md font-semibold hover:text-white">
          🎯40 نمرەکان
        </Link>
        <Link v-if="user?.student_class_id !== 10 && allow_student_show_marks == 1 && allow_show_result == 0" :href="route('student.feedback')"
          class="flex items-center mx-3 text-md font-semibold hover:text-white">
          📝 فیدباک 
        </Link>
      </div>

      <!-- Logo and Title -->
      <Link :href="route('home')"
        class="flex items-center space-x-2 ml-5 space-x-reverse hover:text-gray-300 transition">
        <p class="hidden sm:block font-semibold tracking-wide text-white">پەیمانگەی ڕانیەی ناحکومی
        </p>
        <img src="/images/logo/images.png" alt="Logo" class="w-8 h-8 ml-1 rounded-full hover:opacity-80" />
      </Link>

      <!-- Hamburger for small screens -->
      <button @click="toggleMobileMenu" class="sm:hidden p-2 ml-2 bg-gray-800 rounded text-white" type="button"
        aria-label="Toggle menu">
        ☰
      </button>
    </div>
  </div>

  <!-- Mobile menu -->
  <div v-show="mobileMenu" class="sm:hidden bg-blue-600 fixed top-16 right-0 left-0 z-40 px-4 py-2 text-right">
        <Link v-if="allow_student_show_results == 1 && allow_show_result == 1 && student?.library_status == 1 && student?.accounting_status == 1" :href="route('student.result')"
          class="block py-2 text-gray-200 font-semibold hover:text-white">
          📝 کارتی ئەنجامەکان
        </Link>
        <Link v-if="allow_student_show_results == 1 && allow_show_result == 0 && user?.student_class_id !== 10 "
          :href="route('student.feedback')" class="block py-2 text-gray-200 font-semibold hover:text-white">
          فیدباک بکە
        </Link>
        <p v-if="allow_student_show_results == 1 && allow_show_result == 1 && user?.student_class_id !== 10 && student?.library_status == 1 && student?.accounting_status ==0" class="block py-2 text-gray-200 font-semibold hover:text-white">
          🚫  ژمێریاری (ناچالاکە)
        </p>
        <p v-if="allow_student_show_results == 1 && allow_show_result == 1 && user?.student_class_id !== 10 && student?.library_status == 0 && student?.accounting_status ==1" class="block py-2 text-gray-200 font-semibold hover:text-white">
          🚫  کتێبخانە (ناچالاکە)
        </p>
        <p v-if="allow_student_show_results == 1 && allow_show_result == 1 && user?.student_class_id !== 10 && student?.library_status == 0 && student?.accounting_status ==0" class="block py-2 text-gray-200 font-semibold hover:text-white">
          🚫  ژمێریاری و کتێبخانە (ناچالاکە)
        </p>
    <Link v-if="user?.student_class_id == 3 && future_stage_enabled == 1" :href="route('student.future-stage.create')"
      class="block py-2 text-gray-200 font-semibold hover:text-white">
      هەڵبژاردنی قۆناغ
    </Link>
    <Link :href="route('student.fees')" class="block py-2 text-gray-200 font-semibold hover:text-white">
      💰 پارەدانەکان
    </Link>
    <Link v-if="user?.student_class_id !== 10" :href="route('student.subjects')"
      class="block py-2 text-gray-200 font-semibold hover:text-white">
      📚 بابەتەکان
    </Link>
    <Link v-if="user?.student_class_id !== 10 && allow_student_show_marks == 1 && allow_show_result == 1" :href="route('student.marks')"
      class="block py-2 text-gray-200 font-semibold hover:text-white">
      🎯40 نمرەکان
    </Link>
    <Link v-if="user?.student_class_id !== 10 && allow_student_show_marks == 1 && allow_show_result == 0" :href="route('student.feedback')"
      class="block py-2 text-gray-200 font-semibold hover:text-white">
      📝 فیدباک 
    </Link>

  </div>
  <!-- Main content -->
  <main class="flex-1 p-4 mt-10">
    <slot />
  </main>
</template>
