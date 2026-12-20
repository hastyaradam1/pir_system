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
  if (page.props.flash?.error) toast.error(page.props.flash.error)
})

const props = defineProps({
  departments: Object,
  pagination: String,
})

// Delete modal
const showDeleteModal = ref(false)
const deleteId = ref(null)

function confirmDelete(id) { 
  deleteId.value = id
  showDeleteModal.value = true 
}

function closeModal() { 
  showDeleteModal.value = false 
}

function deleteDepartment() {
  if (!deleteId.value) return
  router.delete(route('department.destroy', deleteId.value), { 
    preserveScroll: true,
    onSuccess: () => {
      showDeleteModal.value = false
      deleteId.value = null
    }
  })
}
</script>

<template>
  <Layout>
    <div class="p-2" dir="rtl">
      <!-- Header + New Department -->
      <div class="flex flex-row items-center justify-between my-2">
        <h2 class="text-gray-700 text-xl md:text-2xl uppercase font-bold">بەشەکان</h2>
        <Link :href="route('department.create')"
          class="bg-blue-700 text-white text-sm md:text-base uppercase py-2 px-4 flex items-center rounded mt-2 md:mt-0">
        <span class="text-lg md:text-xl">✚</span>
        <span class="font-semibold text-xs md:text-md mr-1">بەشی نوێ</span>
        </Link>
      </div>

      <!-- TABLE FOR MD AND LARGER SCREENS -->
      <div class="hidden md:block bg-white rounded border-b-4 overflow-x-auto border-gray-300">
        <table class="w-full border-collapse">
          <thead class="bg-gray-600 text-white uppercase text-sm font-semibold">
            <tr>
              <th class="p-3 text-right">#</th>
              <th class="p-3 text-right">ناو</th>
              <th class="p-3 text-right">وەسف</th>
              <th class="p-3 text-right">چالاکە</th>
              <th class="p-3 text-center">کردارەکان</th>
            </tr>
          </thead>
          <tbody class="text-gray-700 text-sm">
            <tr v-if="departments?.data?.length" v-for="(department, index) in departments.data" :key="department.id"
              class="border-t border-gray-300">
              <td class="p-3 font-semibold">{{ department.id }}</td>
              <td class="p-3 font-semibold">{{ department.name }}</td>
              <td class="p-3">{{ department.description || '-' }}</td>
              <td class="p-3">
                <span :class="department.is_active ? 'text-green-600' : 'text-red-600'" class="font-semibold">
                  {{ department.is_active ? 'بەڵێ' : 'نەخێر' }}
                </span>
              </td>
              <td class="p-3 flex justify-center space-x-2">
                <Link :href="route('department.edit', { department: department.id })"
                  class="bg-green-600 text-white p-1 rounded text-sm">✏️</Link>
                <button @click="confirmDelete(department.id)"
                  class="bg-red-500 text-white px-1 rounded text-sm">🗑️</button>
              </td>
            </tr>

            <!-- Empty state -->
            <tr v-else>
              <td colspan="5" class="text-center p-4 bg-blue-200 text-yellow-800 rounded-lg">
                هیچ بەشێک نەدۆزرایەوە
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- MOBILE VIEW: CARD LAYOUT -->
      <div class="md:hidden">
        <div v-if="departments?.data?.length">
          <div v-for="department in departments.data" :key="department.id" class="bg-white shadow-md rounded-lg p-4 mb-4">
            <p class="font-semibold text-gray-700">ناو: {{ department.name }}</p>
            <p class="text-gray-600">وەسف: {{ department.description || '-' }}</p>
            <p class="text-gray-600" :class="department.is_active ? 'text-green-600' : 'text-red-600'">
              چالاک: {{ department.is_active ? 'بەڵێ' : 'نەخێر' }}
            </p>
            <div class="flex justify-end mt-2 space-x-2">
              <Link :href="route('department.edit', { department: department.id })"
                class="p-1 text-white text-xs md:text-sm rounded-sm mx-1 bg-green-600 hover:bg-green-700 transition duration-300">✏️</Link>
              <button @click="confirmDelete(department.id)"
                class="bg-red-600 text-white px-1 rounded text-sm">🗑️</button>
            </div>
          </div>
        </div>

        <div v-else class="bg-yellow-100 text-yellow-800 p-4 rounded-lg shadow-md text-center">
          هیچ بەشێک نەدۆزرایەوە
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-2" v-html="props.pagination"></div>

      <!-- Delete Confirmation Modal -->
      <div v-if="showDeleteModal" class="fixed inset-0 flex items-center justify-center  bg-opacity-50 p-4 z-50">
        <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
          <h2 class="text-lg font-semibold text-gray-800 mb-4">دڵنیاکردنەوەی سڕینەوە</h2>
          <p class="text-sm text-gray-600">ئایا دڵنیای کە دەتەوێت ئەم بەشە بسڕیتەوە؟</p>
          <div class="mt-4 flex justify-end space-x-2">
            <button @click="closeModal" class="px-4 py-2 bg-gray-300 rounded text-gray-700">پاشگەستبوونەوە</button>
            <button @click="deleteDepartment" class="px-4 py-2 bg-red-600 text-white rounded">سڕینەوە</button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
