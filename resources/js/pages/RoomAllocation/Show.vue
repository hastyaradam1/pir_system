<script setup>
import Layout from '@/layouts/AppLayout.vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, onMounted, ref, watch } from 'vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage()

const props = defineProps({
  rooms: Array,
  unassignedSummaries: Array
})

const showFlashMessages = (flash) => {
  if (flash?.success) toast.success(flash.success)
  if (flash?.error) toast.error(flash.error)
}

onMounted(() => {
  showFlashMessages(page.props.flash)
})

watch(
  () => page.props.flash,
  (flash) => {
    showFlashMessages(flash)
  }
)

const classColors = {
  1: { bg: '#FED7AA', border: '#EA580C', text: '#7C2D12', name: 'یەکەم' },
  2: { bg: '#DBEAFE', border: '#3B82F6', text: '#1E40AF', name: 'دووەم' },
  3: { bg: '#D1FAE5', border: '#10B981', text: '#065F46', name: 'سێیەم' },
  4: { bg: '#FCE7F3', border: '#EC4899', text: '#9F1239', name: 'چوارەم' },
  5: { bg: '#E9D5FF', border: '#A855F7', text: '#6B21A8', name: 'پێنجەم' },
  6: { bg: '#FEF3C7', border: '#F59E0B', text: '#92400E', name: 'شەشەم' },
  7: { bg: '#CFFAFE', border: '#06B6D4', text: '#164E63', name: 'حەوتەم' },
  8: { bg: '#FEE2E2', border: '#EF4444', text: '#991B1B', name: 'هەشتەم' },
  9: { bg: '#E0E7FF', border: '#6366F1', text: '#312E81', name: 'نۆیەم' },
  10: { bg: '#FAE8FF', border: '#D946EF', text: '#86198F', name: 'دەیەم' }
}

const getClassColor = (classId) => {
  return classColors[classId] || { bg: '#E5E7EB', border: '#9CA3AF', text: '#1F2937', name: 'نەزانراو' }
}

const editMode = ref(false)
const dragMode = ref('card')
const draggingData = ref(null)
const selectedForSwap = ref(null)
const selectedTimeFilter = ref('all')
const studentSearch = ref('')

const showAddModal = ref(false)
const addSeatTarget = ref(null)
const addStudentQuery = ref('')
const availableStudents = ref([])
const selectedAvailableStudent = ref(null)
const isSearchingAvailableStudents = ref(false)
const isAssigningCard = ref(false)

const showDeleteModal = ref(false)
const deleteSeatTarget = ref(null)
const isRemovingCard = ref(false)

let availableStudentSearchTimeout = null

const getSeatLabel = (row, col) => `${String.fromCharCode(64 + row)}${col}`

const getSeat = (seatMap, row, col) => {
  return seatMap.find(seat => seat.row === row && seat.column === col)
}

const formatTime = (time24) => {
  if (!time24) return time24

  const parts = time24.split(':')
  let hours = parseInt(parts[0], 10)
  const minutes = parts[1] || '00'
  const period = hours >= 12 ? 'PM' : 'AM'
  hours = hours % 12
  hours = hours === 0 ? 12 : hours

  return `${hours}:${minutes} ${period}`
}

const allTimes = computed(() => {
  const times = new Set()

  props.rooms.forEach(room => {
    room.time_slots.forEach(slot => {
      times.add(slot.time)
    })
  })

  return Array.from(times).sort()
})

const timeFilteredRooms = computed(() => {
  if (selectedTimeFilter.value === 'all') {
    return props.rooms
  }

  return props.rooms
    .map(room => ({
      ...room,
      time_slots: room.time_slots.filter(slot => slot.time === selectedTimeFilter.value)
    }))
    .filter(room => room.time_slots.length > 0)
})

const normalizeText = (text) => {
  if (!text) return ''
  return String(text).toLowerCase()
    .replace(/\u200C/g, '') // Remove Zero Width Non-Joiner
    .replace(/ك/g, 'ک')
    .replace(/ي/g, 'ی')
    .replace(/ى/g, 'ی')
    .replace(/أ/g, 'ا')
    .replace(/إ/g, 'ا')
    .replace(/آ/g, 'ا')
    .replace(/ة/g, 'ە')
    .replace(/ه/g, 'ە')
}

const normalizedStudentSearch = computed(() => normalizeText(studentSearch.value.trim()))

const studentMatchesSearch = (student, query = normalizedStudentSearch.value) => {
  if (!student || !query) return false

  return [student.name, student.serial_number]
    .filter(Boolean)
    .some(value => normalizeText(String(value)).startsWith(query))
}

const searchResults = computed(() => {
  if (!normalizedStudentSearch.value) return []

  const results = []
  timeFilteredRooms.value.forEach(room => {
    room.time_slots.forEach(slot => {
      slot.seat_map.forEach(seat => {
        if (seat.student && studentMatchesSearch(seat.student)) {
          results.push({
            student: seat.student,
            roomName: room.name,
            time: slot.time,
            seatLabel: getSeatLabel(seat.row, seat.column)
          })
        }
      })
    })
  })
  return results
})

const filteredRooms = computed(() => {
  if (!normalizedStudentSearch.value) {
    return timeFilteredRooms.value
  }

  return timeFilteredRooms.value
    .map(room => ({
      ...room,
      time_slots: room.time_slots.filter(slot =>
        slot.seat_map.some(seat => studentMatchesSearch(seat.student))
      )
    }))
    .filter(room => room.time_slots.length > 0)
})

const filteredUnassignedSummaries = computed(() => {
  if (selectedTimeFilter.value === 'all') {
    return props.unassignedSummaries
  }

  return props.unassignedSummaries.filter(summary => summary.time === selectedTimeFilter.value)
})

