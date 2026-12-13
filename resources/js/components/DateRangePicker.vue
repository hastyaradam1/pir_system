<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'

const props = defineProps({
  startDate: {
    type: String,
    default: '',
  },
  endDate: {
    type: String,
    default: '',
  },
  placeholder: {
    type: String,
    default: 'دیاریکردنی مەودای بەروار',
  },
})

const emit = defineEmits(['update:startDate', 'update:endDate', 'change'])

const isOpen = ref(false)
const containerRef = ref(null)

// Current view month & year in calendar
const today = new Date()
const viewYear = ref(today.getFullYear())
const viewMonth = ref(today.getMonth()) // 0 - 11

// Internal selection state
const internalStart = ref(props.startDate || '')
const internalEnd = ref(props.endDate || '')
const hoveredDate = ref('')

// Sync with incoming props
watch(
  () => [props.startDate, props.endDate],
  ([newStart, newEnd]) => {
    internalStart.value = newStart || ''
    internalEnd.value = newEnd || ''
    if (newStart) {
      const d = parseDateString(newStart)
      if (d) {
        viewYear.value = d.getFullYear()
        viewMonth.value = d.getMonth()
      }
    }
  }
)

function parseDateString(str) {
  if (!str) return null
  const [y, m, d] = str.split('-').map(Number)
  if (!y || !m || !d) return null
  return new Date(y, m - 1, d)
}

function formatDateString(date) {
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

const englishMonths = [
  'January - 1',
  'February - 2',
  'March - 3',
  'April - 4',
  'May - 5',
  'June - 6',
  'July - 7',
  'August - 8',
  'September - 9',
  'October - 10',
  'November - 11',
  'December - 12',
]

const weekDays = [
  { key: 'sa', label: 'Sat' },
  { key: 'su', label: 'Sun' },
  { key: 'mo', label: 'Mon' },
  { key: 'tu', label: 'Tue' },
  { key: 'we', label: 'Wed' },
  { key: 'th', label: 'Thu' },
  { key: 'fr', label: 'Fri' },
]

// Generate calendar days for current view
const calendarDays = computed(() => {
  const year = viewYear.value
  const month = viewMonth.value

  const firstDayOfMonth = new Date(year, month, 1)
  const lastDayOfMonth = new Date(year, month + 1, 0)
  const totalDays = lastDayOfMonth.getDate()

  // Week starts on Saturday (getDay() = 6 -> index 0)
  const startDayOfWeek = (firstDayOfMonth.getDay() + 1) % 7

  const days = []

  // Empty padding for previous month
  for (let i = 0; i < startDayOfWeek; i++) {
    days.push({ dayNumber: '', dateStr: '', isCurrentMonth: false })
  }

  // Days of current month
  for (let d = 1; d <= totalDays; d++) {
    const dateObj = new Date(year, month, d)
    const dateStr = formatDateString(dateObj)
    days.push({
      dayNumber: d,
      dateStr,
      isCurrentMonth: true,
      isToday: dateStr === formatDateString(today),
    })
  }

  return days
})

const displayValue = computed(() => {
  if (internalStart.value && internalEnd.value) {
    if (internalStart.value === internalEnd.value) {
      return internalStart.value
    }
    return `${internalStart.value}  تا  ${internalEnd.value}`
  } else if (internalStart.value) {
    return `${internalStart.value}  (ڕۆژی یەکەم)`
  }
  return ''
})

function prevMonth() {
  if (viewMonth.value === 0) {
    viewMonth.value = 11
    viewYear.value--
  } else {
    viewMonth.value--
  }
}

function nextMonth() {
  if (viewMonth.value === 11) {
    viewMonth.value = 0
    viewYear.value++
  } else {
    viewMonth.value++
  }
}

function handleDayClick(day) {
  if (!day.isCurrentMonth) return

  const clickedDate = day.dateStr

  // If no start date or both start & end already chosen, start a new selection
  if (!internalStart.value || (internalStart.value && internalEnd.value)) {
    internalStart.value = clickedDate
    internalEnd.value = ''
    hoveredDate.value = ''
  } else {
    // Second day clicked: finish range
    if (clickedDate < internalStart.value) {
      internalEnd.value = internalStart.value
      internalStart.value = clickedDate
    } else {
      internalEnd.value = clickedDate
    }
    hoveredDate.value = ''
    applySelection()
  }
}

function handleDayHover(day) {
  if (!day.isCurrentMonth) return
  if (internalStart.value && !internalEnd.value) {
    hoveredDate.value = day.dateStr
  }
}

function isSelectedStart(dateStr) {
  return internalStart.value === dateStr
}

function isSelectedEnd(dateStr) {
  return internalEnd.value === dateStr
}

function isInRange(dateStr) {
  if (internalStart.value && internalEnd.value) {
    return dateStr > internalStart.value && dateStr < internalEnd.value
  }
  if (internalStart.value && hoveredDate.value) {
    const min = internalStart.value < hoveredDate.value ? internalStart.value : hoveredDate.value
    const max = internalStart.value > hoveredDate.value ? internalStart.value : hoveredDate.value
    return dateStr > min && dateStr < max
  }
  return false
}

function applySelection() {
  emit('update:startDate', internalStart.value)
  emit('update:endDate', internalEnd.value)
  emit('change', {
    startDate: internalStart.value,
    endDate: internalEnd.value,
  })
}

function clearSelection(e) {
  if (e) e.stopPropagation()
  internalStart.value = ''
  internalEnd.value = ''
  hoveredDate.value = ''
  emit('update:startDate', '')
  emit('update:endDate', '')
  emit('change', { startDate: '', endDate: '' })
}



// Close dropdown on outside click
function handleClickOutside(event) {
  if (containerRef.value && !containerRef.value.contains(event.target)) {
    isOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside)
})
</script>

