<script setup>
import { ref, onMounted } from 'vue'
import { router, usePage,Link} from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'


const props = defineProps({
    students: Object,
    grades: Array,
    filters: Object,
    permissions: Object,
    userRole: String
})

const page = usePage()

onMounted(() => {
    if (page.props.flash?.success) toast.success(page.props.flash.success)
    if (page.props.flash?.error) toast.error(page.props.flash.error)
})

// Confirmation Modal
const showModal = ref(false)
const modalData = ref({
    studentId: null,
    field: '',
    value: false,
    studentName: '',
    isToggleAll: false
})

// Filters
const filters = ref({
    search: props.filters.search || '',
    class_id: props.filters.class_id || '',
    group: props.filters.group || '',
    allow_show_result: props.filters.allow_show_result || '',
    library_status: props.filters.library_status || '',
    accounting_status: props.filters.accounting_status || ''
})

const resetFilters = () => {
    filters.value = {
        search: '',
        class_id: '',
        group: '',
        allow_show_result: '',
        library_status: '',
        accounting_status: ''
    }
    submitFilters()
}

const submitFilters = () => {
    router.get(route('student.status'), filters.value, {
        preserveState: true,
        preserveScroll: true
    })
}

// Open confirmation modal
const confirmToggle = (studentId, field, currentValue, studentName = '') => {
    modalData.value = {
        studentId,
        field,
        value: !currentValue,
        studentName,
        isToggleAll: false
    }
    showModal.value = true
}

// Open confirmation modal for toggle all
const confirmToggleAll = (field, value) => {
    modalData.value = {
        studentId: null,
        field,
        value,
        studentName: '',
        isToggleAll: true
    }
    showModal.value = true
}

// Execute toggle after confirmation
const executeToggle = () => {
    if (modalData.value.isToggleAll) {
        // Toggle all
        router.post(route('student-status.toggle-all'), {
            field: modalData.value.field,
            value: modalData.value.value,
            filters: props.filters
        }, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('دۆخ بە سەرکەوتوویی نوێکرایەوە')
                showModal.value = false
            }
        })
    } else {
        // Toggle individual
        let routeName = 'student-status.toggle'
        let data = { field: modalData.value.field, value: modalData.value.value }

        // Determine route based on role and field
        if (props.userRole === 'Library' && modalData.value.field === 'library_status') {
            routeName = 'student-status.toggle-library'
            data = { value: modalData.value.value }
        } else if (props.userRole === 'Accountant' && modalData.value.field === 'accounting_status') {
            routeName = 'student-status.toggle-accounting'
            data = { value: modalData.value.value }
        }

        router.post(route(routeName, modalData.value.studentId), data, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('دۆخ بە سەرکەوتوویی نوێکرایەوە')
                showModal.value = false
            }
        })
    }
}

const cancelToggle = () => {
    showModal.value = false
}

const getFieldLabel = (field) => {
    const labels = {
        'allow_show_result': 'فیدباک',
        'library_status': 'کتێبخانە',
        'accounting_status': 'ژمێریاری'
    }
    return labels[field] || ''
}

const getGroupLabel = (group) => {
    const labels = {
        'A': 'گرووپی A',
        'B': 'گرووپی B',
        'C': 'گرووپی C',
        'D': 'گرووپی D'
    }
    return labels[group] || '-'
}
</script>

