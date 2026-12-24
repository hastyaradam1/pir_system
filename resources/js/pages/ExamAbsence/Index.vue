<script setup>
import Layout from '@/layouts/AppLayout.vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { route } from 'ziggy-js'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage()

const props = defineProps({
  schedules: { type: Array, default: () => [] },
  selectedScheduleId: { type: Number, default: null },
  selectedSchedule: { type: Object, default: null },
  isPractical: { type: Boolean, default: false },
  examDays: { type: Array, default: () => [] },
  selectedDate: { type: String, default: '' },
  selectedDayInfo: { type: Object, default: () => ({}) },
  rooms: { type: Array, default: () => [] },
  practicalSessions: { type: Array, default: () => [] },
  absentRecords: { type: Array, default: () => [] },
  stats: {
    type: Object,
    default: () => ({
      total_seated: 0,
      total_exam_today: 0,
      total_absent: 0,
      total_excused: 0,
      total_present: 0
    })
  }
})

const cloneData = (val) => JSON.parse(JSON.stringify(val ?? []))

const localRooms = ref(cloneData(props.rooms))
const localPracticalSessions = ref(cloneData(props.practicalSessions))
const localAbsentRecords = ref(cloneData(props.absentRecords))
const localStats = ref({ ...props.stats })
const localExamDays = ref(cloneData(props.examDays))

let pendingSaves = 0
let syncTimer = null

watch(
  () => props.rooms,
  (val) => {
    if (pendingSaves === 0) localRooms.value = cloneData(val)
  }
)

watch(
  () => props.practicalSessions,
  (val) => {
    if (pendingSaves === 0) localPracticalSessions.value = cloneData(val)
  }
)

watch(
  () => props.absentRecords,
  (val) => {
    if (pendingSaves === 0) localAbsentRecords.value = cloneData(val)
  }
)

watch(
  () => props.stats,
  (val) => {
    if (pendingSaves === 0) localStats.value = { ...val }
  }
)

watch(
  () => props.examDays,
  (val) => {
    if (pendingSaves === 0) localExamDays.value = cloneData(val)
  }
)

const showFlashMessages = (flash) => {
  if (flash?.success) toast.success(flash.success)
  if (flash?.error) toast.error(flash.error)
}

const daysStripRef = ref(null)
const canScrollDaysStart = ref(false)
const canScrollDaysEnd = ref(false)
let isDraggingDays = false
let daysDragStartX = 0
let daysDragStartScrollLeft = 0
let daysDidDrag = false
let daysResizeObserver = null
let daysScrollRafId = null

const updateDaysScrollState = () => {
  const el = daysStripRef.value
  if (!el) {
    if (canScrollDaysStart.value) canScrollDaysStart.value = false
    if (canScrollDaysEnd.value) canScrollDaysEnd.value = false
    return
  }

  const maxScroll = Math.max(0, el.scrollWidth - el.clientWidth)
  const nextStart = maxScroll > 2 && Math.abs(el.scrollLeft) > 2
  const nextEnd = maxScroll > 2 && Math.abs(el.scrollLeft) < maxScroll - 2

  if (canScrollDaysStart.value !== nextStart) canScrollDaysStart.value = nextStart
  if (canScrollDaysEnd.value !== nextEnd) canScrollDaysEnd.value = nextEnd
}

const scheduleDaysScrollStateUpdate = () => {
  if (daysScrollRafId !== null) return
  daysScrollRafId = requestAnimationFrame(() => {
    daysScrollRafId = null
    updateDaysScrollState()
  })
}

const scrollDaysBy = (direction) => {
  const el = daysStripRef.value
  if (!el) return
  const step = Math.max(220, Math.round(el.clientWidth * 0.6))
  // In RTL: direction 'end' moves left (negative scrollLeft delta), 'start' moves right (positive)
  const delta = direction === 'end' ? -step : step
  el.scrollBy({ left: delta, behavior: 'smooth' })
}

const onDaysStripWheel = (event) => {
  const el = daysStripRef.value
  if (!el) return
  if (el.scrollWidth <= el.clientWidth + 2) return
  if (Math.abs(event.deltaY) > Math.abs(event.deltaX)) {
    event.preventDefault()
    // In RTL, scrolling wheel down moves forward along the strip (to the left)
    el.scrollLeft -= event.deltaY
    scheduleDaysScrollStateUpdate()
  }
}

const onDaysPointerDown = (event) => {
  if (event.pointerType !== 'mouse' || event.button !== 0) return
  const el = daysStripRef.value
  if (!el || el.scrollWidth <= el.clientWidth + 2) return
  isDraggingDays = true
  daysDidDrag = false
  daysDragStartX = event.clientX
  daysDragStartScrollLeft = el.scrollLeft
  el.classList.add('is-dragging')
}

const onDaysPointerMove = (event) => {
  if (!isDraggingDays) return
  const el = daysStripRef.value
  if (!el) return
  const dx = event.clientX - daysDragStartX
  if (!daysDidDrag && Math.abs(dx) > 5) {
    daysDidDrag = true
    el.setPointerCapture?.(event.pointerId)
  }
  if (daysDidDrag) {
    el.scrollLeft = daysDragStartScrollLeft - dx
  }
}

const onDaysPointerUp = (event) => {
  if (!isDraggingDays) return
  isDraggingDays = false
  const el = daysStripRef.value
  if (el) {
    el.classList.remove('is-dragging')
    if (event?.pointerId !== undefined && el.hasPointerCapture?.(event.pointerId)) {
      el.releasePointerCapture(event.pointerId)
    }
  }
  if (daysDidDrag) {
    scheduleDaysScrollStateUpdate()
    setTimeout(() => {
      daysDidDrag = false
    }, 0)
  }
}

const onDayClick = (date) => {
  if (daysDidDrag) return
  changeScheduleOrDate(props.selectedScheduleId, date)
}

watch(localExamDays, async () => {
  await nextTick()
  updateDaysScrollState()
})

onMounted(() => {
  showFlashMessages(page.props.flash)
  if (typeof window !== 'undefined' && window.innerWidth < 768) {
    viewMode.value = 'list'
  }

  nextTick(() => {
    updateDaysScrollState()
    const el = daysStripRef.value
    if (el) {
      const activeBtn = el.querySelector('[data-active-day="true"]')
      if (activeBtn) {
        activeBtn.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'nearest' })
      }
      if (typeof ResizeObserver !== 'undefined') {
        daysResizeObserver = new ResizeObserver(() => updateDaysScrollState())
        daysResizeObserver.observe(el)
      }
    }
    if (typeof window !== 'undefined') {
      window.addEventListener('resize', updateDaysScrollState)
    }
  })
})

onBeforeUnmount(() => {
  if (daysScrollRafId !== null) {
    cancelAnimationFrame(daysScrollRafId)
    daysScrollRafId = null
  }
  if (daysResizeObserver) {
    daysResizeObserver.disconnect()
    daysResizeObserver = null
  }
  if (typeof window !== 'undefined') {
    window.removeEventListener('resize', updateDaysScrollState)
  }
})

watch(
  () => page.props.flash,
  (flash) => {
    showFlashMessages(flash)
  }
)

const classColors = {
  1: { bg: '#FFF7ED', border: '#FB923C', pillBg: '#FFEDD5', text: '#9A3412', name: 'یەکەم' },
  2: { bg: '#EFF6FF', border: '#60A5FA', pillBg: '#DBEAFE', text: '#1E40AF', name: 'دووەم' },
  3: { bg: '#ECFDF5', border: '#34D399', pillBg: '#D1FAE5', text: '#065F46', name: 'سێیەم' },
  4: { bg: '#FDF2F8', border: '#F472B6', pillBg: '#FCE7F3', text: '#9D174D', name: 'چوارەم' },
  5: { bg: '#FAF5FF', border: '#C084FC', pillBg: '#F3E8FF', text: '#6B21A8', name: 'پێنجەم' },
  6: { bg: '#FFFBEB', border: '#FBBF24', pillBg: '#FEF3C7', text: '#92400E', name: 'شەشەم' },
  7: { bg: '#ECFEFF', border: '#22D3EE', pillBg: '#CFFAFE', text: '#155E75', name: 'حەوتەم' },
  8: { bg: '#FEF2F2', border: '#F87171', pillBg: '#FEE2E2', text: '#991B1B', name: 'هەشتەم' },
  9: { bg: '#EEF2FF', border: '#818CF8', pillBg: '#E0E7FF', text: '#3730A3', name: 'نۆیەم' },
  10: { bg: '#FDF4FF', border: '#E879F9', pillBg: '#FAE8FF', text: '#86198F', name: 'دەیەم' }
}

const getClassColor = (classId) => {
  return classColors[classId] || { bg: '#F8FAFC', border: '#94A3B8', pillBg: '#E2E8F0', text: '#334155', name: 'نەزانراو' }
}

// Filters & UI Modes
const viewMode = ref('grid') // 'grid' (seat map) | 'list' (mobile-friendly cards)
const showMobileFilters = ref(false)
const selectedTimeFilter = ref('all')
const selectedRoomFilter = ref('all')
const statusFilter = ref('all') // 'all' | 'absent_only' | 'exam_today'
const studentSearch = ref('')
const togglingStudentIds = ref(new Set())
const expandedRooms = ref({})

const isRoomExpanded = (roomId) => {
  if (normalizedStudentSearch.value) return true
  if (selectedRoomFilter.value !== 'all') return true
  return Boolean(expandedRooms.value[roomId])
}

const toggleRoom = (roomId) => {
  expandedRooms.value = {
    ...expandedRooms.value,
    [roomId]: !expandedRooms.value[roomId]
  }
}

const expandAllRooms = () => {
  const next = {}
  filteredRooms.value.forEach((room) => {
    next[room.id] = true
  })
  expandedRooms.value = next
}

const collapseAllRooms = () => {
  expandedRooms.value = {}
}

const allRoomsCollapsed = computed(() => {
  if (filteredRooms.value.length === 0) return false
  return filteredRooms.value.every((room) => !isRoomExpanded(room.id))
})

const allRoomsExpanded = computed(() => {
  if (filteredRooms.value.length === 0) return false
  return filteredRooms.value.every((room) => isRoomExpanded(room.id))
})

const getRoomSummary = (room) => {
  let totalStudents = 0
  let absentCount = 0
  let excusedCount = 0
  const proctorSet = new Set()

  ;(room.time_slots || []).forEach((slot) => {
    totalStudents += Number(slot.student_count || 0)
    absentCount += Number(slot.absent_count || 0)
    excusedCount += Number(slot.excused_count || 0)
    if (slot.proctor_names) {
      proctorSet.add(slot.proctor_names)
    }
  })

  return {
    totalStudents,
    absentCount,
    excusedCount,
    proctors: Array.from(proctorSet).join(' | ')
  }
}

const activeFiltersCount = computed(() => {
  let count = 0
  if (selectedTimeFilter.value !== 'all') count++
  if (selectedRoomFilter.value !== 'all') count++
  if (statusFilter.value !== 'all') count++
  return count
})

