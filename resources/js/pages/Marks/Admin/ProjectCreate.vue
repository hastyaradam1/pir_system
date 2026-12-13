<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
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
  highlightedStudentId: Number
})

const page = usePage()
const highlightedStudentId = page.props.highlightedStudentId

onMounted(() => {
  if (highlightedStudentId) {
    nextTick(() => {
      const studentRow = document.querySelector(`[data-student-id="${highlightedStudentId}"]`)
      if (studentRow) {
        studentRow.scrollIntoView({ behavior: 'smooth', block: 'center' })
        studentRow.classList.add('highlighted')
        const input = studentRow.querySelector('input')
        if (input) input.focus()
      }
    })
  }
  
  marksData.value.forEach((mark, index) => {
    calculateAll(index)
  })
})

const selectedGroup = ref('')
const searchQuery = ref('')
const normalizeText = (text) => {
  if (!text) return ''
  return text.toLowerCase()
    .replace(/\u200C/g, '') // Remove Zero Width Non-Joiner
    .replace(/ك/g, 'ک')
    .replace(/ي/g, 'ی')
    .replace(/ى/g, 'ی')
    .replace(/أ/g, 'ا')
    .replace(/إ/g, 'ا')
    .replace(/آ/g, 'ا')
    .replace(/ة/g, 'ە')
    .replace(/ه/g, 'ە')
}

const filteredStudents = computed(() => {
  let result = props.students
  if (selectedGroup.value) {
    result = result.filter(student => student.group === selectedGroup.value)
  }
  if (searchQuery.value) {
    const query = normalizeText(searchQuery.value)
    result = result.filter(student => normalizeText(student.name).startsWith(query))
  }
  return result
})

const formatMarkValue = (value) => {
  if (value === null || value === undefined || value === '') return 0

  const number = Number(value)
  if (!Number.isFinite(number)) return 0

  return Number.isInteger(number) ? number : Number(number.toFixed(1))
}

const marksData = ref(
  props.students.map(student => ({
    mark_id: student.mark_id,
    student_id: student.id,
    subject_id: props.subject.id,
    teacher_id: props.teacher.id,
    class_id: student.class_id,
    education_year: props.educationYear,
    // Preserve other fields so they aren't reset to 0 in updateOrCreate
    rozhana_s1: formatMarkValue(student.rozhana_s1),
    practically_s1: formatMarkValue(student.practically_s1),
    theory_s1: formatMarkValue(student.theory_s1),
    chalaky_s1: formatMarkValue(student.chalaky_s1),
    season1: formatMarkValue(student.season1),
    rozhana_s2: formatMarkValue(student.rozhana_s2),
    practically_s2: formatMarkValue(student.practically_s2),
    theory_s2: formatMarkValue(student.theory_s2),
    chalaky_s2: formatMarkValue(student.chalaky_s2),
    season2: formatMarkValue(student.season2),
    total_season: formatMarkValue(student.total_season),
    theory_sary_sal: formatMarkValue(student.theory_sary_sal),
    practically_sary_sal: formatMarkValue(student.practically_sary_sal),
    n_sary_sal: formatMarkValue(student.n_sary_sal),
    n_kotay_sal: formatMarkValue(student.n_kotay_sal),
    n_bryar_sarysal: formatMarkValue(student.n_bryar_sarysal),
    sum_kotay_sal: formatMarkValue(student.sum_kotay_sal),
    sub_unit: formatMarkValue(props.subject.sub_unit),
    cal_units: formatMarkValue(student.cal_units),
    theory_xwly_2: formatMarkValue(student.theory_xwly_2),
    practically_xwly_2: formatMarkValue(student.practically_xwly_2),
    nmray_xwly_2: formatMarkValue(student.nmray_xwly_2),
    n_bryar_xwly_2: formatMarkValue(student.n_bryar_xwly_2),
    sum_xwly_2: formatMarkValue(student.sum_xwly_2),
    cal_units_xwly_2: formatMarkValue(student.cal_units_xwly_2),
    final_mark: formatMarkValue(student.final_mark),
  }))
)

