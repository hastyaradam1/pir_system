<script setup>
import { ref, computed, watch } from "vue";
import { usePage, Link, useForm } from "@inertiajs/vue3";
import { toast } from "vue3-toastify";
import "vue3-toastify/dist/index.css";
import Layout from "@/layouts/AppLayout.vue";

const props = defineProps({
  subjects: Array,
  students: Array,
  classGroups: Array,
  date: { type: String, default: new Date().toISOString().slice(0, 10) }
});


const page = usePage();
watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.errors) toast.error(flash.errors);
    if (flash?.warning) toast.warning(flash.warning);
  },
  { deep: true, immediate: true }
);

const form = useForm({
  date: props.date,
  title: '',
  lesson_numbers: [],
  groups: [],
  subjects: props.subjects.map(s => s.id),
  attendance: props.students.reduce((acc, s) => {
    acc[s.id] = "present";
    return acc;
  }, {}),
});


// Formatted date
const formattedDate = ref("");
function updateFormattedDate() {
  const date = new Date(form.date);
  if (!isNaN(date.getTime())) {
    const day = ("0" + date.getDate()).slice(-2);
    const month = ("0" + (date.getMonth() + 1)).slice(-2);
    const year = date.getFullYear();
    formattedDate.value = ` ${day}- مانگی ${month}- ساڵی ${year}`;
  } else {
    formattedDate.value = "بەروار نادروستە";
  }
}
watch(() => form.date, updateFormattedDate, { immediate: true });

// Lesson validation
const lessonError = ref(false);
watch(
  () => form.lesson_numbers,
  (val) => {
    if (val.length > 2 || (val.length === 2 && val[1] !== val[0] + 1)) {
      lessonError.value = true;
    } else {
      lessonError.value = false;
    }
  }
);

function toggleAttendance(studentId) {
  if (form.attendance[studentId] === "absent") {
    form.attendance[studentId] = "present"
  } else {
    form.attendance[studentId] = "absent"
  }
}


// Class Groups list available
const availableClassGroups = computed(() => {
  if (props.classGroups && props.classGroups.length > 0) {
    return props.classGroups;
  }
  // Fallback
  const list = [];
  const seen = new Set();
  props.students.forEach((s) => {
    if (s.group && s.class_id) {
      const key = `${s.class_id}_${s.group}`;
      if (!seen.has(key)) {
        seen.add(key);
        list.push({
          key,
          class_id: s.class_id,
          class_name: s.department_name || '',
          group: s.group,
          label: `${s.group} ${s.department_name || ''}`,
        });
      }
    }
  });
  return list;
});

// Selected group keys (e.g. ["1_A", "2_A"])
// If every class has only 1 group, auto-select all
const shouldAutoSelectAll = computed(() => {
  const groupsByClass = {};
  availableClassGroups.value.forEach((cg) => {
    if (!groupsByClass[cg.class_id]) {
      groupsByClass[cg.class_id] = 0;
    }
    groupsByClass[cg.class_id]++;
  });
  const counts = Object.values(groupsByClass);
  return counts.length > 0 && counts.every((count) => count === 1);
});

const selectedClassGroupKeys = ref(
  shouldAutoSelectAll.value
    ? availableClassGroups.value.map((cg) => cg.key)
    : []
);

// Watch for initial auto-selection or prop changes
watch(
  availableClassGroups,
  (groups) => {
    if (shouldAutoSelectAll.value && selectedClassGroupKeys.value.length === 0) {
      selectedClassGroupKeys.value = groups.map((cg) => cg.key);
      syncFormGroups();
    }
  },
  { immediate: true }
);

function toggleClassGroup(cg) {
  const idx = selectedClassGroupKeys.value.indexOf(cg.key);
  if (idx > -1) {
    selectedClassGroupKeys.value.splice(idx, 1);
  } else {
    selectedClassGroupKeys.value.push(cg.key);
  }
  syncFormGroups();
}