const getOccupiedSeats = (seatMap) => {
  return (seatMap || []).filter((seat) => {
    if (!seat.student) return false
    if (normalizedStudentSearch.value && !studentMatchesSearch(seat.student)) {
      return false
    }
    if (statusFilter.value === 'absent_only' && !seat.student.absence) {
      return false
    }
    if (statusFilter.value === 'exam_today' && !seat.student.has_exam_today) {
      return false
    }
    return true
  })
}

const getSeatLabel = (row, col) => `${String.fromCharCode(64 + row)}${col}`

const seatMapIndexCache = new WeakMap()

const getSeat = (seatMap, row, col) => {
  if (!seatMap) return undefined
  let index = seatMapIndexCache.get(seatMap)
  if (!index) {
    index = new Map()
    for (let i = 0; i < seatMap.length; i++) {
      const seat = seatMap[i]
      index.set(`${seat.row}:${seat.column}`, seat)
    }
    seatMapIndexCache.set(seatMap, index)
  }
  return index.get(`${row}:${col}`)
}

const formatTime = (time24) => {
  if (!time24) return time24

  const parts = String(time24).split(':')
  let hours = parseInt(parts[0], 10)
  const minutes = parts[1] || '00'
  const period = hours >= 12 ? 'PM' : 'AM'
  hours = hours % 12
  hours = hours === 0 ? 12 : hours

  return `${hours}:${minutes} ${period}`
}

const changeScheduleOrDate = (newScheduleId, newDate) => {
  router.get(
    route('exam-absence.index'),
    {
      schedule_id: newScheduleId || undefined,
      date: newDate || undefined
    },
    {
      preserveState: true,
      preserveScroll: true
    }
  )
}

const onScheduleSelectChange = (event) => {
  const val = event.target.value ? Number(event.target.value) : null
  changeScheduleOrDate(val, '')
}

const onDateInputChange = (event) => {
  const val = event.target.value
  if (val) {
    changeScheduleOrDate(props.selectedScheduleId, val)
  }
}

const allTimes = computed(() => {
  const times = new Set()
  if (props.isPractical) {
    localPracticalSessions.value.forEach(ps => {
      if (ps.time) times.add(ps.time)
    })
  } else {
    localRooms.value.forEach(room => {
      room.time_slots.forEach(slot => {
        times.add(slot.time)
      })
    })
  }
  return Array.from(times).sort()
})

const practicalLabOptions = computed(() => {
  const seen = new Map()
  localPracticalSessions.value.forEach((ps) => {
    if (ps.lab_display && !seen.has(ps.lab_display)) {
      seen.set(ps.lab_display, ps.lab_display)
    }
  })
  return Array.from(seen.values())
})

const expandedSessions = ref({})

const isSessionExpanded = (key) => {
  if (normalizedStudentSearch.value) return true
  if (selectedRoomFilter.value !== 'all') return true
  return Boolean(expandedSessions.value[key])
}

const toggleSession = (key) => {
  expandedSessions.value = {
    ...expandedSessions.value,
    [key]: !expandedSessions.value[key]
  }
}

const expandAllSessions = () => {
  const next = {}
  filteredPracticalSessions.value.forEach((ps) => {
    next[ps.session_key] = true
  })
  expandedSessions.value = next
}

const collapseAllSessions = () => {
  expandedSessions.value = {}
}

const allSessionsCollapsed = computed(() => {
  if (filteredPracticalSessions.value.length === 0) return false
  return filteredPracticalSessions.value.every((ps) => !isSessionExpanded(ps.session_key))
})

const allSessionsExpanded = computed(() => {
  if (filteredPracticalSessions.value.length === 0) return false
  return filteredPracticalSessions.value.every((ps) => isSessionExpanded(ps.session_key))
})

const filteredPracticalSessions = computed(() => {
  return localPracticalSessions.value
    .filter((ps) => selectedTimeFilter.value === 'all' || ps.time === selectedTimeFilter.value)
    .filter((ps) => selectedRoomFilter.value === 'all' || ps.lab_display === selectedRoomFilter.value)
    .map((ps) => {
      const students = (ps.students || []).filter((stu) => {
        if (normalizedStudentSearch.value && !studentMatchesSearch(stu)) return false
        if (statusFilter.value === 'absent_only' && !stu.absence) return false
        return true
      })
      return {
        ...ps,
        filtered_students: students
      }
    })
    .filter((ps) => {
      if (normalizedStudentSearch.value || statusFilter.value === 'absent_only') {
        return ps.filtered_students.length > 0
      }
      return true
    })
})

const normalizeText = (text) => {
  if (!text) return ''
  return String(text).toLowerCase()
    .replace(/\u200C/g, '')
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
    .some(value => normalizeText(String(value)).includes(query))
}

const baseFilteredRooms = computed(() => {
  return localRooms.value
    .filter(room => selectedRoomFilter.value === 'all' || Number(room.id) === Number(selectedRoomFilter.value))
    .map(room => ({
      ...room,
      time_slots: room.time_slots.filter(
        slot => selectedTimeFilter.value === 'all' || slot.time === selectedTimeFilter.value
      )
    }))
    .filter(room => room.time_slots.length > 0)
})

const searchResults = computed(() => {
  if (!normalizedStudentSearch.value) return []

  const results = []
  baseFilteredRooms.value.forEach(room => {
    room.time_slots.forEach(slot => {
      slot.seat_map.forEach(seat => {
        if (seat.student && studentMatchesSearch(seat.student)) {
          results.push({
            student: seat.student,
            room,
            slot,
            seat
          })
        }
      })
    })
  })
  return results
})

const filteredRooms = computed(() => {
  return baseFilteredRooms.value
    .map(room => ({
      ...room,
      time_slots: room.time_slots.filter(slot => {
        const hasSearchMatch = !normalizedStudentSearch.value ||
          slot.seat_map.some(seat => studentMatchesSearch(seat.student))

        if (!hasSearchMatch) return false

        if (statusFilter.value === 'absent_only') {
          return slot.seat_map.some(seat => seat.student?.absence)
        }
        if (statusFilter.value === 'exam_today') {
          return slot.seat_map.some(seat => seat.student?.has_exam_today)
        }
        return true
      })
    }))
    .filter(room => room.time_slots.length > 0)
})

const filteredAbsentRecords = computed(() => {
  return localAbsentRecords.value.filter(rec => {
    if (selectedTimeFilter.value !== 'all' && rec.exam_time !== selectedTimeFilter.value) {
      return false
    }
    if (selectedRoomFilter.value !== 'all' && Number(rec.room_id) !== Number(selectedRoomFilter.value)) {
      return false
    }
    if (normalizedStudentSearch.value) {
      const matchesName = normalizeText(rec.student_name).includes(normalizedStudentSearch.value)
      const matchesSerial = normalizeText(rec.serial_number).includes(normalizedStudentSearch.value)
      if (!matchesName && !matchesSerial) return false
    }
    return true
  })
})

const printUrl = computed(() => {
  const params = {}
  if (props.selectedScheduleId) params.schedule_id = props.selectedScheduleId
  if (props.selectedDate) params.date = props.selectedDate
  if (selectedTimeFilter.value !== 'all') params.time = selectedTimeFilter.value
  if (selectedRoomFilter.value !== 'all') params.room_id = selectedRoomFilter.value
  return route('exam-absence.print', params)
})

const getClassStats = (seatMap) => {
  const statsMap = {}

  seatMap.forEach(seat => {
    if (!seat.student?.class_id) return

    const classId = seat.student.class_id
    const color = getClassColor(classId)
    if (!statsMap[classId]) {
      statsMap[classId] = {
        count: 0,
        absent: 0,
        excused: 0,
        name: seat.student.class_name || color.name,
        color
      }
    }
    statsMap[classId].count += 1
    if (seat.student.absence?.status === 'absent') {
      statsMap[classId].absent += 1
    } else if (seat.student.absence?.status === 'excused') {
      statsMap[classId].excused += 1
    }
  })

  return Object.entries(statsMap)
    .sort(([a], [b]) => Number(a) - Number(b))
    .map(([, value]) => value)
}

const reloadAbsenceData = () => {
  router.reload({
    only: ['rooms', 'practicalSessions', 'absentRecords', 'stats', 'examDays', 'isPractical'],
    preserveScroll: true,
    showProgress: false,
    headers: {
      'X-No-Loader': '1'
    }
  })
}

const scheduleBackgroundSync = () => {
  if (syncTimer) clearTimeout(syncTimer)
  syncTimer = setTimeout(() => {
    if (pendingSaves === 0) {
      reloadAbsenceData()
    }
  }, 800)
}

const applyOptimisticStudentStatus = (studentId, nextStatus, context = {}) => {
  const { room, slot, seat, student, absenceId, note } = context

  // 1. Update matching student seat(s) & slot counters in localRooms
  localRooms.value.forEach((r) => {
    r.time_slots.forEach((ts) => {
      let touched = false
      ts.seat_map.forEach((s) => {
        if (s.student && Number(s.student.id) === Number(studentId)) {
          touched = true
          if (nextStatus === 'present') {
            s.student.absence = null
          } else {
            s.student.absence = {
              id: absenceId ?? s.student.absence?.id ?? `temp-${studentId}`,
              status: nextStatus,
              note: note !== undefined ? note : (s.student.absence?.note ?? null)
            }
          }
        }
      })

      if (touched) {
        let abs = 0
        let exc = 0
        ts.seat_map.forEach((s) => {
          if (s.student?.absence?.status === 'absent') abs++
          else if (s.student?.absence?.status === 'excused') exc++
        })
        ts.absent_count = abs
        ts.excused_count = exc
        ts.present_count = Math.max(0, (ts.exam_student_count || 0) - abs - exc)
      }
    })
  })

  // 1b. Update matching student in localPracticalSessions
  localPracticalSessions.value.forEach((ps) => {
    let touched = false
    ;(ps.students || []).forEach((st) => {
      if (Number(st.id) === Number(studentId)) {
        touched = true
        if (nextStatus === 'present') {
          st.absence = null
        } else {
          st.absence = {
            id: absenceId ?? st.absence?.id ?? `temp-${studentId}`,
            status: nextStatus,
            note: note !== undefined ? note : (st.absence?.note ?? null)
          }
        }
      }
    })
    if (touched) {
      let abs = 0
      let exc = 0
      ;(ps.students || []).forEach((st) => {
        if (st.absence?.status === 'absent') abs++
        else if (st.absence?.status === 'excused') exc++
      })
      ps.absent_count = abs
      ps.excused_count = exc
      ps.present_count = Math.max(0, (ps.student_count || 0) - abs - exc)
    }
  })

  // 2. Update localAbsentRecords
  const existingIndex = localAbsentRecords.value.findIndex(
    (rec) => Number(rec.student_id) === Number(studentId)
  )

  if (nextStatus === 'present') {
    if (existingIndex !== -1) {
      localAbsentRecords.value.splice(existingIndex, 1)
    }
  } else if (existingIndex !== -1) {
    localAbsentRecords.value[existingIndex] = {
      ...localAbsentRecords.value[existingIndex],
      absence_id: absenceId ?? localAbsentRecords.value[existingIndex].absence_id,
      status: nextStatus,
      note: note !== undefined ? note : localAbsentRecords.value[existingIndex].note
    }
  } else if (student && room && slot && seat) {
    localAbsentRecords.value.push({
      absence_id: absenceId ?? `temp-${studentId}`,
      id: absenceId ?? `temp-${studentId}`,
      student_id: student.id,
      student_name: student.name,
      serial_number: student.serial_number,
      phone_number: student.phone_number,
      class_id: student.class_id,
      class_name: student.class_name,
      department_name: student.department_name,
      group: student.group,
      room_id: room.id,
      exam_room_id: room.id,
      room_name: room.name,
      sector_number: slot.sector_number,
      sector_name: slot.sector_name,
      seat_label: seat.seat_label || getSeatLabel(seat.row, seat.column),
      slot_id: slot.slot_id,
      exam_time: slot.time,
      row_number: seat.row,
      column_number: seat.column,
      subject_name: student.subject_name || '—',
      proctor_names: slot.proctor_names || '—',
      status: nextStatus,
      note: note ?? null
    })
  }

  // 3. Recompute localStats & localExamDays count
  const totalAbsent = localAbsentRecords.value.filter((r) => r.status === 'absent').length
  const totalExcused = localAbsentRecords.value.filter((r) => r.status === 'excused').length
  localStats.value = {
    ...localStats.value,
    total_absent: totalAbsent,
    total_excused: totalExcused,
    total_present: Math.max(0, (localStats.value.total_exam_today || 0) - totalAbsent - totalExcused)
  }

  const dayItem = localExamDays.value.find((d) => d.date === props.selectedDate)
  if (dayItem) {
    dayItem.absence_count = totalAbsent + totalExcused
    dayItem.absent_only_count = totalAbsent
    dayItem.excused_only_count = totalExcused
  }
}

