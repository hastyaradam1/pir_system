<script setup>
import { ref, computed, onMounted, nextTick, watch } from 'vue'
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
  if (nameSortOrder.value) {
    const direction = nameSortOrder.value === 'asc' ? 1 : -1
    result = [...result].sort((a, b) =>
      String(a.name || '').localeCompare(String(b.name || ''), ['ckb', 'ar', 'en'], {
        sensitivity: 'base',
      }) * direction
    )
  }
  return result
})

const formatMarkValue = (value) => {
  if (value === null || value === undefined || value === '') return 0

  const number = Number(value)
  if (!Number.isFinite(number)) return 0

  return Number.isInteger(number) ? number : Number(number.toFixed(1))
}

const defaultSections = {
  section1: true,
  section2: true,
  section3: true,
  section4: true,
}

const savedSections = sessionStorage.getItem('marks_visible_sections')
const initialSections = savedSections ? JSON.parse(savedSections) : defaultSections

const visibleSections = ref(initialSections)

watch(visibleSections, (newValue) => {
  sessionStorage.setItem('marks_visible_sections', JSON.stringify(newValue))
}, { deep: true })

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

const currentFocus = ref({ row: 0, col: null })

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

const hasPractical = computed(() => props.subject.practically === 1)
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
    'rozhana_s1': 'ڕۆژانەی وەرزی یەکەم',
    'practically_s1': 'پراکتیکی وەرزی یەکەم',
    'theory_s1': 'تیۆری وەرزی یەکەم',
    'chalaky_s1': 'چالاکی وەرزی یەکەم',
    'rozhana_s2': 'ڕۆژانەی وەرزی دووەم',
    'practically_s2': 'پراکتیکی وەرزی دووەم',
    'theory_s2': 'تیۆری وەرزی دووەم',
    'chalaky_s2': 'چالاکی وەرزی دووەم',
    'theory_sary_sal': 'تیۆری سەری ساڵ',
    'practically_sary_sal': 'پڕاکتیکی سەری ساڵ',
    'n_sary_sal': 'نمرەی سەری ساڵ',
    'n_bryar_sarysal': 'نمرەی بڕیاری کۆتایی ساڵ',
    'theory_xwly_2': 'تیۆری خولی ٢',
    'practically_xwly_2': 'پڕاکتیکی خولی ٢',
    'nmray_xwly_2': 'نمرەی بۆردی خولی ٢',
    'n_bryar_xwly_2': 'نمرەی بڕیاری خولی ٢',
    'final_mark': 'نمرەی کۆتایی',
  }
  return names[column] || column
}

const hasExistingMarks = computed(() => {
  return props.students.some(s => s.mark_id !== null)
})

const calculateSeason1 = (index) => {
  const mark = marksData.value[index]
  const rozhana = parseFloat(mark.rozhana_s1) || 0
  const practically = parseFloat(mark.practically_s1) || 0
  const theory = parseFloat(mark.theory_s1) || 0
  const chalaky = parseFloat(mark.chalaky_s1) || 0
  let total = rozhana + practically + theory + chalaky

  if (total > 20) {
    if (activeColumn.value === 'rozhana_s1') {
      const maxAllowed = 20 - (practically + theory + chalaky)
      mark.rozhana_s1 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ ڕۆژانە نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2500,
      })
    } else if (activeColumn.value === 'practically_s1' && hasPractical.value) {
      const maxAllowed = 20 - (rozhana + theory + chalaky)
      mark.practically_s1 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ پراکتیکی نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2500,
      })
    } else if (activeColumn.value === 'theory_s1') {
      const maxAllowed = 20 - (rozhana + practically + chalaky)
      mark.theory_s1 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ تیۆری نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2500,
      })
    } else if (activeColumn.value === 'chalaky_s1') {
      const maxAllowed = 20 - (rozhana + practically + theory)
      mark.chalaky_s1 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ چالاکی نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2500,
      })
    }
    const newRozhana = parseFloat(mark.rozhana_s1) || 0
    const newPractically = parseFloat(mark.practically_s1) || 0
    const newTheory = parseFloat(mark.theory_s1) || 0
    const newChalaky = parseFloat(mark.chalaky_s1) || 0
    mark.season1 = Math.ceil(newRozhana + newPractically + newTheory + newChalaky);
  } else {
    mark.season1 = Math.ceil(total);
  }
  calculateTotal(index)
}

