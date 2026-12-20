<script setup>
import { ref, computed, onMounted } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { Link } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const props = defineProps({
  subject: Object,
  teacher: Object,
  students: Array,
  grade: Object,
  educationYear: String,
  settings: Object,
})

const isColumnAllowed = (column) => {
  if (!props.settings) return true
  
  const permissions = {
    'rozhana_s1': props.settings.allow_rozhana_s1,
    'practically_s1': props.settings.allow_practically_s1,
    'theory_s1': props.settings.allow_theory_s1,
    'rozhana_s2': props.settings.allow_rozhana_s2,
    'practically_s2': props.settings.allow_practically_s2,
    'theory_s2': props.settings.allow_theory_s2,
  }
  
  return !!permissions[column]
}

// Filter by group, sort by name & hide entered marks
const selectedGroup = ref('')
const hideEntered = ref(true)
const focusedStudentId = ref(null)
const nameSortOrder = ref('asc') // null | 'asc' | 'desc'

const toggleNameSort = () => {
  if (nameSortOrder.value === null) {
    nameSortOrder.value = 'asc'
  } else if (nameSortOrder.value === 'asc') {
    nameSortOrder.value = 'desc'
  } else {
    nameSortOrder.value = null
  }
}

const sortStudentsByName = (list) => {
  if (!nameSortOrder.value) return list
  const direction = nameSortOrder.value === 'asc' ? 1 : -1
  return [...list].sort((a, b) =>
    String(a.name || '').localeCompare(String(b.name || ''), ['ckb', 'ar', 'en'], {
      sensitivity: 'base',
    }) * direction
  )
}

const isMarkEnteredForColumn = (studentId, column) => {
  if (!column) return false
  const mark = marksData.value.find(m => m.student_id === studentId)
  if (!mark) return false
  if (column === 'student_notes') {
    return String(mark.student_notes || '').trim() !== ''
  }
  return (parseFloat(mark[column]) || 0) > 0
}

const filteredStudents = computed(() => {
  let list = props.students
  if (selectedGroup.value) {
    list = list.filter(student => student.group === selectedGroup.value)
  }
  if (hideEntered.value && activeColumn.value) {
    list = list.filter(student => {
      if (student.id === focusedStudentId.value) return true
      return !isMarkEnteredForColumn(student.id, activeColumn.value)
    })
  }
  return sortStudentsByName(list)
})

const filledStudents = computed(() => {
  if (!hideEntered.value || !activeColumn.value) return []
  let list = props.students
  if (selectedGroup.value) {
    list = list.filter(student => student.group === selectedGroup.value)
  }
  list = list.filter(student => {
    if (student.id === focusedStudentId.value) return false
    return isMarkEnteredForColumn(student.id, activeColumn.value)
  })
  return sortStudentsByName(list)
})

const getStudentMarkIndex = (studentId) => {
  return marksData.value.findIndex(m => m.student_id === studentId)
}

const formatMarkValue = (value) => {
  if (value === null || value === undefined || value === '') return 0

  const number = Number(value)
  if (!Number.isFinite(number)) return 0

  return Number.isInteger(number) ? number : Number(number.toFixed(1))
}

// Initialize form with students data
const marksData = ref(
  props.students.map(student => ({
    mark_id: student.mark_id,
    student_id: student.id,
    subject_id: props.subject.id,
    teacher_id: props.teacher.id,
    class_id: student.class_id,
    education_year: props.educationYear,
    rozhana_s1: formatMarkValue(student.rozhana_s1),
    practically_s1: formatMarkValue(student.practically_s1),
    theory_s1: formatMarkValue(student.theory_s1),
    season1: student.season1 || 0,
    rozhana_s2: formatMarkValue(student.rozhana_s2),
    practically_s2: formatMarkValue(student.practically_s2),
    theory_s2: formatMarkValue(student.theory_s2),
    season2: student.season2 || 0,
    total_season: student.total_season || 0,
    student_notes: student.student_notes || '',
  }))
)

const form = useForm({
  marks: marksData.value,
})

const hasPractical = computed(() => {
  return props.subject.practically === 1
})

// Active column state
const activeColumn = ref(null)

const setActiveColumn = (column) => {
  if (!isColumnAllowed(column) && column !== 'student_notes') {
    toast.error(`🔒 دەستکاریکردنی ${getColumnName(column)} ڕێگەپێنەدراوە `, {
      position: 'top-center',
      autoClose: 2500,
    })
    return
  }
  
  if (activeColumn.value === column) {
    activeColumn.value = null
    focusedStudentId.value = null
  } else {
    activeColumn.value = column
    focusedStudentId.value = null
    toast.info(`🔓 ${getColumnName(column)} هەڵبژێردرا`, {
      position: 'top-center',
      autoClose: 1500,
    })
  }
}

const handleCellFocus = (e, studentId) => {
  focusedStudentId.value = studentId
  selectCellValue(e)
}

const handleCellBlur = (studentId) => {
  setTimeout(() => {
    if (focusedStudentId.value === studentId) {
      focusedStudentId.value = null
    }
  }, 50)
}

const getColumnName = (column) => {
  const names = {
    'rozhana_s1': 'ڕۆژانەی وەرزی یەکەم',
    'practically_s1': 'پراکتیکی وەرزی یەکەم',
    'theory_s1': 'تیۆری وەرزی یەکەم',
    'rozhana_s2': 'ڕۆژانەی وەرزی دووەم',
    'practically_s2': 'پراکتیکی وەرزی دووەم',
    'theory_s2': 'تیۆری وەرزی دووەم',
    'student_notes': 'تێبینی',
  }
  return names[column] || column
}

