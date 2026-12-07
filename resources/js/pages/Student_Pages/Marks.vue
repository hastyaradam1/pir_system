<script setup>
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'

const props = defineProps({
  student: Object,
  subjects: Array,
  educationYear: String,
})

// Show Season 2 columns only if there is any Season 2 data > 0
const hasSeason2 = computed(() => {
  return (props.subjects || []).some((s) => {
    const values = [
      s.rozhana_s2,
      s.practically_s2,
      s.theory_s2,
      s.chalaky_s2,
      s.season2,
    ].map((v) => Number(v ?? 0))

    return values.some((n) => n > 0)
  })
})
const formatMark = (value) => {
  const n = Number(value)
  if (!Number.isFinite(n)) return '-'       // for null/undefined/empty
  return Number.isInteger(n) ? String(Math.trunc(n)) : String(n)
}

</script>

<template>
  <Layout>
    <div class="max-w-7xl mx-auto bg-gray-50 md:p-4 mt-4" dir="rtl">
      <!-- Header -->
      <div class="bg-white rounded-lg shadow-md p-3 md:p-6 mb-3 md:mb-4">
        <div class="flex flex-row justify-between items-start gap-2 md:gap-4">
          <div class="flex-1">
            <h1 class="text-lg md:text-3xl font-bold text-gray-800">
              📚 نمرەی وەرزەکان
            </h1>
            <p class="text-base md:text-base font-semibold text-gray-700 mt-1">
              {{ student.name }}
            </p>
            <p class="text-xs md:text-lg text-gray-600 mt-1">
              🏫 {{ student.class?.class_name }} | 📅 {{ educationYear }}
            </p>
          </div>

          <Link
            :href="route('home')"
            class="flex items-center justify-center gap-1 md:gap-2 bg-slate-600 hover:bg-slate-700 text-white px-2 md:px-4 py-1.5 md:py-2 rounded-lg transition-colors duration-300 font-semibold text-xs md:text-xs whitespace-nowrap"
          >
            <span class="text-xs md:text-base">↩️</span>
          </Link>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white rounded-lg shadow-md overflow-hidden border border-gray-400">
        <div class="w-full">
          <table class="w-full md:text-base border-collapse table-fixed">
            <thead class="bg-gray-800 text-white">
              <tr>
                <th class="w-20 md:w-48 px-1 md:px-3 py-2 md:py-1.5 text-center text-xs md:text-base border border-gray-400" rowspan="2">
                  بابەت
                </th>

                <th
                  class="px-1 md:px-2 py-2 md:py-1.5 text-center bg-green-900 text-xs md:text-base border border-gray-400"
                  :colspan="5"
                >
                  وەرزی یەکەم
                </th>

                <th
                  v-if="hasSeason2"
                  class="px-1 md:px-2 py-2 md:py-1.5 text-center bg-cyan-950 text-xs md:text-base border border-gray-400"
                  :colspan="5"
                >
                  وەرزی دووەم
                </th>

                <th class="w-10 md:w-24 px-0 md:px-2 py-2 md:py-1.5 text-center bg-blue-950 text-sm md:text-base border border-gray-400" rowspan="2">
                  تێکڕا
                  <div class="text-sm md:text-base">(40)</div>
                </th>
              </tr>

              <tr>
                <!-- Season 1 -->
                <th class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-green-900 border border-gray-400">
                  <div class="vertical-text text-[12px] md:text-base">ڕۆژانە</div>
                </th>
                <th class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-green-900 border border-gray-400">
                  <div class="vertical-text text-[12px] md:text-base">پڕاکتیکی</div>
                </th>
                <th class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-green-900 border border-gray-400">
                  <div class="vertical-text text-[12px] md:text-base">تیۆری</div>
                </th>
                <th class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-green-900 border border-gray-400">
                  <div class="vertical-text text-[12px] md:text-base">چالاکی</div>
                </th>
                <th class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-green-900 border border-gray-400">
                  <div class="vertical-text text-[12px] md:text-base">20</div>
                </th>

                <!-- Season 2 (hidden when hasSeason2=false) -->
                <th v-if="hasSeason2" class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-cyan-950 border border-gray-400">
                  <div class="vertical-text text-[12px] md:text-base">ڕۆژانە</div>
                </th>
                <th v-if="hasSeason2" class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-cyan-950 border border-gray-400">
                  <div class="vertical-text text-[12px] md:text-base">پڕاکتیکی</div>
                </th>
                <th v-if="hasSeason2" class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-cyan-950 border border-gray-400">
                  <div class="vertical-text text-[12px] md:text-base">تیۆری</div>
                </th>
                <th v-if="hasSeason2" class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-cyan-950 border border-gray-400">
                  <div class="vertical-text text-[12px] md:text-base">چالاکی</div>
                </th>
                <th v-if="hasSeason2" class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-cyan-950 border border-gray-400">
                  <div class="vertical-text text-[12px] md:text-base">20</div>
                </th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="(subject, index) in subjects"
                :key="subject.subject_id"
                class="hover:bg-gray-50 transition-colors"
                :class="{ 'bg-gray-50': index % 2 === 0 }"
              >
                <td class="px-1 md:px-3 py-2 md:py-1.5 border border-gray-400">
                  <div class="font-semibold text-gray-800 text-right text-[10px] md:text-base leading-tight truncate">
                    {{ subject.subject_name }}
                  </div>
                </td>

                <!-- Season 1 -->
                <td class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-green-50 text-xs md:text-base border border-gray-400">
                  {{ formatMark(subject.rozhana_s1) }}
                </td>
                <td class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-green-50 text-xs md:text-base border border-gray-400">
                  {{ subject.has_practical ? formatMark(subject.practically_s1) : '-' }}
                </td>
                <td class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-green-50 text-xs md:text-base border border-gray-400">
                  {{ formatMark(subject.theory_s1) }}
                </td>
                <td class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-green-50 text-xs md:text-base border border-gray-400">
                  {{ formatMark(subject.chalaky_s1) }}
                </td>
                <td class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-green-100 font-bold text-green-800 text-xs md:text-lg border border-gray-400">
                  {{ formatMark(subject.season1) }}
                </td>

                <!-- Season 2 (hidden when hasSeason2=false) -->
                <td v-if="hasSeason2" class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-cyan-50 text-xs md:text-base border border-gray-400">
                  {{ formatMark(subject.rozhana_s2) }}
                </td>
                <td v-if="hasSeason2" class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-cyan-50 text-xs md:text-base border border-gray-400">
                  {{ subject.has_practical ? formatMark(subject.practically_s2) : '-' }}
                </td>
                <td v-if="hasSeason2" class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-cyan-50 text-xs md:text-base border border-gray-400">
                  {{ formatMark(subject.theory_s2) }}
                </td>
                <td v-if="hasSeason2" class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-cyan-50 text-xs md:text-base border border-gray-400">
                  {{ formatMark(subject.chalaky_s2) }}
                </td>
                <td v-if="hasSeason2" class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-cyan-100 font-bold text-cyan-800 text-xs md:text-lg border border-gray-400">
                  {{ formatMark(subject.season2) }}
                </td>

                <!-- Total -->
                <td class="px-0 md:px-2 py-2 md:py-1.5 text-center bg-blue-100 font-bold text-blue-950 text-xs md:text-xl border border-gray-400">
                  {{ formatMark(subject.total_season) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Empty State -->
      <div v-if="subjects.length === 0" class="bg-white rounded-lg shadow-md p-6 md:p-8 text-center">
        <div class="text-4xl md:text-6xl mb-3 md:mb-4">📭</div>
        <h3 class="text-base md:text-base font-semibold text-gray-700 mb-2">هیچ بابەتێک نییە</h3>
        <p class="text-xs md:text-base text-gray-500">هیچ بابەتێک بۆ ئەم پۆلە تۆمار نەکراوە</p>
      </div>
    </div>
  </Layout>
</template>

<style scoped>
.hover\:bg-gray-50:hover {
  transition: background-color 0.2s ease;
}

table {
  width: 100%;
  table-layout: fixed;
}

.truncate {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: wrap;
}

.vertical-text {
  writing-mode: vertical-rl;
  text-orientation: mixed;
  transform: rotate(180deg);
  display: inline-block;
  white-space: nowrap;
  font-weight: 100;
  min-height: 50px;
}

@media (min-width: 768px) {
  .vertical-text {
    min-height: 70px;
  }
}

@media (min-width: 1024px) {
  .vertical-text {
    writing-mode: horizontal-tb;
    text-orientation: unset;
    transform: none;
    min-height: auto;
  }
}
</style>