const duplicateAlerts = computed(() => {
  const groupedByTime = new Map()

  timeFilteredRooms.value.forEach(room => {
    room.time_slots.forEach(slot => {
      const timeEntries = groupedByTime.get(slot.time) ?? new Map()

      slot.seat_map.forEach(seat => {
        if (!seat.student?.id) return

        const studentEntry = timeEntries.get(seat.student.id) ?? {
          studentId: seat.student.id,
          studentName: seat.student.name,
          locations: []
        }

        studentEntry.locations.push({
          roomId: room.id,
          roomName: room.name,
          seatLabel: getSeatLabel(seat.row, seat.column)
        })

        timeEntries.set(seat.student.id, studentEntry)
      })

      groupedByTime.set(slot.time, timeEntries)
    })
  })

  return Array.from(groupedByTime.entries())
    .map(([time, students]) => ({
      time,
      duplicates: Array.from(students.values()).filter(student => student.locations.length > 1)
    }))
    .filter(alert => alert.duplicates.length > 0)
})

const totalDuplicateStudents = computed(() => {
  return duplicateAlerts.value.reduce((sum, alert) => sum + alert.duplicates.length, 0)
})

const getClassStats = (seatMap) => {
  const stats = {}

  seatMap.forEach(seat => {
    if (!seat.student?.class_id) return

    const classId = seat.student.class_id
    const color = getClassColor(classId)
    stats[classId] = {
      count: (stats[classId]?.count || 0) + 1,
      name: seat.student.class_name || color.name,
      color
    }
  })

  return Object.entries(stats)
    .sort(([a], [b]) => Number(a) - Number(b))
    .map(([, value]) => value)
}

const handleAutoScroll = (event) => {
  const threshold = 100
  const speed = 15
  const viewportHeight = window.innerHeight

  if (event.clientY < threshold) {
    window.scrollBy(0, -speed)
  } else if (viewportHeight - event.clientY < threshold) {
    window.scrollBy(0, speed)
  }
}

const reloadAllocationData = () => {
  router.reload({
    only: ['rooms', 'unassignedSummaries'],
    preserveScroll: true
  })
}

const resetAddModalState = () => {
  showAddModal.value = false
  addSeatTarget.value = null
  addStudentQuery.value = ''
  availableStudents.value = []
  selectedAvailableStudent.value = null
  isSearchingAvailableStudents.value = false
  isAssigningCard.value = false

  if (availableStudentSearchTimeout) {
    clearTimeout(availableStudentSearchTimeout)
    availableStudentSearchTimeout = null
  }
}

const closeAddModal = () => {
  resetAddModalState()
}

const openAddModal = (room, time, row, col) => {
  if (!editMode.value) return

  selectedForSwap.value = null
  addSeatTarget.value = {
    roomId: room.id,
    roomName: room.name,
    time,
    row,
    col
  }
  showAddModal.value = true
}

const closeDeleteModal = () => {
  showDeleteModal.value = false
  deleteSeatTarget.value = null
  isRemovingCard.value = false
}

const openDeleteModal = (room, time, row, col, student) => {
  if (!editMode.value) return

  selectedForSwap.value = null
  deleteSeatTarget.value = {
    roomId: room.id,
    roomName: room.name,
    time,
    row,
    col,
    student
  }
  showDeleteModal.value = true
}

watch(addStudentQuery, (newValue) => {
  selectedAvailableStudent.value = null

  if (availableStudentSearchTimeout) {
    clearTimeout(availableStudentSearchTimeout)
    availableStudentSearchTimeout = null
  }

  if (!showAddModal.value || !addSeatTarget.value || newValue.trim().length < 2) {
    availableStudents.value = []
    isSearchingAvailableStudents.value = false
    return
  }

  availableStudentSearchTimeout = setTimeout(async () => {
    isSearchingAvailableStudents.value = true

    try {
      const response = await axios.get(route('room-allocation.available-students'), {
        params: {
          exam_time: addSeatTarget.value.time,
          query: newValue.trim()
        }
      })

      availableStudents.value = response.data
    } catch (error) {
      availableStudents.value = []
      toast.error(error.response?.data?.message || 'ناتوانرێت خوێندکار بدۆزرێتەوە.')
    } finally {
      isSearchingAvailableStudents.value = false
    }
  }, 300)
})

watch(selectedTimeFilter, () => {
  selectedForSwap.value = null
})

const submitAssignCard = async () => {
  if (!addSeatTarget.value || !selectedAvailableStudent.value || isAssigningCard.value) {
    if (!selectedAvailableStudent.value) {
      toast.error('تکایە سەرەتا خوێندکارێک هەڵبژێرە.')
    }
    return
  }

  isAssigningCard.value = true

  try {
    const response = await axios.post(route('room-allocation.assign-card'), {
      student_id: selectedAvailableStudent.value.id,
      room_id: addSeatTarget.value.roomId,
      exam_time: addSeatTarget.value.time,
      row: addSeatTarget.value.row,
      column: addSeatTarget.value.col
    })

    closeAddModal()
    toast.success(response.data?.message || 'خوێندکار بە سەرکەوتوویی زیادکرا.')
    reloadAllocationData()
  } catch (error) {
    toast.error(error.response?.data?.message || 'ناتوانرێت خوێندکار زیاد بکرێت.')
  } finally {
    isAssigningCard.value = false
  }
}

const submitRemoveCard = async () => {
  if (!deleteSeatTarget.value || isRemovingCard.value) return

  isRemovingCard.value = true

  try {
    const response = await axios.post(route('room-allocation.remove-card'), {
      student_id: deleteSeatTarget.value.student.id,
      room_id: deleteSeatTarget.value.roomId,
      exam_time: deleteSeatTarget.value.time,
      row: deleteSeatTarget.value.row,
      column: deleteSeatTarget.value.col
    })

    closeDeleteModal()
    toast.success(response.data?.message || 'خوێندکار بە سەرکەوتوویی لابرا.')
    reloadAllocationData()
  } catch (error) {
    toast.error(error.response?.data?.message || 'ناتوانرێت خوێندکار لاببرێت.')
  } finally {
    isRemovingCard.value = false
  }
}

