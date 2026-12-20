<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { ref, computed, watch } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

const props = defineProps({
  plans: Object,
  subjects: Array,
  groups: Array,
  filters: Object,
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

const search = ref(props.filters?.search || '');
const selectedSubject = ref(props.filters?.subject_id ? String(props.filters.subject_id) : '');
const selectedGroup = ref(props.filters?.group || '');
const selectedDate = ref(props.filters?.date || '');

const currentSubjectName = computed(() => {
  if (!selectedSubject.value) return '';
  const s = props.subjects?.find((sub) => String(sub.id) === String(selectedSubject.value));
  return s ? s.name : '';
});

function applyFilters() {
  router.get(
    route('teacher.plans.index'),
    {
      search: search.value || undefined,
      subject_id: selectedSubject.value || undefined,
      group: selectedGroup.value || undefined,
      date: selectedDate.value || undefined,
    },
    { preserveState: true, replace: true }
  );
}

function resetFilters() {
  search.value = '';
  selectedSubject.value = '';
  selectedGroup.value = '';
  selectedDate.value = '';
  router.get(route('teacher.plans.index'));
}

function deletePlan(id) {
  if (confirm('ئایا دڵنیایت لە سڕینەوەی ئەم بابەتە؟')) {
    router.delete(route('teacher.plans.destroy', id), {
      preserveScroll: true,
    });
  }
}

// Edit Modal State & Logic
const showEditModal = ref(false);
const editingPlan = ref(null);
const editForm = useForm({
  title: '',
  date: '',
  groups: [],
  lesson_duration: '',
});

function openEditModal(plan) {
  editingPlan.value = plan;

  let planGroups = [];
  if (Array.isArray(plan.groups)) {
    planGroups = [...plan.groups];
  } else if (typeof plan.groups === 'string') {
    try {
      const parsed = JSON.parse(plan.groups);
      if (Array.isArray(parsed)) planGroups = parsed;
      else if (plan.groups) planGroups = [plan.groups];
    } catch (e) {
      if (plan.groups) planGroups = [plan.groups];
    }
  }

  editForm.title = plan.title || '';
  editForm.date = formatDate(plan.date);
  editForm.groups = planGroups;
  editForm.lesson_duration = plan.lesson_duration ? String(plan.lesson_duration) : '';
  editForm.clearErrors();
  showEditModal.value = true;
}

function closeEditModal() {
  showEditModal.value = false;
  editingPlan.value = null;
  editForm.reset();
  editForm.clearErrors();
}

function toggleEditGroup(g) {
  const index = editForm.groups.indexOf(g);
  if (index > -1) {
    editForm.groups.splice(index, 1);
  } else {
    editForm.groups.push(g);
  }
}

function submitEdit() {
  if (!editingPlan.value) return;

  editForm.put(route('teacher.plans.update', editingPlan.value.id), {
    preserveScroll: true,
    onSuccess: () => {
      closeEditModal();
    },
  });
}

function formatGroups(groups) {
  if (!groups) return '-';
  if (Array.isArray(groups)) {
    return groups.length ? groups.join(' ، ') : '-';
  }
  try {
    const parsed = JSON.parse(groups);
    if (Array.isArray(parsed)) return parsed.length ? parsed.join(' ، ') : '-';
  } catch (e) {
    // raw string
  }
  return groups || '-';
}

function formatLessonNumbers(lessons) {
  if (!lessons) return '-';
  if (Array.isArray(lessons)) {
    return lessons.map((l) => `وانەی ${l}`).join(' ، ');
  }
  return lessons;
}

function formatDate(dateStr) {
  if (!dateStr) return '-';
  try {
    return String(dateStr).substring(0, 10);
  } catch (e) {
    return dateStr;
  }
}
</script>

<template>
  <Head title="پلان و ناونیشانی وانەکان" />
  <Layout>
    <div class="max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 py-6 md:py-8" dir="rtl">
      
      <!-- Header Card -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 md:p-6 mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
          <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-200/80 flex items-center justify-center text-2xl shrink-0">
              📖
            </div>
            <div>
              <div class="flex items-center gap-2 flex-wrap">
                <h1 class="text-slate-800 font-bold text-lg md:text-2xl">
                  پلان و ناونیشانی وانەکان
                </h1>
                <span
                  v-if="currentSubjectName"
                  class="bg-amber-100 text-amber-900 text-xs font-semibold px-2.5 py-1 rounded-full border border-amber-200"
                >
                  {{ currentSubjectName }}
                </span>
                <span
                  v-else-if="props.plans?.total"
                  class="bg-slate-100 text-slate-700 text-xs font-semibold px-2.5 py-1 rounded-full"
                >
                  {{ props.plans.total }} تۆمار
                </span>
              </div>
              <p class="text-slate-500 text-sm mt-0.5 font-medium">
                لیستی تەواوی ئەو بابەتانەی لە کاتی وەرگرتنی ئامادەبوون تۆمارکراون لە خشتەی پلان
              </p>
            </div>
          </div>

          <Link
            :href="route('home')"
            class="inline-flex items-center justify-center gap-1.5 bg-slate-800 text-white text-sm font-semibold px-4 py-2.5 rounded-xl hover:bg-slate-900 transition self-start md:self-auto shadow-xs"
          >
            ↩️ گەڕانەوە 
          </Link>
        </div>
      </div>

      <!-- Filters Card -->
      <div class="bg-white p-4 sm:p-5 rounded-2xl shadow-sm border border-slate-200/80 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">🔍 گەڕان بەپێی ناونیشان:</label>
            <input
              type="text"
              v-model="search"
              @keyup.enter="applyFilters"
              placeholder="ناونیشانی بابەت بنووسە..."
              class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition outline-none"
            />
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">📚 فلتەر بەپێی بابەت:</label>
            <select
              v-model="selectedSubject"
              @change="applyFilters"
              class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition outline-none"
            >
              <option value="">هەموو بابەتەکان</option>
              <option v-for="s in props.subjects" :key="s.id" :value="String(s.id)">
                {{ s.name }} ({{ s.subject_code }})
              </option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">👥 فلتەر بەپێی گرووپ:</label>
            <select
              v-model="selectedGroup"
              @change="applyFilters"
              class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition outline-none"
            >
              <option value="">هەموو گرووپەکان</option>
              <option v-for="g in (props.groups || ['A', 'B', 'C', 'D'])" :key="g" :value="g">
                گرووپی {{ g }}
              </option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">📅 فلتەر بەپێی بەروار:</label>
            <input
              type="date"
              v-model="selectedDate"
              @change="applyFilters"
              class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition outline-none"
            />
          </div>

          <div class="flex gap-2">
            <button
              @click="applyFilters"
              class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold py-2 px-4 rounded-xl transition shadow-xs cursor-pointer"
            >
              🔍 گەڕان
            </button>
            <button
              @click="resetFilters"
              class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold py-2 px-3.5 rounded-xl transition cursor-pointer"
              title="پاککردنەوەی فلتەرەکان"
            >
              پاککردنەوە
            </button>
          </div>
        </div>
      </div>

      <!-- Plans Table -->
      <div v-if="props.plans?.data && props.plans.data.length > 0" class="bg-white shadow-sm rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-right border-collapse">
            <thead>
              <tr class="bg-slate-800 text-slate-100 text-sm">
                <th class="py-3.5 px-4 font-semibold text-center w-12">#</th>
                <th class="py-3.5 px-4 font-semibold">📖 ناونیشانی بابەت (Title)</th>
                <th class="py-3.5 px-4 font-semibold">📚 بابەت</th>
                <th class="py-3.5 px-4 font-semibold">🏫 قۆناغ</th>
                <th class="py-3.5 px-4 font-semibold">👥 گرووپ</th>
                <th class="py-3.5 px-4 font-semibold">📅 بەروار</th>
                <th class="py-3.5 px-4 font-semibold">🔢 وانەکان</th>
                <th class="py-3.5 px-4 font-semibold">⏱️ ماوە</th>
                <th class="py-3.5 px-4 font-semibold text-center">کردار</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-sm">
              <tr
                v-for="(plan, index) in props.plans.data"
                :key="plan.id"
                class="hover:bg-slate-50/80 transition"
              >
                <td class="py-3.5 px-4 font-mono text-center text-slate-400">
                  {{ (props.plans.from || 1) + index }}
                </td>
                <td class="py-3.5 px-4 font-bold text-slate-900">
                  {{ plan.title }}
                </td>
                <td class="py-3.5 px-4">
                  <span class="inline-flex items-center bg-blue-50 text-blue-700 border border-blue-200/70 text-xs font-semibold px-2.5 py-1 rounded-lg">
                    {{ plan.subject?.name || '-' }}
                  </span>
                </td>
                <td class="py-3.5 px-4 text-slate-700">
                  {{ plan.grade?.class_name || '-' }}
                </td>
                <td class="py-3.5 px-4">
                  <span
                    v-if="plan.groups && (Array.isArray(plan.groups) ? plan.groups.length : plan.groups)"
                    class="inline-flex items-center bg-amber-50 text-amber-800 border border-amber-200/70 text-xs font-bold px-2.5 py-1 rounded-lg"
                  >
                    {{ formatGroups(plan.groups) }}
                  </span>
                  <span v-else class="text-slate-400 font-mono">-</span>
                </td>
                <td class="py-3.5 px-4 font-mono text-slate-600">
                  {{ formatDate(plan.date) }}
                </td>
                <td class="py-3.5 px-4 text-slate-700">
                  {{ formatLessonNumbers(plan.lesson_numbers) }}
                </td>
                <td class="py-3.5 px-4 font-mono text-slate-600">
                  <span v-if="plan.lesson_duration">{{ plan.lesson_duration }} خولەک</span>
                  <span v-else>-</span>
                </td>
                <td class="py-3.5 px-4 text-center">
                  <div class="inline-flex items-center gap-1.5">
                    <button
                      @click="openEditModal(plan)"
                      class="inline-flex items-center gap-1 text-blue-600 hover:text-white bg-blue-50 hover:bg-blue-600 border border-blue-200 font-semibold text-xs px-2.5 py-1.5 rounded-lg transition cursor-pointer"
                      title="دەستکاری کردنی بابەت"
                    >
                      ✏️ دەستکاری
                    </button>
                    <button
                      @click="deletePlan(plan.id)"
                      class="inline-flex items-center gap-1 text-red-600 hover:text-white bg-red-50 hover:bg-red-600 border border-red-200 font-semibold text-xs px-2.5 py-1.5 rounded-lg transition cursor-pointer"
                      title="سڕینەوەی بابەت"
                    >
                      🗑️ سڕینەوە
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <div v-if="props.plans.links && props.plans.links.length > 3" class="p-4 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60">
          <div class="text-xs font-medium text-slate-500">
            نیشاندانی {{ props.plans.from || 0 }} بۆ {{ props.plans.to || 0 }} لە کۆی {{ props.plans.total || 0 }} تۆمار
          </div>
          <div class="flex gap-1 flex-wrap">
            <template v-for="(link, i) in props.plans.links" :key="i">
              <Link
                v-if="link.url"
                :href="link.url"
                v-html="link.label"
                class="px-3 py-1 text-xs rounded-lg border transition font-medium"
                :class="[
                  link.active
                    ? 'bg-blue-600 text-white border-blue-600 font-bold shadow-xs'
                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100'
                ]"
              />
              <span
                v-else
                v-html="link.label"
                class="px-3 py-1 text-xs rounded-lg border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed select-none"
              />
            </template>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div v-else class="bg-white rounded-2xl p-12 text-center shadow-sm border border-slate-200/80">
        <div class="text-5xl mb-3">📭</div>
        <h3 class="text-lg font-bold text-slate-800 mb-1">هیچ ناونیشانێکی بابەت نەدۆزرایەوە</h3>
        <p class="text-slate-500 text-sm max-w-md mx-auto">
          کاتێک لە وەرگرتنی ئامادەبوون ناونیشانی وانە دەنووسیت، ڕاستەوخۆ لێرەدا دەردەکەوێت و تۆمار دەبێت.
        </p>
      </div>

      <!-- Edit Modal -->
      <div
        v-if="showEditModal"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4 animate-fade-in"
        @click.self="closeEditModal"
      >
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-lg overflow-hidden">
          
          <!-- Modal Header -->
          <div class="bg-slate-800 text-white px-5 py-4 flex items-center justify-between">
            <div class="flex items-center gap-2">
              <span class="text-xl">✏️</span>
              <h3 class="font-bold text-base md:text-lg">دەستکاریکردنی بابەتی پلان</h3>
            </div>
            <button
              @click="closeEditModal"
              class="text-slate-400 hover:text-white text-lg font-bold p-1 transition cursor-pointer"
            >
              ✕
            </button>
          </div>

          <!-- Modal Body Form -->
          <form @submit.prevent="submitEdit" class="p-5 space-y-4">
            
            <!-- Subject & Grade info banner -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 flex items-center justify-between text-xs text-slate-700">
              <div>
                <span class="font-bold text-slate-500">بابەت: </span>
                <span class="font-bold text-blue-600">{{ editingPlan?.subject?.name || '-' }}</span>
              </div>
              <div>
                <span class="font-bold text-slate-500">قۆناغ: </span>
                <span class="font-bold text-slate-800">{{ editingPlan?.grade?.class_name || '-' }}</span>
              </div>
            </div>

            <!-- Title -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">
                📖 ناونیشانی بابەت (Title): <span class="text-red-500">*</span>
              </label>
              <textarea
                v-model="editForm.title"
                rows="2"
                required
                placeholder="ناونیشانی وانەکە بنووسە..."
                class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition outline-none"
              ></textarea>
              <span v-if="editForm.errors.title" class="text-xs text-red-600 font-semibold block mt-1">
                {{ editForm.errors.title }}
              </span>
            </div>

            <!-- Groups selection -->
            <div>
              <label class="block text-xs font-bold text-slate-700 mb-1.5">
                👥 گرووپەکان:
              </label>
              <div class="flex flex-wrap gap-2">
                <button
                  type="button"
                  v-for="g in (props.groups || ['A', 'B', 'C', 'D'])"
                  :key="g"
                  @click="toggleEditGroup(g)"
                  :class="[
                    editForm.groups.includes(g)
                      ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                      : 'bg-slate-100 text-slate-700 border-slate-300 hover:bg-slate-200'
                  ]"
                  class="px-4 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer"
                >
                  گرووپی {{ g }}
                </button>
              </div>
              <span v-if="editForm.errors.groups" class="text-xs text-red-600 font-semibold block mt-1">
                {{ editForm.errors.groups }}
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <!-- Date -->
              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                  📅 بەروار: <span class="text-red-500">*</span>
                </label>
                <input
                  type="date"
                  v-model="editForm.date"
                  required
                  class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition outline-none"
                />
                <span v-if="editForm.errors.date" class="text-xs text-red-600 font-semibold block mt-1">
                  {{ editForm.errors.date }}
                </span>
              </div>

              <!-- Lesson Duration -->
              <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">
                  ⏱️ ماوەی وانە:
                </label>
                <select
                  v-model="editForm.lesson_duration"
                  class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-sm text-slate-800 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition outline-none"
                >
                  <option value="">دیارینەکراوە</option>
                  <option value="35">35 خولەک</option>
                  <option value="40">40 خولەک</option>
                  <option value="70">70 خولەک</option>
                  <option value="75">75 خولەک</option>
                  <option value="90">90 خولەک</option>
                </select>
                <span v-if="editForm.errors.lesson_duration" class="text-xs text-red-600 font-semibold block mt-1">
                  {{ editForm.errors.lesson_duration }}
                </span>
              </div>
            </div>

            <!-- Modal Footer Actions -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
              <button
                type="button"
                @click="closeEditModal"
                :disabled="editForm.processing"
                class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 transition cursor-pointer"
              >
                پاشگەزبوونەوە
              </button>
              <button
                type="submit"
                :disabled="editForm.processing"
                class="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 transition shadow-xs cursor-pointer inline-flex items-center gap-1.5"
              >
                <span v-if="editForm.processing">تۆماردەکرێت...</span>
                <span v-else>💾 پاشەکەوتکردن</span>
              </button>
            </div>

          </form>

        </div>
      </div>

    </div>
  </Layout>
</template>
