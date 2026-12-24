<script setup>
import { ref, computed } from 'vue'

const props = defineProps({ 
  rooms: Array 
})

const classColors = {
  1:  { bg: 'FED7AA', border: 'EA580C', text: '7C2D12', name: 'یەکەم' },
  2:  { bg: 'DBEAFE', border: '3B82F6', text: '1E40AF', name: 'دووەم' },
  3:  { bg: 'D1FAE5', border: '10B981', text: '065F46', name: 'سێیەم' },
  4:  { bg: 'FCE7F3', border: 'EC4899', text: '9F1239', name: 'چوارەم' },
  5:  { bg: 'E9D5FF', border: 'A855F7', text: '6B21A8', name: 'پێنجەم' },
  6:  { bg: 'FEF3C7', border: 'F59E0B', text: '92400E', name: 'شەشەم' },
  7:  { bg: 'CFFAFE', border: '06B6D4', text: '164E63', name: 'حەوتەم' },
  8:  { bg: 'FEE2E2', border: 'EF4444', text: '991B1B', name: 'هەشتەم' },
  9:  { bg: 'E0E7FF', border: '6366F1', text: '312E81', name: 'نۆیەم' },
  10: { bg: 'FAE8FF', border: 'D946EF', text: '86198F', name: 'دەیەم' }
}

const getClassColor  = (classId) => '#' + (classColors[parseInt(classId)]?.bg     || 'AAAAAA')
const getClassBorder = (classId) => '#' + (classColors[parseInt(classId)]?.border || '000000')

// ==================== TIME FORMAT CONVERTER ====================
const formatTime = (time24) => {
  if (!time24) return time24
  const parts = time24.split(':')
  let hours = parseInt(parts[0])
  const minutes = parts[1] || '00'
  const period = hours >= 12 ? 'PM' : 'AM'
  hours = hours % 12
  hours = hours === 0 ? 12 : hours
  return `${hours}:${minutes} ${period}`
}

const selectedTimeFilter = ref('all')
const showSerial = ref(false)

const allTimes = computed(() => {
  const times = new Set()
  props.rooms.forEach(room => {
    room.time_slots.forEach(slot => times.add(slot.time))
  })
  return Array.from(times).sort()
})

const filteredRooms = computed(() => {
  if (selectedTimeFilter.value === 'all') return props.rooms
  return props.rooms.map(room => ({
    ...room,
    time_slots: room.time_slots.filter(slot => slot.time === selectedTimeFilter.value)
  })).filter(room => room.time_slots.length > 0)
})

const getSeat = (seatMap, row, col) => seatMap.find(s => s.row === row && s.column === col)

const getClassStats = (seatMap) => {
  const stats = {}
  seatMap.forEach(seat => {
    if (seat.student && seat.student.class_name) {
      const name = seat.student.class_name
      stats[name] = (stats[name] || 0) + 1
    }
  })
  return Object.keys(stats).sort().reduce((obj, key) => {
    obj[key] = stats[key]
    return obj
  }, {})
}

// ==================== HELPERS ====================
const applyBorder = (cell, color, style = 'medium') => {
  cell.border = {
    top:    { style, color: { argb: 'FF' + color } },
    bottom: { style, color: { argb: 'FF' + color } },
    left:   { style, color: { argb: 'FF' + color } },
    right:  { style, color: { argb: 'FF' + color } },
  }
}

// Excel sheet name cannot contain: * ? : \ / [ ]
const makeSafeSheetName = (name) => {
  const cleaned = name.replace(/[*?:\\/[\]]/g, ' ')
  return cleaned.substring(0, 31).trim() || 'Sheet'
}

const getExcelSeatColumn = (seatColumn) => 2 + ((seatColumn - 1) * 2)
const excelSpacerSize = 1

