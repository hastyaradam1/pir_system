<script setup>
import { onMounted, ref, watch } from 'vue'
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const props = defineProps({
  failMarks: Array,
  subjects: Array,
  teachers: Array,
  years: Array,
  filter: Object,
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

const filters = ref({
  subject_id: props.filter?.subject_id || '',
  teacher_id: props.filter?.teacher_id || '',
  education_year: props.filter?.education_year || '',
})

const applyFilters = () => {
  Inertia.get(route('admin.fail_subjects.add_marks'), filters.value, { preserveState: true })
}

const form = useForm({
  marks: []
})

// Initialize form marks when failMarks changes
watch(() => props.failMarks, (newMarks) => {
  form.marks = newMarks.map(m => ({
    id: m.id,
    student_name: m.student?.name,
    subject_name: m.subject?.name,
    grade_name: m.grade?.class_name || m.student?.class?.class_name || '-',
    n_kotay_sal: m.n_kotay_sal || 0,
    nmray_xwly_2: m.nmray_xwly_2 || 0,
    final_mark: m.final_mark || 0,
  }))
}, { immediate: true })

const calculateFinal = (markIndex) => {
  const m = form.marks[markIndex]
  const kotaySal = Number(m.n_kotay_sal || 0)
  const xwly2 = Number(m.nmray_xwly_2 || 0)
  const hasXwly2 = Number(m.nmray_xwly_2 || 0) > 0

  if (hasXwly2) {
    m.final_mark = xwly2 > 100 ? 100 : xwly2
  } else {
    m.final_mark = kotaySal > 100 ? 100 : kotaySal
  }
}

const submit = () => {
  form.post(route('admin.fail_subjects.store_marks'), {
    preserveScroll: true,
  })
}

const getSubjectGrades = (subject) => {
  if (!subject.grades || subject.grades.length === 0) return 'بێ قۆناغ'
  return subject.grades.map(g => g.class_name).join('، ')
}
</script>

<template>
  <Layout>
    <div class="container mx-auto px-2 md:px-4 py-4" dir="rtl">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-2">
        <h2 class="text-lg sm:text-xl md:text-2xl font-bold text-gray-800">📝 تۆمارکردنی نمرەی بابەتە کەوتووەکان</h2>
        <Link :href="route('admin.fail_subjects.index')" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded shadow transition">
          ↩️ گەڕانەوە
        </Link>
      </div>

      <!-- Filters -->
      <div class="mb-4 bg-white p-4 rounded shadow border border-gray-100">
        <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
          <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">📚 بابەت</label>
            <select v-model="filters.subject_id" class="w-full border rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
              <option value="">هەموو بابەتەکان</option>
              <option v-for="subject in subjects" :key="subject.id" :value="subject.id">
                {{ subject.name }} - قۆناغ ( {{ getSubjectGrades(subject) }} )
              </option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">👨‍🏫 مامۆستا</label>
            <select v-model="filters.teacher_id" class="w-full border rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
              <option value="">هەموو مامۆستایان</option>
              <option v-for="teacher in teachers" :key="teacher.id" :value="teacher.id">{{ teacher.user?.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-600 mb-1">📅 ساڵ</label>
            <select v-model="filters.education_year" class="w-full border rounded px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500">
              <option value="">هەموو ساڵەکان</option>
              <option v-for="year in years" :key="year.education_year" :value="year.education_year">{{ year.education_year }}</option>
            </select>
          </div>
          <div class="flex items-end">
            <button type="submit" class="w-full bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700 text-sm font-semibold transition">
              🔍 گەڕان
            </button>
          </div>
        </form>
      </div>

      <div v-if="form.marks.length === 0" class="bg-white p-8 text-center text-gray-500 rounded shadow">
        هیچ بابەتێکی کەوتوو نەدۆزرایەوە بۆ ئەم فلتەرە. تکایە سەرەتا بابەت زیاد بکە.
      </div>

      <div v-else class="bg-white rounded shadow overflow-hidden">
        <form @submit.prevent="submit">
          <div class="overflow-x-auto">
            <table class="w-full border-collapse border text-sm text-center">
              <thead class="bg-gray-700 text-white">
                <tr>
                  <th class="border px-2 py-3 w-10">#</th>
                  <th class="border px-4 py-3">👤 خوێندکار</th>
                  <th class="border px-4 py-3">📚 بابەت</th>
                  <th class="border px-4 py-3 w-32">🏫 قۆناغ</th>
                  <th class="border px-2 py-3 w-24">نمرەی کۆتایی ساڵ</th>
                  <th class="border px-2 py-3 w-24 bg-orange-800">خولی دووەم</th>
                  <th class="border px-2 py-3 w-24 bg-green-800">نمرەی کۆتایی</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(mark, index) in form.marks" :key="mark.id" class="hover:bg-blue-50" :class="{ 'bg-gray-50': index % 2 === 0 }">
                  <td class="border px-2 py-2">{{ index + 1 }}</td>
                  <td class="border px-4 py-2 font-semibold">{{ mark.student_name }}</td>
                  <td class="border px-4 py-2">{{ mark.subject_name }}</td>
                  <td class="border px-4 py-2 text-blue-700 font-medium">{{ mark.grade_name }}</td>
                  
                  <td class="border px-2 py-2">
                    <input v-model="mark.n_kotay_sal" @input="calculateFinal(index)" type="number" min="0" max="100" class="w-full border rounded px-2 py-1 text-center focus:ring-2 focus:ring-blue-500" />
                  </td>

                  <td class="border px-2 py-2 bg-orange-50">
                    <input v-model="mark.nmray_xwly_2" @input="calculateFinal(index)" type="number" min="0" max="100" class="w-full border border-orange-300 rounded px-2 py-1 text-center font-semibold text-orange-800 focus:ring-2 focus:ring-orange-500" />
                  </td>

                  <td class="border px-2 py-2 bg-green-50">
                    <input v-model="mark.final_mark" type="number" step="0.1" readonly class="w-full border border-green-300 rounded px-2 py-1 text-center font-bold text-green-800 bg-gray-100 cursor-not-allowed focus:outline-none" />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div class="p-4 bg-gray-50 flex justify-end">
            <button type="submit" :disabled="form.processing" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded shadow transition disabled:opacity-50 flex items-center gap-2">
              <span v-if="form.processing">لە پەیوەندیکردندایە...</span>
              <span v-else>💾 پاشەکەوتکردنی نمرەکان</span>
            </button>
          </div>
        </form>
      </div>

    </div>
  </Layout>
</template>
