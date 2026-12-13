<script setup>
import { ref, onMounted } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { usePage } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage()

onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

const props = defineProps({
  subjects: Object,
  teachers: Array,
  classes: Array,
  pagination: String,
  selectedTeacher: [Number, String],
  selectedClass: [Number, String],
})

// Reactive filter values
const selectedTeacher = ref(props.selectedTeacher || '')
const selectedClass = ref(props.selectedClass || '')

// Build query string for Link
const filterQuery = () => {
  const params = new URLSearchParams()
  if (selectedTeacher.value) params.append('teacher_id', selectedTeacher.value)
  if (selectedClass.value) params.append('class_id', selectedClass.value)
  return '?' + params.toString()
}

// Delete modal - FIXED
const showDeleteModal = ref(false)
const deleteId = ref(null)

// FIXED: Accept only the ID, not the route
function confirmDelete(id) { 
  deleteId.value = id
  showDeleteModal.value = true 
}

function closeModal() { 
  showDeleteModal.value = false 
}

// FIXED: Use router.delete with proper route
function deleteSubject() {
  if (!deleteId.value) return
  router.delete(route('subject.destroy', deleteId.value), { 
    preserveScroll: true,
    onSuccess: () => {
      showDeleteModal.value = false
      deleteId.value = null
    }
  })
}

const getClassName = (code) => {
  if (!code && code !== 0) return ''
  const cls = props.classes?.find(c => String(c.id) === String(code) || String(c.class_numeric) === String(code))
  return cls ? cls.class_name : ''
}
</script>