const isSelectedForSwap = (roomId, time, row, col) => {
  const selected = selectedForSwap.value

  return selected &&
    selected.roomId === roomId &&
    selected.time === time &&
    selected.row === row &&
    selected.col === col
}

const canSwapToSeat = (seat, roomId, time, row, col) => {
  if (!editMode.value || dragMode.value !== 'swap') return false
  if (!selectedForSwap.value) return !!seat?.student
  if (isSelectedForSwap(roomId, time, row, col)) return true
  return true
}

const submitSwap = (from, roomId, time, row, col) => {
  router.post(route('room-allocation.move-card'), {
    from: {
      room_id: from.roomId,
      exam_time: from.time,
      row: from.row,
      column: from.col,
      student_id: from.student.id
    },
    to: {
      room_id: roomId,
      exam_time: time,
      row,
      column: col
    }
  }, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('شوێنەکە بە سەرکەوتوویی نوێکرایەوە.')
      selectedForSwap.value = null
    },
    onError: () => {
      toast.error('ناتوانرێت خوێندکار بگوازرێتەوە.')
      selectedForSwap.value = null
    }
  })
}

const onSeatClick = (seat, roomId, time, row, col) => {
  if (!editMode.value || dragMode.value !== 'swap') return

  const student = seat?.student ?? null

  if (!selectedForSwap.value) {
    if (!student) return

    selectedForSwap.value = { student, roomId, time, row, col }
    toast.info(`${student.name} هەڵبژێردرا بۆ گواستنەوە.`)
    return
  }

  const from = selectedForSwap.value

  if (
    from.roomId === roomId &&
    from.time === time &&
    from.row === row &&
    from.col === col
  ) {
    selectedForSwap.value = null
    toast.info('هەڵبژاردنی گواستنەوە هەڵوەشایەوە.')
    return
  }

  submitSwap(from, roomId, time, row, col)
}

const toggleEditMode = () => {
  editMode.value = !editMode.value
  selectedForSwap.value = null
  draggingData.value = null

  if (!editMode.value) {
    closeAddModal()
    closeDeleteModal()
  }
}

const onCardDragStart = (event, student, roomId, time, row, col) => {
  if (!editMode.value || dragMode.value !== 'card') return

  draggingData.value = {
    type: 'card',
    student,
    fromRoomId: roomId,
    fromTime: time,
    fromRow: row,
    fromCol: col
  }

  event.dataTransfer.effectAllowed = 'move'
  event.dataTransfer.setData('text/plain', JSON.stringify(draggingData.value))
  event.target.style.opacity = '0.4'
}

const onCardDragEnd = (event) => {
  event.target.style.opacity = '1'
}

const onCardDragOver = (event) => {
  if (!editMode.value || dragMode.value !== 'card' || !draggingData.value) return

  event.preventDefault()
  handleAutoScroll(event)
  event.dataTransfer.dropEffect = 'move'
}

const onCardDrop = (event, toRoomId, toTime, toRow, toCol) => {
  if (!editMode.value || dragMode.value !== 'card') return

  event.preventDefault()
  event.stopPropagation()

  if (!draggingData.value || draggingData.value.type !== 'card') return

  const data = draggingData.value

  if (
    data.fromRoomId === toRoomId &&
    data.fromTime === toTime &&
    data.fromRow === toRow &&
    data.fromCol === toCol
  ) {
    draggingData.value = null
    return
  }

  router.post(route('room-allocation.move-card'), {
    from: {
      room_id: data.fromRoomId,
      exam_time: data.fromTime,
      row: data.fromRow,
      column: data.fromCol,
      student_id: data.student.id
    },
    to: {
      room_id: toRoomId,
      exam_time: toTime,
      row: toRow,
      column: toCol
    }
  }, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success('شوێنەکە بە سەرکەوتوویی نوێکرایەوە.')
      draggingData.value = null
    },
    onError: () => {
      toast.error('ناتوانرێت خوێندکار بگوازرێتەوە.')
      draggingData.value = null
    }
  })
}

const onRowDragStart = (event, roomId, time, row, seatMap, maxColumns) => {
  if (!editMode.value || dragMode.value !== 'row') return

  const students = []

  for (let col = 1; col <= maxColumns; col++) {
    const seat = getSeat(seatMap, row, col)
    if (seat?.student) students.push({ student: seat.student, col })
  }

  draggingData.value = {
    type: 'row',
    students,
    fromRoomId: roomId,
    fromTime: time,
    fromRow: row
  }

  event.dataTransfer.effectAllowed = 'move'
  event.dataTransfer.setData('text/plain', JSON.stringify(draggingData.value))
  event.target.style.opacity = '0.5'
}

const onRowDragEnd = (event) => {
  event.target.style.opacity = '1'
}

const onRowDragOver = (event) => {
  if (!editMode.value || dragMode.value !== 'row' || !draggingData.value) return

  event.preventDefault()
  handleAutoScroll(event)
  event.dataTransfer.dropEffect = 'move'
}

const onRowDrop = (event, toRoomId, toTime, toRow) => {
  if (!editMode.value || dragMode.value !== 'row') return

  event.preventDefault()
  event.stopPropagation()

  if (!draggingData.value || draggingData.value.type !== 'row') return

  const data = draggingData.value

  if (data.fromRoomId === toRoomId && data.fromTime === toTime && data.fromRow === toRow) {
    draggingData.value = null
    return
  }

  router.post(route('room-allocation.move-row'), {
    from: {
      room_id: data.fromRoomId,
      exam_time: data.fromTime,
      row: data.fromRow
    },
    to: {
      room_id: toRoomId,
      exam_time: toTime,
      row: toRow
    }
  }, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success(`ڕیز ${String.fromCharCode(64 + data.fromRow)} بە سەرکەوتوویی گوازرایەوە.`)
      draggingData.value = null
    },
    onError: () => {
      toast.error('ناتوانرێت ڕیزەکە بگوازرێتەوە.')
      draggingData.value = null
    }
  })
}

