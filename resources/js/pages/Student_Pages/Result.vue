<script setup>
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import * as htmlToImage from 'html-to-image'

const props = defineProps({
  student: Object,
  results: Array,
  educationYear: String,
  bordResult: [Number, String, Boolean, null],
  note_bord_xwly_1: String,
  note_bord_xwly_2: String,
  show_note_xwly_2: Boolean,
  manager: String,
  signature_url: String,
})
console.log(props.bordResult)
// ===== Helpers =====

// Label for a numeric mark (0–100)
const getLevelLabel = (mark) => {
  if (mark == null || mark === 0) return '-'
  if (mark >= 50 && mark < 60) return 'پەسەند'
  if (mark >= 60 && mark < 70) return 'ناوەند'
  if (mark >= 70 && mark < 80) return 'باش'
  if (mark >= 80 && mark < 90) return 'زۆر باش'
  if (mark >= 90 && mark < 100) return 'نایاب'
  if (mark === 100) return 'باڵا'
  if (mark > 0 && mark < 50) return 'کەوتوو'
  return '-'
}

const getMarkClass = (mark) => {
  if (mark === 100)
    return 'bg-gradient-to-r from-yellow-400 via-amber-500 to-orange-500 text-blue-950 shadow-md shadow-amber-300/50'

  if (mark >= 90)
    return 'bg-gradient-to-r from-emerald-500 to-green-600 text-white shadow-md shadow-emerald-300/50'

  if (mark >= 80)
    return 'bg-gradient-to-r from-cyan-400 to-teal-500 text-blue-950 shadow-md shadow-cyan-300/50'

  if (mark >= 70)
    return 'bg-gradient-to-r from-blue-500 to-indigo-600 text-white shadow-md shadow-blue-300/50'

  if (mark >= 60)
    return 'bg-gradient-to-r from-pink-400 to-fuchsia-500 text-blue-950 shadow-md shadow-pink-300/50'

  if (mark >= 50)
    return 'bg-gradient-to-r from-lime-400 to-lime-600 text-white shadow-md shadow-lime-300/50'

  if (mark > 0 && mark < 50)
    return 'bg-gradient-to-r from-rose-500 to-red-600 text-white shadow-md shadow-rose-300/50'

  return 'bg-slate-200 text-slate-600'
}

const getSubjectLabel = (r, isSecondColumn = false, showSecondColumnHeader = false) => {
  if (!r.is_fail_subject) {
    if (isSecondColumn) {
      return getLevelLabel(r.second_trial_mark ?? r.board_final_mark);
    }
    return getLevelLabel(r.first_trial_mark);
  }

  // Fail subject logic (عوبوور)
  if (showSecondColumnHeader) {
    if (isSecondColumn) {
      if (r.has_second_trial) {
        return r.second_trial_mark >= 50 ? getLevelLabel(r.second_trial_mark) : 'کەوتووە';
      }
      return 'کەوتووە';
    }
    // First column in 2-column view
    return r.first_trial_mark >= 50 ? getLevelLabel(r.first_trial_mark) : 'کەوتووە';
  }

  // 1-column view (no second trial)
  return r.board_final_mark >= 50 ? getLevelLabel(r.board_final_mark) : 'کەوتووە';
}

const getSubjectClass = (r, isSecondColumn = false, showSecondColumnHeader = false) => {
  if (!r.is_fail_subject) {
    if (isSecondColumn) {
      return getMarkClass(r.second_trial_mark ?? r.board_final_mark);
    }
    return getMarkClass(r.first_trial_mark);
  }

  // Fail subject logic (عوبوور)
  const redClass = 'bg-gradient-to-r from-rose-500 to-red-600 text-white shadow-md shadow-rose-300/50';
  
  if (showSecondColumnHeader) {
    if (isSecondColumn) {
      if (r.has_second_trial) {
        return r.second_trial_mark >= 50 ? getMarkClass(r.second_trial_mark) : redClass;
      }
      return redClass;
    }
    return r.first_trial_mark >= 50 ? getMarkClass(r.first_trial_mark) : redClass;
  }

  return r.board_final_mark >= 50 ? getMarkClass(r.board_final_mark) : redClass;
}

