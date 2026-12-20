<script setup>
import { ref, computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'

const props = defineProps({
  subject: Object,
  classData: Object,
  students: Array,
  totalAttendanceDates: Number,
  selectedGroup: String,
  selectedSeason: String,
})

const group = ref(props.selectedGroup || 'A')
const season = ref(props.selectedSeason || 's1')
const nameSortOrder = ref('asc') // null | 'asc' | 'desc'

const toggleNameSort = () => {
  if (nameSortOrder.value === null) {
    nameSortOrder.value = 'asc'
  } else if (nameSortOrder.value === 'asc') {
    nameSortOrder.value = 'desc'
  } else {
    nameSortOrder.value = null
  }
}

const filteredStudents = computed(() => {
  let list = props.students.filter(student => student.group === group.value)
  if (nameSortOrder.value) {
    const direction = nameSortOrder.value === 'asc' ? 1 : -1
    list = [...list].sort((a, b) =>
      String(a.name || '').localeCompare(String(b.name || ''), ['ckb', 'ar', 'en'], {
        sensitivity: 'base',
      }) * direction
    )
  }
  return list
})

const scoreInput = ref(10)
const showScoreColumn = ref(false)

const calculateScore = (student) => {
  if (props.totalAttendanceDates === 0) return 0;
  const notAbsent = student.present_count;
  return Math.ceil((notAbsent / props.totalAttendanceDates) * scoreInput.value);
}

// Modal state
const showPermissionModal = ref(false)
const selectedStudent = ref(null)

function openPermissionModal(student) {
  if (student.permission_count > 0) {
    selectedStudent.value = student
    showPermissionModal.value = true
  }
}

function closePermissionModal() {
  showPermissionModal.value = false
  selectedStudent.value = null
}
</script>

<template>
  <Layout>
    <div class="max-w-full mx-auto px-2 mt-2 md:px-4 md:mt-8" dir="rtl">
      <!-- Back Button -->
      <div class="text-left mb-3 text-xs md:text-base" dir="ltr">
        <Link
          :href="route('subject.index')"
          class="bg-gray-800 text-white px-3 py-1 md:px-4 md:py-2 rounded-lg shadow hover:bg-blue-700 transition"
        >
          ↩️
        </Link>
      </div>

      <h1 class="text-sm sm:text-md md:text-2xl font-bold text-gray-800 text-center my-3 md:my-5">
        ڕاپۆرتی ئامادەبوونی خوێندکاران
      </h1>

      <!-- Subject & Class Info Card -->
      <div class="bg-white shadow-md rounded-lg p-3 mb-4 md:mb-5">
        <div class="flex flex-col sm:flex-row sm:flex-wrap sm:space-x-4 space-y-2 sm:space-y-0">
          <div class="w-full sm:w-1/2 md:w-1/4 text-xs md:text-sm lg:text-base">
            <h2 class="font-semibold text-gray-700">
              📚بابەت:
              <span class="text-blue-600">{{ props.subject.name }}</span>
            </h2>
          </div>

          <div class="w-full sm:w-1/2 md:w-1/6 text-xs md:text-sm lg:text-base">
            <span class="text-gray-700">
              🆔 کۆد:
              <strong>{{ props.subject.subject_code }}</strong>
            </span>
          </div>

          <div class="w-full sm:w-1/2 md:w-1/5 text-xs md:text-sm lg:text-base">
            <p class="text-gray-700">
              🏫قۆناغ:
              <strong class="text-green-600">{{ props.classData.class_name }}</strong>
            </p>
          </div>

          <div class="w-full sm:w-1/2 md:w-1/4 text-xs md:text-sm lg:text-base">
            <p class="text-gray-700">
              👨‍🏫مامۆستا:
              <strong class="text-purple-600">
                {{ props.subject.teacher?.user?.name }}
              </strong>
            </p>
          </div>
        </div>

        <div
          class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 md:gap-6 mt-4"
        >
          <div class="flex-grow">
            <p class="text-xs md:text-sm lg:text-base text-gray-700">
              📅 ژمارەی وەگرنتی ئامادەبوونی خوێندکاران:
              <strong class="text-blue-600 text-sm md:text-lg">
                {{ props.totalAttendanceDates }}
              </strong>
            </p>
          </div>

          <div class="flex items-center gap-2 text-xs md:text-sm">
            <label for="group" class="font-bold">گروپ ‌هەڵبژێرە :</label>
            <select
              v-model="group"
              @change="$inertia.get(
                route('subject.show', subject.id),
                { group: group, season: season },
                { preserveState: true }
              )"
              class="border rounded px-2 py-1 text-xs md:text-sm w-24 md:w-auto"
            >
              <option value="A">A</option>
              <option value="B">B</option>
              <option value="C">C</option>
              <option value="D">D</option>
            </select>
          </div>

          <div class="flex items-center gap-2 text-xs md:text-sm">
            <label for="season" class="font-bold">وەرزی خوێندن:</label>
            <select
              v-model="season"
              @change="$inertia.get(
                route('subject.show', subject.id),
                { group: group, season: season },
                { preserveState: true }
              )"
              class="border rounded px-2 py-1 text-xs md:text-sm w-28 md:w-auto"
            >
              <option value="s1">وەرزی یەکەم</option>
              <option value="s2">وەرزی دووەم</option>
            </select>
          </div>

          <button
            type="button"
            @click="toggleNameSort"
            class="border rounded px-3 py-1 text-xs md:text-sm font-semibold transition flex items-center gap-1 self-start md:self-auto"
            :class="
              nameSortOrder
                ? 'bg-blue-600 text-white border-blue-600 hover:bg-blue-700'
                : 'bg-gray-100 text-gray-700 border-gray-300 hover:bg-gray-200'
            "
            title="ڕیزکردنی ناوی خوێندکاران"
          >
            <span v-if="nameSortOrder === 'asc'">🔤 A - Z ↑</span>
            <span v-else-if="nameSortOrder === 'desc'">🔤 Z - A ↓</span>
            <span v-else>🔤 A - Z</span>
          </button>
        </div>
      </div>

      <!-- Print and Score controls -->
      <div class="flex flex-col sm:flex-row justify-between items-center gap-3 mt-3 px-1">
        <div class="flex items-center gap-2 bg-white p-2 rounded-lg shadow-md w-full sm:w-auto">
          <label class="font-bold text-orange-800 text-xs sm:text-sm">نمرەی ئامادەبوون:</label>
          <input v-model.number="scoreInput" type="number" min="0" max="100" step="1"
            class="border-2 border-gray-300 rounded-lg px-2 py-1 text-sm font-bold text-center focus:ring-2 focus:ring-gray-500 focus:outline-none w-16" />
          <button @click="showScoreColumn = !showScoreColumn"
            class="bg-blue-600 text-white px-3 py-1 sm:py-2 rounded-lg shadow hover:bg-blue-700 transition text-xs sm:text-sm">
            {{ showScoreColumn ? 'شاردنەوەی نمرە' : 'پیشاندانی نمرە' }}
          </button>
        </div>

        <div class="w-full sm:w-auto flex justify-end">
          <a :href="route('admin.subject.attendance.report', { subject: subject.id }) + '?group=' + group + '&season=' + season + '&score=' + scoreInput"
            target="_blank"
            class="bg-green-600 text-white px-3 py-2 rounded-lg shadow hover:bg-green-700 transition text-xs md:text-sm w-full sm:w-auto text-center">
             excel 🖨️
          </a>
        </div>
      </div>

      <!-- Attendance Table -->
      <div class="w-full bg-white shadow-md rounded-lg p-2 mt-3 md:mt-4 overflow-x-auto">
        <table class="min-w-full border-collapse text-[10px] sm:text-xs md:text-base">
          <thead class="bg-gray-700 text-[10px] sm:text-xs md:text-base text-white">
            <tr>
              <th class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-right">ناوی خوێندکار</th>
              <th class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-center text-red-400">
                ژمارەی نەهاتن
              </th>
              <th class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-center text-green-400">
                ژ.غیاب نەبوون
              </th>
              <th class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-center text-yellow-400">
                مۆڵەت
              </th>
              <th class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-center text-blue-200">
                ژ.ئامادەبوون لەپۆل
              </th>
              <th v-if="showScoreColumn" class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-center text-purple-400">
                نمرە
              </th>            </tr>
          </thead>
          <tbody class="text-gray-900 text-[10px] sm:text-xs md:text-base">
            <tr
              v-for="student in filteredStudents"
              :key="student.id"
              class="student-row border-t-2 border-black font-bold hover:bg-gray-200"
            >
              <td class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-right">
                {{ student.name }} ({{ student.group }})
              </td>
              <td
                class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-center text-xs md:text-lg text-red-500"
              >
                {{ student.absent_count }}
              </td>
              <td
                class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-center text-xs md:text-lg text-green-700"
              >
                {{ student.present_count }}
              </td>
              <td class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-center text-xs md:text-lg">
                <div class="flex items-center justify-center gap-1 sm:gap-2">
                  <span class="text-yellow-800 font-bold">
                    {{ student.permission_count }}
                  </span>
                  <button
                    v-if="student.permission_count > 0"
                    @click="openPermissionModal(student)"
                    class="bg-gray-500 hover:bg-gray-800 text-white px-2 sm:px-3 py-1 rounded-lg text-[10px] sm:text-xs md:text-sm transition-colors duration-200 flex items-center gap-1"
                  >
                    <span>بینین</span>
                  </button>
                  <span v-else class="text-gray-400 text-[10px] sm:text-xs"></span>
                </div>
              </td>
              <td
                class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-center text-xs md:text-lg text-blue-950"
              >
                {{ student.present_count - student.permission_count }}
              </td>
              <td v-if="showScoreColumn" class="px-2 sm:px-3 md:px-4 py-1 sm:py-2 text-center text-xs md:text-lg font-bold text-purple-700">
                {{ calculateScore(student) }}
              </td>
            </tr>

            <tr v-if="filteredStudents.length === 0">
              <td
                :colspan="showScoreColumn ? 7 : 6"
                class="text-center text-xs md:text-xl text-gray-500 py-2"
              >
                هیچ خوێندکاری بەردەست نیە
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Permission Details Modal -->
      <div
        v-if="showPermissionModal"
        class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50 p-2 sm:p-4"
        @click="closePermissionModal"
      >
        <div
          class="bg-blue-50 border-2 border-blue-500 rounded-lg shadow-2xl w-full max-w-4xl max-h-[80vh] overflow-y-auto mx-2 sm:mx-0"
          @click.stop
        >
          <!-- Modal Header -->
          <div
            class="bg-blue-600 text-white px-4 sm:px-6 py-3 sm:py-4 rounded-t-lg flex justify-between items-center"
          >
            <h2 class="text-xs sm:text-sm md:text-xl font-bold">
              مۆڵەتەکانی: {{ selectedStudent?.name }}
            </h2>
            <button
              @click="closePermissionModal"
              class="text-white hover:text-gray-200 text-xl sm:text-2xl font-bold"
            >
              ×
            </button>
          </div>

          <!-- Modal Body -->
          <div class="p-4 sm:p-6">
            <div
              v-if="selectedStudent?.permissions.length > 0"
              class="space-y-3 sm:space-y-4"
            >
              <div
                v-for="(permission, index) in selectedStudent.permissions"
                :key="permission.id"
                class="border-2 border-gray-300 rounded-lg p-3 sm:p-4 bg-white shadow hover:bg-blue-50 transition"
              >
                <div class="flex justify-between items-start mb-2">
                  <span
                    class="bg-blue-100 text-blue-800 px-2 sm:px-3 py-1 rounded-full text-[10px] sm:text-sm font-semibold"
                  >
                    مۆڵەتی {{ index + 1 }}
                  </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-2 mt-2 sm:mt-3">
                  <div>
                    <p class="text-gray-600 text-xs sm:text-sm">بابەت:</p>
                    <p class="font-semibold text-gray-800 text-xs sm:text-sm">
                      {{ props.subject.name }}
                    </p>
                  </div>

                  <div>
                    <p class="text-gray-600 text-xs sm:text-sm">بەرواری دەستپێکردن:</p>
                    <p class="font-semibold text-gray-800 text-xs sm:text-sm">
                      {{ permission.start_date || 'دیارینەکراوە' }}
                    </p>
                  </div>

                  <div>
                    <p class="text-gray-600 text-xs sm:text-sm">بەرواری کۆتایی:</p>
                    <p class="font-semibold text-gray-800 text-xs sm:text-sm">
                      {{ permission.end_date || 'دیارینەکراوە' }}
                    </p>
                  </div>

                  <div class="flex flex-row gap-1 sm:gap-2">
                    <p class="text-gray-600 text-xs sm:text-sm">وانەی:</p>
                    <p class="font-semibold text-gray-800 text-xs sm:text-sm">
                      {{ permission.lesson_numbers ?? 'دیارینەکراوە ' }}
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <div
              v-else
              class="text-center py-6 sm:py-8 text-gray-500 text-xs sm:text-sm"
            >
              هیچ مۆڵەتێک نەدۆزرایەوە
            </div>
          </div>

          <!-- Modal Footer -->
          <div class="px-4 sm:px-6 py-3 sm:py-4 rounded-b-lg flex justify-end">
            <button
              @click="closePermissionModal"
              class="bg-gray-600 text-white px-4 sm:px-6 py-1 sm:py-2 rounded-lg hover:bg-gray-700 transition text-xs sm:text-sm"
            >
              داخستن
            </button>
          </div>
        </div>
      </div>
    </div>
  </Layout>
</template>
