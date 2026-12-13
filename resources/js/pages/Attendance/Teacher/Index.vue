<script setup>
import { ref, watch } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import Layout from "@/layouts/AppLayout.vue";
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage();

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.warning) toast.warning(flash.warning);
        if (flash?.errors) toast.error(flash.errors);
    },
    { deep: true, immediate: true }
);

const props = defineProps({
    subject: Object,
    attendances: Object,
    filters: Object,
    pagination: String,
    season: String,
});

// reactive filters
const filters = ref({
    date: props.filters.date || "",
    group: props.filters.group || "",
    gender: props.filters.gender || "",
    student: props.filters.student || "",
    season: props.filters.season || props.season,

});
console.log(filters.value);
// submit filter
const submitFilters = () => {
    router.get(route("teacher.subject.attendance", props.subject.id), filters.value, { preserveState: true });
};

// reset filter
const resetFilters = () => {
    router.get(route("teacher.subject.attendance", props.subject.id));
};

// delete modal state
const deleteId = ref(null);
const openDeleteModal = (id) => { deleteId.value = id; };
const closeDeleteModal = () => { deleteId.value = null; };

const confirmDelete = () => {
    if (!deleteId.value) return;

    router.delete(route("teacher.subject.attendance.destroy", deleteId.value), {
        onSuccess: () => {
            deleteId.value = null;
        },
        onError: () => {
            toast.error("سڕینەوەکە نەسەرکەوتوو بوو، دووبارە هەوڵ بدە")
        }
    });
};

// helper for lesson numbers
function lessonDisplay(lessonNumbers, lessonDuration) {
    const numbers = lessonNumbers ? JSON.parse(lessonNumbers) : [];
    if (numbers.length && lessonDuration) return `${numbers.join(', ')} | ${lessonDuration} خولەک`;
    if (numbers.length) return numbers.join(', ');
    if (lessonDuration) return `${lessonDuration} خولەک`;
    return 'N/A';
}

// helper for group
function groupDisplay(group) {
    if (!group) return 'N/A';
    try {
        const parsed = JSON.parse(group);
        if (Array.isArray(parsed)) return parsed.join(', ');
    } catch (e) {
        return group;
    }
    return 'N/A';
}
</script>
<template>
    <Layout>
        <div class="w-full block p-2 md:px-5" dir="rtl">
            <!-- Header Links -->
<div class="flex flex-col md:flex-row items-center justify-between bg-white p-2 gap-2">

  <!-- Left Button -->
  <Link :href="route('teacher.subject.attendance.create', subject.id)"
        class="bg-green-600 text-white uppercase text-xs md:text-base  px-2 py-2 rounded shadow hover:bg-green-700 transition w-full md:w-auto text-center order-1 md:order-1">
    ✅ وەرگرتنی ئامادەبوون
  </Link>

  <!-- Title -->
  <h3 class="text-gray-800 text-sm md:text-xl uppercase mt-2 md:mt-0 font-bold text-center flex-1 order-3 md:order-2">
    📌 لیستی نەهاتووەکان بۆ : {{ subject.name }}
  </h3>

  <!-- Right Button -->
  <Link :href="route('home')"
        class="bg-green-600 text-white px-2 text-xs md:text-base py-2 rounded shadow hover:bg-green-700 transition w-full md:w-auto text-center order-2 md:order-3">
    📚 بابەتەکان
  </Link>

