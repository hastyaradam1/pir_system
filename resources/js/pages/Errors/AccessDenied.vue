<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { computed } from 'vue';

const props = defineProps({
  status: {
    type: [Number, String],
    default: 403,
  },
  message: {
    type: String,
    default: '',
  },
  subjectName: {
    type: String,
    default: '',
  },
});

const statusCode = computed(() => Number(props.status) || 403);

const displayMessage = computed(() => {
  const trimmed = String(props.message || '').trim();
  if (trimmed !== '') return trimmed;

  if (statusCode.value === 403) {
    return 'دروستکردن و دەستکاریکردنی پرسیارەکانی تاقیکردنەوە لە لایەن بەڕێوەبەرەوە داخراوە.';
  }
  if (statusCode.value === 404) {
    return 'ئەم پەڕە یان بابەتە بوونی نییە.';
  }
  return 'کێشەیەک لە کاتی کردنەوەی پەڕەکەدا ڕوویدا.';
});

const subtitleText = computed(() => {
  if (statusCode.value === 403) {
    return props.subjectName
      ? `بەشی ئەسیلە بۆ وانەی «${props.subjectName}» لە ئێستادا ڕاگیراوە؛ هەر کات بەڕێوەبەر بیکاتەوە دەتوانیت بەردەوام بیت.`
      : 'ئەم بەشە لە ئێستادا لە ڕێکخستنەکانی سیستەم داخراوە؛ دوای کردنەوەی لە لایەن بەڕێوەبەرەوە دەتوانیت دووبارە بەکاری بهێنیت.';
  }
  return 'دەتوانیت بگەڕێیتەوە بۆ داشبۆرد یان پەڕەی پێشوو.';
});

function goBack() {
  if (window.history.length > 1) {
    window.history.back();
  } else {
    router.visit(route('home'));
  }
}
</script>

<template>
  <Layout>
    <div dir="rtl" class="min-h-[75vh] flex items-center justify-center px-4 py-10">
      <div class="w-full max-w-xl bg-white rounded-3xl border border-slate-200/90 shadow-lg overflow-hidden text-center">
        <div class="h-2 w-full bg-gradient-to-r from-rose-500 via-amber-500 to-indigo-600"></div>

        <div class="p-7 sm:p-10">
          <div class="mx-auto w-20 h-20 rounded-2xl bg-rose-50 border border-rose-200/80 flex items-center justify-center shadow-xs mb-5">
            <span class="text-4xl leading-none">🔒</span>
          </div>

          <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-xs font-extrabold tracking-wide mb-3">
            <span>کۆدی هەڵە</span>
            <span class="font-mono text-rose-600 text-sm">{{ statusCode }}</span>
          </div>

          <h1 class="text-xl sm:text-2xl font-extrabold text-slate-800 leading-snug">
            {{ displayMessage }}
          </h1>

          <p class="text-sm sm:text-base text-slate-600 mt-3 leading-relaxed max-w-md mx-auto">
            {{ subtitleText }}
          </p>

          <div class="mt-7 pt-5 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-center gap-3">
            <Link
              :href="route('home')"
              class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold px-6 py-3 rounded-xl shadow-sm shadow-indigo-600/20 transition cursor-pointer"
            >
              <span>🏠</span>
              <span>گەڕانەوە بۆ داشبۆرد</span>
            </Link>

            <button
              type="button"
              @click="goBack"
              class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 text-sm font-bold px-5 py-3 rounded-xl transition cursor-pointer"
            >
              <span>↩</span>
              <span>پەڕەی پێشوو</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