const quickSetStatus = async (room, slot, seat, targetStatus) => {
  const student = seat?.student
  if (!student) return

  if (!props.selectedScheduleId) {
    toast.error('تکایە سەرەتا خشتەیەکی تاقیکردنەوە هەڵبژێرە.')
    return
  }

  if (togglingStudentIds.value.has(student.id)) return
  togglingStudentIds.value.add(student.id)

  const previousStatus = student.absence?.status || 'present'
  const previousAbsence = student.absence ? { ...student.absence } : null
  const nextStatus = previousStatus === targetStatus ? 'present' : targetStatus

  // Optimistic UI update immediately
  applyOptimisticStudentStatus(student.id, nextStatus, {
    room,
    slot,
    seat,
    student,
    note: nextStatus === 'present' ? null : (previousAbsence?.note ?? null)
  })

  pendingSaves++
  if (syncTimer) clearTimeout(syncTimer)

  try {
    const response = await axios.post(route('exam-absence.save'), {
      exam_schedule_id: props.selectedScheduleId,
      exam_date: props.selectedDate,
      student_id: student.id,
      status: nextStatus,
      note: nextStatus === 'present' ? '' : (previousAbsence?.note || ''),
      exam_room_id: room.id,
      slot_id: slot.slot_id,
      exam_time: slot.time,
      sector_number: slot.sector_number,
      sector_name: slot.sector_name,
      grade_id: student.class_id,
      subject_name: student.subject_name,
      proctor_names: slot.proctor_names,
      row_number: seat.row,
      column_number: seat.column
    })

      if (nextStatus !== 'present' && response.data?.id) {
        applyOptimisticStudentStatus(student.id, nextStatus, {
          room,
          slot,
          seat,
          student,
          absenceId: response.data.id,
          note: previousAbsence?.note ?? null
        })
      }
  } catch (error) {
    // Rollback on failure
    applyOptimisticStudentStatus(student.id, previousStatus, {
      room,
      slot,
      seat,
      student,
      absenceId: previousAbsence?.id,
      note: previousAbsence?.note
    })
    toast.error(error.response?.data?.message || 'هەڵەیەک ڕوویدا لە کاتی تۆمارکردندا.')
    reloadAbsenceData()
  } finally {
    togglingStudentIds.value.delete(student.id)
    pendingSaves = Math.max(0, pendingSaves - 1)
    if (pendingSaves === 0) {
      scheduleBackgroundSync()
    }
  }
}

const quickSetPracticalStatus = async (session, student, targetStatus) => {
  if (!student) return
  if (!props.selectedScheduleId) {
    toast.error('تکایە سەرەتا خشتەیەکی تاقیکردنەوە هەڵبژێرە.')
    return
  }
  if (togglingStudentIds.value.has(student.id)) return
  togglingStudentIds.value.add(student.id)

  const previousStatus = student.absence?.status || 'present'
  const previousAbsence = student.absence ? { ...student.absence } : null
  const nextStatus = previousStatus === targetStatus ? 'present' : targetStatus

  const roomCtx = { id: null, name: session.lab_display }
  const slotCtx = {
    slot_id: session.time,
    time: session.time,
    sector_number: null,
    sector_name: session.lab_display,
    proctor_names: session.proctor_names || ''
  }
  const seatCtx = { row: null, column: null, seat_label: student.group ? `گروپ ${student.group}` : '—' }

  applyOptimisticStudentStatus(student.id, nextStatus, {
    room: roomCtx,
    slot: slotCtx,
    seat: seatCtx,
    student,
    note: nextStatus === 'present' ? null : (previousAbsence?.note ?? null)
  })

  pendingSaves++
  if (syncTimer) clearTimeout(syncTimer)

  try {
    const response = await axios.post(route('exam-absence.save'), {
      exam_schedule_id: props.selectedScheduleId,
      exam_date: props.selectedDate,
      student_id: student.id,
      status: nextStatus,
      note: nextStatus === 'present' ? '' : (previousAbsence?.note || ''),
      exam_room_id: null,
      slot_id: session.time,
      exam_time: session.time,
      sector_number: null,
      sector_name: session.lab_display,
      grade_id: student.class_id,
      subject_name: session.subject_name,
      proctor_names: session.proctor_names || '',
      row_number: null,
      column_number: null
    })

    if (nextStatus !== 'present' && response.data?.id) {
      applyOptimisticStudentStatus(student.id, nextStatus, {
        room: roomCtx,
        slot: slotCtx,
        seat: seatCtx,
        student,
        absenceId: response.data.id,
        note: previousAbsence?.note ?? null
      })
    }
  } catch (error) {
    applyOptimisticStudentStatus(student.id, previousStatus, {
      room: roomCtx,
      slot: slotCtx,
      seat: seatCtx,
      student,
      absenceId: previousAbsence?.id,
      note: previousAbsence?.note
    })
    toast.error(error.response?.data?.message || 'هەڵەیەک ڕوویدا لە کاتی تۆمارکردندا.')
    reloadAbsenceData()
  } finally {
    togglingStudentIds.value.delete(student.id)
    pendingSaves = Math.max(0, pendingSaves - 1)
    if (pendingSaves === 0) {
      scheduleBackgroundSync()
    }
  }
}

const quickToggleStudent = (room, slot, seat) => {
  const student = seat?.student
  if (!student) return
  const targetStatus = student.absence ? student.absence.status : 'absent'
  return quickSetStatus(room, slot, seat, targetStatus)
}

const handleSeatCardClick = (room, slot, seat) => {
  if (!seat?.student) return
  quickToggleStudent(room, slot, seat)
}

const removeAbsenceRecord = async (record) => {
  const previousRecord = { ...record }
  applyOptimisticStudentStatus(record.student_id, 'present', {})

  pendingSaves++
  if (syncTimer) clearTimeout(syncTimer)

  try {
    if (String(record.absence_id).startsWith('temp-')) {
      await axios.post(route('exam-absence.save'), {
        exam_schedule_id: props.selectedScheduleId,
        exam_date: props.selectedDate,
        student_id: record.student_id,
        status: 'present'
      })
    } else {
      await axios.delete(route('exam-absence.destroy', record.absence_id))
    }
  } catch (error) {
    // Rollback by re-inserting record and reloading server truth
    localAbsentRecords.value.push(previousRecord)
    applyOptimisticStudentStatus(previousRecord.student_id, previousRecord.status, {
      absenceId: previousRecord.absence_id,
      note: previousRecord.note
    })
    toast.error(error.response?.data?.message || 'ناتوانرێت تۆمارەکە بسڕدرێتەوە.')
    reloadAbsenceData()
  } finally {
    pendingSaves = Math.max(0, pendingSaves - 1)
    if (pendingSaves === 0) {
      scheduleBackgroundSync()
    }
  }
}

const getSeatBoxStyle = (student) => {
  if (!student) return {}

  if (student.absence?.status === 'absent') {
    return {
      backgroundColor: '#FEF2F2',
      borderColor: '#DC2626'
    }
  }
  if (student.absence?.status === 'excused') {
    return {
      backgroundColor: '#FFFBEB',
      borderColor: '#D97706'
    }
  }

  const c = getClassColor(student.class_id)
  return {
    backgroundColor: c.bg,
    borderColor: c.border
  }
}
</script>

