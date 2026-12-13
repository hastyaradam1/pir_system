<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useForm, usePage, Link } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage()

watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success, { autoClose: 10000 }) // 10s
    if (flash?.errors) toast.error(flash.errors, { autoClose: 10000 })    // 15s
  },
  { immediate: true, deep: true }
)

// Props
const props = defineProps({
  students: Object,
  classes: Array,
  departments: Array,
  subjects: Array,
  filters: Object,
})

// Filters
const selectedDepartment = ref(props.filters?.department_id || '')
const selectedClass = ref(props.filters?.class_id || '')
const selectedGroup = ref(props.filters?.group || '')

// Filter classes by selected department
const filteredClasses = computed(() => {
  if (!selectedDepartment.value) {
    return props.classes
  }
  return props.classes.filter(c => c.department_id == selectedDepartment.value)
})

// Watch department change and reset class if not in filtered list
watch(selectedDepartment, (newDeptId) => {
  if (newDeptId && selectedClass.value) {
    const classExists = filteredClasses.value.some(c => c.id == selectedClass.value)
    if (!classExists) {
      selectedClass.value = ''
    }
  }
})

// Helper function to get current date in Baghdad timezone
function getBaghdadDate() {
  return new Date().toLocaleDateString('sv-SE', {
    timeZone: 'Asia/Baghdad'
  })
}

// Form using useForm - CHANGED: student_id and subject_id to arrays
const form = useForm({
  student_ids: [], // Changed from student_id to array
  start_date: getBaghdadDate(), // Use Baghdad timezone
  end_date: '',
  subject_ids: [], // Changed from subject_id to array
  lesson_numbers: [],
  reason: '',
})

function formatDate(dateString) {
  if (!dateString) return "-----";
  const date = new Date(dateString);
  if (isNaN(date.getTime())) return "-----";
  const day = ("0" + date.getDate()).slice(-2);
  const month = ("0" + (date.getMonth() + 1)).slice(-2);
  const year = date.getFullYear();
  return `${day} / مانگی ${month} / ساڵی ${year}`;
}

const formattedDate = ref("");
const formattedDate2 = ref("");

watch(() => form.start_date, val => {
  formattedDate.value = formatDate(val);
}, { immediate: true });

watch(() => form.end_date, val => {
  formattedDate2.value = formatDate(val);
}, { immediate: true });

// Lesson validation
function toggleLesson(lesson) {
  if (form.lesson_numbers.includes(lesson)) {
    form.lesson_numbers = form.lesson_numbers.filter(l => l !== lesson)
  } else {
    form.lesson_numbers.push(lesson)
  }
  validateLessons()
}

function validateLessons() {
  const lessons = form.lesson_numbers.slice().sort((a, b) => a - b)
  if (
    lessons.length > 2 ||
    (lessons.length > 1 && lessons[lessons.length - 1] - lessons[0] !== lessons.length - 1)
  ) {
    form.setError(
      'lesson_numbers',
      'تەنها دەتوانیت دوو وانەی یەک لە دوای یەک ھەلبژێریت'
    )
    return false
  }
  form.clearErrors('lesson_numbers')
  return true
}



function submitForm() {
  if (!validateLessons()) return
  form.post(route('admin.present.store'), {
    preserveScroll: true,
    onSuccess: () => {
      form.reset('student_ids', 'start_date', 'end_date', 'subject_ids', 'lesson_numbers', 'reason')
      form.start_date = getBaghdadDate()
    },
    onError: () => toast.error('هەڵەیەک ڕوویدا، تکایە دووبارە هەوڵبدەوە.')
  })
}

const paginatedStudents = ref([...props.students.data])

const filterQuery = computed(() => {
  const params = new URLSearchParams()
  if (selectedDepartment.value) params.append('department_id', selectedDepartment.value)
  if (selectedClass.value) params.append('class_id', selectedClass.value)
  if (selectedGroup.value) params.append('group', selectedGroup.value)
  return params.toString() ? '?' + params.toString() : ''
})
</script>