const calculateAll = (index) => {
  const mark = marksData.value[index]

  const nSarySal = parseFloat(mark.n_sary_sal) || 0
  mark.n_kotay_sal = formatMarkValue(nSarySal) // keep synced

  const nBryarSarysal = parseFloat(mark.n_bryar_sarysal) || 0
  mark.sum_kotay_sal = Math.min(100, Math.ceil(nSarySal + nBryarSarysal))

  const subUnit = parseFloat(mark.sub_unit) || 0
  mark.cal_units = Math.ceil(subUnit * mark.sum_kotay_sal)

  const nmray_xwly_2 = parseFloat(mark.nmray_xwly_2) || 0
  const n_bryar_xwly_2 = parseFloat(mark.n_bryar_xwly_2) || 0
  mark.sum_xwly_2 = Math.min(100, Math.ceil(nmray_xwly_2 + n_bryar_xwly_2))

  mark.cal_units_xwly_2 = Math.ceil(subUnit * mark.sum_xwly_2)

  let finalMark = mark.sum_kotay_sal
  if (finalMark < 50 && mark.sum_xwly_2 > 0) {
    finalMark = mark.sum_xwly_2
  }

  mark.final_mark = Math.min(100, Math.ceil(finalMark))
}

const onNSarySalChange = (index) => {
  const mark = marksData.value[index]
  let value = parseFloat(mark.n_sary_sal) || 0
  if (value > 100) {
    mark.n_sary_sal = formatMarkValue(100)
    toast.warning('⚠️ نمرەی سەری ساڵ نابێت لە ١٠٠ زیاتر بێت', {
      position: 'top-center',
      autoClose: 2000,
    })
  } else if (value < 0) {
    mark.n_sary_sal = 0;
  }
  calculateAll(index)
}

const onNBryarSarysalChange = (index) => {
  const mark = marksData.value[index]
  let value = parseFloat(mark.n_bryar_sarysal) || 0
  if (value > 10) {
    mark.n_bryar_sarysal = formatMarkValue(10)
    toast.warning('⚠️ نمرەی بڕیاری کۆتایی ساڵ نابێت لە ١٠ زیاتر بێت', {
      position: 'top-center',
      autoClose: 2000,
    })
  } else if (value < 0) {
    mark.n_bryar_sarysal = 0;
  }
  calculateAll(index)
}

const onNmrayXwly2Change = (index) => {
  const mark = marksData.value[index]
  let value = parseFloat(mark.nmray_xwly_2) || 0
  if (value > 100) {
    mark.nmray_xwly_2 = formatMarkValue(100)
    toast.warning('⚠️ نمرەی بۆردی خولی ٢ نابێت لە ١٠٠ زیاتر بێت', {
      position: 'top-center',
      autoClose: 2000,
    })
  } else if (value < 0) {
    mark.nmray_xwly_2 = 0;
  }
  calculateAll(index)
}

const onNBryarXwly2Change = (index) => {
  const mark = marksData.value[index]
  let value = parseFloat(mark.n_bryar_xwly_2) || 0
  if (value > 10) {
    mark.n_bryar_xwly_2 = formatMarkValue(10)
    toast.warning('⚠️ نمرەی بڕیاری خولی ٢ نابێت لە ١٠ زیاتر بێت', {
      position: 'top-center',
      autoClose: 2000,
    })
  } else if (value < 0) {
    mark.n_bryar_xwly_2 = 0;
  }
  calculateAll(index)
}

const handleKeyDown = (event, rowIndex, column) => {
  const kurdishArabicNumbers = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹']
  const englishNumbers = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9']
  const numIndex = kurdishArabicNumbers.indexOf(event.key)
  if (numIndex !== -1) {
    event.preventDefault()
    document.execCommand('insertText', false, englishNumbers[numIndex])
    return
  }

  if (!activeColumn.value || activeColumn.value !== column) {
    return
  }

  if (event.key === 'Enter' || event.key === 'ArrowDown') {
    event.preventDefault()
    const nextRow = rowIndex + 1
    if (nextRow < filteredStudents.value.length) {
      focusInput(nextRow, column)
    }
  }

  if (event.key === 'ArrowUp') {
    event.preventDefault()
    const prevRow = rowIndex - 1
    if (prevRow >= 0) {
      focusInput(prevRow, column)
    }
  }

  if (event.key === 'Tab' && !event.shiftKey) {
    event.preventDefault()
    const nextRow = rowIndex + 1
    if (nextRow < filteredStudents.value.length) {
      focusInput(nextRow, column)
    }
  }

  if (event.key === 'Tab' && event.shiftKey) {
    event.preventDefault()
    const prevRow = rowIndex - 1
    if (prevRow >= 0) {
      focusInput(prevRow, column)
    }
  }
}

