<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import { usePage } from '@inertiajs/vue3'

const page = usePage()

onMounted(() => {
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
  if (page.props.flash?.success) toast.success(page.props.flash.success)
})

const props = defineProps({
  settings: Object,
  flash: Object,
})

// Ensure format is correct (YYYY-MM-DDTHH:mm)
const formatDatetimeLocal = (datetime) => {
  if (!datetime) return ''
  const date = new Date(datetime)
  if (isNaN(date.getTime())) return ''
  
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  const hours = String(date.getHours()).padStart(2, '0')
  const minutes = String(date.getMinutes()).padStart(2, '0')
  
  return `${year}-${month}-${day}T${hours}:${minutes}`
}

const form = useForm({
  allowed_days: props.settings?.allowed_days || [],
  start_hour: props.settings?.start_hour || '08:00',
  end_hour: props.settings?.end_hour || '14:00',
  student_login: props.settings?.student_login || 0,
  single_lesson_duration: props.settings?.single_lesson_duration || 40,
  double_lesson_duration: props.settings?.double_lesson_duration || 90,
  period_start: formatDatetimeLocal(props.settings?.period_start),
  period_end: formatDatetimeLocal(props.settings?.period_end),
  allow_rozhana_s1: !!(props.settings?.allow_rozhana_s1 ?? 1),
  allow_practically_s1: !!(props.settings?.allow_practically_s1 ?? 1),
  allow_theory_s1: !!(props.settings?.allow_theory_s1 ?? 1),
  allow_rozhana_s2: !!(props.settings?.allow_rozhana_s2 ?? 1),
  allow_practically_s2: !!(props.settings?.allow_practically_s2 ?? 1),
  allow_theory_s2: !!(props.settings?.allow_theory_s2 ?? 1),
  allow_teacher_exam_papers: !!(props.settings?.allow_teacher_exam_papers ?? 1),
  allow_student_show_marks: !!(props.settings?.allow_student_show_marks ?? 1),
  allow_student_show_results: !!(props.settings?.allow_student_show_results ?? 1),
  season: props.settings?.season || 's1',
  feedbackSeason: props.settings?.feedbackSeason || 's1',
  manager: props.settings?.manager || '',
  signature_image: null,
})

const handleImageUpload = (e) => {
  form.signature_image = e.target.files[0];
}

const studentLoginChecked = computed({
  get() {
    return form.student_login === 1
  },
  set(value) {
    form.student_login = value ? 1 : 0
  }
})

const formattedStartDate = ref("")
const formattedEndDate = ref("")

function updateFormattedStartDate() {
  const date = new Date(form.period_start)
  if (!isNaN(date.getTime()) && form.period_start) {
    const day = ("0" + date.getDate()).slice(-2)
    const month = ("0" + (date.getMonth() + 1)).slice(-2)
    const year = date.getFullYear()
    const hours = ("0" + date.getHours()).slice(-2)
    const minutes = ("0" + date.getMinutes()).slice(-2)
    formattedStartDate.value = `ڕۆژی ${day} - مانگی ${month} - ساڵی ${year} - کاتژمێر ${hours}:${minutes}`
  } else {
    formattedStartDate.value = ""
  }
}

function updateFormattedEndDate() {
  const date = new Date(form.period_end)
  if (!isNaN(date.getTime()) && form.period_end) {
    const day = ("0" + date.getDate()).slice(-2)
    const month = ("0" + (date.getMonth() + 1)).slice(-2)
    const year = date.getFullYear()
    const hours = ("0" + date.getHours()).slice(-2)
    const minutes = ("0" + date.getMinutes()).slice(-2)
    formattedEndDate.value = `ڕۆژی ${day} - مانگی ${month} - ساڵی ${year} - کاتژمێر ${hours}:${minutes}`
  } else {
    formattedEndDate.value = ""
  }
}

watch(() => form.period_start, updateFormattedStartDate, { immediate: true })
watch(() => form.period_end, updateFormattedEndDate, { immediate: true })

