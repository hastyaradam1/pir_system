<script setup>
import { computed, ref, watch } from 'vue'
import Layout from '@/layouts/AppLayout.vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
  students: Object,
  filters: Object,
  pagination: String,
  classes: Array,
  education_years: Array,
  subjects: Array
})

const studentList = computed(() => props.students.data || [])
const studentName = ref(props.filters.student_name || '')
const classId = ref(props.filters.class_id || '')
const subjectId = ref(props.filters.subject_id || '')
const warning = ref(props.filters.warning || '')
const minAbsentDays = ref(props.filters.min_absent_days || '')
const dateFrom = ref(props.filters.date_from || '')
const dateTo = ref(props.filters.date_to || '')

// Modal and Progress tracking
const showModal = ref(false)
const isUpdating = ref(false)
const updateProgress = ref(0)
const updateMessage = ref('')
const updateComplete = ref(false)

const defaultEducationYear = props.education_years.length
  ? props.education_years[props.education_years.length - 3]
  : '';
  
const educationYear = ref(props.filters.education_year || defaultEducationYear)

const filteredSubjects = computed(() => {
  if (!classId.value) {
    return props.subjects
  }
  
  return props.subjects.filter(subject => {
    return subject.grades.some(grade => grade.id === parseInt(classId.value))
  })
})

watch(classId, (newClassId) => {
  if (newClassId && subjectId.value) {
    const subjectExists = filteredSubjects.value.some(sub => sub.id === parseInt(subjectId.value))
    if (!subjectExists) {
      subjectId.value = ''
    }
  }
})

const applyFilter = () => {
  router.get(route('admin.student.report'), {
    student_name: studentName.value,
    class_id: classId.value,
    subject_id: subjectId.value,
    warning: warning.value,
    date_from: dateFrom.value,
    date_to: dateTo.value,
    education_year: educationYear.value,
    min_absent_days: minAbsentDays.value
  }, {
    preserveState: true,
    preserveScroll: true
  })
}

const resetFilter = () => {
  studentName.value = ''
  classId.value = ''
  subjectId.value = ''
  warning.value = ''
  dateFrom.value = ''
  dateTo.value = ''
  minAbsentDays.value = ''
  educationYear.value = defaultEducationYear

  router.get(route('admin.student.report'), {}, {
    preserveState: false,
    preserveScroll: true
  })
}

// Open update modal
const openUpdateModal = () => {
  showModal.value = true
  updateComplete.value = false
  updateMessage.value = ''
  document.body.style.overflow = 'hidden'
}

// Close modal
const closeModal = () => {
  if (!isUpdating.value) {
    showModal.value = false
    updateProgress.value = 0
    updateMessage.value = ''
    updateComplete.value = false
    document.body.style.overflow = ''
  }
}

// Confirm and start update using Inertia
const confirmUpdate = () => {
  isUpdating.value = true
  updateProgress.value = 0
  updateMessage.value = 'دەستپێکردنی نوێکردنەوە...'
  
  // Simulate progress
  const progressInterval = setInterval(() => {
    if (updateProgress.value < 90) {
      updateProgress.value += 5
    }
  }, 300)
  
  // Use Inertia POST
  router.post(route('admin.student.report.update'), {}, {
    preserveScroll: true,
    onProgress: () => {
      if (updateProgress.value < 90) {
        updateProgress.value += 2
      }
    },
    onSuccess: () => {
      clearInterval(progressInterval)
      updateProgress.value = 100
      updateMessage.value = 'نوێکردنەوە بە سەرکەوتوویی تەواوبوو'
      updateComplete.value = true
      
      setTimeout(() => {
        isUpdating.value = false
        closeModal()
      }, 2000)
    },
    onError: (errors) => {
      clearInterval(progressInterval)
      isUpdating.value = false
      updateProgress.value = 0
      updateComplete.value = false
      updateMessage.value = 'هەڵەیەک ڕوویدا'
      console.error('Update error:', errors)
    }
  })
}