const focusInput = (rowIndex, column) => {
  nextTick(() => {
    const selector = `[data-row="${rowIndex}"][data-col="${column}"]`
    const input = document.querySelector(selector)
    if (input) {
      input.focus()
      input.select()
    }
  })
}

const form = useForm({
  marks: marksData.value,
})

const activeColumn = ref(null)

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

const setActiveColumn = (column) => {
  activeColumn.value = activeColumn.value === column ? null : column
}

const getColumnName = (column) => {
  const names = {
    'n_sary_sal': 'نمرەی سەری ساڵ',
    'n_bryar_sarysal': 'نمرەی بڕیاری کۆتایی ساڵ',
    'nmray_xwly_2': 'نمرەی بۆردی خولی ٢',
    'n_bryar_xwly_2': 'نمرەی بڕیاری خولی ٢',
    'final_mark': 'نمرەی کۆتایی',
  }
  return names[column] || column
}

const hasExistingMarks = computed(() => {
  return props.students.some(s => s.mark_id !== null)
})

const submit = () => {
  if (!activeColumn.value) {
    toast.warning('⚠️ تکایە یەکێک لە ستوونەکان هەڵبژێرە', {
      position: 'top-center',
      autoClose: 2000,
    })
    return
  }
  form.marks = marksData.value
  form.post(route('admin.marks.store_bulk', { subject: props.subject.id }), {
    preserveScroll: true,
  })
}
</script>