const getFailedFailSubjects = (results) => {
  if (!results) return []
  return results.filter(r => r.is_fail_subject && r.board_final_mark < 50)
}


// Overall board result text
const formatNoteHTML = (note) => {
  if (!note) return '-';
  
  const parts = note.split(' | ');
  
  const formattedParts = parts.map(part => {
    if (part.startsWith('کەووتوە لە')) {
      return `<span class="text-red-600 font-bold" dir="ltr">${part}</span>`;
    } else if (part.startsWith('دەرچووە بە') || part.startsWith('دەرچووە بە بڕیار لە')) {
      return `<span class="text-blue-600 font-bold">${part}</span>`;
    } else if (part === 'دەرچووە') {
      return `<span class="text-green-600 font-bold">${part}</span>`;
    } else if (part.startsWith('دوای وەرگرتنی نمرەی بڕیار لە')) {
      return `<span class="text-purple-600 font-bold">${part}</span>`;
    }
    return `<span>${part}</span>`;
  });
  
  return formattedParts.join(' <span class="text-gray-400 font-bold px-1">|</span> ');
}

const overallResultText = computed(() => {
  if (props.bordResult === 1 || props.bordResult === true) {
    return 'دەرچووە'
  }
  if (props.bordResult === 0 || props.bordResult === false) {
    return 'کەوتووە'
  }
  return '-'
})

// Overall board result color
const overallResultClass = computed(() => {
  if (props.bordResult === 1 || props.bordResult === true) {
    return 'bg-emerald-500/10 text-emerald-700 border-emerald-400'
  }
  if (props.bordResult === 0 || props.bordResult === false) {
    return 'bg-rose-500/10 text-rose-700 border-rose-400'
  }
  return 'bg-slate-100 text-slate-600 border-slate-300'
})


const hasAnySecondTrial = computed(() => {
  return Array.isArray(props.results) &&
    props.results.some(row => row?.has_second_trial)
})

// ===== Screenshot logic =====
const cardRef = ref(null)

const downloadCardAsImage = async () => {
  if (!cardRef.value) return

  const node = cardRef.value
  const width = node.scrollWidth
  const height = node.scrollHeight

  try {
    const dataUrl = await htmlToImage.toPng(node, {
      cacheBust: true,
      pixelRatio: 2,
      width,
      height,
      backgroundColor: '#ffffff', // force white background
      style: {
        width: `${width}px`,
        height: `${height}px`,
      },
    })

    const link = document.createElement('a')
    link.download = `result-${props.student?.student_code || props.student?.id || 'student'}.png`
    link.href = dataUrl
    link.click()
  } catch (err) {
    console.error('Error capturing card', err)
  }
}

</script>

<template>
  <AppLayout>
    <div class="mt-6 md:px-6" dir="rtl">
      <!-- Back + download actions -->
      <div class="max-w-8xl mx-auto mb-3 flex items-center justify-end">
        <div class="flex items-center gap-2">
          <!-- Download as image -->
          <button
            type="button"
            @click="downloadCardAsImage"
            class="items-center gap-2 px-3 py-1 rounded-md text-sm md:text-base font-semibold border border-sky-300 bg-sky-800 text-white hover:bg-sky-900 shadow-sm"
          >
            📷 داگرتن
          </button>

          <Link
            :href="route('home')"
            class="flex items-center justify-center gap-1 text-sm md:text-base sm:gap-2 bg-slate-700 hover:bg-slate-800 text-white px-3 py-1 rounded-md transition-colors duration-300 font-semibold "
          >
         گەڕانەوە ↩️ 
          </Link>
        </div>
      </div>

      <div class="max-w-5xl mx-auto">
        <!-- Wrap everything you want in screenshot inside this div -->
        <div ref="cardRef">