<template>
  <Layout>
    <div class="p-2" dir="rtl">
      <div class="flex items-center justify-between my-2">
        <h2 class="text-gray-700 text-base md:text-2xl font-bold">مۆڵەت پێدانی خوێندکاران</h2>
        <Link :href="route('admin.present.index')" class="bg-gray-800 text-white text-sm py-2 px-4 rounded">
        ↩️
        </Link>
      </div>

      <!-- Filter -->
      <div class="mb-2 bg-white p-2 shadow-md rounded-lg flex flex-wrap gap-4">
        <select v-model="selectedDepartment" class="p-2 border rounded w-full sm:w-1/4">
          <option value="">هەڵبژاردنی بەش</option>
          <option v-for="dept in props.departments" :key="dept.id" :value="dept.id">
            {{ dept.name }}
          </option>
        </select>

        <select v-model="selectedClass" class="p-2 border rounded w-full sm:w-1/4">
          <option value="">هەڵبژاردنی قۆناغ</option>
          <option v-for="c in filteredClasses" :key="c.id" :value="c.id" :hidden="c.id === 10">{{ c.class_name }}</option>
        </select>

        <select v-model="selectedGroup" class="p-2 border rounded w-full sm:w-1/4">
          <option value="">هەڵبژاردنی گروپ</option>
          <option value="A">A</option>
          <option value="B">B</option>
          <option value="C">C</option>
          <option value="D">D</option>
        </select>

        <Link :href="route('admin.present.create') + filterQuery"
          class="px-6 py-2 bg-blue-600 text-white text-xs md:text-base rounded hover:bg-blue-700">
        فلتەرکردن
        </Link>
        <Link :href="route('admin.present.create')"
          class="px-6 py-2 bg-gray-600 text-white text-xs md:text-base rounded hover:bg-gray-700">
        ڕێکخستنەوە
        </Link>
      </div>

      <!-- Main Form -->
      <form @submit.prevent="submitForm" class="bg-white p-2 shadow-md rounded-lg space-y-3">
        <!-- MULTIPLE STUDENT SELECT -->
        <div class="mb-6 p-4 border-2 shadow border-gray-300 rounded">
          <label class="block mb-2 font-semibold text-lg">خوێندکاران:</label>
          <div class="flex items-start justify-start gap-4 flex-col md:flex-row">
            <div class="border rounded relative w-full md:w-1/2">
              <select v-model="form.student_ids" multiple size="8" class="w-full p-2 border-none">
                <option v-for="s in paginatedStudents" :key="s.id" :value="s.id">
                  {{ s.name }}
                </option>
                <option class="text-center mt-20" v-if="paginatedStudents.length === 0" disabled>هیچ خوێندکارێک نییە
                </option>
              </select>
              <p class="text-sm text-gray-800 mt-1 p-2 border-2"> دوگمەی Ctrl بگرە بۆ هەڵبژاردنی زیاتر لە یەک دانە</p>
            </div>

            <!-- Selected Students Display -->
            <div class="flex-1 ">
              <p class="text-md font-medium mb-2">هەڵبژێردراوەکان ({{ form.student_ids.length }}):</p>
              <div class="flex flex-wrap gap-2">
                <span v-for="studentId in form.student_ids" :key="studentId"
                  class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-md flex items-center gap-2">
                  {{paginatedStudents.find(s => s.id === studentId)?.name}}
                  <button type="button" @click="form.student_ids = form.student_ids.filter(id => id !== studentId)"
                    class="text-red-600 hover:text-red-800 font-bold text-3xl">
                    ×
                  </button>
                </span>
              </div>
            </div>

            <!-- Pagination -->
            <div class="flex gap-1 justify-end text-right">
              <Link v-if="props.students.prev_page_url" :href="props.students.prev_page_url"
                class="px-2 py-1 bg-gray-200 rounded hover:bg-gray-300">
              ➡ پێشوو
              </Link>
              <span class="px-2 py-1 bg-blue-500 text-white rounded">{{ props.students.current_page }}</span>
              <Link v-if="props.students.next_page_url" :href="props.students.next_page_url"
                class="px-2 py-1 bg-gray-200 rounded hover:bg-gray-300">
              دوای ⬅
              </Link>
            </div>
          </div>
          <p v-if="form.errors.student_ids" class="text-red-500 text-md mt-2">
            {{ form.errors.student_ids }}
          </p>
        </div>

        <!-- Dates -->
        <div class="grid grid-cols-1 md:grid-cols-2 border-2 shadow border-gray-300 rounded-lg p-2 space-x-2 my-6"
          dir="rtl">
          <div class="flex flex-col">
            <label class="my-2 text-gray-700 font-medium">بەرواری دەستپێک</label>
            <div class="flex flex-col sm:flex-row items-center gap-3">
              <input type="date" v-model="form.start_date"
                class="w-full sm:w-1/2 p-2 border-2 flex justify-center border-gray-300 rounded-lg focus:border-blue-500 focus:ring focus:ring-blue-200 transition" />
              <div v-if="formattedDate"
                class="bg-blue-100 text-blue-800 font-semibold text-center py-2 px-4 rounded-lg shadow-sm flex-1">
                {{ formattedDate }}
              </div>
            </div>
            <p v-if="form.errors.start_date" class="text-red-500 text-xs italic mt-1 text-right">
              {{ form.errors.start_date }}
            </p>
          </div>

          <div class="flex flex-col">
            <label class="my-2 text-gray-700 font-medium">بەرواری کۆتایی</label>
            <div class="flex flex-col sm:flex-row items-center gap-3">
              <input type="date" v-model="form.end_date"
                class="w-full sm:w-1/2 p-2 border-2 flex justify-center border-gray-300 rounded-lg focus:border-blue-500 focus:ring focus:ring-blue-200 transition" />
              <div v-if="formattedDate2"
                class="bg-blue-100 text-blue-800 font-semibold text-center py-2 px-4 rounded-lg shadow-sm flex-1">
                {{ formattedDate2 }}
              </div>
            </div>
            <p v-if="form.errors.end_date" class="text-red-500 text-xs italic mt-1 text-right">
              {{ form.errors.end_date }}
            </p>
          </div>
        </div>

        <!-- MULTIPLE SUBJECT SELECT -->
        <div class="flex flex-col md:flex-row gap-4 border-2 shadow border-gray-300 rounded-lg p-4">
          <div class="flex-1 ">
            <label class="block mb-2 font-semibold text-lg">بابەتەکان:</label>
            <select v-model="form.subject_ids" multiple :size="props.subjects.length"  class="w-full p-2 border rounded">
              <option v-for="sub in props.subjects" :key="sub.id" :value="sub.id">
                {{ sub.name }}
                <span v-if="sub.grades?.length">- {{sub.grades.map(g => g.class_name).join(', ')}}</span>
              </option>
            </select>
            <p class="text-sm text-gray-800 mt-1 p-2 border">دوگمەی Ctrl بگرە بۆ هەڵبژاردنی زیاتر لە یەک دانە</p>

            <p v-if="form.errors.subject_ids" class="text-red-500 text-md  mt-2">
              {{ form.errors.subject_ids }}
            </p>
          </div>
          <!-- Left Column: Selected Subjects -->
          <div class="flex-1">
            <p class="text-md font-medium mb-2">بابەتە هەڵبژێردراوەکان ({{ form.subject_ids.length }}):</p>
            <div class="flex flex-wrap gap-2 p-3 border rounded min-h-[200px] bg-gray-50">
              <span v-for="subjectId in form.subject_ids" :key="subjectId"
                class="bg-green-100 text-green-800 px-2 py-1 rounded text-md flex items-center gap-1 h-fit">
                {{props.subjects.find(s => s.id === subjectId)?.name}}
                <button type="button" @click="form.subject_ids = form.subject_ids.filter(id => id !== subjectId)"
                  class="text-red-600 hover:text-red-800 font-bold text-3xl">
                  ×
                </button>
              </span>
            </div>
          </div>

        </div>