<template>
  <Layout>
    <div class="w-full px-1" dir="rtl">
      <!-- Header -->
      <div class="flex justify-between items-center mb-2 px-2">
        <div>
          <h2 class="text-sm md:text-lg font-bold mb-2">
            {{ hasExistingMarks ? 'دەستکاری پڕۆژە' : 'تۆمارکردنی پڕۆژە' }} - {{ subject.name }}
          </h2>
          <div class="text-base text-gray-600">
            <span v-if="subject.sub_unit">یەکە: {{ subject.sub_unit }}</span>
            <span class="mx-2">|</span>
            <span>قۆناغ: {{ grade.class_name }}</span>
            <span class="mx-2">|</span>
            <span>{{ educationYear }}</span>
            <span class="mx-2">|</span>
            <span>
              <span class="font-semibold">📌 ڕێنمایی : </span>
              <span>کلیک لەسەر سەرناوی ستوونێک بکە بۆ ئەوەی بتوانی دەستکاری بکەیت.</span>
            </span>
          </div>
        </div>
        <Link :href="route('admin.marks.index', { subject: subject.id })"
          class="bg-gray-600 hover:bg-gray-700 text-white px-2 py-2 rounded text-md">
        ↩️
        </Link>
      </div>

      <!-- Filter Controls -->
      <div class="flex justify-between items-center mb-2 bg-white p-2 rounded shadow mx-2">
        <div class="flex items-center gap-2 flex-wrap text-md mb-2">
          <label class="font-semibold">فلتەر بە پێی گرووپ:</label>
          <select v-model="selectedGroup" class="border rounded px-2 py-1 text-md">
            <option value="">هەموو گرووپەکان</option>
            <option value="A">گرووپی A</option>
            <option value="B">گرووپی B</option>
            <option value="C">گرووپی C</option>
            <option value="D">گرووپی D</option>
          </select>
          <label class="font-semibold mr-2">گەڕان:</label>
          <input v-model="searchQuery" type="text" placeholder="ناوی خوێندکار..." class="border rounded px-2 py-1 text-md w-48">
          <span class="text-md text-gray-600">({{ filteredStudents.length }})</span>
          <span v-if="activeColumn" class="text-md bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full font-semibold">
            🔓 {{ getColumnName(activeColumn) }}
          </span>
        </div>
      </div>

      <!-- Table Container -->
      <form @submit.prevent="submit" class="bg-white rounded shadow">
        <div class="overflow-x-auto max-h-[calc(100vh-265px)]">
          <table class="w-full border-collapse" dir="rtl" style="font-size: 14px;">
            <thead class="bg-gray-800 text-white">
              <tr>
                <th class="border p-2 sticky-col-1" style="width: 8px;">#</th>
                <th class="border p-2 sticky-col-2" style="min-width: 150px; width: 150px;">👤 ناو</th>

                <th @click="setActiveColumn('n_sary_sal')"
                  class="border p-2 bg-blue-800 cursor-pointer hover:bg-blue-900"
                  :class="{ 'ring-2 ring-yellow-400': activeColumn === 'n_sary_sal' }" style="min-width: 80px;">
                  {{ activeColumn === 'n_sary_sal' ? '🔓' : '🔒' }} نمرەی سەری ساڵ
                </th>
                
                <th @click="setActiveColumn('n_bryar_sarysal')"
                  class="border p-2 bg-blue-800 cursor-pointer hover:bg-blue-900"
                  :class="{ 'ring-2 ring-yellow-400': activeColumn === 'n_bryar_sarysal' }" style="min-width: 80px;">
                  {{ activeColumn === 'n_bryar_sarysal' ? '🔓' : '🔒' }} نمرەی بڕیاری کۆتایی ساڵ
                </th>

                <th @click="setActiveColumn('nmray_xwly_2')"
                  class="border p-2 bg-gray-700 cursor-pointer hover:bg-gray-800"
                  :class="{ 'ring-2 ring-yellow-400': activeColumn === 'nmray_xwly_2' }" style="min-width: 80px;">
                  {{ activeColumn === 'nmray_xwly_2' ? '🔓' : '🔒' }} نمرەی بۆردی خولی ٢
                </th>

                <th @click="setActiveColumn('n_bryar_xwly_2')"
                  class="border p-2 bg-gray-700 cursor-pointer hover:bg-gray-800"
                  :class="{ 'ring-2 ring-yellow-400': activeColumn === 'n_bryar_xwly_2' }" style="min-width: 80px;">
                  {{ activeColumn === 'n_bryar_xwly_2' ? '🔓' : '🔒' }} نمرەی بڕیاری خولی ٢
                </th>

                <th class="border p-2 bg-lime-700" style="min-width: 100px;">
                  نمرەی کۆتایی
                </th>
              </tr>
            </thead>
            <tbody style="font-size: 14px;">
              <tr v-for="(student, studentIndex) in filteredStudents" :key="student.id"
                :class="{ 'bg-gray-50': studentIndex % 2 === 0, 'highlighted': student.id === highlightedStudentId }"
                :data-student-id="student.id">

                <template v-for="(origStudent, index) in students" :key="origStudent.id">
                  <template v-if="origStudent.id === student.id">
                    <td class="border p-1 text-center sticky-col-1">{{ studentIndex + 1 }}</td>
                    <td class="border text-sm p-2 sticky-col-2">
                      {{ student.name }}
                      <span v-if="student.group" class="text-gray-500">({{ student.group }})</span>
                    </td>

                    <!-- n_sary_sal -->
                    <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'n_sary_sal' }">
                      <input v-model="marksData[index].n_sary_sal" type="number" step="1" min="0" max="100"
                        @input="onNSarySalChange(index)" @wheel="preventScrollChange"
                        @focus="selectCellValue" @click="selectCellValue"
                        @keydown="handleKeyDown($event, studentIndex, 'n_sary_sal')" :data-row="studentIndex"
                        data-col="n_sary_sal" :readonly="activeColumn !== 'n_sary_sal'"
                        class="w-full px-1 py-1 text-center border-0 font-bold"
                        :class="{ 'bg-gray-100': activeColumn !== 'n_sary_sal' }">
                    </td>
                    
                    <!-- n_bryar_sarysal -->
                    <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'n_bryar_sarysal' }">
                      <input v-model="marksData[index].n_bryar_sarysal" type="number" step="1" min="0" max="10"
                        @input="onNBryarSarysalChange(index)" @wheel="preventScrollChange"
                        @focus="selectCellValue" @click="selectCellValue"
                        @keydown="handleKeyDown($event, studentIndex, 'n_bryar_sarysal')" :data-row="studentIndex"
                        data-col="n_bryar_sarysal" :readonly="activeColumn !== 'n_bryar_sarysal'"
                        class="w-full px-1 py-1 text-center border-0 font-bold"
                        :class="{ 'bg-gray-100': activeColumn !== 'n_bryar_sarysal' }">
                    </td>

                    <!-- nmray_xwly_2 -->
                    <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'nmray_xwly_2' }">
                      <input v-model="marksData[index].nmray_xwly_2" type="number" step="1" min="0" max="100"
                        @input="onNmrayXwly2Change(index)" @wheel="preventScrollChange"
                        @focus="selectCellValue" @click="selectCellValue"
                        @keydown="handleKeyDown($event, studentIndex, 'nmray_xwly_2')" :data-row="studentIndex"
                        data-col="nmray_xwly_2" :readonly="activeColumn !== 'nmray_xwly_2' || marksData[index].sum_kotay_sal >= 50"
                        class="w-full px-1 py-1 text-center border-0 font-bold"
                        :class="{ 'bg-gray-100': activeColumn !== 'nmray_xwly_2' }">
                    </td>

                    <!-- n_bryar_xwly_2 -->
                    <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'n_bryar_xwly_2' }">
                      <input v-model="marksData[index].n_bryar_xwly_2" type="number" step="1" min="0" max="10"
                        @input="onNBryarXwly2Change(index)" @wheel="preventScrollChange"
                        @focus="selectCellValue" @click="selectCellValue"
                        @keydown="handleKeyDown($event, studentIndex, 'n_bryar_xwly_2')" :data-row="studentIndex"
                        data-col="n_bryar_xwly_2" :readonly="activeColumn !== 'n_bryar_xwly_2' || marksData[index].sum_kotay_sal >= 50"
                        class="w-full px-1 py-1 text-center border-0 font-bold"
                        :class="{ 'bg-gray-100': activeColumn !== 'n_bryar_xwly_2' }">
                    </td>

                    <!-- final_mark (calculated) -->
                    <td class="border px-1 p-2 text-center font-bold"
                        :class="marksData[index].final_mark >= 50 ? 'bg-green-50 text-green-800' : 'bg-red-50 text-red-800'">
                      {{ marksData[index].final_mark }}
                    </td>
                  </template>
                </template>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Buttons -->
        <div class="flex gap-2 justify-between items-center p-2 border-t bg-gray-50">
          <button type="button" @click="activeColumn = null" v-if="activeColumn"
            class="bg-red-500 hover:bg-red-600 text-white px-2 py-1 rounded text-base">
            🔒 داخستن
          </button>
          <div class="flex gap-2">
            <button type="button" @click="submit" :disabled="form.processing || !activeColumn"
              class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded disabled:opacity-50 text-base">
              <span v-if="form.processing">⏳</span>
              <span v-else>✅ {{ hasExistingMarks ? 'نوێکردنەوە' : 'تۆمارکردن' }} ({{ filteredStudents.length }})</span>
            </button>
          </div>
        </div>
      </form>
    </div>
  </Layout>
