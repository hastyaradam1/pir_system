<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { ref, computed, watch } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

// Props from controller
const props = defineProps({
  teacher: Object,
  subjects: Object,
  disable: Boolean,
  allowExamPapers: {
    type: Boolean,
    default: true,
  },
});

const toastOptions = {
  rtl: true,
  position: 'top-left',
};

const page = usePage();
watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success, toastOptions);
    if (flash?.errors) toast.error(flash.errors, toastOptions);
    if (flash?.warning) toast.warning(flash.warning, toastOptions);
  },
  { deep: true, immediate: true }
);

// Persist Table / Card view mode in localStorage (default: 'table')
const VIEW_MODE_KEY = 'teacher_subjects_view_mode';

function getSavedViewMode() {
  if (typeof window === 'undefined') return 'table';
  try {
    const saved = window.localStorage.getItem(VIEW_MODE_KEY);
    if (saved === 'table' || saved === 'grid') return saved;
  } catch {
    // Fallback to default if storage is unavailable
  }
  return 'table';
}

const viewMode = ref(getSavedViewMode());

function setViewMode(mode) {
  viewMode.value = mode;
  if (typeof window === 'undefined') return;
  try {
    window.localStorage.setItem(VIEW_MODE_KEY, mode);
  } catch {
    // Ignore storage write errors
  }
}

const selectedSubjects = ref([]);

// Subtle rotating accent palettes for card view
const cardAccents = [
  { bar: 'from-indigo-500 to-blue-500' },
  { bar: 'from-emerald-500 to-teal-500' },
  { bar: 'from-violet-500 to-purple-500' },
  { bar: 'from-sky-500 to-cyan-500' },
  { bar: 'from-amber-500 to-orange-500' },
  { bar: 'from-rose-500 to-pink-500' },
];

const getAccent = (index) => cardAccents[index % cardAccents.length];

const rawSubjects = computed(() => props.subjects?.data ?? []);

const allSubjectIds = computed(() => rawSubjects.value.map((s) => s.id));

const isAllSelected = computed(
  () =>
    allSubjectIds.value.length > 0 &&
    selectedSubjects.value.length === allSubjectIds.value.length
);

function toggleSelectAll() {
  if (isAllSelected.value) {
    selectedSubjects.value = [];
  } else {
    selectedSubjects.value = [...allSubjectIds.value];
  }
}

function toggleSubjectSelection(subjectId) {
  const index = selectedSubjects.value.indexOf(subjectId);
  if (index === -1) {
    selectedSubjects.value.push(subjectId);
  } else {
    selectedSubjects.value.splice(index, 1);
  }
}

function clearSelection() {
  selectedSubjects.value = [];
}

function takeJointAttendance() {
  if (selectedSubjects.value.length < 2) {
    toast.error('پێویستە لانی کەم دوو بابەت هەڵبژێریت بۆ ئامادەبوونی هاوبەش', toastOptions);
    return;
  }

  const query = selectedSubjects.value.map((id) => `subjects[]=${id}`).join('&');
  window.location.href = route('teacher.joint.attendance.create') + '?' + query;
}

function takeJointQuiz() {
  if (selectedSubjects.value.length < 2) {
    toast.error('پێویستە لانی کەم دوو بابەت هەڵبژێریت بۆ کویزی هاوبەش', toastOptions);
    return;
  }

  const query = selectedSubjects.value.map((id) => `subjects[]=${id}`).join('&');
  window.location.href = route('teacher.joint.quizzes.create') + '?' + query;
}
</script>

