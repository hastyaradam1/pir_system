<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue'
import { Link, usePage, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { Inertia } from '@inertiajs/inertia'
import { AppPageProps } from '@/types'

const page = usePage<AppPageProps>()
const user = page.props.auth.user

// Normalize roles to an array
const roles = computed(() => {
  if (!user) return []
  return Array.isArray(user.role) ? user.role.map((r: any) => r.name) : [user.role]
})

const dropdownOpen = ref(false)
const sidebarOpen = ref(true) // default, will be overridden by saved value

const SIDEBAR_KEY = 'sidebarOpen' 

function logout() {
  Inertia.post(route('logout'))
}

// Sidebar links grouped by category
const adminGroups = [
  {
    title: 'سەرەکی',
    links: [
      { name: 'داشبۆرد', icon: '🏠', route: 'home' }
    ]
  },
  {
    title: 'کاروباری خوێندن & خوێندکاران',
    links: [
      { name: 'بەشەکان', icon: '🏢', route: 'department.index' },
      { name: 'قۆناغەکان', icon: '🏫', route: 'classes.index' },
      { name: 'بابەتەکان', icon: '📚', route: 'subject.index' },
      { name: 'مامۆستاکان', icon: '👨‍🏫', route: 'teacher.index' },
      { name: 'فایلەکان', icon: '📁', route: 'admin.teacher-uploads.index' },
      { name: 'خوێندکارەکان', icon: '🎓', route: 'student.index' },
      { name: 'باجی قۆناغی ١', icon: '🪪', route: 'admin.student-badges.index' },
      { name: 'هەڵبژاردنی قۆناغ', icon: '🎓', route: 'admin.future-stage-choices.index' },
      { name: 'ئەستۆپاکی', icon: '⚙️', route: 'student.status' }
    ]
  },
  {
    title: 'نمرە & تاقیکردنەوەکان',
    links: [
      { name: 'نمرەکان', icon: '📝', route: 'admin.marks.subjects_marks' },
      { name: 'کارتەکان', icon: '📑', route: 'admin.students.results' },
      { name: 'عبورەکان', icon: '🔄', route: 'admin.fail_subjects.index' },
      { name: 'ژوورەکان', icon: '🏠', route: 'room-allocation.index' },
      { name: 'خشتەی تاقیکردنەوەکان', icon: '📅', route: 'exam-schedule.index' },
      { name: 'نەهاتنی تاقیکردنەوەکان', icon: '📋', route: 'exam-absence.index' }
    ]
  },
  {
    title: 'ئامادەبوون & مۆڵەتەکان',
    links: [
      { name: 'مۆڵەت پێدان', icon: '🗓️', route: 'admin.present.index' },
      { name: 'ئاماری نەهاتووەکان', icon: '📊', route: 'admin.attendance.index' },
      { name: 'ئاماری مامۆستایان', icon: '🧑‍🏫', route: 'admin.attendance.teacher.show' },
      { name: 'ئاگاداری خوێندکاران', icon: '⚠️', route: 'admin.student.report' }
    ]
  },
  {
    title: 'سیستەم & ڕێکخستنەکان',
    links: [
      { name: 'ڕۆڵەکان & بەکارهێنەر', icon: '🔖', route: 'assignrole.index' },
      { name: 'ڕۆڵەکان & ڕێگەێپدان', icon: '⚙️', route: 'roles-permissions' },
      { name: 'ڕێکخستنەکان', icon: '🛠️', route: 'admin.settings.index' }
    ]
  }
]

const superadminGroups = [
  {
    title: 'سەرەکی',
    links: [
      { name: 'داشبۆرد', icon: '🏠', route: 'home' }
    ]
  },
  {
    title: 'کاروباری خوێندن & خوێندکاران',
    links: [
      { name: 'بەشەکان', icon: '🏢', route: 'department.index' },
      { name: 'قۆناغەکان', icon: '🏫', route: 'classes.index' },
      { name: 'بابەتەکان', icon: '📚', route: 'subject.index' },
      { name: 'مامۆستاکان', icon: '👨‍🏫', route: 'teacher.index' },
      { name: 'فایلەکان', icon: '📁', route: 'admin.teacher-uploads.index' },
      { name: 'نەنێردراوەکان', icon: '⚠️', route: 'admin.teacher-uploads.missing' },
      { name: 'خوێندکارەکان', icon: '🎓', route: 'student.index' },
      { name: 'باجی قۆناغی ١', icon: '🪪', route: 'admin.student-badges.index' },
      { name: 'هەڵبژاردنی قۆناغ', icon: '🎓', route: 'admin.future-stage-choices.index' },
      { name: 'ئەستۆپاکی', icon: '⚙️', route: 'student.status' }
    ]
  },
  {
    title: 'نمرە & تاقیکردنەوەکان',
    links: [
      { name: 'نمرەکان', icon: '📝', route: 'admin.marks.subjects_marks' },
      { name: 'کارتەکان', icon: '📑', route: 'admin.students.results' },
      { name: 'عبورەکان', icon: '🔄', route: 'admin.fail_subjects.index' },
      { name: 'فیدباک', icon: '📊', route: 'admin.feedback.index' },
      { name: 'ژوورەکان', icon: '🏠', route: 'room-allocation.index' },
      { name: 'خشتەی تاقیکردنەوەکان', icon: '📅', route: 'exam-schedule.index' },
      { name: 'نەهاتنی تاقیکردنەوەکان', icon: '📋', route: 'exam-absence.index' }
    ]
  },
  {
    title: 'ئامادەبوون & مۆڵەتەکان',
    links: [
      { name: 'مۆڵەت پێدان', icon: '🗓️', route: 'admin.present.index' },
      { name: 'ئاماری نەهاتووەکان', icon: '📊', route: 'admin.attendance.index' },
      { name: 'ئاماری مامۆستایان', icon: '👨‍🏫', route: 'admin.attendance.teacher.show' },
      { name: 'ئاگاداری خوێندکاران', icon: '⚠️', route: 'admin.student.report' }
    ]
  },
  {
    title: 'کاروباری دارایی',
    links: [
      { name: 'خەرجییەکان', icon: '💸', route: 'expenses.index' },
      { name: 'قیستی خوێندکاران', icon: '💰', route: 'student_fees.index' },
      { name: 'قیستی تایبەت', icon: '🎓', route: 'student_free_fees.index' },
      { name: 'خوێندکارە دەرچووەکان', icon: '👨‍🎓', route: 'student_graduations.index' }
    ]
  },
  {
    title: 'سیستەم & ڕێکخستنەکان',
    links: [
      { name: 'ڕۆڵەکان & بەکارهێنەر', icon: '🔖', route: 'assignrole.index' },
      { name: 'ڕۆڵەکان & ڕێگەێپدان', icon: '⚙️', route: 'roles-permissions' },
      { name: 'ڕێکخستنەکان', icon: '🛠️', route: 'admin.settings.index' }
    ]
  }
]

const adminstrationGroups = [
  {
    title: 'سەرەکی',
    links: [
      { name: 'داشبۆرد', icon: '🏠', route: 'home' }
    ]
  },
  {
    title: 'ئامادەبوون & مۆڵەتەکان',
    links: [
      { name: 'نەهاتنی تاقیکردنەوەکان', icon: '📋', route: 'exam-absence.index' },
      { name: 'مۆڵەت پێدان', icon: '🗓️', route: 'admin.present.index' },
      { name: 'ئاماری نەهاتووەکان', icon: '📊', route: 'admin.attendance.index' },
      { name: 'ئاگاداری خوێندکاران', icon: '⚠️', route: 'admin.student.report' }
    ]
  }
]

const accountantGroups = [
  {
    title: 'سەرەکی',
    links: [
      { name: 'داشبۆرد', icon: '🏠', route: 'home' }
    ]
  },
  {
    title: 'کاروباری دارایی',
    links: [
      { name: 'خەرجییەکان', icon: '💸', route: 'expenses.index' },
      { name: 'قیستی خوێندکاران', icon: '💰', route: 'student_fees.index' },
      { name: 'قیستی تایبەت', icon: '🎓', route: 'student_free_fees.index' },
      { name: 'خوێندکارە دەرچووەکان', icon: '👨‍🎓', route: 'student_graduations.index' }
    ]
  },
  {
    title: 'کاروباری خوێندن & خوێندکاران',
    links: [
      { name: 'ئەستۆپاکی', icon: '⚙️', route: 'student.status' },
      { name: 'ڕاپۆرتی فایلەکان', icon: '📊', route: 'admin.teacher-uploads.report' }
    ]
  }
]

// Only show sidebar if Admin or Accountant
const hasSidebar = computed(
  () =>
    roles.value.includes('Admin') ||
    roles.value.includes('Accountant') ||
    roles.value.includes('Administration') ||
    roles.value.includes('SuperAdmin'),
)

const groupedLinks = computed(() => {
  if (roles.value.includes('Admin')) return adminGroups
  if (roles.value.includes('Administration')) return adminstrationGroups
  if (roles.value.includes('Accountant')) return accountantGroups
  if (roles.value.includes('SuperAdmin')) return superadminGroups
  return []
})

const logoUrl = '/images/logo/images.png'
const siteName = 'پەیمانگەی ڕانیەی ناحکومی'

// Department filter
const departments = computed(() => page.props.nav_departments as any[] || [])
const selectedDepartmentId = computed(() => page.props.selected_department_id as number | null)

function changeDepartment(event: Event) {
  const target = event.target as HTMLSelectElement
  const value = target.value
  router.post(route('set.department'), {
    department_id: value === '' ? null : value,
  }, {
    preserveState: true,
    preserveScroll: true,
  })
}

// Close dropdown when clicking outside
function handleClickOutside(event: MouseEvent) {
  const dropdown = document.querySelector('.dropdown')
  if (dropdown && !dropdown.contains(event.target as Node)) {
    dropdownOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)

  // 1) Restore saved sidebar state (if exists)
  const saved = localStorage.getItem(SIDEBAR_KEY)
  if (saved !== null) {
    sidebarOpen.value = JSON.parse(saved)
  } else {
    // 2) If no saved value, apply your default rule
    if (window.innerWidth < 640) {
      sidebarOpen.value = false
    }
  }
})

