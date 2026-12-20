<script setup>
import { ref, computed, watch } from "vue";
import { usePage, useForm, Link } from "@inertiajs/vue3";
import { toast } from "vue3-toastify";
import "vue3-toastify/dist/index.css";
import Layout from '@/layouts/AppLayout.vue';

const props = defineProps({
  teacher: Object,
  subjects: Array,
  students: Array,
  groups: Array,
  classGroups: Array,
  season: String,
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

const markInputs = ref([]);
const selectedRow = ref(null);

function focusInput(index) {
  selectedRow.value = index;
  const input = markInputs.value[index];
  if (input) {
    input.focus();
    input.select();
  }
}

const form = useForm({
  quiz_date: new Date().toISOString().slice(0, 10),
  student_marks: props.students.map(s => ({
    student_id: s.id,
    student_name: s.name,
    student_group: s.group,
    class_id: s.class_id,
    department_name: s.department_name,
    mark: '',
  })),
  quiz_title: '',
  quiz_mark: '',
  season: props.season,
  teacher_id: props.teacher.id,
  subjects: props.subjects.map(s => s.id),
  group: '', 
  selected_class_groups: [],
});

const formattedDate = ref("");
function updateFormattedDate() {
  const date = new Date(form.quiz_date);
  if (!isNaN(date.getTime())) {
    const day = ("0" + date.getDate()).slice(-2);
    const month = ("0" + (date.getMonth() + 1)).slice(-2);
    const year = date.getFullYear();
    formattedDate.value = `${day} / مانگی ${month} / ساڵی ${year}`;
  } else {
    formattedDate.value = "بەروار نادروستە";
  }
}
watch(() => form.quiz_date, updateFormattedDate, { immediate: true });

// Modal control
const showModal = ref(false);

// Count of marks entered
const marksEnteredCount = computed(() =>
  form.student_marks.filter(sm => sm.mark !== '' && sm.mark !== null).length
);

// Class Groups list available
const availableClassGroups = computed(() => {
  if (props.classGroups && props.classGroups.length > 0) {
    return props.classGroups;
  }
  // Fallback if not passed
  const list = [];
  const seen = new Set();
  props.students.forEach(s => {
    if (s.group && s.class_id) {
      const key = `${s.class_id}_${s.group}`;
      if (!seen.has(key)) {
        seen.add(key);
        list.push({
          key,
          class_id: s.class_id,
          class_name: s.department_name || '',
          group: s.group,
          label: `${s.group} ${s.department_name || ''}`,
        });
      }
    }
  });
  return list;
});

// Selected group keys (e.g. ["1_A", "2_A", "15_B"])
// If every class has only 1 group, auto-select all
const shouldAutoSelectAll = computed(() => {
  const groupsByClass = {};
  availableClassGroups.value.forEach((cg) => {
    if (!groupsByClass[cg.class_id]) {
      groupsByClass[cg.class_id] = 0;
    }
    groupsByClass[cg.class_id]++;
  });
  const counts = Object.values(groupsByClass);
  return counts.length > 0 && counts.every((count) => count === 1);
});

const selectedClassGroupKeys = ref(
  shouldAutoSelectAll.value
    ? availableClassGroups.value.map((cg) => cg.key)
    : []
);

watch(
  availableClassGroups,
  (groups) => {
    if (shouldAutoSelectAll.value && selectedClassGroupKeys.value.length === 0) {
      selectedClassGroupKeys.value = groups.map((cg) => cg.key);
    }
  },
  { immediate: true }
);

function toggleClassGroup(cg) {
  const idx = selectedClassGroupKeys.value.indexOf(cg.key);
  if (idx > -1) {
    selectedClassGroupKeys.value.splice(idx, 1);
  } else {
    selectedClassGroupKeys.value.push(cg.key);
  }
}

function selectAllClassGroups() {
  if (selectedClassGroupKeys.value.length === availableClassGroups.value.length) {
    selectedClassGroupKeys.value = [];
  } else {
    selectedClassGroupKeys.value = availableClassGroups.value.map(cg => cg.key);
  }
}

const nameSortOrder = ref('asc'); // null | 'asc' | 'desc'

const toggleNameSort = () => {
  if (nameSortOrder.value === null) {
    nameSortOrder.value = 'asc';
  } else if (nameSortOrder.value === 'asc') {
    nameSortOrder.value = 'desc';
  } else {
    nameSortOrder.value = null;
  }
};

const filteredStudents = computed(() => {
  if (selectedClassGroupKeys.value.length === 0) return [];
  const list = form.student_marks.filter(sm => {
    const key = `${sm.class_id}_${sm.student_group}`;
    return selectedClassGroupKeys.value.includes(key);
  });

  if (!nameSortOrder.value) return list;

  // Sort strictly by class/grade (class_id) then group then name
  const direction = nameSortOrder.value === 'asc' ? 1 : -1;
  return [...list].sort((a, b) => {
    if (a.class_id !== b.class_id) {
      return Number(a.class_id) - Number(b.class_id);
    }
    if (a.student_group !== b.student_group) {
      return String(a.student_group || '').localeCompare(String(b.student_group || ''));
    }
    return String(a.student_name || '').localeCompare(String(b.student_name || ''), ['ckb', 'ar', 'en'], {
      sensitivity: 'base',
    }) * direction;
  });
});

function triggerSubmit() {
  if (!form.quiz_date) {
    toast.error("تکایە بەرواری تاقیکردنەوە هەڵبژێرە!");
    return;
  }
  if (!form.quiz_title.trim()) {
    toast.error("تکایە ناونیشانی کویز بنووسە!");
    return;
  }
  if (!form.quiz_mark || isNaN(form.quiz_mark) || form.quiz_mark <= 0) {
    toast.error("تکایە نمرەی گشتییەک بنووسە!");
    return;
  }
  if (!form.season) {
    toast.error("تکایە وەرزێک هەڵبژێرە!");
    return;
  }
  if (selectedClassGroupKeys.value.length === 0) {
    toast.error("تکایە بەلایەنیکەمەوە گرووپێکی قۆناغ دیاری بکە!");
    return;
  }
  if (marksEnteredCount.value === 0) {
    toast.warning("هیچ نمرەیەک داخڵ نەکراوە!");
    return;
  }
  showModal.value = true;
}

// Confirm submit
function confirmSubmit() {
  const selectedObjects = availableClassGroups.value.filter(cg =>
    selectedClassGroupKeys.value.includes(cg.key)
  );

  const rawGroups = [...new Set(selectedObjects.map(cg => cg.group))].sort();
  form.group = rawGroups.join(',') || 'A';
  form.selected_class_groups = selectedObjects;

  form.post(route('teacher.joint.quizzes.store'), {
    onSuccess: () => {
      showModal.value = false;
      form.reset();
      selectedClassGroupKeys.value = [];
    },
    onError: (errors) => {
      showModal.value = false;
      Object.values(errors).forEach(err => toast.error(err));
    }
  });
}

const pageTitle = computed(() => {
  const names = props.subjects.map(s => s.name);
  const uniqueNames = [...new Set(names)];
  return uniqueNames.join(' + ');
});
</script>

<template>
  <Layout>
    <div class="md:p-4 bg-gray-50 min-h-screen" dir="rtl">
      <!-- Header -->
      <div class="mx-auto">
        <div class="flex items-center justify-between mb-6">
          <div class="flex items-center gap-3">
            <span class="text-3xl">📝</span>
            <div>
              <h1 class="text-xl md:text-2xl font-bold text-gray-800">کویزی هاوبەش</h1>
            </div>
          </div>
          <Link :href="route('home')"
            class="bg-gray-800 text-white text-xs md:text-sm py-2 px-4 flex items-center gap-1.5 rounded-xl hover:bg-gray-700 transition">
            ↩️
          </Link>
        </div>
      </div>

      <form @submit.prevent="triggerSubmit"
        class="bg-white p-6 sm:p-8 rounded-2xl shadow-sm border border-gray-200/80 space-y-6 max-w-7xl mx-auto">

        <!-- Section 1: Teacher & Selected Subjects Info -->
        <fieldset class="border-b border-gray-200 pb-6">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-semibold text-gray-500 mb-1">👨‍🏫 مامۆستا</label>
              <p class="w-full bg-gray-50 p-3 rounded-xl border border-gray-200 text-gray-800 font-bold text-sm">
                {{ props.teacher.user.name }}
              </p>
            </div>
            <div>
              <label class="block text-xs font-semibold text-gray-500 mb-1">📚 بابەتە هەڵبژێردراوەکان ({{ props.subjects.length }})</label>
              <div class="w-full bg-purple-50/50 p-2.5 rounded-xl border border-purple-200 flex flex-wrap gap-2">
                <span
                  v-for="s in props.subjects"
                  :key="s.id"
                  class="bg-white text-purple-800 border border-purple-200 text-xs font-bold px-2.5 py-1 rounded-lg shadow-2xs"
                >
                  {{ s.name }} ({{ s.grades?.map(g => g.class_name).join(', ') || 'پۆل دیارینەکراوە' }})
                </span>
              </div>
            </div>
          </div>
        </fieldset>

        <!-- Section 2: Date, Groups, Title, Mark, Season -->
        <fieldset class="space-y-4">
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <!-- Quiz Date Input -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
              <label class="font-bold text-xs text-gray-700 whitespace-nowrap">📅 بەرواری کویز:</label>
              <input type="date" v-model="form.quiz_date"
                class="w-full sm:w-auto border flex items-center justify-center border-gray-300 p-2.5 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 outline-none transition" />
              <div v-if="formattedDate"
                class="text-blue-800 bg-blue-50 border border-blue-200 px-3 py-2 rounded-xl text-xs font-semibold">
                {{ formattedDate }}
              </div>
            </div>

            <!-- Group Filter Checkboxes with Class & Stage Names -->
            <div v-if="availableClassGroups.length > 0" class="flex flex-col gap-2">
              <div class="flex items-center justify-between">
                <span class="font-bold text-xs text-gray-700 whitespace-nowrap">
                  👥 گرووپەکانی قۆناغ هەڵبژێرە:
                </span>
                <button
                  type="button"
                  @click="selectAllClassGroups"
                  class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition cursor-pointer"
                >
                  {{ selectedClassGroupKeys.length === availableClassGroups.length ? 'لابردنی هەموو' : 'هەڵبژاردنی هەموو' }}
                </button>
              </div>

              <div class="flex items-center gap-2 flex-wrap">
                <button
                  type="button"
                  v-for="cg in availableClassGroups"
                  :key="cg.key"
                  @click="toggleClassGroup(cg)"
                  :class="[
                    selectedClassGroupKeys.includes(cg.key)
                      ? 'bg-purple-600 text-white border-purple-600 shadow-xs'
                      : 'bg-gray-50 text-gray-700 border-gray-300 hover:bg-gray-100'
                  ]"
                  class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition cursor-pointer"
                >
                  <span class="w-2 h-2 rounded-full" :class="selectedClassGroupKeys.includes(cg.key) ? 'bg-white' : 'bg-purple-400'"></span>
                  <span>{{ cg.label }}</span>
                </button>
              </div>
            </div>
          </div>

          <div class="pt-4 border-t border-gray-100 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <!-- Quiz Title -->
            <div>
              <label for="quiz_title" class="block font-bold text-xs text-gray-700 mb-1.5">
                📖 ناونیشانی کویز: <span class="text-red-500">*</span>
              </label>
              <input type="text" v-model="form.quiz_title" id="quiz_title" placeholder="بۆ نموونە: کویزی یەکەم..."
                class="w-full border border-gray-300 p-2.5 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 outline-none transition" />
            </div>

            <!-- Season (Radio buttons) -->
            <div>
              <label class="block font-bold text-xs text-gray-700 mb-1.5">❄️ وەرزی خوێندن:</label>
              <div class="flex items-center gap-4 bg-gray-50 border border-gray-200 p-2 rounded-xl">
                <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-gray-700">
                  <input type="radio" v-model="form.season" value="s1"
                    class="w-4 h-4 text-blue-600 cursor-pointer" />
                  <span>وەرزی یەکەم</span>
                </label>

                <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-gray-700">
                  <input type="radio" v-model="form.season" value="s2"
                    class="w-4 h-4 text-blue-600 cursor-pointer" />
                  <span>وەرزی دووەم</span>
                </label>
              </div>
            </div>

            <!-- Quiz Mark -->
            <div>
              <label for="quiz_mark" class="block font-bold text-xs text-gray-700 mb-1.5">
                💯 نمرەی گشتی: <span class="text-red-500">*</span>
              </label>
              <input type="number" v-model="form.quiz_mark" id="quiz_mark" min="1" max="10" placeholder="10"
                class="w-full text-center font-bold border border-gray-300 p-2.5 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 outline-none transition" />
            </div>
          </div>
        </fieldset>

        <!-- Section 3: Students Table -->
        <div class="border-t border-gray-200 pt-4">
          <div class="flex items-center justify-between flex-wrap gap-2 mb-3">
            <h4 class="font-bold text-sm text-gray-800">
              👥 لیستی خوێندکاران ({{ filteredStudents.length }} خوێندکار لە گرووپە هەڵبژێردراوەکان)
            </h4>
            <div class="flex items-center gap-2">
              <button
                type="button"
                @click="toggleNameSort"
                class="border rounded-lg px-3 py-1 text-xs font-semibold transition flex items-center gap-1 cursor-pointer"
                :class="
                  nameSortOrder
                    ? 'bg-blue-600 text-white border-blue-600 hover:bg-blue-700'
                    : 'bg-gray-100 text-gray-700 border-gray-300 hover:bg-gray-200'
                "
                title="ڕیزکردنی ناوی خوێندکاران"
              >
                <span v-if="nameSortOrder === 'asc'">🔤 A - Z ↑</span>
                <span v-else-if="nameSortOrder === 'desc'">🔤 Z - A ↓</span>
                <span v-else>🔤 A - Z</span>
              </button>
              <span v-if="marksEnteredCount > 0" class="text-xs bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-lg font-semibold">
                {{ marksEnteredCount }} نمرە داخڵکراوە
              </span>
            </div>
          </div>

          <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-2xs">
            <table class="w-full text-right text-gray-600">
              <thead class="text-xs text-white uppercase bg-slate-800">
                <tr>
                  <th class="px-3 py-3 text-center w-12">#</th>
                  <th class="px-4 py-3">قوتابی</th>
                  <th class="px-4 py-3">قۆناغ</th>
                  <th class="px-3 py-3 text-center w-20">گرووپ</th>
                  <th class="px-4 py-3 text-center w-36">نمرە</th>
                </tr>
              </thead>
              <tbody class="divide-y text-xs md:text-sm divide-gray-100 bg-white">
                <tr v-for="(student, index) in filteredStudents" :key="student.student_id" @click="focusInput(index)"
                  :class="[
                    'hover:bg-blue-50/70 transition-colors cursor-pointer',
                    selectedRow === index ? 'bg-blue-50' : ''
                  ]">
                  <td class="px-3 py-3 font-mono text-center text-gray-400">{{ index + 1 }}</td>
                  <td class="px-4 py-3 font-bold text-gray-800">{{ student.student_name }}</td>
                  <td class="px-4 py-3 text-gray-600">
                    <span class="inline-flex items-center bg-gray-100 text-gray-700 text-xs px-2 py-0.5 rounded-md font-medium border border-gray-200">
                      {{ student.department_name }}
                    </span>
                  </td>
                  <td class="px-3 py-3 text-center font-bold text-amber-800">
                    <span class="bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-md">
                      {{ student.student_group }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-center" @click.stop>
                    <input
                      ref="markInputs"
                      type="number"
                      min="0"
                      :max="form.quiz_mark || 10"
                      v-model="student.mark"
                      @wheel.prevent
                      class="w-20 mx-auto border border-gray-300 p-1.5 rounded-lg text-center font-bold text-gray-900 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                      placeholder="-"
                    />
                  </td>
                </tr>

                <tr v-if="filteredStudents.length === 0">
                  <td colspan="5" class="text-center py-12 text-gray-400 text-sm font-medium">
                    🔍 هیچ قوتابییەک نەدۆزرایەوە. تکایە لە سەرەوە بەلایەنیکەم گرووپێک هەڵبژێرە.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Submit Button -->
        <div class="text-center pt-2">
          <button type="submit"
            class="w-full sm:w-auto bg-purple-600 hover:bg-purple-700 text-white px-8 py-3 rounded-xl transition-all shadow-sm font-bold text-base cursor-pointer disabled:opacity-50">
            💾 پاشەکەوتکردنی کویزی هاوبەش
          </button>
        </div>
      </form>

      <!-- Confirmation Modal -->
      <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
        @click.self="showModal = false">
        <div
          class="bg-white rounded-2xl p-6 sm:p-7 max-w-md w-full shadow-xl border border-gray-100 text-center">
          <div class="text-4xl mb-3">📝</div>
          <h3 class="text-lg font-bold text-gray-800 mb-2">دڵنیای لە تۆمارکردنی ئەم کویزە هاوبەشە؟</h3>
          <p class="text-xs text-gray-500 mb-6 leading-relaxed">
            کویزەکە و نمرە داخڵکراوەکان بە شێوەیەکی جیاواز بۆ هەر ({{ props.subjects.length }}) بابەتە هەڵبژێردراوەکە تۆمار دەکرێن.
          </p>
          <div class="flex flex-col sm:flex-row justify-center gap-2.5">
            <button @click="showModal = false"
              class="w-full sm:w-auto bg-gray-100 text-gray-700 px-6 py-2.5 rounded-xl hover:bg-gray-200 font-semibold text-xs transition cursor-pointer">
              پەشیمان بوونەوە
            </button>
            <button @click="confirmSubmit"
              class="w-full sm:w-auto bg-purple-600 text-white px-6 py-2.5 rounded-xl hover:bg-purple-700 font-semibold text-xs transition cursor-pointer disabled:opacity-50"
              :disabled="form.processing">
              <span v-if="form.processing">تۆمار دەکرێت...</span>
              <span v-else>بەڵێ، تۆماری بکە</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>