function selectAllClassGroups() {
  if (selectedClassGroupKeys.value.length === availableClassGroups.value.length) {
    selectedClassGroupKeys.value = [];
  } else {
    selectedClassGroupKeys.value = availableClassGroups.value.map((cg) => cg.key);
  }
  syncFormGroups();
}

function syncFormGroups() {
  const selectedObjects = availableClassGroups.value.filter((cg) =>
    selectedClassGroupKeys.value.includes(cg.key)
  );
  form.groups = [...new Set(selectedObjects.map((cg) => cg.group))].sort();
}

// Filtered students ordered strictly by class_id -> group -> sort_name/name
const nameSortOrder = ref('asc'); // null | 'asc' | 'desc'

const toggleNameSort = () => {
  if (nameSortOrder.value === null) {
    nameSortOrder.value = 'asc';
  } else if (nameSortOrder.value === 'asc') {
    nameSortOrder.value = 'desc';
  } else {
    nameSortOrder.value = null;
  }
};

const filteredStudents = computed(() => {
  if (!selectedClassGroupKeys.value.length || !form.lesson_numbers.length) return [];

  const list = props.students.filter((s) => {
    const key = `${s.class_id}_${s.group}`;
    return selectedClassGroupKeys.value.includes(key);
  });

  if (!nameSortOrder.value) return list;

  const direction = nameSortOrder.value === 'asc' ? 1 : -1;
  return list.slice().sort((a, b) => {
    if (a.class_id !== b.class_id) {
      return Number(a.class_id) - Number(b.class_id);
    }
    if (a.group !== b.group) {
      return String(a.group || '').localeCompare(String(b.group || ''));
    }
    return String(a.name || '').localeCompare(String(b.name || ''), ['ckb', 'ar', 'en'], {
      sensitivity: 'base',
    }) * direction;
  });
});

// Messages
const showFilterMessage = computed(
  () => !selectedClassGroupKeys.value.length || !form.lesson_numbers.length
);
const showNoRecordMessage = computed(
  () => selectedClassGroupKeys.value.length &&
        form.lesson_numbers.length &&
        !filteredStudents.value.length
);

// Modal
const showModal = ref(false);
function submitForm() {
  if (!form.lesson_numbers.length || !selectedClassGroupKeys.value.length) {
    toast.error("تکایە وانە و گرووپی قۆناغ دیاری بکە بۆ بینینی خوێندکاران!");
    return;
  }
  showModal.value = true; 
}
function confirmSubmit() {
  syncFormGroups();
  form.post(route("teacher.joint.attendance.store"), {
    onSuccess: () => {
      showModal.value = false;
      form.lesson_numbers = [];
      form.groups = [];
      selectedClassGroupKeys.value = [];
      form.title = '';
    },
    onError: (errors) => {
      toast.error("هەڵە لە تۆمارکردنەوە: " + JSON.stringify(errors));
    }
  });
}


// Add below your existing code in <script setup>
const allAbsent = computed({
  get() {
    // true only if every filtered student is currently "absent"
    if (!filteredStudents.value.length) return false;
    return filteredStudents.value.every(s => form.attendance[s.id] === "absent");
  },
  set(val) {
    // if val is true => set all to "absent", else set all to "present"
    const target = val ? "absent" : "present";
    filteredStudents.value.forEach(s => {
      form.attendance[s.id] = target;
    });
  }
});

// Count absent and present students
const absentCount = computed(() => {
  if (!filteredStudents.value.length) return 0;
  return filteredStudents.value.filter(s => form.attendance[s.id] === 'absent').length;
});

const presentCount = computed(() => {
  if (!filteredStudents.value.length) return 0;
  return filteredStudents.value.filter(s => form.attendance[s.id] === 'present').length;
});

const totalCount = computed(() => {
  return filteredStudents.value.length;
});

const pageTitle = computed(() => {
  if (!props.subjects || !props.subjects.length) return '';
  const subjectName = props.subjects[0].name;
  
  const departments = props.subjects.map(s => {
    const student = props.students.find(st => st.subject_id === s.id);
    return student ? student.department_name : '';
  }).filter(Boolean);
  
  return departments.length 
    ? `${subjectName} - ${departments.join(' و ')}` 
    : subjectName;
});

