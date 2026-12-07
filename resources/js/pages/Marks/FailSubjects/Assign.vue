<script setup>
import { onMounted, ref, computed, watch } from 'vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const props = defineProps({
  students: Array,
  subjects: Array,
  teachers: Array,
  grades: Array,
  defaultYear: String,
})

const form = useForm({
  student_id: '',
  subject_id: '',
  teacher_id: '',
  class_id: '',
  education_year: props.defaultYear,
})

// Modals State
const showStudentModal = ref(false)
const showSubjectModal = ref(false)

const studentSearch = ref('')
const subjectSearch = ref('')

const selectedStudentName = computed(() => {
  if (!form.student_id) return 'خوێندکار هەڵبژێرە...'
  const st = props.students.find(s => s.id === form.student_id)
  return st ? `${st.name} (${st.class?.class_name || '-'} - گرووپی ${st.group || '-'})` : 'خوێندکار هەڵبژێرە...'
})

const selectedSubjectName = computed(() => {
  if (!form.subject_id) return 'بابەت هەڵبژێرە...'
  const sb = props.subjects.find(s => s.id === form.subject_id)
  return sb ? `${sb.name} - قۆناغ (${getSubjectGrades(sb)})` : 'بابەت هەڵبژێرە...'
})

const filteredStudents = computed(() => {
  let list = props.students

  if (studentSearch.value) {
    const q = studentSearch.value.toLowerCase()

    list = list.filter(s =>
      (s.name || '').toLowerCase().startsWith(q) ||
      (s.class?.class_name || '').toLowerCase().includes(q) ||
      (s.group || '').toLowerCase().includes(q)
    )
  }

  return list
})

const filteredSubjects = computed(() => {
  let list = props.subjects
  if (form.class_id) {
    list = list.filter(s => 
      s.grades && s.grades.some(g => g.id === Number(form.class_id))
    )
  }
  if (subjectSearch.value) {
    const q = subjectSearch.value.toLowerCase()
    list = list.filter(s => 
      s.name.toLowerCase().startsWith(q) ||
      getSubjectGrades(s).toLowerCase().includes(q)
    )
  }
  return list
})

watch(() => form.class_id, () => {
  form.subject_id = ''
})

const getSubjectGrades = (subject) => {
  if (!subject.grades || subject.grades.length === 0) return 'بێ قۆناغ'
  return subject.grades.map(g => g.class_name).join('، ')
}

const selectStudent = (id) => {
  form.student_id = id
  showStudentModal.value = false

  // Auto-set the fail subject stage (class_id) based on the student's current stage
  const student = props.students.find(s => s.id === id)
  if (student && student.class_id) {
    const sId = Number(student.class_id)
    if (sId === 2) {
      form.class_id = 1
    } else if (sId === 3) {
      form.class_id = 2
    } else if (sId === 4 || sId === 5 || sId === 6) {
      form.class_id = 3
    } else if (sId === 7) {
      form.class_id = 4
    } else if (sId === 8) {
      form.class_id = 5
    } else if (sId === 9) {
      form.class_id = 6
    }
  }
}

const selectSubject = (id) => {
  form.subject_id = id
  showSubjectModal.value = false
}

const availableYears = computed(() => {
  const current = parseInt(props.defaultYear.split('-')[0])
  const years = []
  for (let i = current - 3; i <= current + 2; i++) {
    years.push(`${i}-${i + 1}`)
  }
  return years
})

const page = usePage()
onMounted(() => {
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success)
  }
  if (page.props.flash?.error) {
    toast.error(page.props.flash.error)
  }
})

const submit = () => {
  form.post(route('admin.fail_subjects.store_assign'), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset('student_id', 'subject_id')
      studentSearch.value = ''
      subjectSearch.value = ''
    }
  })
}
</script>

