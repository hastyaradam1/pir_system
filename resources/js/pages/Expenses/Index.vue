<script setup>
import { onMounted, ref, computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import DateRangePicker from '@/components/DateRangePicker.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import { usePage } from '@inertiajs/vue3'

const props = defineProps({
  expenses: Object,
  types: Array,
  filter: {
    type: Object,
    default: () => ({}),
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
  educationYears: {
    type: Array,
    default: () => [],
  },
  pagination: String,
})



const typeDropdownOpen = ref(false)
const typeSearch = ref('')
const educationYears = ref(props.educationYears || [])



const types = ref([...props.types])

const selectedTypeName = computed(() => {
  const selected = types.value.find(t => t.id === filters.value.type_id)
  return selected ? selected.name : ''
})

const filteredTypes = computed(() => {
  if (!typeSearch.value) return types.value
  return types.value.filter(t =>
    t.name.toLowerCase().includes(typeSearch.value.toLowerCase())
  )
})

function selectType(type) {
  filters.value.type_id = type.id
  typeDropdownOpen.value = false
  typeSearch.value = ''
}
const page = usePage()
onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

const currentFilterProps = computed(() => ({
  ...props.filter,
  ...props.filters,
}))

const filters = ref({
  search: currentFilterProps.value.search || '',
  type_id: currentFilterProps.value.type_id || '',
  education_year: currentFilterProps.value.education_year || '',
  start_date: currentFilterProps.value.start_date || '',
  end_date: currentFilterProps.value.end_date || '',
})



const submitFilters = () => {
  Inertia.get(route('expenses.index'), filters.value, { preserveState: true })
}

const resetFilters = () => {
  filters.value = {
    search: '',
    type_id: '',
    education_year: '',
    start_date: '',
    end_date: '',
  }
  Inertia.get(route('expenses.index'), {}, { preserveState: true })
}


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

function deleteExpense() {
  if (!deleteId.value) return

  Inertia.delete(route('expenses.destroy', deleteId.value), {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteModal.value = false
      deleteId.value = null
    },
    onError: () => {
      toast.error('هەڵەیەک ڕوویدا!')
    },
  })
}


const printUrl = computed(() => {
  return route('expenses.print', filters.value)
})
</script>

<template>
  <Layout>
    <div class="container mx-auto px-2 md:px-4 py-4 md:py-6" dir="rtl">
      <!-- Header -->
      <div class="flex flex-row justify-between items-start  mb-4 sm:mb-6 gap-2">
        <h2 class="text-lg sm:text-xl md:text-2xl font-bold">لیستی خەرجەکان</h2>
        <Link :href="route('expenses.create')"
          class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 sm:px-4 sm:py-2 rounded-lg text-sm sm:text-base">
        ➕ خەرجی نوێ
        </Link>
      </div>

      <!-- Filter -->
      <form @submit.prevent="submitFilters"
        class="mb-4 md:mb-6 bg-white p-3 md:p-4 rounded shadow flex flex-wrap gap-1 md:gap-2 items-end">
        <input v-model="filters.search" type="text" placeholder="ژماره‌ی پسووڵە"
          class="border rounded px-2 py-1 sm:px-3 sm:py-2 w-full sm:w-36 text-sm sm:text-base" />

        <div class="w-full sm:w-56 relative">
          <button type="button" @click="typeDropdownOpen = !typeDropdownOpen"
            class="w-full border rounded px-3 py-2 text-left flex justify-between items-center">
            {{ selectedTypeName || 'هەموو جۆرەکان' }}
            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
          </button>

          <div v-if="typeDropdownOpen"
            class="absolute z-10 mt-1 w-full bg-white border rounded shadow max-h-60 overflow-y-auto">
            <input type="text" v-model="typeSearch" placeholder="گەڕان..."
              class="w-full px-3 py-2 border-b focus:outline-none" />
            <ul>
              <li v-for="type in filteredTypes" :key="type.id" @click="selectType(type)"
                class="px-3 py-2 hover:bg-gray-100 cursor-pointer">
                {{ type.name }}
              </li>
            </ul>
          </div>
        </div>
        <div class="w-full sm:w-40 relative">
          <select v-model="filters.education_year" class="w-full border rounded px-3 py-2 text-sm sm:text-base">
            <option value="">هەموو ساڵەکان</option>
            <option v-for="year in educationYears" :key="year" :value="year">ساڵ: {{ year }}</option>
          </select>
        </div>

        <!-- Date Range Filter (Select 2 Days in 1 Input) -->
        <div class="w-full sm:w-72">
          <DateRangePicker
            v-model:startDate="filters.start_date"
            v-model:endDate="filters.end_date"
            placeholder="دیاریکردنی مەودای بەروار"
            class="w-full"
          />
        </div>

        <button type="submit"
          class="bg-green-600 text-white px-2 py-1 sm:px-4 sm:py-2 rounded hover:bg-green-700 text-xs sm:text-base w-full sm:w-auto text-center cursor-pointer">
          🔍 فلتەرکردن
        </button>

        <button type="button" @click="resetFilters"
          class="bg-gray-600 text-white px-2 py-1 sm:px-4 sm:py-2 rounded hover:bg-gray-700 text-xs sm:text-base w-full sm:w-auto text-center cursor-pointer">
          ڕێکخستنەوە
        </button>
        <a :href="printUrl" target="_blank"
          class="bg-blue-600 text-white px-2 py-1 sm:px-2 sm:py-2 rounded hover:bg-blue-700 text-xs sm:text-base w-full sm:w-auto text-center">
          🖨️ چاپکردن
        </a>
      </form>

      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto bg-white rounded shadow">
        <table class="w-full border-collapse border border-gray-300 text-sm sm:text-base">
          <thead>
            <tr class="bg-blue-100 text-center text-xs sm:text-sm">
              <th class="border px-1 py-1">#</th>
              <th class="border px-1 py-1">زنجیرە</th>
              <th class="border px-1 py-1">📄 ژماره‌ی پسووڵە</th>
              <th class="border px-2 py-1">💼 جۆری خەرجی</th>
              <th class="border px-2 py-1">💵 بڕی خەرجی</th>
              <th class="border px-2 py-1">🏷️ ناونیشان</th>
              <th class="border px-2 py-1">🧍‍♂️ کڕیار</th>
              <th class="border px-2 py-1">📅 ڕێکەوت</th>
              <th class="border px-2 py-1">تێبینی</th>
              <th class="border px-2 py-1">کردارەکان</th>
            </tr>
          </thead>
          <tbody class="text-center text-xs sm:text-sm">
            <tr v-for="(expense, index) in props.expenses.data" :key="expense.id">
              <td class="border px-1 py-1">{{ index + 1 }}</td>
              <td class="border px-1 py-1">{{ expense.id }}</td>
              <td class="border px-1 py-1">{{ expense.receipt_number || '---' }}</td>
              <td class="border px-2 py-1">{{ expense.type.name }}</td>
              <td class="border px-2 py-1">{{ Number(expense.amount).toLocaleString() }} دینار</td>
                            <td class="border px-2 py-1">{{ expense.location || '---' }}</td>
              <td class="border px-2 py-1">{{ expense.customer || '---' }}</td>

              <td class="border px-2 py-1">{{ expense.expense_date }}</td>
              <td class="border px-2 py-1">{{ expense.description || '---' }}</td>
              <td class="border px-2 py-1 flex flex-wrap gap-1 justify-center">
                <Link :href="route('expenses.edit', expense.id)"
                  class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-xs sm:text-sm">
                ✏️
                </Link>
                <Link :href="route('expenses.show', expense.id)"
                  class="bg-green-600 hover:bg-green-700 text-white px-2 py-1 rounded text-xs sm:text-sm">
                👁️
                </Link>

                <button @click="confirmDelete(expense.id)"
                  class="bg-red-600 hover:bg-red-700 text-white px-2 py-1 rounded text-xs sm:text-sm">
                  🗑️
                </button>
              </td>
            </tr>
            <tr v-if="props.expenses.data.length === 0">
              <td colspan="8" class="py-4 text-gray-500">هیچ خەرجیێک نەدۆزرایەوە</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden flex flex-col gap-4">
        <div v-for="expense in props.expenses.data" :key="expense.id"
          class="bg-white rounded shadow p-4 flex flex-col gap-2">
          <div class="flex justify-between">
            <span class="font-semibold">{{ expense.receipt_number || '---' }}</span>
            <span>{{ expense.type.name }}</span>
          </div>
          <div class="flex justify-between">
            <span>ناونیشان: {{ expense.location || '---' }}</span>
            <span>کڕیار: {{ expense.customer || '---' }}</span>
          </div>
          <div>تێبینی: {{ expense.description || '---' }}</div>
          <div>💵 {{ Number(expense.amount).toLocaleString() }} دینار</div>
          <div>📅 {{ expense.expense_date }}</div>
          <div class="flex flex-wrap gap-2 mt-2">
            <Link :href="route('expenses.edit', expense.id)"
              class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-xs">
            ✏️
            </Link>
            <button @click="confirmDelete(expense.id)"
              class="bg-red-600 hover:bg-red-700 text-white px-2 py-1 rounded text-xs">
              🗑️
            </button>
          </div>
        </div>
        <div v-if="props.expenses.data.length === 0" class="text-gray-500 text-center py-4">
          هیچ خەرجیێک نەدۆزرایەوە
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-4 text-xs sm:text-sm" v-html="props.pagination"></div>

      <!-- Delete Modal -->
      <div v-if="showDeleteModal" class="fixed inset-0 flex items-center justify-center bg-opacity-50 p-4 z-50">
        <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
          <h2 class="text-lg font-semibold mb-4">دڵنیاکردنەوەی سڕینەوە</h2>
          <p class="mb-4">ئایا دڵنیای کە دەتەوێت ئەم خەرجیە بسڕیتەوە؟</p>
          <div class="flex justify-end gap-2">
            <button @click="closeModal" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">پاشگەزبوونەوە</button>
            <button @click="deleteExpense"
              class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">سڕینەوە</button>
          </div>
        </div>
      </div>

    </div>
  </Layout>
</template>