<!-- Header / identity card -->
<div
  class="bg-white rounded-3xl shadow p-3 mb-2 border border-slate-200 relative overflow-hidden"
>
  <!-- background circles -->
  <div
    class="pointer-events-none absolute -left-8 -bottom-10 w-32 h-32 rounded-full bg-sky-100"
  ></div>
  <div
    class="pointer-events-none absolute -right-4 -top-4 w-24 h-24 rounded-full bg-sky-100"
  ></div>

  <!-- logo + titles -->
  <div class="relative z-10 mb-2 flex items-center gap-2">
    <img
      src="/images/logo/images.png"
      alt="Logo"
      class="w-13 h-13 rounded-full object-contain"
    />
    <div class="leading-tight">
      <p class="text-xs md:text-sm font-semibold text-sky-700">
        حکومەتی هەرێمی کوردستان
      </p>
      <p class="text-xs md:text-sm font-semibold text-sky-700">
        وەزارەتی پەروەردە
      </p>
      <p class="text-xs md:text-sm font-semibold text-sky-700">
        پەیمانگەی ڕانیەی ناحکومی
      </p>
    </div>
  </div>

  <!-- info rows -->
  <div
    class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-4"
  >
    <div>
      <p
        class="text-slate-600 text-xs md:text-sm leading-relaxed"
      >
        👤  خوێندکار:
        <span class="font-semibold text-slate-800">
          {{ student.name }}
        </span>
        |
        📆 ساڵی خوێندن:
        <span class="font-semibold text-slate-800">
          {{ educationYear || 'نەناسراو' }}
        </span>
      </p>
    </div>

    <div
      class="flex flex-row gap-4  items-end text-xs md:text-sm text-slate-600"
    >
      <div>
        🏫 قۆناغ:
        <span class="font-semibold text-slate-800">
          {{ student.class?.class_name || 'نەناسراو' }}
        </span>
      </div>
      |
      <div>
        👥 گرووپ:
        <span class="font-semibold text-slate-800">
          {{ student.group || 'نەناسراو' }}
        </span>
      </div>

    </div>
  </div>
</div>



          <!-- Results / board card -->
          <div
            v-if="results && results.length"
            class="bg-white rounded-2xl shadow-xl p-3 border border-slate-200"
          >
            <div class="grid grid-cols-1 gap-5">
              <!-- Subjects table -->
              <div class="w-full min-w-0">
                <div
                  class="w-full overflow-hidden rounded-2xl border border-slate-100"
                >
                  <table
                    class="w-full table-fixed text-[11px] sm:text-xs md:text-sm text-right"
                  >
                    <thead>
                      <tr class="border-b bg-slate-50/80">
                        <th
                          class="py-2 px-2 font-semibold text-slate-700 w-1/2"
                        >
                          بابەت
                        </th>
                        <th
                          class="py-2 px-2 font-semibold text-slate-700 text-center w-1/4"
                        >
                          خولی یەکەم
                        </th>
                        <th v-if="show_note_xwly_2"
                          class="py-2 px-2 font-semibold text-slate-700 text-center w-1/4"
                        >
                          خولی دووەم
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="row in results"
                        :key="row.subject_id"
                        class="border-b last:border-b-0"
                      >
                        <!-- subject -->
                        <td
                          class="py-2 px-2 text-slate-800 font-medium break-words" dir="ltr"
                        >
                          {{ row.subject_name }}
                        </td>

                        <!-- first trial -->
                        <td class="py-2 px-2 text-center">
                          <span
                            class="mx-auto px-2 py-0.5 rounded-full inline-flex items-center justify-center text-[10px] sm:text-xs font-semibold w-full max-w-[92px]"
                            :class="getSubjectClass(row, false, show_note_xwly_2)"
                          >
                            {{ getSubjectLabel(row, false, show_note_xwly_2) }}
                          </span>
                        </td>

                        <!-- second trial -->
                        <td v-if="show_note_xwly_2" class="py-2 px-2 text-center">
                          <span
                            v-if="!row.is_fail_subject ? row.has_second_trial : (row.first_trial_mark < 50)"
                            class="mx-auto px-2 py-0.5 rounded-full inline-flex items-center justify-center text-[10px] sm:text-xs font-semibold w-full max-w-[92px]"
                            :class="getSubjectClass(row, true, show_note_xwly_2)"
                          >
                            {{ getSubjectLabel(row, true, show_note_xwly_2) }}
                          </span>
                          <span
                            v-else
                            class="text-slate-400"
                          >
                            -
                          </span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                
                <div class="mt-4 text-[11px] sm:text-xs md:text-sm pt-3">
                  <p class="text-slate-600 mb-1">
                    ئەو ئەنجامە تەنیا بۆ زانیاری خوێندکارە، بۆ هیچ مەبەستێکی یاسای بەکار ناهێنرێت.
                  </p>
                </div>
              </div>