// Save state on every change (so refresh keeps it)
watch(sidebarOpen, (val) => {
  localStorage.setItem(SIDEBAR_KEY, JSON.stringify(val))
})

onBeforeUnmount(() => document.removeEventListener('click', handleClickOutside))
</script>

<template>
  <div class="flex min-h-screen" dir="rtl">
    <!-- Overlay for mobile only -->
    <div
      v-if="sidebarOpen && hasSidebar"
      @click="sidebarOpen = false"
      class="fixed inset-0 bg-opacity-50 z-30 sm:hidden"
    ></div>

    <!-- Sidebar with Toggle Arrow -->
    <aside
      v-if="user && hasSidebar"
      class="fixed top-16 right-0 bottom-0 bg-gray-200 shadow z-40 transition-all duration-300 overflow-y-auto"
      :class="[
        sidebarOpen ? 'w-55' : 'w-0 sm:w-20',
        'transform sm:translate-x-0',
        sidebarOpen ? 'translate-x-0' : 'translate-x-full',
      ]"
    >
      <div class="flex justify-between">
        <!-- Toggle Arrow Button (Desktop Only) -->
        <button
          @click="sidebarOpen = !sidebarOpen"
          class="hidden sm:flex absolute left-3 top-2 bo w-10 h-10 bg-blue-900 hover:bg-blue-800 text-white items-center justify-center rounded-md shadow-lg transition-all duration-300 z-50"
        >
          <span class="text-base transition-transform duration-300">
            {{ sidebarOpen ? '▶' : '◀' }}
          </span>
        </button>

        <h1 v-if="sidebarOpen" class="p-2 mx-2 border-b border-amber-900 rounded-md text-xl">
          لیستی پەڕەکان
        </h1>
      </div>

      <div v-if="!sidebarOpen" class="mt-14"></div>

      <div class="px-2 pb-10">
        <div v-for="(group, gIdx) in groupedLinks" :key="group.title" class="mb-2">
          <!-- Divider or Group Title -->
          <div v-if="group.links.length > 0">
            <h2 v-show="sidebarOpen" class="text-xs font-bold text-blue-900/60 uppercase tracking-wider px-3 mb-2 mt-4">
              {{ group.title }}
            </h2>
            <hr v-show="!sidebarOpen && gIdx > 0" class="my-3 border-gray-400/50" />
            
            <Link
              v-for="link in group.links"
              :key="link.route"
              :href="route(link.route)"
              :title="link.name"
              class="flex items-center text-black py-1.5 hover:text-blue-700 rounded transition"
              :class="sidebarOpen ? 'px-3' : 'justify-center px-2'"
            >
              <span
                class="text-lg border-2 bg-white hover:bg-gray-600 p-1 border-gray-500 rounded-lg flex items-center justify-center"
                :class="sidebarOpen ? 'ml-3' : ''"
                >{{ link.icon }}</span>
              <span v-show="sidebarOpen" class="font-semibold text-sm whitespace-nowrap">{{ link.name }}</span>
            </Link>
          </div>
        </div>
      </div>
    </aside>

    <div
      :class="[
        'flex-1 min-w-0 w-full flex flex-col transition-all duration-300',
        hasSidebar ? (sidebarOpen ? 'sm:mr-50 mt-16' : 'sm:mr-18 mt-16') : 'mt-16',
      ]"
    >
      <!-- Navbar -->
      <nav
        class="fixed top-0 left-0 right-0 h-16 bg-blue-900 flex items-center justify-between px-4 sm:px-6 shadow z-50"
      >
        <div class="flex items-center gap-1 sm:gap-2">
          <!-- Mobile Menu Button (Only on Mobile) -->
          <button
            v-if="user && hasSidebar"
            @click="sidebarOpen = !sidebarOpen"
            class="sm:hidden p-1 bg-gray-800 hover:bg-gray-700 text-white rounded transition"
          >
            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                v-if="!sidebarOpen"
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M4 6h16M4 12h16M4 18h16"
              />
              <path
                v-else
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M6 18L18 6M6 6l12 12"
              />
            </svg>
          </button>

          <Link :href="route('home')" class="flex items-center space-x-2 mr-2 hover:text-gray-300 transition">
            <img :src="logoUrl" alt="Logo" class="w-10 h-10 rounded-full" />
            <span class="hidden md:block text-white mr-3 font-semibold">{{ siteName }}</span>
          </Link>

          <!-- Department Filter Dropdown (Hidden for Students and Teachers) -->
          <div v-if="user && !user.role?.includes('Student') && !user.role?.includes('Teacher')" class="mr-1 sm:mr-2">
            <select
              :value="selectedDepartmentId ?? ''"
              @change="changeDepartment"
              class="bg-blue-800 text-white border border-blue-600 rounded px-1 sm:px-3 py-1 text-xs sm:text-sm sm:py-1.5 focus:outline-none focus:ring-2 focus:ring-blue-400 cursor-pointer truncate"
            >
              <option
                v-for="dept in departments"
                :key="dept.id"
                :value="dept.id"
              >
                {{ dept.name }}
              </option>
            </select>
          </div>
        </div>

        <!-- User dropdown -->
        <div v-if="user" class="relative dropdown">
          <div
            class="flex items-center cursor-pointer hover:bg-blue-800 rounded px-1 sm:px-3 py-1 sm:py-2 transition"
            @click="dropdownOpen = !dropdownOpen"
          >
            <p class="text-white text-xs sm:text-sm md:text-base leading-none mr-1 sm:mr-2 truncate max-w-[80px] sm:max-w-none">{{ user.name }}</p>
            <svg
              class="w-4 h-4 text-gray-200 transition-transform duration-200"
              :class="dropdownOpen ? 'rotate-180' : ''"
              fill="none"
              stroke="currentColor"
              viewBox="0 0 24 24"
            >
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
          </div>

          <div
            v-show="dropdownOpen"
            class="absolute shadow-lg rounded-lg left-0 mt-2 w-40 bg-white border border-gray-200 z-50 overflow-hidden"
          >
            <div class="py-1">
              <Link :href="route('profile')" class="flex items-center px-4 py-2 text-gray-700 hover:bg-blue-50 transition">
                <span class="ml-2 text-lg">👤</span>
                <span>پرۆفایل</span>
              </Link>

              <button
                @click.prevent="logout"
                class="flex items-center px-4 py-2 w-full text-gray-700 hover:bg-red-50 hover:text-red-600 transition"
              >
                <span class="ml-2 text-lg">🛑</span>
                <span>چوونەدەروە</span>
              </button>
            </div>
          </div>
        </div>
      </nav>

      <!-- Main content -->
      <main class="flex-1 min-w-0 w-full p-2 sm:p-4" dir="rtl">
        <slot />
      </main>
    </div>
  </div>
</template>