const calculateSeason2 = (index) => {
  const mark = marksData.value[index]
  const rozhana = parseFloat(mark.rozhana_s2) || 0
  const practically = parseFloat(mark.practically_s2) || 0
  const theory = parseFloat(mark.theory_s2) || 0
  const chalaky = parseFloat(mark.chalaky_s2) || 0
  let total = rozhana + practically + theory + chalaky

  if (total > 20) {
    if (activeColumn.value === 'rozhana_s2') {
      const maxAllowed = 20 - (practically + theory + chalaky)
      mark.rozhana_s2 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ ڕۆژانە نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2500,
      })
    } else if (activeColumn.value === 'practically_s2' && hasPractical.value) {
      const maxAllowed = 20 - (rozhana + theory + chalaky)
      mark.practically_s2 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ پراکتیکی نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2500,
      })
    } else if (activeColumn.value === 'theory_s2') {
      const maxAllowed = 20 - (rozhana + practically + chalaky)
      mark.theory_s2 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ تیۆری نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2500,
      })
    } else if (activeColumn.value === 'chalaky_s2') {
      const maxAllowed = 20 - (rozhana + practically + theory)
      mark.chalaky_s2 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ چالاکی نابێت لە ${maxAllowed.toFixed(1)} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2500,
      })
    }
    const newRozhana = parseFloat(mark.rozhana_s2) || 0
    const newPractically = parseFloat(mark.practically_s2) || 0
    const newTheory = parseFloat(mark.theory_s2) || 0
    const newChalaky = parseFloat(mark.chalaky_s2) || 0
    mark.season2 = Math.ceil(newRozhana + newPractically + newTheory + newChalaky)
  } else {
    mark.season2 = Math.ceil(total)
  }
  calculateTotal(index)
}

const calculateTotal = (index) => {
  const mark = marksData.value[index]
  const s1 = parseFloat(mark.season1) || 0
  const s2 = parseFloat(mark.season2) || 0
  mark.total_season = Math.ceil(s1 + s2)
  calculateAll(index)
}

const calculateAll = (index) => {
  const mark = marksData.value[index]

  const nSarySal = parseFloat(mark.n_sary_sal) || 0
  const totalSeason = parseFloat(mark.total_season) || 0
  mark.n_kotay_sal = Math.ceil(nSarySal + totalSeason)

  const nKotaySal = parseFloat(mark.n_kotay_sal) || 0
  const n_bryar_sarysal = parseFloat(mark.n_bryar_sarysal) || 0

  mark.sum_kotay_sal = Math.min(100, Math.ceil(nKotaySal + n_bryar_sarysal))

  const subUnit = parseFloat(mark.sub_unit) || 0
  mark.cal_units = Math.ceil(subUnit * mark.sum_kotay_sal)

  const nmray_xwly_2 = parseFloat(mark.nmray_xwly_2) || 0
  const n_bryar_xwly_2 = parseFloat(mark.n_bryar_xwly_2) || 0

  mark.sum_xwly_2 = Math.min(100, Math.ceil(nmray_xwly_2 + n_bryar_xwly_2))

  mark.cal_units_xwly_2 = Math.ceil(subUnit * (mark.sum_xwly_2 + mark.total_season))

  let finalMark = mark.sum_kotay_sal

  if (finalMark < 50 && mark.sum_xwly_2 > 0) {
    finalMark = mark.sum_xwly_2 + totalSeason
  }

  mark.final_mark = Math.min(100, Math.ceil(finalMark))
}

const onTheorySarySalChange = (index) => {
  recalcNSarySal(index)
}

const onPracticallySarySalChange = (index) => {
  recalcNSarySal(index)
}

