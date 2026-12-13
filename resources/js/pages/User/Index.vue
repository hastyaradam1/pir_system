<script setup>
import { ref, computed ,watch} from 'vue'
import { Link } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { usePage } from '@inertiajs/vue3'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
const page = usePage();
watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.errors) toast.error(flash.errors);
  },
  { deep: true, immediate: true }
);


// Props
const props = defineProps({
  users: Object,
  roles: Array,
  filters: Object,
  pagination: String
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

function deleteUser() {
  if (!deleteId.value) return

  Inertia.delete(route('assignrole.destroy', { assignrole: deleteId.value }), {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteModal.value = false
      deleteId.value = null
    },
    onError: () => {
      toast.error('سڕینەوە سەرکەوتوو نەبوو ❌')
    }
  })
}

// Reactive filter values
const search = ref(page.props.filters?.search || '')
const selectedRole = ref(page.props.filters?.role || '')

// Build query string for Link
const filterQuery = () => {
  const params = new URLSearchParams()
  if (search.value) params.append('search', search.value)
  if (selectedRole.value) params.append('role', selectedRole.value)
  return '?' + params.toString()
}

// Paginated users
const paginatedUsers = computed(() => props.users.data || [])
</script>

<template>
  <Layout>
    <div class="p-2" dir="rtl">

      <!-- Header + New User -->
      <div class="flex flex-row items-center justify-between my-2">
        <h2 class="text-gray-700 text-xl md:text-2xl font-bold uppercase">لیستی بەکارهێنەر</h2>
        <Link :href="route('assignrole.create')"
              class="bg-green-600 text-white text-xs md:text-sm uppercase py-2 px-4 flex items-center rounded mt-2 md:mt-0">
          ✚ زیادکردنی بەکارهێنەر
        </Link>
      </div>

      <!-- Filters -->
      <div class="mb-6 flex flex-wrap gap-4 text-sm md:text-base">
        <input type="text" v-model="search" placeholder="گەڕان بەپێی ناو یان ئیمەیڵ"
               class="w-full md:w-48 px-2 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"/>

        <select v-model="selectedRole"
                class="w-full md:w-48 px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
          <option value="">هەموو ڕۆڵەکان</option>
          <option v-for="role in roles" :key="role.id" :value="role.name">{{ role.name }}</option>
        </select>
        <div class="flex gap-2">
          <Link :href="route('assignrole.index') + filterQuery()"
                class="px-6 py-2 text-sm bg-blue-600 text-white rounded-lg hover:bg-blue-700">
            فلتەرکردن
          </Link>

          <Link :href="route('assignrole.index')"
                class="px-6 py-2 bg-gray-500 text-sm text-white rounded-lg hover:bg-gray-600">
            ڕێکخستنەوە
          </Link>
        </div>
      </div>

      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto bg-white rounded border-b-4 border-gray-300">
        <table class="min-w-full border-collapse border border-gray-300">
          <thead class="bg-gray-700 text-white uppercase text-sm font-semibold">
            <tr>
              <th class="border px-4 py-3 text-right">ناو</th>
              <th class="border px-4 py-3 ">ئیمەیڵ</th>
              <th class="border px-4 py-3">ڕۆڵ</th>
              <th class="border px-4 py-3 text-center">کردارەکان</th>
            </tr>
          </thead>
          <tbody class="text-gray-700">
            <tr v-for="user in paginatedUsers" :key="user.id" class="border">
              <td class="border px-4 py-3">{{ user.name }}</td>
              <p class="text-gray-600 text-center" >
             {{ user.email ?? 'N/A' }}
                </p>

              <td class="border px-4 py-3 text-center">
                <span v-for="role in user.roles || []" :key="role.id" class="bg-gray-200 text-xs text-gray-900 px-2 py-1 rounded-full mr-1">
                  {{ role.name }}
                </span>
              </td>
              <td class="border px-4 py-3 text-sm text-center flex justify-center gap-2">
                <Link :href="route('assignrole.edit', { assignrole: user.id })"
                      class="bg-green-600 text-white px-1 py-1 rounded hover:bg-green-700">✏️</Link>
                <button @click="confirmDelete(user.id)"
                        class="bg-red-600 text-white px-1 py-1 rounded hover:bg-red-700">🗑️</button>
              </td>
            </tr>
            <tr v-if="!paginatedUsers.length">
              <td colspan="5" class="bg-blue-100 text-yellow-900 p-4 rounded-lg shadow-md text-center">
                هیچ بەکارهێنەرێک نەدۆزرایەوە
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden">
        <div v-for="user in paginatedUsers" :key="user.id" class="bg-white shadow-md rounded-lg p-4 mb-4">
          <p class="font-semibold text-gray-700">ناو: {{ user.name }}</p>
          <p class="text-gray-600">ئیمەیڵ: {{ user.email ?? 'N/A' }}</p>
          <p class="text-gray-600">ڕۆڵ: 
            <span v-for="role in user.roles || []" :key="role.id" class="bg-gray-200 px-2 py-1 rounded-full mr-1">
              {{ role.name }}
            </span>
          </p>
          <div class="flex justify-end mt-2 space-x-2">
            <Link :href="route('assignrole.edit', { assignrole: user.id })"
                  class="bg-green-600 text-white px-2 py-1 rounded hover:bg-green-700">✏️</Link>
            <button @click="confirmDelete(user.id)"
                    class="bg-red-600 text-white px-2 py-1 rounded hover:bg-red-700">🗑️</button>
          </div>
        </div>
        <div v-if="!paginatedUsers.length" class="bg-blue-100 text-yellow-900 p-4 rounded-lg shadow-md text-center">
          هیچ بەکارهێنەرێک نەدۆزرایەوە
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-4" v-html="pagination"></div>

      <!-- Delete Modal -->
      <div v-if="showDeleteModal"
           class="fixed inset-0 flex items-center justify-center bg-opacity-50 p-4">
        <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
          <h2 class="text-lg font-semibold mb-4">دڵنیاکردنەوەی سڕینەوە</h2>
          <p class="mb-4">ئایا دڵنیای کە دەتەوێت ئەم بەکارهێنەرە بسڕیتەوە؟</p>
          <div class="flex justify-end gap-2">
            <button @click="closeModal" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">پاشگەزبوونەوە</button>
            <button @click="deleteUser" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">سڕینەوە</button>
          </div>
        </div>
      </div>

    </div>
  </Layout>
</template>
