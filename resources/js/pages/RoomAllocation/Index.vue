<script setup>
import Layout from '@/layouts/AppLayout.vue'
import { Link, useForm, usePage, router } from '@inertiajs/vue3'
import { onMounted, ref, computed, watch } from 'vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'


const page = usePage()


onMounted(() => {
  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.error) toast.error(page.props.flash.error)
})


const props = defineProps({
  rooms: Array,
  grades: Array
})

const selectedTime = ref(sessionStorage.getItem('roomAllocationTime') || '15:00')

watch(selectedTime, (newVal) => {
  sessionStorage.setItem('roomAllocationTime', newVal)
})
const selectedRooms = ref([])
const selectedClasses = ref([])
const showCreateRoomModal = ref(false)
const showClearAllModal = ref(false)
const showClearRoomsModal = ref(false)
const showEditRoomModal = ref(false)
const showDeleteRoomModal = ref(false)
const roomToDelete = ref(null)


const roomForm = useForm({
  name: '',
  location: '',
  rows: 5,
  columns: 5
})

const editRoomForm = useForm({
  id: null,
  name: '',
  location: '',
  rows: 5,
  columns: 5
})


const totalStudents = computed(() => {
  return selectedClasses.value.reduce((sum, cls) => sum + (parseInt(cls.count) || 0), 0)
})


const totalCapacity = computed(() => {
  if (selectedRooms.value.length > 0) {
    return props.rooms.filter(r => selectedRooms.value.includes(r.id)).reduce((sum, r) => sum + r.capacity, 0)
  }
  return props.rooms.reduce((sum, r) => sum + r.capacity, 0)
})


const capacityExceeded = computed(() => {
  return selectedClasses.value.length > 0 && totalStudents.value > totalCapacity.value
})

const remainingSeats = computed(() => totalCapacity.value - totalStudents.value)


const selectedRoomNames = computed(() => {
  return props.rooms
    .filter(r => selectedRooms.value.includes(r.id))
    .map(r => r.name)
    .join('، ')
})


const toggleRoom = (id) => {
  const index = selectedRooms.value.indexOf(id)
  if (index > -1) {
    selectedRooms.value.splice(index, 1)
  } else {
    selectedRooms.value.push(id)
  }
}


const toggleClass = (gradeId) => {
  const existing = selectedClasses.value.find(c => c.class_id === gradeId)
  if (existing) {
    selectedClasses.value = selectedClasses.value.filter(c => c.class_id !== gradeId)
  } else {
    selectedClasses.value.push({ class_id: gradeId, count: 10 })
  }
}


const isClassSelected = (gradeId) => {
  return selectedClasses.value.some(c => c.class_id === gradeId)
}


const getClassCount = (gradeId) => {
  const cls = selectedClasses.value.find(c => c.class_id === gradeId)
  return cls ? cls.count : 10
}


const updateClassCount = (gradeId, count) => {
  const cls = selectedClasses.value.find(c => c.class_id === gradeId)
  if (cls) cls.count = parseInt(count) || 0
}


const submitAllocation = () => {
  if (selectedClasses.value.length === 0) {
    toast.error('تکایە قۆناغێک هەڵبژێرە')
    return
  }

  if (capacityExceeded.value) {
    toast.error(`ژمارەی خوێندکاران (${totalStudents.value}) زیاترە لە کورسیەکان (${totalCapacity.value}) ❌`)
    return
  }

  const allocations = selectedClasses.value.map(cls => ({
    class_id: cls.class_id,
    count: cls.count,
    exam_time: selectedTime.value
  }))

  const form = useForm({
    allocations: allocations,
    room_ids: selectedRooms.value.length > 0 ? selectedRooms.value : null,
  })

  form.post(route('room-allocation.allocate'), {
    onSuccess: () => {
      selectedClasses.value = []
      toast.success('دابەشکراوەکان سەرکەوتوو بوو')
    }
  })
}


