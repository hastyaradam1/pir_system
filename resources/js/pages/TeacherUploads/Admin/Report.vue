<script setup>
import Layout from '@/layouts/AppLayout.vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { reactive } from 'vue'

const props = defineProps({
  rows: Array,
  departments: Array,
  summary: Object,
  monthInfo: Object,
  window: Object,
  types: Object,
  filters: Object,
  monthOptions: Array,
  generatedAt: String,
})

const form = reactive({
  department_id: props.filters?.department_id || '',
  type: props.filters?.type || 'weekly_plan',
  month_value: props.filters?.month_value || '',
})

function applyFilters() {
  const [year, month] = String(form.month_value || '').split('-')
  router.get(route('admin.teacher-uploads.report'), {
    type: form.type,
    department_id: form.department_id || undefined,
    year: year || undefined,
    month: month || undefined,
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  })
}

function typeLabel(type) {
  return props.types?.[type] || type
}

function handlePrint() {
  window.print()
}
</script>

<template>
  <Layout>
    <Head :title="'ڕاپۆرتی مانگانە — ' + (monthInfo?.label || '')" />

    <div class="p-3 md:p-4 pb-10" dir="rtl">
      <div class="print:hidden flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
        <h2 class="text-xl font-bold text-gray-800">ڕاپۆرتی مانگانە</h2>
        <div class="flex flex-wrap gap-2">
          <Link
            :href="route('admin.teacher-uploads.index')"
            class="bg-gray-600 text-white text-sm px-4 py-2 rounded-lg"
          >
            گەڕانەوە
          </Link>
          <button
            type="button"
            class="bg-emerald-700 text-white text-sm px-4 py-2 rounded-lg"
            @click="handlePrint"
          >
            چاپکردن
          </button>
        </div>
      </div>

      <div class="print:hidden bg-white border rounded-lg p-3 mb-4 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-2">
        <select v-model="form.department_id" class="border rounded-lg px-3 py-2 text-sm" @change="applyFilters">
          <option value="">هەموو بەشەکان</option>
          <option v-for="dept in departments" :key="dept.id" :value="dept.id">{{ dept.name }}</option>
        </select>
        <select v-model="form.type" class="border rounded-lg px-3 py-2 text-sm" @change="applyFilters">
          <option v-for="(label, type) in types" :key="type" :value="type">{{ label }}</option>
        </select>
        <select v-model="form.month_value" class="border rounded-lg px-3 py-2 text-sm" @change="applyFilters">
          <option v-for="m in monthOptions" :key="m.value" :value="m.value">{{ m.label }}</option>
        </select>
        <button type="button" class="bg-blue-700 text-white text-sm rounded-lg px-3 py-2" @click="applyFilters">
          پیشاندان
        </button>
      </div>

      <div id="print-area">
        <div class="mb-4">
          <h3 class="text-lg font-bold text-gray-900">ڕاپۆرتی نەنێردراوەکان</h3>
          <p class="text-sm text-gray-600 mt-1">
            {{ typeLabel(filters.type) }} — {{ monthInfo?.label }}
          </p>
          <p class="text-xs text-gray-500 mt-1">بەروار: {{ generatedAt }}</p>
        </div>

        <div class="grid grid-cols-3 gap-2 mb-4">
          <div class="bg-white border rounded-lg p-3 text-center">
            <p class="text-2xl font-bold text-red-600">{{ summary?.teachers_with_missing || 0 }}</p>
            <p class="text-xs text-gray-600">مامۆستا ماوە</p>
          </div>
          <div class="bg-white border rounded-lg p-3 text-center">
            <p class="text-2xl font-bold text-amber-600">{{ summary?.total_missing || 0 }}</p>
            <p class="text-xs text-gray-600">کۆی نەنێردراو</p>
          </div>
          <div class="bg-white border rounded-lg p-3 text-center">
            <p class="text-2xl font-bold text-emerald-600">{{ summary?.teachers_complete || 0 }}</p>
            <p class="text-xs text-gray-600">تەواوکراو</p>
          </div>
        </div>

        <div v-if="!window" class="bg-red-50 border border-red-200 rounded-lg p-4 text-center text-red-700 text-sm">
          کاتی بارکردن دانەنراوە.
        </div>

        <div
          v-else-if="!rows?.length"
          class="bg-emerald-50 border border-emerald-200 rounded-lg p-4 text-center text-emerald-800 text-sm"
        >
          هیچ نەنێردراوێک نییە بۆ ئەم مانگە.
        </div>

        <div v-else class="bg-white border rounded-lg overflow-x-auto">
          <table class="w-full text-sm border-collapse">
            <thead class="bg-gray-700 text-white">
              <tr>
                <th class="p-2 text-right">#</th>
                <th class="p-2 text-right">مامۆستا</th>
                <th class="p-2 text-center">نێردراو</th>
                <th class="p-2 text-center">نەنێردراو</th>
                <th class="p-2 text-center">تەواوبوون</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(row, idx) in rows"
                :key="row.id"
                class="border-t"
              >
                <td class="p-2 text-gray-500">{{ idx + 1 }}</td>
                <td class="p-2 font-semibold text-gray-900">{{ row.name }}</td>
                <td class="p-2 text-center text-emerald-700 font-bold">{{ row.done_count }}</td>
                <td class="p-2 text-center text-red-700 font-bold">{{ row.missing_count }}</td>
                <td class="p-2 text-center">{{ row.completion_percent }}%</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </Layout>
</template>

<style>
@media print {
  body * { visibility: hidden !important; }
  #print-area, #print-area * { visibility: visible !important; }
  #print-area {
    position: absolute;
    inset: 0;
    width: 100%;
  }
  .print\:hidden { display: none !important; }
}
</style>