const onColumnDragStart = (event, roomId, time, col, seatMap, maxRows) => {
  if (!editMode.value || dragMode.value !== 'column') return

  const students = []

  for (let row = 1; row <= maxRows; row++) {
    const seat = getSeat(seatMap, row, col)
    if (seat?.student) students.push({ student: seat.student, row })
  }

  draggingData.value = {
    type: 'column',
    students,
    fromRoomId: roomId,
    fromTime: time,
    fromCol: col
  }

  event.dataTransfer.effectAllowed = 'move'
  event.dataTransfer.setData('text/plain', JSON.stringify(draggingData.value))
  event.target.style.opacity = '0.5'
}

const onColumnDragEnd = (event) => {
  event.target.style.opacity = '1'
}

const onColumnDragOver = (event) => {
  if (!editMode.value || dragMode.value !== 'column' || !draggingData.value) return

  event.preventDefault()
  handleAutoScroll(event)
  event.dataTransfer.dropEffect = 'move'
}

const onColumnDrop = (event, toRoomId, toTime, toCol) => {
  if (!editMode.value || dragMode.value !== 'column') return

  event.preventDefault()
  event.stopPropagation()

  if (!draggingData.value || draggingData.value.type !== 'column') return

  const data = draggingData.value

  if (data.fromRoomId === toRoomId && data.fromTime === toTime && data.fromCol === toCol) {
    draggingData.value = null
    return
  }

  router.post(route('room-allocation.move-column'), {
    from: {
      room_id: data.fromRoomId,
      exam_time: data.fromTime,
      column: data.fromCol
    },
    to: {
      room_id: toRoomId,
      exam_time: toTime,
      column: toCol
    }
  }, {
    preserveScroll: true,
    onSuccess: () => {
      toast.success(`ستوون ${data.fromCol} بە سەرکەوتوویی گوازرایەوە.`)
      draggingData.value = null
    },
    onError: () => {
      toast.error('ناتوانرێت ستوونەکە بگوازرێتەوە.')
      draggingData.value = null
    }
  })
}
</script>