const clearAllAllocations = () => {
  showClearAllModal.value = true
}


const confirmClearAll = () => {
  router.delete(route('room-allocation.clear'), {
    onSuccess: () => {
      showClearAllModal.value = false
      toast.success('هەموویان سڕایەوە')
    }
  })
}


const clearSelectedRooms = () => {
  if (selectedRooms.value.length === 0) {
    toast.error('تکایە ژوورێک هەڵبژێرە')
    return
  }
  showClearRoomsModal.value = true
}


const confirmClearRooms = () => {
  router.post(route('room-allocation.clear-rooms'), {
    room_ids: selectedRooms.value
  }, {
    onSuccess: () => {
      selectedRooms.value = []
      showClearRoomsModal.value = false
      toast.success('ژوورە هەڵبژێردراوەکان سڕانەوە')
    }
  })
}


const submitCreateRoom = () => {
  roomForm.post(route('room-allocation.create-room'), {
    onSuccess: () => {
      showCreateRoomModal.value = false
      roomForm.reset()
      toast.success('ژوور دروستکرا')
    }
  })
}

const openEditModal = (room) => {
  editRoomForm.id = room.id
  editRoomForm.name = room.name
  editRoomForm.location = room.location
  editRoomForm.rows = room.rows
  editRoomForm.columns = room.columns
  showEditRoomModal.value = true
}

const submitEditRoom = () => {
  editRoomForm.put(route('room-allocation.update-room', editRoomForm.id), {
    onSuccess: () => {
      showEditRoomModal.value = false
      toast.success('ژوور بەی سەرکەوتوویی نوێکرایەوە')
    }
  })
}

const confirmDeleteRoom = (room) => {
  roomToDelete.value = room
  showDeleteRoomModal.value = true
}

const submitDeleteRoom = () => {
  if (!roomToDelete.value) return
  
  router.delete(route('room-allocation.delete-room', roomToDelete.value.id), {
    onSuccess: () => {
      showDeleteRoomModal.value = false
      roomToDelete.value = null
      toast.success('ژوور سڕایەوە')
    },
    onError: (errors) => {
      if (errors.message) toast.error(errors.message)
    }
  })
}
</script>