</script>

<template>
  <Layout>
    <div class="w-full block md:p-4 md:mt-3" dir="rtl">
      <!-- Header -->
      <div class="flex items-center justify-between mb-5">
        <h3 class="text-gray-800 text-md md:text-xl font-bold text-right flex-1">
          📝 وەرگرتنی ئامادەبوونی هاوبەش بۆ : {{ pageTitle }}
        </h3>
        <Link :href="route('home')"
          class="bg-gray-800 text-white text-xs md:text-base uppercase py-2 px-4 flex items-center rounded">
        ↩️
        </Link>
      </div>

      <form @submit.prevent="submitForm" class="bg-white shadow-lg rounded-lg px-2 md:p-8">
        <!-- Subject Title / Lesson Title (Optional & Sleek Small Width) -->
        <div class="mb-5 pb-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center gap-3">
          <label class="flex items-center gap-1.5 font-semibold text-gray-700 text-sm whitespace-nowrap">
            <span>📖 ناونیشانی وانە:</span>
            <span class="text-xs font-normal text-gray-400 bg-gray-100 px-2 py-0.5 rounded-full border border-gray-200">ئارەزوومەندانە</span>
          </label>
          <div class="relative w-full sm:w-80 md:w-96">
            <input
              type="text"
              v-model="form.title"
              placeholder="بۆ نموونە: وانەی یەکەم / پێشەکی..."
              class="w-full text-sm bg-gray-50 border border-gray-300 rounded-lg px-3.5 py-2 text-gray-800 placeholder-gray-400 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition shadow-sm outline-none"
            />
            <button
              v-if="form.title"
              type="button"
              @click="form.title = ''"
              class="absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 text-xs px-1"
              title="سڕینەوەی دەق"
            >
              ✕
            </button>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-md md:text-lg">

          <!-- Date Picker -->
          <div class="flex flex-col md:flex-col gap-2">
            <label class="font-semibold text-gray-700">📅 هەڵبژاردنی بەروار:</label>
            <div class="flex flex-col md:flex-row md:items-center md:gap-4">
              <!-- Date Input -->
              <input type="date" v-model="form.date"
                class="border-2 border-gray-300 p-2 rounded-md flex justify-center w-full md:w-1/3 focus:ring focus:ring-blue-300">

              <!-- Formatted Date -->
              <span class="text-gray-800 mt-2 md:mt-0 md:ml-2">
                بەروار: <span class="font-bold">{{ formattedDate }}</span>
              </span>
            </div>

          </div>

          <!-- Lessons -->
          <div class="flex flex-col gap-2">
            <p class="font-semibold text-gray-700">📚وانەکان هەڵبژێرە بەڕیزبەندی :</p>
            <div class="flex flex-wrap gap-4">
              <label v-for="n in 6" :key="n" class="inline-flex items-center space-x-2">
                <input type="checkbox" :value="n" v-model="form.lesson_numbers"
                  class="w-6 h-6 rounded border-gray-300 focus:ring-blue-500">
                <span class="font-medium text-gray-900">وانەی {{ n }}</span>
              </label>
            </div>
            <p v-if="lessonError" class="text-red-500 text-sm md:text-base font-semibold mt-1">
              تەنها دەتوانیت وانەکانی یەک لە دوای یەک و بەڕیزبەندی هەڵبژێریت، زۆرترینیان دوو وانە.
            </p>
          </div>

          <!-- Groups with Class & Stage Names -->
          <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between">
              <p class="font-semibold text-gray-700">👥 گروپی خوێندکاران بەپێی قۆناغ هەڵبژێرە:</p>
            </div>

            <div class="flex flex-wrap gap-2.5 items-center">
              <button
                type="button"
                v-for="cg in availableClassGroups"
                :key="cg.key"
                @click="toggleClassGroup(cg)"
                :class="[
                  selectedClassGroupKeys.includes(cg.key)
                    ? 'bg-blue-600 text-white border-blue-600 shadow-xs'
                    : 'bg-gray-50 text-gray-700 border-gray-300 hover:bg-gray-100'
                ]"
                class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs md:text-sm font-bold transition cursor-pointer"
              >
                <span class="w-2 h-2 rounded-full" :class="selectedClassGroupKeys.includes(cg.key) ? 'bg-white' : 'bg-blue-400'"></span>
                <span>{{ cg.label }}</span>
              </button>
            </div>
          </div>


        </div>
        <div v-if="!showFilterMessage"
          class="mt-4 hidden w-full items-center justify-between rounded-xl bg-blue-200 p-2 px-8 text-2xl shadow md:flex">
          <div class="flex-1">
            <div class="flex gap-4 text-lg">
              <span class="font-semibold text-green-700">✅ ئامادەبووەکان {{ presentCount }}</span>
              <span class="font-semibold text-red-700">🚫 نەهاتووەکان {{ absentCount }}</span>
            </div>
          </div>

          <div class="flex-1 flex items-center justify-center gap-3">
            <p class="font-semibold">ناوی خوێندکاران ({{ totalCount }})</p>
            <button
              type="button"
              @click="toggleNameSort"
              class="border rounded-lg px-3 py-1 text-sm font-semibold transition flex items-center gap-1"
              :class="
                nameSortOrder
                  ? 'bg-blue-600 text-white border-blue-600 hover:bg-blue-700'
                  : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-100'
              "
              title="ڕیزکردنی ناوی خوێندکاران"
            >
              <span v-if="nameSortOrder === 'asc'">🔤 A - Z ↑</span>
              <span v-else-if="nameSortOrder === 'desc'">🔤 Z - A ↓</span>
              <span v-else>🔤 A - Z</span>
            </button>
          </div>

          <div class="flex flex-1 justify-end">
            <label class="flex items-center gap-3 text-lg">
              <input type="checkbox" v-model="allAbsent"
                class="h-7 w-7 rounded border-gray-300 focus:ring focus:ring-blue-300" />
              <span class="text-gray-800">هەموویان «نەهاتوون»</span>
            </label>
          </div>
        </div>



        <!-- Desktop & Tablet Student List -->
        <div class="mt-4 hidden md:grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-6 justify-items-center">

          <!-- No Filter Message -->
          <div v-if="showFilterMessage" class="col-span-full text-center py-4 text-red-500 font-semibold text-lg">
            تکایە وانە و گروپ دیاری بکە بۆ بینینی خوێندکاران!
          </div>

          <!-- No Record Message -->
          <div v-else-if="showNoRecordMessage" class="col-span-full text-center py-4 text-gray-500 font-medium text-lg">
            هیچ تۆمارێک نەدۆزرایەوە.
          </div>

          <!-- Students Cards -->
          <div v-else v-for="student in filteredStudents" :key="student.id"
            class="bg-white shadow-lg rounded-md p-4 border border-gray-200 hover:shadow-lg hover:shadow-blue-400 transition duration-200 w-full max-w-xs flex flex-col cursor-pointer"
            @click="toggleAttendance(student.id)">

            <!-- Student Name -->
            <div class="font-bold text-gray-900 text-lg mb-2 text-center truncate">
              🧑‍🎓 {{ student.name }} <br><span class="text-sm font-normal text-blue-600">{{ student.department_name }}</span>
            </div>

            <!-- Attendance Status -->
            <div class="flex items-center justify-center gap-3 text-lg mb-2">
              <input type="checkbox" v-model="form.attendance[student.id]" true-value="absent" false-value="present"
                class="w-6 h-6 mx-1 rounded border-gray-300 focus:ring focus:ring-blue-300" />

              <!-- Status Label -->
              <span :class="form.attendance[student.id] === 'absent'
                                ? 'text-red-500 font-bold'
                                : 'text-green-600 font-bold'">
                {{ form.attendance[student.id] === 'absent' ? 'نەهاتوو 🚫' : 'ئامادەبوو ✅' }}
              </span>
            </div>
            <!-- Group -->
            <div class="text-gray-800 font-medium mb-2 text-center">
              👥 گروپ: {{ student.group }}
            </div>
          </div>
        </div>


        <!-- Mobile Table (already exists) -->
        <div class="mt-6 overflow-x-auto md:hidden">
          <hr>
          <div v-if="!showFilterMessage" class="flex items-center justify-between flex-wrap gap-2 my-2 px-2">
            <div class="flex space-x-3 text-lg font-semibold">
              <span class="flex items-center text-green-600" title="ئامادەبوون">
                ✅ {{ presentCount }}
              </span>
              <span class="flex items-center text-red-500" title="نەهاتوون">
                🚫 {{ absentCount }}
              </span>

            </div>
            <button
              type="button"
              @click="toggleNameSort"
              class="border rounded-lg px-2.5 py-1 text-xs font-semibold transition flex items-center gap-1"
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
            <label class="flex items-center gap-3 text-lg">
              <input type="checkbox" v-model="allAbsent"
                class="w-6 h-6 rounded border-gray-300 focus:ring focus:ring-blue-300" />
              <span class="text-gray-800">
                هەموویان «{{ totalCount }}»
              </span>
            </label>
          </div>
          <table class="w-full border-collapse border border-gray-200 shadow-md">
            <thead>
              <tr class="bg-blue-600 text-white">
                <th class="py-3 px-3 text-right">🧑‍🎓خوێندکار</th>
                <th class="py-3 px-6 text-right">بارودۆخ</th>
                <th class="py-3 px-2 text-right">گروپ</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="showFilterMessage" class="bg-white">
                <td colspan="3" class="text-center py-4 text-red-500">
                  تکایە وانە و گروپ دیاری بکە بۆ بینینی خوێندکاران!
                </td>
              </tr>
              <tr v-else-if="showNoRecordMessage" class="bg-white">
                <td colspan="3" class="text-center py-4 text-gray-500">
                  هیچ تۆمارێک نەدۆزرایەوە.
                </td>
              </tr>
              <tr v-else v-for="student in filteredStudents" :key="student.id" class="border-t-2 border-black">
                <td class="py-2 px-1 font-medium">{{ student.name }} <br><span class="text-xs text-blue-600">{{ student.department_name }}</span></td>
                <td class="py-2 px-6">
                  <label class="flex space-x-1">
                    <input type="checkbox" :checked="form.attendance[student.id] === 'absent'"
                      @change="toggleAttendance(student.id)"
                      class="w-6 h-6 mx-1 rounded border-gray-300 focus:ring focus:ring-blue-300">
                    <span class="text-gray-900 font-semibold">
                      {{ form.attendance[student.id] === 'absent' ? 'نەهاتوو 🚫' : 'ئامادەبوو' }}
                    </span>
                  </label>
                </td>
                <td class="py-2 px-1 text-center text-gray-800">{{ student.group }}</td>
              </tr>
            </tbody>
          </table>
        </div>


        <!-- Submit Button -->
        <div v-if="!lessonError" class="mt-4 pb-2 md:my-6 flex justify-center text-md md:text-xl ">
          <button  type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold">
            💾 تۆمارکردنی نەهاتووەکان
          </button>
        </div>
      </form>
      <!-- Confirmation Modal -->
      <div v-if="showModal" class="fixed inset-0 flex items-center justify-center px-4 bg-opacity-40">
        <div class="bg-blue-100 p-6 md:p-8 rounded-lg max-w-md w-full shadow-xl text-center">
          <h3 class="text-lg md:text-xl font-semibold mb-4">ئایە دڵنیایت لە تۆمارکردنی نەهاتووەکان؟</h3>
          <div class="flex justify-center gap-4">
            <button @click="showModal = false" class="bg-gray-800 text-white px-4 py-2 rounded hover:bg-gray-900">
              ❌ ڕەتکردنەوە
            </button>
            <button @click="confirmSubmit" class="bg-green-700 text-white  px-4 py-2 rounded hover:bg-green-800">
              ✅ تۆمارکردن
            </button>
          </div>
        </div>
      </div>

    </div>
  </Layout>
</template>
