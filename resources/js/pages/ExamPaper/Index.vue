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

function deletePaper(paper) {
  if (!confirm(`دڵنیایت لە سڕینەوەی «${paper.title}»؟`)) return;
  router.delete(
    route('teacher.subject.exam-papers.destroy', {
      subject: props.subject.id,
      examPaper: paper.id,
    }),
    { preserveScroll: true }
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
    <div class="w-full px-3 sm:px-5 lg:px-6 py-6 md:py-8 text-base" dir="rtl">
      <!-- Header Card -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 md:p-6 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
          <div class="flex items-start gap-4">
            <div class="w-14 h-14 rounded-xl bg-sky-50 border border-sky-100 flex items-center justify-center text-3xl shrink-0">
              📄
            </div>
            <div>
              <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-slate-800 font-bold text-xl md:text-2xl">
                  پرسیارەکانی تاقیکردنەوە — {{ subject.name }}
                </h1>
                <span
                  v-if="subject.practically"
                  class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-sm font-bold px-3 py-1 rounded-full"
                >
                  تیۆری + پڕاکتیکی
                </span>
                <span
                  v-else
                  class="inline-flex items-center gap-1 bg-indigo-50 text-indigo-700 border border-indigo-200 text-sm font-bold px-3 py-1 rounded-full"
                >
                  تیۆری
                </span>
              </div>
              <div class="flex flex-wrap items-center gap-2 mt-2 text-base text-slate-600">
                <span>مامۆستا: <strong class="text-slate-800">{{ teacher_name }}</strong></span>
                <span v-if="subject.grades?.length" class="text-slate-300">|</span>
                <span
                  v-for="g in subject.grades"
                  :key="g.id"
                  class="bg-slate-100 text-slate-700 text-sm font-semibold px-2.5 py-0.5 rounded-md border border-slate-200/70"
                >
                  {{ g.class_name }}
                </span>
              </div>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            <Link
              :href="route('teacher.subject.exam-papers.create', { subject: subject.id, type: 'theory' })"
              class="inline-flex items-center gap-2 bg-indigo-600 text-white text-base font-semibold px-4 py-2.5 rounded-xl hover:bg-indigo-700 shadow-sm shadow-indigo-600/20 transition"
            >
              <span>➕</span>
              <span>دانانی پرسیاری تیۆری</span>
            </Link>

            <Link
              v-if="subject.practically"
              :href="route('teacher.subject.exam-papers.create', { subject: subject.id, type: 'practical' })"
              class="inline-flex items-center gap-2 bg-emerald-600 text-white text-base font-semibold px-4 py-2.5 rounded-xl hover:bg-emerald-700 shadow-sm shadow-emerald-600/20 transition"
            >
              <span>💻</span>
              <span>دانانی پرسیاری پڕاکتیکی</span>
            </Link>

            <Link
              :href="route('home')"
              class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-700 border border-slate-200 text-base font-semibold px-4 py-2.5 rounded-xl hover:bg-slate-200 transition"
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
              'px-4 py-2 rounded-xl text-sm font-bold transition cursor-pointer',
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
              'px-4 py-2 rounded-xl text-sm font-bold transition cursor-pointer',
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
              'px-4 py-2 rounded-xl text-sm font-bold transition cursor-pointer',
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
                    'text-sm font-bold px-3 py-0.5 rounded-full border',
                    paper.exam_type === 'practical'
                      ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                      : 'bg-indigo-50 text-indigo-700 border-indigo-200',
                  ]"
                >
                  {{ paper.exam_type === 'practical' ? '💻 پڕاکتیکی' : '📘 تیۆری' }}
                </span>
                <span class="text-sm font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 border border-slate-200">
                  {{ langLabel(paper.language) }}
                </span>
              </div>
              <span
                :class="[
                  'text-sm font-bold px-2.5 py-0.5 rounded-lg',
                  paper.status === 'final'
                    ? 'bg-teal-50 text-teal-700 border border-teal-200'
                    : 'bg-amber-50 text-amber-700 border border-amber-200',
                ]"
              >
                {{ paper.status === 'final' ? 'ئامادە بۆ چاپ' : 'ڕەشنووس' }}
              </span>
            </div>

            <!-- Title & Meta -->
            <h3 class="font-bold text-slate-800 text-lg mb-1 line-clamp-1" :title="paper.title">
              {{ paper.title }}
            </h3>
            <p class="text-sm text-slate-500 mb-4">
              {{ paper.stage_label || '—' }} • {{ paper.academic_year || '' }}
            </p>

            <!-- Info Grid -->
            <div class="grid grid-cols-3 gap-2 bg-slate-50 rounded-xl p-3 border border-slate-100 text-center mb-4">
              <div>
                <div class="text-sm text-slate-500">کۆی نمرە</div>
                <div class="font-bold text-slate-800 text-base">{{ paper.total_marks }}</div>
              </div>
              <div class="border-x border-slate-200/80">
                <div class="text-sm text-slate-500">پرسیارەکان</div>
                <div class="font-bold text-slate-800 text-base">{{ paper.questions_count }}</div>
              </div>
              <div>
                <div class="text-sm text-slate-500">بەروار</div>
                <div class="font-bold text-slate-700 text-sm mt-0.5">{{ paper.exam_date || '—' }}</div>
              </div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2">
            <Link
              :href="route('teacher.subject.exam-papers.edit', { subject: subject.id, examPaper: paper.id })"
              class="flex-1 inline-flex items-center justify-center gap-1.5 bg-slate-800 text-white text-sm font-semibold px-3 py-2.5 rounded-xl hover:bg-slate-900 transition"
            >
              ✏️ دەستکاری
            </Link>
            <a
              :href="route('teacher.subject.exam-papers.print', { subject: subject.id, examPaper: paper.id })"
              target="_blank"
              class="inline-flex items-center justify-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 text-sm font-semibold px-3 py-2.5 rounded-xl hover:bg-emerald-600 hover:text-white transition"
              title="چاپکردن / PDF"
            >
              🖨️ چاپ
            </a>
            <a
              :href="route('teacher.subject.exam-papers.word', { subject: subject.id, examPaper: paper.id })"
              class="inline-flex items-center justify-center gap-1 bg-blue-50 text-blue-700 border border-blue-200 text-sm font-semibold px-3 py-2.5 rounded-xl hover:bg-blue-600 hover:text-white transition"
              title="داگرتنی Word (.docx)"
            >
              📘 Word
            </a>
            <button
              @click="duplicatePaper(paper.id)"
              class="inline-flex items-center justify-center bg-slate-100 text-slate-700 border border-slate-200 text-sm font-semibold px-3 py-2.5 rounded-xl hover:bg-slate-200 transition cursor-pointer"
              title="کۆپیکردن"
            >
              📋
            </button>
            <button
              @click="deletePaper(paper)"
              class="inline-flex items-center justify-center bg-rose-50 text-rose-600 border border-rose-200 text-sm font-semibold px-3 py-2.5 rounded-xl hover:bg-rose-600 hover:text-white transition cursor-pointer"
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
        <div class="text-5xl mb-3">📝</div>
        <h3 class="text-slate-800 font-bold text-xl">هێشتا هیچ ئەسیلەیەک دانەنراوە</h3>
        <p class="text-slate-600 text-base mt-2 max-w-lg mx-auto">
          دەتوانیت پرسیاری تاقیکردنەوە بە کڵێشەی فەرمی پەیمانگە بە شێوەیەکی ڕێکخراو دروست بکەیت و ڕاستەوخۆ چاپی بکەیت یان وەک فایلێکی Word دایبگریت.
        </p>
        <div class="mt-6 flex items-center justify-center gap-3 flex-wrap">
          <Link
            :href="route('teacher.subject.exam-papers.create', { subject: subject.id, type: 'theory' })"
            class="inline-flex items-center gap-2 bg-indigo-600 text-white text-base font-semibold px-5 py-2.5 rounded-xl hover:bg-indigo-700 transition"
          >
            ➕ دانانی پرسیاری تیۆری
          </Link>
          <Link
            v-if="subject.practically"
            :href="route('teacher.subject.exam-papers.create', { subject: subject.id, type: 'practical' })"
            class="inline-flex items-center gap-2 bg-emerald-600 text-white text-base font-semibold px-5 py-2.5 rounded-xl hover:bg-emerald-700 transition"
          >
            💻 دانانی پرسیاری پڕاکتیکی
          </Link>
        </div>
      </div>
    </div>
  </Layout>
</template>