const recalcNSarySal = (index) => {
  const mark = marksData.value[index]
  const theory = parseFloat(mark.theory_sary_sal) || 0
  const practical = hasPractical.value ? (parseFloat(mark.practically_sary_sal) || 0) : 0
  let total = theory + practical

  if (total > 60) {
    if (activeColumn.value === 'theory_sary_sal') {
      const maxAllowed = 60 - practical
      mark.theory_sary_sal = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ تیۆری نابێت لە ${maxAllowed} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2000,
      })
    } else if (activeColumn.value === 'practically_sary_sal') {
      const maxAllowed = 60 - theory
      mark.practically_sary_sal = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ پراکتیکی نابێت لە ${maxAllowed} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2000,
      })
    }
    const newTheory = parseFloat(mark.theory_sary_sal) || 0
    const newPractical = hasPractical.value ? (parseFloat(mark.practically_sary_sal) || 0) : 0
    mark.n_sary_sal = formatMarkValue(newTheory + newPractical)
  } else {
    mark.n_sary_sal = formatMarkValue(total)
  }
  calculateAll(index)
}

const onN_bryar_sarn_bryar_sarysalChange = (index) => {
  const mark = marksData.value[index]
  let value = parseFloat(mark.n_bryar_sarysal) || 0

  if (value > 10) {
    mark.n_bryar_sarysal = formatMarkValue(10)
    toast.warning('⚠️ نمرەی بڕیاری کۆتایی ساڵ نابێت لە ١٠ زیاتر بێت', {
      position: 'top-center',
      autoClose: 2000,
    })
  }
  calculateAll(index)
}

const onTheoryXwly2Change = (index) => {
  recalcNmrayXwly2(index)
}

const onPracticallyXwly2Change = (index) => {
  recalcNmrayXwly2(index)
}

const recalcNmrayXwly2 = (index) => {
  const mark = marksData.value[index]
  const theory = parseFloat(mark.theory_xwly_2) || 0
  const practical = hasPractical.value ? (parseFloat(mark.practically_xwly_2) || 0) : 0
  let total = theory + practical

  if (total > 60) {
    if (activeColumn.value === 'theory_xwly_2') {
      const maxAllowed = 60 - practical
      mark.theory_xwly_2 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ تیۆری نابێت لە ${maxAllowed} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2000,
      })
    } else if (activeColumn.value === 'practically_xwly_2') {
      const maxAllowed = 60 - theory
      mark.practically_xwly_2 = formatMarkValue(Math.max(0, maxAllowed))
      toast.warning(`⚠️ پراکتیکی نابێت لە ${maxAllowed} زیاتر بێت`, {
        position: 'top-center',
        autoClose: 2000,
      })
    }
    const newTheory = parseFloat(mark.theory_xwly_2) || 0
    const newPractical = hasPractical.value ? (parseFloat(mark.practically_xwly_2) || 0) : 0
    mark.nmray_xwly_2 = formatMarkValue(newTheory + newPractical)
  } else {
    mark.nmray_xwly_2 = formatMarkValue(total)
  }
  calculateAll(index)
}

