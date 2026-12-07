<script setup>
import { ref, watch } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import Layout from "@/layouts/AppLayout.vue";
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage();

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.errors) toast.error(flash.errors);
    },
    { deep: true, immediate: true } 
);

const props = defineProps({
    attendances: Object,
    students: Array,
    teachers: Array,
    classes: Array,
    subjects: Array,
    groups: Array,
    filters: Object,
    pagination: String,
    education_years: Array,
    season: String,
});
const defaultEducationYear = props.education_years.length
  ? props.education_years[props.education_years.length - 3]
  : ''
// reactive filters
const filters = ref({
    class: props.filters.class || "",
    subject: props.filters.subject || "",
    group: props.filters.group || "",
    date: props.filters.date || "",
    month: props.filters.month || "",
    year: props.filters.year || "",
    education_year: props.filters.education_year || defaultEducationYear,
    student: props.filters.student || "",
    teacher: props.filters.teacher || "",
    season: props.filters.season || props.season ,
});

// submit filter
const submitFilters = () => {
    router.get(route("admin.attendance.index"), filters.value, { preserveState: true });
};

// reset filter
const resetFilters = () => {
    router.get(route("admin.attendance.index"));
};

// delete modal state
const deleteId = ref(null);
const openDeleteModal = (id) => { deleteId.value = id; };
const closeDeleteModal = () => { deleteId.value = null; };

const confirmDelete = () => {
    if (!deleteId.value) return;

    router.delete(route("admin.attendance.destroy", deleteId.value), {
        onSuccess: () => {
            deleteId.value = null;
        },
        onError: () => {
            toast.error("سڕینەوەکە نەسەرکەوتوو بوو، دووبارە هەوڵ بدە")
        }
    });
};
function groupDisplay(group) {
  if (!group) return 'نەدراوە';
  
  try {
    const parsed = JSON.parse(group);
    if (Array.isArray(parsed)) return parsed.join(' , ');
  } catch (e) {
    return group; 
  }
  
  return 'نەدراوە';
}
</script>