<template>
  <Layout>
    <div class="roles p-4" dir="rtl">
      <div class="mb-6">
        <div class="mb-4 flex items-center justify-between gap-3 flex-wrap">
          <h2 class="text-2xl font-bold text-gray-700">پیشاندانی دابەشکردنی ژوورەکان</h2>

          <div class="flex gap-2 flex-wrap">
            <button
              @click="toggleEditMode"
              class="flex items-center rounded-lg px-4 py-2 text-sm font-bold shadow-md transition-all"
              :class="editMode ? 'bg-green-600 text-white hover:bg-green-700' : 'bg-purple-600 text-white hover:bg-purple-700'"
            >
              <span v-if="editMode">دۆخی دەستکاری چالاکە</span>
              <span v-else>دەستکاری</span>
            </button>

            <a
              :href="route('room-allocation.print')"
              target="_blank"
              class="flex items-center rounded-lg bg-gray-600 px-4 py-2 text-sm font-bold text-white hover:bg-gray-700"
            >
              چاپکردن
            </a>

            <Link
              :href="route('room-allocation.index')"
              class="flex items-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-bold text-white hover:bg-blue-700"
            >
              گەڕانەوە
            </Link>
          </div>
        </div>

        <div
          v-if="duplicateAlerts.length > 0"
          class="mb-4 rounded-xl border-2 border-red-300 bg-gradient-to-r from-red-50 to-amber-50 p-4 shadow-lg"
        >
          <div class="mb-3 flex items-center justify-between gap-3 flex-wrap">
            <h3 class="text-lg font-bold text-red-800">ئاگاداری دووبارەبوونی خوێندکار</h3>
            <span class="rounded-full bg-red-600 px-3 py-1 text-sm font-bold text-white">
              {{ totalDuplicateStudents }} خوێندکار دووبارەبوو
            </span>
          </div>

          <div class="space-y-3">
            <div
              v-for="alert in duplicateAlerts"
              :key="alert.time"
              class="rounded-lg border border-red-200 bg-white/90 p-3"
            >
              <div class="mb-2 text-sm font-bold text-red-700">
                کات {{ formatTime(alert.time) }}
              </div>

              <div class="flex flex-wrap gap-2">
                <div
                  v-for="duplicate in alert.duplicates"
                  :key="`${alert.time}-${duplicate.studentId}`"
                  class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-900"
                >
                  {{ duplicate.studentName }} دووبارە بووە لە
                  {{ duplicate.locations.map(location => `${location.roomName} (${location.seatLabel})`).join(', ') }}
                </div>
              </div>
            </div>
          </div>
        </div>

        <div
          v-if="filteredUnassignedSummaries.length > 0"
          class="mb-4 rounded-xl border-2 border-amber-300 bg-gradient-to-r from-amber-50 to-orange-50 p-4 shadow-lg"
        >
          <div class="mb-3 flex items-center justify-between gap-3 flex-wrap">
            <h3 class="text-lg font-bold text-amber-900">ئاماری خوێندکارانی بێ ژوور</h3>
            <span class="rounded-full bg-amber-600 px-3 py-1 text-sm font-bold text-white">
              {{ filteredUnassignedSummaries.length }} کاتی تاقیکردنەوە
            </span>
          </div>

          <div class="space-y-3">
            <div
              v-for="summary in filteredUnassignedSummaries"
              :key="summary.time"
              class="rounded-lg border border-amber-200 bg-white/90 p-3"
            >
              <div class="mb-2 text-sm font-bold text-amber-800">
                کات {{ formatTime(summary.time) }}
              </div>

              <div class="flex flex-wrap gap-2">
                <div
                  v-for="stage in summary.stages"
                  :key="`${summary.time}-${stage.class_id}`"
                  class="rounded-lg border border-amber-300 bg-amber-100 px-3 py-2 text-sm font-semibold text-amber-900"
                >
                  {{ stage.class_name }}
                  <span v-if="stage.department_name" class="text-xs opacity-75">({{ stage.department_name }})</span>
                  = {{ stage.unassigned_students }} خوێندکار
                </div>
              </div>
            </div>
          </div>
        </div>

        <div
          v-if="editMode"
          class="mb-4 rounded-xl border-2 border-green-300 bg-gradient-to-r from-green-50 to-blue-50 p-5 shadow-lg"
        >
          <div class="mb-3">
            <h4 class="mb-3 text-lg font-bold text-green-800">ئامرازەکانی دەستکاری</h4>

            <div class="flex gap-3 flex-wrap">
              <button
                @click="dragMode = 'card'; selectedForSwap = null"
                class="flex items-center gap-2 rounded-lg px-6 py-3 font-bold transition-all"
                :class="dragMode === 'card' ? 'bg-blue-600 text-white shadow-lg' : 'border-2 border-blue-300 bg-white text-blue-600'"
              >
                <span>گواستنەوەی کارت</span>
              </button>

              <button
                @click="dragMode = 'swap'; selectedForSwap = null"
                class="flex items-center gap-2 rounded-lg px-6 py-3 font-bold transition-all"
                :class="dragMode === 'swap' ? 'bg-teal-600 text-white shadow-lg' : 'border-2 border-teal-300 bg-white text-teal-600'"
              >
                <span>گۆڕینی شوێن</span>
              </button>

              <button
                @click="dragMode = 'row'; selectedForSwap = null"
                class="flex items-center gap-2 rounded-lg px-6 py-3 font-bold transition-all"
                :class="dragMode === 'row' ? 'bg-orange-600 text-white shadow-lg' : 'border-2 border-orange-300 bg-white text-orange-600'"
              >
                <span>گواستنەوەی ڕیز</span>
              </button>

              <button
                @click="dragMode = 'column'; selectedForSwap = null"
                class="flex items-center gap-2 rounded-lg px-6 py-3 font-bold transition-all"
                :class="dragMode === 'column' ? 'bg-purple-600 text-white shadow-lg' : 'border-2 border-purple-300 bg-white text-purple-600'"
              >
                <span>گواستنەوەی ستوون</span>
              </button>
            </div>
          </div>

          <p class="mt-2 text-sm text-gray-600">
            <span v-if="dragMode === 'card'">هەر کارتی خوێندکار بۆ شوێنێکی تر ڕابکێشە. دوگمەی زیادکردن لە شوێنی بەتاڵ بەکاربهێنە و دوگمەی سڕینەوە لە شوێنی پڕ.</span>
            <span v-else-if="dragMode === 'swap'">
              سەرەتا لەسەر خوێندکارێک کلیک بکە، پاشان لەسەر شوێنێکی پڕ یان بەتاڵ کلیک بکە بۆ گۆڕین یان گواستنەوە.
              <span v-if="selectedForSwap" class="font-bold text-teal-700"> هەڵبژێردراو: {{ selectedForSwap.student.name }}</span>
            </span>
            <span v-else-if="dragMode === 'row'">سەری ڕیز ڕابکێشە بۆ گواستنەوە یان گۆڕینی تەواوی ڕیزەکە.</span>
            <span v-else>سەری ستوون ڕابکێشە بۆ گواستنەوە یان گۆڕینی تەواوی ستوونەکە.</span>
          </p>

          <div v-if="dragMode === 'swap' && selectedForSwap" class="mt-3">
            <button
              @click="selectedForSwap = null"
              class="rounded-lg border-2 border-red-300 bg-red-100 px-4 py-2 text-sm font-bold text-red-600 transition-all hover:bg-red-200"
            >
              هەڵوەشاندنەوەی هەڵبژاردن
            </button>
          </div>
        </div>

        <div class="rounded-lg border-2 border-purple-300 bg-gradient-to-r from-purple-50 to-blue-50 p-4">
          <div class="flex items-center gap-4 flex-wrap">
            <label class="text-lg font-bold text-purple-800">کاتی تاقیکردنەوە</label>

            <div class="flex gap-2 flex-wrap">
              <button
                @click="selectedTimeFilter = 'all'"
                class="rounded-lg px-6 py-2 font-bold transition-all"
                :class="selectedTimeFilter === 'all'
                  ? 'bg-purple-600 text-white shadow-lg'
                  : 'border-2 border-purple-300 bg-white text-purple-600 hover:bg-purple-100'"
              >
                هەموویان
              </button>

              <button
                v-for="time in allTimes"
                :key="time"
                @click="selectedTimeFilter = time"
                class="whitespace-nowrap rounded-lg px-6 py-2 font-bold transition-all"
                :class="selectedTimeFilter === time
                  ? 'bg-blue-600 text-white shadow-lg'
                  : 'border-2 border-blue-300 bg-white text-blue-600 hover:bg-blue-100'"
              >
                {{ formatTime(time) }}
              </button>
            </div>
          </div>
        </div>

        <div class="mt-4 rounded-xl border-2 border-slate-200 bg-white p-4 shadow-sm">
          <div class="flex items-center gap-3 flex-wrap">
            <label for="student-search" class="text-base font-bold text-slate-700">گەڕان بە خوێندکار لە ژوورەکان</label>
            <input
              id="student-search"
              v-model="studentSearch"
              type="text"
              placeholder="گەڕان بە ناو یان ژمارەی سریاڵ"
              class="min-w-[260px] flex-1 rounded-lg border-2 border-slate-200 px-4 py-2 text-sm outline-none transition focus:border-blue-400"
            >
            <button
              v-if="studentSearch"
              @click="studentSearch = ''"
              class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50"
            >
              پاککردنەوە
            </button>
          </div>

          <div v-if="studentSearch && searchResults.length > 0" class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-lg">
            <h4 class="font-bold text-blue-800 mb-2">ئەنجامەکانی گەڕان ({{ searchResults.length }}):</h4>
            <ul class="space-y-1">
              <li v-for="(result, index) in searchResults" :key="index" class="text-sm">
                <span class="font-bold text-gray-800">{{ result.student.name }}</span>
                - ژووری <span class="font-semibold text-blue-700">{{ result.roomName }}</span>
                (کات: {{ formatTime(result.time) }})
                - کورسی: <span class="font-bold bg-white px-1 border rounded">{{ result.seatLabel }}</span>
              </li>
            </ul>
          </div>
        </div>
      </div>

      <div v-if="filteredRooms.length === 0" class="rounded-lg bg-gray-100 py-12 text-center">
        <div class="mb-4 text-2xl">هیچ نەدۆزرایەوە</div>
        <h3 class="text-lg font-bold text-gray-600">
          {{ studentSearch ? 'هیچ خوێندکارێک لەگەڵ گەڕانی ئێستا ناگونجێت.' : 'هیچ دابەشکردنێکی ژوور نەدۆزرایەوە.' }}
        </h3>
      </div>

      <div v-else class="space-y-8">
        <div
          v-for="room in filteredRooms"
          :key="room.id"
          class="rounded-2xl bg-white p-6 shadow-2xl"
        >
          <div class="mb-6 border-b-2 border-blue-500 pb-4">
            <h3 class="text-3xl font-bold text-gray-800">{{ room.name }}</h3>
            <div class="mt-3 flex flex-wrap gap-4 text-sm text-gray-600">
              <span>شوێن: {{ room.location || 'نییە' }}</span>
              <span>{{ room.rows }} ڕیز</span>x<span>{{ room.columns }} ستوون</span>
            </div>
          </div>

          <div class="space-y-8">
            <div
              v-for="(timeSlot, tsIndex) in room.time_slots"
              :key="tsIndex"
              class="rounded-xl border-2 border-blue-200 bg-gradient-to-br from-blue-50 to-white p-4"
            >
              <div class="mb-4 rounded-lg bg-blue-600 p-3 text-white">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                  <h4 class="text-xl font-bold">{{ formatTime(timeSlot.time) }}</h4>
                  <span class="rounded-full bg-white px-3 py-1 text-sm font-bold text-blue-600">
                    {{ timeSlot.student_count }} خوێندکار
                  </span>
                </div>
              </div>

              <div class="overflow-x-auto pb-4">
                <div class="inline-block min-w-full">
                  <div class="mb-2 flex">
                    <div class="w-12 flex-shrink-0"></div>

                    <div
                      v-for="col in room.columns"
                      :key="col"
                      class="seat-cell"
                    >
                      <div
                        class="column-header"
                        :class="{
                          'active-drag-target cursor-move hover:bg-purple-200': editMode && dragMode === 'column',
                          'border-2 border-purple-400 bg-purple-100': editMode && dragMode === 'column'
                        }"
                        :draggable="editMode && dragMode === 'column'"
                        @dragstart="onColumnDragStart($event, room.id, timeSlot.time, col, timeSlot.seat_map, room.rows)"
                        @dragend="onColumnDragEnd"
                        @dragover="onColumnDragOver($event)"
                        @drop="onColumnDrop($event, room.id, timeSlot.time, col)"
                      >
                        <span class="font-bold text-gray-700">{{ col }}</span>
                        <span v-if="editMode && dragMode === 'column'" class="font-bold text-purple-600">گواستنەوە</span>
                      </div>
                    </div>
                  </div>

                  <div
                    v-for="row in room.rows"
                    :key="row"
                    class="mb-2 flex"
                  >
                    <div class="w-12 flex-shrink-0">
                      <div
                        class="row-header"
                        :class="{
                          'active-drag-target cursor-move hover:bg-orange-200': editMode && dragMode === 'row',
                          'border-2 border-orange-400 bg-orange-100': editMode && dragMode === 'row'
                        }"
                        :draggable="editMode && dragMode === 'row'"
                        @dragstart="onRowDragStart($event, room.id, timeSlot.time, row, timeSlot.seat_map, room.columns)"
                        @dragend="onRowDragEnd"
                        @dragover="onRowDragOver($event)"
                        @drop="onRowDrop($event, room.id, timeSlot.time, row)"
                      >
                        <span class="font-bold text-gray-700">{{ String.fromCharCode(64 + row) }}</span>
                        <span v-if="editMode && dragMode === 'row'" class="font-bold text-orange-600">گواستنەوە</span>
                      </div>
                    </div>

                    <div
                      v-for="col in room.columns"
                      :key="`${row}-${col}`"
                      class="seat-cell"
                    >
                      <div
                        class="seat-box"
                        :class="{
                          'has-student': getSeat(timeSlot.seat_map, row, col)?.student,
                          'is-empty': !getSeat(timeSlot.seat_map, row, col)?.student,
                          'active-drag-target cursor-move': editMode && dragMode === 'card' && getSeat(timeSlot.seat_map, row, col)?.student,
                          'drop-zone': editMode && dragMode === 'card',
                          'swap-selected': editMode && dragMode === 'swap' && isSelectedForSwap(room.id, timeSlot.time, row, col),
                          'swap-hover cursor-pointer': canSwapToSeat(getSeat(timeSlot.seat_map, row, col), room.id, timeSlot.time, row, col),
                          'search-match': studentSearch && studentMatchesSearch(getSeat(timeSlot.seat_map, row, col)?.student)
                        }"
                        :style="getSeat(timeSlot.seat_map, row, col)?.student ? {
                          backgroundColor: getClassColor(getSeat(timeSlot.seat_map, row, col).student.class_id).bg,
                          borderColor: isSelectedForSwap(room.id, timeSlot.time, row, col)
                            ? '#0d9488'
                            : getClassColor(getSeat(timeSlot.seat_map, row, col).student.class_id).border
                        } : {}"
                        :draggable="editMode && dragMode === 'card' && !!getSeat(timeSlot.seat_map, row, col)?.student"
                        @dragstart="getSeat(timeSlot.seat_map, row, col)?.student && onCardDragStart($event, getSeat(timeSlot.seat_map, row, col).student, room.id, timeSlot.time, row, col)"
                        @dragend="onCardDragEnd"
                        @dragover="onCardDragOver($event)"
                        @drop="onCardDrop($event, room.id, timeSlot.time, row, col)"
                        @click="onSeatClick(getSeat(timeSlot.seat_map, row, col), room.id, timeSlot.time, row, col)"
                      >
                        <button
                          v-if="editMode && dragMode === 'card' && getSeat(timeSlot.seat_map, row, col)?.student"
                          type="button"
                          class="seat-action-button delete-action"
                          @click.stop="openDeleteModal(room, timeSlot.time, row, col, getSeat(timeSlot.seat_map, row, col).student)"
                        >
                          سڕینەوە
                        </button>

                        <button
                          v-if="editMode && dragMode === 'card' && !getSeat(timeSlot.seat_map, row, col)?.student"
                          type="button"
                          class="seat-action-button add-action"
                          @click.stop="openAddModal(room, timeSlot.time, row, col)"
                        >
                          زیادکردن
                        </button>

                        <div
                          v-if="getSeat(timeSlot.seat_map, row, col)?.student"
                          class="student-card"
                        >
                          <div v-if="editMode && dragMode === 'card'" class="drag-indicator">ڕاکێشان</div>
                          <div
                            v-if="editMode && dragMode === 'swap' && isSelectedForSwap(room.id, timeSlot.time, row, col)"
                            class="swap-indicator"
                          >
                            هەڵبژێردراو
                          </div>

                          <div 
                            class="student-name transition-colors"
                            :class="{'bg-yellow-300 text-red-700 px-1 rounded inline-block shadow-sm': studentSearch && studentMatchesSearch(getSeat(timeSlot.seat_map, row, col)?.student)}"
                          >
                            {{ getSeat(timeSlot.seat_map, row, col).student.name }}
                          </div>

                          <div class="class-info">
                            {{ getSeat(timeSlot.seat_map, row, col).student.class_name }}
                            <span
                              v-if="getSeat(timeSlot.seat_map, row, col).student.group"
                              class="group-badge"
                            >
                              ({{ getSeat(timeSlot.seat_map, row, col).student.group }})
                            </span>
                          </div>

                          <div class="serial-info">
                            ژمارەی سریاڵ: {{ getSeat(timeSlot.seat_map, row, col).student.serial_number || 'نییە' }}
                          </div>
                        </div>

                        <div v-else class="empty-seat">
                          <span v-if="editMode && dragMode === 'swap' && selectedForSwap">ئامانجی بەتاڵ</span>
                          <span v-else-if="editMode && dragMode === 'card'">شوێنی بەتاڵ</span>
                          <span v-else>بەردەستە</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="mt-4 border-t border-blue-200 pt-3">
                <h5 class="mb-2 flex items-center gap-2 text-sm font-bold text-gray-600">
                  ئاماری خوێندکاران
                </h5>

                <div class="flex flex-wrap gap-2">
                  <div
                    v-for="stat in getClassStats(timeSlot.seat_map)"
                    :key="stat.name"
                    class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-bold shadow-sm"
                    :style="{
                      backgroundColor: stat.color.bg,
                      borderColor: stat.color.border,
                      color: stat.color.text,
                      border: `2px solid ${stat.color.border}`
                    }"
                  >
                    <span>{{ stat.name }}</span>
                    <span>= {{ stat.count }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div
        v-if="showAddModal && addSeatTarget"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-4"
        @click.self="closeAddModal"
      >
        <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-2xl" dir="rtl">
          <h3 class="mb-3 text-xl font-bold text-gray-800">زیادکردنی خوێندکار بۆ شوێن</h3>

          <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-900">
            <div>ژوور: {{ addSeatTarget.roomName }}</div>
            <div>کات: {{ formatTime(addSeatTarget.time) }}</div>
            <div>شوێن: {{ getSeatLabel(addSeatTarget.row, addSeatTarget.col) }}</div>
          </div>

          <div class="mb-4">
            <label class="mb-2 block text-sm font-semibold text-gray-700">گەڕان بە خوێندکارێک کە لەم کاتەدا ژووری نییە</label>
            <input
              v-model="addStudentQuery"
              type="text"
              placeholder="ناوی خوێندکار یان ژمارەی سریاڵ بنووسە"
              class="w-full rounded-lg border-2 border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-blue-400"
            >
            <p class="mt-2 text-xs text-gray-500">گەڕان دوای 2 پیت دەستپێدەکات.</p>
          </div>

          <div class="mb-5 max-h-80 overflow-y-auto rounded-xl border border-slate-200">
            <div v-if="isSearchingAvailableStudents" class="p-4 text-sm text-slate-500">
              بە گەڕانەوەی خوێندکار...
            </div>

            <div
              v-else-if="addStudentQuery.trim().length >= 2 && availableStudents.length === 0"
              class="p-4 text-sm text-slate-500"
            >
              هیچ خوێندکارێکی بەردەست بۆ ئەم کاتە نەدۆزرایەوە.
            </div>

            <button
              v-for="student in availableStudents"
              :key="student.id"
              type="button"
              class="search-result-row"
              :class="{ 'search-result-row-active': selectedAvailableStudent?.id === student.id }"
              @click="selectedAvailableStudent = student"
            >
              <div class="font-bold text-slate-800">{{ student.name }}</div>
              <div class="mt-1 text-xs text-slate-500">
                ژمارەی سریاڵ: {{ student.serial_number || 'نییە' }} | پۆل: {{ student.class_name || 'نییە' }}
                <span v-if="student.department_name">| بەش: {{ student.department_name }}</span>
                <span v-if="student.group">| گرووپ: {{ student.group }}</span>
              </div>
            </button>
          </div>

          <div class="flex gap-3 flex-wrap justify-end">
            <button
              type="button"
              class="rounded-lg border-2 border-gray-300 px-5 py-2 font-medium hover:bg-gray-100"
              @click="closeAddModal"
            >
              پاشگەزبوونەوە
            </button>
            <button
              type="button"
              class="rounded-lg bg-blue-600 px-5 py-2 font-bold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
              :disabled="!selectedAvailableStudent || isAssigningCard"
              @click="submitAssignCard"
            >
              <span v-if="isAssigningCard">پاشەکەوت دەکرێت...</span>
              <span v-else>زیادکردنی خوێندکار</span>
            </button>
          </div>
        </div>
      </div>

      <div
        v-if="showDeleteModal && deleteSeatTarget"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 p-4"
        @click.self="closeDeleteModal"
      >
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" dir="rtl">
          <h3 class="mb-3 text-xl font-bold text-gray-800">لابردنی خوێندکار لە شوێن</h3>

          <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-900">
            <div class="font-bold">{{ deleteSeatTarget.student.name }}</div>
            <div class="mt-1">ژوور: {{ deleteSeatTarget.roomName }}</div>
            <div>کات: {{ formatTime(deleteSeatTarget.time) }}</div>
            <div>شوێن: {{ getSeatLabel(deleteSeatTarget.row, deleteSeatTarget.col) }}</div>
          </div>

          <p class="mb-5 text-sm text-gray-600">
            ئەمە تەنها ئەم خوێندکارە لە شوێنی هەڵبژێردراو لادەبات.
          </p>

          <div class="flex gap-3 flex-wrap justify-end">
            <button
              type="button"
              class="rounded-lg border-2 border-gray-300 px-5 py-2 font-medium hover:bg-gray-100"
              @click="closeDeleteModal"
            >
              پاشگەزبوونەوە
            </button>
            <button
              type="button"
              class="rounded-lg bg-red-600 px-5 py-2 font-bold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50"
              :disabled="isRemovingCard"
              @click="submitRemoveCard"
            >
              <span v-if="isRemovingCard">لابردن...</span>
              <span v-else>لابردنی خوێندکار</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>

<style scoped>
.seat-cell {
  flex: 1 0 130px;
  max-width: 220px;
  padding: 4px;
}

.column-header,
.row-header {
  display: flex;
  min-height: 40px;
  height: 100%;
  align-items: center;
  justify-content: center;
  gap: 4px;
  border-radius: 8px;
  background: #f3f4f6;
  padding: 8px;
  transition: all 0.2s;
}

.active-drag-target {
  user-select: none;
}

.active-drag-target:active {
  cursor: grabbing !important;
}

.seat-box {
  position: relative;
  display: flex;
  min-height: 150px;
  height: 100%;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  border: 3px solid;
  border-radius: 12px;
  box-shadow: 0 3px 6px rgba(0, 0, 0, 0.12);
  padding: 12px 8px;
  transition: all 0.3s ease;
}

.seat-box.has-student:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
}

