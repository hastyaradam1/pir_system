<script setup>
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'

/* ================= PROPS ================= */
const props = defineProps({
  studentsResults: Array,
  classes: Array,
  filters: Object,
  educationYear: String,
  availableYears: Array,
  availableGroups: Array,
  manager: String,
  signature_url: String,
})

/* ================= FILTERS ================= */
const name = ref(props.filters?.name ?? '')
const class_id = ref(props.filters?.class_id ?? '')
const group = ref(props.filters?.group ?? '')

const education_year = ref(
  props.filters?.education_year ??
    props.educationYear ??
    (props.availableYears?.[0] ?? '')
)

const applyFilter = () => {
  router.get(
    route('admin.students.results'),
    {
      name: name.value || null,
      class_id: class_id.value || null,
      group: group.value || null,
      education_year: education_year.value || null,
    },
    { preserveScroll: true, replace: true }
  )
}

const clearFilters = () => {
  name.value = ''
  class_id.value = ''
  group.value = ''
  education_year.value = props.educationYear ?? (props.availableYears?.[0] ?? '')
  applyFilter()
}

/* ================= HELPERS ================= */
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

const overallText = (v) =>
  v === 1 || v === true ? 'دەرچووە' : v === 0 || v === false ? 'کەوتووە' : '-'

const overallClass = (v) =>
  v === 1 || v === true
    ? 'bg-emerald-500/10 text-emerald-700 border-emerald-400'
    : v === 0 || v === false
      ? 'bg-rose-500/10 text-rose-700 border-rose-400'
      : 'bg-slate-100 text-slate-600 border-slate-300'



/* ================= PRINT ================= */
const handlePrint = () => {
  window.print()
}
</script>

