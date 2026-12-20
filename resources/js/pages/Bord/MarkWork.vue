<script setup>
import { ref, computed, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import ExcelJS from 'exceljs'
import { saveAs } from 'file-saver'
import Layout from '@/layouts/AppLayout.vue'

const props = defineProps({
  educationYear: String,
  classId: [String, Number],
  className: String,
  subjects: Array,
  students: Array,
  classes: Array,
  educationYears: Array,
  classNumeric: Number,
  group: String,
  markFilter: String,
})

const selectedYear = ref(props.educationYear)
const selectedClass = ref(props.classId)
const selectedGroup = ref(props.group || 'all')
const selectedMark = ref(props.markFilter || 'season1')

const markFilters = [
  { value: 'season1', label: 'وەرزی یەکەم' },
  { value: 'season2', label: 'وەرزی دووەم' },
  { value: 'total_season', label: 'کۆی وەرزەکان' },
  { value: 'theory_sary_sal', label: 'تیۆری سەری ساڵ' },
  { value: 'practically_sary_sal', label: 'پڕاکتیکی سەری ساڵ' },
  { value: 'n_sary_sal', label: 'نمرەی سەری ساڵ' },
  { value: 'sum_kotay_sal', label: 'کۆی نمرەی کۆتایی ساڵ + بڕیار' },
  { value: 'sum_xwly_2', label: '٦٠ خوولی دوو' },
  { value: 'pract_and_n_sary_sal', label: 'پڕاکتیکی و نمرەی سەری ساڵ' },
  { value: 'empty', label: 'بۆردی بەتاڵ' },
]

const changeFilters = () => {
  router.get(route('bord.mark.work'), {
    education_year: selectedYear.value,
    class_id: selectedClass.value,
    group: selectedGroup.value,
    mark_filter: selectedMark.value,
  })
}

const goToMarkEdit = (subjectId, studentId) => {
  const url = route('admin.marks.create', {
    subject: subjectId,
    education_year: props.educationYear,
    class_id: props.classId,
    student: studentId,
  })
  window.open(url, '_blank')
}

const filteredStudents = computed(() => {
  let filtered = props.students

  if (selectedGroup.value !== 'all') {
    filtered = filtered.filter(student => student.group === selectedGroup.value)
  }

  return filtered
})

const visibleSubjects = computed(() => {
  if (selectedMark.value === 'practically_sary_sal' || selectedMark.value === 'pract_and_n_sary_sal') {
    return props.subjects.filter(subject => Number(subject.practically) > 0)
  }
  return props.subjects
})

const availableGroups = computed(() => {
  const groups = [...new Set(props.students.map(student => student.group).filter(Boolean))]
  return groups.sort()
})

const activeMarkLabel = computed(() => {
  return markFilters.find(filter => filter.value === selectedMark.value)?.label || ''
})

const formatNumber = (value) => {
  if (value === '') return ''
  
  if (typeof value === 'string' && value.includes('-')) {
    return value
  }

  const number = parseFloat(value || 0)

  if (Number.isInteger(number)) {
    return number.toString()
  }

  return number.toFixed(2).replace(/\.?0+$/, '')
}

const isExporting = ref(false)
const selectedExcelSubjectId = ref('all')

watch(
  () => [props.educationYear, props.classId, props.group, props.markFilter],
  ([year, classId, group, markFilter]) => {
    selectedYear.value = year
    selectedClass.value = classId
    selectedGroup.value = group || 'all'
    selectedMark.value = markFilter || 'season1'
  }
)

watch(
  visibleSubjects,
  (subs) => {
    if (!Array.isArray(subs) || subs.length === 0) {
      selectedExcelSubjectId.value = ''
      return
    }
    if (selectedExcelSubjectId.value === 'all') {
      return
    }
    const exists = subs.some((s) => String(s.id) === String(selectedExcelSubjectId.value))
    if (!exists) {
      selectedExcelSubjectId.value = 'all'
    }
  },
  { immediate: true }
)

const isAllExcelSubjects = computed(() => selectedExcelSubjectId.value === 'all')

const selectedExcelSubject = computed(() => {
  const subs = visibleSubjects.value
  if (!Array.isArray(subs) || subs.length === 0) return null
  if (isAllExcelSubjects.value) return null
  return (
    subs.find((s) => String(s.id) === String(selectedExcelSubjectId.value)) ||
    subs[0]
  )
})

const resolveRawMarkValue = (mark) => {
  if (selectedMark.value === 'empty') return ''

  if (!mark) {
    if (selectedMark.value === 'pract_and_n_sary_sal') return '0 - 0'
    return 0
  }

  if (selectedMark.value === 'sum_kotay_sal') {
    return Math.min(
      100,
      (parseFloat(mark.n_kotay_sal || 0) + parseFloat(mark.n_bryar_sarysal || 0))
    )
  }

  if (selectedMark.value === 'sum_xwly_2') {
    return parseFloat(mark.theory_xwly_2 || 0) + parseFloat(mark.practically_xwly_2 || 0)
  }

  if (selectedMark.value === 'pract_and_n_sary_sal') {
    const pract = parseFloat(mark.practically_sary_sal || 0)
    const n_sary = parseFloat(mark.n_sary_sal || 0)
    const format = (v) => Number.isInteger(v) ? v.toString() : v.toFixed(2).replace(/\.?0+$/, '')
    return `${format(pract)} - ${format(n_sary)}`
  }

  return mark[selectedMark.value] || 0
}

const getMarkValue = (mark) => {
  return formatNumber(resolveRawMarkValue(mark))
}

const markCellClass = (mark) => {
  if (selectedMark.value === 'empty') return 'bg-white'

  let value = 0;
  if (selectedMark.value === 'pract_and_n_sary_sal') {
     value = parseFloat(mark?.n_sary_sal || 0);
  } else {
     value = parseFloat(resolveRawMarkValue(mark) || 0)
  }

  if (value >= 50) {
    return 'bg-green-100 text-green-800'
  }

  if (value > 0) {
    return 'bg-gray-100 text-gray-800'
  }

  return 'bg-gray-50 text-gray-500'
}

const getExcelCellValue = (mark) => {
  if (selectedMark.value === 'empty') return ''

  if (selectedMark.value === 'pract_and_n_sary_sal') {
    const pract = parseFloat(mark?.practically_sary_sal || 0)
    const nSary = parseFloat(mark?.n_sary_sal || 0)
    const fmt = (v) => Number.isInteger(v) ? v.toString() : v.toFixed(2).replace(/\.?0+$/, '')
    return `${fmt(pract)} - ${fmt(nSary)}`
  }

  const raw = resolveRawMarkValue(mark)
  if (raw === '') return ''
  const num = parseFloat(raw)
  if (Number.isNaN(num)) return String(raw)
  return Number.isInteger(num) ? num : Number(num.toFixed(2))
}

const buildSubjectWorkbookBuffer = async (targetSubject, groupLabel) => {
  const workbook = new ExcelJS.Workbook()
  workbook.creator = 'PIR Exam System'
  workbook.created = new Date()

  const worksheet = workbook.addWorksheet('Mark Work', {
    views: [{ rightToLeft: true, showGridLines: true }],
    pageSetup: {
      paperSize: 9, // A4
      orientation: 'portrait',
      fitToPage: true,
      fitToWidth: 1,
      fitToHeight: 0,
    },
  })

  const thinBorder = {
    top: { style: 'thin', color: { argb: 'FFCBD5E1' } },
    bottom: { style: 'thin', color: { argb: 'FFCBD5E1' } },
    left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
    right: { style: 'thin', color: { argb: 'FFCBD5E1' } },
  }
  const headerBorder = {
    top: { style: 'medium', color: { argb: 'FF0F172A' } },
    bottom: { style: 'medium', color: { argb: 'FF0F172A' } },
    left: { style: 'thin', color: { argb: 'FF334155' } },
    right: { style: 'thin', color: { argb: 'FF334155' } },
  }

  // Table Header Row (Row 1)
  const headers = ['Serial', 'Name', 'Grade']
  const headerRow = worksheet.addRow(headers)
  headerRow.height = 26
  headerRow.eachCell((cell) => {
    cell.font = { name: 'NRT Reg', size: 11, bold: false, color: { argb: 'FF0F172A' } }
    cell.fill = {
      type: 'pattern',
      pattern: 'solid',
      fgColor: { argb: 'FFE5E7EB' },
    }
    cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true }
    cell.border = headerBorder
  })

  // Student Data Rows
  filteredStudents.value.forEach((student, idx) => {
    const serialVal = student.serial_number ?? (idx + 1)
    const degreeVal = getExcelCellValue(student.marks?.[targetSubject.id])
    const zebraFill = idx % 2 === 1 ? 'FFF8FAFC' : 'FFFFFFFF'

    const row = worksheet.addRow([
      serialVal,
      student.name || '',
      degreeVal,
    ])
    row.height = 24

    row.eachCell((cell, colNumber) => {
      cell.border = thinBorder
      cell.fill = {
        type: 'pattern',
        pattern: 'solid',
        fgColor: { argb: zebraFill },
      }

      if (colNumber === 1) {
        cell.alignment = { vertical: 'middle', horizontal: 'center' }
        cell.font = { name: 'NRT Reg', size: 11, bold: false, color: { argb: 'FF475569' } }
      } else if (colNumber === 2) {
        cell.alignment = { vertical: 'middle', horizontal: 'right' }
        cell.font = { name: 'NRT Reg', size: 11, bold: false, color: { argb: 'FF0F172A' } }
      } else {
        cell.alignment = { vertical: 'middle', horizontal: 'center' }
        if (selectedMark.value === 'empty' || cell.value === '') {
          cell.font = { name: 'NRT Reg', size: 11, bold: false, color: { argb: 'FF0F172A' } }
        } else if (typeof cell.value === 'number' && cell.value >= 50) {
          cell.fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: 'FFDCFCE7' },
          }
          cell.font = { name: 'NRT Reg', size: 11, bold: false, color: { argb: 'FF166534' } }
        } else if (typeof cell.value === 'number' && cell.value > 0 && cell.value < 50) {
          cell.fill = {
            type: 'pattern',
            pattern: 'solid',
            fgColor: { argb: 'FFFEF2F2' },
          }
          cell.font = { name: 'NRT Reg', size: 11, bold: false, color: { argb: 'FF991B1B' } }
        } else {
          cell.font = { name: 'NRT Reg', size: 11, bold: false, color: { argb: 'FF64748B' } }
        }
      }
    })
  })

  // Total Students Summary Row
  const totalRow = worksheet.addRow([
    '',
    `کۆی خوێندکاران: ${filteredStudents.value.length}`,
    '',
  ])
  totalRow.height = 25
  totalRow.eachCell((cell, colNumber) => {
    cell.fill = {
      type: 'pattern',
      pattern: 'solid',
      fgColor: { argb: 'FFE2E8F0' },
    }
    cell.border = {
      top: { style: 'thin', color: { argb: 'FF94A3B8' } },
      bottom: { style: 'medium', color: { argb: 'FF0F172A' } },
      left: { style: 'thin', color: { argb: 'FFCBD5E1' } },
      right: { style: 'thin', color: { argb: 'FFCBD5E1' } },
    }
    cell.font = { name: 'NRT Reg', size: 11, bold: true, color: { argb: 'FF0F172A' } }
    cell.alignment = { vertical: 'middle', horizontal: colNumber === 2 ? 'right' : 'center' }
  })

  worksheet.getColumn(1).width = 14
  worksheet.getColumn(2).width = 34
  worksheet.getColumn(3).width = 18

  return workbook.xlsx.writeBuffer()
}

