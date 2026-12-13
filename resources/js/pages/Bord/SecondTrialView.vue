<script setup>
import { ref, computed, onMounted } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'
import axios from 'axios'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const props = defineProps({
  educationYear: String,
  classId: [String, Number],
  className: String,
  subjects: Array,
  students: Array,
  classes: Array,
  educationYears: Array,
  classNumeric: Number,
})

const page = usePage()
const selectedYear = ref(props.educationYear)
const selectedClass = ref(props.classId)
const selectedGroup = ref('all')
const editingNote = ref(null)
const editingValue = ref('')
const isUpdating = ref(false)

onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

const changeFilters = () => {
  router.get(route('bord.second.trial'), {
    education_year: selectedYear.value,
    class_id: selectedClass.value,
  })
}

const filteredStudents = computed(() => {
  if (selectedGroup.value === 'all') return props.students
  return props.students.filter(student => student.group === selectedGroup.value)
})

const availableGroups = computed(() => {
  const groups = [...new Set(props.students.map(s => s.group).filter(g => g))]
  return groups.sort()
})

const goToMarkEdit = (subjectId, studentId) => {
  const url = route('admin.marks.create', {
    subject: subjectId,
    education_year: props.educationYear,
    class_id: props.classId,
    student: studentId,
  })
  window.open(url, '_blank')
}

const getFailingSubjects = (student) => {
  const failing = [];
  const allMarksZero = props.subjects.every(subject => {
    const mark = student.marks[subject.id]
    if (mark) {
      return parseFloat(mark.final_mark || 0) === 0
    }
    return true
  })
  
  if (allMarksZero) {
    return props.subjects.map(s => s.name);
  }

  props.subjects.forEach(subject => {
    const mark = student.marks[subject.id]
    if (mark) {
      const finalMark = parseFloat(mark.final_mark || 0)
      if (finalMark > 0 && finalMark < 50) {
        failing.push(subject.name)
      }
    }
  })
  return failing;
}

const hasFailingMark = (student) => {
  const failing = getFailingSubjects(student);
  return failing.length > 1 || failing.length === props.subjects.length;
}

const calculateSumUnitMark = (student) => {
  let sum = 0
  props.subjects.forEach(subject => {
    const mark = student.marks[subject.id]
    if (mark) {
      const nKotaySal = parseFloat(mark.final_mark || 0)
      const subUnit = parseFloat(mark.sub_unit || 0)
      sum += (nKotaySal * subUnit)
    }
  })
  return sum.toFixed(2)
}

const calculateTotalUnits = (student) => {
  let total = 0
  props.subjects.forEach(subject => {
    const mark = student.marks[subject.id]
    if (mark) total += parseFloat(mark.sub_unit || 0)
  })
  return total
}

const calculateAverage = (student) => {
  const sum = parseFloat(calculateSumUnitMark(student))
  const totalUnits = calculateTotalUnits(student)
  return totalUnits === 0 ? '0.00' : (sum / totalUnits).toFixed(2)
}

const calculatePercentage = (student) => {
  const average = parseFloat(calculateAverage(student))
  const classNumeric = parseFloat(props.classNumeric || 100)
  return (average * (classNumeric / 100)).toFixed(2)
}

const getBryarSubjects = (student) => {
  const bryar = [];
  props.subjects.forEach(subject => {
    const mark = student.marks[subject.id]
    if (mark) {
      const n_bryar = parseFloat(mark.n_bryar_xwly_2 || 0)
      if (n_bryar > 0) {
        bryar.push(`${subject.name}(${n_bryar})`)
      }
    }
  })
  return bryar;
}

