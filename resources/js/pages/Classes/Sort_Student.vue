<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { Link, usePage, useForm, router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import Layout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import draggable from 'vuedraggable'

const page = usePage()

onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.errors) toast.error(page.props.flash.errors)
})

const props = defineProps({
  classData: Object,
  students: Array,
  groups: Array,
  filters: Object
})

const localStudents = ref([...props.students])
const hasChanges = ref(false)
const drag = ref(false)
const selectedGroup = ref(props.filters?.group || 'A')

const form = useForm({
  students: []
})

// Watch for changes to props.students and update localStudents
watch(() => props.students, (newStudents) => {
  localStudents.value = [...newStudents]
}, { deep: true })

// Watch for group filter changes
watch(selectedGroup, (newValue) => {
  router.get(
    route('classes.students.sort', props.classData.id),
    { group: newValue },
    {
      preserveState: true,
      preserveScroll: true,
      only: ['students', 'filters'],
      onSuccess: () => {
        hasChanges.value = false
      }
    }
  )
})

const saveOrder = () => {
  form.students = localStudents.value.map((student, index) => ({
    id: student.id,
    sort_name: index + 1
  }))

  form.post(route('classes.students.sort.update', props.classData.id), {
    data: {
      students: form.students,
      group: selectedGroup.value
    },
    preserveScroll: true,
    onSuccess: () => {
      hasChanges.value = false
      toast.success('ڕیزبەندی بە سەرکەوتوویی نوێکرایەوە')
      router.reload({ only: ['students'] })
    },
    onError: () => {
      toast.error('هەڵەیەک ڕوویدا')
    }
  })
}


const onDragEnd = () => {
  hasChanges.value = true
  drag.value = false
}

const onDragStart = () => {
  drag.value = true
}

const studentsCount = computed(() => localStudents.value.length)

// ✅ Helper function to get display index (starts from 1 for each group)
const getDisplayIndex = (index) => {
  return index + 1
}
</script>