const sanitizeFilePart = (val, fallback) =>
  String(val || fallback).replace(/[^\w\u0600-\u06FF-]+/g, '_')

const exportToExcel = async () => {
  if (isExporting.value) return
  const subjectsList = Array.isArray(visibleSubjects.value) ? visibleSubjects.value : []
  if (subjectsList.length === 0) return

  isExporting.value = true

  try {
    const groupLabel = selectedGroup.value === 'all' ? 'All' : selectedGroup.value
    const cleanClass = sanitizeFilePart(props.className, 'Class')
    const cleanFilter = sanitizeFilePart(selectedMark.value, 'marks')
    const cleanGroup = sanitizeFilePart(groupLabel, 'all')
    const yearPart = props.educationYear ? `_${props.educationYear}` : ''

    if (isAllExcelSubjects.value) {
      const { default: JSZip } = await import('jszip')
      const zip = new JSZip()

      for (const subj of subjectsList) {
        const buffer = await buildSubjectWorkbookBuffer(subj, groupLabel)
        const cleanSubject = sanitizeFilePart(subj.name, 'Subject')
        const excelFileName = `Mark_Work_${cleanClass}_${cleanSubject}_${cleanGroup}_${cleanFilter}${yearPart}.xlsx`
        zip.file(excelFileName, buffer)
      }

      const zipBlob = await zip.generateAsync({ type: 'blob' })
      const zipFileName = `Mark_Work_${cleanClass}_All_Subjects_${cleanGroup}_${cleanFilter}${yearPart}.zip`
      saveAs(zipBlob, zipFileName)
      return
    }

    const targetSubject = selectedExcelSubject.value
    if (!targetSubject) return

    const buffer = await buildSubjectWorkbookBuffer(targetSubject, groupLabel)
    const cleanSubject = sanitizeFilePart(targetSubject.name, 'Subject')
    const fileName = `Mark_Work_${cleanClass}_${cleanSubject}_${cleanGroup}_${cleanFilter}${yearPart}.xlsx`
    saveAs(new Blob([buffer], { type: 'application/octet-stream' }), fileName)
  } finally {
    isExporting.value = false
  }
}
</script>