const getStudentNote = (student) => {
  const failing = getFailingSubjects(student);
  if (failing.length === 1) {
    let note = `دەرچووە بە پەڕینەوە لە بابەتی (${failing[0]})`;
    const bryar = getBryarSubjects(student);
    if (bryar.length > 0) {
      note += ` | دوای وەرگرتنی نمرەی بڕیار لە ${bryar.join('، ')}`;
    }
    return note;
  }
  return student.bord?.note_bord_xwly_2 || '';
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

const startEditNote = (student) => {
  editingNote.value = student.id
  editingValue.value = getStudentNote(student)
}

const saveNote = async (student) => {
  try {
    const response = await axios.post(route('bord.update.note'), {
      student_id: student.id,
      education_year: props.educationYear,
      class_id: props.classId,
      note: editingValue.value,
      trial: 'second',
    })
    if (response.data.success) {
      student.bord = {
        ...student.bord,
        note_bord_xwly_2: editingValue.value,
        sum_unit_final_mark: response.data.data.sum_unit_final_mark,
        unit_100: response.data.data.unit_100,
        result: response.data.data.result,
      }
      toast.success('تێبینی نوێکرایەوە')
    }
    editingNote.value = null
  } catch {
    toast.error('هەڵە ڕوویدا')
  }
}

const cancelEdit = () => {
  editingNote.value = null
  editingValue.value = ''
}
</script>

<template>
  <Layout>
    <div class="" dir="rtl">
      <!-- Header -->
      <div class="bg-gray-200 rounded-lg shadow-lg p-3 sm:p-4 md:p-6 mb-3 sm:mb-4">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-3 sm:mb-4">
          <div class="flex-1">
            <h1 class="text-base md:text-2xl font-bold text-black mb-1 sm:mb-2">
              📊 بۆردی خوولی دووەمی
            </h1>
            <p class="text-gray-700 text-xs sm:text-sm md:text-base">
              {{ className }} | {{ educationYear }} | ڕێژەی سەدی قۆناغ: {{ classNumeric }}%
            </p>
          </div>
          <div class="flex gap-2 w-full sm:w-auto">
            <a :href="route('bord.second.trial.print', {
              education_year: selectedYear,
              class_id: selectedClass,
              group: selectedGroup
            })" target="_blank"
              class="flex-1 sm:flex-initial bg-green-600 hover:bg-green-700 text-white px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg font-semibold transition text-xs sm:text-sm text-center">
              🖨️ چاپکردن
            </a>
            <Link :href="route('bord.index')"
              class="flex-1 sm:flex-initial bg-gray-600 hover:bg-gray-700 text-white px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg font-semibold transition text-xs sm:text-sm text-center">
            ↩️
            </Link>
          </div>
        </div>

        <!-- Filters -->
        <div class="grid grid-cols-1 sm:grid-cols-3 md:max-w-4xl gap-2 sm:gap-3">
          <div>
            <label class="block text-sm md:text-base font-semibold mb-1 text-black">ساڵی خوێندن</label>
            <select v-model="selectedYear" @change="changeFilters"
              class="w-full border-2 border-gray-900 rounded-lg px-2 sm:px-3 py-1.5 sm:py-2 text-sm md:text-base text-black focus:outline-none">
              <option v-for="year in educationYears" :key="year" :value="year">
                {{ year }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm md:text-base font-semibold mb-1 text-black">قۆناغ</label>
            <select v-model="selectedClass" @change="changeFilters"
              class="w-full border-2 border-gray-900 rounded-lg px-2 sm:px-3 py-1.5 sm:py-2 text-sm md:text-base text-black focus:outline-none">
              <option v-for="cls in classes" :key="cls.id" :value="cls.id">
                {{ cls.class_name }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-sm md:text-base font-semibold mb-1 text-black">گرووپ</label>
            <select v-model="selectedGroup"
              class="w-full border-2 border-gray-900 rounded-lg px-2 sm:px-3 py-1.5 sm:py-2 text-sm md:text-base text-black focus:outline-none">
              <option value="all">هەموو گرووپەکان</option>
              <option v-for="group in availableGroups" :key="group" :value="group">
                {{ group }}
              </option>
            </select>
          </div>
        </div>
      </div>
      <!-- Table -->
      <div class="bg-white rounded-lg shadow-lg overflow-hidden border border-gray-300">
        <div class="overflow-x-auto">
          <table class="w-full border-collapse">
            <thead class="bg-gray-800 text-white">
              <tr>
                <th
                  class="border border-gray-600 px-1 sm:px-2 py-1.5 sm:py-2 sticky left-0 bg-gray-800 z-20 text-[10px] sm:text-xs md:text-sm"
                  rowspan="2">
                  #
                </th>
                <th
                  class="border border-gray-600 px-1 sm:px-2 py-1.5 sm:py-2 sticky left-0 bg-gray-800 z-20 min-w-[100px] sm:min-w-[150px] text-[10px] sm:text-xs md:text-sm"
                  rowspan="2">
                  ناوی خوێندکار
                </th>
                <th v-for="subject in subjects" :key="subject.id"
                  class="border border-gray-600 px-1 py-2 text-center min-w-[35px] sm:min-w-[45px] md:min-w-[50px]">
                  <div class="vertical-text text-[9px] sm:text-[10px] md:text-xs" dir="ltr">
                    {{ subject.name }}
                  </div>
                </th>
                <th
                  class="border border-gray-600 px-1 sm:px-2 py-1.5 sm:py-2 bg-blue-700 min-w-[55px] sm:min-w-[65px] text-[10px] sm:text-xs md:text-sm"
                  rowspan="2">
                  <div class="vertical-text">کۆی گشتیی یەکەکان</div>
                </th>
                <th
                  class="border border-gray-600 px-1 sm:px-2 py-1.5 sm:py-2 bg-orange-700 min-w-[45px] sm:min-w-[55px] text-[10px] sm:text-xs md:text-sm"
                  rowspan="2">
                  <div class="vertical-text">تێکڕا</div>
                </th>
                <th
                  class="border border-gray-600 px-1 sm:px-2 py-1.5 sm:py-2 bg-cyan-700 min-w-[50px] sm:min-w-[60px] text-[10px] sm:text-xs md:text-sm"
                  rowspan="2">
                  <div class="vertical-text">ڕێژەی سەدی</div>
                </th>
                <th
                  class="border border-gray-600 px-1 sm:px-2 py-1.5 sm:py-2 bg-gray-700 min-w-[90px] text-[10px] sm:text-xs md:text-sm"
                  rowspan="2">
                  تێبینی
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(student, index) in filteredStudents" :key="student.id"
                :class="index % 2 === 0 ? 'bg-gray-50' : 'bg-white'" class="hover:bg-blue-50 transition-colors">
                <td
                  class="border border-gray-300 px-1 sm:px-2 py-1.5 sm:py-2 text-center font-bold sticky left-0 z-10 text-[8px] sm:text-xs md:text-sm"
                  :class="index % 2 === 0 ? 'bg-gray-50' : 'bg-white'">
                  {{ index + 1 }}
                </td>
                <td
                  class="border border-gray-300 px-1 sm:px-2 py-1.5 sm:py-2 font-semibold sticky left-0 z-10 text-[10px] sm:text-xs md:text-sm"
                  :class="index % 2 === 0 ? 'bg-gray-50' : 'bg-white'">
                  <div class="truncate">{{ student.name }} ({{ student.group }})</div>
                </td>
                <template v-for="subject in subjects" :key="'mark-' + subject.id">
                  <td @dblclick="goToMarkEdit(subject.id, student.id)"
                    class="border border-gray-300 px-1 py-1.5 sm:py-2 text-center font-semibold text-[10px] sm:text-xs md:text-sm cursor-pointer hover:ring-3 hover:ring-blue-800 transition"
                    :class="{
                      'bg-green-100 text-green-700':
                        (
                          student.marks[subject.id]?.final_mark -
                          student.marks[subject.id]?.n_bryar_xwly_2) >=
                        50,
                      'bg-red-100 text-red-700':
                        (student.marks[subject.id]?.final_mark -
                          student.marks[subject.id]?.n_bryar_xwly_2) >
                        0 &&
                        (student.marks[subject.id]?.final_mark -
                          student.marks[subject.id]?.n_bryar_xwly_2) <
                        50,
                    }" :title="`دوو جار کلیک بکە بۆ کردنەوە لە تابی نوێ: ${subject.name}`">
                    {{
                      parseFloat(student.marks[subject.id]?.final_mark || 0) -
                      parseFloat(student.marks[subject.id]?.n_bryar_xwly_2 || 0)
                    }}
                  </td>
                </template>
                <!-- Conditionally show/hide calculated columns based on failing marks -->
                <template v-if="!hasFailingMark(student)">
                  <td
                    class="border border-gray-300 px-1 py-1.5 sm:py-2 text-center font-bold bg-blue-50 text-blue-700 text-[10px] sm:text-xs md:text-sm">
                    {{ calculateSumUnitMark(student) }}
                  </td>

                  <td
                    class="border border-gray-300 px-1 py-1.5 sm:py-2 text-center font-bold bg-orange-50 text-orange-700 text-[10px] sm:text-xs md:text-sm">
                    {{ calculateAverage(student) }}
                  </td>

                  <td
                    class="border border-gray-300 px-1 py-1.5 sm:py-2 text-center font-bold bg-cyan-50 text-cyan-700 text-[10px] sm:text-xs md:text-sm">
                    {{ calculatePercentage(student) }}
                  </td>
                </template>

                <!-- Show dashes if student has failing marks -->
                <template v-else>
                  <td
                    class="border border-gray-300 px-1 py-1.5 sm:py-2 text-center font-bold bg-gray-100 text-gray-400 text-[10px] sm:text-xs md:text-sm">
                    -
                  </td>

                  <td
                    class="border border-gray-300 px-1 py-1.5 sm:py-2 text-center font-bold bg-gray-100 text-gray-400 text-[10px] sm:text-xs md:text-sm">
                    -
                  </td>

                  <td
                    class="border border-gray-300 px-1 py-1.5 sm:py-2 text-center font-bold bg-gray-100 text-gray-400 text-[10px] sm:text-xs md:text-sm">
                    -
                  </td>
                </template>

                <td
                  class="border border-gray-300 px-1 py-1.5 sm:py-2 text-center text-[10px] sm:text-xs md:text-sm cursor-pointer"
                  :class="{
                    'bg-green-100 text-black font-semibold': getStudentNote(student) === 'دەرچووە',
                  }" @dblclick="startEditNote(student)">
                  <div v-if="editingNote === student.id" class="flex gap-1 items-center justify-center">
                    <input v-model="editingValue" @keyup.enter="saveNote(student)" @keyup.esc="cancelEdit"
                      class="w-full px-2 py-2 border border-gray-400 rounded text-black text-md" autofocus />
                    <button @click="saveNote(student)"
                      class="text-green-600 text-2xl px-2 rounded-lg bg-white hover:text-green-900">
                      ✓
                    </button>
                    <button @click="cancelEdit"
                      class="text-red-600 text-2xl px-2 rounded-lg bg-white hover:text-red-900">
                      ✕
                    </button>
                  </div>
                  <div v-else v-html="formatNoteHTML(getStudentNote(student))"></div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="bg-gray-100 text-center py-2 text-[10px] sm:text-xs text-gray-600 border-t">
          ← بۆ بینینی زیاتر بەرەو لا بسوڕێنەوە →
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