<template>
  <Layout>
    <div class="p-0 sm:p-2" dir="rtl">
      <!-- Header -->
      <div class="flex justify-between items-center mb-2 sm:mb-3">
        <div>
          <h2 class="text-gray-700 uppercase text-lg sm:text-xl md:text-2xl font-bold">
            ڕیزبەندکردنی خوێندکاران
          </h2>
          <p class="text-gray-500 text-md sm:text-lg mt-1">
            قۆناغی {{ classData.class_name }} 
            <span v-if="studentsCount" class="text-blue-600">({{ studentsCount }} خوێندکار)</span>
          </p>
        </div>
        <div class="flex gap-2">
          <button 
            v-if="hasChanges"
            @click="saveOrder" 
            :disabled="form.processing" 
            class="bg-green-600 text-white text-xs sm:text-sm md:text-base py-1.5 sm:py-2 px-3 sm:px-4 rounded hover:bg-green-700 transition disabled:bg-gray-400"
          >
            {{ form.processing ? '...' : '💾 نوێکردنەوە' }}
          </button>
          <Link 
            :href="route('classes.index')"  
            class="bg-gray-600 text-white text-xs sm:text-sm md:text-base py-1.5 sm:py-2 px-3 sm:px-4 rounded hover:bg-gray-700 transition"
          >
             گەڕانەوە ←
          </Link>
        </div>
      </div>

      <!-- Filter Section -->
      <div class="bg-white rounded-lg shadow-md p-3 sm:p-4 mb-4 border">
        <div class="flex flex-col sm:flex-row gap-3 items-start sm:items-center">
          <label class="text-gray-700 font-semibold text-sm whitespace-nowrap">
            🔍 فلتەرکردن بە گرووپ:
          </label>
          <div class="flex-1 flex gap-2 w-full sm:w-auto">
            <select 
              v-model="selectedGroup"
              class="flex-1 sm:flex-none px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
            >
              <option v-for="group in groups" :key="group" :value="group">
               گرووپی  {{ group }}
              </option>
            </select>
          </div>
        </div>
      </div>

      <!-- Info Alert -->
      <div class="bg-blue-50 border-r-4 border-blue-500 p-3 mb-4 rounded">
        <p class="text-blue-700 text-xs sm:text-sm">
          🖱️ ڕابکێشە و دایبنێ بۆ گۆڕینی ڕیزبەندی
        </p>
      </div>

      <!-- Desktop Table -->
      <div class="hidden md:block bg-white rounded-lg shadow-md overflow-hidden border">
        <table class="w-full border-collapse">
          <thead class="bg-gray-600 text-white text-md font-semibold">
            <tr >
              <th class="px-4 py-3 w-1/12">☰</th>
              <th class="px-4 py-3 w-1/12">ڕیزبەندی</th>
              <th class="px-4 py-3 w-5/12 text-right">ناوی خوێندکار</th>
              <th class="px-4 py-3 w-2/12">گرووپ</th>
            </tr>
          </thead>
          <draggable 
            v-model="localStudents"
            tag="tbody"
            item-key="id"
            @end="onDragEnd"
            @start="onDragStart"
            class="text-gray-700 text-md"
            ghost-class="ghost-row"
            handle=".drag-handle"
            animation="200"
            :scroll="true"
            :force-auto-scroll-fallback="true"
            :scroll-sensitivity="50"
            :scroll-speed="10"
            :bubble-scroll="true"
          >
            <template #item="{ element, index }">
              <tr 
                class="border-t hover:bg-blue-200 transition cursor-move"
                :class="{ 'bg-gray-100 border-gray-600 border-2 border-dashed' : drag }"
              >
                <td class="px-4 py-3 text-center">
                  <span class="drag-handle cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-600 text-xl">
                    ☰
                  </span>
                </td>
                <td class="px-4 py-3 text-center">
                  <span class="bg-blue-100 text-blue-700 px-3 py-1 rounded-full font-bold">
                    {{ getDisplayIndex(index) }}
                  </span>
                </td>
                <td class="px-4 py-3 font-medium">
                  {{ element.name }}
                </td>
                <td class="px-4 py-3 text-center">
                  <span class="bg-gray-200 px-2 py-1 rounded-full text-xs">
                    {{ element.group || '-' }}
                  </span>
                </td>
              </tr>
            </template>
          </draggable>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden">
        <draggable 
          v-model="localStudents"
          item-key="id"
          @end="onDragEnd"
          @start="onDragStart"
          class="space-y-2 sm:space-y-3"
          ghost-class="ghost-card"
          handle=".drag-handle-mobile"
          animation="200"
          :scroll="true"
          :force-auto-scroll-fallback="true"
          :scroll-sensitivity="50"
          :scroll-speed="90"
          :bubble-scroll="true"
        >
          <template #item="{ element, index }">
            <div 
              class="bg-white p-3 sm:p-4 shadow-md rounded-lg border transition"
              :class="{ 'bg-blue-50 border-blue-300': drag }"
            >
              <div class="flex items-center gap-3">
                <!-- Drag Handle -->
                <div class="drag-handle-mobile cursor-grab active:cursor-grabbing flex-shrink-0">
                  <span class="text-2xl text-gray-400 hover:text-gray-600">☰</span>
                </div>

                <!-- Sort Number -->
                <div class="flex-shrink-0">
                  <div class="bg-blue-100 text-blue-700 w-10 h-10 sm:w-12 sm:h-12 rounded-full flex items-center justify-center font-bold text-sm sm:text-base">
                    {{ getDisplayIndex(index) }}
                  </div>
                </div>

                <!-- Student Info -->
                <div class="flex-1 min-w-0">
                  <h3 class="text-sm sm:text-base font-semibold text-gray-700 truncate">
                    {{ element.name }}
                  </h3>
                  <p class="text-xs text-gray-500" v-if="element.group">
                    گرووپ: <span class="bg-gray-200 px-2 py-0.5 rounded">{{ element.group }}</span>
                  </p>
                </div>
              </div>
            </div>
          </template>
        </draggable>
      </div>

      <!-- Empty State -->
      <div v-if="!localStudents.length" class="bg-white rounded-lg shadow-md p-8 text-center">
        <p class="text-gray-500 text-base">
          {{ selectedGroup ? 'هیچ خوێندکارێک لەم گرووپەدا نییە' : 'هیچ خوێندکارێک نییە' }}
        </p>
      </div>

      <!-- Save Button (Mobile Bottom) -->
      <div v-if="hasChanges" class="md:hidden fixed bottom-4 left-4 right-4 z-10">
        <button 
          @click="saveOrder" 
          :disabled="form.processing" 
          class="w-full bg-green-600 text-white text-sm py-3 px-4 rounded-lg shadow-lg hover:bg-green-700 transition disabled:bg-gray-400 font-semibold"
        >
          {{ form.processing ? 'تکایە چاوەڕێ بە...' : '💾 پاشەکەوتکردن' }}
        </button>
      </div>
    </div>
  </Layout>
</template>

<style scoped>
.ghost-row {
  opacity: 0.5;
  background: #e3f2fd;
  border: 2px dashed #2196f3;
}

.ghost-card {
  opacity: 0.5;
  background: #e3f2fd;
  border: 2px dashed #2196f3;
  transform: rotate(2deg);
}

.drag-handle,
.drag-handle-mobile {
  user-select: none;
  -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
}

.sortable-drag {
  opacity: 0.8;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
}

tbody tr:hover .drag-handle,
.drag-handle-mobile:hover {
  transform: scale(1.1);
  transition: transform 0.2s;
}
</style>