<template>
  <Layout>
    <div class="min-h-screen bg-gradient-to-br from-gray-50 to-blue-50 p-2 sm:p-4 lg:p-6" dir="rtl">
      
      <!-- Header -->
      <div class="mb-4 sm:mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4">
          <h2 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-800 flex items-center gap-2">
            <span class="text-xl sm:text-2xl">📚</span>
            دابەشکردنی خوێندکاران
          </h2>
          <div class="flex flex-wrap gap-2">
            <button @click="clearAllAllocations" 
              class="flex-1 sm:flex-none bg-red-600 hover:bg-red-700 text-white text-xs sm:text-sm py-3 px-3 sm:px-4 rounded-lg transition-all shadow-md hover:shadow-lg">
              <span class="hidden sm:inline">🗑️ بەتاڵکردنەوە ژوورەکان</span>
              <span class="sm:hidden">🗑️ بەتاڵکردنەوە</span>
            </button>
            
            <button 
              v-if="selectedRooms.length > 0"
              @click="clearSelectedRooms" 
              class="flex-1 sm:flex-none bg-orange-600 hover:bg-orange-700 text-white text-xs sm:text-sm py-3 px-3 sm:px-4 rounded-lg transition-all shadow-md hover:shadow-lg animate-pulse">
              <span class="hidden sm:inline">🗑️ بەتاڵکردنەوە {{ selectedRooms.length }} ژوور</span>
              <span class="sm:hidden">🗑️ بەتاڵکردنەوە {{ selectedRooms.length }} ژوور</span>
            </button>
            
            <Link :href="route('room-allocation.show')" 
              class="flex-1 sm:flex-none bg-green-600 hover:bg-green-700 text-white text-xs sm:text-sm py-3 px-3 sm:px-4 rounded-lg transition-all shadow-md hover:shadow-lg text-center">
              <span class="hidden sm:inline">👁️ بینینی دابەشکراوەکان</span>
              <span class="sm:hidden">👁️ بینین</span>
            </Link>
            <button @click="showCreateRoomModal = true" 
              class="flex-1 sm:flex-none bg-purple-600 hover:bg-purple-700 text-white text-xs sm:text-sm py-3 px-3 sm:px-4 rounded-lg transition-all shadow-md hover:shadow-lg">
              <span class="hidden sm:inline">➕ ژووری نوێ</span>
              <span class="sm:hidden">➕ ژوور</span>
            </button>
          </div>
        </div>
      </div>


      <!-- Main Form -->
      <div class="bg-white rounded-xl sm:rounded-2xl shadow-xl p-3 sm:p-6 lg:p-8">
        
        <!-- Step 1: Time Selection -->
        <div class="mb-6 sm:mb-8 p-4 sm:p-6 bg-gradient-to-r from-blue-50 to-blue-100 rounded-lg sm:rounded-xl border-2 border-blue-300">
          <h3 class="text-md sm:text-lg font-bold text-blue-800 mb-3 sm:mb-4 flex items-center gap-2">
            🕐 <span>هەنگاوی ١: کاتی تاقیکردنەوە</span>
          </h3>
          <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 sm:gap-4">
            <label class="text-base sm:text-lg font-bold text-gray-700">کات:</label>
            <input 
              v-model="selectedTime" 
              type="time" 
              class="w-full sm:w-auto text-md sm:text-base font-bold border-2 border-blue-500 rounded-lg px-3 sm:px-4 py-2 sm:py-3 focus:ring-2 focus:ring-blue-500 focus:outline-none"
            />
            <div class="text-blue-600 font-bold text-base sm:text-lg bg-white px-4 py-2 rounded-lg shadow">
              {{ selectedTime }}
            </div>
          </div>
        </div>


        <!-- Step 2: Room Selection -->
        <div class="mb-6 sm:mb-8">
          <div class="flex justify-between items-center mb-3 sm:mb-4">
            <h3 class="text-lg sm:text-xl font-bold text-gray-700 flex items-center gap-2">
              📍 <span>هەنگاوی ٢: هەڵبژاردنی ژوورەکان</span>
            </h3>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            <div 
              v-for="room in rooms" 
              :key="room.id"
              @click="toggleRoom(room.id)"
              class="border-2 rounded-lg sm:rounded-xl p-3 sm:p-4 cursor-pointer transition-all hover:shadow-lg active:scale-95"
              :class="selectedRooms.includes(room.id) ? 'border-blue-500 bg-blue-50 shadow-md' : 'border-gray-300 hover:border-gray-400'"
            >
              <div class="flex justify-between items-start gap-2">
                <div class="flex-1 min-w-0">
                  <h4 class="font-bold text-base sm:text-lg truncate">{{ room.name }}</h4>
                  <p class="text-xs sm:text-sm text-gray-600 truncate">📍شوێن: {{ room.location }}</p>
                  <div class="mt-2 flex items-center gap-2">
                    <span class="inline-block bg-blue-200 text-blue-800 px-2 py-1 rounded text-xs sm:text-sm font-bold">
                      {{ room.capacity }} کورسی
                    </span>
                    <button @click.stop="openEditModal(room)" class="bg-green-600 rounded-md hover:text-blue-800 p-1" title="دەستکاری">
                      ✏️
                    </button>
                    <button @click.stop="confirmDeleteRoom(room)" class="bg-red-600 rounded-md  hover:text-red-800 p-1" title="سڕینەوە">
                      🗑️
                    </button>
                  </div>
                </div>
                <div 
                  class="w-6 h-6 sm:w-7 sm:h-7 rounded border-2 flex items-center justify-center flex-shrink-0"
                  :class="selectedRooms.includes(room.id) ? 'border-blue-500 bg-blue-500' : 'border-gray-400'"
                >
                  <svg v-if="selectedRooms.includes(room.id)" class="w-4 h-4 sm:w-5 sm:h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/>
                  </svg>
                </div>
              </div>
            </div>
          </div>
          <p class="text-xs sm:text-sm text-gray-600 mt-2 sm:mt-3 bg-gray-50 p-2 sm:p-3 rounded-lg">
            {{ selectedRooms.length > 0 ? `✅ ${selectedRooms.length} ژوور هەڵبژێردراوە` : 'ℹ️ بەتاڵی بهێڵەرەوە بۆ بەکارهێنانی هەموو ژوورەکان' }}
          </p>
        </div>


        <!-- Step 3: Class Selection -->
        <div class="mb-6 sm:mb-8">
          <h3 class="text-lg sm:text-xl font-bold text-gray-700 mb-3 sm:mb-4 flex items-center gap-2">
            👥 <span>هەنگاوی ٣: هەڵبژاردنی قۆناغەکان</span>
          </h3>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            <div 
              v-for="grade in grades" 
              :key="grade.id"
              class="border-2 rounded-lg sm:rounded-xl p-3 sm:p-4 cursor-pointer transition-all hover:shadow-lg active:scale-95"
              :class="isClassSelected(grade.id) ? 'border-green-500 bg-green-50 shadow-md' : 'border-gray-300 hover:border-gray-400'"
            >
              <div class="flex justify-between items-start mb-2 sm:mb-3 gap-2">
                <div @click="toggleClass(grade.id)" class="flex-1 min-w-0">
                  <h4 class="font-bold text-base sm:text-lg truncate">{{ grade.class_name }}</h4>
                  <span
                    v-if="grade.department?.name"
                    class="inline-block mt-1 text-xs font-semibold bg-blue-100 text-blue-800 px-2 py-0.5 rounded"
                  >
                    {{ grade.department.name }}
                  </span>
                </div>
                <div 
                  @click="toggleClass(grade.id)"
                  class="w-6 h-6 sm:w-7 sm:h-7 rounded border-2 flex items-center justify-center flex-shrink-0"
                  :class="isClassSelected(grade.id) ? 'border-green-500 bg-green-500' : 'border-gray-400'"
                >
                  <svg v-if="isClassSelected(grade.id)" class="w-4 h-4 sm:w-5 sm:h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/>
                  </svg>
                </div>
              </div>
              
              <div v-if="isClassSelected(grade.id)" class="mt-2 sm:mt-3" @click.stop>
                <label class="block text-xs sm:text-sm font-medium mb-1 sm:mb-2">ژمارەی خوێندکاران:</label>
                <!-- ✅ KEY FIX: @wheel.prevent stops scroll from changing the number -->
                <input 
                  :value="getClassCount(grade.id)"
                  @input="updateClassCount(grade.id, $event.target.value)"
                  @wheel.prevent
                  @focus="$event.target.addEventListener('wheel', e => e.preventDefault(), { passive: false })"
                  type="number"
                  inputmode="numeric"
                  min="1"
                  class="w-full border-2 border-green-500 rounded-lg px-3 py-2 text-center font-bold text-base sm:text-lg focus:ring-2 focus:ring-green-500 focus:outline-none no-spinner"
                />
              </div>
            </div>
          </div>
        </div>


        <!-- Summary -->
        <div v-if="selectedClasses.length > 0" class="mb-6 sm:mb-8 p-4 sm:p-6 bg-gradient-to-r from-purple-50 to-pink-50 rounded-lg sm:rounded-xl border-2 border-purple-300">
          <h4 class="text-lg sm:text-xl font-bold text-purple-800 mb-3 sm:mb-4 flex items-center gap-2">
            📊 <span>ئاماری خوێندکاران</span>
          </h4>
          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
            <div class="bg-white p-4 sm:p-5 rounded-lg sm:rounded-xl text-center shadow-md">
              <div class="text-2xl sm:text-3xl lg:text-4xl font-bold text-blue-600">{{ totalStudents }}</div>
              <div class="text-xs sm:text-sm text-gray-600 mt-1 sm:mt-2">کۆی خوێندکاران</div>
            </div>
            <div class="bg-white p-4 sm:p-5 rounded-lg sm:rounded-xl text-center shadow-md">
              <div class="text-2xl sm:text-3xl lg:text-4xl font-bold text-green-600">{{ totalCapacity }}</div>
              <div class="text-xs sm:text-sm text-gray-600 mt-1 sm:mt-2">کۆی کورسیەکان</div>
            </div>
            <div 
              class="p-4 sm:p-5 rounded-lg sm:rounded-xl text-center shadow-md border-2 transition-all"
              :class="remainingSeats >= 0 
                ? 'bg-white border-green-200' 
                : 'bg-red-50 border-red-400 animate-pulse'"
            >
              <div 
                class="text-2xl sm:text-3xl lg:text-4xl font-bold"
                :class="remainingSeats >= 0 ? 'text-green-600' : 'text-red-600'"
              >
                {{ remainingSeats }}
              </div>
              <div class="text-xs sm:text-sm text-gray-600 mt-1 sm:mt-2">کورسیی ماوە</div>
            </div>
          </div>

          <!-- Capacity exceeded warning banner -->
          <div 
            v-if="capacityExceeded"
            class="mt-4 p-4 bg-red-100 border-2 border-red-500 rounded-xl flex items-center gap-3 animate-pulse"
          >
            <span class="text-3xl">🚫</span>
            <div>
              <p class="font-bold text-red-700 text-base sm:text-lg">
                ژمارەی خوێندکاران زیاترە لە کورسیەکان!
              </p>
              <p class="text-red-600 text-sm mt-1">
                {{ totalStudents }} خوێندکار بۆ {{ totalCapacity }} کورسی — 
                <span class="font-bold">{{ totalStudents - totalCapacity }} زیادە</span>
              </p>
              <p class="text-red-500 text-xs mt-1">
                تکایە ژمارەی خوێندکاران کەمبکەرەوە یان ژوورێکی تر زیاد بکە
              </p>
            </div>
          </div>
        </div>


        <!-- Submit Button -->
        <div class="text-center">
          <button 
            @click="submitAllocation"
            :disabled="selectedClasses.length === 0 || capacityExceeded"
            class="w-full sm:w-auto font-bold text-base sm:text-lg lg:text-xl py-3 sm:py-4 px-6 sm:px-12 rounded-lg sm:rounded-xl shadow-lg transition-all active:scale-95"
            :class="capacityExceeded
              ? 'bg-red-400 text-white cursor-not-allowed opacity-80 shadow-none'
              : 'bg-blue-600 hover:bg-blue-700 text-white hover:shadow-xl disabled:opacity-50 disabled:cursor-not-allowed'"
          >
            <span v-if="capacityExceeded">🚫 کورسی پڕە — ناتوانرێت دابەشبکرێت</span>
            <span v-else>
              ✅ <span class="hidden sm:inline">دابەشکردنی خوێندکاران بۆ ژوورەکان</span>
              <span class="sm:hidden">دابەشکردن</span>
            </span>
          </button>
        </div>
      </div>
    </div>


    <!-- Create Room Modal -->
    <div v-if="showCreateRoomModal" class="fixed inset-0 bg-opacity-50 flex items-center justify-center z-50 p-4" @click.self="showCreateRoomModal = false">
      <div class="bg-white rounded-xl sm:rounded-2xl p-4 sm:p-6 w-full max-w-md shadow-2xl transform transition-all" dir="rtl">
        <h3 class="text-lg sm:text-xl font-bold mb-4 text-gray-800 flex items-center gap-2">
          ➕ <span>دروستکردنی ژووری نوێ</span>
        </h3>
        <form @submit.prevent="submitCreateRoom">
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">ناوی ژوور</label>
            <input v-model="roomForm.name" type="text" 
              class="w-full border-2 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 focus:outline-none" 
              placeholder="وەک نموونە: ژووری A" required />
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">شوێن</label>
            <input v-model="roomForm.location" type="text" 
              class="w-full border-2 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 focus:outline-none" 
              placeholder="وەک نموونە: نهۆمی یەکەم" />
          </div>
          <div class="grid grid-cols-2 gap-3 sm:gap-4 mb-4">
            <div>
              <label class="block text-sm font-medium mb-2">ڕیز</label>
              <!-- ✅ Also applied to room modal number inputs -->
              <input v-model.number="roomForm.rows" type="number" min="1" max="20"
                @wheel.prevent
                class="w-full border-2 rounded-lg px-3 py-2 text-center font-bold focus:ring-2 focus:ring-purple-500 focus:border-purple-500 focus:outline-none no-spinner" required />
            </div>
            <div>
              <label class="block text-sm font-medium mb-2">ستوون</label>
              <input v-model.number="roomForm.columns" type="number" min="1" max="20"
                @wheel.prevent
                class="w-full border-2 rounded-lg px-3 py-2 text-center font-bold focus:ring-2 focus:ring-purple-500 focus:border-purple-500 focus:outline-none no-spinner" required />
            </div>
          </div>
          <div class="mb-4 sm:mb-6 p-3 sm:p-4 bg-gradient-to-r from-blue-50 to-purple-50 rounded-lg text-center border-2 border-purple-200">
            <span class="font-bold text-sm sm:text-base">کۆی کورسیەکان: </span>
            <span class="text-blue-600 font-bold text-xl sm:text-2xl">{{ roomForm.rows * roomForm.columns }}</span>
          </div>
          <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 sm:gap-3">
            <button type="button" @click="showCreateRoomModal = false" 
              class="w-full sm:w-auto px-4 sm:px-6 py-2 sm:py-3 border-2 border-gray-300 rounded-lg hover:bg-gray-100 transition-all font-medium">
              پاشگەزبوونەوە
            </button>
            <button type="submit" :disabled="roomForm.processing"
              class="w-full sm:w-auto px-4 sm:px-6 py-2 sm:py-3 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-all disabled:opacity-50 font-bold shadow-md">
              <span v-if="!roomForm.processing">دروستکردن</span>
              <span v-else>چاوەڕوان بە...</span>
            </button>
          </div>
        </form>
      </div>
    </div>


    <!-- Edit Room Modal -->
    <div v-if="showEditRoomModal" class="fixed inset-0 bg-opacity-50 flex items-center justify-center z-50 p-4" @click.self="showEditRoomModal = false">
      <div class="bg-white rounded-xl sm:rounded-2xl p-4 sm:p-6 w-full max-w-md shadow-2xl transform transition-all" dir="rtl">
        <h3 class="text-lg sm:text-xl font-bold mb-4 text-gray-800 flex items-center gap-2">
          ✏️ <span>دەستکاری ژوور</span>
        </h3>
        <form @submit.prevent="submitEditRoom">
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">ناوی ژوور</label>
            <input v-model="editRoomForm.name" type="text" 
              class="w-full border-2 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none" required />
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium mb-2">شوێن</label>
            <input v-model="editRoomForm.location" type="text" 
              class="w-full border-2 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none" />
          </div>
          <div class="grid grid-cols-2 gap-3 sm:gap-4 mb-4">
            <div>
              <label class="block text-sm font-medium mb-2">ڕیز</label>
              <input v-model.number="editRoomForm.rows" type="number" min="1" max="20"
                @wheel.prevent
                class="w-full border-2 rounded-lg px-3 py-2 text-center font-bold focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none no-spinner" required />
            </div>
            <div>
              <label class="block text-sm font-medium mb-2">ستوون</label>
              <input v-model.number="editRoomForm.columns" type="number" min="1" max="20"
                @wheel.prevent
                class="w-full border-2 rounded-lg px-3 py-2 text-center font-bold focus:ring-2 focus:ring-blue-500 focus:border-blue-500 focus:outline-none no-spinner" required />
            </div>
          </div>
          <div class="mb-4 sm:mb-6 p-3 sm:p-4 bg-gradient-to-r from-blue-50 to-blue-100 rounded-lg text-center border-2 border-blue-200">
            <span class="font-bold text-sm sm:text-base">کۆی کورسیەکان: </span>
            <span class="text-blue-600 font-bold text-xl sm:text-2xl">{{ editRoomForm.rows * editRoomForm.columns }}</span>
          </div>
          <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 sm:gap-3">
            <button type="button" @click="showEditRoomModal = false" 
              class="w-full sm:w-auto px-4 sm:px-6 py-2 sm:py-3 border-2 border-gray-300 rounded-lg hover:bg-gray-100 transition-all font-medium">
              پاشگەزبوونەوە
            </button>
            <button type="submit" :disabled="editRoomForm.processing"
              class="w-full sm:w-auto px-4 sm:px-6 py-2 sm:py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-all disabled:opacity-50 font-bold shadow-md">
              <span v-if="!editRoomForm.processing">پاشەکەوتکردن</span>
              <span v-else>چاوەڕوان بە...</span>
            </button>
          </div>
        </form>
      </div>
    </div>


    <!-- Delete Room Confirmation Modal -->
    <div v-if="showDeleteRoomModal" class="fixed inset-0 bg-opacity-60 flex items-center justify-center z-50 p-4 animate-fadeIn">
      <div class="bg-white rounded-2xl p-6 sm:p-8 w-full max-w-md shadow-2xl transform transition-all animate-slideUp" dir="rtl">
        <div class="flex justify-center mb-4">
          <div class="w-16 h-16 sm:w-20 sm:h-20 bg-red-100 rounded-full flex items-center justify-center">
            <svg class="w-10 h-10 sm:w-12 sm:h-12 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
          </div>
        </div>
        <h3 class="text-xl sm:text-2xl font-bold text-center text-gray-800 mb-3">سڕینەوەی ژوور</h3>
        <p class="text-center text-gray-600 mb-6 text-sm sm:text-base leading-relaxed">
          دڵنیای لە سڕینەوەی ژووری <span class="font-bold text-red-600">{{ roomToDelete?.name }}</span>؟<br>
          ئەم کردارە ناگەڕێتەوە!
        </p>
        <div class="flex flex-col-reverse sm:flex-row gap-3">
          <button @click="showDeleteRoomModal = false"
            class="flex-1 px-6 py-3 border-2 border-gray-300 text-gray-700 rounded-xl hover:bg-gray-100 transition-all font-bold">
            نەخێر
          </button>
          <button @click="submitDeleteRoom"
            class="flex-1 px-6 py-3 bg-red-600 text-white rounded-xl hover:bg-red-700 transition-all font-bold shadow-lg hover:shadow-xl">
            بەڵێ، بیسڕەوە
          </button>
        </div>
      </div>
    </div>


    <!-- Clear All Confirmation Modal -->
    <div v-if="showClearAllModal" class="fixed inset-0 bg-opacity-60 flex items-center justify-center z-50 p-4 animate-fadeIn">
      <div class="bg-white rounded-2xl p-6 sm:p-8 w-full max-w-md shadow-2xl transform transition-all animate-slideUp" dir="rtl">
        <div class="flex justify-center mb-4">
          <div class="w-16 h-16 sm:w-20 sm:h-20 bg-red-100 rounded-full flex items-center justify-center">
            <svg class="w-10 h-10 sm:w-12 sm:h-12 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
          </div>
        </div>
        <h3 class="text-xl sm:text-2xl font-bold text-center text-gray-800 mb-3">ئاگاداری!</h3>
        <p class="text-center text-gray-600 mb-6 text-sm sm:text-base leading-relaxed">
          دڵنیای لە بەتاڵکردنەوە <span class="font-bold text-red-600">هەموو</span> دابەشکراوەکان؟<br>
          ئەم کردارە ناگەڕێتەوە!
        </p>
        <div class="flex flex-col-reverse sm:flex-row gap-3">
          <button @click="showClearAllModal = false"
            class="flex-1 px-6 py-3 border-2 border-gray-300 text-gray-700 rounded-xl hover:bg-gray-100 transition-all font-bold">
            نەخێر
          </button>
          <button @click="confirmClearAll"
            class="flex-1 px-6 py-3 bg-red-600 text-white rounded-xl hover:bg-red-700 transition-all font-bold shadow-lg hover:shadow-xl">
            بەڵێ، بەتاڵکردنەوە
          </button>
        </div>
      </div>
    </div>


    <!-- Clear Selected Rooms Confirmation Modal -->
    <div v-if="showClearRoomsModal" class="fixed inset-0 bg-opacity-60 flex items-center justify-center z-50 p-4 animate-fadeIn">
      <div class="bg-blue-100 rounded-2xl p-6 sm:p-8 w-full max-w-md shadow-2xl transform transition-all animate-slideUp" dir="rtl">
        <div class="flex justify-center mb-4">
          <div class="w-16 h-16 sm:w-20 sm:h-20 bg-orange-100 rounded-full flex items-center justify-center">
            <svg class="w-10 h-10 sm:w-12 sm:h-12 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
          </div>
        </div>
        <h3 class="text-xl sm:text-2xl font-bold text-center text-gray-800 mb-3">بەتاڵکردنەوە ژوورەکان</h3>
        <div class="bg-orange-50 border-2 border-orange-200 rounded-lg p-4 mb-4">
          <p class="text-center text-gray-700 text-sm sm:text-base mb-2">دڵنیای لە بەتاڵکردنەوە خوێندکارانی:</p>
          <p class="text-center font-bold text-orange-700 text-base sm:text-lg">{{ selectedRoomNames }}</p>
        </div>
        <p class="text-center text-gray-500 text-xs sm:text-sm mb-6">تەنها خوێندکارانی ئەم ژوورانە دەسڕدرێنەوە</p>
        <div class="flex flex-col-reverse sm:flex-row gap-3">
          <button @click="showClearRoomsModal = false"
            class="flex-1 px-6 py-3 border-2 border-gray-300 text-gray-700 rounded-xl hover:bg-gray-100 transition-all font-bold">
            نەخێر
          </button>
          <button @click="confirmClearRooms"
            class="flex-1 px-6 py-3 bg-blue-600 text-white rounded-xl hover:bg-blue-700 transition-all font-bold shadow-lg hover:shadow-xl">
            بەڵێ، بیسڕەوە
          </button>
        </div>
      </div>
    </div>
  </Layout>
</template>


<style scoped>
/* ✅ Hide the up/down spinner arrows on number inputs entirely */
.no-spinner::-webkit-outer-spin-button,
.no-spinner::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}

.no-spinner[type=number] {
  -moz-appearance: textfield;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes slideUp {
  from { 
    opacity: 0;
    transform: translateY(20px);
  }
  to { 
    opacity: 1;
    transform: translateY(0);
  }
}

.animate-fadeIn {
  animation: fadeIn 0.2s ease-out;
}

.animate-slideUp {
  animation: slideUp 0.3s ease-out;
}
</style>