<template>
  <Layout>
    <div class="exam-absence-page mx-auto w-full max-w-[1600px] min-w-0 overflow-x-hidden px-1 py-2 sm:px-6 sm:py-6" dir="rtl">
      <!-- Clean Top Header -->
      <div class="mb-5 flex flex-col gap-3 sm:mb-6 lg:flex-row lg:items-center lg:justify-between">
        <div>
          <h1 class="text-xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
            وەرگرتنی نەهاتنی خوێندکاران
          </h1>
          <p class="mt-1 text-sm text-slate-500 sm:text-base">
            بەپێی خشتەی تاقیکردنەوەکان، چاودێرانی کەرت، و نەخشەی کورسی ناو ژوورەکان
          </p>
        </div>

        <div class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
          <!-- View Mode Toggle (List vs Seat Map — Theory only) -->
          <div v-if="!isPractical" class="grid grid-cols-2 rounded-xl border border-slate-200 bg-slate-100 p-1 sm:inline-flex">
            <button
              type="button"
              @click="viewMode = 'list'"
              class="touch-manipulation rounded-lg px-3 py-2 text-xs font-bold transition sm:text-sm"
              :class="viewMode === 'list'
                ? 'bg-white text-[#1e3a5f] shadow-sm'
                : 'text-slate-600 hover:text-slate-900'"
            >
              لیستی خێرا (مۆبایل)
            </button>
            <button
              type="button"
              @click="viewMode = 'grid'"
              class="touch-manipulation rounded-lg px-3 py-2 text-xs font-bold transition sm:text-sm"
              :class="viewMode === 'grid'
                ? 'bg-white text-[#1e3a5f] shadow-sm'
                : 'text-slate-600 hover:text-slate-900'"
            >
              نەخشەی کورسی
            </button>
          </div>

          <!-- Navigation & Print Buttons -->
          <div class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap sm:items-center">
            <a
              :href="printUrl"
              target="_blank"
              class="touch-manipulation inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#1e3a5f] px-3 py-2.5 text-xs font-bold text-white shadow-sm transition hover:bg-[#162d4a] sm:px-4 sm:text-sm"
            >
              <span>🖨️</span>
              <span>چاپکردن</span>
            </a>

            <Link
              :href="route('room-allocation.show')"
              class="touch-manipulation inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 sm:px-4 sm:text-sm"
            >
              ژوورەکان
            </Link>

            <Link
              :href="route('exam-schedule.index')"
              class="touch-manipulation inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 sm:px-4 sm:text-sm"
            >
              خشتەکان
            </Link>
          </div>
        </div>
      </div>

      <!-- Warning if no exam schedules exist -->
      <div
        v-if="schedules.length === 0"
        class="mb-5 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-950 sm:mb-6 sm:p-5"
      >
        <div class="text-base font-bold sm:text-lg">هیچ خشتەیەکی تاقیکردنەوە پاشەکەوت نەکراوە!</div>
        <p class="mt-1 text-sm text-amber-900 sm:text-base">
          بۆ ئەوەی بابەتەکان و ناوی چاودێرانی هەر ژوورێک بە خۆکار دەربکەوێت، سەرەتا لە بەشی
          <Link :href="route('exam-schedule.index')" class="font-bold text-blue-700 underline">خشتەی تاقیکردنەوەکان</Link>
          خشتەیەک دروست بکە و پاشەکەوتی بکە.
        </p>
      </div>

      <!-- Clean Stats Strip -->
      <div class="mb-5 grid grid-cols-2 gap-2.5 sm:mb-6 sm:gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm border-r-4 border-r-blue-600 sm:p-5">
          <div class="text-xs font-bold text-slate-500 sm:text-sm">خوێندکارانی ناو ژوورەکان</div>
          <div class="mt-1.5 flex flex-wrap items-baseline justify-between gap-1 sm:mt-2">
            <span class="text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ localStats.total_seated }}</span>
            <span class="rounded-lg bg-blue-50 px-2 py-0.5 text-[11px] font-bold text-blue-700 sm:px-2.5 sm:py-1 sm:text-xs">
              ئەمڕۆ: {{ localStats.total_exam_today }}
            </span>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm border-r-4 border-r-emerald-600 sm:p-5">
          <div class="text-xs font-bold text-slate-500 sm:text-sm">ئامادەبووان</div>
          <div class="mt-1.5 flex flex-wrap items-baseline justify-between gap-1 sm:mt-2">
            <span class="text-2xl font-extrabold text-emerald-700 sm:text-3xl">{{ localStats.total_present }}</span>
            <span class="text-[11px] font-semibold text-slate-400 sm:text-sm">لە ناو هۆڵ</span>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm border-r-4 border-r-red-600 sm:p-5">
          <div class="text-xs font-bold text-slate-500 sm:text-sm">نەهاتوو (غیاب)</div>
          <div class="mt-1.5 flex flex-wrap items-baseline justify-between gap-1 sm:mt-2">
            <span class="text-2xl font-extrabold text-red-600 sm:text-3xl">{{ localStats.total_absent }}</span>
            <span class="text-[11px] font-semibold text-red-500 sm:text-sm">بۆ ئەم بەروارە</span>
          </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm border-r-4 border-r-amber-500 sm:p-5">
          <div class="text-xs font-bold text-slate-500 sm:text-sm">مۆڵەتدار</div>
          <div class="mt-1.5 flex flex-wrap items-baseline justify-between gap-1 sm:mt-2">
            <span class="text-2xl font-extrabold text-amber-600 sm:text-3xl">{{ localStats.total_excused }}</span>
            <span class="text-[11px] font-semibold text-amber-600 sm:text-sm">مۆڵەتی فەرمی</span>
          </div>
        </div>
      </div>

      <!-- Unified Clean Control Panel -->
      <div class="mb-6 w-full min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm space-y-4 sm:mb-8 sm:p-5 sm:space-y-5">
        <!-- Mobile Always-Visible Search + Filter Drawer Toggle -->
        <div class="flex items-center gap-2 md:hidden">
          <input
            v-model="studentSearch"
            type="text"
            placeholder="گەڕان بە ناو یان سریاڵ..."
            class="mobile-input flex-1 rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-base font-semibold text-slate-800 outline-none transition focus:border-[#1e3a5f] focus:bg-white"
          />
          <button
            v-if="studentSearch"
            type="button"
            @click="studentSearch = ''"
            class="touch-manipulation rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-xs font-bold text-slate-600"
          >
            ✕
          </button>
          <button
            type="button"
            @click="showMobileFilters = !showMobileFilters"
            class="touch-manipulation inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2.5 text-sm font-bold transition"
            :class="showMobileFilters || activeFiltersCount > 0
              ? 'border-[#1e3a5f] bg-[#1e3a5f] text-white'
              : 'border-slate-300 bg-slate-50 text-slate-700'"
          >
            <span>فلتەر</span>
            <span
              v-if="activeFiltersCount > 0"
              class="rounded-full bg-white px-1.5 py-0.5 text-[11px] font-extrabold text-[#1e3a5f]"
            >
              {{ activeFiltersCount }}
            </span>
          </button>
        </div>

        <!-- Exam Day Pills (Swipeable on Mobile, Arrows + Wheel + Drag + Scrollbar on Desktop) -->
        <div v-if="localExamDays.length > 0" class="w-full min-w-0">
          <div class="mb-2 flex items-center justify-between gap-2">
            <span class="text-xs font-bold text-slate-600 sm:text-sm">ڕۆژەکانی خشتە:</span>
            <span class="text-[11px] text-slate-400 md:hidden">بۆ لایەکان ڕابکێشە ←</span>
            <div v-if="canScrollDaysStart || canScrollDaysEnd" class="hidden md:flex items-center gap-1.5">
              <button
                type="button"
                @click="scrollDaysBy('start')"
                :disabled="!canScrollDaysStart"
                aria-label="ڕۆژەکانی پێشووتر"
                title="ڕۆژەکانی پێشووتر"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1e3a5f] focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-35"
              >
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M8 5l5 5-5 5" />
                </svg>
              </button>
              <button
                type="button"
                @click="scrollDaysBy('end')"
                :disabled="!canScrollDaysEnd"
                aria-label="ڕۆژەکانی دواتر"
                title="ڕۆژەکانی دواتر"
                class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1e3a5f] focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-35"
              >
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 5l-5 5 5 5" />
                </svg>
              </button>
            </div>
          </div>
          <div class="relative flex items-center">
            <div
              ref="daysStripRef"
              @scroll.passive="scheduleDaysScrollStateUpdate"
              @wheel="onDaysStripWheel"
              @pointerdown="onDaysPointerDown"
              @pointermove="onDaysPointerMove"
              @pointerup="onDaysPointerUp"
              @pointercancel="onDaysPointerUp"
              @pointerleave="onDaysPointerUp"
              class="days-strip-scroll flex w-full max-w-full gap-2 overflow-x-auto pb-2 select-none snap-x snap-mandatory md:snap-none md:cursor-grab"
            >
              <button
                v-for="day in localExamDays"
                :key="day.date"
                type="button"
                :data-active-day="day.date === selectedDate ? 'true' : 'false'"
                @click="onDayClick(day.date)"
                class="touch-manipulation snap-start flex-shrink-0 rounded-xl border px-3.5 py-2 text-right transition-all sm:px-4 sm:py-2.5"
                :class="day.date === selectedDate
                  ? 'border-[#1e3a5f] bg-[#1e3a5f] text-white shadow-sm'
                  : 'border-slate-200 bg-slate-50 text-slate-800 hover:border-slate-300 hover:bg-slate-100'"
              >
                <div class="flex items-center justify-between gap-2.5">
                  <span class="text-xs font-bold sm:text-sm">{{ day.day_name }} — {{ day.formatted_date }}</span>
                  <span
                    v-if="day.absence_count > 0"
                    class="rounded-full px-2 py-0.5 text-[11px] font-extrabold"
                    :class="day.date === selectedDate
                      ? 'bg-red-500 text-white'
                      : 'bg-red-100 text-red-700'"
                  >
                    {{ day.absence_count }}
                  </span>
                </div>
                <div
                  class="mt-0.5 max-w-[190px] truncate text-[11px] sm:max-w-[230px] sm:text-xs"
                  :class="day.date === selectedDate ? 'text-slate-200' : 'text-slate-500'"
                >
                  {{ day.subjects_preview || 'بێ تاقیکردنەوە' }}
                </div>
              </button>
            </div>
          </div>
        </div>

        <!-- Collapsible Filters Body on Mobile / Always Open on Desktop -->
        <div :class="showMobileFilters ? 'block space-y-4 border-t border-slate-100 pt-4' : 'hidden md:block md:space-y-5 md:border-t md:border-slate-100 md:pt-4'">
          <!-- Row 1: Schedule & Date -->
          <div class="grid grid-cols-1 gap-3 lg:grid-cols-12 lg:gap-4 items-end">
            <div class="lg:col-span-8">
              <label for="schedule-select" class="mb-1.5 block text-xs font-bold text-slate-700 sm:text-sm">
                خشتەی تاقیکردنەوە
              </label>
              <select
                id="schedule-select"
                :value="selectedScheduleId || ''"
                @change="onScheduleSelectChange"
                class="mobile-input w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-slate-800 outline-none transition focus:border-[#1e3a5f] focus:bg-white sm:px-4 sm:text-base"
              >
                <option v-if="schedules.length === 0" value="">هیچ خشتەیەک نییە</option>
                <option v-for="sch in schedules" :key="sch.id" :value="sch.id">
                  [{{ sch.exam_type_label || (sch.exam_type === 'practical' ? 'پراکتیکی' : 'تیۆری') }}] {{ sch.shift_label ? `[${sch.shift_label}] ` : '' }}{{ sch.title }} ({{ sch.start_date }} تا {{ sch.end_date }})
                </option>
              </select>
            </div>

            <div class="lg:col-span-4">
              <label for="exam-date-input" class="mb-1.5 block text-xs font-bold text-slate-700 sm:text-sm">
                بەرواری تاقیکردنەوە
              </label>
              <input
                id="exam-date-input"
                type="date"
                :value="selectedDate"
                @change="onDateInputChange"
                class="mobile-input w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-slate-800 outline-none transition focus:border-[#1e3a5f] focus:bg-white sm:px-4 sm:text-base"
              />
            </div>
          </div>

          <!-- Row 2: Time Filter, Room Filter, Status Filter & Desktop Search -->
          <div class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 xl:grid-cols-12 items-center">
            <!-- Time Pills -->
            <div class="xl:col-span-4 flex flex-wrap items-center gap-2">
              <span class="text-xs font-bold text-slate-600 ml-1 sm:text-sm">کات:</span>
              <button
                type="button"
                @click="selectedTimeFilter = 'all'"
                class="touch-manipulation rounded-lg px-3 py-2 text-xs font-bold transition sm:px-3.5 sm:text-sm"
                :class="selectedTimeFilter === 'all'
                  ? 'bg-[#1e3a5f] text-white shadow-sm'
                  : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'"
              >
                هەموویان
              </button>
              <button
                v-for="time in allTimes"
                :key="time"
                type="button"
                @click="selectedTimeFilter = time"
                class="touch-manipulation whitespace-nowrap rounded-lg px-3 py-2 text-xs font-bold transition sm:px-3.5 sm:text-sm"
                :class="selectedTimeFilter === time
                  ? 'bg-blue-600 text-white shadow-sm'
                  : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'"
              >
                {{ formatTime(time) }}
              </button>
            </div>

            <!-- Room & Status Dropdowns -->
            <div class="xl:col-span-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
              <select
                v-model="selectedRoomFilter"
                class="mobile-input w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-slate-800 outline-none focus:border-[#1e3a5f] focus:bg-white"
              >
                <template v-if="isPractical">
                  <option value="all">هەموو تاقیگەکان ({{ practicalLabOptions.length }})</option>
                  <option v-for="lab in practicalLabOptions" :key="lab" :value="lab">{{ lab }}</option>
                </template>
                <template v-else>
                  <option value="all">هەموو ژوورەکان ({{ rooms.length }})</option>
                  <option v-for="r in rooms" :key="r.id" :value="r.id">{{ r.name }}</option>
                </template>
              </select>

              <select
                v-model="statusFilter"
                class="mobile-input w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-slate-800 outline-none focus:border-[#1e3a5f] focus:bg-white"
              >
                <option value="all">هەموو دۆخەکان</option>
                <option value="absent_only">تەنها نەهاتووان</option>
                <option value="exam_today">تاقیکردنەوەی ئەمڕۆیان هەیە</option>
              </select>
            </div>

            <!-- Desktop Student Search -->
            <div class="hidden md:flex xl:col-span-4 items-center gap-2">
              <input
                id="student-search"
                v-model="studentSearch"
                type="text"
                placeholder="گەڕان بە ناوی خوێندکار یان ژمارەی سریاڵ..."
                class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-800 outline-none transition focus:border-[#1e3a5f] focus:bg-white"
              />
              <button
                v-if="studentSearch"
                type="button"
                @click="studentSearch = ''"
                class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50"
              >
                پاککردنەوە
              </button>
            </div>
          </div>
        </div>

        <!-- Search Quick Results -->
        <div v-if="studentSearch && searchResults.length > 0" class="rounded-xl border border-blue-200 bg-blue-50/70 p-3 sm:p-4">
          <h4 class="mb-2.5 text-sm font-bold text-blue-900">ئەنجامەکانی گەڕان ({{ searchResults.length }}):</h4>
          <div class="space-y-2">
            <div
              v-for="(res, index) in searchResults"
              :key="index"
              class="flex flex-col gap-2.5 rounded-xl border border-blue-100 bg-white p-3 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-4 sm:py-2.5"
            >
              <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                <span class="font-bold text-slate-900">{{ res.student.name }}</span>
                <span class="text-xs text-slate-500">({{ res.student.class_name }})</span>
                <span class="font-bold text-blue-700">{{ res.room.name }}</span>
                <span class="rounded-md border border-slate-200 bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-800">
                  کورسی {{ res.seat.seat_label }}
                </span>
                <span v-if="res.student.subject_name" class="rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-bold text-emerald-800">
                  {{ res.student.subject_name }}
                </span>
              </div>

              <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                <button
                  type="button"
                  @click="quickSetStatus(res.room, res.slot, res.seat, 'absent')"
                  class="touch-manipulation rounded-lg px-3 py-2 text-xs font-bold transition sm:py-1.5"
                  :class="res.student.absence?.status === 'absent'
                    ? 'bg-red-600 text-white shadow-sm hover:bg-red-700'
                    : 'border border-red-200 bg-red-50 text-red-700 hover:bg-red-100'"
                >
                  {{ res.student.absence?.status === 'absent' ? 'نەهاتوو ✓' : 'نەهاتوو' }}
                </button>

                <button
                  type="button"
                  @click="quickSetStatus(res.room, res.slot, res.seat, 'excused')"
                  class="touch-manipulation rounded-lg px-3 py-2 text-xs font-bold transition sm:py-1.5"
                  :class="res.student.absence?.status === 'excused'
                    ? 'bg-amber-500 text-white shadow-sm hover:bg-amber-600'
                    : 'border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100'"
                >
                  {{ res.student.absence?.status === 'excused' ? 'مۆڵەت ✓' : 'مۆڵەت' }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ==================== PRACTICAL LAB ABSENCE VIEW ==================== -->
      <template v-if="isPractical">
        <div v-if="filteredPracticalSessions.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-white py-16 text-center">
          <div class="text-xl font-bold text-slate-700">هیچ تاقیگە یان خوێندکارێک نەدۆزرایەوە</div>
          <p class="mt-2 text-base text-slate-500">
            {{ studentSearch ? 'هیچ خوێندکارێک لەگەڵ گەڕانی ئێستا ناگونجێت.' : 'بۆ ئەم بەروارە و کاتە هیچ تاقیکردنەوەیەکی پراکتیکی نییە.' }}
          </p>
        </div>

        <div v-else class="space-y-4 sm:space-y-5">
          <!-- Quick Expand/Collapse All Bar (Practical Labs) -->
          <div
            v-if="filteredPracticalSessions.length > 1"
            class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-2xs"
          >
            <span class="text-xs font-bold text-slate-600 sm:text-sm">
              تاقیگەکان ({{ filteredPracticalSessions.length }}) — کلیک لەسەر ناوی هەر تاقیگەیەک بکە بۆ کردنەوە یان داخستن
            </span>
            <div class="flex items-center gap-2">
              <button
                type="button"
                @click="expandAllSessions"
                :disabled="allSessionsExpanded"
                class="touch-manipulation rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-45"
              >
                کردنەوەی هەموویان
              </button>
              <button
                type="button"
                @click="collapseAllSessions"
                :disabled="allSessionsCollapsed"
                class="touch-manipulation rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-45"
              >
                داخستنی هەموویان
              </button>
            </div>
          </div>

          <div
            v-for="session in filteredPracticalSessions"
            :key="session.session_key"
            class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
          >
            <!-- Collapsible Practical Lab Header -->
            <button
              type="button"
              @click="toggleSession(session.session_key)"
              class="flex w-full flex-col gap-2.5 border-b border-slate-200 bg-gradient-to-l from-slate-50 to-white px-4 py-3.5 text-right transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
              <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-xl bg-[#1e3a5f] px-3 py-1.5 text-sm font-extrabold text-white">
                  {{ session.lab_display }}
                </span>
                <span class="inline-flex items-center rounded-lg bg-blue-50 px-2.5 py-1 text-xs font-extrabold text-blue-800 sm:text-sm">
                  🕒 {{ session.time_display }}
                </span>
                <span class="text-base font-extrabold text-slate-900 sm:text-lg" dir="ltr">
                  {{ session.subject_name }}
                </span>
                <span v-if="session.stage_label" class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800 sm:text-sm">
                  {{ session.stage_label }}
                </span>
                <span v-if="session.proctor_names" class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700 sm:text-sm">
                  م.چاودێر: {{ session.proctor_names }}
                </span>
              </div>

              <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">
                  کۆ: {{ session.student_count }}
                </span>
                <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700">
                  ئامادە: {{ session.present_count }}
                </span>
                <span v-if="session.absent_count > 0" class="rounded-lg bg-red-100 px-2.5 py-1 text-xs font-extrabold text-red-700">
                  نەهاتوو: {{ session.absent_count }}
                </span>
                <span v-if="session.excused_count > 0" class="rounded-lg bg-amber-100 px-2.5 py-1 text-xs font-extrabold text-amber-800">
                  مۆڵەت: {{ session.excused_count }}
                </span>
                <span class="mr-1 text-sm font-bold text-slate-400">
                  {{ isSessionExpanded(session.session_key) ? '▲' : '▼' }}
                </span>
              </div>
            </button>

            <!-- Students List inside Lab -->
            <div v-if="isSessionExpanded(session.session_key)" class="p-3 sm:p-4">
              <div v-if="session.filtered_students.length === 0" class="py-6 text-center text-sm font-semibold text-slate-500">
                هیچ خوێندکارێک بۆ ئەم تاقیگە/گروپە نەدۆزرایەوە.
              </div>
              <div v-else class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <div
                  v-for="stu in session.filtered_students"
                  :key="stu.id"
                  class="flex items-center justify-between gap-2 rounded-xl border p-3 transition"
                  :class="[
                    stu.absence?.status === 'absent'
                      ? 'border-red-400 bg-red-50/80'
                      : stu.absence?.status === 'excused'
                        ? 'border-amber-400 bg-amber-50/80'
                        : 'border-slate-200 bg-slate-50/50 hover:border-slate-300'
                  ]"
                >
                  <div class="min-w-0 flex-1">
                    <div class="truncate text-sm font-extrabold text-slate-900">
                      {{ stu.name }}
                    </div>
                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs font-semibold text-slate-500">
                      <span v-if="stu.class_name">{{ stu.class_name }}</span>
                      <span v-if="stu.group" class="rounded bg-white px-1.5 py-0.5 font-bold text-slate-700 border border-slate-200">
                        {{ stu.group }}
                      </span>
                    </div>
                  </div>
                  <div class="flex shrink-0 items-center gap-1.5">
                    <button
                      type="button"
                      :disabled="togglingStudentIds.has(stu.id)"
                      @click="quickSetPracticalStatus(session, stu, 'absent')"
                      class="touch-manipulation rounded-lg px-2.5 py-1.5 text-xs font-extrabold transition disabled:opacity-50"
                      :class="stu.absence?.status === 'absent'
                        ? 'bg-red-600 text-white shadow-sm'
                        : 'border border-red-200 bg-white text-red-700 hover:bg-red-50'"
                    >
                      {{ stu.absence?.status === 'absent' ? 'نەهاتوو ✓' : 'نەهاتوو' }}
                    </button>
                    <button
                      type="button"
                      :disabled="togglingStudentIds.has(stu.id)"
                      @click="quickSetPracticalStatus(session, stu, 'excused')"
                      class="touch-manipulation rounded-lg px-2.5 py-1.5 text-xs font-extrabold transition disabled:opacity-50"
                      :class="stu.absence?.status === 'excused'
                        ? 'bg-amber-500 text-white shadow-sm'
                        : 'border border-amber-200 bg-white text-amber-800 hover:bg-amber-50'"
                    >
                      {{ stu.absence?.status === 'excused' ? 'مۆڵەت ✓' : 'مۆڵەت' }}
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>

      <!-- ==================== THEORY ROOMS & SEAT MAP VIEW ==================== -->
      <template v-else>
      <!-- Empty State -->
      <div v-if="filteredRooms.length === 0" class="rounded-2xl border border-dashed border-slate-300 bg-white py-16 text-center">
        <div class="text-xl font-bold text-slate-700">هیچ ژوور یان خوێندکارێک نەدۆزرایەوە</div>
        <p class="mt-2 text-base text-slate-500">
          {{ studentSearch ? 'هیچ خوێندکارێک لەگەڵ گەڕانی ئێستا ناگونجێت.' : 'دڵنیابە لەوەی خوێندکاران لە بەشی ژوورەکان دابەشکراون.' }}
        </p>
      </div>

      <!-- Rooms List -->
      <div v-else class="space-y-4 sm:space-y-6">
        <!-- Quick Expand/Collapse All Bar -->
        <div
          v-if="filteredRooms.length > 1"
          class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-2xs"
        >
          <span class="text-xs font-bold text-slate-600 sm:text-sm">
            ژوورەکان ({{ filteredRooms.length }}) — کلیک لەسەر ناوی هەر ژوورێک بکە بۆ کردنەوە یان داخستن
          </span>
          <div class="flex items-center gap-2">
            <button
              type="button"
              @click="expandAllRooms"
              :disabled="allRoomsExpanded"
              class="touch-manipulation rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-45"
            >
              کردنەوەی هەموویان
            </button>
            <button
              type="button"
              @click="collapseAllRooms"
              :disabled="allRoomsCollapsed"
              class="touch-manipulation rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100 disabled:opacity-45"
            >
              داخستنی هەموویان
            </button>
          </div>
        </div>

        <div
          v-for="room in filteredRooms"
          :key="room.id"
          class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
        >
          <!-- Collapsible Room Header -->
          <button
            type="button"
            @click="toggleRoom(room.id)"
            :aria-expanded="isRoomExpanded(room.id)"
            class="touch-manipulation flex w-full flex-col gap-2.5 bg-slate-50/80 px-4 py-3.5 text-right transition hover:bg-slate-100/80 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:px-6 sm:py-4"
            :class="{ 'border-b border-slate-200': isRoomExpanded(room.id) }"
          >
            <div class="flex flex-wrap items-center gap-2.5 sm:gap-4">
              <span
                class="inline-flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-700 transition-transform duration-200"
                :class="isRoomExpanded(room.id) ? 'rotate-180' : 'rotate-0'"
              >
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                  <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                </svg>
              </span>

              <h2 class="text-lg font-extrabold text-slate-900 sm:text-2xl">{{ room.name }}</h2>

              <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-600 sm:gap-2.5 sm:text-sm">
                <span class="rounded-lg bg-white px-2.5 py-1 border border-slate-200">
                  شوێن: <strong class="text-slate-800">{{ room.location || 'نییە' }}</strong>
                </span>
                <span class="hidden rounded-lg bg-white px-2.5 py-1 border border-slate-200 sm:inline-block">
                  {{ room.rows }} × {{ room.columns }}
                </span>
                <span class="rounded-lg bg-white px-2.5 py-1 border border-slate-200">
                  <strong class="text-slate-800">{{ getRoomSummary(room).totalStudents }}</strong> خوێندکار
                </span>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <span
                v-if="getRoomSummary(room).absentCount > 0"
                class="rounded-full bg-red-600 px-2.5 py-1 text-xs font-bold text-white"
              >
                نەهاتوو: {{ getRoomSummary(room).absentCount }}
              </span>
              <span
                v-if="getRoomSummary(room).excusedCount > 0"
                class="rounded-full bg-amber-500 px-2.5 py-1 text-xs font-bold text-white"
              >
                مۆڵەت: {{ getRoomSummary(room).excusedCount }}
              </span>
              <span
                v-if="!isRoomExpanded(room.id) && getRoomSummary(room).proctors"
                class="max-w-[240px] truncate rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800"
              >
                چاودێر: {{ getRoomSummary(room).proctors }}
              </span>
              <span class="text-xs font-bold text-[#1e3a5f] sm:text-sm">
                {{ isRoomExpanded(room.id) ? 'داخستن' : 'کردنەوە' }}
              </span>
            </div>
          </button>

          <!-- Room Time Slots -->
          <div v-if="isRoomExpanded(room.id)" class="divide-y divide-slate-200 p-3 space-y-5 sm:p-5 sm:space-y-6">
            <div
              v-for="(timeSlot, tsIndex) in room.time_slots"
              :key="tsIndex"
              class="overflow-hidden rounded-xl border border-slate-200 bg-white"
            >
              <!-- Clean Navy Header for Time Slot + Proctors -->
              <div class="flex flex-wrap items-center justify-between gap-2 bg-[#1e3a5f] px-3 py-2.5 text-white sm:px-5 sm:py-3.5">
                <div class="flex items-center gap-2 sm:gap-3">
                  <span class="whitespace-nowrap text-base font-extrabold sm:text-xl">{{ formatTime(timeSlot.time) }}</span>
                  <span v-if="timeSlot.sector_number" class="whitespace-nowrap rounded-md bg-white/15 px-2 py-0.5 text-xs font-bold sm:rounded-lg sm:px-3 sm:py-1 sm:text-base">
                    کەرتی {{ timeSlot.sector_number }}
                  </span>
                  <!-- Desktop Proctor Badge -->
                  <span
                    v-if="timeSlot.proctor_names"
                    class="hidden whitespace-nowrap rounded-lg border border-emerald-300/40 bg-emerald-500/25 px-3 py-1 text-base font-bold text-emerald-50 sm:inline-flex sm:items-center sm:gap-1.5"
                  >
                    <span>چاودێر: {{ timeSlot.proctor_names }}</span>
                  </span>
                  <span
                    v-else
                    class="hidden whitespace-nowrap rounded-lg bg-white/10 px-3 py-1 text-base text-slate-200 sm:inline-flex"
                  >
                    چاودێر دیارینەکراوە
                  </span>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                  <span class="whitespace-nowrap rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-bold text-white sm:px-3.5 sm:py-1 sm:text-base">
                    گشتی: {{ timeSlot.student_count }}
                  </span>
                  <span class="whitespace-nowrap rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-900 sm:px-3.5 sm:py-1 sm:text-base">
                    ئامادە: {{ timeSlot.present_count }}
                  </span>
                  <span
                    v-if="timeSlot.absent_count > 0"
                    class="whitespace-nowrap rounded-full bg-red-600 px-2.5 py-0.5 text-xs font-bold text-white sm:px-3.5 sm:py-1 sm:text-base"
                  >
                    نەهاتوو: {{ timeSlot.absent_count }}
                  </span>
                  <span
                    v-if="timeSlot.excused_count > 0"
                    class="whitespace-nowrap rounded-full bg-amber-400 px-2.5 py-0.5 text-xs font-bold text-amber-950 sm:px-3.5 sm:py-1 sm:text-base"
                  >
                    مۆڵەت: {{ timeSlot.excused_count }}
                  </span>
                </div>
              </div>

              <!-- Mobile Dedicated Full-Width Proctor Bar (Never Truncated) -->
              <div
                class="flex items-center gap-2 border-b px-3.5 py-2 text-sm font-bold sm:hidden"
                :class="timeSlot.proctor_names
                  ? 'border-emerald-200 bg-emerald-50/90 text-emerald-900'
                  : 'border-slate-200 bg-slate-100/80 text-slate-500'"
              >
                <span class="flex-shrink-0 text-xs font-extrabold opacity-75">م. چاودێر:</span>
                <span class="leading-snug">
                  {{ timeSlot.proctor_names || 'دیارینەکراوە بۆ ئەم ڕۆژە' }}
                </span>
              </div>

              <!-- Today's Subjects Sub-Bar -->
              <div class="border-b border-slate-200 bg-slate-50 px-4 py-3 sm:px-5 sm:py-3.5">
                <div v-if="timeSlot.room_subjects && timeSlot.room_subjects.length > 0" class="flex flex-wrap items-center gap-2">
                  <span class="text-sm font-bold text-slate-700 sm:text-base">بابەتەکانی ئەمڕۆ:</span>
                  <span
                    v-for="sub in timeSlot.room_subjects"
                    :key="sub.grade_id"
                    class="inline-flex flex-wrap items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-bold text-slate-800 shadow-2xs sm:text-base"
                  >
                    <span class="text-slate-500">{{ sub.stage_label }}:</span>
                    <span class="text-[#1e3a5f]">{{ sub.subject_name }}</span>
                    <span v-if="sub.teacher_names" class="text-xs font-normal text-slate-500 sm:text-sm">({{ sub.teacher_names }})</span>
                  </span>
                </div>
                <div v-else class="text-sm font-medium leading-relaxed text-slate-600 sm:text-base">
                  هیچ بابەتێک بۆ قۆناغەکانی ناو ئەم ژوورە لە بەرواری ({{ selectedDayInfo.formatted_date || selectedDate }}) دیارینەکراوە.
                </div>
              </div>

              <!-- MOBILE-FIRST LIST VIEW (viewMode === 'list') -->
              <div v-if="viewMode === 'list'" class="p-3 sm:p-4">
                <div
                  v-if="getOccupiedSeats(timeSlot.seat_map).length === 0"
                  class="rounded-xl border border-dashed border-slate-200 bg-slate-50 py-8 text-center text-sm font-semibold text-slate-500"
                >
                  هیچ خوێندکارێک لەگەڵ فلتەری ئێستا ناگونجێت.
                </div>

                <div v-else class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                  <div
                    v-for="seat in getOccupiedSeats(timeSlot.seat_map)"
                    :key="`${seat.row}-${seat.column}`"
                    class="mobile-student-card"
                    :class="{
                      'is-absent-card': seat.student.absence?.status === 'absent',
                      'is-excused-card': seat.student.absence?.status === 'excused',
                      'no-exam-today': !seat.student.has_exam_today && !seat.student.absence,
                      'search-match': studentSearch && studentMatchesSearch(seat.student)
                    }"
                    :style="getSeatBoxStyle(seat.student)"
                    @click="handleSeatCardClick(room, timeSlot, seat)"
                  >
                    <!-- Top Row: Seat + Name + Status + Note Button -->
                    <div class="flex items-start justify-between gap-2">
                      <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                          <span class="seat-coord-badge">{{ seat.seat_label }}</span>
                          <span
                            class="text-base font-extrabold leading-snug text-slate-900"
                            :class="{
                              'bg-yellow-300 text-red-800 px-1 rounded': studentSearch && studentMatchesSearch(seat.student),
                              'text-red-900': seat.student.absence?.status === 'absent'
                            }"
                          >
                            {{ seat.student.name }}
                          </span>
                        </div>

                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                          <span
                            class="rounded-md px-2 py-0.5 text-xs font-bold"
                            :style="!seat.student.absence ? {
                              backgroundColor: getClassColor(seat.student.class_id).pillBg,
                              color: getClassColor(seat.student.class_id).text
                            } : { backgroundColor: 'rgba(255,255,255,0.85)', color: '#1e293b' }"
                          >
                            {{ seat.student.class_name }}
                            <span v-if="seat.student.group">({{ seat.student.group }})</span>
                          </span>

                          <span v-if="seat.student.has_exam_today" class="subject-badge-active !text-xs">
                            {{ seat.student.subject_name }}
                          </span>
                          <span v-else class="subject-badge-none !text-xs">
                            تاقیکردنەوەی نییە
                          </span>
                        </div>
                      </div>

                      <div class="flex flex-col items-end gap-1 flex-shrink-0">
                        <span
                          v-if="seat.student.absence?.status === 'absent'"
                          class="status-pill-absent"
                        >
                          نەهاتوو
                        </span>
                        <span
                          v-else-if="seat.student.absence?.status === 'excused'"
                          class="status-pill-excused"
                        >
                          مۆڵەتدار
                        </span>
                        <span
                          v-else
                          class="rounded-full bg-white/80 px-2 py-0.5 text-[11px] font-bold text-emerald-700 border border-emerald-200"
                        >
                          ئامادە
                        </span>
                      </div>
                    </div>

                    <div v-if="seat.student.absence?.note" class="note-preview text-right">
                      تێبینی: {{ seat.student.absence.note }}
                    </div>

                    <!-- Large Thumb-Friendly Action Buttons -->
                    <div class="mt-2.5 grid grid-cols-2 gap-2" @click.stop>
                      <button
                        type="button"
                        class="touch-manipulation quick-status-btn quick-btn-absent !py-2.5 !text-sm"
                        :class="{ 'is-active': seat.student.absence?.status === 'absent' }"
                        :disabled="togglingStudentIds.has(seat.student.id)"
                        @click="quickSetStatus(room, timeSlot, seat, 'absent')"
                      >
                        {{ seat.student.absence?.status === 'absent' ? 'نەهاتوو ✓' : 'نەهاتوو' }}
                      </button>
                      <button
                        type="button"
                        class="touch-manipulation quick-status-btn quick-btn-excused !py-2.5 !text-sm"
                        :class="{ 'is-active': seat.student.absence?.status === 'excused' }"
                        :disabled="togglingStudentIds.has(seat.student.id)"
                        @click="quickSetStatus(room, timeSlot, seat, 'excused')"
                      >
                        {{ seat.student.absence?.status === 'excused' ? 'مۆڵەت ✓' : 'مۆڵەت' }}
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <!-- SEAT MATRIX VIEW (viewMode === 'grid') -->
              <div v-else class="seat-matrix-scroll overflow-x-auto p-3 sm:p-4">
                <div class="mb-2 flex items-center justify-between text-xs font-semibold text-slate-400 md:hidden">
                  <span>بۆ بینینی هەموو ستوونەکان بۆ لایەکان ڕابکێشە ←</span>
                </div>
                <div class="inline-block min-w-full">
                  <!-- Column Headers -->
                  <div class="mb-2 flex">
                    <div class="sticky-row-col w-10 flex-shrink-0 sm:w-12"></div>
                    <div
                      v-for="col in room.columns"
                      :key="col"
                      class="seat-cell"
                    >
                      <div class="column-header">
                        <span>ستوونی {{ col }}</span>
                      </div>
                    </div>
                  </div>

                  <!-- Rows -->
                  <div
                    v-for="row in room.rows"
                    :key="row"
                    class="mb-2 flex items-stretch"
                  >
                    <div class="sticky-row-col w-10 flex-shrink-0 pl-1 sm:w-12 sm:pl-1.5">
                      <div class="row-header">
                        <span>{{ String.fromCharCode(64 + row) }}</span>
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
                          'has-student cursor-pointer': getSeat(timeSlot.seat_map, row, col)?.student,
                          'is-empty': !getSeat(timeSlot.seat_map, row, col)?.student,
                          'is-absent-card': getSeat(timeSlot.seat_map, row, col)?.student?.absence?.status === 'absent',
                          'is-excused-card': getSeat(timeSlot.seat_map, row, col)?.student?.absence?.status === 'excused',
                          'no-exam-today': getSeat(timeSlot.seat_map, row, col)?.student && !getSeat(timeSlot.seat_map, row, col)?.student?.has_exam_today && !getSeat(timeSlot.seat_map, row, col)?.student?.absence,
                          'search-match': studentSearch && studentMatchesSearch(getSeat(timeSlot.seat_map, row, col)?.student)
                        }"
                        :style="getSeatBoxStyle(getSeat(timeSlot.seat_map, row, col)?.student)"
                        @click="handleSeatCardClick(room, timeSlot, getSeat(timeSlot.seat_map, row, col))"
                      >
                        <template v-if="getSeat(timeSlot.seat_map, row, col)?.student">
                          <!-- Card Top Bar (Flex, Zero Overlap) -->
                          <div class="seat-card-header">
                            <div class="flex items-center gap-1.5">
                              <span class="seat-coord-badge">{{ getSeatLabel(row, col) }}</span>
                              <span
                                v-if="getSeat(timeSlot.seat_map, row, col).student.absence?.status === 'absent'"
                                class="status-pill-absent"
                              >
                                نەهاتوو
                              </span>
                              <span
                                v-else-if="getSeat(timeSlot.seat_map, row, col).student.absence?.status === 'excused'"
                                class="status-pill-excused"
                              >
                                مۆڵەتدار
                              </span>
                            </div>
                          </div>

                          <!-- Card Body -->
                          <div class="student-card">
                            <div
                              class="student-name"
                              :class="{
                                'bg-yellow-300 text-red-800 px-1.5 rounded inline-block': studentSearch && studentMatchesSearch(getSeat(timeSlot.seat_map, row, col)?.student),
                                'text-red-900': getSeat(timeSlot.seat_map, row, col).student.absence?.status === 'absent'
                              }"
                            >
                              {{ getSeat(timeSlot.seat_map, row, col).student.name }}
                            </div>

                            <div
                              class="class-info"
                              :style="!getSeat(timeSlot.seat_map, row, col).student.absence ? {
                                backgroundColor: getClassColor(getSeat(timeSlot.seat_map, row, col).student.class_id).pillBg,
                                color: getClassColor(getSeat(timeSlot.seat_map, row, col).student.class_id).text
                              } : {}"
                            >
                              {{ getSeat(timeSlot.seat_map, row, col).student.class_name }}
                              <span v-if="getSeat(timeSlot.seat_map, row, col).student.group" class="font-extrabold">
                                ({{ getSeat(timeSlot.seat_map, row, col).student.group }})
                              </span>
                            </div>

                            <div class="mt-1.5">
                              <span
                                v-if="getSeat(timeSlot.seat_map, row, col).student.has_exam_today"
                                class="subject-badge-active"
                              >
                                {{ getSeat(timeSlot.seat_map, row, col).student.subject_name }}
                              </span>
                              <span v-else class="subject-badge-none">
                                ئەمڕۆ تاقیکردنەوەی نییە
                              </span>
                            </div>
                          </div>

                          <!-- Card Footer -->
                          <div class="seat-card-footer">
                            <div
                              v-if="getSeat(timeSlot.seat_map, row, col).student.absence?.note"
                              class="note-preview"
                            >
                              تێبینی: {{ getSeat(timeSlot.seat_map, row, col).student.absence.note }}
                            </div>

                            <!-- Direct Inline Actions: Absent & Excused -->
                            <div class="seat-quick-actions" @click.stop>
                              <button
                                type="button"
                                class="quick-status-btn quick-btn-absent"
                                :class="{ 'is-active': getSeat(timeSlot.seat_map, row, col).student.absence?.status === 'absent' }"
                                :disabled="togglingStudentIds.has(getSeat(timeSlot.seat_map, row, col).student.id)"
                                @click="quickSetStatus(room, timeSlot, getSeat(timeSlot.seat_map, row, col), 'absent')"
                              >
                                نەهاتوو
                              </button>
                              <button
                                type="button"
                                class="quick-status-btn quick-btn-excused"
                                :class="{ 'is-active': getSeat(timeSlot.seat_map, row, col).student.absence?.status === 'excused' }"
                                :disabled="togglingStudentIds.has(getSeat(timeSlot.seat_map, row, col).student.id)"
                                @click="quickSetStatus(room, timeSlot, getSeat(timeSlot.seat_map, row, col), 'excused')"
                              >
                                مۆڵەت
                              </button>
                            </div>
                          </div>
                        </template>

                        <div v-else class="empty-seat">
                          <span>{{ getSeatLabel(row, col) }} — بەتاڵ</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Stage Stats Footer -->
              <div class="border-t border-slate-200 bg-slate-50/70 px-5 py-3.5">
                <div class="flex flex-wrap items-center gap-2.5">
                  <span class="text-sm font-bold text-slate-600 ml-1">ئاماری قۆناغەکان:</span>
                  <div
                    v-for="stat in getClassStats(timeSlot.seat_map)"
                    :key="stat.name"
                    class="inline-flex items-center gap-2 rounded-xl px-3.5 py-1.5 text-sm font-bold"
                    :style="{
                      backgroundColor: stat.color.bg,
                      borderColor: stat.color.border,
                      color: stat.color.text,
                      border: `1.5px solid ${stat.color.border}`
                    }"
                  >
                    <span>{{ stat.name }}: {{ stat.count }}</span>
                    <span
                      v-if="stat.absent > 0"
                      class="rounded-full bg-red-600 px-2 py-0.5 text-xs text-white"
                    >
                      نەهاتوو: {{ stat.absent }}
                    </span>
                    <span
                      v-if="stat.excused > 0"
                      class="rounded-full bg-amber-500 px-2 py-0.5 text-xs text-white"
                    >
                      مۆڵەت: {{ stat.excused }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      </template>

      <!-- Bottom Complete Table of Absent & Excused Students -->
      <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm sm:mt-10">
        <div class="flex flex-col gap-3 border-b border-slate-200 bg-slate-50/80 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:py-4">
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <h3 class="text-base font-extrabold leading-snug text-slate-900 sm:text-xl">
                لیستی خوێندکارە نەهاتوو و مۆڵەتدارەکان
              </h3>
              <span class="inline-flex items-center rounded-full bg-slate-200/80 px-2.5 py-0.5 text-xs font-extrabold text-slate-800 sm:text-sm">
                {{ filteredAbsentRecords.length }}
              </span>
            </div>
            <p class="mt-1 text-xs font-medium text-slate-500 sm:text-sm">
              ڕۆژی {{ selectedDayInfo.day_name || '' }} — {{ selectedDayInfo.formatted_date || selectedDate }}
            </p>
          </div>

          <a
            :href="printUrl"
            target="_blank"
            class="touch-manipulation inline-flex w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-red-700 sm:w-auto"
          >
            <span>🖨️</span>
            <span>چاپکردنی لیستەکە</span>
          </a>
        </div>

        <div v-if="filteredAbsentRecords.length === 0" class="px-4 py-8 text-center text-sm font-semibold leading-relaxed text-slate-500 sm:px-6 sm:py-12 sm:text-base">
          هیچ خوێندکارێکی نەهاتوو یان مۆڵەتدار بۆ ئەم فلتەرە تۆمار نەکراوە.
        </div>

        <template v-else>
          <!-- Mobile Compact List for Absent Records -->
          <div class="divide-y divide-slate-100 md:hidden">
            <div
              v-for="(rec, idx) in filteredAbsentRecords"
              :key="`mob-${rec.absence_id}`"
              class="flex items-center justify-between gap-3 px-3.5 py-3"
            >
              <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-1.5">
                  <span class="text-xs font-bold text-slate-400">{{ idx + 1 }}.</span>
                  <span class="text-sm font-extrabold text-slate-900">{{ rec.student_name }}</span>
                  <span
                    v-if="rec.status === 'excused'"
                    class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800"
                  >
                    مۆڵەت
                  </span>
                  <span
                    v-else
                    class="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-bold text-red-700"
                  >
                    نەهاتوو
                  </span>
                </div>

                <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-slate-500">
                  <span>{{ rec.class_name }}<template v-if="rec.group"> ({{ rec.group }})</template></span>
                  <span class="text-slate-300">·</span>
                  <span class="font-semibold text-slate-700">{{ rec.room_name }} ({{ rec.seat_label }})</span>
                  <template v-if="rec.subject_name && rec.subject_name !== '—'">
                    <span class="text-slate-300">·</span>
                    <span class="font-semibold text-[#1e3a5f]">{{ rec.subject_name }}</span>
                  </template>
                </div>
              </div>

              <button
                type="button"
                @click="removeAbsenceRecord(rec)"
                class="touch-manipulation flex-shrink-0 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100"
              >
                لابردن
              </button>
            </div>
          </div>

          <!-- Desktop Table for Absent Records -->
          <div class="hidden overflow-x-auto md:block">
            <table class="w-full border-collapse text-right text-sm">
            <thead>
              <tr class="bg-[#1e3a5f] text-white">
                <th class="px-4 py-3 text-center font-bold">#</th>
                <th class="px-4 py-3 font-bold">ناوی خوێندکار</th>
                <th class="px-4 py-3 text-center font-bold">ژ. سریاڵ</th>
                <th class="px-4 py-3 font-bold">قۆناغ / بەش</th>
                <th class="px-4 py-3 font-bold">بابەتی تاقیکردنەوە</th>
                <th class="px-4 py-3 font-bold">ژوور / کەرت</th>
                <th class="px-4 py-3 text-center font-bold">کورسی</th>
                <th class="px-4 py-3 text-center font-bold">کات</th>
                <th class="px-4 py-3 font-bold">چاودێران</th>
                <th class="px-4 py-3 text-center font-bold">دۆخ</th>
                <th class="px-4 py-3 text-center font-bold">کردار</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
              <tr
                v-for="(rec, idx) in filteredAbsentRecords"
                :key="rec.absence_id"
                class="transition hover:bg-slate-50"
              >
                <td class="px-4 py-3 text-center font-bold text-slate-500">{{ idx + 1 }}</td>
                <td class="px-4 py-3 font-bold text-slate-900">{{ rec.student_name }}</td>
                <td class="px-4 py-3 text-center text-slate-600">{{ rec.serial_number || '—' }}</td>
                <td class="px-4 py-3 text-slate-700">
                  {{ rec.class_name }}
                  <span v-if="rec.group" class="font-bold">({{ rec.group }})</span>
                </td>
                <td class="px-4 py-3 font-bold text-[#1e3a5f]">{{ rec.subject_name }}</td>
                <td class="px-4 py-3 font-semibold text-slate-800">{{ rec.room_name }}</td>
                <td class="px-4 py-3 text-center font-bold text-slate-800">{{ rec.seat_label }}</td>
                <td class="px-4 py-3 text-center whitespace-nowrap text-slate-600">{{ formatTime(rec.exam_time) }}</td>
                <td class="px-4 py-3 font-semibold text-emerald-700">{{ rec.proctor_names }}</td>
                <td class="px-4 py-3 text-center">
                  <span
                    v-if="rec.status === 'excused'"
                    class="inline-block rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-bold text-amber-800"
                  >
                    مۆڵەتدار
                  </span>
                  <span
                    v-else
                    class="inline-block rounded-full border border-red-300 bg-red-50 px-3 py-1 text-xs font-bold text-red-700"
                  >
                    نەهاتوو
                  </span>
                </td>
                <td class="px-4 py-3 text-center">
                  <button
                    type="button"
                    @click="removeAbsenceRecord(rec)"
                    class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700"
                  >
                    ئامادەبوو (لابردن)
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
          </div>
        </template>
      </div>
    </div>
  </Layout>
</template>

<style scoped>
.exam-absence-page {
  font-size: 15px;
}

.seat-cell {
  flex: 1 0 185px;
  max-width: 260px;
  padding: 5px;
}

.column-header,
.row-header {
  display: flex;
  min-height: 40px;
  height: 100%;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  padding: 6px 10px;
  font-size: 14px;
  font-weight: 800;
  color: #334155;
}

.seat-box {
  display: flex;
  min-height: 185px;
  height: 100%;
  flex-direction: column;
  justify-content: space-between;
  gap: 8px;
  border: 2px solid;
  border-radius: 14px;
  padding: 10px 11px;
  transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
  user-select: none;
}

.seat-box.has-student:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 18px rgba(15, 23, 42, 0.1);
}

