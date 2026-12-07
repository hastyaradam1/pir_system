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

// Modal state
const showMarkModal = ref(false)
const editingMark = ref({
  studentId: null,
  studentName: '',
  subjectId: null,
  subjectName: '',
  oldMark: 0,
  newMark: 0,
  minMark: 0,
  maxMark: 0
})

onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

const changeFilters = () => {
  router.get(route('bord.second.trial.edit'), {
    education_year: selectedYear.value,
    class_id: selectedClass.value,
  })
}

const filteredStudents = computed(() => {
  if (selectedGroup.value === 'all') {
    return props.students
  }
  return props.students.filter(student => student.group === selectedGroup.value)
})

const availableGroups = computed(() => {
  const groups = [...new Set(props.students.map(s => s.group).filter(g => g))]
  return groups.sort()
})

const openMarkModal = (student, subject) => {
  const mark = student.marks[subject.id]
  const n_bryar_xwly_2 = parseFloat(mark?.n_bryar_xwly_2 || 0)
  const finalMark = parseFloat(mark?.final_mark || 0)

  const oldMark = finalMark - n_bryar_xwly_2;
  const calculatedMax = Math.min(oldMark + 5, 50)

  editingMark.value = {
    studentId: student.id,
    studentName: student.name,
    subjectId: subject.id,
    subjectName: subject.name,
    oldMark: oldMark,
    newMark: oldMark,
    minMark: oldMark,
    maxMark: calculatedMax
  }

  showMarkModal.value = true
}

// Close modal
const closeMarkModal = () => {
  showMarkModal.value = false
  editingMark.value = {
    studentId: null,
    studentName: '',
    subjectId: null,
    subjectName: '',
    oldMark: 0,
    newMark: 0,
    minMark: 0,
    maxMark: 0
  }
}