<template>
  <Layout>
    <div class="w-full block mt-1">
      <!-- Title -->
      <div class="flex flex-col md:flex-row items-center justify-between m-2 md:m-4 p-2 bg-white rounded-lg shadow">
        <h1 class="text-gray-700 uppercase text-lg md:text-2xl font-bold flex-1 text-center">
          ڕاپۆرتی نەهاتووەکان
        </h1>
      </div>

      <!-- Filters -->
      <div class="mb-6 bg-white p-4 shadow-lg rounded-lg">
        <form @submit.prevent="submitFilters" class="flex flex-wrap gap-2 items-center justify-center md:justify-start">

        <select v-model="filters.education_year" @change="submitFilters"
        class="border rounded px-2 py-1 w-full sm:w-36 text-sm sm:text-base">
          <option v-for="year in props.education_years" :key="year" :value="year">
            {{ year }}
          </option>
        </select>
        <select v-model="filters.season" class="px-4 py-2 border rounded w-full md:w-48">
                        <option value="s1">وەرزی یەکەم</option>
                        <option value="s2">وەرزی دووەم</option>
         </select> 
          <!-- Class -->
          <select v-model="filters.class" class="px-2 py-1 md:py-2 border-2 rounded text-sm max-w-[160px]">
            <option value="">قۆناغ</option>
            <option v-for="cls in props.classes" :key="cls.id" :value="cls.id" :hidden="cls.id === 10">{{ cls.class_name }}</option>
          </select>

          <!-- Subject -->
          <select v-model="filters.subject" class="px-2 py-1 md:py-2 border-2 rounded text-sm max-w-[200px]">
            <option value="">بابەت</option>
            <option v-for="sub in props.subjects" :key="sub.id" :value="sub.id">
              {{ sub.name }} - {{ sub.grades.map(g => g.class_name).join(', ') }}
            </option>
          </select>

          <!-- Group -->
          <select v-model="filters.group" class="px-2 py-1 md:py-2 border-2 rounded text-sm max-w-[120px]">
            <option value="">گروپ</option>
            <option v-for="g in (props.groups || ['A', 'B', 'C', 'D'])" :key="g" :value="g">
              گروپی {{ g }}
            </option>
          </select>

          <!-- Date -->
          <input type="date" v-model="filters.date" class="px-2 py-1 md:py-2 border-2 rounded text-sm max-w-[150px]" />

          <!-- Month -->
          <select v-model="filters.month" class="px-2 py-1 md:py-2 border-2 rounded text-sm max-w-[110px]">
            <option value="">مانگ</option>
            <option v-for="month in 12" :key="month" :value="month">
              {{ month }} - {{ new Date(0, month - 1).toLocaleString('en', { month: 'long' }) }}
            </option>
          </select>

          <!-- Year -->
          <select v-model="filters.year" class="px-2 py-1 md:py-2 border-2 rounded text-sm max-w-[110px]">
            <option value="">ساڵ</option>
            <option
              v-for="i in Array.from({ length: new Date().getFullYear() - 1999 }, (_, k) => new Date().getFullYear() - k)"
              :key="i"
              :value="i"
            >
              {{ i }}
            </option>
          </select>

          <!-- Student -->
          <input type="text" v-model="filters.student" placeholder="ناوی قوتابی"
            class="px-2 py-1 md:py-2 border-2 rounded text-sm max-w-[170px]" />

          <!-- Teacher -->
          <input type="text" v-model="filters.teacher" placeholder="ناوی مامۆستا"
            class="px-2 py-1 md:py-2 border-2 rounded text-sm max-w-[170px]" />

          <!-- Buttons -->
          <div class="flex flex-wrap gap-2 mt-2 md:mt-0">
            <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded shadow hover:bg-green-700 transition text-sm">
              فلتەرکردن
            </button>
            <button type="button" @click="resetFilters" class="bg-gray-500 text-white px-4 py-2 rounded shadow hover:bg-gray-600 transition text-sm">
              ڕێکخستنەوە
            </button>
            <a :href="route('admin.attendance.print', filters)" target="_blank"
              class="bg-blue-600 text-white px-4 py-2 rounded shadow hover:bg-blue-800 transition text-sm">
              🖨️ چاپکردن
            </a>
          </div>
        </form>
      </div>

      <!-- Desktop Table -->
      <div class="hidden md:block overflow-x-auto mx-1 bg-white shadow rounded-lg" dir="rtl">
        <table class="w-full border-collapse border border-gray-300 text-right">
          <thead>
            <tr class="bg-gray-600 text-white">
              <th class="py-2 px-2 text-md">#</th>
              <th class="py-2 px-2 text-md">قوتابی</th>
              <th class="py-2 px-2 text-md">مامۆستا</th>
              <th class="py-2 px-2 text-md">پۆل</th>
              <th class="py-2 px-2 text-md">بابەت</th>
              <th class="py-2 px-2 text-md">گروپ</th>
              <th class="py-2 px-2 text-md">بەروار</th>
              <th class="py-2 px-2 text-md">وەرزی</th>
              <th class="py-2 px-2 text-md">دۆخ</th>
              <th class="py-2 px-2 text-md">وانە</th>
              <th class="py-2 px-2 text-md text-center">کردارەکان</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(attendance, key) in props.attendances.data" :key="attendance.id" class="border border-gray-300 text-gray-700">
              <td class="py-2 px-2 text-sm">{{ key + 1 }}</td>
              <td class="py-2 px-2 text-sm">{{ attendance.student?.name ?? 'N/A' }}</td>
              <td class="py-2 px-2 text-sm">{{ attendance.teacher?.user?.name ?? 'N/A' }}</td>
              <td class="py-2 px-2 text-sm">{{ attendance.class?.class_name ?? 'N/A' }}</td>
              <td class="py-2 px-2 text-sm">{{ attendance.subject?.name ?? 'N/A' }}</td>
              <td class="py-2 px-2 text-sm">{{ groupDisplay(attendance.group) }}</td>
              <td class="py-2 px-2 text-sm">{{ attendance.date ?? 'N/A' }}</td>
              <td class="py-2 px-2 text-sm">{{ attendance.season}}</td>
              <td class="py-2 px-2 text-sm">{{ attendance.status ? 'نەهاتوو' : 'N/A' }}</td>
              <td class="py-2 px-2 text-sm">
                <template v-if="attendance.lesson_duration && attendance.lesson_numbers">
                  {{ JSON.parse(attendance.lesson_numbers).join(', ') }} | {{ attendance.lesson_duration }} خولەک
                </template>
                <template v-else-if="attendance.lesson_duration">{{ attendance.lesson_duration }} خولەک</template>
                <template v-else-if="attendance.lesson_numbers">{{ JSON.parse(attendance.lesson_numbers).join(', ') }}</template>
                <template v-else>N/A</template>
              </td>
              <td class="py-2 px-2 flex flex-col sm:flex-row gap-1">
                <a :href="route('admin.attendance.edit', attendance.id)"
                  class="bg-green-500 text-white px-2 py-1 rounded shadow hover:bg-green-600 transition text-xs text-center">گۆڕین</a>
                <button @click="openDeleteModal(attendance.id)"
                  class="bg-red-600 text-white px-2 py-1 rounded shadow hover:bg-red-700 transition text-xs">سڕینەوە</button>
              </td>
            </tr>
            <tr v-if="!props.attendances.data.length">
              <td colspan="10" class="text-center py-4 px-2 text-gray-500 text-sm">
                هیچ تۆمارێکی ئامادەبوون نەدۆزرایەوە.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards -->
      <div class="md:hidden flex flex-col gap-4 mt-2">
        <div v-for="attendance in props.attendances.data" :key="attendance.id" class="bg-white shadow-lg rounded-xl p-4 border border-gray-200">
          <div class="flex justify-between items-center mb-2">
            <h3 class="font-semibold text-gray-800 text-base">{{ attendance.student?.name ?? 'N/A' }}</h3>
            <span class="text-gray-500 text-sm">{{ attendance.class?.class_name ?? 'N/A' }}</span>
          </div>

          <p class="text-gray-600 text-sm mb-1">مامۆستا: {{ attendance.teacher?.user?.name ?? 'N/A' }}</p>
          <p class="text-gray-600 text-sm mb-1">بابەت: {{ attendance.subject?.name ?? 'N/A' }}</p>
          <p class="text-gray-600 text-sm mb-1">گروپ: {{ groupDisplay(attendance.group) }}</p>
          <p class="text-gray-600 text-sm mb-1">بەروار: {{ attendance.date ?? 'N/A' }}</p>
          <p class="text-gray-600 text-sm mb-1">دۆخ: {{ attendance.status ? 'نەهاتوو' : 'N/A' }}</p>
          <p class="text-gray-600 text-sm mb-1">
            وانە:
            <template v-if="attendance.lesson_duration && attendance.lesson_numbers">
              {{ JSON.parse(attendance.lesson_numbers).join(', ') }} | {{ attendance.lesson_duration }} خولەک
            </template>
            <template v-else-if="attendance.lesson_duration">{{ attendance.lesson_duration }} خولەک</template>
            <template v-else-if="attendance.lesson_numbers">{{ JSON.parse(attendance.lesson_numbers).join(', ') }}</template>
            <template v-else>N/A</template>
          </p>

          <div class="flex flex-wrap gap-2 mt-3">
            <a :href="route('admin.attendance.edit', attendance.id)"
              class="bg-green-500 text-white px-3 py-1 rounded-full text-xs font-medium hover:bg-green-600 transition text-center">گۆڕین</a>
            <button @click="openDeleteModal(attendance.id)"
              class="bg-red-600 text-white px-3 py-1 rounded-full text-xs font-medium hover:bg-red-700 transition">سڕینەوە</button>
          </div>
        </div>

        <div v-if="!props.attendances.data.length" class="text-center text-gray-500 py-4">
          هیچ تۆمارێکی ئامادەبوون نەدۆزرایەوە.
        </div>
      </div>

  <div class="m-4 px-5" v-html="pagination"></div>

      <!-- Delete Modal -->
      <div v-if="deleteId" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40">
        <div class="bg-white p-6 rounded-lg shadow-2xl text-center max-w-sm w-full">
          <h2 class="text-lg font-bold text-gray-800 mb-4">ئایە تۆ دڵنیایت؟</h2>
          <p class="text-gray-600 mb-6">ئەم تۆمارە بسڕدرێتەوە و ناتوانرێت بگەڕێندرێتەوە!</p>
          <div class="flex justify-center gap-4">
            <button @click="confirmDelete" class="bg-red-600 text-white px-4 py-2 rounded shadow hover:bg-red-700">سڕینەوە</button>
            <button @click="closeDeleteModal" class="bg-gray-400 text-black px-4 py-2 rounded shadow hover:bg-gray-500">پاشگەزبوونەوە</button>
          </div>
        </div>
      </div>

    </div>
  </Layout>
</template>