.seat-box.is-empty {
  border-color: #cbd5e1;
  border-style: dashed;
  background: #f8fafc;
  justify-content: center;
  align-items: center;
}

.seat-box.is-absent-card {
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.16);
}

.seat-box.is-excused-card {
  box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.18);
}

.seat-box.no-exam-today {
  opacity: 0.68;
  border-style: dashed;
}

.search-match {
  box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.35) !important;
}

.seat-card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  width: 100%;
}

.seat-coord-badge {
  border-radius: 6px;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid rgba(15, 23, 42, 0.12);
  padding: 2px 7px;
  font-size: 12px;
  font-weight: 800;
  color: #1e293b;
}

.status-pill-absent {
  border-radius: 9999px;
  background: #dc2626;
  padding: 2px 8px;
  font-size: 12px;
  font-weight: 800;
  color: #ffffff;
}

.status-pill-excused {
  border-radius: 9999px;
  background: #d97706;
  padding: 2px 8px;
  font-size: 12px;
  font-weight: 800;
  color: #ffffff;
}

.student-card {
  width: 100%;
  text-align: center;
  padding: 2px 0;
}

.student-name {
  margin-bottom: 6px;
  font-size: 15.5px;
  font-weight: 800;
  line-height: 1.35;
  color: #0f172a;
}