const dayNames = ['یەکشەممە', 'دووشەممە', 'سێشەممە', 'چوارشەممە', 'پێنجشەممە', 'هەینی', 'شەممە']

const toggleAllPermissions = (value) => {
  form.allow_rozhana_s1 = value
  form.allow_practically_s1 = value
  form.allow_theory_s1 = value
  form.allow_rozhana_s2 = value
  form.allow_practically_s2 = value
  form.allow_theory_s2 = value
}

const submitForm = () => {
  form.transform((data) => ({
    ...data,
    allow_rozhana_s1: data.allow_rozhana_s1 ? 1 : 0,
    allow_practically_s1: data.allow_practically_s1 ? 1 : 0,
    allow_theory_s1: data.allow_theory_s1 ? 1 : 0,
    allow_rozhana_s2: data.allow_rozhana_s2 ? 1 : 0,
    allow_practically_s2: data.allow_practically_s2 ? 1 : 0,
    allow_theory_s2: data.allow_theory_s2 ? 1 : 0,
    allow_teacher_exam_papers: data.allow_teacher_exam_papers ? 1 : 0,
    allow_student_show_marks: data.allow_student_show_marks ? 1 : 0,
    allow_student_show_results: data.allow_student_show_results ? 1 : 0,
    manager: data.manager,
    signature_image: data.signature_image,
    _method: 'put'
  })).post(route('admin.settings.update'), {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('ڕێکخستنەکان بە سەرکەوتوویی نوێکرانەوە')
    },
    onError: (errors) => {
      console.log('Errors:', errors)
      toast.error('هەڵە ڕویدا! تکایە دوبارە هەوڵ بدە')
    }
  })
}
</script>