const hasExistingMarks = computed(() => {
  return props.students.some(s => s.mark_id !== null)
})

onMounted(() => {
  if (hasExistingMarks.value) {
    toast.info('📝 دەتوانی گۆڕانکاری لە نمرەکان بکەیت', {
      position: 'top-center',
      autoClose: 2000,
    })
  }
})

// Calculate season totals with CEILING rounding
const calculateSeason1 = (index) => {
  const mark = marksData.value[index]
  
  const rozhana = parseFloat(mark.rozhana_s1) || 0
  const practically = parseFloat(mark.practically_s1) || 0
  const theory = parseFloat(mark.theory_s1) || 0
  
  let total = rozhana + practically + theory
  
  if (total > 20) {
    if (activeColumn.value === 'rozhana_s1') {
      const maxAllowed = 20 - (practically + theory)
      mark.rozhana_s1 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ ڕۆژانە نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت (کۆ دەبێت 20)`, {
        position: 'top-center',
        autoClose: 2500,
      })
    } else if (activeColumn.value === 'practically_s1' && hasPractical.value) {
      const maxAllowed = 20 - (rozhana + theory)
      mark.practically_s1 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ پراکتیکی نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت (کۆ دەبێت 20)`, {
        position: 'top-center',
        autoClose: 2500,
      })
    } else if (activeColumn.value === 'theory_s1') {
      const maxAllowed = 20 - (rozhana + practically)
      mark.theory_s1 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ تیۆری نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت (کۆ دەبێت 20)`, {
        position: 'top-center',
        autoClose: 2500,
      })
    }
    
    const newRozhana = parseFloat(mark.rozhana_s1) || 0
    const newPractically = parseFloat(mark.practically_s1) || 0
    const newTheory = parseFloat(mark.theory_s1) || 0
    const newTotal = newRozhana + newPractically + newTheory
    mark.season1 = Math.ceil(newTotal)
  } else {
    mark.season1 = Math.ceil(total)
  }
  
  calculateTotal(index)
}

const calculateSeason2 = (index) => {
  const mark = marksData.value[index]
  
  const rozhana = parseFloat(mark.rozhana_s2) || 0
  const practically = parseFloat(mark.practically_s2) || 0
  const theory = parseFloat(mark.theory_s2) || 0
  
  let total = rozhana + practically + theory
  
  if (total > 20) {
    if (activeColumn.value === 'rozhana_s2') {
      const maxAllowed = 20 - (practically + theory)
      mark.rozhana_s2 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ ڕۆژانە نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت (کۆ دەبێت 20)`, {
        position: 'top-center',
        autoClose: 2500,
      })
    } else if (activeColumn.value === 'practically_s2' && hasPractical.value) {
      const maxAllowed = 20 - (rozhana + theory)
      mark.practically_s2 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ پراکتیکی نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت (کۆ دەبێت 20)`, {
        position: 'top-center',
        autoClose: 2500,
      })
    } else if (activeColumn.value === 'theory_s2') {
      const maxAllowed = 20 - (rozhana + practically)
      mark.theory_s2 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ تیۆری نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت (کۆ دەبێت 20)`, {
        position: 'top-center',
        autoClose: 2500,
      })
    }
    
    const newRozhana = parseFloat(mark.rozhana_s2) || 0
    const newPractically = parseFloat(mark.practically_s2) || 0
    const newTheory = parseFloat(mark.theory_s2) || 0
    const newTotal = newRozhana + newPractically + newTheory
    mark.season2 = Math.ceil(newTotal)
  } else {
    mark.season2 = Math.ceil(total)
  }
  
  calculateTotal(index)
}

const calculateTotal = (index) => {
  const mark = marksData.value[index]
  const s1 = parseFloat(mark.season1) || 0
  const s2 = parseFloat(mark.season2) || 0
  mark.total_season = s1 + s2
}

const preventScrollChange = (e) => {
  e.target.blur()
  e.preventDefault()
  setTimeout(() => {
    e.target.focus()
  }, 0)
}

const selectCellValue = (e) => {
  if (typeof e.target.select === 'function') {
    e.target.select()
  }
}

// NEW: vertical navigation with Tab / Enter in same column
const handleCellKeydown = (e, column) => {
  // Here both Enter and Tab move vertically;
  // Shift+Tab / Shift+Enter go up.
  if (e.key === 'Enter' || e.key === 'Tab') {
    e.preventDefault()

    // Only navigate inside the currently active column
    if (activeColumn.value !== column && column !== 'student_notes') return

    const selector = `input[data-col="${column}"], textarea[data-col="${column}"]`
    const inputs = Array.from(document.querySelectorAll(selector))

    const current = e.target
    const currentIndex = inputs.indexOf(current)
    if (currentIndex === -1) return

    const goingDown = !e.shiftKey
    let nextIndex = goingDown ? currentIndex + 1 : currentIndex - 1

    // Stop at edges (no wrap)
    if (nextIndex < 0 || nextIndex >= inputs.length) return

    const next = inputs[nextIndex]
    if (next) {
      next.focus()
      if (typeof next.select === 'function') {
        next.select()
      }
    }
  }
}