.class-info {
  display: inline-block;
  border-radius: 8px;
  padding: 3px 10px;
  font-size: 13.5px;
  font-weight: 700;
  color: #1e293b;
}

.subject-badge-active {
  display: inline-block;
  border-radius: 8px;
  background: #ffffff;
  border: 1px solid rgba(15, 23, 42, 0.14);
  padding: 3px 9px;
  font-size: 13px;
  font-weight: 800;
  color: #1e3a5f;
}

.subject-badge-none {
  display: inline-block;
  border-radius: 8px;
  background: rgba(148, 163, 184, 0.2);
  padding: 3px 9px;
  font-size: 12.5px;
  font-weight: 600;
  color: #475569;
}

.seat-card-footer {
  width: 100%;
  border-top: 1px solid rgba(15, 23, 42, 0.08);
  padding-top: 6px;
  text-align: center;
}

.serial-info {
  font-size: 13px;
  font-weight: 600;
  color: #475569;
}

.note-preview {
  margin-top: 4px;
  border-radius: 6px;
  background: rgba(255, 255, 255, 0.88);
  padding: 3px 7px;
  font-size: 12px;
  font-weight: 700;
  color: #991b1b;
}

.seat-quick-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
  margin-top: 8px;
}

.quick-status-btn {
  border-radius: 8px;
  padding: 5px 6px;
  font-size: 12.5px;
  font-weight: 800;
  line-height: 1.2;
  transition: all 0.15s ease;
  cursor: pointer;
}