.seat-box.is-empty {
  border-color: #d1d5db;
  border-style: dashed;
  background: #f9fafb;
}

.seat-box.drop-zone.is-empty:hover {
  border-color: #3b82f6;
  background: #dbeafe;
}

.swap-selected {
  z-index: 10;
  outline: 3px solid #0d9488;
  border-color: #0d9488 !important;
  box-shadow: 0 0 0 5px rgba(13, 148, 136, 0.3), 0 8px 20px rgba(0, 0, 0, 0.2) !important;
  transform: scale(1.05) !important;
}

.swap-hover:hover {
  outline: 2px dashed #0d9488;
  box-shadow: 0 6px 14px rgba(13, 148, 136, 0.25);
  transform: translateY(-4px);
}

.search-match {
  box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.18), 0 8px 20px rgba(37, 99, 235, 0.16);
}

.swap-indicator {
  position: absolute;
  top: 8px;
  left: 8px;
  border-radius: 9999px;
  background: #0f766e;
  padding: 4px 8px;
  font-size: 11px;
  font-weight: 700;
  color: white;
}

.drag-indicator {
  position: absolute;
  top: 8px;
  right: 8px;
  border-radius: 9999px;
  background: rgba(255, 255, 255, 0.75);
  padding: 3px 8px;
  font-size: 11px;
  font-weight: 700;
  color: #475569;
}