<template>
  <Layout>
    <div class="container mx-auto px-4 py-8" dir="rtl">
      <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800">➕ زیادکردنی بابەتی کەوتوو بۆ خوێندکار</h2>
        <Link :href="route('admin.fail_subjects.index')" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded shadow transition">
          ↩️ گەڕانەوە
        </Link>
      </div>

      <div class="bg-white p-6 rounded-lg shadow-md max-w-2xl mx-auto border border-gray-100">
        <form @submit.prevent="submit" class="space-y-6">
          
          <!-- Student -->
          <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
            <label class="block text-sm font-semibold text-gray-700 mb-2">👤 خوێندکار</label>
            <button type="button" @click="showStudentModal = true"
              class="w-full bg-white border border-gray-300 rounded px-4 py-3 text-right focus:outline-none focus:ring-2 focus:ring-blue-500 hover:border-blue-400 transition flex justify-between items-center">
              <span :class="form.student_id ? 'text-gray-900 font-semibold' : 'text-gray-500'">{{ selectedStudentName }}</span>
              <span class="text-gray-400">🔍 گەڕان...</span>
            </button>
            <div v-if="form.errors.student_id" class="text-red-600 text-xs mt-1">{{ form.errors.student_id }}</div>
          </div>

          <!-- Subject -->
          <div class="p-4 bg-gray-50 rounded-lg border border-gray-200">
            <label class="block text-sm font-semibold text-gray-700 mb-2">📚 بابەت</label>
            <button type="button" @click="showSubjectModal = true"
              class="w-full bg-white border border-gray-300 rounded px-4 py-3 text-right focus:outline-none focus:ring-2 focus:ring-blue-500 hover:border-blue-400 transition flex justify-between items-center">
              <span :class="form.subject_id ? 'text-gray-900 font-semibold' : 'text-gray-500'">{{ selectedSubjectName }}</span>
              <span class="text-gray-400">🔍 گەڕان...</span>
            </button>
            <div v-if="form.errors.subject_id" class="text-red-600 text-xs mt-1">{{ form.errors.subject_id }}</div>
          </div>

          <!-- Teacher -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">👨‍🏫 مامۆستا</label>
            <select v-model="form.teacher_id" required class="w-full border border-gray-300 rounded px-3 py-2 focus:ring-2 focus:ring-blue-500 transition">
              <option value="" disabled>مامۆستا هەڵبژێرە...</option>
              <option v-for="teacher in teachers" :key="teacher.id" :value="teacher.id">
                {{ teacher.user?.name }}
              </option>
            </select>
            <div v-if="form.errors.teacher_id" class="text-red-600 text-xs mt-1">{{ form.errors.teacher_id }}</div>
          </div>

          <!-- Class/Grade -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">🏫 قۆناغ</label>
            <select v-model="form.class_id" required class="w-full border border-gray-300 rounded px-3 py-2 focus:ring-2 focus:ring-blue-500 transition">
              <option value="" disabled>قۆناغ هەڵبژێرە...</option>
              <option v-for="grade in grades" :key="grade.id" :value="grade.id">
                {{ grade.class_name }}
              </option>
            </select>
            <div v-if="form.errors.class_id" class="text-red-600 text-xs mt-1">{{ form.errors.class_id }}</div>
          </div>

          <!-- Education Year -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">📅 ساڵی خوێندن (عبور)</label>
            <select v-model="form.education_year" required class="w-full border border-gray-300 rounded px-3 py-2 focus:ring-2 focus:ring-blue-500 transition">
              <option v-for="year in availableYears" :key="year" :value="year">
                {{ year }}
              </option>
            </select>
            <div v-if="form.errors.education_year" class="text-red-600 text-xs mt-1">{{ form.errors.education_year }}</div>
          </div>

          <div class="pt-4">
            <button type="submit" :disabled="form.processing" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded shadow-md transition disabled:opacity-50">
              <span v-if="form.processing">لە پەیوەندیکردندایە...</span>
              <span v-else>💾 پاشەکەوتکردن</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Student Selection Modal -->
    <div v-if="showStudentModal" class="fixed inset-0 z-50 flex items-center justify-center p-4  bg-opacity-50" dir="rtl">
      <div class="bg-blue-50 rounded-lg shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col">
        <div class="p-4 border-b flex justify-between items-center bg-gray-50 rounded-t-lg">
          <h3 class="font-bold text-lg">هەڵبژاردنی خوێندکار</h3>
          <button @click="showStudentModal = false" class="text-gray-500 hover:text-red-500 text-xl font-bold">&times;</button>
        </div>
        <div class="p-4">
          <input v-model="studentSearch" type="text" placeholder="🔍 گەڕان بەپێی ناو، قۆناغ، گرووپ..."
            class="w-full border border-gray-300 rounded px-3 py-2 focus:ring-2 focus:ring-blue-500 transition" />
        </div>
        <div class="overflow-y-auto flex-1 p-4 pt-0">
          <table class="w-full border-collapse border text-sm text-center">
            <thead class="bg-gray-100 sticky top-0">
              <tr>
                <th class="border p-2">ناوی خوێندکار</th>
                <th class="border p-2">قۆناغ</th>
                <th class="border p-2">گرووپ</th>
                <th class="border p-2">هەڵبژاردن</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="student in filteredStudents" :key="student.id" class="hover:bg-blue-50 transition cursor-pointer" @click="selectStudent(student.id)">
                <td class="border p-2 font-semibold">{{ student.name }}</td>
                <td class="border p-2">{{ student.class?.class_name || '-' }}</td>
                <td class="border p-2">{{ student.group || '-' }}</td>
                <td class="border p-2">
                  <button type="button" class="bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700">هەڵبژێرە</button>
                </td>
              </tr>
              <tr v-if="filteredStudents.length === 0">
                <td colspan="4" class="p-4 text-gray-500">هیچ خوێندکارێک نەدۆزرایەوە</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Subject Selection Modal -->
    <div v-if="showSubjectModal" class="fixed inset-0 z-50 flex items-center justify-center p-4  bg-opacity-50" dir="rtl">
      <div class="bg-blue-50 rounded-lg shadow-xl w-full max-w-3xl max-h-[90vh] flex flex-col">
        <div class="p-4 border-b flex justify-between items-center bg-gray-50 rounded-t-lg">
          <h3 class="font-bold text-lg">هەڵبژاردنی بابەت</h3>
          <button @click="showSubjectModal = false" class="text-gray-500 hover:text-red-500 text-xl font-bold">&times;</button>
        </div>
        <div class="p-4">
          <input v-model="subjectSearch" type="text" placeholder="🔍 گەڕان بۆ بابەت یان قۆناغ..."
            class="w-full border border-gray-300 rounded px-3 py-2 focus:ring-2 focus:ring-blue-500 transition" />
        </div>
        <div class="overflow-y-auto flex-1 p-4 pt-0">
          <table class="w-full border-collapse border text-sm text-center">
            <thead class="bg-gray-100 sticky top-0">
              <tr>
                <th class="border p-2">ناوی بابەت</th>
                <th class="border p-2">قۆناغ</th>
                <th class="border p-2">هەڵبژاردن</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="subject in filteredSubjects" :key="subject.id" class="hover:bg-blue-50 transition cursor-pointer" @click="selectSubject(subject.id)">
                <td class="border p-2 font-semibold">{{ subject.name }}</td>
                <td class="border p-2 text-blue-700">{{ getSubjectGrades(subject) }}</td>
                <td class="border p-2">
                  <button type="button" class="bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700">هەڵبژێرە</button>
                </td>
              </tr>
              <tr v-if="filteredSubjects.length === 0">
                <td colspan="3" class="p-4 text-gray-500">هیچ بابەتێک نەدۆزرایەوە</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </Layout>
</template>