<template>
  <Layout>
    <div dir="rtl">
      <div class="bg-gray-200 rounded-lg shadow-lg p-3 sm:p-4 md:p-6 mb-3 sm:mb-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-3 sm:mb-4">
          <div class="flex-1">
            <h1 class="text-base md:text-2xl font-bold text-black mb-1 sm:mb-2">
              خشتەی چێکردنی نمرەکان
            </h1>
            <p class="text-gray-700 text-xs sm:text-sm md:text-base">
              {{ className }} | {{ educationYear }} | {{ activeMarkLabel }}
            </p>

          </div>

          <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
            <select
              v-if="visibleSubjects.length"
              v-model="selectedExcelSubjectId"
              aria-label="هەڵبژاردنی بابەت بۆ ئێکسڵ"
              class="flex-1 sm:flex-initial border-2 border-emerald-700 bg-white text-black rounded-lg px-2.5 py-1.5 sm:py-2 text-xs sm:text-sm font-semibold focus:outline-none"
            >
              <option value="all">هەموو وانەکان</option>
              <option v-for="sub in visibleSubjects" :key="sub.id" :value="sub.id">
                {{ sub.name }}
              </option>
            </select>
            <button
              type="button"
              @click="exportToExcel"
              :disabled="isExporting || visibleSubjects.length === 0 || (!isAllExcelSubjects && !selectedExcelSubject)"
              class="flex-1 sm:flex-initial bg-emerald-700 hover:bg-emerald-800 disabled:opacity-60 text-white px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg font-semibold transition text-xs sm:text-sm text-center cursor-pointer"
            >
              {{ isExporting ? 'دابەزاندن...' : 'ئێکسڵ (Excel)' }}
            </button>
            <a
              :href="route('bord.mark.work.print', {
                education_year: educationYear,
                class_id: classId,
                group: selectedGroup,
                mark_filter: selectedMark
              })"
              target="_blank"
              class="flex-1 sm:flex-initial bg-green-600 hover:bg-green-700 text-white px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg font-semibold transition text-xs sm:text-sm text-center"
            >
              چاپکردن
            </a>
            <Link
              :href="route('bord.index')"
              class="flex-1 sm:flex-initial bg-gray-600 hover:bg-gray-700 text-white px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg font-semibold transition text-xs sm:text-sm text-center"
            >
              گەڕانەوە
            </Link>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3">
          <div>
            <label class="block text-sm md:text-base font-semibold mb-1 text-black">ساڵی خوێندن</label>
            <select
              v-model="selectedYear"
              @change="changeFilters"
              class="w-full border-2 border-gray-900 rounded-lg px-2 sm:px-3 py-1.5 sm:py-2 text-sm md:text-base text-black focus:outline-none"
            >
              <option v-for="year in educationYears" :key="year" :value="year">
                {{ year }}
              </option>
            </select>
          </div>

          <div>
            <label class="block text-sm md:text-base font-semibold mb-1 text-black">قۆناغ</label>
            <select
              v-model="selectedClass"
              @change="changeFilters"
              class="w-full border-2 border-gray-900 rounded-lg px-2 sm:px-3 py-1.5 sm:py-2 text-sm md:text-base text-black focus:outline-none"
            >
              <option v-for="cls in classes" :key="cls.id" :value="cls.id">
                {{ cls.class_name }}
              </option>
            </select>
          </div>

          <div>
            <label class="block text-sm md:text-base font-semibold mb-1 text-black">گرووپ</label>
            <select
              v-model="selectedGroup"
              class="w-full border-2 border-gray-900 rounded-lg px-2 sm:px-3 py-1.5 sm:py-2 text-sm md:text-base text-black focus:outline-none"
            >
              <option value="all">هەموو گرووپەکان</option>
              <option v-for="group in availableGroups" :key="group" :value="group">
                {{ group }}
              </option>
            </select>
          </div>

          <div>
            <label class="block text-sm md:text-base font-semibold mb-1 text-black">فلتەری نمرە</label>
            <select
              v-model="selectedMark"
              @change="changeFilters"
              class="w-full border-2 border-gray-900 rounded-lg px-2 sm:px-3 py-1.5 sm:py-2 text-sm md:text-base text-black focus:outline-none"
            >
              <option v-for="filter in markFilters" :key="filter.value" :value="filter.value">
                {{ filter.label }}
              </option>
            </select>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow-lg overflow-hidden border border-gray-300">
        <div class="overflow-x-auto">
          <table class="w-full border-collapse">
            <thead class="bg-gray-800 text-white">
              <tr>
                <th
                  class="border border-gray-600 px-1 sm:px-2 py-1.5 sm:py-2 sticky left-0 bg-gray-800 z-20 text-[10px] sm:text-xs md:text-sm"
                  rowspan="2"
                >
                  #
                </th>
                <th
                  class="border border-gray-600 px-1 sm:px-2 py-1.5 sm:py-2 sticky left-0 bg-gray-800 z-20 min-w-[100px] sm:min-w-[150px] text-[10px] sm:text-xs md:text-sm"
                  rowspan="2"
                >
                  ناوی خوێندکار
                </th>
                <th
                  class="border border-gray-600 px-1 sm:px-2 py-1.5 sm:py-2 bg-gray-800 text-[10px] sm:text-xs md:text-sm whitespace-nowrap"
                  rowspan="2"
                >
                  سڕیاڵ
                </th>
                <th
                  v-for="subject in visibleSubjects"
                  :key="subject.id"
                  class="border border-gray-600 px-1 py-2 text-center min-w-[35px] sm:min-w-[45px] md:min-w-[50px]"
                >
                  <div class="vertical-text text-[9px] sm:text-[10px] md:text-xs" dir="ltr">
                    {{ subject.name }}
                  </div>
                </th>
              </tr>
            </thead>

            <tbody>
              <tr
                v-for="(student, index) in filteredStudents"
                :key="student.id"
                :class="index % 2 === 0 ? 'bg-gray-50' : 'bg-white'"
                class="hover:bg-blue-50 transition-colors"
              >
                <td
                  class="border border-gray-300 px-1 sm:px-2 py-1.5 sm:py-2 text-center font-bold sticky left-0 z-10 text-[8px] sm:text-xs md:text-sm"
                  :class="index % 2 === 0 ? 'bg-gray-50' : 'bg-white'"
                >
                  {{ index + 1 }}
                </td>

                <td
                  class="border border-gray-300 px-1 sm:px-2 py-1.5 sm:py-2 font-semibold sticky left-0 z-10 text-[10px] sm:text-xs md:text-sm"
                  :class="index % 2 === 0 ? 'bg-gray-50' : 'bg-white'"
                >
                  <div class="truncate">{{ student.name }} ({{ student.group }})</div>
                </td>

                <td
                  class="border border-gray-300 px-1 sm:px-2 py-1.5 sm:py-2 text-center font-semibold text-[10px] sm:text-xs md:text-sm whitespace-nowrap"
                  :class="index % 2 === 0 ? 'bg-gray-50' : 'bg-white'"
                  dir="ltr"
                >
                  {{ student.serial_number ?? '-' }}
                </td>

                <td
                  v-for="subject in visibleSubjects"
                  :key="`mark-${student.id}-${subject.id}`"
                  @dblclick="goToMarkEdit(subject.id, student.id)"
                  class="border border-gray-400 px-1 py-1.5 sm:py-2 text-center font-semibold text-[10px] sm:text-xs md:text-sm cursor-pointer hover:ring-3 hover:ring-blue-800 transition"
                  :class="markCellClass(student.marks[subject.id])"
                  :title="`دوو جار کلیک بکە بۆ کردنەوە لە تابی نوێ: ${subject.name}`"
                >
                  <template v-if="selectedMark === 'pract_and_n_sary_sal'">
                    <span class="text-blue-700 font-bold" dir="ltr">{{ formatNumber(student.marks[subject.id]?.practically_sary_sal) }}</span>
                    <span class="mx-1 text-gray-500">-</span>
                    <span class="text-red-600 font-bold" dir="ltr">{{ formatNumber(student.marks[subject.id]?.n_sary_sal) }}</span>
                  </template>
                  <template v-else>
                    {{ getMarkValue(student.marks[subject.id]) }}
                  </template>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="bg-gray-100 text-center py-2 text-[10px] sm:text-xs text-gray-600 border-t" v-if="visibleSubjects.length > 0">
          بۆ بینینی بابەتی زیاتر بەرەو لا بسوڕێنەوە
        </div>
        <div class="bg-gray-100 text-center py-2 text-[10px] sm:text-xs text-gray-600 border-t" v-else>
          هیچ بابەتێکی پڕاکتیکی نەدۆزرایەوە
        </div>
      </div>
    </div>
  </Layout>
</template>

<style scoped>
.vertical-text {
  writing-mode: vertical-rl;
  text-orientation: mixed;
  transform: rotate(180deg);
  display: inline-block;
  white-space: nowrap;
  min-height: 60px;
  padding: 4px 0;
}

@media (min-width: 640px) {
  .vertical-text {
    min-height: 80px;
  }
}

@media (min-width: 768px) {
  .vertical-text {
    min-height: 100px;
  }
}
</style>