</div>

            <!-- Filters -->
            <div class="flex flex-wrap justify-between my-3 text-xs md:text-sm pt-2 shadow-lg rounded p-2">
                <form @submit.prevent="submitFilters" class="flex flex-wrap gap-2 md:gap-2 w-full text-center">
                    <select v-model="filters.season" class="px-4 py-2 border rounded w-full md:w-48">

                        <option value="s1">وەرزی یەکەم</option>
                        <option value="s2">وەرزی دووەم</option>
                    </select>   
                    <input
                        type="text"
                        v-model="filters.student"
                        class="px-4 py-2 border rounded w-full md:w-48"
                        placeholder="گەڕان بۆ ناوی خوێندکار..."
                    />

                    <input type="date" v-model="filters.date" class="px-4 py-2 border flex justify-end text-right rounded w-full md:w-48"
                        placeholder="فلتەرکردن بەروار">

                    <select v-model="filters.group" class="px-4 py-2 border rounded w-full md:w-48">
                        <option value="">هەموو گرووپ</option>
                        <option value="A">گرووپی A</option>
                        <option value="B">گرووپی B</option>
                        <option value="C">گرووپی C</option>
                        <option value="D">گرووپی D</option>
                    </select>

                    <select v-model="filters.gender" class="px-4 py-2 border rounded w-full md:w-48">
                        <option value="">هەڵبژاردنی ڕەگەز</option>
                        <option value="male">نێر</option>
                        <option value="female">مێ</option>
                    </select>

                    <button type="submit"
                        class="bg-green-600 text-white px-2 py-2 rounded shadow hover:bg-green-700 transition w-1-6">
                        فلتەرکردن 🔍
                    </button>
                    <button type="button" @click="resetFilters"
                        class="bg-gray-500 text-white px-2 py-2 rounded shadow hover:bg-gray-600 transition w-1-6">
                        ڕێکخستەوە 🔄
                    </button>

                    <a :href="route('attendance.download', subject.id) + `?season=${filters.season}&date=${filters.date}&group=${filters.group}&gender=${filters.gender}`"
                        target="_blank"
                        class="bg-blue-500 text-white px-2 py-2 rounded shadow hover:bg-blue-600 transition w-1-6 text-center">
                        🖨️ چاپکردن
                    </a>

                </form>
            </div>
                <!-- Desktop Table -->
                <div class="hidden md:block mt-4 bg-white shadow rounded-lg overflow-x-auto p-2" dir="rtl">
                    <table class="w-full border-collapse border border-gray-300">
                        <thead>
                            <tr class="bg-gray-600 text-white text-sm md:text-lg text-left">
                                <th class="py-2 text-right px-4">🧑‍🎓 خوێندکار</th>
                                <th class="py-2 text-right px-4">📅 بەروار</th>
                                <th class="py-2 text-right px-4">📖 بابەت</th>
                                <th class="py-2 text-right px-4">🏫 پۆل</th>
                                <th class="py-2 text-right px-4">📚 وانە</th>
                                <th class="py-2 text-right px-4">👥 گرووپ</th>
                                <th class="py-2 text-right px-4">وەرزی</th>
                                <th class="py-2 text-right px-4">🚦 بارودۆخ</th>
                                <th class="py-2 px-4 text-center">⚙️ کردارەکان</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="!attendances.data.length">
                                <td colspan="8" class="text-center py-4 px-4 text-gray-500">
                                     هیچ تۆمارێک نەدۆزرایەوە.
                                </td>
                            </tr>
                            <tr v-else v-for="attendance in attendances.data" :key="attendance.id"
                                class="border border-gray-300 text-xs md:text-base text-gray-700">
                                <td class="py-2 text-right px-4">{{ attendance.student?.name ?? 'N/A' }}</td>
                                <td class="py-2 text-right px-4">{{ attendance.date ?? 'N/A' }}</td>
                                <td class="py-2 text-right px-4">{{ attendance.subject?.name ?? 'N/A' }}</td>
                                <td class="py-2 text-right px-4">{{ attendance.class?.class_name ?? 'N/A' }}</td>
                                <td class="py-2 text-right px-4">{{ lessonDisplay(attendance.lesson_numbers,
                                    attendance.lesson_duration) }}</td>
                                <td class="py-2 text-right px-4">{{ groupDisplay(attendance.group) }}</td>
                                <td class="py-2 text-right px-4">{{ attendance.season=='s1' ? 'یەکەم' : 'دووەم' }}</td>
                                <td class="py-2 text-right text-red-500 px-4">{{ attendance.status ? 'نەهاتوو 🚫' :
                                    'N/A' }}</td>
                                <td class="py-1 text-center px-1">
                                    <div class="flex flex-col md:flex-row gap-1 justify-center">
                                        <Link :href="route('teacher.subject.attendance.edit', attendance.id)"
                                            class="bg-green-600 text-white px-1 py-1 mx-1 rounded shadow hover:bg-green-700 transition text-xs md:text-sm text-center">
                                            📝
                                        </Link>
                                        <button @click="openDeleteModal(attendance.id)"
                                            class="bg-red-600 text-white px-1 py-1 rounded shadow hover:bg-red-700 transition text-xs md:text-sm">
                                            🗑️
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Cards -->
                <div class="md:hidden flex flex-col gap-4 mt-4">
                    <div v-for="attendance in attendances.data" :key="attendance.id"
                        class="bg-white shadow rounded-lg p-4 border border-gray-200">
                        <div class="flex justify-between items-center mb-2">
                            <p class="font-bold text-xs text-gray-800">{{ attendance.student?.name ?? 'N/A' }}</p>
                            <div class="flex gap-2">
                                <Link :href="route('teacher.subject.attendance.edit', attendance.id)"
                                    class="bg-green-600 text-white px-2 py-1 rounded shadow hover:bg-green-700 transition text-sm">📝</Link>
                                <button @click="openDeleteModal(attendance.id)"
                                    class="bg-red-600 text-white px-2 py-1 rounded shadow hover:bg-red-700 transition text-sm">🗑️</button>
                            </div>
                        </div>
                        <div class="text-sm text-gray-600">
                            <p><span class="font-semibold">📅 بەروار:</span> {{ attendance.date ?? 'N/A' }}</p>
                            <p><span class="font-semibold">📖 بابەت:</span> {{ attendance.subject?.name ?? 'N/A' }}</p>
                            <p><span class="font-semibold">🏫 پۆل:</span> {{ attendance.class?.class_name ?? 'N/A' }}
                            </p>
                            <p><span class="font-semibold">📚 وانە:</span> {{ lessonDisplay(attendance.lesson_numbers,
                                attendance.lesson_duration) }}</p>
                            <p><span class="font-semibold">👥 گرووپ:</span> {{ groupDisplay(attendance.group) }}</p>
                            <p><span class="font-semibold">🚦 بارودۆخ:</span>
                                <span class="text-red-500">{{ attendance.status ? 'نەهاتوو 🚫' : 'N/A' }}</span>
                            </p>
                        </div>
                    </div>
                </div>
            <div v-if="!attendances.data.length"
                        class="bg-white shadow md:hidden rounded-lg p-4 text-center text-gray-500">
                        هیچ تۆمارێک نەدۆزرایەوە.
             </div>
            <!-- Pagination -->
            <div class="mt-4" v-html="pagination"></div>

            <!-- Delete Modal -->
            <div v-if="deleteId" class="fixed inset-0 flex items-center justify-center bg-opacity-40 z-50">
                <div class="bg-blue-100 p-6 rounded-lg shadow-2xl text-center max-w-sm w-full">
                    <h2 class="text-lg font-bold text-gray-800 mb-4">ئایە تۆ دڵنیایت؟</h2>
                    <p class="text-gray-600 mb-6">ئەم تۆمارە بسڕدرێتەوە و ناتوانرێت بگەڕێندرێتەوە!</p>
                    <div class="flex justify-center gap-4">
                        <button @click="confirmDelete"
                            class="bg-red-600 text-white px-4 py-2 rounded shadow hover:bg-red-700">سڕینەوە</button>
                        <button @click="closeDeleteModal"
                            class="bg-gray-400 text-black px-4 py-2 rounded shadow hover:bg-gray-500">پاشگەزبوونەوە</button>
                    </div>
                </div>
            </div>

        </div>
    </Layout>
</template>
