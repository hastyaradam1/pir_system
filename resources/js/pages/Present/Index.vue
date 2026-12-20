<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { usePage } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage()

// Flash messages
onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

// Props from backend
const props = defineProps({
  permissions: Object,
  students: Array,
  classes: Array,
  departments: Array,
  subjects: Array,
  education_years: Array,
  pagination: String,
  seasons: String,
  filters: Object
})

// Default education year
const defaultEducationYear = props.education_years.length
  ? props.education_years[props.education_years.length - 3]
  : ''

// Filter refs
const selectedDepartment = ref(props.filters.department_id || '')
const educationYear = ref(props.filters.education_year || defaultEducationYear)
const studentSearch = ref(props.filters.student || '')
const selectedClass = ref(props.filters.class_id || '')
const selectedSubject = ref(props.filters.subject_id || '')
const startDate = ref(props.filters.start_date || '')
const endDate = ref(props.filters.end_date || '')
const selectedSeason = ref(props.filters.season || props.seasons)

// Filter classes by selected department
const filteredClasses = computed(() => {
  if (!selectedDepartment.value) {
    return props.classes
  }
  return props.classes.filter(c => c.department_id == selectedDepartment.value)
})

// Watch for department change and reset class if not in filtered list
watch(selectedDepartment, (newDeptId) => {
  if (newDeptId && selectedClass.value) {
    const classExists = filteredClasses.value.some(c => c.id == selectedClass.value)
    if (!classExists) {
      selectedClass.value = ''
    }
  }
})

// Computed property to filter subjects based on selected class and department
const filteredSubjects = computed(() => {
  let subs = props.subjects || []
  if (selectedClass.value) {
    subs = subs.filter(subject => {
      return subject.grades && subject.grades.some(grade => grade.id == selectedClass.value)
    })
  } else if (selectedDepartment.value) {
    const allowedClassIds = filteredClasses.value.map(c => c.id)
    subs = subs.filter(subject => {
      return subject.grades && subject.grades.some(grade => allowedClassIds.includes(grade.id))
    })
  }
  return subs
})

// Watch for class change and reset subject if it's not in filtered list
watch(selectedClass, (newClassId) => {
  if (newClassId && selectedSubject.value) {
    const subjectExists = filteredSubjects.value.some(s => s.id == selectedSubject.value)
    if (!subjectExists) {
      selectedSubject.value = ''
    }
  }
})

// Delete modal state
const showDeleteModal = ref(false)
const deleteId = ref(null)

function confirmDelete(id) {
  deleteId.value = id
  showDeleteModal.value = true
}

function closeModal() {
  showDeleteModal.value = false
}

function deletePermission() {
  if (!deleteId.value) return
  Inertia.delete(route('admin.present.destroy', { id: deleteId.value }), { preserveScroll: true })
  showDeleteModal.value = false
}

// Build query string for filter links
const filterQuery = computed(() => {
  const params = new URLSearchParams()
  if (selectedDepartment.value) params.append('department_id', selectedDepartment.value)
  if (studentSearch.value) params.append('student', studentSearch.value)
  if (selectedClass.value) params.append('class_id', selectedClass.value)
  if (selectedSubject.value) params.append('subject_id', selectedSubject.value)
  if (startDate.value) params.append('start_date', startDate.value)
  if (educationYear.value) params.append('education_year', educationYear.value)
  if (endDate.value) params.append('end_date', endDate.value)
  if (selectedSeason.value) params.append('season', selectedSeason.value)
  return '?' + params.toString()
})

// Apply filter function
function applyFilter() {
  window.location.href = route('admin.present.index') + filterQuery.value
}
</script>