<template>
  <Layout>
    <div class="p-2" dir="rtl">
      <!-- Header + Actions -->
      <div class="flex flex-row items-center justify-between my-2">
        <h2 class="text-gray-700 text-xl md:text-2xl uppercase font-bold">بابەتەکان</h2>
        <div class="flex items-center gap-2">
          <Link :href="route('admin.quizzes.report')"
            class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs md:text-sm font-semibold py-2 px-3 md:px-4 flex items-center gap-1.5 rounded shadow transition"
            title="ڕاپۆرتی کویزەکان">
            <span>📊</span>
            <span>ڕاپۆرتی کویزەکان</span>
          </Link>
          <Link :href="route('subject.create')"
            class="bg-blue-700 hover:bg-blue-800 text-white text-sm md:text-base uppercase py-2 px-4 flex items-center rounded">
            <span class="text-lg md:text-xl">✚</span>
            <span class="font-semibold text-xs md:text-md"></span>
          </Link>
        </div>
      </div>

      <div class="mb-6 flex flex-wrap gap-4 text-sm md:text-base">
        <!-- Teacher Filter -->
        <select v-model="selectedTeacher" class="w-full md:w-48 px-2 py-2 border rounded-lg">
          <option value="">هەموو مامۆستا</option>
          <option v-for="teacher in props.teachers" :key="teacher.id" :value="teacher.id">
            {{ teacher.user.name }}
          </option>
        </select>

        <!-- Class Filter -->
        <select v-model="selectedClass" class="w-full md:w-48 px-2 py-2 border rounded-lg">
          <option value="">هەموو قۆناغەکان</option>
          <option v-for="cls in props.classes" :key="cls.id" :value="cls.id">
            {{ cls.class_name }}
          </option>
        </select>

        <!-- Filter & Reset Links -->
        <div class="flex gap-2">
          <Link :href="route('subject.index') + filterQuery()"
            class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
          فلتەرکردن
          </Link>
          <Link :href="route('subject.index')" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600">
          ڕێکخستنەوە
          </Link>
        </div>
      </div>

      <!-- TABLE FOR MD AND LARGER SCREENS -->
      <div class="hidden md:block bg-white rounded border-b-4 overflow-x-auto border-gray-300">
        <table class="w-full border-collapse">
          <thead class="bg-gray-600 text-white uppercase text-sm font-semibold">
            <tr>
              <th class="p-3 text-right">ناو</th>
              <th class="p-3 text-right">کۆد</th>
              <th class="p-3 text-right">مامۆستا</th>
              <th class="p-3 text-right">یەکە</th>
              <th class="p-3 text-right">ڕیزبەندی</th>
              <th class="p-3 text-right">وردەکاری</th>
              <th class="p-3 text-center">کردارەکان</th>
            </tr>
          </thead>
          <tbody class="text-gray-700 text-sm">
            <tr v-if="subjects?.data?.length" v-for="subject in subjects.data" :key="subject.id"
              class="border-t border-gray-300">
              <td class="p-3 font-semibold">{{ subject.name }}</td>
              <td class="p-3 font-semibold">
                {{ subject.subject_code }}
                <span v-if="getClassName(subject.subject_code)" class="text-gray-500 text-xs font-normal">
                  ({{ getClassName(subject.subject_code) }})
                </span>
              </td>

              <td class="p-3 font-semibold">
                {{ subject.teacher?.user?.name ?? 'بەبێ مامۆستا' }}
              </td> 
              <td class="p-3 font-semibold">
                {{ subject.sub_unit ?? 0 }}
              </td>
              <td class="p-3 font-semibold">
                {{ subject.sort ?? 0 }}
              </td>

              <td class="p-3 font-semibold">{{ subject.description }}</td>

              <td class="p-3 font-semibold flex justify-center space-x-2">
                <Link :href="route('subject.edit', { subject: subject.id })"
                  class="bg-green-600 text-white p-1 rounded text-sm">✏️</Link>
                <!-- FIXED: Pass only subject.id -->
                <button @click="confirmDelete(subject.id)"
                  class="bg-red-500 text-white px-1 rounded text-sm">🗑️</button>
                <Link :href="route('subject.show', { subject: subject.id })"
                  class="p-1 text-white text-xs md:text-sm rounded-sm mx-1 bg-blue-600 hover:bg-blue-700 transition duration-300">
                📊ئامار
                </Link>
                <Link :href="route('admin.subject.quizzes', { subject: subject.id })"
                  class="p-1 px-2 text-black text-xs md:text-sm rounded-sm mx-1 bg-yellow-500 hover:bg-yellow-700 transition duration-300"
                  target="_blank">
                📝کویزەکان
                </Link>

              </td>
            </tr>

            <!-- Empty state -->
            <tr v-else>
              <td colspan="8" class="text-center p-4 bg-blue-200 text-yellow-800 rounded-lg">
                هیچ بابەتێک نەدۆزرایەوە
              </td>
            </tr>
          </tbody>

        </table>
      </div>

      <!-- MOBILE VIEW: CARD LAYOUT -->
      <div class="md:hidden">
        <div v-if="subjects?.data?.length">
          <div v-for="subject in subjects.data" :key="subject.id" class="bg-white shadow-md rounded-lg p-4 mb-4">
            <p class="font-semibold text-gray-700">ناو: {{ subject.name }}</p>
            <p class="text-gray-600">مامۆستا: {{ subject.teacher?.user?.name }}</p>
            <p class="text-gray-600">
              کۆدی بابەت: {{ subject.subject_code }}
              <span v-if="getClassName(subject.subject_code)">({{ getClassName(subject.subject_code) }})</span>
            </p>
            <p class="text-gray-600">یەکە: {{ subject.sub_unit }}</p>
            <p class="text-gray-600">وردەکاری: {{ subject.description }}</p>
            <div class="flex justify-end mt-2 space-x-2">
              <Link :href="route('subject.edit', { subject: subject.id })" class="p-1 text-white text-xs md:text-sm rounded-sm mx-1 bg-green-600 hover:bg-green-700 transition duration-300">✏️</Link>

              <!-- FIXED: Pass only subject.id -->
              <button @click="confirmDelete(subject.id)"
                class="bg-red-600 text-white px-1 rounded text-sm">🗑️</button>
              <Link :href="route('subject.show', { subject: subject.id })"
                class="p-1 text-white text-xs md:text-sm rounded-sm mx-1 bg-blue-600 hover:bg-blue-700 transition duration-300">
              📊ئامار
              </Link>
              <Link :href="route('admin.subject.quizzes', { subject: subject.id })"
                class="p-1 px-2 text-black text-xs md:text-sm rounded-sm mx-1 bg-yellow-500 hover:bg-yellow-700 transition duration-300"
                target="_blank">
              📝کویزەکان
              </Link>

            </div>
          </div>
        </div>

        <div v-else class="bg-yellow-100 text-yellow-800 p-4 rounded-lg shadow-md text-center">
          هیچ بابەتێک نەدۆزرایەوە
        </div>

      </div>

      <!-- Pagination -->
      <div class="mt-2" v-html="props.pagination"></div>

      <!-- Delete Confirmation Modal -->
      <div v-if="showDeleteModal" class="fixed inset-0 flex items-center justify-center shadow-lg bg-opacity-50 p-4">
        <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
          <h2 class="text-lg font-semibold text-gray-800 mb-4">دڵنیاکردنەوەی سڕینەوە</h2>
          <p class="text-sm text-gray-600">ئایا دڵنیای کە دەتەوێت ئەم بابەتە بسڕیتەوە؟</p>
          <div class="mt-4 flex justify-end space-x-2">
            <button @click="closeModal" class="px-4 py-2 bg-gray-300 rounded text-gray-700">پاشگەستبوونەوە</button>
            <!-- FIXED: Changed from deletesubject to deleteSubject -->
            <button @click="deleteSubject" class="px-4 py-2 bg-red-600 text-white rounded">سڕینەوە</button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
