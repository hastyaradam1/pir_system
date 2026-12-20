<script setup>
import { ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import 'vue3-toastify/dist/index.css'
import { onMounted } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'

const page = usePage()

onMounted(() => {
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success)
  }
  if (page.props.flash?.errors) {
    toast.error(page.props.flash.errors)
  }
})


const props = defineProps({
  teachers: Object,
  pagination: String
})

const showDeleteModal = ref(false)
const deleteUrl = ref('')

function confirmDelete(url) {
  deleteUrl.value = url
  showDeleteModal.value = true
}

function closeModal() {
  showDeleteModal.value = false
}

function deleteTeacher() {
  if (!deleteUrl.value) return
  Inertia.delete(deleteUrl.value, {
    onError: () => {
      toast.error('هەڵەیەک ڕویدا. دوبارە هەوڵ بدە!')
    }
  })
}

</script>

<template>
  <Layout>
    <div class="p-2" dir="rtl">
      <!-- Header + New Teacher -->
      <div class="flex flex-row items-center justify-between my-2">
        <h2 class="text-gray-700 text-xl md:text-2xl uppercase font-bold">مامۆستاکان</h2>
        <div class="flex items-center gap-2">
          <Link :href="route('teacher.manage')"
            class="bg-green-700 hover:bg-green-800 text-white text-sm md:text-base uppercase py-2 px-3 md:px-4 flex items-center rounded">
            <span>🔐</span>
            <span>بەڕێوەبردن</span>
          </Link>
          <Link :href="route('teacher.create')"
            class="bg-blue-700 hover:bg-blue-800 text-white text-sm md:text-base uppercase py-2 px-3 md:px-4 flex items-center rounded">
            <span>✚</span>
            <span>زیادکردن</span>
          </Link>
        </div>
      </div>

      <!-- TABLE FOR MD AND LARGER SCREENS -->
      <div class="hidden md:block bg-white rounded border-b-4 overflow-x-auto border-gray-300">
        <table class="w-full border-collapse">
          <thead class="bg-gray-600 text-white uppercase text-sm font-semibold">
            <tr>
              <th class="p-3 text-right">ناو</th>
              <th class="p-3 text-right">ئیمەیڵ</th>
              <th class="p-3 text-right">کۆدی بابەت</th>
              <th class="p-3 text-center">چوونەژوورەوە</th>
              <th class="p-3 text-center">کردارەکان</th>
            </tr>
          </thead>
          <tbody class="text-gray-700 text-sm">
            <tr v-if="teachers?.data?.length" v-for="teacher in teachers.data" :key="teacher.id"
              class="border-t border-gray-300">
              <td class="p-3 font-semibold">{{ teacher.user?.name }}</td>
              <td class="p-3">{{ teacher.user?.email }}</td>
              <td class="p-3">
  <div class="flex flex-wrap">
    <span
      v-for="(subject, index) in teacher.subjects.slice(0, 10)"
      :key="subject.subject_code"
      class="bg-gray-200 text-sm px-2 py-1 border rounded-full mr-1 mb-1 truncate"
      style="max-width: 60px;"
    >
      {{ subject.subject_code }}
    </span>
    <span
      v-if="teacher.subjects.length > 10"
      class="bg-gray-300 text-sm px-2 py-1 border rounded-full mr-1 mb-1"
    >
      +{{ teacher.subjects.length - 10 }} هیتر
    </span>
  </div>
</td>

              <td class="p-3 text-center">
                <span v-if="teacher.can_login" class="bg-green-100 text-green-800 text-xs px-2.5 py-1 rounded-full font-semibold border border-green-200">
                  ڕێگەپێدراو
                </span>
                <span v-else class="bg-red-100 text-red-800 text-xs px-2.5 py-1 rounded-full font-semibold border border-red-200">
                  ناچالاک
                </span>
              </td>

              <td class="p-3 flex justify-center space-x-2">
                <Link :href="route('teacher.edit', { teacher: teacher.id })" class="bg-green-600 text-white p-1 rounded text-sm ml-2">✏️</Link>
                <button @click="confirmDelete(route('teacher.destroy', { teacher: teacher.id }))"
                  class="bg-red-500 text-white px-1 rounded text-sm">🗑️</button>
              </td>
            </tr>

            <!-- Empty state -->
            <tr v-else>
              <td colspan="5" class="text-center p-4 bg-blue-200 text-yellow-800 rounded-lg">
                هیچ مامۆستایەک نەدۆزرایەوە
              </td>
            </tr>
          </tbody>

        </table>
      </div>

      <!-- MOBILE VIEW: CARD LAYOUT -->
      <div class="md:hidden">
        <div v-if="teachers?.data?.length">
          <div v-for="teacher in teachers.data" :key="teacher.id" class="bg-white shadow-md rounded-lg p-4 mb-4">
            <div class="flex items-center justify-between mb-1">
              <p class="font-semibold text-gray-700">ناو: {{ teacher.user?.name }}</p>
              <span v-if="teacher.can_login" class="bg-green-100 text-green-800 text-xs px-2 py-0.5 rounded-full font-semibold border border-green-200">
                ڕێگەپێدراو
              </span>
              <span v-else class="bg-red-100 text-red-800 text-xs px-2 py-0.5 rounded-full font-semibold border border-red-200">
                ناچالاک
              </span>
            </div>
            <p class="text-gray-600">ئیمەیڵ: {{ teacher.user?.email }}</p>
            <p class="text-gray-600">کۆدی بابەت:</p>
            <div class="flex flex-wrap mt-1">
              <span v-for="subject in teacher.subjects" :key="subject.subject_code"
                class="bg-gray-200 text-sm px-2 py-1 border rounded-full mr-1 mb-1">
                {{ subject.subject_code }}
              </span>
            </div>
            <div class="flex justify-end mt-2 space-x-2">
              <Link :href="route('teacher.edit', { teacher: teacher.id })" class="text-green-600 text-lg ml-2">✏️</Link>
              <button @click="confirmDelete(route('teacher.destroy', { teacher: teacher.id }))"
                class="bg-red-600 text-white px-2 rounded text-sm">🗑️</button>
            </div>
          </div>
        </div>

        <div v-else class="bg-yellow-100 text-yellow-800 p-4 rounded-lg shadow-md text-center">
          هیچ مامۆستایەک نەدۆزرایەوە
        </div>

      </div>

      <!-- Pagination -->
      <div class="mt-2" v-html="props.pagination"></div>

      <!-- Delete Confirmation Modal -->
      <div v-if="showDeleteModal" class="fixed inset-0 flex items-center justify-center shadow-lg bg-opacity-50 p-4">
        <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
          <h2 class="text-lg font-semibold text-gray-800 mb-4">دڵنیاکردنەوەی سڕینەوە</h2>
          <p class="text-sm text-gray-600">ئایا دڵنیای کە دەتەوێت ئەم مامۆستایە بسڕیتەوە؟</p>
          <div class="mt-4 flex justify-end space-x-2">
            <button @click="closeModal" class="px-4 py-2 bg-gray-300 rounded text-gray-700">پاشگەستبوونەوە</button>
            <button @click="deleteTeacher" class="px-4 py-2 bg-red-600 text-white rounded">سڕینەوە</button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>