<template>
  <AppLayout>
    <!-- overflow-x-hidden => no horizontal scroll on mobile [web:2] -->
    <div dir="rtl" class="min-h-screen w-full overflow-x-hidden bg-slate-50">
      <div class="mx-auto w-full max-w-6xl px-2 sm:px-4 lg:px-6 py-3 sm:py-4">

        <!-- Back button -->
        <div class="flex justify-end mb-3 print:hidden">
          <Link
            :href="route('home')"
            class="bg-slate-700 hover:bg-slate-800 text-white px-4 py-2 rounded-lg text-sm font-semibold"
          >
            ↩️ گەڕانەوە
          </Link>
        </div>

        <!-- Filter form (stack on mobile, no min-w) -->
        <form
          class="bg-white border border-slate-200 rounded-2xl shadow-sm p-3 mb-4 print:hidden"
          @submit.prevent="applyFilter"
        >
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end min-w-0">
            <!-- Year -->
            <div class="min-w-0">
              <label class="block text-xs font-semibold text-slate-700 mb-1">ساڵی خوێندن</label>
              <select
                v-model="education_year"
                class="w-full h-10 border border-slate-300 rounded-lg px-3 text-sm bg-white"
              >
                <option v-for="y in availableYears" :key="y" :value="y">{{ y }}</option>
              </select>
            </div>

            <!-- Name -->
            <div class="min-w-0 sm:col-span-1 lg:col-span-2">
              <label class="block text-xs font-semibold text-slate-700 mb-1">ناوی خوێندکار</label>
              <input
                v-model="name"
                placeholder="ناو..."
                class="w-full h-10 border border-slate-300 rounded-lg px-3 text-sm"
              />
            </div>

            <!-- Class -->
            <div class="min-w-0">
              <label class="block text-xs font-semibold text-slate-700 mb-1">قۆناغ</label>
              <select
                v-model="class_id"
                class="w-full h-10 border border-slate-300 rounded-lg px-3 text-sm bg-white"
              >
                <option value="">هەموو قۆناغەکان</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.class_name }}</option>
              </select>
            </div>

            <!-- Group -->
            <div class="min-w-0">
              <label class="block text-xs font-semibold text-slate-700 mb-1">گرووپ</label>
              <select
                v-model="group"
                class="w-full h-10 border border-slate-300 rounded-lg px-3 text-sm bg-white"
              >
                <option value="">هەموو گرووپەکان</option>
                <option v-for="g in availableGroups" :key="g" :value="g">{{ g }}</option>
              </select>
            </div>

            <!-- Buttons -->
            <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-5">
              <button
                type="submit"
                class="h-10 px-4 text-sm font-semibold rounded-lg bg-sky-800 hover:bg-sky-900 text-white"
              >
                فلتەرکردن
              </button>

              <button
                type="button"
                @click="clearFilters"
                class="h-10 px-4 text-sm font-semibold rounded-lg bg-slate-200 hover:bg-slate-300 text-slate-800"
              >
                ڕێکخستنەوە
              </button>

              <button
                type="button"
                @click="handlePrint"
                class="h-10 px-4 text-sm font-semibold rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white"
              >
                🖨️ چاپکردن
              </button>
            </div>
          </div>
        </form>

        <!-- EMPTY -->
        <div
          v-if="!studentsResults || studentsResults.length === 0"
          class="bg-white border border-slate-200 rounded-2xl shadow p-8 text-center text-slate-600"
        >
          هیچ ئەنجامێک نەدۆزرایەوە.
        </div>
        <main id="print-area" class="mx-auto w-full max-w-7xl px-2 sm:px-4 lg:px-6 py-3 sm:py-4">

        <!-- STUDENT CARDS -->
        <div
          v-for="row in studentsResults"
          :key="row.student.id"
          class="mb-10 print:mb-0 print:break-after-page"
        >
          <div class="mx-auto w-full max-w-6xl">

            <!-- Header -->
            <div class="bg-white rounded-3xl border border-slate-200 p-3 mb-2 overflow-hidden">
              <div class="flex items-center gap-2 mb-2">
                <img
                  src="/images/logo/images.png"
                  alt="Logo"
                  class="w-12 h-12 rounded-full object-contain"
                />
                <div class="leading-tight">
                  <p class="text-xs sm:text-sm font-semibold text-sky-700">حکومەتی هەرێمی کوردستان</p>
                  <p class="text-xs sm:text-sm font-semibold text-sky-700">وەزارەتی پەروەردە</p>
                  <p class="text-xs sm:text-sm font-semibold text-sky-700">پەیمانگەی ڕانیەی ناحکومی</p>
                </div>
              </div>

              <!-- Responsive student info (no long single line) -->
              <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-[11px] sm:text-sm text-slate-700">
                <div class="min-w-0">👤 خوێندکار: <span class="font-semibold text-slate-900 break-words">{{ row.student.name }}</span></div>
                <div class="min-w-0">🏫 قۆناغ: <span class="font-semibold text-slate-900 break-words">{{ row.student.class?.class_name || '-' }}</span></div>
                <div class="min-w-0">👥 گرووپ: <span class="font-semibold text-slate-900 break-words">{{ row.student.group || '-' }}</span></div>
                <div class="min-w-0">📆 ساڵی خوێندن: <span class="font-semibold text-slate-900 break-words">{{ education_year || '-' }}</span></div>
              </div>
            </div>

            <!-- Body -->
            <div class="bg-white rounded-2xl shadow-xl p-3 border border-slate-200">
              <div class="grid grid-cols-1 gap-5">
                <!-- Table (fit screen, no x-scroll) -->
                <div class="w-full min-w-0">
                  <div class="w-full overflow-hidden rounded-2xl border border-slate-100">
                    <!-- table-fixed makes columns fit the available width [web:37] -->
                    <table class="w-full table-fixed text-[11px] sm:text-xs md:text-sm text-right">
                      <thead>
                        <tr class="border-b bg-slate-50/80">
                          <th class="py-2 px-2 font-semibold text-slate-700 w-1/2">بابەت</th>
                          <th class="py-2 px-2 font-semibold text-slate-700 text-center w-1/4">خولی یەکەم</th>
                          <th
                            v-if="row.show_note_xwly_2"
                            class="py-2 px-2 font-semibold text-slate-700 text-center w-1/4"
                          >
                            خولی دووەم
                          </th>
                        </tr>
                      </thead>

                      <tbody>
                        <tr
                          v-for="r in row.results"
                          :key="r.subject_id"
                          class="border-b last:border-b-0"
                        >
                          <td class="py-2 px-2 text-slate-800 font-medium break-words" dir="ltr">
                            {{ r.subject_name }}
                          </td>

                          <td class="py-2 px-2 text-center">
                            <span
                              class="mx-auto px-2 py-0.5 rounded-full inline-flex items-center justify-center text-[10px] sm:text-xs font-semibold w-full max-w-[92px]"
                              :class="getSubjectClass(r, false, row.show_note_xwly_2)"
                            >
                              {{ getSubjectLabel(r, false, row.show_note_xwly_2) }}
                            </span>
                          </td>

                          <td v-if="row.show_note_xwly_2" class="py-2 px-2 text-center">
                            <span
                              v-if="!r.is_fail_subject ? r.has_second_trial : (r.first_trial_mark < 50)"
                              class="mx-auto px-2 py-0.5 rounded-full inline-flex items-center justify-center text-[10px] sm:text-xs font-semibold w-full max-w-[92px]"
                              :class="getSubjectClass(r, true, row.show_note_xwly_2)"
                            >
                              {{ getSubjectLabel(r, true, row.show_note_xwly_2) }}
                            </span>
                            <span v-else class="text-slate-400">-</span>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  
                  <div class="mt-4 text-[11px] sm:text-xs md:text-sm pt-3 text-slate-600 break-words">
                    ئەو ئەنجامە تەنیا بۆ زانیاری خوێندکارە، بۆ هیچ مەبەستێکی یاسای بەکار ناهێنرێت.
                  </div>
                </div>

                <!-- Notes -->
                <div class="border border-emerald-200 rounded-2xl p-3 sm:p-4 flex flex-col bg-emerald-50/40 min-w-0">
                  <div class="flex justify-center items-center text-sm md:text-base gap-2 px-3 py-2 rounded-full border font-semibold bg-slate-50 text-slate-700 shrink-0 md:mx-auto mb-3">
                    🎓 ئەنجامی کۆتایی:
                    <span class="px-2 py-1 rounded-full border" :class="overallClass(row.bordResult)">
                      {{ overallText(row.bordResult) }}
                    </span>
                  </div>

                  <div class="flex-1 flex flex-col items-center justify-center text-center text-xs md:text-sm text-slate-700 leading-relaxed space-y-3 min-w-0">
                    <p v-if="row.note_bord_xwly_1 && row.note_bord_xwly_1 !== 'دەرچووە' && !(row.show_note_xwly_2 && row.note_bord_xwly_2)" class="break-words" >
                      تێبینی خولی یەکەم:
                      <span class="font-medium text-slate-900" v-html="formatNoteHTML(row.note_bord_xwly_1)"></span>
                    </p>

                    <p v-if="row.show_note_xwly_2 && row.note_bord_xwly_2 && row.note_bord_xwly_2 !== 'دەرچووە'" class="break-words">
                      تێبینی خولی دووەم:
                      <span class="font-medium text-slate-900" v-html="formatNoteHTML(row.note_bord_xwly_2)"></span>
                    </p>

                    <p v-if="getFailedFailSubjects(row.results).length > 0" class="break-words text-red-600 font-bold text-xs md:text-sm">
                      کەوتووە لە بابەتی عبور:
                      <span class="font-semibold text-red-700 bg-red-50 border border-red-200 px-2 py-0.5 rounded-lg">
                        {{ getFailedFailSubjects(row.results).map(r => r.subject_name.replace(' - (عبور)', '')).join('، ') }}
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

          </div>
         
        </div>
 </main>
      </div>
    </div>
  </AppLayout>
</template>
<style>
@media print {
  /* Hide everything (this will include AppLayout navbar + sidebar) */
  body * {
    visibility: hidden !important;
  }

  /* Show only the printable area */
  #print-area,
  #print-area * {
    visibility: visible !important;
  }

  /* Put printable area at top-left for clean print */
  #print-area {
    position: absolute;
    left: 0;
    top: 0;
    width: 100% !important;
  }

  /* Your existing rules (keep them) */
  .print\:hidden { display: none !important; }
  .print\:break-after-page { break-after: page; }

  * {
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }

  @page {

    padding-top: 5mm;
  }

  .shadow, .shadow-sm, .shadow-xl {
    box-shadow: none !important;
  }

  thead { display: table-header-group; }
  tfoot { display: table-footer-group; }
  tr { break-inside: avoid; }

  p, span, div, td, th {
    overflow: visible !important;
    word-break: break-word !important;
  }
}
</style>