<template>
  <Layout>
    <div class="p-4" dir="rtl">

      <!-- Header + New Permission -->
      <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl md:text-2xl font-bold uppercase text-gray-700">
          لیستی مۆڵەت پێدراوانی خوێندکاران
        </h2>
        <Link :href="route('admin.present.create')"  class="bg-green-600 text-white text-sm md:text-base uppercase py-2 px-4 flex items-center rounded mt-2 md:mt-0">
          ✚
        </Link>
      </div>

      <!-- Filters -->
      <div class="mb-4 flex flex-wrap gap-2 text-sm md:text-base">
        <!-- Department Filter -->
        <select v-model="selectedDepartment"
                class="px-4 py-2 border rounded w-full md:w-48 focus:ring-2 focus:ring-blue-500">
          <option value="">هەموو بەشەکان</option>
          <option v-for="dept in props.departments" :key="dept.id" :value="dept.id">
            {{ dept.name }}
          </option>
        </select>

        <select v-model="educationYear" @change="applyFilter"
                class="border rounded px-2 py-1 w-full sm:w-36 text-sm sm:text-base">
          <option v-for="year in education_years" :key="year" :value="year">
            {{ year }}
          </option>
        </select>
        
        <select v-model="selectedSeason"    
          class="border rounded px-2 py-1 w-full sm:w-36 text-sm sm:text-base">
          <option value="s1">وەرزی یەکەم</option>
          <option value="s2">وەرزی دووەم</option>
        </select>
        
        <input type="text" v-model="studentSearch" placeholder="گەڕان بۆ خوێندکار..."
               class="px-2 py-2 border rounded w-full md:w-48 focus:ring-2 focus:ring-blue-500">
   
        <select v-model="selectedClass" class="px-4 py-2 border rounded w-full md:w-48 focus:ring-2 focus:ring-blue-500">
          <option value="">هەموو قۆناغەکان</option>
          <option v-for="c in filteredClasses" :key="c.id" :value="c.id" :hidden="c.id === 10">{{ c.class_name }}</option>
        </select>

        <select v-model="selectedSubject" class="px-4 py-2 border rounded w-full md:w-48 focus:ring-2 focus:ring-blue-500">
          <option value="">هەموو بابەتەکان</option>
          <option v-for="s in filteredSubjects" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>

        <input type="date" v-model="startDate" class="px-4 py-2 border rounded focus:ring-2 focus:ring-blue-500">
        <input type="date" v-model="endDate" class="px-4 py-2 border rounded focus:ring-2 focus:ring-blue-500">

        <div class="flex gap-2">
          <Link :href="route('admin.present.index') + filterQuery" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
            فلتەرکردن
          </Link>
          <Link :href="route('admin.present.index')" class="px-6 py-2 bg-gray-500 text-white rounded hover:bg-gray-600">
            ڕێکخستنەوە
          </Link>
        </div>
      </div>

      <!-- Table (Desktop) -->
      <div class="hidden md:block overflow-x-auto bg-white shadow-md rounded">
        <table class="min-w-full border-collapse border border-gray-300">
          <thead class="bg-gray-700 text-white">
            <tr class="text-right">
              <th class="p-2 border">خوێندکار</th>
              <th class="p-2 border">بەش</th>
              <th class="p-2 border">قۆناغ</th>
              <th class="p-2 border">بابەت</th>
              <th class="p-2 border">وانەی</th>
              <th class="p-2 border">لە بەرواری</th>
              <th class="p-2 border">بۆ بەرواری</th>
              
              <th class="p-2 border text-center">کردارەکان</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="p in props.permissions.data" :key="p.id" class="border-t hover:bg-gray-100">
              <td class="p-2">{{ p.student?.name }}</td>
              <td class="p-2">
                <span class="inline-block bg-blue-50 text-blue-700 text-xs px-2 py-0.5 rounded font-medium">
                  {{ p.department?.name || p.student?.department?.name || '—' }}
                </span>
              </td>
              <td class="p-2">{{ p.class?.class_name }}</td>
              <td class="p-2">{{ p.subject?.name ?? 'هەموو' }}</td>
              <td class="p-2">{{ p.lesson_numbers?? 'N/A' }} </td>
              <td class="p-2">{{ p.start_date ?? 'N/A' }}</td>
              <td class="p-2">{{ p.end_date ?? 'N/A' }}</td>
              
              <td class="p-2 flex gap-2 justify-center">
                <Link :href="route('admin.present.edit', p.id)" class="bg-green-600 text-white px-2 py-1 rounded hover:bg-green-700">✏️</Link>
                <button @click="confirmDelete(p.id)" class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700">🗑️</button>
              </td>
            </tr>
            <tr v-if="!props.permissions.data.length">
              <td colspan="8" class="text-center p-4 bg-blue-100 text-yellow-900 rounded-lg shadow-md">
                هیچ مۆڵەتێک نەدۆزرایەوە
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden">
        <div v-for="p in props.permissions.data" :key="p.id" class="bg-white shadow-md rounded-lg p-4 mb-4">
          <p><strong>خوێندکار:</strong> {{ p.student?.name }}</p>
          <p><strong>بەش:</strong> {{ p.department?.name || p.student?.department?.name || '—' }}</p>
          <p><strong>قۆناغ:</strong> {{ p.class?.class_name }}</p>
          <p><strong>بابەت:</strong> {{ p.subject?.name ?? 'هەموو' }}</p>
          <p><strong>لە:</strong> {{ p.start_date ?? 'N/A' }}</p>
          <p><strong>بۆ:</strong> {{ p.end_date ?? 'N/A' }}</p>
          <div class="flex justify-end gap-2 mt-2">
            <Link :href="route('admin.present.edit', p.id)" class="bg-green-600 text-white px-2 py-1 rounded hover:bg-green-700">✏️</Link>
            <button @click="confirmDelete(p.id)" class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700">🗑️</button>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-4" v-html="props.pagination"></div>

      <!-- Delete Modal -->
      <div v-if="showDeleteModal" class="fixed inset-0 flex items-center justify-center bg-opacity-50 p-4">
        <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
          <h2 class="text-lg font-semibold mb-4">دڵنیاکردنەوەی سڕینەوە</h2>
          <p class="mb-4">ئایا دڵنیای کە دەتەوێت ئەم مۆڵەتە بسڕیتەوە؟</p>
          <div class="flex justify-end gap-2">
            <button @click="closeModal" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">پاشگەزبوونەوە</button>
            <button @click="deletePermission" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">سڕینەوە</button>
          </div>
        </div>
      </div>

    </div>
  </Layout>
</template>
