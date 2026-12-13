<script setup>
import { onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Inertia } from '@inertiajs/inertia'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';


const props = defineProps({
  graduations: Object,
  filter: Object,
  pagination: String,
})


const page = usePage();
onMounted(() => {
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success)
  }
  if (page.props.flash?.errors) {
    toast.error(page.props.flash.errors)
  }
})

const filters = ref({
  serial_number: props.filter.serial_number || '',
  name: props.filter.name || '',
  department: props.filter.department || '',
  graduation_year: props.filter.graduation_year || '',
  study_loans: props.filter.study_loans || '',
})

const submitFilters = () => {
  Inertia.get(route('student_graduations.index'), filters.value, { preserveState: true })
}


const resetFilters = () => {
  filters.value = {
    serial_number: '',
    name: '',
    department: '',
    graduation_year: '',
    study_loans: '',
  }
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

function deletestudent() {
  if (!deleteId.value) return

  Inertia.delete(route('student_graduations.destroy', deleteId.value), {
    preserveScroll: true,       // keep scroll position
    onSuccess: () => {
      toast.success('🗑️ بەسەرکەوتووی سڕایەوە')
      showDeleteModal.value = false
      deleteId.value = null
    },
    onError: () => {
      toast.error('هەڵەیەک ڕوویدا!')
    }
  })
}
const printUrl = computed(() => {
  return route('student_graduations.print', {
    serial_number: filters.value.serial_number,
    name: filters.value.name,
    department: filters.value.department,
    graduation_year: filters.value.graduation_year,
    study_loans: filters.value.study_loans,
  });
});

</script>

<template>
  <Layout>
    <div class="container mx-auto px-2 md:px-4 py-4 md:py-8" dir="rtl">
      <!-- Header -->
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 sm:mb-6 gap-2">
        <h2 class="text-lg sm:text-xl md:text-2xl font-bold">لیستی خوێندکارە دەرچووەکان</h2>
        <Link :href="route('student_graduations.create')"
          class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 sm:px-4 sm:py-2 rounded-lg text-sm sm:text-base">
        ➕ خوێندکاری نوێ
        </Link>
      </div>

      <!-- Filter -->
      <form @submit.prevent="submitFilters"
        class="mb-4 md:mb-6 bg-white p-3 md:p-4 rounded shadow flex flex-wrap gap-2 md:gap-4 items-end">
        <input v-model="filters.serial_number" type="text" placeholder="ژمارەی سڕیاڵ"
          class="border rounded px-2 py-1 sm:px-3 sm:py-2 w-full sm:w-28 text-sm sm:text-base" />
        <input v-model="filters.name" type="text" placeholder="ناوی خوێندکار"
          class="border rounded px-2 py-1 sm:px-3 sm:py-2 w-full sm:w-36 text-sm sm:text-base" />
        <select v-model="filters.department"
          class="border rounded px-2 py-1 sm:px-3 sm:py-2 w-full sm:w-40 text-sm sm:text-base">
          <option value="">هەموو بەشەکان</option>
          <option value="network">Network</option>
          <option value="programming">Programming</option>
          <option value="web">Web</option>
        </select>
        <select v-model="filters.graduation_year"
          class="border rounded px-2 py-1 sm:px-3 sm:py-2 w-full sm:w-36 text-sm sm:text-base">
          <option value="">هەموو ساڵەکان</option>
          <option v-for="year in Array.from({ length: 12 }, (_, i) => new Date().getFullYear() - i)" :key="year"
            :value="year">{{ year }}</option>
        </select>
        <select v-model="filters.study_loans"
          class="border rounded px-2 py-1 sm:px-3 sm:py-2 w-full sm:w-36 text-sm sm:text-base">
          <option value="">دۆخەکان</option>
          <option value="1">📛 قەرزدارەکان</option>
          <option value="0">✅ پارە دراوەکان</option>
        </select>
        <Link :href="route('student_graduations.index', {
          serial_number: filters.serial_number,
          name: filters.name,
          department: filters.department,
          graduation_year: filters.graduation_year,
          study_loans: filters.study_loans
        })" preserve-state preserve-scroll
          class="bg-blue-600 text-white px-3 py-1 sm:px-4 sm:py-2 rounded hover:bg-blue-700 text-xs sm:text-base w-full sm:w-auto text-center">
        🔍 گەڕان
        </Link>


        <Link :href="route('student_graduations.index')" preserve-state preserve-scroll v-on:click="resetFilters"
          class="bg-gray-600 text-white px-3 py-1 sm:px-4 sm:py-2 rounded hover:bg-gray-700 text-xs sm:text-base w-full sm:w-auto text-center">
        ڕێکخستنەوە
        </Link>


        <a :href="printUrl" target="_blank"
          class="bg-blue-600 text-white px-3 py-1 sm:px-4 sm:py-2 rounded hover:bg-blue-700 text-xs sm:text-base w-full sm:w-auto text-center shadow transition">
          🖨️ چاپکردن
        </a>


      </form>


      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto bg-white rounded shadow">
        <table class="w-full border-collapse border border-gray-300 text-sm sm:text-base">
          <thead>
            <tr class="bg-blue-100 text-center text-xs sm:text-sm">
              <th class="border px-2 py-1">🔢سڕیاڵ</th>
              <th class="border px-2 py-1">🧑‍🎓ناو</th>
              <th class="border px-2 py-1">🏫بەش</th>
              <th class="border px-2 py-1">📋ژمارەی تۆمار</th>
              <th class="border px-2 py-1">🎓ساڵی دەرچوون</th>
              <th class="border px-2 py-1">📊نمرە</th>
              <th class="border px-2 py-1">💰قەرز</th>
              <th class="border px-2 py-1">کردارەکان</th>
            </tr>
          </thead>
          <tbody class="text-center text-xs sm:text-sm">
            <tr v-for="graduation in props.graduations.data" :key="graduation.id">
              <td class="border px-2 py-1">{{ graduation.serial_number }}</td>
              <td class="border px-2 py-1">{{ graduation.name }}</td>
              <td class="border px-2 py-1 capitalize">{{ graduation.department }}</td>
              <td class="border px-2 py-1">{{ graduation.zh_tomar }}</td>
              <td class="border px-2 py-1">{{ graduation.graduation_year }}</td>
              <td class="border px-2 py-1">{{ Number(graduation.average_score).toFixed(2) }}</td>
              <td class="border px-2 py-1">
                {{ graduation.study_loans == 0 ? 'قەرزدار نیە' : Number(graduation.study_loans).toLocaleString() }}
              </td>

              <td class="border px-2 py-1 flex flex-wrap gap-1 justify-center">
                <Link :href="route('student_graduations.show', graduation.id)"
                  class="bg-green-600 hover:bg-green-700 text-white px-2 py-1 rounded text-xs sm:text-sm">
                {{ graduation.study_loans > 0 ? "💰 پارەدان" : "👁️ بینین" }}
                </Link>
                <Link :href="route('student_graduations.edit', graduation.id)"
                  class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-xs sm:text-sm">
                ✏️ گۆڕین
                </Link>
                <button @click="confirmDelete(graduation.id)"
                  class="bg-red-600 hover:bg-red-700 text-white px-2 py-1 rounded text-xs sm:text-sm">
                  🗑️ سڕینەوە
                </button>
              </td>
            </tr>
            <tr v-if="props.graduations.data.length === 0">
              <td colspan="8" class="py-4 text-gray-500 text-xs sm:text-sm">هیچ تۆمارێک نەدۆزرایەوە</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden flex flex-col gap-4">
        <div v-for="graduation in props.graduations.data" :key="graduation.id"
          class="bg-white rounded shadow p-4 flex flex-col gap-2">
          <div class="flex justify-between">
            <span class="font-semibold">🔢 {{ graduation.serial_number }}</span>
            <span class="capitalize">{{ graduation.department }}</span>
          </div>
          <div>🧑‍🎓 {{ graduation.name }}</div>
          <div>📋 {{ graduation.zh_tomar }}</div>
          <div>🎓 {{ graduation.graduation_year }} | 📊 {{ Number(graduation.average_score).toFixed(2) }}</div>
          <div>💰 {{ graduation.study_loans == 0 ? 'قەرزدار نیە' : graduation.study_loans }}</div>
          <div class="flex flex-wrap gap-2 mt-2">
            <Link :href="route('student_graduations.show', graduation.id)"
              class="bg-green-600 hover:bg-green-700 text-white px-2 py-1 rounded text-xs">
            {{ graduation.study_loans > 0 ? "💰 پارەدان" : "👁️ بینین" }}
            </Link>
            <Link :href="route('student_graduations.edit', graduation.id)"
              class="bg-blue-500 hover:bg-blue-600 text-white px-2 py-1 rounded text-xs">
            ✏️ گۆڕین
            </Link>
            <button @click="confirmDelete(graduation.id)"
              class="bg-red-600 hover:bg-red-700 text-white px-2 py-1 rounded text-xs">
              🗑️ سڕینەوە
            </button>
          </div>
        </div>
        <div v-if="props.graduations.data.length === 0" class="text-gray-500 text-center py-4">
          هیچ تۆمارێک نەدۆزرایەوە
        </div>
      </div>

      <!-- Pagination -->
      <div class="mt-4 text-xs sm:text-sm" v-html="props.pagination"></div>

      <!-- Delete Modal -->
      <div v-if="showDeleteModal" class="fixed inset-0 flex items-center justify-center bg-opacity-50 p-4 z-50">
        <div class="bg-blue-100 rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
          <h2 class="text-lg font-semibold mb-4">دڵنیاکردنەوەی سڕینەوە</h2>
          <p class="mb-4">ئایا دڵنیای کە دەتەوێت ئەم خوێندکارە بسڕیتەوە؟</p>
          <div class="flex justify-end gap-2">
            <button @click="closeModal" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">پاشگەزبوونەوە</button>
            <button @click="deletestudent"
              class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">سڕینەوە</button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
