<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

const props = defineProps({
    teachers: Array,
    filterDate: String,
    timetableImage: String,
    statistics: Object,
});

const fileInputRef = ref(null);
const isUploading = ref(false);
const showImageModal = ref(false);
const showDeleteModal = ref(false);
const zoomLevel = ref(1);
const translateX = ref(0);
const translateY = ref(0);
const isDragging = ref(false);
const dragStartX = ref(0);
const dragStartY = ref(0);

const zoomIn = () => {
    if (zoomLevel.value < 5) {
        zoomLevel.value = parseFloat((zoomLevel.value + 0.3).toFixed(2));
    }
};

const zoomOut = () => {
    if (zoomLevel.value > 0.5) {
        zoomLevel.value = parseFloat((zoomLevel.value - 0.3).toFixed(2));
    }
};

const resetZoom = () => {
    zoomLevel.value = 1;
    translateX.value = 0;
    translateY.value = 0;
};

const openImageModal = () => {
    resetZoom();
    showImageModal.value = true;
};

const closeImageModal = () => {
    showImageModal.value = false;
    resetZoom();
};

const startDrag = (event) => {
    // Only drag with left mouse button (button === 0) or single touch
    if (event.type === 'mousedown' && event.button !== 0) return;
    
    isDragging.value = true;
    const clientX = event.touches ? event.touches[0].clientX : event.clientX;
    const clientY = event.touches ? event.touches[0].clientY : event.clientY;

    dragStartX.value = clientX - translateX.value;
    dragStartY.value = clientY - translateY.value;
    
    event.preventDefault();
};

const onDrag = (event) => {
    if (!isDragging.value) return;

    const clientX = event.touches ? event.touches[0].clientX : event.clientX;
    const clientY = event.touches ? event.touches[0].clientY : event.clientY;

    translateX.value = clientX - dragStartX.value;
    translateY.value = clientY - dragStartY.value;
};

const stopDrag = () => {
    isDragging.value = false;
};

const handleWheelZoom = (event) => {
    event.preventDefault();
    if (event.deltaY < 0) {
        zoomIn();
    } else {
        zoomOut();
    }
};

const confirmDeleteImage = () => {
    showDeleteModal.value = true;
};

const cancelDeleteImage = () => {
    showDeleteModal.value = false;
};

const executeDeleteImage = () => {
    showDeleteModal.value = false;
    isUploading.value = true;
    router.delete(route('admin.attendance.teacher.timetable.destroy'), {
        preserveScroll: true,
        onFinish: () => {
            isUploading.value = false;
        },
    });
};

const triggerFileInput = () => {
    if (fileInputRef.value) {
        fileInputRef.value.click();
    }
};