<template>
  <div ref="containerRef" class="relative inline-block w-full text-right" dir="rtl">
    <!-- Single Range Input -->
    <div
      @click="isOpen = !isOpen"
      class="flex items-center justify-between border rounded px-3 py-2 bg-white cursor-pointer hover:border-blue-400 focus-within:ring-2 focus-within:ring-blue-500 transition text-sm sm:text-base select-none"
      :class="{ 'border-blue-500 ring-2 ring-blue-100': isOpen }"
    >
      <div class="flex items-center gap-2 overflow-hidden">
        <span class="text-gray-500">📅</span>
        <span v-if="displayValue" class="font-medium text-gray-800 text-xs sm:text-sm truncate">
          {{ displayValue }}
        </span>
        <span v-else class="text-gray-400 text-xs sm:text-sm truncate">
          {{ placeholder }}
        </span>
      </div>

      <div class="flex items-center gap-1 mr-2">
        <button
          v-if="internalStart || internalEnd"
          type="button"
          @click.stop="clearSelection"
          class="text-gray-400 hover:text-red-500 rounded p-0.5 transition"
          title="سڕینەوەی بەروار"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
        <svg
          class="w-4 h-4 text-gray-400 transition-transform duration-200"
          :class="{ 'rotate-180': isOpen }"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
      </div>
    </div>

    <!-- Calendar Popover -->
    <div
      v-if="isOpen"
      class="absolute z-50 mt-1 w-72 sm:w-80 bg-white border border-gray-200 rounded-xl shadow-2xl p-3 sm:p-4 right-0 sm:right-auto sm:left-0"
         >
      <!-- Header: Month & Year navigation -->
      <div class="flex items-center justify-between mb-3 px-1">
        <button
          type="button"
          @click="prevMonth"
          class="p-1 hover:bg-gray-100 rounded-lg text-gray-600 transition"
          title="مانگی پێشوو"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </button>

        <div class="font-bold text-gray-800 text-sm flex items-center gap-1">
          <span>{{ englishMonths[viewMonth] }}</span>
          <span>{{ viewYear }}</span>
        </div>

        <button
          type="button"
          @click="nextMonth"
          class="p-1 hover:bg-gray-100 rounded-lg text-gray-600 transition"
          title="مانگی داهاتوو"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
          </svg>
        </button>
      </div>

      <!-- Days of week (English) -->
      <div class="grid grid-cols-7 gap-1 text-center mb-1 text-xs font-semibold text-gray-500" dir="ltr">
        <span v-for="w in weekDays" :key="w.key" class="py-1">
          {{ w.label }}
        </span>
      </div>

      <!-- Month days grid -->
      <div class="grid grid-cols-7 gap-1 text-center text-xs" dir="ltr">
        <template v-for="(day, idx) in calendarDays" :key="idx">
          <div v-if="!day.isCurrentMonth" class="h-8"></div>
          <button
            v-else
            type="button"
            @click="handleDayClick(day)"
            @mouseenter="handleDayHover(day)"
            class="h-8 w-8 mx-auto flex items-center justify-center rounded-lg transition relative select-none"
            :class="{
              'bg-blue-600 text-white font-bold shadow-md z-10':
                isSelectedStart(day.dateStr) || isSelectedEnd(day.dateStr),
              'bg-blue-100 text-blue-900 rounded-none': isInRange(day.dateStr),
              'hover:bg-blue-50 text-gray-700':
                !isSelectedStart(day.dateStr) && !isSelectedEnd(day.dateStr) && !isInRange(day.dateStr),
              'border border-blue-400 font-semibold':
                day.isToday && !isSelectedStart(day.dateStr) && !isSelectedEnd(day.dateStr),
            }"
          >
            {{ day.dayNumber }}
          </button>
        </template>
      </div>

      <!-- Helper info / Actions footer -->
      <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-xs">
        <div>
          <span v-if="!internalStart" class="text-gray-400">
            ڕۆژی یەکەم هەڵبژێرە
          </span>
          <span v-else-if="internalStart && !internalEnd" class="text-amber-600 font-medium">
            ڕۆژی دووەم هەڵبژێرە
          </span>
          <span v-else class="text-green-600 font-medium">
            ✓ مەودا دیاریکرا
          </span>
        </div>

        <div class="flex items-center gap-1">
          <button
            type="button"
            @click="clearSelection"
            class="px-2 py-1 text-gray-500 hover:text-red-600 hover:bg-gray-100 rounded transition"
          >
            پاککردنەوە
          </button>
          <button
            type="button"
            @click="isOpen = false"
            class="px-3 py-1 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium transition"
          >
            تەواو
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