<!-- Notes block -->
<div
  class="border border-emerald-200 rounded-2xl p-3 sm:p-4 flex flex-col h-full bg-emerald-50/40"
>
 <div
        class="flex justify-center items-center text-sm md:text-base gap-2 px-3 py-2 rounded-full border font-semibold bg-slate-50 text-slate-700 shrink-0 md:mx-auto mb-3"
      >
        🎓 ئەنجامی کۆتایی:
        <span
          class="px-2 py-1 rounded-full border"
          :class="overallResultClass"
        >
          {{ overallResultText }}
        </span>
      </div>

  <!-- Make this flex-1 area a flex column and center its children -->
  <div
    class="flex-1 flex flex-col items-center justify-center text-center text-xs md:text-sm text-slate-700 leading-relaxed space-y-3"
  >
    <p v-if="note_bord_xwly_1 && note_bord_xwly_1 !== 'دەرچووە' && !(show_note_xwly_2 && note_bord_xwly_2)">
      تێبینی خولی یەکەم:
      <span class="font-medium text-slate-900" v-html="formatNoteHTML(note_bord_xwly_1)"></span>
    </p>
    <p v-if="show_note_xwly_2 && note_bord_xwly_2 && note_bord_xwly_2 !== 'دەرچووە'">
      تێبینی خولی دووەم:
      <span class="font-medium text-slate-900" v-html="formatNoteHTML(note_bord_xwly_2)"></span>
    </p>
    <p v-if="getFailedFailSubjects(results).length > 0" class="break-words text-red-600 font-bold text-xs md:text-sm">
      کەوتووە لە بابەتی عبور:
      <span class="font-semibold text-red-700 bg-red-50 border border-red-200 px-2 py-0.5 rounded-lg">
        {{ getFailedFailSubjects(results).map(r => r.subject_name.replace(' - (عبور)', '')).join('، ') }}
      </span>
    </p>

    <!-- Badge and Manager/Signature Section in same row -->
    <div class="mt-4 w-full flex flex-row flex-wrap justify-end items-end gap-4">
     

      <!-- Manager and Signature Section -->
      <div class="flex flex-col items-center relative min-w-[150px]">
        <div class="font-bold text-slate-800 text-xs md:text-base relative z-10 text-center px-4 py-2">
          بەڕێوەبەر: <br>{{ manager || '....................' }}
        </div>
        
        <div class="absolute inset-0 flex items-center justify-center pointer-events-none z-20">
          <img v-if="signature_url" :src="signature_url" alt="Signature" class="max-h-32 object-contain drop-shadow-md" />
        </div>
      </div>
    </div>
  </div>
</div>

            </div>
          </div>

          <!-- Empty state (also inside cardRef so screenshot respects this) -->
          <div
            v-else
            class="bg-white rounded-3xl shadow-xl p-8 text-center text-slate-600 text-sm border border-slate-200"
          >
            هیچ ئەنجامێک بۆ ئەم ساڵی خوێندنە تۆمار نەکراوە.
          </div>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