<template>
  <Layout>
    <div class="max-w-6xl mt-2 mx-auto px-2 md:px-4 lg:px-6 py-4" dir="rtl">
      <div class="bg-white p-4 md:p-8 rounded-xl shadow-xl border border-gray-100">
        <h2 class="text-lg md:text-2xl text-center font-bold text-gray-800 mb-8 border-b-2 border-blue-200 pb-4">
          ⚙️ ڕێکخستنەکانی سیستەمی پەیمانگەی ڕانیەی ناحکومی
        </h2>

        <form @submit.prevent="submitForm" class="space-y-8">
          <!-- Date and Time Section -->
          <div class="bg-gradient-to-br from-blue-50 to-indigo-50 p-4 md:p-6 rounded-xl border border-blue-100 shadow-sm">
            <h3 class="text-base md:text-lg font-bold text-gray-800 mb-6 flex items-center gap-2">
              <span>📅</span> دەستکاریکردنی نمرەکان (بەروار و کات)
            </h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="bg-white p-4 rounded-lg border-2 border-green-200 shadow-sm">
                <label class="block font-bold text-green-800 mb-2">🟢 کاتی دەستپێکردن</label>
                <input type="datetime-local" v-model="form.period_start" 
                       class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-4 focus:ring-green-100 focus:border-green-400 transition-all outline-none" required>
                <p v-if="form.errors.period_start" class="text-red-500 text-xs mt-2">⚠️ {{ form.errors.period_start }}</p>
                <div v-if="formattedStartDate" class="mt-3 text-xs md:text-sm text-green-700 bg-green-50 px-3 py-2 rounded-md font-medium border border-green-100">
                  ✓ {{ formattedStartDate }}
                </div>
              </div>

              <div class="bg-white p-4 rounded-lg border-2 border-red-200 shadow-sm">
                <label class="block font-bold text-red-800 mb-2">🔴 کاتی کۆتایی</label>
                <input type="datetime-local" v-model="form.period_end" 
                       class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:ring-4 focus:ring-red-100 focus:border-red-400 transition-all outline-none" required>
                <p v-if="form.errors.period_end" class="text-red-500 text-xs mt-2">⚠️ {{ form.errors.period_end }}</p>
                <div v-if="formattedEndDate" class="mt-3 text-xs md:text-sm text-red-700 bg-red-50 px-3 py-2 rounded-md font-medium border border-red-100">
                  ✓ {{ formattedEndDate }}
                </div>
              </div>
            </div>
          </div>

          <!-- Teacher Permissions Section -->
          <div class="bg-white p-4 md:p-6 rounded-xl border border-purple-100 shadow-sm bg-purple-50/30">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
              <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <span>🔐</span> ڕێگەپێدانی دەستکاری بۆ مامۆستایان
              </h3>
              <div class="flex gap-2 w-full md:w-auto">
                <button type="button" @click="toggleAllPermissions(true)" class="flex-1 md:flex-none bg-green-600 hover:bg-green-700 text-white text-xs md:text-sm font-bold px-4 py-2 rounded-lg shadow-sm transition-colors">🔓 کردنەوەی هەموویان</button>
                <button type="button" @click="toggleAllPermissions(false)" class="flex-1 md:flex-none bg-red-600 hover:bg-red-700 text-white text-xs md:text-sm font-bold px-4 py-2 rounded-lg shadow-sm transition-colors">🔒 داخستنی هەموویان</button>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- S1 -->
              <div class="bg-white p-5 rounded-xl border border-green-100 shadow-sm">
                <h4 class="font-black text-green-700 mb-4 pb-2 border-b border-green-50">📝 خولی یەکەم</h4>
                <div class="space-y-3">
                  <div v-for="(val, key) in {rozhana: 'ڕۆژانە', practically: 'پراکتیکی', theory: 'تیۆری'}" :key="key" 
                       @click="form['allow_'+key+'_s1'] = !form['allow_'+key+'_s1']"
                       class="flex items-center justify-between p-3 rounded-lg border transition-all cursor-pointer select-none"
                       :class="form['allow_'+key+'_s1'] ? 'bg-green-50 border-green-200' : 'bg-gray-50 border-gray-200 opacity-75'">
                    <div class="flex items-center gap-3">
                      <input type="checkbox" v-model="form['allow_'+key+'_s1']" @click.stop class="w-5 h-5 accent-green-600">
                      <span class="font-bold text-gray-700">{{ val }}</span>
                    </div>
                    <span class="text-[10px] md:text-xs font-bold px-2 py-1 rounded shadow-sm" :class="form['allow_'+key+'_s1'] ? 'bg-green-600 text-white' : 'bg-red-500 text-white'">
                      {{ form['allow_'+key+'_s1'] ? '✓ کراوە' : '✗ داخراوە' }}
                    </span>
                  </div>
                </div>
              </div>

              <!-- S2 -->
              <div class="bg-white p-5 rounded-xl border border-orange-100 shadow-sm">
                <h4 class="font-black text-orange-700 mb-4 pb-2 border-b border-orange-50">📝 خولی دووەم</h4>
                <div class="space-y-3">
                  <div v-for="(val, key) in {rozhana: 'ڕۆژانە', practically: 'پراکتیکی', theory: 'تیۆری'}" :key="key" 
                       @click="form['allow_'+key+'_s2'] = !form['allow_'+key+'_s2']"
                       class="flex items-center justify-between p-3 rounded-lg border transition-all cursor-pointer select-none"
                       :class="form['allow_'+key+'_s2'] ? 'bg-orange-50 border-orange-200' : 'bg-gray-50 border-gray-200 opacity-75'">
                    <div class="flex items-center gap-3">
                      <input type="checkbox" v-model="form['allow_'+key+'_s2']" @click.stop class="w-5 h-5 accent-orange-600">
                      <span class="font-bold text-gray-700">{{ val }}</span>
                    </div>
                    <span class="text-[10px] md:text-xs font-bold px-2 py-1 rounded shadow-sm" :class="form['allow_'+key+'_s2'] ? 'bg-green-600 text-white' : 'bg-red-500 text-white'">
                      {{ form['allow_'+key+'_s2'] ? '✓ کراوە' : '✗ داخراوە' }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Exam Papers Access for Teachers -->
            <div class="mt-6 bg-white p-5 rounded-xl border border-sky-100 shadow-sm">
              <div
                @click="form.allow_teacher_exam_papers = !form.allow_teacher_exam_papers"
                class="flex items-center justify-between gap-4 p-3.5 rounded-lg border transition-all cursor-pointer select-none"
                :class="form.allow_teacher_exam_papers ? 'bg-sky-50 border-sky-200' : 'bg-gray-50 border-gray-200 opacity-75'"
              >
                <div class="flex items-center gap-3">
                  <input
                    type="checkbox"
                    v-model="form.allow_teacher_exam_papers"
                    @click.stop
                    class="w-5 h-5 accent-sky-600"
                  />
                  <div>
                    <span class="font-bold text-gray-800 block text-base">📄 دروستکردن و دەستکاریکردنی پرسیاری تاقیکردنەوە</span>
                    <span class="text-sm text-gray-600 mt-0.5 block">کردنەوە یان داخستنی بەشی دانانی ئەسیلە بۆ سەرجەم مامۆستایان</span>
                  </div>
                </div>
                <span
                  class="text-xs font-bold px-3 py-1 rounded-full shadow-sm shrink-0"
                  :class="form.allow_teacher_exam_papers ? 'bg-green-600 text-white' : 'bg-red-500 text-white'"
                >
                  {{ form.allow_teacher_exam_papers ? '✓ کراوە' : '✗ داخراوە' }}
                </span>
              </div>
            </div>
          </div>

          <!-- Season Selection -->
          <div class="bg-white p-6 rounded-xl border border-blue-100 shadow-sm">
            <h3 class="text-lg font-bold text-gray-800 mb-4">🏫 وەرزی خوێندن:</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 max-w-2xl">
              <label class="flex items-center gap-3 p-4 border-2 rounded-xl cursor-pointer transition-all"
                     :class="form.season === 's1' ? 'bg-blue-600 border-blue-600 text-white' : 'bg-gray-50 border-gray-100 hover:border-blue-200'">
                <input type="radio" v-model="form.season" value="s1" class="hidden">
                <div class="w-6 h-6 rounded-full border-2 flex items-center justify-center" :class="form.season === 's1' ? 'border-white' : 'border-gray-300'">
                  <div v-if="form.season === 's1'" class="w-3 h-3 bg-white rounded-full"></div>
                </div>
                <span class="font-bold">وەرزی یەکەم</span>
              </label>
              <label class="flex items-center gap-3 p-4 border-2 rounded-xl cursor-pointer transition-all"
                     :class="form.season === 's2' ? 'bg-blue-600 border-blue-600 text-white' : 'bg-gray-50 border-gray-100 hover:border-blue-200'">
                <input type="radio" v-model="form.season" value="s2" class="hidden">
                <div class="w-6 h-6 rounded-full border-2 flex items-center justify-center" :class="form.season === 's2' ? 'border-white' : 'border-gray-300'">
                  <div v-if="form.season === 's2'" class="w-3 h-3 bg-white rounded-full"></div>
                </div>
                <span class="font-bold">وەرزی دووەم</span>
              </label>
            </div>
          </div>


          <!-- feedbackSeason Selection -->
          <div class="bg-white p-6 rounded-xl border border-green-100 shadow-sm">
            <h3 class="text-lg font-bold text-gray-800 mb-4">📊 وەرزی فیدباک:</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 max-w-2xl">
              <label class="flex items-center gap-3 p-4 border-2 rounded-xl cursor-pointer transition-all"
                     :class="form.feedbackSeason === 's1' ? 'bg-green-600 border-green-600 text-white' : 'bg-gray-50 border-gray-100 hover:border-green-200'">
                <input type="radio" v-model="form.feedbackSeason" value="s1" class="hidden">
                <div class="w-6 h-6 rounded-full border-2 flex items-center justify-center" :class="form.feedbackSeason === 's1' ? 'border-white' : 'border-gray-300'">
                  <div v-if="form.feedbackSeason === 's1'" class="w-3 h-3 bg-white rounded-full"></div>
                </div>
                <span class="font-bold">وەرزی یەکەم</span>
              </label>
              <label class="flex items-center gap-3 p-4 border-2 rounded-xl cursor-pointer transition-all"
                     :class="form.feedbackSeason === 's2' ? 'bg-green-600 border-green-600 text-white' : 'bg-gray-50 border-gray-100 hover:border-green-200'">
                <input type="radio" v-model="form.feedbackSeason" value="s2" class="hidden">
                <div class="w-6 h-6 rounded-full border-2 flex items-center justify-center" :class="form.feedbackSeason === 's2' ? 'border-white' : 'border-gray-300'">
                  <div v-if="form.feedbackSeason === 's2'" class="w-3 h-3 bg-white rounded-full"></div>
                </div>
                <span class="font-bold">وەرزی دووەم</span>
              </label>
              <label class="flex items-center gap-3 p-4 border-2 rounded-xl cursor-pointer transition-all"
                     :class="form.feedbackSeason === 'final' ? 'bg-green-600 border-green-600 text-white' : 'bg-gray-50 border-gray-100 hover:border-blue-200'">
                <input type="radio" v-model="form.feedbackSeason" value="final" class="hidden">
                <div class="w-6 h-6 rounded-full border-2 flex items-center justify-center" :class="form.feedbackSeason === 'final' ? 'border-white' : 'border-gray-300'">
                  <div v-if="form.feedbackSeason === 'final'" class="w-3 h-3 bg-white rounded-full"></div>
                </div>
                <span class="font-bold">کۆتایی وەرز </span>
              </label>
            </div>
          </div>









          <!-- Attendance Days -->
          <div class="bg-gray-50 p-4 md:p-6 rounded-xl border border-gray-200">
            <label class="block text-gray-800 font-bold mb-4">🗓️ ئەو ڕۆژانە کە ئامادەبوونی خوێندکاران وەردەگیرێت</label>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-2">
              <div v-for="(day, i) in dayNames" :key="i" 
                   @click="form.allowed_days.includes(i) ? form.allowed_days = form.allowed_days.filter(d => d !== i) : form.allowed_days.push(i)"
                   class="flex flex-col items-center p-3 border rounded-xl transition-all cursor-pointer select-none"
                   :class="form.allowed_days.includes(i) ? 'bg-blue-600 text-white border-blue-600 shadow-md' : 'bg-white text-gray-600 border-gray-200 hover:border-blue-300'">
                <span class="text-xs md:text-sm font-bold">{{ day }}</span>
                <input type="checkbox" :value="i" v-model="form.allowed_days" @click.stop class="mt-2 w-4 h-4 accent-blue-200">
              </div>
            </div>
          </div>

          <!-- School Hours & Durations -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-6">
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-gray-700 font-bold mb-2">⏳ دەستپێکردنی دەوام</label>
                  <input type="time" v-model="form.start_hour" class="w-full p-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 outline-none">
                </div>
                <div>
                  <label class="block text-gray-700 font-bold mb-2">⏰ کۆتایی دەوام</label>
                  <input type="time" v-model="form.end_hour" class="w-full p-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 outline-none">
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-gray-700 font-bold mb-2">📚 وانەی تاک</label>
                <select v-model="form.single_lesson_duration" class="w-full p-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 outline-none">
                  <option value="35">35 خولەک</option>
                  <option value="40">40 خولەک</option>
                </select>
              </div>
              <div>
                <label class="block text-gray-700 font-bold mb-2">📚 وانەی دەمجکراو</label>
                <select v-model="form.double_lesson_duration" class="w-full p-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 outline-none">
                  <option value="75">75 خولەک</option>
                  <option value="70">70 خولەک</option>
                  <option value="90">90 خولەک</option>
                </select>
              </div>
            </div>
          </div>

          <!-- Student Access Permissions -->
          <div class="bg-gray-50 p-4 md:p-6 rounded-xl border border-gray-100">
            <h3 class="text-lg font-bold text-gray-800 mb-6">👤 ڕێگەپێدانەکانی خوێندکار</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
              <div v-for="(label, key) in { student_login: 'چوونەژوورەوەی خوێندکار', allow_student_show_results: 'بینینی کارت', allow_student_show_marks: 'بینینی نمرەی وەرزەکان' }" 
                   :key="key"
                   @click="key === 'student_login' ? (studentLoginChecked = !studentLoginChecked) : (form[key] = !form[key])"
                   class="p-4 rounded-xl border-2 transition-all cursor-pointer select-none flex flex-col items-center text-center gap-3"
                   :class="(key === 'student_login' ? studentLoginChecked : form[key]) ? 'bg-blue-50 border-blue-200 shadow-sm' : 'bg-white border-gray-100 opacity-60'">
                <div class="flex items-center gap-3">
                  <input type="checkbox" v-model="form[key]" v-if="key !== 'student_login'" @click.stop class="w-6 h-6 accent-blue-600">
                  <input type="checkbox" v-model="studentLoginChecked" v-else @click.stop class="w-6 h-6 accent-blue-600">
                  <span class="font-bold text-gray-800 text-sm md:text-base">{{ label }}</span>
                </div>
                <span class="text-xs font-bold px-3 py-1 rounded-full border shadow-inner"
                      :class="(key === 'student_login' ? studentLoginChecked : form[key]) ? 'bg-green-100 text-green-700 border-green-200' : 'bg-red-100 text-red-700 border-red-200'">
                  {{ (key === 'student_login' ? studentLoginChecked : form[key]) ? '✓ چالاک کراوە' : '✗ ناچالاک کراوە' }}
                </span>
              </div>
            </div>
          </div>

          <!-- Manager & Signature -->
          <div class="bg-white p-6 rounded-xl border border-indigo-100 shadow-sm">
            <h3 class="text-lg font-bold text-gray-800 mb-4">✍️ بەڕێوەبەر و واژوو</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-gray-700 font-bold mb-2">ناوی بەڕێوەبەر</label>
                <input type="text" v-model="form.manager" class="w-full p-3 border-2 border-gray-200 rounded-lg focus:border-indigo-500 outline-none" placeholder="ناوی بەڕێوەبەر بنووسە...">
              </div>
              <div>
                <label class="block text-gray-700 font-bold mb-2">وێنەی واژوو</label>
                <input type="file" @change="handleImageUpload" accept="image/*" class="w-full p-2 border-2 border-gray-200 rounded-lg focus:border-indigo-500 outline-none">
                <div v-if="props.settings?.signature_image" class="mt-2">
                  <img :src="'/storage/' + props.settings.signature_image" alt="Signature" class="h-16 object-contain border rounded p-1">
                </div>
              </div>
            </div>
          </div>

          <!-- Footer Action -->
          <div class="pt-6 border-t border-gray-100">
            <button type="submit" :disabled="form.processing" 
                    class="w-full md:w-auto px-12 py-4 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-black text-lg transition-all shadow-lg hover:shadow-blue-200 disabled:opacity-50 active:scale-95 flex items-center justify-center gap-2 mx-auto">
              <span v-if="form.processing" class="animate-spin text-xl">⏳</span>
              <span>{{ form.processing ? 'چاوەڕوانبە...' : '💾 نوێکردنەوە' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>
  </Layout>
</template>

<style scoped>
/* Optional: Customizing scrollbar for better appearance in RTL and nested elements */
::-webkit-scrollbar {
  width: 6px;
  height: 6px;
}
::-webkit-scrollbar-thumb {
  background: #cbd5e1;
  border-radius: 10px;
}
::-webkit-scrollbar-track {
  background: transparent;
}
</style>