.quick-status-btn:disabled {
  opacity: 0.55;
  cursor: wait;
}

.quick-btn-absent {
  border: 1.5px solid #fca5a5;
  background: rgba(255, 255, 255, 0.9);
  color: #b91c1c;
}

.quick-btn-absent:hover {
  background: #fee2e2;
  border-color: #ef4444;
}

.quick-btn-absent.is-active {
  background: #dc2626;
  border-color: #b91c1c;
  color: #ffffff;
  box-shadow: 0 2px 6px rgba(220, 38, 38, 0.3);
}

.quick-btn-excused {
  border: 1.5px solid #fcd34d;
  background: rgba(255, 255, 255, 0.9);
  color: #b45309;
}

.quick-btn-excused:hover {
  background: #fef3c7;
  border-color: #f59e0b;
}

.quick-btn-excused.is-active {
  background: #d97706;
  border-color: #b45309;
  color: #ffffff;
  box-shadow: 0 2px 6px rgba(217, 119, 6, 0.3);
}

.empty-seat {
  font-size: 14px;
  font-weight: 600;
  color: #94a3b8;
}

.mobile-student-card {
  border: 2px solid;
  border-radius: 14px;
  padding: 12px 13px;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
  user-select: none;
}

.mobile-student-card.is-absent-card {
  box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.16);
}