// ==================== EXCEL EXPORT ====================
const exportToExcel = async () => {
  const [{ default: ExcelJS }, { saveAs }] = await Promise.all([
    import('exceljs'),
    import('file-saver'),
  ])

  const workbook = new ExcelJS.Workbook()
  workbook.creator = 'پەیمانگەی ڕانیەی ناحکومی'
  workbook.created = new Date()

  // ✅ use for..of so await works correctly
  for (const room of filteredRooms.value) {
    for (const timeSlot of room.time_slots) {
      const rawName = `${room.name} - ${formatTime(timeSlot.time)}`
      const sheetName = makeSafeSheetName(rawName)

      const ws = workbook.addWorksheet(sheetName, {
        views: [{ rightToLeft: true }]
      })

      // ✅ A4 Landscape print setup
      ws.pageSetup = {
        paperSize: 9,
        orientation: 'landscape',
        fitToPage: true,
        fitToWidth: 1,
        fitToHeight: 1,
        horizontalCentered: true,
        verticalCentered: false,
        margins: {
          left: 0,
          right: 0,
          top: 0,
          bottom: 0,
          header: 0,
          footer: 0
        }
      }

      const totalCols = getExcelSeatColumn(room.columns)

      // ── Column widths ──
      ws.getColumn(1).width = 6
      for (let c = 2; c <= totalCols; c++) {
        const isSeatColumn = c % 2 === 0
        ws.getColumn(c).width = isSeatColumn ? 28 : excelSpacerSize
      }

      // ══════════════════════════════════════
      // ROW 1: Title Header
      // ══════════════════════════════════════
      const titleRow = ws.addRow([`کەرتی (${room.name})`])
      titleRow.height = 50
      ws.mergeCells(1, 1, 1, totalCols)

      titleRow.eachCell({ includeEmpty: true }, (cell) => {
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFDBEAFE' } }
        cell.font = { bold: true, size: 18, color: { argb: 'FF000000' }, name: 'Arial' }
        cell.alignment = { horizontal: 'center', vertical: 'middle', readingOrder: 'rtl', wrapText: true }
        applyBorder(cell, '000000', 'medium')
      })

      // ══════════════════════════════════════
      // ROW 2: Column Headers (#, 1, 2, 3...)
      // ══════════════════════════════════════
      const colNums = Array(totalCols).fill('')
      colNums[0] = '#'
      for (let c = 1; c <= room.columns; c++) {
        colNums[getExcelSeatColumn(c) - 1] = c
      }
      const colHeaderRow = ws.addRow(colNums)
      colHeaderRow.height = 30

      colHeaderRow.eachCell({ includeEmpty: true }, (cell, colNumber) => {
        const isSeatColumn = colNumber === 1 || colNumber % 2 === 0

        if (!isSeatColumn) {
          cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFFFFF' } }
          cell.border = {}
          return
        }

        cell.fill = {
          type: 'pattern', pattern: 'solid',
          fgColor: { argb: colNumber === 1 ? 'FF3B82F6' : 'FFDBEAFE' }
        }
        cell.font = { bold: true, size: 12, color: { argb: 'FF000000' }, name: 'Arial' }
        cell.alignment = { horizontal: 'center', vertical: 'middle' }
        applyBorder(cell, '000000', 'medium')
      })

      // ══════════════════════════════════════
      // ROWS 3+: Seat Data
      // ══════════════════════════════════════
      for (let row = 1; row <= room.rows; row++) {
        const rowLetter = String.fromCharCode(64 + row)
        const rowData = Array(totalCols).fill('')
        rowData[0] = rowLetter

        for (let col = 1; col <= room.columns; col++) {
          const seat = getSeat(timeSlot.seat_map, row, col)
          if (seat?.student) {
            const s = seat.student
            const group = s.group ? ` (${s.group})` : ''
            const serialLine = showSerial.value ? `\nژمارەی سریاڵ: ${s.serial_number || 'نییە'}` : ''
            rowData[getExcelSeatColumn(col) - 1] = `${s.name}\nقۆناغی ${s.class_name}${group}${serialLine}\nپەیمانگەی ڕانیەی ناحکومی`
          } else {
            rowData[getExcelSeatColumn(col) - 1] = 'بەتاڵە'
          }
        }

        const dataRow = ws.addRow(rowData)
        dataRow.height = 80

        dataRow.eachCell({ includeEmpty: true }, (cell, colNumber) => {
          if (colNumber === 1) {
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEF3C7' } }
            cell.font = { bold: true, size: 14, color: { argb: 'FF000000' }, name: 'Arial' }
            cell.alignment = { horizontal: 'center', vertical: 'middle' }
            applyBorder(cell, '000000', 'medium')
          } else if (colNumber % 2 !== 0) {
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFFFFF' } }
            cell.border = {}
          } else {
            const col = (colNumber / 2)
            const seat = getSeat(timeSlot.seat_map, row, col)

            if (seat?.student) {
              const classId = parseInt(seat.student.class_id)
              const colors = classColors[classId] || { bg: 'FFFFFF', border: '000000', text: '000000' }
              cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF' + colors.bg } }
              cell.font = { bold: true, size: 12, color: { argb: 'FF000000' }, name: 'Arial' }
              cell.alignment = { horizontal: 'center', vertical: 'middle', wrapText: true, readingOrder: 'rtl' }
              applyBorder(cell, colors.border, 'medium')
            } else {
              cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFF9FAFB' } }
              cell.font = { italic: true, size: 12, color: { argb: 'FF000000' }, name: 'Arial' }
              cell.alignment = { horizontal: 'center', vertical: 'middle' }
              cell.border = {
                top:    { style: 'dashDot', color: { argb: 'FF000000' } },
                bottom: { style: 'dashDot', color: { argb: 'FF000000' } },
                left:   { style: 'dashDot', color: { argb: 'FF000000' } },
                right:  { style: 'dashDot', color: { argb: 'FF000000' } },
              }
            }
          }
        })

        if (row < room.rows) {
          const spacerRow = ws.addRow(Array(totalCols).fill(''))
          spacerRow.height = excelSpacerSize*4

          spacerRow.eachCell({ includeEmpty: true }, (cell) => {
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFFFFF' } }
            cell.border = {}
          })
        }
      }

      // ══════════════════════════════════════
      // STATS ROW
      // ══════════════════════════════════════
      const stats = getClassStats(timeSlot.seat_map)
      const statsText = '📊 ئاماری خوێندکاران:   ' +
        Object.entries(stats)
          .map(([cls, count]) => `قۆناغی ${cls} = ${count} خوێندکار`)
          .join('     |     ')

      const statsRow = ws.addRow([statsText, ...Array(room.columns).fill('')])
      statsRow.height = 40
      ws.mergeCells(statsRow.number, 1, statsRow.number, totalCols)

      statsRow.eachCell({ includeEmpty: true }, (cell) => {
        cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFEF3C7' } }
        cell.font = { bold: true, size: 12, color: { argb: 'FF000000' }, name: 'Arial' }
        cell.alignment = { horizontal: 'center', vertical: 'middle', readingOrder: 'rtl', wrapText: true }
        applyBorder(cell, '000000', 'medium')
      })
    }
  }

  // ✅ Save is OUTSIDE all loops
  const buffer = await workbook.xlsx.writeBuffer()
  const date = new Date().toLocaleDateString('en-GB').replace(/\//g, '-')
  saveAs(new Blob([buffer]), `exam-seating-${date}.xlsx`)
}

const printPage = () => {
  window.print()
}

</script>



<template>
  <div class="print-container" dir="rtl">

    <!-- Filter + Export Section -->
    <div class="no-print mb-6">
      <div class="bg-gradient-to-r from-purple-50 to-blue-50 p-4 rounded-lg border-2 border-purple-300 shadow-lg">
        <div class="flex items-center gap-4 flex-wrap justify-between">

          <!-- Time Filter -->
          <div class="flex items-center gap-4 flex-wrap">
            <label class="text-lg font-bold text-purple-800">🕐 پاڵاوتن بەپێی کات:</label>
            <div class="flex gap-2 flex-wrap">
              <button
                @click="selectedTimeFilter = 'all'"
                class="px-6 py-2 rounded-lg font-bold transition-all"
                :class="selectedTimeFilter === 'all'
                  ? 'bg-purple-600 text-white shadow-lg'
                  : 'bg-white text-purple-600 border-2 border-purple-300 hover:bg-purple-100'"
              >
                هەموو کاتەکان ({{ allTimes.length }})
              </button>
              <button
                v-for="time in allTimes"
                :key="time"
                @click="selectedTimeFilter = time"
                class="px-6 py-2 rounded-lg font-bold transition-all whitespace-nowrap"
                :class="selectedTimeFilter === time
                  ? 'bg-blue-600 text-white shadow-lg'
                  : 'bg-white text-blue-600 border-2 border-blue-300 hover:bg-blue-100'"
              >
                {{ formatTime(time) }}
              </button>
            </div>
          </div>

          <div class="flex items-center gap-4 flex-wrap">
            <!-- Show Serial Checkbox -->
            <label class="flex items-center gap-2 px-4 py-2 bg-white border-2 border-purple-300 rounded-lg cursor-pointer select-none font-bold text-purple-800 hover:bg-purple-50 transition-all">
              <input
                v-model="showSerial"
                type="checkbox"
                class="w-4 h-4 accent-purple-600 cursor-pointer"
              />
              <span>پیشاندانی ژمارەی سریاڵ</span>
            </label>

            <!-- Excel Export Button -->
            <button @click="exportToExcel" class="excel-btn">
              <span class="excel-icon">📊</span>
              <span> Excel</span>
            </button>
            <button @click="printPage" class="print-btn">
              <span class="print-icon">🖨️</span>
              <span>چاپکردن</span>
            </button>
          </div>

        </div>
      </div>
    </div>

    <!-- Print Content -->
    <div v-for="(room) in filteredRooms" :key="room.id">
      <div
        v-for="(timeSlot, timeIndex) in room.time_slots"
        :key="timeIndex"
        class="room-page"
      >
        <div class="room-header">
          <div class="flex justify-center">
            <span class="room-title">({{ room.name }})</span>
          </div>
        </div>

        <table class="seat-table">
          <thead>
            <tr>
              <th class="row-header corner-cell">#</th>
              <th v-for="col in room.columns" :key="col" class="col-header">{{ col }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in room.rows" :key="row">
              <th class="row-header">{{ String.fromCharCode(64 + row) }}</th>
              <td
                v-for="col in room.columns"
                :key="`${row}-${col}`"
                :class="getSeat(timeSlot.seat_map, row, col)?.student ? 'occupied' : 'empty'"
                :style="getSeat(timeSlot.seat_map, row, col)?.student
                  ? `background: ${getClassColor(getSeat(timeSlot.seat_map, row, col).student.class_id)} !important;
                     border-color: ${getClassBorder(getSeat(timeSlot.seat_map, row, col).student.class_id)} !important;
                     -webkit-print-color-adjust: exact !important;
                     print-color-adjust: exact !important;`
                  : `-webkit-print-color-adjust: exact !important; print-color-adjust: exact !important;`"
              >
                <div v-if="getSeat(timeSlot.seat_map, row, col)?.student" class="student-card-print">
                  <div class="student-name-print">{{ getSeat(timeSlot.seat_map, row, col).student.name }}</div>
                  <div class="class-info-print">
                    قۆناغی {{ getSeat(timeSlot.seat_map, row, col).student.class_name }}
                    <span v-if="getSeat(timeSlot.seat_map, row, col).student.group" class="group-badge-print">
                      ({{ getSeat(timeSlot.seat_map, row, col).student.group }})
                    </span>
                  </div>
                  <div v-if="showSerial" class="serial-info-print">
                    ژمارەی سریاڵ: {{ getSeat(timeSlot.seat_map, row, col).student.serial_number || 'نییە' }}
                  </div>
                  <div class="institute-print">پەیمانگەی ڕانیەی ناحکومی</div>
                </div>
                <div v-else class="empty-cell">
                  <span class="empty-text">بەتاڵە</span>
                </div>
              </td>
            </tr>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="100%" class="text-center">
                <div class="stats-badges">
                  <span class="stats-label">📊 ئاماری خوێندکاران</span>
                  <span
                    v-for="(count, className) in getClassStats(timeSlot.seat_map)"
                    :key="className"
                    class="stat-badge"
                  >
                    قۆناغی {{ className }} = {{ count }} خوێندکار
                  </span>
                </div>
              </td>
            </tr>
          </tfoot>
        </table>

        <div class="page-footer">
          <span>پەیمانگەی ڕانیەی ناحکومی</span> -
          <span>بەرواری چاپکردن: {{ new Date().toLocaleDateString('ar-IQ') }}</span>
        </div>
      </div>
    </div>

  </div>
</template>


<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic:wght@400;600;700;900&display=swap');

@page { size: A4 landscape; margin: 0; padding: 0; }

.excel-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
  color: white;
  font-weight: 900;
  font-size: 15px;
  padding: 10px 24px;
  border-radius: 12px;
  border: none;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(22, 163, 74, 0.4);
  transition: all 0.2s;
  white-space: nowrap;
}
.excel-btn:hover { background: linear-gradient(135deg, #15803d 0%, #166534 100%); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(22, 163, 74, 0.5); }
.excel-btn:active { transform: translateY(0); }
.excel-icon { font-size: 20px; }

.print-btn {
  display: flex;
  align-items: center;
  gap: 4px;
  background: linear-gradient(135deg, #059fff 0%, #001eff 100%);
  color: white;
  font-weight: 900;
  font-size: 15px;
  padding: 10px 24px;
  border-radius: 12px;
  border: none;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(22, 163, 74, 0.4);
  transition: all 0.2s;
  white-space: nowrap;
}
.print-btn:hover { background: linear-gradient(135deg, #15803d 0%, #166534 100%); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(22, 163, 74, 0.5); }
.print-btn:active { transform: translateY(0); }
.print-icon { font-size: 20px; }

@media print {
  * { margin: 0; padding: 0; box-sizing: border-box; }
  html, body { width: 297mm; height: 210mm; margin: 0 !important; padding: 0 !important; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
  .no-print { display: none !important; }
  .print-container { margin: 0 !important; padding: 0 !important; width: 297mm; }
  .room-page { page-break-after: always; break-after: page; width: 297mm !important; height: 210mm !important; margin: 0 !important; padding: 8mm !important; box-shadow: none !important; border-radius: 0 !important; box-sizing: border-box; }
  .room-page:last-child { page-break-after: avoid; break-after: avoid; }
  .occupied { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
  .empty { background: #f9fafb !important; border-color: #9ca3af !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
  .room-header { background: #eff6ff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; border-radius: 0 !important; }
  .time-text { background: white !important; color: #2563eb !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .stats-label { background: white !important; border-color: #3b82f6 !important; color: #1e40af !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .stat-badge { background: #fef3c7 !important; color: #92400e !important; border-color: #f59e0b !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .row-header { background: #fef3c7 !important; color: #92400e !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .col-header { background: #dbeafe !important; color: #1e40af !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .corner-cell { background: #3b82f6 !important; color: white !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  .seat-table {
    box-shadow: none !important;
    border-radius: 0 !important;
    border-collapse: separate !important;
    border-spacing: 4px !important;
    background: #ffffff !important;
  }
  .seat-table td {
    position: relative;
    padding: 0 !important;
    border: 2px solid #000 !important;
  }
  .seat-table td::after {
    content: '';
    position: absolute;
    inset: 2px;
    border: 1px dashed #374151;
    pointer-events: none;
  }
}

.print-container { padding: 0; background: #f3f4f6; }
.room-page { background: white; width: 100%; max-width: 1400px; margin: 20px auto; padding: 12px 12px 10px; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.15); display: flex; flex-direction: column; position: relative; box-sizing: border-box; }
.room-header { text-align: center; margin-bottom: 0; border-bottom: 3px solid #000; background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-radius: 8px 8px 0 0; padding: 8px 10px 6px; }
.header-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; flex-wrap: wrap; gap: 15px; }
.room-title { font-size: 26px; font-weight: 900; color: #1e40af; text-shadow: 1px 1px 2px rgba(0,0,0,0.1); }
.time-text { font-size: 20px; font-weight: 900; color: #2563eb; background: white; padding: 8px 20px; border-radius: 50px; box-shadow: 0 2px 8px rgba(37,99,235,0.2); }
.stats-badges { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; align-items: center; padding: 8px; }
.stats-label { font-weight: 900; color: #1e40af; font-size: 14px; padding: 4px 10px; background: white; border-radius: 20px; border: 2px solid #01050d; }
.stat-badge { background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); color: #92400e; padding: 4px 12px; border-radius: 20px; font-weight: 800; font-size: 12px; border: 2px solid #f59e0b; box-shadow: 0 2px 4px rgba(245,158,11,0.2); white-space: nowrap; }
.seat-table { width: 100%; border-collapse: separate; border-spacing: 4px; margin: 0; background: #ffffff; box-shadow: 0 2px 8px rgba(0,0,0,0.1); border-radius: 6px; overflow: hidden; flex: 1; }
.seat-table th, .seat-table td { border: 2px solid #1f2937; padding: 5px; text-align: center; vertical-align: middle; }
.row-header, .col-header { background: linear-gradient(135deg, #e5e7eb 0%, #d1d5db 100%); font-weight: 900; font-size: 13px; color: #1f2937; }
.corner-cell { background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%); color: white; font-size: 12px; width: 32px; min-width: 32px; }
.row-header { width: 32px; min-width: 32px; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); color: #92400e; }
.col-header { height: 32px; background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); color: #1e40af; }
.seat-table td { min-width: 75px; height: 65px; padding: 0; font-size: 10px; position: relative; background-clip: padding-box; }
.occupied { border-width: 3px !important; }
.empty { background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%); border: 1px dashed #9ca3af !important; }
.empty-cell { height: 100%; min-height: 61px; display: flex; align-items: center; justify-content: center; padding: 4px; }
.empty-text { color: #9ca3af; font-size: 10px; font-weight: 600; }
.student-card-print { padding: 4px; text-align: center; height: 100%; min-height: 61px; display: flex; flex-direction: column; justify-content: center; gap: 2px; }
.student-name-print { font-size: 14px; font-weight: 900; color: #1f2937; line-height: 1.2; }
.class-info-print { font-size: 12px; font-weight: 800; color: #000000;padding: 2px 4px; border-radius: 4px; display: inline-block; line-height: 1.2; }
.group-badge-print { font-weight: 900; color: #1e40af; }
.serial-info-print { font-size: 11px; font-weight: 700; color: #1f2937; line-height: 1.2; }
.institute-print { font-size: 12px; color: #00030a; line-height: 1.2; margin-top: 2px; font-weight: 600; }
.page-footer { text-align: center; color: #4b5563; font-size: 12px; font-weight: 600; }

@media screen {
  .print-container {
    min-height: 100vh;
    padding: 0;
  }

  .room-page {
    width: 100%;
    max-width: 100%;
    min-height: 100vh;
    margin: 0;
    border-radius: 0;
  }
}
</style>