</template>

<style scoped>
input[type="number"],
textarea {
  -moz-appearance: textfield;
}

input[readonly],
textarea[readonly] {
  pointer-events: none;
}

/* Sticky header */
thead {
  position: sticky;
  top: 0;
  z-index: 30;
  background-color: #1f2937;
}

/* First sticky column */
.sticky-col-1 {
  position: sticky !important;
  left: 0 !important;
  z-index: 25 !important;
  background-color: #1f2937 !important;
}

tbody td.sticky-col-1 {
  background-color: white !important;
}

tbody tr.bg-gray-50 td.sticky-col-1 {
  background-color: #f9fafb !important;
}

tbody tr.highlighted td.sticky-col-1 {
  background-color: #CFE465FF !important;
}

/* Second sticky column */
.sticky-col-2 {
  position: sticky !important;
  left: 50px !important;
  z-index: 25 !important;
  background-color: #1f2937 !important;
}

tbody td.sticky-col-2 {
  background-color: white !important;
}

tbody tr.bg-gray-50 td.sticky-col-2 {
  background-color: #f9fafb !important;
}

tbody tr.highlighted td.sticky-col-2 {
  background-color: #CFE465FF !important;
}

/* Highlighted row */
.highlighted {
  background-color: #CFE465FF !important;
  transition: background-color 1s ease;
}

table {
  table-layout: auto;
}
</style>
