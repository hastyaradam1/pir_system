<script setup>
import { ref, watch, onMounted } from "vue";
import { useForm, Link, usePage } from "@inertiajs/vue3";
import Layout from "@/layouts/AppLayout.vue";
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const props = defineProps({
    attendance: Object,
});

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

const form = useForm({
    date: props.attendance.date || '',
    groups: props.attendance.group ? JSON.parse(props.attendance.group) : [],
    lesson_numbers: props.attendance.lesson_numbers ? JSON.parse(props.attendance.lesson_numbers) : [],
    status: props.attendance.status || '',
});

const formattedDate = ref('');


function updateFormattedDate() {
    const date = new Date(form.date);
    if (!isNaN(date)) {
        const day = ("0" + date.getDate()).slice(-2);
        const month = ("0" + (date.getMonth() + 1)).slice(-2);
        const year = date.getFullYear();
        formattedDate.value = `${day}- مانگی ${month}- ساڵی ${year}`;
    } else {
        formattedDate.value = 'بەروار نادروستە';
    }
}

// Watch date changes
watch(() => form.date, updateFormattedDate);
onMounted(updateFormattedDate);

// Lesson validation
const lessonError = ref(false);
function toggleLesson(lesson) {
    if (form.lesson_numbers.includes(lesson)) {
        form.lesson_numbers = form.lesson_numbers.filter(l => l !== lesson);
    } else {
        form.lesson_numbers.push(lesson);
    }

    if (form.lesson_numbers.length > 2 ||
        (form.lesson_numbers.length === 2 && form.lesson_numbers[1] !== form.lesson_numbers[0] + 1)) {
        lessonError.value = true;
        form.lesson_numbers.pop(); 
    } else {
        lessonError.value = false;
    }
}
function submit() {
    form.put(route('teacher.subject.attendance.update', props.attendance.id));
    console.log(route('teacher.subject.attendance.update', props.attendance.id));

}
</script>

<template>
  <Layout>
    <div class="max-w-5xl mx-auto bg-white p-4 rounded-lg shadow-md " dir="rtl">

      <!-- Back using Inertia Link -->
      <div class="flex justify-end mb-2">
        <Link :href="route('teacher.subject.attendance', props.attendance.subject_id)"
              class="bg-gray-500 text-black text-xs md:text-base px-4 py-2 rounded shadow hover:bg-gray-600 transition">
          ↩️ 
        </Link>
      </div>

      <h2 class="text-lg md:text-xl font-bold text-gray-700 text-center mb-6">گۆڕینی تۆماری نەهاتوو</h2>

      <!-- Student Info -->
      <div class="mb-4 flex flex-col sm:flex-row sm:justify-between sm:gap-4 text-sm md:text-base">
        <span class="font-bold">ناوی خوێندکار: <span class="font-normal">{{ props.attendance.student?.name || 'N/A' }}</span></span>
        <span class="font-bold">بابەت: <span class="font-normal">{{ props.attendance.subject?.name || 'N/A' }}</span></span>
        <span class="font-bold">قۆناغ: <span class="font-normal">{{ props.attendance.class?.class_name || 'N/A' }}</span></span>
      </div>

      <!-- Form -->
      <form @submit.prevent="submit">

        <!-- Date -->
        <div class="mb-6">
          <label class="block text-gray-700 text-sm md:text-base font-semibold mb-2">هەڵبژاردنی بەروار:</label>
          <div class="flex flex-col md:flex-row items-left mt-2 gap-2 md:gap-4">
            <input type="date" v-model="form.date" class="border-2 flex justify-center border-gray-700 text-center rounded-md w-2/3 md:w-1/4 focus:ring focus:ring-blue-300 text-sm md:text-lg">
            <p class="text-xs md:text-lg text-gray-800 mt-2">
              بەرواری هەڵبژێردراو: <span class="font-bold">{{ formattedDate }}</span>
            </p>
          </div>
          <p v-if="form.errors.date" class="text-red-500 text-xs md:text-base mt-1">{{ form.errors.date }}</p>
        </div>

        <!-- Groups -->
        <div class="mb-6">
          <label class="block text-gray-700 text-xs md:text-base font-bold mb-2">گرووپ:</label>
          <div class="flex flex-wrap gap-2 text-sm md:text-base">
            <label v-for="group in ['A','B','C','D']" :key="group" class="inline-flex items-center">
              <span class="m-1 text-xs md:text-base text-gray-700">گرووپی {{ group }}</span>
              <input type="checkbox" :value="group" v-model="form.groups" class="form-checkbox h-5 w-5 ml-5 text-blue-600">
            </label>
          </div>
          <p v-if="form.errors.groups" class="text-red-500 text-xs md:text-base mt-1">{{ form.errors.groups }}</p>
        </div>

        <!-- Lessons -->
        <div class="mb-6">
          <label class="block text-gray-800 text-xs md:text-base font-semibold mb-2">هەڵبژاردنی وانە:</label>
          <div class="flex flex-wrap gap-4">
            <label v-for="lesson in [1,2,3,4,5,6]" :key="lesson" class="inline-flex items-center space-x-2">
              <span class="text-gray-700 text-xs md:text-base mx-2 font-medium">وانەی {{ lesson }}</span>
              <input type="checkbox" :value="lesson" :checked="form.lesson_numbers.includes(lesson)"
                     @change="toggleLesson(lesson)"
                     class="lesson-checkbox w-6 h-6 ml-5 rounded border-gray-300 focus:ring-blue-500">
            </label>
          </div>
          <p v-if="lessonError || form.errors.lesson_numbers" class="text-red-500 text-xs md:text-base font-semibold mt-2">
            {{ lessonError ? 'تەنها دەتوانیت وانەکانی یەک لە دوای یەک هەڵبژێریت، زۆرترینیان دوو وانە.' : form.errors.lesson_numbers }}
          </p>
        </div>

        <!-- Status -->
        <div class="mb-8 flex items-center gap-6 text-xs md:text-base">
          <label class="inline-flex items-center">
            <input type="radio" value="absent" v-model="form.status" class="form-radio h-6 w-6 text-red-600">
            <span class="m-2 text-gray-700">نەهاتوو</span>
          </label>
          <label class="inline-flex items-center">
            <input type="radio" value="present" v-model="form.status" class="form-radio h-6 w-6 text-green-600">
            <span class="m-2 text-gray-700">ئامادەبوو</span>
          </label>
          <p v-if="form.errors.status" class="text-red-500 text-xs md:text-base mt-1">{{ form.errors.status }}</p>
        </div>

        <!-- Submit -->
        <div class="text-center">
          <button type="submit" :disabled="form.processing" class="bg-blue-600 text-sm md:text-base text-white px-6 py-2 rounded shadow hover:bg-blue-700 transition">
            <i class="fa-solid fa-pen-to-square fa-md"></i> نوێکردنەوە
          </button>
        </div>
      </form>
    </div>
  </Layout>
</template>
