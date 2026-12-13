<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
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

const page = usePage();
watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.errors) toast.error(flash.errors);
    if (flash?.warning) toast.warning(flash.warning);
  },
  { deep: true, immediate: true }
);

const selectedSubjects = ref([]);

const allSubjectIds = computed(() =>
  props.subjects?.data ? props.subjects.data.map((s) => s.id) : []
);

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

function takeJointAttendance() {
  if (selectedSubjects.value.length < 2) {
    toast.error('پێویستە لانی کەم دوو بابەت هەڵبژێریت بۆ ئامادەبوونی هاوبەش');
    return;
  }

  const query = selectedSubjects.value.map((id) => `subjects[]=${id}`).join('&');
  window.location.href = route('teacher.joint.attendance.create') + '?' + query;
}

function takeJointQuiz() {
  if (selectedSubjects.value.length < 2) {
    toast.error('پێویستە لانی کەم دوو بابەت هەڵبژێریت بۆ کویزی هاوبەش');
    return;
  }

  const query = selectedSubjects.value.map((id) => `subjects[]=${id}`).join('&');
  window.location.href = route('teacher.joint.quizzes.create') + '?' + query;
}
</script>

<template>
  <Layout>
    <div class="max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 py-6 md:py-8" dir="rtl">
      
      <!-- Top Header Card -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 md:p-6 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          
          <!-- Title & Teacher Info -->
          <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-2xl shrink-0">
              👨‍🏫
            </div>
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-slate-800 font-bold text-lg md:text-2xl">
                  لیستی بابەتەکان
                </h1>
                <span
                  v-if="props.subjects?.data?.length"
                  class="bg-slate-100 text-slate-600 text-xs font-semibold px-2.5 py-1 rounded-full"
                >
                  {{ props.subjects.data.length }} بابەت
                </span>
              </div>
              <p class="text-slate-500 text-sm mt-0.5 font-medium">
                مامۆستا: <span class="text-slate-700 font-semibold">{{ props.teacher.user.name }}</span>
              </p>
            </div>
          </div>

          <!-- Top Action Buttons -->
          <div class="flex flex-wrap items-center gap-2.5">
            <button
              v-if="selectedSubjects.length > 1"
              @click="takeJointAttendance"
              class="inline-flex items-center justify-center gap-2 bg-blue-600 text-white text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-blue-700 shadow-sm shadow-blue-600/20 transition cursor-pointer"
            >
              <span>✅ ئامادەبوونی هاوبەش</span>
              <span class="bg-white/20 text-white text-xs px-2 py-0.5 rounded-full">
                {{ selectedSubjects.length }}
              </span>
            </button>
            <button
              v-if="selectedSubjects.length > 1"
              @click="takeJointQuiz"
              class="inline-flex items-center justify-center gap-2 bg-purple-600 text-white text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-purple-700 shadow-sm shadow-purple-600/20 transition cursor-pointer"
            >
              <span>📝 کویزی هاوبەش</span>
              <span class="bg-white/20 text-white text-xs px-2 py-0.5 rounded-full">
                {{ selectedSubjects.length }}
              </span>
            </button>
            <Link
              :href="route('teacher.plans.index')"
              class="inline-flex items-center justify-center gap-1.5 bg-indigo-50 text-indigo-700 border border-indigo-200/80 text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-indigo-600 hover:text-white transition"
            >
              📖 ناونیشانی وانەکان
            </Link>
            <Link
              :href="route('teacher.uploads.index')"
              class="inline-flex items-center justify-center gap-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-emerald-600 hover:text-white transition"
            >
              📤 بارکردنی فایلەکان
            </Link>
          </div>
        </div>

        <!-- Hint Bar When 1 Subject is Selected -->
        <div
          v-if="selectedSubjects.length === 1"
          class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-amber-700 bg-amber-50/70 px-3.5 py-2 rounded-lg border border-amber-200/60"
        >
          <span>💡 بابەتێکت هەڵبژاردووە؛ لانیکەم بابەتێکی تر هەڵبژێرە بۆ چالاکبوونی «ئامادەبوونی هاوبەش» و «کویزی هاوبەش».</span>
          <button @click="selectedSubjects = []" class="text-amber-800 font-semibold hover:underline">
            پاشگەزبوونەوە
          </button>
        </div>
      </div>

      <template v-if="props.subjects.data.length > 0">
        <!-- Desktop & Tablet Table (md and up) -->
        <div class="hidden md:block bg-white shadow-sm rounded-2xl border border-slate-200/80 overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full border-collapse text-right">
              <thead>
                <tr class="bg-slate-800 text-slate-100 text-md">
                  <th class="py-3.5 px-4 text-center w-12">
                    <input
                      type="checkbox"
                      :checked="isAllSelected"
                      @change="toggleSelectAll"
                      title="هەڵبژاردنی هەموو"
                      class="w-5 h-5 rounded border-slate-400 text-blue-600 focus:ring-blue-500 cursor-pointer align-middle"
                    />
                  </th>
                  <th class="py-3.5 px-4 font-semibold whitespace-nowrap">📚 بابەت</th>
                  <th class="py-3.5 px-4 font-semibold whitespace-nowrap">🏫 قۆناغ</th>
                  <th class="py-3.5 px-4 font-semibold text-center whitespace-nowrap">⚡ کردارەکان</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr
                  v-for="subject in props.subjects.data"
                  :key="subject.id"
                  @click="toggleSubjectSelection(subject.id)"
                  :class="[
                    'transition duration-150 cursor-pointer',
                    selectedSubjects.includes(subject.id)
                      ? 'bg-blue-50/60 hover:bg-blue-50'
                      : 'hover:bg-slate-50/80'
                  ]"
                >
                  <!-- Checkbox -->
                  <td class="py-4 px-4 text-center" @click.stop>
                    <input
                      type="checkbox"
                      :value="subject.id"
                      v-model="selectedSubjects"
                      class="w-5 h-5 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer align-middle"
                    />
                  </td>

                  <!-- Subject Name -->
                  <td class="py-4 px-4">
                    <div
                      class="font-bold text-slate-800 text-base lg:text-lg truncate max-w-[220px] xl:max-w-[300px]"
                      :title="subject.name"
                    >
                      {{ subject.name }}
                    </div>
                  </td>

                  <!-- Grades / Stages -->
                  <td class="py-4 px-4">
                    <div class="flex flex-wrap gap-1.5">
                      <span
                        v-for="grade in subject.grades"
                        :key="grade.id"
                        class="inline-flex items-center bg-slate-100 text-slate-700 text-md font-medium px-2.5 py-1 rounded-lg border border-slate-200/70 whitespace-nowrap"
                      >
                        {{ grade.class_name }}
                      </span>
                    </div>
                  </td>

                  <!-- Actions -->
                  <td class="py-4 px-4" @click.stop>
                    <div class="flex items-center justify-center gap-1.5 flex-wrap lg:flex-nowrap">
                      <Link
                        v-if="!disable"
                        :href="route('marks.index', { subject_id: subject.id, teacher_id: props.teacher.id })"
                        class="inline-flex items-center gap-1 bg-slate-800 text-white text- font-semibold px-3 py-2 rounded-lg hover:bg-slate-900 transition whitespace-nowrap shadow-"
                      >
                        💯 نمرەکان
                      </Link>

                      <Link
                        :href="route('teacher.subject.attendance.create', subject.id)"
                        class="inline-flex items-center gap-1 bg-emerald-600 text-white text- font-semibold px-3 py-2 rounded-lg hover:bg-emerald-700 transition whitespace-nowrap shadow-"
                      >
                        ✅ وەرگرتنی ئامادەبوون
                      </Link>

                      <Link
                        :href="route('teacher.subject.attendance', subject.id)"
                        class="inline-flex items-center gap-1 bg-blue-50 text-blue-900 border border-blue-200 text- font-semibold px-2.5 py-2 rounded-lg hover:bg-blue-600 hover:text-white transition whitespace-nowrap"
                      >
                        📋 نەهاتووەکان
                      </Link>

                      <Link
                        :href="route('teacher.subject.attendance.show', subject.id)"
                        class="inline-flex items-center gap-1 bg-purple-50 text-purple-900 border border-purple-200 text- font-semibold px-2.5 py-2 rounded-lg hover:bg-purple-600 hover:text-white transition whitespace-nowrap"
                      >
                        📊 ئامار
                      </Link>

                      <Link
                        :href="route('teacher.subject.quizzes', subject.id)"
                        class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-900 border border-indigo-200 text- font-semibold px-2.5 py-2 rounded-lg hover:bg-indigo-600 hover:text-white transition whitespace-nowrap"
                      >
                        📝 کویزەکان
                      </Link>

                      <Link
                        v-if="allowExamPapers"
                        :href="route('teacher.subject.exam-papers.index', subject.id)"
                        class="inline-flex items-center gap-1 bg-sky-50 text-sky-900 border border-sky-200 text- font-semibold px-2.5 py-2 rounded-lg hover:bg-sky-600 hover:text-white transition whitespace-nowrap"
                      >
                        📄 پرسیاری تاقیکردنەوە
                      </Link>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Mobile Cards (below md) -->
        <div class="md:hidden space-y-3.5">
          <div
            v-for="subject in props.subjects.data"
            :key="subject.id"
            @click="toggleSubjectSelection(subject.id)"
            :class="[
              'bg-white rounded-2xl p-4 border transition cursor-pointer shadow-',
              selectedSubjects.includes(subject.id)
                ? 'border-blue-400 bg-blue-50/30 ring-1 ring-blue-400'
                : 'border-slate-200'
            ]"
          >
            <!-- Card Header -->
            <div class="flex items-start justify-between gap-3">
              <div class="flex items-center gap-3 min-w-0">
                <input
                  type="checkbox"
                  :value="subject.id"
                  v-model="selectedSubjects"
                  @click.stop
                  class="w-5 h-5 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer shrink-0"
                />
                <h3 class="font-bold text-slate-800 text-sm truncate" :title="subject.name">
                  {{ subject.name }}
                </h3>
              </div>
              <span class="bg-slate-100 text-slate-700 font-mono px-2 py-0.5 rounded-md text-xs font-semibold border border-slate-200 shrink-0">
                #{{ subject.subject_code }}
              </span>
            </div>

            <!-- Grades Badges -->
            <div class="mt-3 flex flex-wrap items-center gap-1.5 pr-8">
              <span class="text-slate-400 text-xs">🏫 قۆناغ:</span>
              <span
                v-for="grade in subject.grades"
                :key="grade.id"
                class="bg-slate-100 text-slate-700 text-xs font-medium px-2 py-0.5 rounded-md border border-slate-200/70"
              >
                {{ grade.class_name }}
              </span>
            </div>

            <!-- Mobile Action Buttons -->
            <div class="mt-4 pt-3 border-t border-slate-100 flex flex-col gap-2" @click.stop>
              <div class="grid grid-cols-1 gap-2">
                <Link
                  v-if="!disable"
                  :href="route('marks.index', { subject_id: subject.id, teacher_id: props.teacher.id })"
                  class="bg-slate-800 text-white text-xs font-semibold text-center py-2.5 rounded-xl hover:bg-slate-900 transition"
                >
                  💯 نمرەکان
                </Link>

                <Link
                  :href="route('teacher.subject.attendance.create', subject.id)"
                  class="bg-emerald-600 text-white text-xs font-semibold text-center py-2.5 rounded-xl hover:bg-emerald-700 transition"
                >
                  ✅ وەرگرتنی ئامادەبوون
                </Link>
              </div>

              <!-- Secondary Actions in a 2x2 Grid for comfortable touch targets -->
              <div class="grid grid-cols-2 gap-2">
                <Link
                  :href="route('teacher.subject.attendance', subject.id)"
                  class="bg-blue-50 text-blue-700 border border-blue-200 text-xs font-semibold text-center py-2.5 rounded-xl hover:bg-blue-600 hover:text-white transition"
                >
                  📋 نەهاتووەکان
                </Link>
                <Link
                  :href="route('teacher.subject.attendance.show', subject.id)"
                  class="bg-purple-50 text-purple-700 border border-purple-200 text-xs font-semibold text-center py-2.5 rounded-xl hover:bg-purple-600 hover:text-white transition"
                >
                  📊 ئامار
                </Link>
                <Link
                  :href="route('teacher.subject.quizzes', subject.id)"
                  class="bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-semibold text-center py-2.5 rounded-xl hover:bg-indigo-600 hover:text-white transition"
                >
                  📝 کویزەکان
                </Link>
                <Link
                  :href="route('teacher.plans.index', { subject_id: subject.id })"
                  class="bg-amber-50 text-amber-700 border border-amber-200 text-xs font-semibold text-center py-2.5 rounded-xl hover:bg-amber-600 hover:text-white transition"
                >
                  📖 پلان
                </Link>
              </div>

              <Link
                v-if="allowExamPapers"
                :href="route('teacher.subject.exam-papers.index', subject.id)"
                class="bg-sky-50 text-sky-800 border border-sky-200 text-xs font-semibold text-center py-2.5 rounded-xl hover:bg-sky-600 hover:text-white transition"
              >
                📄 پرسیاری تاقیکردنەوە
              </Link>
            </div>
          </div>
        </div>

        <!-- Pagination -->
        <div class="mt-5 px-2">
          <component :is="props.subjects.linksComponent" v-bind="props.subjects.linksProps"></component>
        </div>
      </template>

      <!-- Empty State -->
      <div
        v-else
        class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-xs"
      >
        <div class="text-4xl mb-3">📭</div>
        <h3 class="text-slate-800 font-bold text-base">هیچ بابەتێک دیاری نەکراوە</h3>
        <p class="text-slate-500 text-sm mt-1">لە ئێستادا هیچ بابەتێک بۆ هەژمارەکەت تۆمار نەکراوە.</p>
      </div>

    </div>
  </Layout>
</template>