const saveMarkChange = async () => {
  const { newMark, oldMark, minMark, maxMark, studentId, subjectId } = editingMark.value

  if (newMark < minMark || newMark > maxMark) {
    toast.error(`نمرە دەبێت لە نێوان ${minMark} و ${maxMark} بێت`)
    return
  }

  if (newMark > 50) {
    toast.error('نمرە ناتوانێت لە ٥٠ زیاتر بێت')
    return
  }

  const difference = newMark - oldMark

  try {
    const response = await axios.post(route('bord.update.mark'), {
      student_id: studentId,
      subject_id: subjectId,
      education_year: props.educationYear,
      class_id: props.classId,
      n_bryar_xwly_2: difference,
      trial: 'second',
    })

    if (response.data.success) {
  const student = props.students.find(s => s.id === studentId)
  if (student) {
    // Replace the whole mark object with fresh data including updated final_mark
    student.marks[subjectId] = response.data.data.mark
  }

  toast.success('نمرە نوێکرایەوە')
  closeMarkModal()
}

  } catch (error) {
    toast.error('هەڵە ڕوویدا لە نوێکردنەوەی نمرە')
  }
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
      const final_mark = parseFloat(mark.final_mark || 0)
      const subUnit = parseFloat(mark.sub_unit || 0)
      sum += (final_mark * subUnit)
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
  if (totalUnits === 0) return '0.00'
  return (sum / totalUnits).toFixed(2)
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
            <h1 class="text-base md:text-2xl font-bold text-black mb-2">
              📊 بۆردی خوولی دووەم (دەستکاری)
            </h1>
            <p class="text-gray-700 text-md  mb-2">
              {{ className }} | {{ educationYear }} | ڕێژەی سەدی قۆناغ: {{ classNumeric }}%
            </p>
            <p class="text-blue-600 text-md  font-semibold">
              نمرە = نمرەی کۆتایی ساڵ خوولی دووەم + نمرەی بڕیار
            </p>
          </div>

          <div class="flex gap-2 w-full sm:w-auto"> <a :href="route('bord.second.trial.edit.print', {
            education_year: educationYear,
            class_id: classId,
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
                  rowspan="2">#</th>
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

                <!-- Subject Marks: DOUBLE-CLICK to edit -->
                <template v-for="subject in subjects" :key="'mark-' + subject.id">
                  <td @dblclick="openMarkModal(student, subject)"
                    class="border border-gray-300 px-1 py-1.5 sm:py-2 text-center font-semibold text-[10px] sm:text-xs md:text-sm cursor-pointer hover:ring-2 hover:ring-blue-400 transition"
                    :class="{
                      'bg-green-100 text-green-700':
                        Math.min(
                          100,
                          parseFloat(student.marks[subject.id]?.final_mark || 0) -
                          parseFloat(student.marks[subject.id]?.n_bryar_xwly_2 || 0)
                        ) >= 50,
                      'bg-blue-100 text-blue-700': parseFloat(student.marks[subject.id]?.n_bryar_xwly_2 || 0) > 0,


                      'bg-red-100 text-red-700':
                        Math.min(
                          100,
                          parseFloat(student.marks[subject.id]?.final_mark || 0)
                        ) > 0 &&
                        Math.min(
                          100,
                          parseFloat(student.marks[subject.id]?.final_mark || 0)
                        ) < 50 &&
                        parseFloat(student.marks[subject.id]?.n_bryar_xwly_2 || 0) == 0,
                    }" :title="`دوو جار کلیک بکە بۆ دەستکاریکردنی نمرە: ${subject.name}`">
                    {{
                      parseFloat(student.marks[subject.id]?.final_mark || 0)
                    }}
                    <p class="text-black" v-if="student.marks[subject.id]?.n_bryar_xwly_2">
                      {{ student.marks[subject.id]?.n_bryar_xwly_2 }} بڕیار
                    </p>
                  </td>
                </template>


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


                <!-- Note Column -->
                <td
                  class="border border-gray-300 px-1 py-1.5 sm:py-2 text-center text-[10px] sm:text-xs md:text-sm cursor-pointer"
                  :class="{
                    'bg-green-100 text-black font-semibold': getStudentNote(student) === 'دەرچووە',
                  }" @dblclick="startEditNote(student)">
                  <div v-if="editingNote === student.id" class="flex gap-1 items-center justify-center">
                    <input v-model="editingValue" @keyup.enter="saveNote(student)" @keyup.esc="cancelEdit"
                      class="w-full px-2 py-2 border border-gray-400 rounded text-black text-md" autofocus />
                    <button @click="saveNote(student)"
                      class="text-green-600 text-2xl px-2 rounded-lg bg-white hover:text-green-900">✓</button>
                    <button @click="cancelEdit"
                      class="text-red-600 text-2xl px-2 rounded-lg bg-white hover:text-red-900">✕</button>
                  </div>
                  <div v-else v-html="formatNoteHTML(getStudentNote(student))">
                  </div>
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


    <Teleport to="body">
      <div v-if="showMarkModal" class="fixed inset-0 bg-opacity-50 flex  items-center justify-center z-50 p-4"
        @click="closeMarkModal">
        <div class="bg-white rounded-lg shadow-2xl w-full max-w-xl p-6" @click.stop dir="rtl">
          <!-- Modal Header -->
          <div class="flex justify-between items-start mb-4">
            <div>
              <h3 class="text-xl font-bold mb-2 text-gray-900">پێدانی نمرەی بڕیار</h3>
              <span class="text-md text-gray-600 mt-1">خوێندکار: {{ editingMark.studentName }}</span>
              <span class="mx-2">|</span>
              <span class="text-md text-gray-600">بابەت: {{ editingMark.subjectName }}</span>
            </div>
            <button @click="closeMarkModal" class="text-gray-400 hover:text-gray-600 text-2xl">
              ✕
            </button>
          </div>

          <!-- Modal Body -->
          <div v-if="editingMark.oldMark <= 50 && editingMark.oldMark > 0" class="space-y-4">
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-3">
              <p class="text-base mb-2 text-blue-900">
                <span class="font-semibold">نمرەی سەری ساڵ خوولی یەکەم:</span> {{ editingMark.oldMark }} نمرە
              </p>
              <p class="flex justify-between">
                <span class="text-md text-blue-700 ">
                  مەودای ڕێگەپێدراو: {{ editingMark.minMark }} - {{ editingMark.maxMark }}
                </span>
                <span class="text-md text-red-600  font-semibold">
                  ⚠️ نمرە ناتوانێت زیاتر لە ٥٠ بێت
                </span>
              </p>
            </div>

            <div>
              <label class="block text-base font-semibold mb-2 text-gray-700">
                نمرەی نوێ بە بڕیارەوە :
              </label>
              <div class="flex justify-between gap-8">
                <input v-model.number="editingMark.newMark" type="number" :min="editingMark.minMark"
                  :max="editingMark.maxMark" step="1"
                  class="w-1/2 px-4 py-3 border-2 border-gray-300 rounded-lg focus:outline-none focus:border-blue-500 text-lg font-semibold"
                  @keyup.enter="saveMarkChange" @keyup.esc="closeMarkModal" />

                <div v-if="(editingMark.newMark - editingMark.oldMark) > 0"
                  class="bg-green-50 w-1/2 border border-green-200 rounded-lg p-3">
                  <p class="text-base text-green-900">
                    <span class="font-semibold">نمرەی بڕیار:</span>
                    <span class="text-lg font-bold mr-1">
                      {{ (editingMark.newMark - editingMark.oldMark).toFixed(0) }}
                    </span>
                  </p>
                </div>
              </div>
            </div>
            <!-- Enhanced Validation Warning -->
            <div
              v-if="editingMark.newMark < editingMark.minMark || editingMark.newMark > editingMark.maxMark || editingMark.newMark > 50"
              class="bg-red-50 border border-red-200 rounded-lg p-3">
              <p class="text-sm text-red-700">
                <span v-if="editingMark.newMark > 50">
                  ⚠️ نمرە ناتوانێت لە ٥٠ زیاتر بێت
                </span>
                <span v-else>
                  ⚠️ نمرە دەبێت لە نێوان {{ editingMark.minMark }} و {{ editingMark.maxMark }} بێت
                </span>
              </p>
            </div>
          </div>
          <div v-else-if="editingMark.oldMark == 0" class="bg-red-50 border border-red-200 rounded-lg p-3">
            <p class="text-base text-red-900">
              <span class="font-semibold">ئەم خوێندکارە نمرەی بابەتی ({{ editingMark.subjectName }}) نیە.</span>
            </p>
          </div>
          <div v-else class="bg-green-50 border border-green-200 rounded-lg p-3">
            <p class="text-base text-green-900">
              <span class="font-semibold">ئەم خوێندکارە نمرەی دەرچوونی هەیە و پێویستی بە بڕیار نییە.</span>
            </p>
          </div>


          <!-- Modal Footer -->
          <div class="flex gap-12 justify-between mt-6">

            <button @click="closeMarkModal"
              class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-800 px-4 py-3 rounded-lg font-semibold transition">
              پاشگەزبوونەوە
            </button>
            <button @click="saveMarkChange" v-if="editingMark.oldMark < 50 && editingMark.oldMark > 0"
              :disabled="editingMark.newMark < editingMark.minMark || editingMark.newMark > editingMark.maxMark || editingMark.oldMark >= 50"
              class="flex-1 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 disabled:cursor-not-allowed text-white px-4 py-3 rounded-lg font-semibold transition">
              تۆمارکردن
            </button>


          </div>
        </div>
      </div>
    </Teleport>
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