<!-- Form Row -->
<div class="flex flex-col md:flex-row gap-6 items-start border-2 shadow border-gray-300 rounded-lg p-4">
  <!-- Left Column: Textarea + Button -->
  <div class="flex-1 flex flex-col h-full">
    <label class="block mb-1">تێبینی</label>
    <div class="flex flex-col md:flex-row gap-3 items-start">
      <textarea 
        v-model="form.reason" 
        rows="1" 
        class="w-full  p-2 border rounded "
      ></textarea>

    
    </div>
  </div>

  <!-- Right Column: Lesson Checkboxes -->
  <div class="flex-1">
    <label class="block mb-1">ژمارەی وانەکان</label>
    <div class="flex flex-wrap gap-2">
      <label 
        v-for="i in 6" 
        :key="i" 
        class="flex items-center space-x-2 bg-gray-50 p-2 rounded"
      >
        <input 
          type="checkbox" 
          :value="i" 
          @change="toggleLesson(i)" 
          class="w-6 h-6 border" 
        />
        <span>وانەی {{ i }}</span>
      </label>
    </div>

    <p 
      v-if="form.errors.lesson_numbers" 
      class="text-red-500 text-sm mt-1"
    >
      {{ form.errors.lesson_numbers }}
    </p>
  </div>
</div>

<div class="flex justify-center my-8">
      <button 
        type="submit" 
        class="bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700 transition md:self-start"
      >
        مۆڵەت پێدان
      </button>
</div>
      </form>
    </div>
  </Layout>
</template>