.mobile-student-card.is-excused-card {
  box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.18);
}

.mobile-student-card.no-exam-today {
  opacity: 0.72;
  border-style: dashed;
}

.seat-matrix-scroll {
  -webkit-overflow-scrolling: touch;
}

.sticky-row-col {
  position: sticky;
  right: 0;
  z-index: 10;
  background: #ffffff;
}

.no-scrollbar::-webkit-scrollbar {
  display: none;
}

.no-scrollbar {
  -ms-overflow-style: none;
  scrollbar-width: none;
}

.days-strip-scroll {
  -webkit-overflow-scrolling: touch;
  -ms-overflow-style: none;
  scrollbar-width: none;
}

.days-strip-scroll.is-dragging {
  cursor: grabbing;
  scroll-behavior: auto;
}

.days-strip-scroll.is-dragging > button {
  pointer-events: none;
}

.days-strip-scroll::-webkit-scrollbar {
  display: none;
}

@media (min-width: 768px) {
  .days-strip-scroll {
    -ms-overflow-style: auto;
    scrollbar-width: thin;
    scrollbar-color: #cbd5e1 transparent;
  }

  .days-strip-scroll::-webkit-scrollbar {
    display: block;
    height: 6px;
  }

  .days-strip-scroll::-webkit-scrollbar-track {
    background: transparent;
  }

  .days-strip-scroll::-webkit-scrollbar-thumb {
    background-color: #cbd5e1;
    border-radius: 9999px;
  }

  .days-strip-scroll::-webkit-scrollbar-thumb:hover {
    background-color: #94a3b8;
  }
}

@media (max-width: 640px) {
  .mobile-input {
    font-size: 16px !important;
  }

  .seat-cell {
    flex: 1 0 158px;
    max-width: 195px;
    padding: 4px;
  }

  .seat-box {
    min-height: 170px;
    padding: 8px 9px;
    border-radius: 12px;
  }

  .student-name {
    font-size: 14.5px;
  }

  .quick-status-btn {
    padding: 7px 6px;
    font-size: 12.5px;
  }
}
</style>