const exportQuery = () => {
  const params = new URLSearchParams()
  if (studentName.value) params.append('student_name', studentName.value)
  if (classId.value) params.append('class_id', classId.value)
  if (subjectId.value) params.append('subject_id', subjectId.value)
  if (warning.value) params.append('warning', warning.value)
  if (minAbsentDays.value) params.append('min_absent_days', minAbsentDays.value)
  if (dateFrom.value) params.append('date_from', dateFrom.value)
  if (dateTo.value) params.append('date_to', dateTo.value)
  if (educationYear.value) params.append('education_year', educationYear.value)
  return '?' + params.toString()
}

</script>

<template>
  <Layout>
    <div class="container" dir="rtl">
      <div class="py-4">
        <h2 class="text-lg md:text-2xl font-semibold text-gray-800 text-center leading-tight mb-4">
          تۆماری ئاگاداریەکانی خوێندکاران
        </h2>

        <!-- Update Modal -->
        <Teleport to="body">
          <Transition name="modal">
            <div 
              v-if="showModal" 
              class="fixed inset-0 z-[9999] overflow-y-auto"
              @click.self="closeModal"
            >
              <!-- Background overlay -->
              <Transition name="fade">
                <div 
                  v-if="showModal"
                  class="fixed inset-0  bg-opacity-75 backdrop-blur-sm transition-opacity"
                  @click="closeModal"
                ></div>
              </Transition>

              <!-- Modal container -->
              <div class="flex min-h-screen items-center justify-center p-4">
                <!-- Modal panel -->
                <Transition name="scale">
                  <div 
                    v-if="showModal"
                    class="relative z-[10000] w-full max-w-lg transform rounded-2xl bg-white text-right shadow-2xl transition-all"
                    @click.stop
                  >
                    <!-- Header -->
                    <div class="bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-4 rounded-t-2xl">
                      <div class="flex items-center justify-between">
                        <h3 class="text-xl font-bold text-white flex items-center gap-2">
                          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                          </svg>
                          نوێکردنەوەی داتاکان
                        </h3>
                        <button 
                          v-if="!isUpdating" 
                          @click="closeModal" 
                          class="text-white hover:text-gray-200 transition-colors rounded-full hover:bg-white hover:bg-opacity-20 p-1"
                        >
                          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                          </svg>
                        </button>
                      </div>
                    </div>

                    <!-- Body -->
                    <div class="bg-white px-6 py-8">
                      <!-- Confirmation Message -->
                      <div v-if="!isUpdating && !updateComplete" class="text-center">
                        <div class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-yellow-100 mb-4 animate-bounce-slow">
                          <svg class="h-10 w-10 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                          </svg>
                        </div>
                        <h4 class="text-xl font-bold text-gray-900 mb-3">دڵنیای؟</h4>
                        <p class="text-gray-700 mb-2 text-base">ئایا دڵنیای لە نوێکردنەوەی هەموو داتاکانی ڕاپۆرتی خوێندکاران؟</p>
                        <p class="text-sm text-gray-500">ئەم کردارە ڕەنگە چەند چرکەیەک بخایەنێت</p>
                      </div>

                      <!-- Progress -->
                      <div v-if="isUpdating" class="text-center">
                        <div class="mx-auto flex items-center justify-center h-24 w-24 mb-6">
                          <div class="relative">
                            <svg class="animate-spin h-24 w-24 text-blue-600" fill="none" viewBox="0 0 24 24">
                              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <div class="absolute inset-0 flex items-center justify-center">
                              <span class="text-lg font-bold text-blue-600">{{ updateProgress }}%</span>
                            </div>
                          </div>
                        </div>
                        
                        <div class="mb-6">
                          <div class="w-full bg-gray-200 rounded-full h-4 overflow-hidden shadow-inner">
                            <div 
                              class="bg-gradient-to-r from-blue-500 via-blue-600 to-blue-700 h-4 rounded-full transition-all duration-500 ease-out relative overflow-hidden"
                              :style="{ width: updateProgress + '%' }"
                            >
                              <div class="absolute inset-0 bg-white opacity-30 animate-shimmer"></div>
                            </div>
                          </div>
                        </div>
                        
                        <p class="text-gray-700 font-semibold text-lg mb-2">{{ updateMessage }}</p>
                        <p class="text-sm text-gray-500">تکایە چاوەڕێبە...</p>
                      </div>

                      <!-- Success -->
                      <div v-if="updateComplete" class="text-center">
                        <div class="mx-auto flex items-center justify-center h-20 w-20 rounded-full bg-green-100 mb-4 animate-success">
                          <svg class="h-12 w-12 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                          </svg>
                        </div>
                        <h4 class="text-xl font-bold text-green-600 mb-3">سەرکەوتوو بوو!</h4>
                        <p class="text-gray-700 text-base">{{ updateMessage }}</p>
                      </div>
                    </div>

                    <!-- Footer -->
                    <div v-if="!isUpdating && !updateComplete" class="bg-gray-50 px-6 py-4 flex flex-row-reverse gap-3 rounded-b-2xl">
                      <button
                        @click="confirmUpdate"
                        class="flex-1 sm:flex-none px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white font-bold rounded-lg hover:from-blue-700 hover:to-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-300 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105"
                      >
                        بەڵێ، تازەی بکەرەوە
                      </button>
                      <button
                        @click="closeModal"
                        class="flex-1 sm:flex-none px-6 py-3 bg-white text-gray-700 font-bold rounded-lg border-2 border-gray-300 hover:bg-gray-100 hover:border-gray-400 focus:outline-none focus:ring-4 focus:ring-gray-200 transition-all duration-200 transform hover:scale-105"
                      >
                        پاشگەزبوونەوە
                      </button>
                    </div>
                  </div>
                </Transition>
              </div>
            </div>
          </Transition>
        </Teleport>

        <!-- Filters Form -->
        <div class="mb-6 bg-white p-2 shadow-md rounded-lg">
          <div class="flex flex-wrap md:flex-nowrap items-center gap-2 mb-2">
            <select v-model="educationYear" @change="applyFilter"
                    class="border rounded px-2 py-1 w-full sm:w-44 text-sm sm:text-base">
              <option v-for="year in education_years" :key="year" :value="year">
                ساڵ : {{ year }}
              </option>
            </select>

            <input type="text" placeholder="ناوی خوێندکار" v-model="studentName"
                   class="px-2 py-1 border rounded-lg focus:ring-blue-500 focus:border-blue-500 w-[180px]" />

            <select v-model="classId"
                    class="px-2 py-1 border rounded-lg focus:ring-blue-500 focus:border-blue-500 w-[180px]">
              <option value="">قۆناغەکان</option>
              <option v-for="cls in classes" :key="cls.id" :value="cls.id" :hidden="cls.id === 10">
                {{ cls.class_name }}
              </option>
            </select>

            <select v-model="subjectId"
                    class="px-2 py-1 border rounded-lg focus:ring-blue-500 focus:border-blue-500 w-[280px]">
              <option value="">هەموو بابەتەکان</option>
              <option v-for="sub in filteredSubjects" :key="sub.id" :value="sub.id">
                {{ sub.name }} - {{ sub.grades.map(g => g.class_name).join(', ') }}
              </option>
            </select>

            <div class="flex items-center m-1 ml-4 gap-1 text-xs md:text-base">
              <label for="min_absent_days" class="text-gray-700 ml-1 font-medium whitespace-nowrap">#ڕۆژ:</label>
              <input type="number" id="min_absent_days" v-model="minAbsentDays"
                     class="px-2 py-1 border rounded-lg focus:ring-blue-500 focus:border-blue-500 w-20" />
            </div>

            <select v-model="warning" class="px-2 py-1 border rounded-lg w-[160px]">
              <option value="">هەموو ئاگاداریەکان</option>
              <option value="1">⚠️ ئاگاداری یەکەم</option>
              <option value="2">⚠️ ئاگاداری دووەم</option>
              <option value="3">⚠️ ئاگاداری سێیەم</option>
            </select>
          </div>

          <!-- Action Buttons -->
          <div class="flex flex-wrap md:flex-nowrap items-center gap-2">
            <button @click="applyFilter"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-1 m-1 px-3 rounded-lg transition-colors">
              فلتەرکردن
            </button>
            <button @click="resetFilter"
                    class="bg-gray-600 hover:bg-gray-700 text-white font-medium py-1 m-1 px-3 rounded-lg">
              ڕێکخستنەوە
            </button>

            <button 
              @click="openUpdateModal"
              class="bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white font-medium py-1 m-1 px-3 rounded-lg transition-all duration-200 shadow-md hover:shadow-lg flex items-center gap-1"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
              </svg>
              نوێکردنەوەی داتاکان
            </button>

            <a :href="route('admin.student.report.export', { ...props.filters, export: 'pdf' })" target="_blank"
               class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-1 m-1 px-3 rounded-lg">
              🖨️ چاپکردن
            </a>
            
            <a :href="route('student.report.export.excel') + exportQuery()"
               class="bg-green-600 hover:bg-green-700 text-white font-medium py-1 m-1 px-3 rounded-lg flex items-center gap-1">
              📥 Excel
            </a>
          </div>
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto bg-white shadow-md rounded-lg">
          <table class="w-full bg-white border border-gray-200">
            <thead>
              <tr class="bg-gray-600 text-right text-xs md:text-md text-white">
                <th class="px-3 py-3 border">ناوی خوێندکار</th>
                <th class="px-3 py-3 border">قۆناغ</th>
                <th class="px-2 py-3 border">بابەت</th>
                <th class="px-3 py-3 border">#نەهاتوو</th>
                <th class="px-2 py-3 border">بە کاژمێر</th>
                <th class="px-2 py-3 border">بە ڕۆژ</th>
                <th class="px-3 py-3 border">جۆری ئاگاداری</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="student in studentList" :key="student.id" class="border text-xs md:text-base text-right"
                :class="{ 'bg-gray-100': studentList.indexOf(student) % 2 === 0 }">
                <td class="px-3 py-3 border">{{ student.student?.name ?? 'N/A' }}</td>
                <td class="px-3 py-3 border">{{ student.class?.class_name?? 'N/A' }}</td>

                <td class="px-1 py-1 border text-xs">
                  {{ student.subjects ? student.subjects.split(',').slice(0, 3).join(', ') : '' }}
                  <span v-if="student.subjects && student.subjects.split(',').length > 3">...</span>
                </td>
                <td class="px-3 py-3 text-center border text-sm text-red-600 font-semibold">{{ student.absent_count ?? 0 }}</td>
                <td class="px-2 py-3 border text-red-600 text-sm font-semibold">{{ student.absent_hours ?? '0:00' }} کاژمێر</td>
                <td class="px-2 py-3 border text-red-600 text-sm font-semibold">{{ student.absent_days ?? 0 }} ڕۆژ</td>
                <td class="px-3 py-3 border text-xs">
                  <span v-if="student.warning_level == 1"
                    class="bg-blue-500 text-white px-2 text-xs py-1 rounded">⚠️ ئاگاداری یەکەم</span>
                  <span v-else-if="student.warning_level == 2"
                    class="bg-yellow-400 text-black px-2 text-xs py-1 rounded">⚠️ ئاگاداری دووەم</span>
                  <span v-else-if="student.warning_level == 3"
                    class="bg-red-400 text-white px-2 text-xs py-1 rounded">⚠️ ئاگاداری سێیەم</span>
                  <span v-else class="bg-green-500 text-white px-2 text-xs py-1 rounded">✔ ئاگاداری نییە</span>
                </td>
              </tr>
              <tr v-if="studentList.length === 0">
                <td colspan="8" class="text-center text-sm md:text-base py-4 text-gray-500">هیچ تۆمارێک نەدۆزراوەتەوە</td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Mobile Cards -->
        <div class="md:hidden flex flex-col gap-4">
          <div v-for="student in studentList" :key="student.id"
            class="bg-white shadow-lg rounded-xl p-4 border border-gray-200">
            <div class="flex justify-between items-center mb-2">
              <h3 class="font-semibold text-gray-800 text-base sm:text-lg">ناو: {{ student.student?.name ?? 'N/A' }}</h3>
              <span class="text-sm text-gray-500">{{ student.class?.class_name ?? 'N/A' }}</span>
            </div>

            <p class="text-gray-600 text-sm mb-1">
              بابەت: {{ student.subjects ? student.subjects.split(',').slice(0, 3).join(', ') : '' }}
              <span v-if="student.subjects && student.subjects.split(',').length > 3">...</span>
            </p>

            <div class="flex flex-wrap gap-2 mt-2">
              <p class="text-red-600 text-sm font-semibold bg-red-50 px-2 py-1 rounded">#نەهاتوو: {{ student.absent_count ?? 0 }}</p>
              <p class="text-red-600 text-sm font-semibold bg-red-50 px-2 py-1 rounded">کاژمێر: {{ student.absent_hours ?? '0:00' }}</p>
              <p class="text-red-600 text-sm font-semibold bg-red-50 px-2 py-1 rounded">ڕۆژ: {{ student.absent_days ?? 0 }}</p>
            </div>

            <div class="mt-3">
              <span v-if="student.warning_level == 1"
                class="bg-blue-500 text-white px-3 py-1 rounded-full text-xs font-medium">⚠️ ئاگاداری یەکەم</span>
              <span v-else-if="student.warning_level == 2"
                class="bg-yellow-400 text-black px-3 py-1 rounded-full text-xs font-medium">⚠️ ئاگاداری دووەم</span>
              <span v-else-if="student.warning_level == 3"
                class="bg-red-500 text-white px-3 py-1 rounded-full text-xs font-medium">⚠️ ئاگاداری سێیەم</span>
              <span v-else class="bg-green-500 text-white px-3 py-1 rounded-full text-xs font-medium">✔ ئاگاداری نییە</span>
            </div>
          </div>

          <div v-if="studentList.length === 0" class="text-center text-gray-500 py-4">
            هیچ تۆمارێک نەدۆزراوەتەوە
          </div>
        </div>

        <!-- Pagination -->
        <div class="m-4 px-5" v-html="pagination"></div>
      </div>
    </div>
  </Layout>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active {
  transition: opacity 0.3s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}

.scale-enter-active, .scale-leave-active {
  transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.scale-enter-from, .scale-leave-to {
  opacity: 0;
  transform: scale(0.8) translateY(-30px);
}

.modal-enter-active, .modal-leave-active {
  transition: opacity 0.3s ease;
}
.modal-enter-from, .modal-leave-to {
  opacity: 0;
}

@keyframes shimmer {
  0% { transform: translateX(-100%); }
  100% { transform: translateX(100%); }
}
.animate-shimmer {
  animation: shimmer 2s infinite;
}

@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
.animate-spin {
  animation: spin 1s linear infinite;
}

@keyframes bounce-slow {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-10px); }
}
.animate-bounce-slow {
  animation: bounce-slow 2s infinite;
}

@keyframes success {
  0% { transform: scale(0); opacity: 0; }
  50% { transform: scale(1.1); }
  100% { transform: scale(1); opacity: 1; }
}
.animate-success {
  animation: success 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
}
</style>