const handleImageUpload = (event) => {
    const file = event.target.files?.[0];
    if (!file) return;

    if (!file.type.startsWith('image/')) {
        alert('تکایە تەنها وێنە هەڵبژێرە');
        return;
    }

    if (file.size > 10 * 1024 * 1024) {
        alert('قەبارەی وێنە نابێت لە ١٠ مێگابایت زیاتر بێت');
        return;
    }

    const formData = new FormData();
    formData.append('image', file);

    isUploading.value = true;
    router.post(route('admin.attendance.teacher.timetable.update'), formData, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            // Success
        },
        onError: (errors) => {
            console.error('Upload errors:', errors);
            alert(errors.image || 'هەڵەیەک ڕوویدا لە کاتی بارکردنی وێنەکە');
        },
        onFinish: () => {
            isUploading.value = false;
            if (fileInputRef.value) {
                fileInputRef.value.value = '';
            }
        },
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

function lessonNumbersDisplay(lessonNumbers) {
  if (!lessonNumbers) return 'نەدراوە';
  
  try {
    const parsed = JSON.parse(lessonNumbers);
    if (Array.isArray(parsed)) return parsed.join(' , ');
  } catch (e) {
    // If it's already a string or number, return it
    return lessonNumbers;
  }
  
  return 'نەدراوە';
}

function getBaghdadDate() {
  return new Date().toLocaleDateString('sv-SE', {
    timeZone: 'Asia/Baghdad'
  });
}

// Initialize with filterDate from backend, or Baghdad date as fallback
const selectedDate = ref(props.filterDate || getBaghdadDate());

const handleDateChange = () => {
    router.get(route('admin.attendance.teacher.show'), { date: selectedDate.value }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const getStatusClass = (teacher) => {
    if (teacher.subjects_without_attendance === 0 && teacher.total_subjects > 0) {
        return 'border-green-500 bg-green-50';
    } else if (teacher.subjects_with_attendance > 0) {
        return 'border-yellow-500 bg-yellow-50';
    } else {
        return 'border-red-500 bg-red-50';
    }
};

const formattedDate = computed(() => {
    if (!selectedDate.value) return "بەروار نادروستە";
    
    const date = new Date(selectedDate.value);
    if (isNaN(date.getTime())) return "بەروار نادروستە";
    
    const day = ("0" + date.getDate()).slice(-2);
    const month = ("0" + (date.getMonth() + 1)).slice(-2);
    const year = date.getFullYear();
    return `${day} / مانگی ${month} / ساڵی ${year}`;
});
</script>

<template>
    <AppLayout>
        <div class="min-h-screen bg-gray-50 py-2 md:py-4 px-2 md:px-4" dir="rtl">
            <div class="max-w-7xl mx-auto">
                
                <!-- Header & Timetable Section -->
                <div class="bg-white rounded-lg shadow p-3 md:p-5 mb-3 md:mb-4">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4 border-b pb-3">
                        <div>
                            <h1 class="text-base md:text-xl lg:text-2xl font-bold text-gray-800">📊 ڕاپۆرتی ئامادەبوونی مامۆستایان</h1>
                            <p class="text-xs md:text-sm text-gray-500 mt-0.5">بەدواداچوونی ڕۆژانەی تۆماری ئامادەبوون و خشتەی وانەکان</p>
                        </div>

                        <!-- Timetable upload/change action buttons in header -->
                        <div class="flex items-center gap-2 w-full sm:w-auto">
                            <input 
                                ref="fileInputRef" 
                                type="file" 
                                accept="image/jpeg,image/png,image/jpg,image/webp,image/gif" 
                                class="hidden" 
                                @change="handleImageUpload" 
                            />
                            
                            <button
                                v-if="!timetableImage"
                                type="button"
                                @click="triggerFileInput"
                                :disabled="isUploading"
                                class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-4 py-2 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white text-xs md:text-sm font-semibold rounded-lg shadow transition-all duration-200 active:scale-95 disabled:opacity-50"
                            >
                                <span v-if="isUploading" class="animate-spin text-base">⏳</span>
                                <span v-else class="text-base">📅</span>
                                <span>بارکردنی وێنەی خشتەی وانەکان</span>
                            </button>

                            <template v-else>
                                <button
                                    type="button"
                                    @click="triggerFileInput"
                                    :disabled="isUploading"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 border border-blue-200 text-xs md:text-sm font-medium rounded-lg transition-colors active:scale-95 disabled:opacity-50"
                                    title="گۆڕینی وێنەی خشتە"
                                >
                                    <span v-if="isUploading" class="animate-spin">⏳</span>
                                    <span v-else>🔄</span>
                                    <span>گۆڕینی وێنە</span>
                                </button>
                                <button
                                    type="button"
                                    @click="confirmDeleteImage"
                                    :disabled="isUploading"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-red-50 text-red-600 hover:bg-red-100 border border-red-200 text-xs md:text-sm font-medium rounded-lg transition-colors active:scale-95 disabled:opacity-50"
                                    title="سڕینەوەی وێنەی خشتە"
                                >
                                    <span>🗑️</span>
                                    <span>سڕینەوە</span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Timetable Display Banner / Card -->
                    <div v-if="timetableImage" class="mb-4 bg-gradient-to-br from-slate-50 to-indigo-50/40 rounded-xl p-3 md:p-4 border border-indigo-100 shadow-sm">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <span class="text-indigo-600 text-lg">🗓️</span>
                                <span class="font-bold text-gray-800 text-sm md:text-base">خشتەی هەفتانەی وانەکان</span>
                                <span class="text-xs bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full font-medium">سەیرکردن بە قەبارەی گەورە</span>
                            </div>
                        </div>

                        <!-- Image Preview Box -->
                        <div 
                            @click="openImageModal"
                            class="group relative w-full h-48 sm:h-60 md:h-72 rounded-lg overflow-hidden border-2 border-indigo-200/80 bg-white shadow-inner cursor-pointer hover:border-indigo-400 transition-all duration-200 flex items-center justify-center"
                        >
                            <img 
                                :src="timetableImage" 
                                alt="خشتەی وانەکان" 
                                class="w-full h-full object-contain p-1 group-hover:scale-[1.02] transition-transform duration-300"
                            />
                            <div class="absolute inset-0 bg-black/25 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2 text-white font-medium text-sm md:text-base backdrop-blur-[1px]">
                                <span class="bg-black/60 px-3 py-1.5 rounded-lg flex items-center gap-2">
                                    <span>🔍</span> کلیک بکە بۆ بینینی تەواو (فول سکرین و زووم)
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Empty Timetable State if not uploaded yet -->
                    <div v-else class="mb-4 bg-blue-50/50 border-2 border-dashed border-blue-200 rounded-xl p-4 text-center">
                        <div class="text-3xl mb-1 text-blue-400">📋</div>
                        <h3 class="text-sm md:text-base font-semibold text-gray-700">هیچ خشتەیەکی وانەکان بارنەکراوە</h3>
                        <p class="text-xs text-gray-500 mt-1 max-w-md mx-auto">
                            دەتوانیت وێنەی خشتەی هەفتانەی وانەکان لێرە دابنێیت بۆ ئەوەی هەمیشە لە سەرەوەی ئەم پەڕەیە لەبەر دەستت بێت.
                        </p>
                        <button 
                            type="button" 
                            @click="triggerFileInput"
                            :disabled="isUploading"
                            class="mt-2.5 inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition"
                        >
                            <span>➕</span> بارکردنی وێنەی خشتە
                        </button>
                    </div>
                    
                    <!-- Date Filter -->
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-2 md:gap-3 bg-blue-50 p-2 md:p-3 rounded-lg">
                        <label class="font-semibold text-blue-900 text-xs md:text-lg">📅 بەروار:</label>
                        <input 
                            type="date" 
                            v-model="selectedDate"
                            @change="handleDateChange"
                            class="border-2 border-blue-300 rounded px-2 md:px-3 py-1 md:py-2 text-xs md:text-lg focus:ring-2 focus:ring-blue-500 focus:outline-none w-full sm:w-auto"
                        />
                        <div class="text-blue-700 font-medium text-xs md:text-lg">
                            {{ formattedDate }}
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-2 md:gap-3 mb-3 md:mb-4">
                    <div class="bg-white rounded-lg shadow p-2 md:p-4 border-r-4 border-blue-500">
                        <div class="text-xs md:text-sm text-gray-600 mb-1">کۆی مامۆستایان</div>
                        <div class="text-lg md:text-2xl lg:text-3xl font-bold text-blue-600">{{ statistics.total_teachers }}</div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-2 md:p-4 border-r-4 border-green-500">
                        <div class="text-xs md:text-sm text-gray-600 mb-1">تەواو کردووە</div>
                        <div class="text-lg md:text-2xl lg:text-3xl font-bold text-green-600">{{ statistics.teachers_with_all_attendance }}</div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-2 md:p-4 border-r-4 border-yellow-500">
                        <div class="text-xs md:text-sm text-gray-600 mb-1">بەشێک کردووە</div>
                        <div class="text-lg md:text-2xl lg:text-3xl font-bold text-yellow-600">{{ statistics.teachers_with_partial_attendance }}</div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-2 md:p-4 border-r-4 border-red-500">
                        <div class="text-xs md:text-sm text-gray-600 mb-1">هیچی نەکردووە</div>
                        <div class="text-lg md:text-2xl lg:text-3xl font-bold text-red-600">{{ statistics.teachers_with_no_attendance }}</div>
                    </div>
                </div>

                <!-- Teachers List -->
                <div class="space-y-3 md:space-y-4">
                    <div 
                        v-for="(teacher, index) in teachers" 
                        :key="teacher.id"
                        class="bg-white rounded-lg shadow p-3 md:p-4 border-r-4"
                        :class="getStatusClass(teacher)"
                    >
                        <!-- Teacher Header -->
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-3 pb-3 border-b-2">
                            <div class="flex items-center gap-2">
                                <div>
                                    <h2 class="text-sm md:text-base lg:text-lg font-bold text-gray-800">
                                        {{ index+1 }} - <span class="text-lg md:text-xl">🧑‍🏫</span>{{ teacher.name }}
                                    </h2>
                                    <div class="text-sm md:text-base text-gray-600">
                                        کۆی بابەتەکان: {{ teacher.total_subjects }}
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex gap-2 text-xs md:text-sm">
                                <div class="bg-green-100 px-2 py-1 rounded-full">
                                    <span class="font-bold text-green-700">✓ {{ teacher.subjects_with_attendance }}</span>
                                </div>
                                <div class="bg-red-100 px-2 py-1 rounded-full">
                                    <span class="font-bold text-red-700">✗ {{ teacher.subjects_without_attendance }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Subjects List -->
                        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-4 gap-2 md:gap-3">
                            <div 
                                v-for="subject in teacher.subjects" 
                                :key="subject.id"
                                class="border-2 rounded-lg p-2 md:p-3 transition-all hover:shadow-md"
                                :class="subject.has_attendance ? 'border-green-400 bg-green-50' : 'border-red-400 bg-red-50'"
                            >
                                <!-- Subject Header -->
                                <div class="flex items-start justify-between mb-2">
                                    <div class="flex-1 min-w-0">
                                        <h3 class="font-bold text-md text-gray-800 truncate" :title="subject.name">{{ subject.name }}</h3>
                                        <p class="text-md text-gray-600 truncate" :title="subject.grades">قۆناغ : {{ subject.grades }}</p>
                                    </div>
                                    <span class="text-lg md:text-xl ml-1">
                                        {{ subject.has_attendance ? '✅' : '❌' }}
                                    </span>
                                </div>

                                <!-- Multiple Groups Attendance Details -->
                                <div v-if="subject.has_attendance && subject.attendance_details && subject.attendance_details.length > 0" 
                                     class="mt-2 space-y-1.5">
                                    <div 
                                        v-for="(details, index) in subject.attendance_details" 
                                        :key="index"
                                        class="bg-white rounded p-1.5 md:p-2 border"
                                        :class="index === 0 ? 'border-green-300' : 'border-blue-300'"
                                    >
                                        <div class="font-semibold text-md mb-1"
                                             :class="index === 0 ? 'text-green-800' : 'text-blue-800'">
                                            گرووپی {{ groupDisplay(details.group) }}
                                        </div>
                                        <div class="text-md text-gray-600">
                                            <span>وانەی {{ lessonNumbersDisplay(details.lesson_numbers) }}</span>
                                            <span class="mx-1">|</span>
                                            <span>{{ details.lesson_duration }} خولەک</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- No Attendance Message -->
                                <div v-else class="mt-2 bg-red-100 border border-red-300 rounded p-1.5 text-center">
                                    <p class="text-red-700 font-semibold text-sm">نەکراوە</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="teachers.length === 0" class="bg-white rounded-lg shadow p-8 md:p-12 text-center">
                    <div class="text-4xl md:text-6xl mb-2 md:mb-4">👨‍🏫</div>
                    <p class="text-sm md:text-xl text-gray-600">هیچ مامۆستایەک نییە</p>
                </div>

            </div>
        </div>

        <!-- Timetable Fullscreen / Zoom Lightbox Modal -->
        <div 
            v-if="showImageModal && timetableImage" 
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 backdrop-blur-md p-2 sm:p-4"
            @click.self="closeImageModal"
        >
            <div class="relative bg-gray-900 border border-gray-700 rounded-2xl shadow-2xl w-full max-w-6xl h-[94vh] flex flex-col overflow-hidden text-white">
                <!-- Modal Header -->
                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-800 bg-gray-950/80" dir="rtl">
                    <div class="flex items-center gap-2">
                        <span class="text-xl">🗓️</span>
                        <div>
                            <h3 class="font-bold text-sm md:text-base text-gray-100">خشتەی هەفتانەی وانەکان</h3>
                            <span class="text-[11px] text-gray-400">ڕێژەی زووم: {{ Math.round(zoomLevel * 100) }}%</span>
                        </div>
                    </div>

                    <!-- Zoom Controls -->
                    <div class="flex items-center gap-1.5 sm:gap-2">
                        <button 
                            type="button" 
                            @click="zoomIn"
                            class="px-2.5 py-1.5 bg-gray-800 hover:bg-gray-700 text-white rounded-lg text-xs font-semibold flex items-center gap-1 transition active:scale-95 border border-gray-700"
                            title="گەورەکردن (Zoom In)"
                        >
                            <span>➕</span>
                            <span class="hidden sm:inline">گەورەکردن</span>
                        </button>
                        <button 
                            type="button" 
                            @click="zoomOut"
                            class="px-2.5 py-1.5 bg-gray-800 hover:bg-gray-700 text-white rounded-lg text-xs font-semibold flex items-center gap-1 transition active:scale-95 border border-gray-700"
                            title="بچووککردن (Zoom Out)"
                        >
                            <span>➖</span>
                            <span class="hidden sm:inline">بچووککردن</span>
                        </button>
                        <button 
                            type="button" 
                            @click="resetZoom"
                            class="px-2.5 py-1.5 bg-gray-800 hover:bg-gray-700 text-gray-300 rounded-lg text-xs font-semibold transition active:scale-95 border border-gray-700"
                            title="ڕێکخستنەوەی زووم"
                        >
                            🔄 ئاسایی
                        </button>

                        <a 
                            :href="timetableImage" 
                            target="_blank" 
                            download="timetable"
                            class="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-xs font-semibold flex items-center gap-1 transition active:scale-95 ml-2"
                            title="داگرتن"
                        >
                            ⬇️ <span class="hidden sm:inline">داگرتن</span>
                        </a>

                        <button 
                            type="button" 
                            @click="closeImageModal"
                            class="w-8 h-8 rounded-full bg-red-600/80 hover:bg-red-600 text-white flex items-center justify-center font-bold text-sm transition active:scale-95 ml-1"
                            title="داخستن"
                        >
                            ✕
                        </button>
                    </div>
                </div>

                <!-- Modal Body (Image with Smooth Drag/Pan & Mouse Wheel Zoom) -->
                <div 
                    class="p-4 overflow-hidden flex-1 relative flex items-center justify-center bg-gray-950/95 select-none"
                    :class="isDragging ? 'cursor-grabbing' : 'cursor-grab'"
                    @mousedown="startDrag"
                    @mousemove="onDrag"
                    @mouseup="stopDrag"
                    @mouseleave="stopDrag"
                    @touchstart.passive="startDrag"
                    @touchmove.passive="onDrag"
                    @touchend="stopDrag"
                    @wheel="handleWheelZoom"
                >
                    <img 
                        :src="timetableImage" 
                        alt="خشتەی وانەکان بە قەبارەی گەورە" 
                        draggable="false"
                        :style="{
                            transform: `translate(${translateX}px, ${translateY}px) scale(${zoomLevel})`,
                            transition: isDragging ? 'none' : 'transform 0.15s ease-out',
                            transformOrigin: 'center center'
                        }"
                        class="max-w-full max-h-full object-contain shadow-2xl rounded-lg pointer-events-none"
                    />

                    <!-- Drag helper badge -->
                    <div class="absolute bottom-3 left-3 bg-black/60 backdrop-blur-sm text-[11px] text-gray-300 px-2.5 py-1 rounded-md border border-gray-700/60 pointer-events-none">
                        🖱️ ڕابکێشە بۆ جووڵاندن | 🖲️ سکڕۆڵی ماوس بۆ زووم
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="flex items-center justify-between px-4 py-2 border-t border-gray-800 bg-gray-950/80 text-xs text-gray-400" dir="rtl">
                    <span>💡 کلیک بکە و ڕایبکێشە بۆ هەموو لایەک، بە ماوس سکڕۆڵ یان دوگمەی (+) و (-) زووم بکە.</span>
                    <button 
                        type="button" 
                        @click="closeImageModal"
                        class="px-3 py-1 bg-gray-800 hover:bg-gray-700 text-gray-200 font-medium rounded-md transition"
                    >
                        داخستن (Esc)
                    </button>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal (Modern Dialog) -->
        <div 
            v-if="showDeleteModal" 
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 animate-fade-in"
            @click.self="cancelDeleteImage"
        >
            <div class="relative bg-white rounded-2xl shadow-2xl max-w-md w-full overflow-hidden transform transition-all border border-red-100" dir="rtl">
                <!-- Top Warning Accent -->
                <div class="h-2 bg-gradient-to-r from-red-500 to-rose-600"></div>

                <div class="p-5 sm:p-6">
                    <!-- Icon & Title -->
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center shrink-0 text-2xl shadow-inner">
                            🗑️
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-bold text-gray-900">سڕینەوەی وێنەی خشتەی وانەکان</h3>
                            <p class="text-xs sm:text-sm text-gray-500 mt-1 leading-relaxed">
                                ئایا دڵنیایت لە سڕینەوەی ئەم وێنەیە؟ وێنەکە بە تەواوی لە سیستەم و کۆگای سەرڤەر دەسڕدرێتەوە و ناگەڕێتەوە.
                            </p>
                        </div>
                    </div>

                    <!-- Small Thumbnail Preview of What's being deleted -->
                    <div v-if="timetableImage" class="mt-4 p-2 bg-gray-50 rounded-lg border border-gray-200 flex items-center gap-3">
                        <img :src="timetableImage" alt="خشتە" class="w-12 h-12 object-cover rounded border bg-white" />
                        <div class="text-xs text-gray-600 truncate">
                            <span class="font-semibold block text-gray-800">وێنەی خشتەی ئێستا</span>
                            <span>ئامادەیە بۆ سڕینەوە</span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="mt-6 flex items-center justify-end gap-3 pt-3 border-t">
                        <button
                            type="button"
                            @click="cancelDeleteImage"
                            :disabled="isUploading"
                            class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs sm:text-sm font-semibold rounded-lg transition active:scale-95 disabled:opacity-50"
                        >
                            پاشگەزبوونەوە
                        </button>
                        <button
                            type="button"
                            @click="executeDeleteImage"
                            :disabled="isUploading"
                            class="px-4 py-2 bg-gradient-to-r from-red-600 to-rose-600 hover:from-red-700 hover:to-rose-700 text-white text-xs sm:text-sm font-semibold rounded-lg shadow-md transition active:scale-95 flex items-center gap-2 disabled:opacity-50"
                        >
                            <span v-if="isUploading" class="animate-spin text-sm">⏳</span>
                            <span v-else>🗑️</span>
                            <span>بەڵێ، بیسڕەوە</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
@media print {
    .no-print {
        display: none !important;
    }
}
</style>