.seat-action-button {
  position: absolute;
  top: 8px;
  z-index: 20;
  border-radius: 9999px;
  padding: 5px 10px;
  font-size: 11px;
  font-weight: 700;
  line-height: 1;
  transition: all 0.2s ease;
}

.add-action {
  left: 8px;
  border: 1px solid #bfdbfe;
  background: #eff6ff;
  color: #1d4ed8;
}

.add-action:hover {
  background: #dbeafe;
}

.delete-action {
  left: 8px;
  border: 1px solid #fecaca;
  background: #fef2f2;
  color: #dc2626;
}

.delete-action:hover {
  background: #fee2e2;
}

.student-card {
  width: 100%;
  pointer-events: none;
  text-align: center;
}

.student-name {
  margin-bottom: 6px;
  font-size: 15px;
  font-weight: bold;
  line-height: 1.3;
  color: #1f2937;
}

.class-info {
  display: inline-block;
  margin-bottom: 6px;
  border-radius: 6px;
  padding: 4px 8px;
  font-size: 13px;
  font-weight: 700;
  color: #1f2937;
}

.group-badge {
  font-weight: bold;
}

.serial-info {
  margin-top: 4px;
  font-size: 12px;
  line-height: 1.2;
  color: #0f172a;
}

.empty-seat {
  font-size: 13px;
  font-weight: 600;
  color: #9ca3af;
}

.search-result-row {
  display: block;
  width: 100%;
  border-bottom: 1px solid #e2e8f0;
  padding: 14px 16px;
  text-align: right;
  transition: background-color 0.2s ease;
}

.search-result-row:last-child {
  border-bottom: 0;
}

.search-result-row:hover {
  background: #f8fafc;
}

.search-result-row-active {
  background: #eff6ff;
}
</style>