const onNXwly2Change = (index) => {
    const mark = marksData.value[index]
  let value = parseFloat(mark.n_bryar_xwly_2) || 0

  if (value > 10) {
    mark.n_bryar_xwly_2 = formatMarkValue(10)
    toast.warning('⚠️ نمرەی بڕیاری خولی ٢ نابێت لە ١٠ زیاتر بێت', {
      position: 'top-center',
      autoClose: 2000,
    })
  }
  calculateAll(index)
}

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
            {{ hasExistingMarks ? 'دەستکاری' : 'تۆمار' }} - {{ subject.name }}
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

      <!-- Filter + Section Visibility Controls -->
      <div class="flex justify-between items-center mb-2 bg-white p-2 rounded shadow mx-2">
        <div class="flex items-center gap-4 flex-wrap text-md mb-2">
          <label class="font-semibold">گرووپ:</label>
          <select v-model="selectedGroup" class="border rounded px-2 py-1 text-md">
            <option value="">هەموو گرووپەکان</option>
            <option value="A">گرووپی A</option>
            <option value="B">گرووپی B</option>
            <option value="C">گرووپی C</option>
            <option value="D">گرووپی D</option>
          </select>
          <label class="font-semibold mr-4">گەڕان:</label>
          <input v-model="searchQuery" type="text" @click="$event.target.select()" @focus="$event.target.select()" placeholder="ناوی خوێندکار..." class="border-2 border-gray-700 rounded px-2 py-1 text-md w-60">
          <button
            type="button"
            @click="toggleNameSort"
            class="border rounded px-3 py-1 text-sm font-semibold transition flex items-center gap-1"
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
          <span class="text-md text-gray-600">({{ filteredStudents.length }})</span>
          <span v-if="activeColumn" class="text-xs bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full font-semibold">
            🔓 {{ getColumnName(activeColumn) }}
          </span>
        </div>

        <!-- Section Visibility Checkboxes -->
        <div class="flex flex-wrap gap-4 ">
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" v-model="visibleSections.section1" class="w-6 h-6">
            <span class="text-sm font-semibold">وەرزی یەکەم</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" v-model="visibleSections.section2" class="w-6 h-6">
            <span class="text-sm font-semibold">وەرزی دووەم</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" v-model="visibleSections.section3" class="w-6 h-6">
            <span class="text-sm font-semibold">خولی یەکەم</span>
          </label>
          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" v-model="visibleSections.section4" class="w-6 h-6">
            <span class="text-sm font-semibold">خولی دووەم</span>
          </label>
        </div>
      </div>

      <!-- Table Container -->
      <form @submit.prevent="submit" class="bg-white rounded shadow">
        <div class="overflow-x-auto max-h-[calc(100vh-265px)]">
          <table class="w-full border-collapse" dir="rtl" style="font-size: 14px;">
            <thead class="bg-gray-800 text-white">
              <tr>
                <th class="border p-2 sticky-col-1" rowspan="2" style="width: 8px;">#</th>
                <th class="border p-2 sticky-col-2" rowspan="2" style="min-width: 150px; width: 150px;">👤 ناو</th>

                <!-- Section 1: Season 1 -->
                <th v-if="visibleSections.section1" class="border p-2 bg-green-900" :colspan="hasPractical ? 5 : 4">وەرزی یەکەم</th>

                <!-- Section 2: Season 2 -->
                <th v-if="visibleSections.section2" class="border p-2 bg-orange-900" :colspan="hasPractical ? 5 : 4">وەرزی دووەم</th>

                <th v-if="visibleSections.section1 || visibleSections.section2" class="border p-2 bg-gray-900" rowspan="2" style="min-width: 35px;">40</th>

                <!-- Section 3: Year marks -->
                <template v-if="visibleSections.section3">
                  <th @click="setActiveColumn('theory_sary_sal')"
                    class="border p-2 bg-blue-800 cursor-pointer hover:bg-blue-900" rowspan="2"
                    style="min-width: 40px;" :class="{ 'ring-2 ring-yellow-400': activeColumn === 'theory_sary_sal' }">
                    {{ activeColumn === 'theory_sary_sal' ? '🔓' : '🔒' }} تیۆری خ ١ 
                  </th>
                  <th v-if="hasPractical" @click="setActiveColumn('practically_sary_sal')"
                    class="border p-2 bg-blue-800 cursor-pointer hover:bg-blue-900" rowspan="2"
                    style="min-width: 40px;" :class="{ 'ring-2 ring-yellow-400': activeColumn === 'practically_sary_sal' }">
                    {{ activeColumn === 'practically_sary_sal' ? '🔓' : '🔒' }} پڕاکتیکی خ ١
                  </th>
                  <th class="border p-2 bg-blue-800" rowspan="2" style="min-width: 40px;">سەری ساڵ</th>
                  <th class="border p-2 bg-blue-800" rowspan="2" style="min-width: 40px;">کۆتایی ساڵ</th>
                  <th @click="setActiveColumn('n_bryar_sarysal')"
                    class="border p-2 bg-blue-800 cursor-pointer hover:bg-blue-900" rowspan="2" style="min-width: 40px;"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'n_bryar_sarysal' }">
                    {{ activeColumn === 'n_bryar_sarysal' ? '🔓' : '🔒' }} بڕیار
                  </th>
                  <th class="border p-2 bg-blue-800" rowspan="2" style="min-width: 40px;">کۆی خولی ١</th>
                </template>

                <!-- Section 4: Retry marks -->
                <th v-if="visibleSections.section4" class="border p-2 bg-gray-800" :colspan="hasPractical ? 5 : 4">خوولی دووەم 🔄</th>

                <th class="border p-2 bg-lime-700" rowspan="2" style="min-width: 45px;">نمرەی کۆتای</th>
              </tr>
              <tr>
                <!-- Section 1 columns -->
                <template v-if="visibleSections.section1">
                  <th @click="setActiveColumn('rozhana_s1')"
                    class="border p-2 bg-green-900 cursor-pointer hover:bg-green-950"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'rozhana_s1' }" style="min-width: 40px;">
                    {{ activeColumn === 'rozhana_s1' ? '🔓' : '🔒' }} ڕۆژانە
                  </th>
                  <th v-if="hasPractical" @click="setActiveColumn('practically_s1')"
                    class="border p-2 bg-green-900 cursor-pointer hover:bg-green-950"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'practically_s1' }" style="min-width: 40px;">
                    {{ activeColumn === 'practically_s1' ? '🔓' : '🔒' }} پڕاکتیکی
                  </th>
                  <th @click="setActiveColumn('theory_s1')"
                    class="border p-2 bg-green-900 cursor-pointer hover:bg-green-950"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'theory_s1' }" style="min-width: 40px;">
                    {{ activeColumn === 'theory_s1' ? '🔓' : '🔒' }} تیۆری
                  </th>
                  <th @click="setActiveColumn('chalaky_s1')"
                    class="border p-2 bg-green-900 cursor-pointer hover:bg-green-950"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'chalaky_s1' }" style="min-width: 40px;">
                    {{ activeColumn === 'chalaky_s1' ? '🔓' : '🔒' }} چ
                  </th>
                  <th class="border p-2 bg-green-900" style="min-width: 35px;">20</th>
                </template>

                <!-- Section 2 columns -->
                <template v-if="visibleSections.section2">
                  <th @click="setActiveColumn('rozhana_s2')"
                    class="border p-2 bg-orange-900 cursor-pointer hover:bg-orange-950"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'rozhana_s2' }" style="min-width: 40px;">
                    {{ activeColumn === 'rozhana_s2' ? '🔓' : '🔒' }} ڕۆژانە
                  </th>
                  <th v-if="hasPractical" @click="setActiveColumn('practically_s2')"
                    class="border p-2 bg-orange-900 cursor-pointer hover:bg-orange-950"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'practically_s2' }" style="min-width: 40px;">
                    {{ activeColumn === 'practically_s2' ? '🔓' : '🔒' }} پڕاکتیکی
                  </th>
                  <th @click="setActiveColumn('theory_s2')"
                    class="border p-2 bg-orange-900 cursor-pointer hover:bg-orange-950"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'theory_s2' }" style="min-width: 40px;">
                    {{ activeColumn === 'theory_s2' ? '🔓' : '🔒' }} تیۆری
                  </th>
                  <th @click="setActiveColumn('chalaky_s2')"
                    class="border p-2 bg-orange-900 cursor-pointer hover:bg-orange-950"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'chalaky_s2' }" style="min-width: 40px;">
                    {{ activeColumn === 'chalaky_s2' ? '🔓' : '🔒' }} چ
                  </th>
                  <th class="border p-2 bg-orange-900" style="min-width: 35px;">20</th>
                </template>

                                <!-- Section 4 columns -->
                <template v-if="visibleSections.section4">
                  <th @click="setActiveColumn('theory_xwly_2')"
                    class="border p-2 bg-gray-800 cursor-pointer hover:bg-gray-700"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'theory_xwly_2' }"
                    style="min-width: 40px;">
                    {{ activeColumn === 'theory_xwly_2' ? '🔓' : '🔒' }}   تیۆری خ٢
                  </th>
                  <th v-if="hasPractical" @click="setActiveColumn('practically_xwly_2')"
                    class="border p-2 bg-gray-800 cursor-pointer hover:bg-gray-700"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'practically_xwly_2' }"
                    style="min-width: 40px;">
                    {{ activeColumn === 'practically_xwly_2' ? '🔓' : '🔒' }} پڕاکتیکی خ٢
                  </th>
                  <th class="border p-2 bg-gray-800" style="min-width: 40px;">60</th>
                  <th @click="setActiveColumn('n_bryar_xwly_2')"
                    class="border p-2 bg-gray-800 cursor-pointer hover:bg-gray-700"
                    :class="{ 'ring-2 ring-yellow-400': activeColumn === 'n_bryar_xwly_2' }" style="min-width: 40px;">
                    {{ activeColumn === 'n_bryar_xwly_2' ? '🔓' : '🔒' }} بڕیار٢
                  </th>
                  <th class="border p-2 bg-gray-800" style="min-width: 40px;">کۆی خولی ٢</th>
                </template>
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

                    <!-- Season 1 inputs -->
                    <template v-if="visibleSections.section1">
                      <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'rozhana_s1' }">
                        <input v-model="marksData[index].rozhana_s1" type="number" step="0.1" min="0" max="20"
                          @input="calculateSeason1(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'rozhana_s1')" :data-row="studentIndex"
                          data-col="rozhana_s1" :readonly="activeColumn !== 'rozhana_s1'"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'rozhana_s1' }">
                      </td>

                      <td v-if="hasPractical" class="border px-1"
                        :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'practically_s1' }">
                        <input v-model="marksData[index].practically_s1" type="number" step="0.1" min="0" max="20"
                          @input="calculateSeason1(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'practically_s1')" :data-row="studentIndex"
                          data-col="practically_s1" :readonly="activeColumn !== 'practically_s1'"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'practically_s1' }">
                      </td>

                      <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'theory_s1' }">
                        <input v-model="marksData[index].theory_s1" type="number" step="0.1" min="0" max="20"
                          @input="calculateSeason1(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'theory_s1')" :data-row="studentIndex"
                          data-col="theory_s1" :readonly="activeColumn !== 'theory_s1'"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'theory_s1' }">
                      </td>

                      <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'chalaky_s1' }">
                        <input v-model="marksData[index].chalaky_s1" type="number" step="1" min="0" max="20"
                          @input="calculateSeason1(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'chalaky_s1')" :data-row="studentIndex"
                          data-col="chalaky_s1" :readonly="activeColumn !== 'chalaky_s1'"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'chalaky_s1' }">
                      </td>

                      <td class="border p-2 bg-green-50 text-center font-bold"
                        :class="marksData[index].season1 > 20 ? 'text-red-600' : 'text-green-700'">
                        {{ marksData[index].season1 }}
                      </td>
                    </template>

                    <!-- Season 2 inputs -->
                    <template v-if="visibleSections.section2">
                      <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'rozhana_s2' }">
                        <input v-model="marksData[index].rozhana_s2" type="number" step="0.1" min="0" max="20"
                          @input="calculateSeason2(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'rozhana_s2')" :data-row="studentIndex"
                          data-col="rozhana_s2" :readonly="activeColumn !== 'rozhana_s2'"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'rozhana_s2' }">
                      </td>

                      <td v-if="hasPractical" class="border px-1"
                        :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'practically_s2' }">
                        <input v-model="marksData[index].practically_s2" type="number" step="0.1" min="0" max="20"
                          @input="calculateSeason2(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'practically_s2')" :data-row="studentIndex"
                          data-col="practically_s2" :readonly="activeColumn !== 'practically_s2'"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'practically_s2' }">
                      </td>

                      <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'theory_s2' }">
                        <input v-model="marksData[index].theory_s2" type="number" step="0.1" min="0" max="20"
                          @input="calculateSeason2(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'theory_s2')" :data-row="studentIndex"
                          data-col="theory_s2" :readonly="activeColumn !== 'theory_s2'"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'theory_s2' }">
                      </td>

                      <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'chalaky_s2' }">
                        <input v-model="marksData[index].chalaky_s2" type="number" step="1" min="0" max="20"
                          @input="calculateSeason2(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'chalaky_s2')" :data-row="studentIndex"
                          data-col="chalaky_s2" :readonly="activeColumn !== 'chalaky_s2'"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'chalaky_s2' }">
                      </td>

                      <td class="border p-2 bg-orange-50 text-center font-bold"
                        :class="marksData[index].season2 > 20 ? 'text-red-600' : 'text-orange-700'">
                        {{ marksData[index].season2 }}
                      </td>
                    </template>

                    <td v-if="visibleSections.section1 || visibleSections.section2"
                      class="border p-2 bg-blue-50 text-center font-bold text-blue-700">
                      {{ marksData[index].total_season }}
                    </td>

                                        <!-- Section 3 inputs -->
                    <template v-if="visibleSections.section3">
                      <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'theory_sary_sal' }">
                        <input v-model="marksData[index].theory_sary_sal" type="number" min="0" step="1" max="60"
                          @input="onTheorySarySalChange(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'theory_sary_sal')" :data-row="studentIndex"
                          data-col="theory_sary_sal" :readonly="activeColumn !== 'theory_sary_sal'"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'theory_sary_sal' }">
                      </td>

                      <td v-if="hasPractical" class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'practically_sary_sal' }">
                        <input v-model="marksData[index].practically_sary_sal" type="number" min="0" step="1" max="60"
                          @input="onPracticallySarySalChange(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'practically_sary_sal')" :data-row="studentIndex"
                          data-col="practically_sary_sal" :readonly="activeColumn !== 'practically_sary_sal'"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'practically_sary_sal' }">
                      </td>

                      <td class="border p-2 bg-indigo-50 text-center font-bold text-indigo-700">
                        {{ marksData[index].n_sary_sal }}
                      </td>

                      <td class="border p-2 bg-purple-50 text-center font-bold text-purple-700">
                        {{ marksData[index].n_kotay_sal }}
                      </td>

                      <td class="border px-1"
                        :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'n_bryar_sarysal' }">
                        <input v-model="marksData[index].n_bryar_sarysal" type="number" min="0" step="1" max="10"
                          @input="onN_bryar_sarn_bryar_sarysalChange(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'n_bryar_sarysal')" :data-row="studentIndex"
                          data-col="n_bryar_sarysal" :readonly="activeColumn !== 'n_bryar_sarysal'"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'n_bryar_sarysal' }">
                      </td>

                      <td class="border p-2 bg-violet-50 text-center font-bold text-violet-700">
                        {{ marksData[index].sum_kotay_sal }}
                      </td>
                    </template>

                                        <!-- Section 4 inputs -->
                    <template v-if="visibleSections.section4">
                      <td class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'theory_xwly_2' }">
                        <input v-model="marksData[index].theory_xwly_2" type="number" min="0" step="1" max="60"
                          @input="onTheoryXwly2Change(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'theory_xwly_2')" :data-row="studentIndex"
                          data-col="theory_xwly_2" :readonly="activeColumn !== 'theory_xwly_2' || marksData[index].sum_kotay_sal >= 50"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'theory_xwly_2' }">
                      </td>

                      <td v-if="hasPractical" class="border px-1" :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'practically_xwly_2' }">
                        <input v-model="marksData[index].practically_xwly_2" type="number" min="0" step="1" max="60"
                          @input="onPracticallyXwly2Change(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'practically_xwly_2')" :data-row="studentIndex"
                          data-col="practically_xwly_2" :readonly="activeColumn !== 'practically_xwly_2' || marksData[index].sum_kotay_sal >= 50"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'practically_xwly_2' }">
                      </td>

                      <td class="border p-2 bg-amber-50 text-center font-bold text-amber-700">
                        {{ marksData[index].nmray_xwly_2 }}
                      </td>

                      <td class="border px-1"
                        :class="{ 'bg-yellow-100 border-2 border-gray-800': activeColumn === 'n_bryar_xwly_2' }">
                        <input v-model="marksData[index].n_bryar_xwly_2" type="number" min="0" step="1" max="10"
                          @input="onNXwly2Change(index)" @wheel="preventScrollChange"
                          @focus="selectCellValue" @click="selectCellValue"
                          @keydown="handleKeyDown($event, studentIndex, 'n_bryar_xwly_2')" :data-row="studentIndex"
                          data-col="n_bryar_xwly_2" :readonly="activeColumn !== 'n_bryar_xwly_2' || marksData[index].sum_kotay_sal >= 50"
                          class="w-full px-1 py-1 text-center border-0"
                          :class="{ 'bg-gray-100': activeColumn !== 'n_bryar_xwly_2' }">
                      </td>

                      <td class="border p-2 bg-rose-50 text-center font-bold text-rose-700">
                        {{ marksData[index].sum_xwly_2 }}
                      </td>
                    </template>

                    <td class="border p-2 text-center font-bold"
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