const submit = () => {
  if (!activeColumn.value) {
    toast.warning('⚠️ تکایە یەکێک لە ستوونەکان هەڵبژێرە بۆ دەستکاری', {
      position: 'top-center',
      autoClose: 2000,
    })
    return
  }
  
  form.marks = marksData.value
  form.post(route('marks.store_bulk'), {
    preserveScroll: true,
  })
}
</script>

<template>
  <Layout>
    <div class="container mx-auto px-2 md:px-4 py-2 md:py-4" dir="rtl">
      <div class="flex justify-end">
        <Link
          :href="route('marks.index', { subject_id: subject.id, teacher_id: teacher.id })"
          class="bg-gray-600 hover:bg-gray-700 text-white px-3 py-2 sm:px-4 rounded-lg text-sm self-end sm:self-auto"
        >
          ↩️
        </Link>
      </div>

      <!-- Header -->
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-3 gap-2">
        <div class="w-full sm:w-auto">
          <h2 class="text-base sm:text-lg md:text-xl lg:text-2xl font-bold">
            {{ hasExistingMarks ? 'دەستکاریکردنی نمرەکان' : 'تۆمارکردنی نمرەکان' }}
          </h2>
          <div class="text-sm md:text-base text-gray-600 mt-1 flex flex-wrap gap-1 items-center">
            <span>📚 {{ subject.name }}</span>
            <span class="hidden sm:inline">|</span>
            <span class="hidden sm:inline">👨‍🏫 {{ teacher.user.name }}</span>
            <span class="hidden sm:inline">|</span>
            <span>🏫 {{ grade?.class_name }}</span>
            <span class="hidden sm:inline">|</span>
            <span class="hidden md:inline">📅 {{ educationYear }}</span>
            <span>
              <span class="font-semibold">📌 ڕێنمایی : </span>
              <span>کلیک لەسەر سەرناوی ستوونێک بکە بۆ ئەوەی بتوانی دەستکاری بکەیت.</span>
            </span>
          </div>
        </div>
      </div>

      <!-- Group Filter -->
      <div class="mb-3 md:mb-4 bg-white p-2 md:p-3 rounded shadow">
        <div class="flex items-center gap-2 flex-wrap text-sm md:text-base">
          <label class="font-semibold">فلتەرکردنی گرووپەکان:</label>
          <select v-model="selectedGroup" class="border rounded px-2 md:px-3 py-1 md:py-2 text-xs md:text-sm">
            <option value="">هەموو گرووپەکان</option>
            <option value="A">A</option>
            <option value="B">B</option>
            <option value="C">C</option>
            <option value="D">D</option>
          </select>
          <button
            type="button"
            @click="toggleNameSort"
            class="border rounded px-2 md:px-3 py-1 md:py-2 text-xs md:text-sm font-semibold transition flex items-center gap-1"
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
          <span class="text-xs md:text-sm text-gray-600">
            ({{ filteredStudents.length }}) خوێندکار
          </span>
          <span
            v-if="activeColumn"
            class="text-xs bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full font-semibold"
          >
            🔓ستوونی {{ getColumnName(activeColumn).split(' ')[0] }} هەڵبژێردراوە
          </span>
        </div>
      </div>

      <!-- Form -->
      <form @submit.prevent="submit" class="bg-white rounded-lg shadow-md">
        <!-- Desktop/Tablet Table -->
        <div class="hidden lg:block overflow-x-auto">
          <table class="w-full border-collapse text-md" dir="rtl">
            <thead class="bg-gray-800 text-white sticky top-0 z-10">
              <tr class="text-sm md:text-base">
                <th class="border px-2 py-2 text-center" rowspan="2">#</th>
                <th class="border px-2 py-2 text-right" rowspan="2">👤 ناوی خوێندکار</th>
                <th class="border px-2 py-2 text-center bg-green-700" :colspan="hasPractical ? 4 : 3">
                  📝 وەرزی یەکەم
                </th>
                <th class="border px-2 py-2 text-center bg-orange-900" :colspan="hasPractical ? 4 : 3">
                  📝 وەرزی دووەم
                </th>
                <th class="border px-2 py-2 text-center bg-blue-900" rowspan="2">
                  <span>تێکڕای وەرزەکان</span>
                  <span class="block text-md">(40)</span>
                </th>
                <th
                  @click="setActiveColumn('student_notes')"
                  class="border px-2 py-2 text-right cursor-pointer hover:bg-gray-700"
                  rowspan="2"
                  :class="{ 'ring-4 ring-blue-950': activeColumn === 'student_notes' }"
                >
                  {{ activeColumn === 'student_notes' ? '🔓' : '🔒' }} 📝 تێبینی
                </th>
              </tr>
              <tr class="text-xs md:text-base">
                <!-- Season 1 -->
                <th
                  @click="setActiveColumn('rozhana_s1')"
                  class="border px-2 py-1 text-center bg-green-700 transition"
                  :class="{
                    'cursor-pointer hover:bg-green-700': isColumnAllowed('rozhana_s1'),
                    'cursor-not-allowed opacity-50 bg-gray-500': !isColumnAllowed('rozhana_s1'),
                    'ring-4 ring-blue-950 bg-green-700': activeColumn === 'rozhana_s1'
                  }"
                >
                  {{ isColumnAllowed('rozhana_s1') ? (activeColumn === 'rozhana_s1' ? '🔓' : '🔒') : '🚫' }} ڕۆژانە
                </th>
                <th
                  v-if="hasPractical"
                  @click="setActiveColumn('practically_s1')"
                  class="border px-2 py-1 text-center bg-green-600 transition"
                  :class="{
                    'cursor-pointer hover:bg-green-700': isColumnAllowed('practically_s1'),
                    'cursor-not-allowed opacity-50 bg-gray-500': !isColumnAllowed('practically_s1'),
                    'ring-4 ring-blue-950 bg-green-700': activeColumn === 'practically_s1'
                  }"
                >
                  {{
                    isColumnAllowed('practically_s1')
                      ? activeColumn === 'practically_s1'
                        ? '🔓'
                        : '🔒'
                      : '🚫'
                  }}
                  پراکتیکی
                </th>
                <th
                  @click="setActiveColumn('theory_s1')"
                  class="border px-2 py-1 text-center bg-green-700 transition"
                  :class="{
                    'cursor-pointer hover:bg-green-700': isColumnAllowed('theory_s1'),
                    'cursor-not-allowed opacity-50 bg-gray-500': !isColumnAllowed('theory_s1'),
                    'ring-4 ring-blue-950 bg-green-700': activeColumn === 'theory_s1'
                  }"
                >
                  {{ isColumnAllowed('theory_s1') ? (activeColumn === 'theory_s1' ? '🔓' : '🔒') : '🚫' }} تیۆری
                </th>
                <th class="border px-2 py-1 text-center bg-green-700">کۆی (20)</th>

                <!-- Season 2 -->
                <th
                  @click="setActiveColumn('rozhana_s2')"
                  class="border px-2 py-1 text-center bg-orange-900 transition"
                  :class="{
                    'cursor-pointer hover:bg-orange-900': isColumnAllowed('rozhana_s2'),
                    'cursor-not-allowed opacity-50 bg-gray-500': !isColumnAllowed('rozhana_s2'),
                    'ring-4 ring-blue-950 bg-orange-900': activeColumn === 'rozhana_s2'
                  }"
                >
                  {{ isColumnAllowed('rozhana_s2') ? (activeColumn === 'rozhana_s2' ? '🔓' : '🔒') : '🚫' }} ڕۆژانە
                </th>
                <th
                  v-if="hasPractical"
                  @click="setActiveColumn('practically_s2')"
                  class="border px-2 py-1 text-center bg-orange-900 transition"
                  :class="{
                    'cursor-pointer hover:bg-orange-900': isColumnAllowed('practically_s2'),
                    'cursor-not-allowed opacity-50 bg-gray-500': !isColumnAllowed('practically_s2'),
                    'ring-4 ring-blue-950 bg-orange-900': activeColumn === 'practically_s2'
                  }"
                >
                  {{
                    isColumnAllowed('practically_s2')
                      ? activeColumn === 'practically_s2'
                        ? '🔓'
                        : '🔒'
                      : '🚫'
                  }}
                  پراکتیکی
                </th>
                <th
                  @click="setActiveColumn('theory_s2')"
                  class="border px-2 py-1 text-center bg-orange-900 transition"
                  :class="{
                    'cursor-pointer hover:bg-orange-900': isColumnAllowed('theory_s2'),
                    'cursor-not-allowed opacity-50 bg-gray-500': !isColumnAllowed('theory_s2'),
                    'ring-4 ring-blue-950 bg-orange-900': activeColumn === 'theory_s2'
                  }"
                >
                  {{ isColumnAllowed('theory_s2') ? (activeColumn === 'theory_s2' ? '🔓' : '🔒') : '🚫' }} تیۆری
                </th>
                <th class="border px-2 py-1 text-center bg-orange-900">کۆی (20)</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="(student, studentIndex) in filteredStudents"
                :key="student.id"
                class="hover:bg-gray-50"
                :class="{ 'bg-gray-100': studentIndex % 2 === 0 }"
              >
                <template v-for="(origStudent, index) in students" :key="origStudent.id">
                  <template v-if="origStudent.id === student.id">
                    <td class="border px-2 py-2 text-center font-semibold text-xs">
                      {{ studentIndex + 1 }}
                    </td>

                    <td class="border px-2 py-2 text-md">
                      {{ student.name }}
                      <span v-if="student.group" class="text-sm text-gray-500 mr-1">({{ student.group }})</span>
                    </td>

                    <!-- Season 1 Fields -->
                    <td class="border px-2 py-2" :class="{ 'bg-yellow-50': activeColumn === 'rozhana_s1' }">
                      <input
                        v-model="marksData[index].rozhana_s1"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="rozhana_s1"
                        @input="calculateSeason1(index)"
                        @wheel="preventScrollChange"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'rozhana_s1')"
                        :readonly="activeColumn !== 'rozhana_s1'"
                        class="w-full px-2 py-2 border rounded text-center text-sm focus:ring-2 focus:ring-green-500"
                        :class="{
                          'bg-gray-100 cursor-not-allowed': activeColumn !== 'rozhana_s1',
                          'ring-2 ring-blue-950': activeColumn === 'rozhana_s1'
                        }"
                      />
                    </td>

                    <td
                      v-if="hasPractical"
                      class="border px-2 py-2"
                      :class="{ 'bg-yellow-50': activeColumn === 'practically_s1' }"
                    >
                      <input
                        v-model="marksData[index].practically_s1"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="practically_s1"
                        @input="calculateSeason1(index)"
                        @wheel="preventScrollChange"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'practically_s1')"
                        :readonly="activeColumn !== 'practically_s1'"
                        class="w-full px-2 py-2 border rounded text-center text-sm focus:ring-2 focus:ring-green-500"
                        :class="{
                          'bg-gray-100 cursor-not-allowed': activeColumn !== 'practically_s1',
                          'ring-2 ring-blue-950': activeColumn === 'practically_s1'
                        }"
                      />
                    </td>

                    <td class="border px-2 py-2" :class="{ 'bg-yellow-50': activeColumn === 'theory_s1' }">
                      <input
                        v-model="marksData[index].theory_s1"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="theory_s1"
                        @input="calculateSeason1(index)"
                        @wheel="preventScrollChange"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'theory_s1')"
                        :readonly="activeColumn !== 'theory_s1'"
                        class="w-full px-2 py-2 border rounded text-center text-sm focus:ring-2 focus:ring-green-500"
                        :class="{
                          'bg-gray-100 cursor-not-allowed': activeColumn !== 'theory_s1',
                          'ring-2 ring-blue-950': activeColumn === 'theory_s1'
                        }"
                      />
                    </td>

                    <td class="border px-2 py-1 text-center bg-green-50">
                      <span
                        class="font-bold text-base"
                        :class="marksData[index].season1 > 20 ? 'text-red-600' : 'text-green-700'"
                      >
                        {{ marksData[index].season1 }}
                      </span>
                    </td>

                    <!-- Season 2 Fields -->
                    <td class="border px-2 py-2" :class="{ 'bg-yellow-50': activeColumn === 'rozhana_s2' }">
                      <input
                        v-model="marksData[index].rozhana_s2"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="rozhana_s2"
                        @input="calculateSeason2(index)"
                        @wheel="preventScrollChange"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'rozhana_s2')"
                        :readonly="activeColumn !== 'rozhana_s2'"
                        class="w-full px-2 py-2 border rounded text-center text-sm focus:ring-2 focus:ring-orange-500"
                        :class="{
                          'bg-gray-100 cursor-not-allowed': activeColumn !== 'rozhana_s2',
                          'ring-2 ring-blue-950': activeColumn === 'rozhana_s2'
                        }"
                      />
                    </td>

                    <td
                      v-if="hasPractical"
                      class="border px-2 py-2"
                      :class="{ 'bg-yellow-50': activeColumn === 'practically_s2' }"
                    >
                      <input
                        v-model="marksData[index].practically_s2"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="practically_s2"
                        @input="calculateSeason2(index)"
                        @wheel="preventScrollChange"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'practically_s2')"
                        :readonly="activeColumn !== 'practically_s2'"
                        class="w-full px-2 py-2 border rounded text-center text-sm focus:ring-2 focus:ring-orange-500"
                        :class="{
                          'bg-gray-100 cursor-not-allowed': activeColumn !== 'practically_s2',
                          'ring-2 ring-blue-950': activeColumn === 'practically_s2'
                        }"
                      />
                    </td>

                    <td class="border px-2 py-2" :class="{ 'bg-yellow-50': activeColumn === 'theory_s2' }">
                      <input
                        v-model="marksData[index].theory_s2"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="theory_s2"
                        @input="calculateSeason2(index)"
                        @wheel="preventScrollChange"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'theory_s2')"
                        :readonly="activeColumn !== 'theory_s2'"
                        class="w-full px-2 py-2 border rounded text-center text-sm focus:ring-2 focus:ring-orange-500"
                        :class="{
                          'bg-gray-100 cursor-not-allowed': activeColumn !== 'theory_s2',
                          'ring-2 ring-blue-950': activeColumn === 'theory_s2'
                        }"
                      />
                    </td>

                    <td class="border px-2 py-1 text-center bg-orange-50">
                      <span
                        class="font-bold text-base"
                        :class="marksData[index].season2 > 20 ? 'text-red-600' : 'text-orange-700'"
                      >
                        {{ marksData[index].season2 }}
                      </span>
                    </td>

                    <td class="border px-2 py-1 text-center bg-blue-50">
                      <span class="font-bold text-lg text-blue-700">
                        {{ marksData[index].total_season }}
                      </span>
                    </td>

                    <!-- Student Notes Column -->
                    <td class="border px-2 py-2" :class="{ 'bg-yellow-50': activeColumn === 'student_notes' }">
                      <textarea
                        v-model="marksData[index].student_notes"
                        data-col="student_notes"
                        rows="2"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @keydown="handleCellKeydown($event, 'student_notes')"
                        :readonly="activeColumn !== 'student_notes'"
                        class="w-full px-2 py-1 border rounded text-xs resize-none"
                        :class="{
                          'bg-gray-100 cursor-not-allowed': activeColumn !== 'student_notes',
                          'ring-2 ring-blue-950': activeColumn === 'student_notes'
                        }"
                        placeholder="تێبینی بنووسە..."
                      ></textarea>
                    </td>
                  </template>
                </template>
              </tr>
            </tbody>
          </table>

          <!-- Filled Marks Table (Desktop) -->
          <div v-if="hideEntered && activeColumn && filledStudents.length > 0" class="mt-6 border-t-4 border-green-600">
            <div class="bg-green-700 text-white px-4 py-2 font-bold text-sm md:text-base flex items-center justify-between">
              <span>✅ نمرە داخڵکراوەکان ({{ getColumnName(activeColumn) }})</span>
              <span>({{ filledStudents.length }}) خوێندکار</span>
            </div>
            <table class="w-full border-collapse text-md" dir="rtl">
              <thead class="bg-gray-700 text-white text-xs md:text-sm">
                <tr>
                  <th class="border px-2 py-2 text-center">#</th>
                  <th class="border px-2 py-2 text-right">👤 ناوی خوێندکار</th>
                  <th class="border px-2 py-2 text-center">{{ getColumnName(activeColumn) }}</th>
                  <th class="border px-2 py-2 text-center bg-green-800">وەرزی ١ (20)</th>
                  <th class="border px-2 py-2 text-center bg-orange-900">وەرزی ٢ (20)</th>
                  <th class="border px-2 py-2 text-center bg-blue-900">کۆی (40)</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(student, fIdx) in filledStudents"
                  :key="`filled-${student.id}`"
                  class="hover:bg-green-50"
                  :class="{ 'bg-gray-50': fIdx % 2 === 0 }"
                >
                  <td class="border px-2 py-2 text-center font-semibold text-xs">{{ fIdx + 1 }}</td>
                  <td class="border px-2 py-2 text-md">
                    {{ student.name }}
                    <span v-if="student.group" class="text-sm text-gray-500 mr-1">({{ student.group }})</span>
                  </td>
                  <td class="border px-2 py-2 text-center bg-yellow-50">
                    <textarea
                      v-if="activeColumn === 'student_notes'"
                      v-model="marksData[getStudentMarkIndex(student.id)].student_notes"
                      rows="1"
                      class="w-full px-2 py-1 border rounded text-xs resize-none ring-2 ring-blue-950"
                    ></textarea>
                    <input
                      v-else
                      v-model="marksData[getStudentMarkIndex(student.id)][activeColumn]"
                      type="number"
                      step="0.1"
                      min="0"
                      max="20"
                      @input="activeColumn.endsWith('_s1') ? calculateSeason1(getStudentMarkIndex(student.id)) : calculateSeason2(getStudentMarkIndex(student.id))"
                      @wheel="preventScrollChange"
                      @focus="selectCellValue"
                      @click="selectCellValue"
                      class="w-24 px-2 py-1 border rounded text-center text-sm ring-2 ring-blue-950"
                    />
                  </td>
                  <td class="border px-2 py-1 text-center bg-green-50 font-bold text-green-700">
                    {{ marksData[getStudentMarkIndex(student.id)].season1 }}
                  </td>
                  <td class="border px-2 py-1 text-center bg-orange-50 font-bold text-orange-700">
                    {{ marksData[getStudentMarkIndex(student.id)].season2 }}
                  </td>
                  <td class="border px-2 py-1 text-center bg-blue-50 font-bold text-blue-700">
                    {{ marksData[getStudentMarkIndex(student.id)].total_season }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Mobile/Tablet Cards -->
        <div class="lg:hidden space-y-3 p-2">
          <div
            v-for="(student, studentIndex) in filteredStudents"
            :key="student.id"
            class="bg-white border-2 rounded-lg p-3 shadow-sm"
            :class="{ 'border-yellow-400': activeColumn }"
          >
            <template v-for="(origStudent, index) in students" :key="origStudent.id">
              <template v-if="origStudent.id === student.id">
                <div class="flex justify-between items-start mb-3 pb-2 border-b-2">
                  <div>
                    <div class="font-bold text-sm">
                      {{ studentIndex + 1 }}. {{ student.name }}
                    </div>
                    <div v-if="student.group" class="text-xs text-gray-500">
                      گرووپی {{ student.group }}
                    </div>
                  </div>
                  <div class="text-right">
                    <div class="text-lg font-bold text-blue-700">
                      {{ marksData[index].total_season }}
                    </div>
                    <div class="text-xs text-gray-500">کۆی گشتی</div>
                  </div>
                </div>

                <div class="mb-3 p-2 bg-gray-50 rounded text-xs">
                  <div class="font-semibold mb-1">هەڵبژاردنی ستوون:</div>
                  <div class="grid grid-cols-3 gap-1">
                    <button
                      type="button"
                      @click="setActiveColumn('rozhana_s1')"
                      :disabled="!isColumnAllowed('rozhana_s1')"
                      class="px-2 py-1 rounded text-xs disabled:opacity-50"
                      :class="
                        activeColumn === 'rozhana_s1'
                          ? 'bg-green-600 text-white'
                          : 'bg-white border'
                      "
                    >
                      {{ isColumnAllowed('rozhana_s1') ? 'ڕۆژانە١' : '🚫 ڕۆژانە١' }}
                    </button>
                    <button
                      type="button"
                      v-if="hasPractical"
                      @click="setActiveColumn('practically_s1')"
                      :disabled="!isColumnAllowed('practically_s1')"
                      class="px-2 py-1 rounded text-xs disabled:opacity-50"
                      :class="
                        activeColumn === 'practically_s1'
                          ? 'bg-green-600 text-white'
                          : 'bg-white border'
                      "
                    >
                      {{ isColumnAllowed('practically_s1') ? 'پراکتیکی١' : '🚫 پراکتیکی١' }}
                    </button>
                    <button
                      type="button"
                      @click="setActiveColumn('theory_s1')"
                      :disabled="!isColumnAllowed('theory_s1')"
                      class="px-2 py-1 rounded text-xs disabled:opacity-50"
                      :class="
                        activeColumn === 'theory_s1'
                          ? 'bg-green-600 text-white'
                          : 'bg-white border'
                      "
                    >
                      {{ isColumnAllowed('theory_s1') ? 'تیۆری١' : '🚫 تیۆری١' }}
                    </button>
                    <button
                      type="button"
                      @click="setActiveColumn('rozhana_s2')"
                      :disabled="!isColumnAllowed('rozhana_s2')"
                      class="px-2 py-1 rounded text-xs disabled:opacity-50"
                      :class="
                        activeColumn === 'rozhana_s2'
                          ? 'bg-orange-600 text-white'
                          : 'bg-white border'
                      "
                    >
                      {{ isColumnAllowed('rozhana_s2') ? 'ڕۆژانە٢' : '🚫 ڕۆژانە٢' }}
                    </button>
                    <button
                      type="button"
                      v-if="hasPractical"
                      @click="setActiveColumn('practically_s2')"
                      :disabled="!isColumnAllowed('practically_s2')"
                      class="px-2 py-1 rounded text-xs disabled:opacity-50"
                      :class="
                        activeColumn === 'practically_s2'
                          ? 'bg-orange-600 text-white'
                          : 'bg-white border'
                      "
                    >
                      {{ isColumnAllowed('practically_s2') ? 'پراکتیکی٢' : '🚫 پراکتیکی٢' }}
                    </button>
                    <button
                      type="button"
                      @click="setActiveColumn('theory_s2')"
                      :disabled="!isColumnAllowed('theory_s2')"
                      class="px-2 py-1 rounded text-xs disabled:opacity-50"
                      :class="
                        activeColumn === 'theory_s2'
                          ? 'bg-orange-600 text-white'
                          : 'bg-white border'
                      "
                    >
                      {{ isColumnAllowed('theory_s2') ? 'تیۆری٢' : '🚫 تیۆری٢' }}
                    </button>
                    <button
                      type="button"
                      @click="setActiveColumn('student_notes')"
                      class="px-2 py-1 rounded text-xs col-span-3"
                      :class="
                        activeColumn === 'student_notes'
                          ? 'bg-purple-600 text-white'
                          : 'bg-white border'
                      "
                    >
                      تێبینی
                    </button>
                  </div>
                </div>

                <div class="bg-green-50 p-2 rounded mb-2">
                  <div class="font-semibold text-xs text-green-800 mb-2">
                    خولی یەکەم: {{ marksData[index].season1 }}
                  </div>
                  <div class="grid grid-cols-3 gap-2">
                    <div>
                      <label class="text-xs text-gray-600">ڕۆژانە</label>
                      <input
                        v-model="marksData[index].rozhana_s1"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="rozhana_s1"
                        @input="calculateSeason1(index)"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'rozhana_s1')"
                        :readonly="activeColumn !== 'rozhana_s1'"
                        class="w-full px-2 py-1 text-sm border rounded text-center"
                        :class="{
                          'bg-gray-200': activeColumn !== 'rozhana_s1',
                          'ring-2 ring-blue-950': activeColumn === 'rozhana_s1'
                        }"
                      />
                    </div>
                    <div v-if="hasPractical">
                      <label class="text-xs text-gray-600">پراکتیکی</label>
                      <input
                        v-model="marksData[index].practically_s1"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="practically_s1"
                        @input="calculateSeason1(index)"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'practically_s1')"
                        :readonly="activeColumn !== 'practically_s1'"
                        class="w-full px-2 py-1 text-sm border rounded text-center"
                        :class="{
                          'bg-gray-200': activeColumn !== 'practically_s1',
                          'ring-2 ring-blue-950': activeColumn === 'practically_s1'
                        }"
                      />
                    </div>
                    <div>
                      <label class="text-xs text-gray-600">تیۆری</label>
                      <input
                        v-model="marksData[index].theory_s1"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="theory_s1"
                        @input="calculateSeason1(index)"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'theory_s1')"
                        :readonly="activeColumn !== 'theory_s1'"
                        class="w-full px-2 py-1 text-sm border rounded text-center"
                        :class="{
                          'bg-gray-200': activeColumn !== 'theory_s1',
                          'ring-2 ring-blue-950': activeColumn === 'theory_s1'
                        }"
                      />
                    </div>
                  </div>
                </div>

                <div class="bg-orange-50 p-2 rounded mb-2">
                  <div class="font-semibold text-xs text-orange-800 mb-2">
                    خولی دووەم: {{ marksData[index].season2 }}
                  </div>
                  <div class="grid grid-cols-3 gap-2">
                    <div>
                      <label class="text-xs text-gray-600">ڕۆژانە</label>
                      <input
                        v-model="marksData[index].rozhana_s2"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="rozhana_s2"
                        @input="calculateSeason2(index)"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'rozhana_s2')"
                        :readonly="activeColumn !== 'rozhana_s2'"
                        class="w-full px-2 py-1 text-sm border rounded text-center"
                        :class="{
                          'bg-gray-200': activeColumn !== 'rozhana_s2',
                          'ring-2 ring-blue-950': activeColumn === 'rozhana_s2'
                        }"
                      />
                    </div>
                    <div v-if="hasPractical">
                      <label class="text-xs text-gray-600">پراکتیکی</label>
                      <input
                        v-model="marksData[index].practically_s2"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="practically_s2"
                        @input="calculateSeason2(index)"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'practically_s2')"
                        :readonly="activeColumn !== 'practically_s2'"
                        class="w-full px-2 py-1 text-sm border rounded text-center"
                        :class="{
                          'bg-gray-200': activeColumn !== 'practically_s2',
                          'ring-2 ring-blue-950': activeColumn === 'practically_s2'
                        }"
                      />
                    </div>
                    <div>
                      <label class="text-xs text-gray-600">تیۆری</label>
                      <input
                        v-model="marksData[index].theory_s2"
                        type="number"
                        step="0.1"
                        min="0"
                        max="20"
                        data-col="theory_s2"
                        @input="calculateSeason2(index)"
                        @focus="handleCellFocus($event, student.id)"
                        @blur="handleCellBlur(student.id)"
                        @click="selectCellValue"
                        @keydown="handleCellKeydown($event, 'theory_s2')"
                        :readonly="activeColumn !== 'theory_s2'"
                        class="w-full px-2 py-1 text-sm border rounded text-center"
                        :class="{
                          'bg-gray-200': activeColumn !== 'theory_s2',
                          'ring-2 ring-blue-950': activeColumn === 'theory_s2'
                        }"
                      />
                    </div>
                  </div>
                </div>

                <!-- Student Notes Mobile -->
                <div class="bg-purple-50 p-2 rounded">
                  <label class="text-xs text-gray-600 font-semibold">تێبینی:</label>
                  <textarea
                    v-model="marksData[index].student_notes"
                    data-col="student_notes"
                    rows="2"
                    @focus="handleCellFocus($event, student.id)"
                    @blur="handleCellBlur(student.id)"
                    @keydown="handleCellKeydown($event, 'student_notes')"
                    :readonly="activeColumn !== 'student_notes'"
                    class="w-full px-2 py-1 text-sm border rounded mt-1 resize-none"
                    :class="{
                      'bg-gray-200': activeColumn !== 'student_notes',
                      'ring-2 ring-blue-950': activeColumn === 'student_notes'
                    }"
                    placeholder="تێبینی بنووسە..."
                  ></textarea>
                </div>
              </template>
            </template>
          </div>

          <!-- Filled Marks Section (Mobile) -->
          <div v-if="hideEntered && activeColumn && filledStudents.length > 0" class="mt-4 border-t-4 border-green-600 pt-3 space-y-2">
            <div class="bg-green-700 text-white px-3 py-2 rounded font-bold text-xs flex items-center justify-between">
              <span>✅ نمرە داخڵکراوەکان ({{ getColumnName(activeColumn) }})</span>
              <span>({{ filledStudents.length }})</span>
            </div>
            <div
              v-for="(student, fIdx) in filledStudents"
              :key="`filled-m-${student.id}`"
              class="bg-green-50 border border-green-300 rounded-lg p-3 flex items-center justify-between gap-2"
            >
              <div class="text-xs font-bold">
                {{ fIdx + 1 }}. {{ student.name }}
                <span v-if="student.group" class="text-gray-500">({{ student.group }})</span>
              </div>
              <div>
                <textarea
                  v-if="activeColumn === 'student_notes'"
                  v-model="marksData[getStudentMarkIndex(student.id)].student_notes"
                  rows="1"
                  class="w-36 px-2 py-1 border rounded text-xs resize-none bg-white"
                ></textarea>
                <input
                  v-else
                  v-model="marksData[getStudentMarkIndex(student.id)][activeColumn]"
                  type="number"
                  step="0.1"
                  min="0"
                  max="20"
                  @input="activeColumn.endsWith('_s1') ? calculateSeason1(getStudentMarkIndex(student.id)) : calculateSeason2(getStudentMarkIndex(student.id))"
                  @focus="selectCellValue"
                  @click="selectCellValue"
                  class="w-20 px-2 py-1 text-sm border rounded text-center bg-white font-bold"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-2 justify-between p-3 md:p-4 border-t bg-gray-50">
          <button
            type="button"
            @click="activeColumn = null"
            v-if="activeColumn"
            class="bg-red-500 hover:bg-red-600 text-white px-3 py-2 rounded-lg text-xs sm:text-sm font-semibold order-2 sm:order-1"
          >
            🔒 داخستنی هەموو ستوونەکان
          </button>
          <div class="flex flex-col sm:flex-row gap-2 sm:mr-auto order-1 sm:order-2">
            <Link
              :href="route('marks.index', { subject_id: subject.id, teacher_id: teacher.id })"
              class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg text-center text-sm"
            >
              پاشگەزبوونەوە
            </Link>
            <button
              type="submit"
              :disabled="form.processing || !activeColumn"
              class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed font-semibold text-sm"
            >
              <span v-if="form.processing">⏳ چاوەڕێ بکە...</span>
              <span v-else>
                ✅ {{ hasExistingMarks ? 'نوێکردنەوە' : 'پاشەکەوتکردن' }} ({{ filteredStudents.length }})
              </span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </Layout>
</template>

<style scoped>
input[type="number"] {
  -moz-appearance: textfield;
}
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button {
  opacity: 1;
}

thead {
  position: sticky;
  top: 0;
  z-index: 10;
}

input[readonly],
textarea[readonly] {
  pointer-events: none;
}
</style>