<template>
    <AppLayout>
        <div class="container mx-auto px-2 md:px-4 py-2" dir="rtl">

            <!-- Confirmation Modal -->
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center  bg-opacity-50">
                <div class="bg-white rounded-lg shadow-xl p-6 max-w-md w-full mx-4" @click.stop>
                    <div class="text-center">
                        <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-yellow-100 mb-4">
                            <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">دڵنیایت؟</h3>
                        <div class="text-sm text-gray-600 mb-6">
                            <p v-if="modalData.isToggleAll">
                                دەتەوێت دۆخی <span class="font-bold text-blue-600">{{ getFieldLabel(modalData.field) }}</span>
                                بۆ هەموو خوێندکارانی فلتەرکراو 
                                <span class="font-bold" :class="modalData.value ? 'text-green-600' : 'text-red-600'">
                                    {{ modalData.value ? 'چالاک بکەیت' : 'ناچالاک بکەیت' }}؟
                                </span>
                            </p>
                            <p v-else>
                                دەتەوێت دۆخی <span class="font-bold text-blue-600">{{ getFieldLabel(modalData.field) }}</span>
                                بۆ خوێندکاری <span class="font-bold"> ({{ modalData.studentName }}) </span>
                                <span class="font-bold" :class="modalData.value ? 'text-green-600' : 'text-red-600'">
                                    {{ modalData.value ? 'چالاک بکەیت' : 'ناچالاک بکەیت' }}؟
                                </span>
                            </p>
                        </div>
                        <div class="flex gap-3 justify-center">
                            <button @click="executeToggle"
                                class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 font-bold">
                                بەڵێ
                            </button>
                            <button @click="cancelToggle"
                                class="px-6 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 font-bold">
                                نەخێر
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-2 gap-2">
                <h2 class="text-xl md:text-2xl font-bold">👥 بەڕێوەبردنی دۆخی خوێندکاران</h2>
            </div>

            <!-- Filters -->
            <form @submit.prevent="submitFilters"
                class="bg-white p-2 rounded shadow mb-2 flex flex-wrap gap-2 items-end">
                <input v-model="filters.search" type="text" placeholder="گەڕان بەپێی ناو یان سڕیاڵ..."
                    class="border rounded px-2 py-2 w-full sm:w-48" />

                <select v-model="filters.class_id" class="border rounded px-2 py-2 w-full sm:w-36">
                    <option value="">هەموو پۆلەکان</option>
                    <option v-for="grade in grades" :key="grade.id" :value="grade.id">
                        {{ grade.class_name }}
                    </option>
                </select>

                <select v-model="filters.group" class="border rounded px-2 py-2 w-full sm:w-36">
                    <option value="">گرووپ هەڵبژێرە</option>
                    <option value="A">گرووپی A</option>
                    <option value="B">گرووپی B</option>
                    <option value="C">گرووپی C</option>
                    <option value="D">گرووپی D</option>
                </select>

                <select v-if="permissions.canToggleResult" v-model="filters.allow_show_result"
                    class="border rounded px-2 py-2 w-full sm:w-36">
                    <option value="">دۆخی فیدباک</option>
                    <option value="1" class="text-green-800">✓ چالاک</option>
                    <option value="0" class="text-red-800">✗ ناچالاک</option>
                </select>

                <select v-if="permissions.canToggleLibrary" v-model="filters.library_status"
                    class="border rounded px-2 py-2 w-full sm:w-36">
                    <option value="">دۆخی کتێبخانە</option>
                    <option value="1" class="text-green-800">✓ چالاک</option>
                    <option value="0" class="text-red-800">✗ ناچالاک</option>
                </select>

                <select v-if="permissions.canToggleAccounting" v-model="filters.accounting_status"
                    class="border rounded px-2 py-2 w-full sm:w-36">
                    <option value="">دۆخی ژمێریاری</option>
                    <option value="1" class="text-green-800">✓ چالاک</option>
                    <option value="0" class="text-red-800">✗ ناچالاک</option>
                </select>

                <button type="submit"
                    class="bg-blue-600 text-white px-2 py-2 rounded hover:bg-blue-700 w-full sm:w-auto">
                    فلتەرکردن
                </button>

                <button type="button" @click="resetFilters"
                    class="bg-gray-600 text-white px-2 py-2 rounded hover:bg-gray-700 w-full sm:w-auto">
                    ڕێکخستنەوە
                </button>
            </form>

            <!-- Desktop Table -->
            <div class="hidden md:block overflow-x-auto bg-white rounded shadow">
                <table class="w-full border text-sm">
                    <thead>
                        <tr class="bg-blue-100 text-center">
                            <th class="border px-2 py-1">#</th>
                            <th class="border px-2 py-1 text-right">👤 ناو</th>
                            <th class="border px-2 py-1">سڕیاڵ</th>
                            <th class="border px-2 py-1">🏫 پۆل</th>
                            <th class="border px-2 py-1">👥 گرووپ</th>

                            <!-- Feedback Header with Toggle All -->
                            <th v-if="permissions.canToggleResult" class="border px-2 py-3">
                                <div class="flex flex-col items-center gap-2">
                                    <span class="font-bold text-md">📊 فیدباک</span>
                                    <label class="relative inline-flex items-center cursor-pointer"
                                        title="چالاک/ناچالاککردنی هەموو">
                                        <input type="checkbox" class="sr-only peer"
                                            @change="confirmToggleAll('allow_show_result', $event.target.checked)">
                                        <div
                                            class="w-11 h-6 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600">
                                        </div>
                                    </label>
                                </div>
                            </th>

                            <!-- Library Header with Toggle All -->
                            <th v-if="permissions.canToggleLibrary" class="border px-2 py-3">
                                <div class="flex flex-col items-center gap-2">
                                    <span class="font-bold text-md">📚 کتێبخانە</span>
                                    <label class="relative inline-flex items-center cursor-pointer"
                                        title="چالاک/ناچالاککردنی هەموو">
                                        <input type="checkbox" class="sr-only peer"
                                            @change="confirmToggleAll('library_status', $event.target.checked)">
                                        <div
                                            class="w-11 h-6 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600">
                                        </div>
                                    </label>
                                </div>
                            </th>

                            <!-- Accounting Header with Toggle All -->
                            <th v-if="permissions.canToggleAccounting" class="border px-2 py-3">
                                <div class="flex flex-col items-center gap-2">
                                    <span class="font-bold text-md">💰 ژمێریاری</span>
                                    <label class="relative inline-flex items-center cursor-pointer"
                                        title="چالاک/ناچالاککردنی هەموو">
                                        <input type="checkbox" class="sr-only peer"
                                            @change="confirmToggleAll('accounting_status', $event.target.checked)">
                                        <div
                                            class="w-11 h-6 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600">
                                        </div>
                                    </label>
                                </div>
                            </th>
                        </tr>
                    </thead>

                    <tbody class="text-center">
                        <tr v-for="(s, index) in students.data" :key="s.id" class="hover:bg-gray-50">
                            <td class="border px-2 py-1">{{ index + 1 }}</td>
                            <td class="border px-2 py-1 text-right">
                                <div>{{ s.name }}</div>
                                <div class="text-xs text-gray-500">{{ s.user?.email }}</div>
                            </td>
                            <td class="border px-2 py-1">{{ s.serial_number }}</td>
                            <td class="border px-2 py-1">{{ s.class?.class_name || '-' }}</td>
                            <td class="border px-2 py-1">{{ getGroupLabel(s.group) }}</td>

                            <!-- Allow Show Result Toggle -->
                            <td v-if="permissions.canToggleResult" class="border px-2 py-1">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" :checked="s.allow_show_result"
                                        @change="confirmToggle(s.id, 'allow_show_result', s.allow_show_result, s.name)"
                                        class="sr-only peer">
                                    <div
                                        class="w-11 h-6 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600">
                                    </div>
                                    <span class="ms-3 text-xs font-medium"
                                        :class="s.allow_show_result ? 'text-green-600' : 'text-red-600'">
                                        {{ s.allow_show_result ? '✓' : '✗' }}
                                    </span>
                                </label>
                            </td>

                            <!-- Library Status Toggle -->
                            <td v-if="permissions.canToggleLibrary" class="border px-2 py-1">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" :checked="s.library_status"
                                        @change="confirmToggle(s.id, 'library_status', s.library_status, s.name)"
                                        class="sr-only peer">
                                    <div
                                        class="w-11 h-6 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600">
                                    </div>
                                    <span class="ms-3 text-xs font-medium"
                                        :class="s.library_status ? 'text-green-600' : 'text-red-600'">
                                        {{ s.library_status ? '✓' : '✗' }}
                                    </span>
                                </label>
                            </td>

                            <!-- Accounting Status Toggle -->
                            <td v-if="permissions.canToggleAccounting" class="border px-2 py-1">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" :checked="s.accounting_status"
                                        @change="confirmToggle(s.id, 'accounting_status', s.accounting_status, s.name)"
                                        class="sr-only peer">
                                    <div
                                        class="w-11 h-6 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600">
                                    </div>
                                    <span class="ms-3 text-xs font-medium"
                                        :class="s.accounting_status ? 'text-green-600' : 'text-red-600'">
                                        {{ s.accounting_status ? '✓' : '✗' }}
                                    </span>
                                </label>
                            </td>
                        </tr>

                        <tr v-if="students.data.length === 0">
                            <td :colspan="5 + (permissions.canToggleResult ? 1 : 0) + (permissions.canToggleLibrary ? 1 : 0) + (permissions.canToggleAccounting ? 1 : 0)"
                                class="py-4 text-gray-500">
                                هیچ خوێندکارێک نەدۆزرایەوە
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Cards -->
            <div class="md:hidden flex flex-col gap-2">
                <div v-for="(s, index) in students.data" :key="s.id"
                    class="bg-white rounded shadow p-3 flex flex-col gap-2">
                    <div class="flex justify-between items-center">
                        <span class="font-bold text-right">{{ s.name }}</span>
                        <span class="bg-gray-100 px-2 py-1 rounded text-xs">{{ index + 1 }}</span>
                    </div>
                    <div class="text-xs text-gray-500">{{ s.user?.email }}</div>
                    <div class="text-sm">سڕیاڵ: {{ s.serial_number }}</div>
                    <div class="text-sm">🏫 {{ s.class?.class_name || '-' }}</div>
                    <div class="text-sm">👥 {{ getGroupLabel(s.group) }}</div>

                    <div class="border-t pt-2 mt-2 space-y-2">
                        <!-- Allow Show Result -->
                        <div v-if="permissions.canToggleResult" class="flex items-center justify-between">
                            <span class="text-sm font-semibold">📊 فیدباک:</span>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" :checked="s.allow_show_result"
                                    @change="confirmToggle(s.id, 'allow_show_result', s.allow_show_result, s.name)"
                                    class="sr-only peer">
                                <div
                                    class="w-11 h-6 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600">
                                </div>
                                <span class="ms-3 text-xs font-bold"
                                    :class="s.allow_show_result ? 'text-green-600' : 'text-red-600'">
                                    {{ s.allow_show_result ? '✓ چالاک' : '✗ ناچالاک' }}
                                </span>
                            </label>
                        </div>

                        <!-- Library Status -->
                        <div v-if="permissions.canToggleLibrary" class="flex items-center justify-between">
                            <span class="text-sm font-semibold">📚 کتێبخانە:</span>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" :checked="s.library_status"
                                    @change="confirmToggle(s.id, 'library_status', s.library_status, s.name)"
                                    class="sr-only peer">
                                <div
                                    class="w-11 h-6 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600">
                                </div>
                                <span class="ms-3 text-xs font-bold"
                                    :class="s.library_status ? 'text-green-600' : 'text-red-600'">
                                    {{ s.library_status ? '✓ چالاک' : '✗ ناچالاک' }}
                                </span>
                            </label>
                        </div>

                        <!-- Accounting Status -->
                        <div v-if="permissions.canToggleAccounting" class="flex items-center justify-between">
                            <span class="text-sm font-semibold">💰 ژمێریاری:</span>
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" :checked="s.accounting_status"
                                    @change="confirmToggle(s.id, 'accounting_status', s.accounting_status, s.name)"
                                    class="sr-only peer">
                                <div
                                    class="w-11 h-6 bg-gray-300 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600">
                                </div>
                                <span class="ms-3 text-xs font-bold"
                                    :class="s.accounting_status ? 'text-green-600' : 'text-red-600'">
                                    {{ s.accounting_status ? '✓ چالاک' : '✗ ناچالاک' }}
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <div v-if="students.data.length === 0" class="py-4 text-center text-gray-500">
                    هیچ خوێندکارێک نەدۆزرایەوە
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="students.links" class="mt-4 flex justify-center gap-2 flex-wrap">
                <a v-for="link in students.links" :key="link.label" :href="link.url" v-html="link.label" :class="[
                    'px-3 py-2 rounded text-sm',
                    link.active ? 'bg-blue-600 text-white font-bold' : 'bg-gray-200 text-gray-700 hover:bg-gray-300',
                    !link.url ? 'opacity-50 cursor-not-allowed' : ''
                ]"></a>
            </div>

        </div>
    </AppLayout>
</template>

<style scoped>
/* Toggle Switch Styles */
.peer:checked~div {
    background-color: #16a34a;
}

.peer:focus~div {
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.5);
}
</style>
