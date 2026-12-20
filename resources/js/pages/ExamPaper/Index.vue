<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { ref, computed, watch } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

const props = defineProps({
  subject: Object,
  papers: Array,
  availablePapers: {
    type: Array,
    default: () => [],
  },
  teacher_name: String,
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

const activeFilter = ref('all'); // all | theory | practical

const theoryCount = computed(() => props.papers.filter((p) => p.exam_type === 'theory').length);
const practicalCount = computed(() => props.papers.filter((p) => p.exam_type === 'practical').length);

const filteredPapers = computed(() => {
  if (activeFilter.value === 'all') return props.papers;
  return props.papers.filter((p) => p.exam_type === activeFilter.value);
});

function duplicatePaper(paperId) {
  router.post(
    route('teacher.subject.exam-papers.duplicate', {
      subject: props.subject.id,
      examPaper: paperId,
    }),
    {},
    { preserveScroll: true }
  );
}

const paperToDelete = ref(null);
const isDeleting = ref(false);
const mouseDownOnBackdrop = ref(false);

function requestDeletePaper(paper) {
  paperToDelete.value = paper;
  mouseDownOnBackdrop.value = false;
}

function closeDeleteModal() {
  if (isDeleting.value) return;
  paperToDelete.value = null;
  mouseDownOnBackdrop.value = false;
}

function onBackdropMouseDown(e) {
  mouseDownOnBackdrop.value = e.target === e.currentTarget;
}

function onBackdropClick(e) {
  if (e.target === e.currentTarget && mouseDownOnBackdrop.value) {
    closeDeleteModal();
  }
  mouseDownOnBackdrop.value = false;
}

function confirmDeletePaper() {
  if (!paperToDelete.value || isDeleting.value) return;
  isDeleting.value = true;

  router.delete(
    route('teacher.subject.exam-papers.destroy', {
      subject: props.subject.id,
      examPaper: paperToDelete.value.id,
    }),
    {
      preserveScroll: true,
      onFinish: () => {
        isDeleting.value = false;
        paperToDelete.value = null;
      },
    }
  );
}

const copyModalOpen = ref(false);
const copySearch = ref('');
const copyTypeFilter = ref('all'); // all | theory | practical
const selectedSourcePaperId = ref(null);
const isCopyingFromSubject = ref(false);
const copyBackdropMouseDown = ref(false);

const filteredAvailablePapers = computed(() => {
  const query = copySearch.value.trim().toLowerCase();
  return (props.availablePapers || []).filter((p) => {
    if (copyTypeFilter.value !== 'all' && p.exam_type !== copyTypeFilter.value) {
      return false;
    }
    if (!query) return true;
    const titleMatch = (p.title || '').toLowerCase().includes(query);
    const subjectMatch = (p.subject_name || '').toLowerCase().includes(query);
    const gradeMatch = (p.grades || []).some((g) => (g || '').toLowerCase().includes(query));
    return titleMatch || subjectMatch || gradeMatch;
  });
});

function openCopyFromSubjectModal() {
  copySearch.value = '';
  copyTypeFilter.value = 'all';
  const firstCompatible = (props.availablePapers || []).find((p) => p.is_compatible);
  selectedSourcePaperId.value = firstCompatible ? firstCompatible.id : null;
  copyBackdropMouseDown.value = false;
  copyModalOpen.value = true;
}

function closeCopyFromSubjectModal() {
  if (isCopyingFromSubject.value) return;
  copyModalOpen.value = false;
  copyBackdropMouseDown.value = false;
}

function onCopyBackdropMouseDown(e) {
  copyBackdropMouseDown.value = e.target === e.currentTarget;
}

function onCopyBackdropClick(e) {
  if (e.target === e.currentTarget && copyBackdropMouseDown.value) {
    closeCopyFromSubjectModal();
  }
  copyBackdropMouseDown.value = false;
}

function confirmCopyFromSubject() {
  if (!selectedSourcePaperId.value || isCopyingFromSubject.value) return;
  isCopyingFromSubject.value = true;

  router.post(
    route('teacher.subject.exam-papers.copy-from-subject', {
      subject: props.subject.id,
    }),
    {
      source_exam_paper_id: selectedSourcePaperId.value,
    },
    {
      preserveScroll: true,
      onFinish: () => {
        isCopyingFromSubject.value = false;
      },
    }
  );
}

function langLabel(lang) {
  if (lang === 'ku') return 'کوردی';
  if (lang === 'ar') return 'عەرەبی';
  return 'English';
}
</script>

<template>
  <Layout>
    <div class="w-full px-3 sm:px-5 lg:px-6 py-6 md:py-8 text-[0.89rem]" dir="rtl">
      <!-- Header Card -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 md:p-6 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div class="flex items-start gap-4">
            <div class="w-14 h-14 rounded-xl bg-sky-50 border border-sky-100 flex items-center justify-center text-[1.68rem] shrink-0">
              📄
            </div>
            <div>
              <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-slate-800 font-bold text-[1.12rem] md:text-[1.34rem]">
                  پرسیارەکانی تاقیکردنەوە — {{ subject.name }}
                </h1>
                <span
                  v-if="subject.practically"
                  class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[0.78rem] font-bold px-3 py-1 rounded-full"
                >
                  تیۆری + پڕاکتیکی
                </span>
                <span
                  v-else
                  class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 border border-indigo-200 text-[0.78rem] font-bold px-3 py-1 rounded-full"
                >
                  تیۆری
                </span>
              </div>
              <div class="flex flex-wrap items-center gap-2 mt-2 text-[0.89rem] text-slate-600">
                <span>مامۆستا: <strong class="text-slate-800">{{ teacher_name }}</strong></span>
                <span v-if="subject.grades?.length" class="text-slate-300">|</span>
                <span
                  v-for="g in subject.grades"
                  :key="g.id"
                  class="bg-slate-100 text-slate-700 text-[0.78rem] font-semibold px-2.5 py-0.5 rounded-md border border-slate-200/70"
                >
                  {{ g.class_name }}
                </span>
              </div>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            <Link
              :href="route('teacher.subject.exam-papers.create', { subject: subject.id, type: 'theory' })"
              class="inline-flex items-center gap-2 bg-indigo-600 text-white text-[0.89rem] font-semibold px-4 py-2.5 rounded-xl hover:bg-indigo-700 shadow-sm shadow-indigo-600/20 transition"
            >
              <span class="text-white font-bold leading-none">+</span>
              <span>دانانی پرسیاری تیۆری</span>
            </Link>

            <Link
              v-if="subject.practically"
              :href="route('teacher.subject.exam-papers.create', { subject: subject.id, type: 'practical' })"
              class="inline-flex items-center gap-2 bg-emerald-600 text-white text-[0.89rem] font-semibold px-4 py-2.5 rounded-xl hover:bg-emerald-700 shadow-sm shadow-emerald-600/20 transition"
            >
              <span>💻</span>
              <span>دانانی پرسیاری پڕاکتیکی</span>
            </Link>

            <button
              v-if="availablePapers?.length"
              type="button"
              @click="openCopyFromSubjectModal"
              class="inline-flex items-center gap-2 bg-sky-50 text-sky-700 border border-sky-200 text-[0.89rem] font-semibold px-4 py-2.5 rounded-xl hover:bg-sky-600 hover:text-white transition cursor-pointer"
            >
              <span>📥</span>
              <span>کۆپیکردن لە وانەی تر</span>
            </button>

            <Link
              :href="route('home')"
              class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-700 border border-slate-200 text-[0.89rem] font-semibold px-4 py-2.5 rounded-xl hover:bg-slate-200 transition"
            >
              ↩ گەڕانەوە
            </Link>
          </div>
        </div>

        <!-- Filter Tabs -->
        <div
          v-if="subject.practically || practicalCount > 0"
          class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-2.5"
        >
          <button
            @click="activeFilter = 'all'"
            :class="[
              'px-4 py-2 rounded-xl text-[0.78rem] font-bold transition cursor-pointer',
              activeFilter === 'all'
                ? 'bg-slate-800 text-white'
                : 'bg-slate-100 text-slate-700 hover:bg-slate-200',
            ]"
          >
            هەمووی ({{ papers.length }})
          </button>
          <button
            @click="activeFilter = 'theory'"
            :class="[
              'px-4 py-2 rounded-xl text-[0.78rem] font-bold transition cursor-pointer',
              activeFilter === 'theory'
                ? 'bg-indigo-600 text-white'
                : 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100',
            ]"
          >
            📘 تیۆری ({{ theoryCount }})
          </button>
          <button
            @click="activeFilter = 'practical'"
            :class="[
              'px-4 py-2 rounded-xl text-[0.78rem] font-bold transition cursor-pointer',
              activeFilter === 'practical'
                ? 'bg-emerald-600 text-white'
                : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100',
            ]"
          >
            💻 پڕاکتیکی ({{ practicalCount }})
          </button>
        </div>
      </div>

      <!-- Papers List -->
      <div v-if="filteredPapers.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <div
          v-for="paper in filteredPapers"
          :key="paper.id"
          class="bg-white rounded-2xl border border-slate-200/80 shadow-xs hover:shadow-md transition p-5 flex flex-col justify-between"
        >
          <div>
            <!-- Top Badges -->
            <div class="flex items-center justify-between gap-2 mb-3">
              <div class="flex items-center gap-2 flex-wrap">
                <span
                  :class="[
                    'text-[0.78rem] font-bold px-3 py-0.5 rounded-full border',
                    paper.exam_type === 'practical'
                      ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                      : 'bg-indigo-50 text-indigo-700 border-indigo-200',
                  ]"
                >
                  {{ paper.exam_type === 'practical' ? '💻 پڕاکتیکی' : '📘 تیۆری' }}
                </span>
                <span class="text-[0.78rem] font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                  {{ langLabel(paper.language) }}
                </span>
              </div>
              <span
                :class="[
                  'text-[0.78rem] font-bold px-2.5 py-0.5 rounded-lg',
                  paper.status === 'final'
                    ? 'bg-teal-50 text-teal-700 border border-teal-200'
                    : 'bg-amber-50 text-amber-700 border border-amber-200',
                ]"
              >
                {{ paper.status === 'final' ? 'ئامادە بۆ چاپ' : 'ڕەشنووس' }}
              </span>
            </div>

            <!-- Title & Meta -->
            <h3 class="font-bold text-slate-800 text-[1rem] mb-1 line-clamp-1" :title="paper.title">
              {{ paper.title }}
            </h3>
            <p class="text-[0.78rem] text-slate-500 mb-4">
              {{ paper.stage_label || '—' }} • {{ paper.academic_year || '' }}
            </p>

            <!-- Info Grid -->
            <div class="grid grid-cols-3 gap-2 bg-slate-50 rounded-xl p-3 border border-slate-100 text-center mb-4">
              <div>
                <div class="text-[0.78rem] text-slate-500">کۆی نمرە</div>
                <div class="font-bold text-slate-800 text-[0.89rem]">{{ paper.total_marks }}</div>
              </div>
              <div class="border-x border-slate-200/80">
                <div class="text-[0.78rem] text-slate-500">پرسیارەکان</div>
                <div class="font-bold text-slate-800 text-[0.89rem]">{{ paper.questions_count }}</div>
              </div>
              <div>
                <div class="text-[0.78rem] text-slate-500">بەروار</div>
                <div class="font-bold text-slate-700 text-[0.78rem] mt-0.5">{{ paper.exam_date || '—' }}</div>
              </div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
            <Link
              :href="route('teacher.subject.exam-papers.edit', { subject: subject.id, examPaper: paper.id })"
              class="flex-1 inline-flex items-center justify-center gap-1.5 bg-slate-800 text-white text-[0.78rem] font-semibold px-3 py-2.5 rounded-xl hover:bg-slate-900 transition"
            >
              ✏️ دەستکاری
            </Link>
            <a
              :href="route('teacher.subject.exam-papers.print', { subject: subject.id, examPaper: paper.id })"
              target="_blank"
              class="inline-flex items-center justify-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[0.78rem] font-semibold px-3 py-2.5 rounded-xl hover:bg-emerald-600 hover:text-white transition"
              title="چاپکردن / PDF"
            >
              🖨️ چاپ
            </a>
            <a
              :href="route('teacher.subject.exam-papers.word', { subject: subject.id, examPaper: paper.id })"
              class="inline-flex items-center justify-center gap-1 bg-blue-50 text-blue-700 border border-blue-200 text-[0.78rem] font-semibold px-3 py-2.5 rounded-xl hover:bg-blue-600 hover:text-white transition"
              title="داگرتنی Word (.docx)"
            >
              📘 Word
            </a>
            <button
              @click="duplicatePaper(paper.id)"
              class="inline-flex items-center justify-center bg-slate-100 text-slate-700 border border-slate-200 text-[0.78rem] font-semibold px-3 py-2.5 rounded-xl hover:bg-slate-200 transition cursor-pointer"
              title="کۆپیکردن"
            >
              📋
            </button>
            <button
              @click="requestDeletePaper(paper)"
              class="inline-flex items-center justify-center bg-rose-50 text-rose-600 border border-rose-200 text-[0.78rem] font-semibold px-3 py-2.5 rounded-xl hover:bg-rose-600 hover:text-white transition cursor-pointer"
              title="سڕینەوە"
            >
              🗑️
            </button>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div
        v-else
        class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-xs"
      >
        <div class="text-[2.68rem] mb-3">📝</div>
        <h3 class="text-slate-800 font-bold text-[1.12rem]">هێشتا هیچ ئەسیلەیەک دانەنراوە</h3>
        <p class="text-slate-600 text-[0.89rem] mt-2 max-w-lg mx-auto">
          دەتوانیت پرسیاری تاقیکردنەوە بە کڵێشەی فەرمی پەیمانگە بە شێوەیەکی ڕێکخراو دروست بکەیت و ڕاستەوخۆ چاپی بکەیت یان وەک فایلێکی Word دایبگریت.
        </p>
        <div class="mt-6 flex items-center justify-center gap-3 flex-wrap">
          <Link
            :href="route('teacher.subject.exam-papers.create', { subject: subject.id, type: 'theory' })"
            class="inline-flex items-center gap-2 bg-indigo-600 text-white text-[0.89rem] font-semibold px-5 py-2.5 rounded-xl hover:bg-indigo-700 transition"
          >
            ➕ دانانی پرسیاری تیۆری
          </Link>
          <Link
            v-if="subject.practically"
            :href="route('teacher.subject.exam-papers.create', { subject: subject.id, type: 'practical' })"
            class="inline-flex items-center gap-2 bg-emerald-600 text-white text-[0.89rem] font-semibold px-5 py-2.5 rounded-xl hover:bg-emerald-700 transition"
          >
            💻 دانانی پرسیاری پڕاکتیکی
          </Link>
          <button
            v-if="availablePapers?.length"
            type="button"
            @click="openCopyFromSubjectModal"
            class="inline-flex items-center gap-2 bg-sky-50 text-sky-700 border border-sky-200 text-[0.89rem] font-semibold px-5 py-2.5 rounded-xl hover:bg-sky-600 hover:text-white transition cursor-pointer"
          >
            <span>📥</span>
            <span>کۆپیکردن لە وانەی تر</span>
          </button>
        </div>
      </div>

      <!-- Copy From Another Subject Modal -->
      <Teleport to="body">
        <Transition
          enter-active-class="transition duration-150 ease-out"
          enter-from-class="opacity-0"
          enter-to-class="opacity-100"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="opacity-100"
          leave-to-class="opacity-0"
        >
          <div
            v-if="copyModalOpen"
            dir="rtl"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
            @mousedown="onCopyBackdropMouseDown"
            @click="onCopyBackdropClick"
          >
            <div
              class="w-full max-w-2xl rounded-2xl bg-white border border-slate-200/90 shadow-xl overflow-hidden text-right flex flex-col max-h-[85vh]"
              role="dialog"
              aria-modal="true"
            >
              <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                <div>
                  <h3 class="text-[1rem] font-bold text-slate-800">
                    کۆپیکردنی ئەسیلە لە وانەی ترەوە
                  </h3>
                  <p class="text-[0.78rem] text-slate-500 mt-0.5">
                    ئەسیلەیەکی ئامادەکراو هەڵبژێرە تا بۆ وانەی <strong class="text-slate-700">{{ subject.name }}</strong> کۆپی بکرێت.
                  </p>
                </div>
                <button
                  type="button"
                  @click="closeCopyFromSubjectModal"
                  :disabled="isCopyingFromSubject"
                  class="w-9 h-9 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200 flex items-center justify-center font-bold transition cursor-pointer disabled:opacity-50"
                >
                  ✕
                </button>
              </div>

              <div class="px-6 py-3.5 bg-slate-50/70 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center gap-3">
                <input
                  v-model="copySearch"
                  type="text"
                  placeholder="گەڕان بەپێی ناوی ئەسیلە، وانە، یان قۆناغ..."
                  class="flex-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-[0.78rem] text-slate-800 focus:outline-none focus:border-sky-500"
                />
                <div class="flex items-center gap-1.5 shrink-0">
                  <button
                    type="button"
                    @click="copyTypeFilter = 'all'"
                    :class="[
                      'px-3 py-1.5 rounded-lg text-[0.68rem] font-bold transition cursor-pointer',
                      copyTypeFilter === 'all' ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100',
                    ]"
                  >
                    هەمووی
                  </button>
                  <button
                    type="button"
                    @click="copyTypeFilter = 'theory'"
                    :class="[
                      'px-3 py-1.5 rounded-lg text-[0.68rem] font-bold transition cursor-pointer',
                      copyTypeFilter === 'theory' ? 'bg-indigo-600 text-white' : 'bg-white text-indigo-700 border border-indigo-200 hover:bg-indigo-50',
                    ]"
                  >
                    تیۆری
                  </button>
                  <button
                    v-if="subject.practically"
                    type="button"
                    @click="copyTypeFilter = 'practical'"
                    :class="[
                      'px-3 py-1.5 rounded-lg text-[0.68rem] font-bold transition cursor-pointer',
                      copyTypeFilter === 'practical' ? 'bg-emerald-600 text-white' : 'bg-white text-emerald-700 border border-emerald-200 hover:bg-emerald-50',
                    ]"
                  >
                    پڕاکتیکی
                  </button>
                </div>
              </div>

              <div class="p-6 overflow-y-auto space-y-2.5 flex-1">
                <div
                  v-if="filteredAvailablePapers.length === 0"
                  class="text-center py-8 text-slate-500 text-[0.78rem]"
                >
                  هیچ ئەسیلەیەکی گونجاو نەدۆزرایەوە.
                </div>

                <label
                  v-for="srcPaper in filteredAvailablePapers"
                  :key="srcPaper.id"
                  :class="[
                    'flex items-start justify-between gap-4 p-4 rounded-xl border transition',
                    !srcPaper.is_compatible
                      ? 'bg-slate-50 border-slate-200/70 opacity-60 cursor-not-allowed'
                      : selectedSourcePaperId === srcPaper.id
                        ? 'bg-sky-50/70 border-sky-400 ring-1 ring-sky-400 cursor-pointer'
                        : 'bg-white border-slate-200 hover:border-slate-300 cursor-pointer',
                  ]"
                >
                  <div class="flex items-start gap-3 min-w-0">
                    <input
                      type="radio"
                      name="source_exam_paper"
                      :value="srcPaper.id"
                      v-model="selectedSourcePaperId"
                      :disabled="!srcPaper.is_compatible"
                      class="mt-1 accent-sky-600 cursor-pointer disabled:cursor-not-allowed"
                    />
                    <div class="min-w-0">
                      <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-bold text-slate-800 text-[0.78rem] sm:text-[0.89rem]">
                          {{ srcPaper.title }}
                        </span>
                        <span
                          :class="[
                            'text-[0.68rem] font-bold px-2.5 py-0.5 rounded-full border',
                            srcPaper.exam_type === 'practical'
                              ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                              : 'bg-indigo-50 text-indigo-700 border-indigo-200',
                          ]"
                        >
                          {{ srcPaper.exam_type === 'practical' ? 'پڕاکتیکی' : 'تیۆری' }}
                        </span>
                        <span class="text-[0.68rem] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                          {{ langLabel(srcPaper.language) }}
                        </span>
                      </div>
                      <div class="text-[0.68rem] sm:text-[0.78rem] text-slate-600 mt-1 flex flex-wrap items-center gap-2">
                        <span>وانە: <strong class="text-slate-700">{{ srcPaper.subject_name }}</strong></span>
                        <span v-if="srcPaper.grades?.length" class="text-slate-300">•</span>
                        <span v-if="srcPaper.grades?.length">{{ srcPaper.grades.join('، ') }}</span>
                        <span class="text-slate-300">•</span>
                        <span>{{ srcPaper.questions_count }} پرسیار</span>
                        <span class="text-slate-300">•</span>
                        <span>کۆی نمرە: {{ srcPaper.total_marks }}</span>
                      </div>
                      <p v-if="!srcPaper.is_compatible" class="text-[0.68rem] text-rose-600 font-semibold mt-1">
                        ئەم وانەیە پڕاکتیکی نییە بۆیە ئەم ئەسیلەیە بۆی گونجاو نییە.
                      </p>
                    </div>
                  </div>
                </label>
              </div>

              <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50 flex items-center justify-end gap-2.5">
                <button
                  type="button"
                  @click="closeCopyFromSubjectModal"
                  :disabled="isCopyingFromSubject"
                  class="px-4 py-2.5 rounded-xl text-[0.78rem] font-semibold bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200 transition cursor-pointer disabled:opacity-50"
                >
                  پاشگەزبوونەوە
                </button>
                <button
                  type="button"
                  @click="confirmCopyFromSubject"
                  :disabled="!selectedSourcePaperId || isCopyingFromSubject"
                  class="px-4 py-2.5 rounded-xl text-[0.78rem] font-semibold bg-sky-600 text-white hover:bg-sky-700 shadow-sm shadow-sky-600/20 transition cursor-pointer disabled:opacity-50"
                >
                  {{ isCopyingFromSubject ? 'کۆپی دەکرێت...' : 'کۆپیکردن بۆ ئەم وانەیە' }}
                </button>
              </div>
            </div>
          </div>
        </Transition>
      </Teleport>

      <!-- Delete Confirmation Modal -->
      <Teleport to="body">
        <Transition
          enter-active-class="transition duration-150 ease-out"
          enter-from-class="opacity-0"
          enter-to-class="opacity-100"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="opacity-100"
          leave-to-class="opacity-0"
        >
          <div
            v-if="paperToDelete"
            dir="rtl"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
            @mousedown="onBackdropMouseDown"
            @click="onBackdropClick"
          >
            <div
              class="w-full max-w-md rounded-2xl bg-white border border-slate-200/90 shadow-xl overflow-hidden text-right"
              role="dialog"
              aria-modal="true"
            >
              <div class="p-6">
                <div class="flex items-start gap-4">
                  <div class="w-12 h-12 rounded-2xl bg-rose-50 border border-rose-100 text-rose-600 flex items-center justify-center text-[1.34rem] shrink-0">
                    🗑️
                  </div>
                  <div class="flex-1 min-w-0">
                    <h3 class="text-[1rem] font-bold text-slate-800">
                      دڵنیابوونەوە لە سڕینەوە
                    </h3>
                    <p class="text-[0.78rem] text-slate-600 mt-1.5 leading-relaxed">
                      دڵنیایت لە سڕینەوەی ئەسیلەی
                      <span class="font-bold text-slate-800">«{{ paperToDelete.title }}»</span>؟
                      ئەم کردارە گەڕانەوەی نییە.
                    </p>
                  </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2.5">
                  <button
                    type="button"
                    @click="closeDeleteModal"
                    :disabled="isDeleting"
                    class="px-4 py-2.5 rounded-xl text-[0.78rem] font-semibold bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200 transition cursor-pointer disabled:opacity-50"
                  >
                    پاشگەزبوونەوە
                  </button>
                  <button
                    type="button"
                    @click="confirmDeletePaper"
                    :disabled="isDeleting"
                    class="px-4 py-2.5 rounded-xl text-[0.78rem] font-semibold bg-rose-600 text-white hover:bg-rose-700 shadow-sm shadow-rose-600/20 transition cursor-pointer disabled:opacity-50"
                  >
                    {{ isDeleting ? 'دەسڕدرێتەوە...' : 'بەڵێ، بسڕەوە' }}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </Transition>
      </Teleport>
    </div>
  </Layout>
</template>