<template>
  <Layout>
    <div
      dir="rtl"
      class="min-h-screen bg-gradient-to-b from-slate-50 via-slate-50 to-indigo-50/30 pb-24 text-right"
    >
      <div class="max-w-[1480px] mx-auto px-4 sm:px-6 lg:px-8 py-3 sm:py-4">
        <!-- Hero Header Banner -->
        <div
          class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-l from-slate-900 via-indigo-950 to-slate-900 p-4 sm:p-5 shadow-lg shadow-indigo-950/15 mb-3"
        >
          <!-- Decorative Ambient Glows -->
          <div
            class="pointer-events-none absolute -top-24 start-1/4 h-64 w-64 rounded-full bg-indigo-500/20 blur-3xl"
          ></div>
          <div
            class="pointer-events-none absolute -bottom-24 end-10 h-56 w-56 rounded-full bg-sky-400/15 blur-3xl"
          ></div>

          <div
            class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4"
          >
            <!-- Teacher & Page Title -->
            <div class="flex items-center gap-3.5">
              <div
                class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 flex items-center justify-center text-2xl sm:text-3xl shadow-inner shrink-0"
              >
                👨‍🏫
              </div>
              <div class="min-w-0">
                <div class="flex items-center gap-2.5 flex-wrap">
                  <h1 class="text-white font-extrabold text-2xl sm:text-3xl leading-tight">
                    لیستی بابەتەکان
                  </h1>
                  <span
                    v-if="rawSubjects.length"
                    class="inline-flex items-center gap-1.5 bg-indigo-400/20 text-indigo-100 border border-indigo-300/25 text-sm font-bold px-3 py-0.5 rounded-full backdrop-blur-sm"
                  >
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    {{ rawSubjects.length }} بابەت
                  </span>
                </div>
                <p class="text-slate-300 text-base sm:text-lg mt-1 flex items-center gap-1.5 truncate">
                  <span class="text-slate-400">مامۆستا:</span>
                  <span class="text-white font-semibold truncate">
                    {{ props.teacher?.user?.name }}
                  </span>
                </p>
              </div>
            </div>

            <!-- Global Quick Links -->
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5">
              <Link
                :href="route('teacher.plans.index')"
                class="inline-flex items-center justify-center gap-2 bg-white/10 hover:bg-white text-white hover:text-indigo-950 border border-white/15 backdrop-blur-md text-sm sm:text-base font-semibold px-4 py-2 rounded-xl transition-all duration-200 active:scale-[0.98]"
              >
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
                <span>ناونیشانی وانەکان</span>
              </Link>

              <Link
                :href="route('teacher.uploads.index')"
                class="inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm sm:text-base font-semibold px-4 py-2 rounded-xl shadow-md shadow-emerald-950/20 transition-all duration-200 active:scale-[0.98]"
              >
                <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                <span>بارکردنی فایلەکان</span>
              </Link>
            </div>
          </div>
        </div>

        <!-- Main Subjects Content -->
        <template v-if="rawSubjects.length > 0">
          <!-- Compact Table / Card View Switcher Only (Tablet & Desktop md+) -->
          <div class="hidden md:flex items-center justify-end mb-3">
            <div class="inline-flex items-center bg-white p-1 rounded-xl border border-slate-200/90 shadow-sm">
              <button
                type="button"
                @click="setViewMode('table')"
                :class="[
                  'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-sm font-semibold transition cursor-pointer',
                  viewMode === 'table'
                    ? 'bg-indigo-600 text-white shadow-sm'
                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
                ]"
              >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18M3 6h18M3 18h18" />
                </svg>
                خشتە
              </button>
              <button
                type="button"
                @click="setViewMode('grid')"
                :class="[
                  'inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-sm font-semibold transition cursor-pointer',
                  viewMode === 'grid'
                    ? 'bg-indigo-600 text-white shadow-sm'
                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
                ]"
              >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                کارت
              </button>
            </div>
          </div>

          <!-- TABLE VIEW (md+ when viewMode === 'table') -->
          <div
            v-if="viewMode === 'table'"
            class="hidden md:block bg-white shadow-sm rounded-3xl border border-slate-200/80 overflow-hidden"
          >
            <div class="overflow-x-auto">
              <table class="w-full border-collapse text-right" dir="rtl">
                <thead>
                  <tr class="bg-slate-900 text-slate-100 text-base">
                    <th class="py-3.5 px-4 text-center w-14">
                      <input
                        type="checkbox"
                        :checked="isAllSelected"
                        @change="toggleSelectAll"
                        title="هەڵبژاردنی هەموو"
                        class="w-5 h-5 rounded border-slate-400 text-indigo-500 focus:ring-indigo-500 cursor-pointer align-middle"
                      />
                    </th>
                    <th class="py-3.5 px-4 font-bold whitespace-nowrap text-right">📚 بابەت</th>
                    <th class="py-3.5 px-4 font-bold whitespace-nowrap text-right">🏫 قۆناغ</th>
                    <th class="py-3.5 px-4 font-bold text-center whitespace-nowrap">⚡ کردارەکان</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                  <tr
                    v-for="subject in rawSubjects"
                    :key="subject.id"
                    @click="toggleSubjectSelection(subject.id)"
                    :class="[
                      'transition-colors duration-150 cursor-pointer',
                      selectedSubjects.includes(subject.id)
                        ? 'bg-indigo-50/75 hover:bg-indigo-50'
                        : 'hover:bg-slate-50/90'
                    ]"
                  >
                    <!-- Checkbox -->
                    <td class="py-3.5 px-4 text-center" @click.stop>
                      <input
                        type="checkbox"
                        :value="subject.id"
                        v-model="selectedSubjects"
                        class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer align-middle"
                      />
                    </td>

                    <!-- Subject Name & Code -->
                    <td class="py-3.5 px-4">
                      <div class="flex items-center gap-2.5 flex-wrap">
                       
                       
                       
                        <span
                          class="font-bold text-slate-900 text-base lg:text-lg leading-snug max-w-[240px] xl:max-w-[300px] truncate"
                          :title="subject.name"
                        >
                          {{ subject.name }}
                        </span>

                      </div>
                    </td>

                    <!-- Grades / Stages -->
                    <td class="py-3.5 px-4">
                      <div class="flex flex-wrap gap-1.5 max-w-[240px]">
                        <span
                          v-for="grade in subject.grades"
                          :key="grade.id"
                          class="inline-flex items-center bg-slate-100 text-slate-700 text-sm font-semibold px-3 py-1 rounded-lg border border-slate-200/80 whitespace-nowrap"
                        >
                          {{ grade.class_name }}
                        </span>
                      </div>
                    </td>

                    <!-- Actions -->
                    <td class="py-3.5 px-4" @click.stop>
                      <div class="flex items-center justify-center gap-2 flex-wrap">
                        <Link
                          v-if="!disable"
                          :href="route('marks.index', { subject_id: subject.id, teacher_id: props.teacher.id })"
                          class="inline-flex items-center gap-1.5 bg-slate-900 text-white text-sm font-semibold px-3.5 py-2 rounded-xl hover:bg-slate-800 transition whitespace-nowrap shadow-sm active:scale-[0.98]"
                        >
                          <span>💯</span>
                          <span>نمرەکان</span>
                        </Link>

                        <Link
                          :href="route('teacher.subject.attendance.create', subject.id)"
                          class="inline-flex items-center gap-1.5 bg-emerald-600 text-white text-sm font-semibold px-3.5 py-2 rounded-xl hover:bg-emerald-700 transition whitespace-nowrap shadow-sm active:scale-[0.98]"
                        >
                          <span>✅</span>
                          <span>وەرگرتنی ئامادەبوون</span>
                        </Link>

                        <Link
                          :href="route('teacher.subject.attendance', subject.id)"
                          class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-900 border border-blue-200 text-sm font-semibold px-3 py-2 rounded-xl hover:bg-blue-600 hover:text-white transition whitespace-nowrap active:scale-[0.98]"
                        >
                          <span>📋</span>
                          <span>نەهاتووەکان</span>
                        </Link>

                        <Link
                          :href="route('teacher.subject.attendance.show', subject.id)"
                          class="inline-flex items-center gap-1.5 bg-purple-50 text-purple-900 border border-purple-200 text-sm font-semibold px-3 py-2 rounded-xl hover:bg-purple-600 hover:text-white transition whitespace-nowrap active:scale-[0.98]"
                        >
                          <span>📊</span>
                          <span>ئامار</span>
                        </Link>

                        <Link
                          :href="route('teacher.subject.quizzes', subject.id)"
                          class="inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-900 border border-indigo-200 text-sm font-semibold px-3 py-2 rounded-xl hover:bg-indigo-600 hover:text-white transition whitespace-nowrap active:scale-[0.98]"
                        >
                          <span>📝</span>
                          <span>کویزەکان</span>
                        </Link>

                        <Link
                          v-if="allowExamPapers"
                          :href="route('teacher.subject.exam-papers.index', subject.id)"
                          class="inline-flex items-center gap-1.5 bg-sky-50 text-sky-900 border border-sky-200 text-sm font-semibold px-3 py-2 rounded-xl hover:bg-sky-600 hover:text-white transition whitespace-nowrap active:scale-[0.98]"
                        >
                          <span>📄</span>
                          <span>پرسیاری تاقیکردنەوە</span>
                        </Link>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- CARD GRID VIEW (Always shown on mobile < md, and on md+ when switched to 'grid') -->
          <div
            :class="[
              'grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4',
              viewMode === 'table' ? 'md:hidden' : ''
            ]"
          >
            <div
              v-for="(subject, idx) in rawSubjects"
              :key="subject.id"
              @click="toggleSubjectSelection(subject.id)"
              :class="[
                'group relative bg-white rounded-3xl border transition-all duration-200 cursor-pointer flex flex-col overflow-hidden',
                selectedSubjects.includes(subject.id)
                  ? 'border-indigo-500 ring-2 ring-indigo-500/20 shadow-md shadow-indigo-500/10 -translate-y-0.5'
                  : 'border-slate-200/80 shadow-sm hover:shadow-md hover:border-slate-300 hover:-translate-y-0.5'
              ]"
            >
              <!-- Top Colored Accent Strip -->
              <div :class="['h-1.5 w-full bg-gradient-to-l', getAccent(idx).bar]"></div>

              <div class="p-4 sm:p-5 flex-1 flex flex-col">
                <!-- Card Header -->
                <div class="flex items-start justify-between gap-3">
                  <div class="flex items-start gap-3 min-w-0">
                    <!-- Custom Checkbox -->
                    <button
                      type="button"
                      @click.stop="toggleSubjectSelection(subject.id)"
                      :aria-label="`هەڵبژاردنی ${subject.name}`"
                      :class="[
                        'mt-1 w-5 h-5 rounded-md border-2 flex items-center justify-center shrink-0 transition-all cursor-pointer',
                        selectedSubjects.includes(subject.id)
                          ? 'bg-indigo-600 border-indigo-600 text-white scale-105'
                          : 'bg-white border-slate-300 group-hover:border-indigo-400'
                      ]"
                    >
                      <svg
                        v-if="selectedSubjects.includes(subject.id)"
                        class="w-3.5 h-3.5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="3"
                      >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                      </svg>
                    </button>

                    <h3
                      class="font-bold text-slate-900 text-lg sm:text-xl leading-snug line-clamp-2 group-hover:text-indigo-700 transition-colors"
                      :title="subject.name"
                    >
                      {{ subject.name }}
                    </h3>
                  </div>

                  <!-- Subject Code Badge -->
                  <span
                    v-if="subject.subject_code"
                    dir="ltr"
                    class="bg-slate-100 text-slate-600 font-mono text-sm font-bold px-2.5 py-1 rounded-lg border border-slate-200/80 shrink-0"
                  >
                    #{{ subject.subject_code }}
                  </span>
                </div>

                <!-- Grades / Stages Pills -->
                <div class="mt-3 flex flex-wrap items-center gap-2">
                  <span class="text-sm font-medium text-slate-400">🏫 قۆناغ:</span>
                  <span
                    v-for="grade in subject.grades"
                    :key="grade.id"
                    class="inline-flex items-center bg-slate-100 text-slate-700 text-sm font-semibold px-3 py-1 rounded-lg border border-slate-200/70"
                  >
                    {{ grade.class_name }}
                  </span>
                </div>

                <!-- Card Actions -->
                <div class="mt-auto pt-3.5">
                  <div class="border-t border-slate-100 pt-3.5 space-y-2" @click.stop>
                    <!-- Primary Actions -->
                    <div :class="['grid gap-2', !disable ? 'grid-cols-2' : 'grid-cols-1']">
                      <Link
                        v-if="!disable"
                        :href="route('marks.index', { subject_id: subject.id, teacher_id: props.teacher.id })"
                        class="inline-flex items-center justify-center gap-1.5 bg-slate-900 hover:bg-slate-800 text-white text-sm sm:text-base font-semibold py-2.5 px-3 rounded-xl shadow-sm transition-all active:scale-[0.98]"
                      >
                        <span>💯</span>
                        <span>نمرەکان</span>
                      </Link>

                      <Link
                        :href="route('teacher.subject.attendance.create', subject.id)"
                        class="inline-flex items-center justify-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm sm:text-base font-semibold py-2.5 px-3 rounded-xl shadow-sm shadow-emerald-600/20 transition-all active:scale-[0.98]"
                      >
                        <span>✅</span>
                        <span>ئامادەبوون</span>
                      </Link>
                    </div>

                    <!-- Secondary Tools (3 balanced buttons in 1 row) -->
                    <div class="grid grid-cols-3 gap-2">
                      <Link
                        :href="route('teacher.subject.attendance', subject.id)"
                        class="inline-flex items-center justify-center gap-1 bg-blue-50 hover:bg-blue-600 text-blue-900 hover:text-white border border-blue-200/80 text-xs sm:text-sm font-semibold py-2.5 px-2 rounded-xl transition-all active:scale-[0.98] whitespace-nowrap"
                      >
                        <span>📋</span>
                        <span>نەهاتووەکان</span>
                      </Link>

                      <Link
                        :href="route('teacher.subject.attendance.show', subject.id)"
                        class="inline-flex items-center justify-center gap-1 bg-purple-50 hover:bg-purple-600 text-purple-900 hover:text-white border border-purple-200/80 text-xs sm:text-sm font-semibold py-2.5 px-2 rounded-xl transition-all active:scale-[0.98] whitespace-nowrap"
                      >
                        <span>📊</span>
                        <span>ئامار</span>
                      </Link>

                      <Link
                        :href="route('teacher.subject.quizzes', subject.id)"
                        class="inline-flex items-center justify-center gap-1 bg-indigo-50 hover:bg-indigo-600 text-indigo-900 hover:text-white border border-indigo-200/80 text-xs sm:text-sm font-semibold py-2.5 px-2 rounded-xl transition-all active:scale-[0.98] whitespace-nowrap"
                      >
                        <span>📝</span>
                        <span>کویزەکان</span>
                      </Link>
                    </div>

                    <!-- Exam Papers Full-Width Action -->
                    <Link
                      v-if="allowExamPapers"
                      :href="route('teacher.subject.exam-papers.index', subject.id)"
                      class="w-full inline-flex items-center justify-center gap-1.5 bg-sky-50 hover:bg-sky-600 text-sky-900 hover:text-white border border-sky-200/80 text-sm font-semibold py-2.5 px-3 rounded-xl transition-all active:scale-[0.98]"
                    >
                      <span>📄</span>
                      <span>پرسیاری تاقیکردنەوە</span>
                    </Link>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="props.subjects?.linksComponent" class="mt-5 flex justify-center">
            <component
              :is="props.subjects.linksComponent"
              v-bind="props.subjects.linksProps"
            />
          </div>
        </template>

        <!-- Empty State -->
        <div
          v-else
          class="bg-white rounded-3xl border border-slate-200/80 p-12 sm:p-16 text-center shadow-sm"
        >
          <div
            class="w-20 h-20 mx-auto mb-4 rounded-3xl bg-slate-100 flex items-center justify-center text-4xl"
          >
            📭
          </div>
          <h3 class="text-slate-800 font-bold text-xl">هیچ بابەتێک دیاری نەکراوە</h3>
          <p class="text-slate-500 text-base mt-2 max-w-md mx-auto">
            لە ئێستادا هیچ بابەتێک بۆ هەژمارەکەت تۆمار نەکراوە.
          </p>
        </div>
      </div>

      <!-- FLOATING STICKY BULK ACTION DOCK (RTL) -->
      <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="translate-y-8 opacity-0 scale-95"
        enter-to-class="translate-y-0 opacity-100 scale-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="translate-y-0 opacity-100 scale-100"
        leave-to-class="translate-y-8 opacity-0 scale-95"
      >
        <div
          v-if="selectedSubjects.length > 0"
          dir="rtl"
          class="fixed bottom-4 sm:bottom-6 inset-x-0 z-50 px-3 sm:px-6 pointer-events-none"
        >
          <div
            class="pointer-events-auto max-w-3xl mx-auto bg-slate-900/95 backdrop-blur-xl text-white rounded-2xl sm:rounded-3xl shadow-2xl shadow-slate-950/40 border border-white/15 p-3.5 sm:p-4"
          >
            <!-- 1 Subject Selected Prompt -->
            <div
              v-if="selectedSubjects.length === 1"
              class="flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
              <div class="flex items-center gap-3 text-sm sm:text-base text-amber-200">
                <span class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-300 flex items-center justify-center shrink-0 text-base">
                  💡
                </span>
                <span>
                  بابەتێکت هەڵبژاردووە؛ یەکێکی تریش هەڵبژێرە بۆ کردارە هاوبەشەکان.
                </span>
              </div>
              <button
                type="button"
                @click="clearSelection"
                class="self-end sm:self-auto text-sm font-semibold text-slate-200 hover:text-white bg-white/10 hover:bg-white/20 px-3.5 py-2 rounded-xl transition cursor-pointer shrink-0"
              >
                پاشگەزبوونەوە
              </button>
            </div>

            <!-- 2+ Subjects Selected Actions -->
            <div
              v-else
              class="flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
              <div class="flex items-center justify-between sm:justify-start gap-3">
                <div class="flex items-center gap-2.5">
                  <span
                    class="inline-flex items-center justify-center min-w-8 h-8 px-2.5 rounded-xl bg-indigo-500 text-white text-sm font-extrabold shadow-sm"
                  >
                    {{ selectedSubjects.length }}
                  </span>
                  <span class="text-base font-semibold text-slate-100">بابەت هەڵبژێردراوە</span>
                </div>

                <button
                  type="button"
                  @click="clearSelection"
                  class="text-sm font-semibold text-slate-300 hover:text-white px-3 py-1.5 rounded-lg hover:bg-white/10 transition cursor-pointer"
                >
                  پاککردنەوە
                </button>
              </div>

              <div class="grid grid-cols-2 sm:flex items-center gap-2.5">
                <button
                  type="button"
                  @click="takeJointAttendance"
                  class="inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-500 text-white text-sm sm:text-base font-bold px-4 py-2.5 rounded-xl shadow-lg shadow-blue-600/30 transition-all active:scale-[0.98] cursor-pointer"
                >
                  <span>✅</span>
                  <span>ئامادەبوونی هاوبەش</span>
                </button>

                <button
                  type="button"
                  @click="takeJointQuiz"
                  class="inline-flex items-center justify-center gap-2 bg-purple-600 hover:bg-purple-500 text-white text-sm sm:text-base font-bold px-4 py-2.5 rounded-xl shadow-lg shadow-purple-600/30 transition-all active:scale-[0.98] cursor-pointer"
                >
                  <span>📝</span>
                  <span>کویزی هاوبەش</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </Transition>
    </div>
  </Layout>
</template>