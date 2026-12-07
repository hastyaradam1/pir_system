<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Inertia } from '@inertiajs/inertia';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

// Props
const props = defineProps({
    types: Array, // all types (no pagination)
});

// Form
const form = useForm({
    receipt_number: '',
    expenses_type_id: '',
    new_type_name: '',
    description: '',
    location: '',
    customer: '',
    amount: '',
    expense_date: new Date().toISOString().slice(0, 10),
});
const localTypes = ref([...props.types]);
const dropdownOpen = ref(false);
const editingType = ref(null);
const editTypeName = ref('');
const selectedTypeName = ref('');
const searchQuery = ref('');

// Filtered types based on search query
const filteredTypes = computed(() => {
    if (!searchQuery.value.trim()) return localTypes.value;
    const q = searchQuery.value.trim().toLowerCase();
    return localTypes.value.filter((t) => t.name.toLowerCase().includes(q));
});

// Delete modal
const showDeleteModal = ref(false);
const typeToDelete = ref(null);

// Flash messages
const page = usePage();
watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.errors) toast.error(flash.errors);
    },
    { deep: true, immediate: true },
);

// Amount formatting
function formatNumberWithCommas(value) {
    return value.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}
function cleanNumber(value) {
    return value.replace(/,/g, '');
}
function handleAmountInput(e) {
    let clean = cleanNumber(e.target.value).replace(/\D/g, '');
    form.amount = formatNumberWithCommas(clean);
}
function prepareSubmit() {
    form.amount = cleanNumber(form.amount);
}

// Expense Type Operations
function addNewType() {
    if (!form.new_type_name.trim()) return;
    Inertia.post(route('expenses.types.store'), { name: form.new_type_name });
    form.new_type_name = '';
    dropdownOpen.value = false;
}

function startEdit(type) {
    editingType.value = type.id;
    editTypeName.value = type.name;
}

function saveEdit(type) {
    Inertia.put(route('expenses.types.update', type.id), { name: editTypeName.value });
    editingType.value = null;
    editTypeName.value = '';
}

function cancelEdit() {
    editingType.value = null;
    editTypeName.value = '';
}

function confirmDelete(type) {
    typeToDelete.value = type;
    showDeleteModal.value = true;
}

function deleteTypeConfirmed() {
    if (!typeToDelete.value) return;
    Inertia.delete(route('expenses.types.destroy', typeToDelete.value.id));
    showDeleteModal.value = false;
    typeToDelete.value = null;
}

function closeModal() {
    showDeleteModal.value = false;
    typeToDelete.value = null;
}

function selectType(type) {
    form.expenses_type_id = type.id;
    selectedTypeName.value = type.name;
    searchQuery.value = '';
    dropdownOpen.value = false;
}
</script>

<template>
    <Layout>
        <div class="container mx-auto px-4 py-4" dir="rtl">
            <!-- Header -->
            <div class="mb-6 flex flex-row items-start justify-between gap-2  md:items-center">
                <h2 class="text-xl md:text-2xl font-bold">زیادکردنی خەرجی نوێ</h2>
                <Link :href="route('expenses.index')"
                    class="rounded bg-gray-600 px-4 py-2 text-white transition hover:bg-gray-700">↩️</Link>
            </div>

            <!-- Form -->
            <form @submit.prevent="
                prepareSubmit();
            form.post(route('expenses.store'));
            " class="flex flex-col gap-4 rounded-lg bg-white p-6 shadow">
                <!-- Row 1: Receipt & Amount -->
                <div class="flex flex-col gap-4 md:flex-row">

                    <div class="flex-1">
                        <label class="mb-1 block">جۆری خەرجی:</label>
                        <div class="flex cursor-pointer items-center justify-between rounded border-2 px-2 py-1"
                            @click="dropdownOpen = !dropdownOpen">
                            <span>{{ selectedTypeName || '-- هەڵبژێرە --' }}</span>
                            <span>▾</span>
                        </div>

                        <!-- Dropdown panel -->
                        <div v-if="dropdownOpen"
                            class="absolute z-10 mt-1 max-h-60  overflow-auto rounded border-2 bg-white shadow md:w-1/3">
                            <!-- Search input -->
                            <div class="sticky top-0 bg-white p-2 border-b">
                                <input v-model="searchQuery" type="text" placeholder="گەڕان..." class="w-full rounded border-2 px-2 py-1 text-sm" @click.stop />
                            </div>
                            <!-- List of types -->
                            <div v-for="type in filteredTypes" :key="type.id"
                                class="flex items-center justify-between px-2 py-1 hover:bg-gray-100">
                                <div class="flex-1 cursor-pointer" @click="selectType(type)">
                                    {{ type.name }}
                                </div>
                                <div class="flex gap-1 p-2 ">
                                    <template v-if="editingType === type.id">
                                        <input v-model="editTypeName" class="w-80 rounded border-2 p-1" />
                                        <button type="button" @click="saveEdit(type)"
                                            class="mr-2 mb-1 rounded bg-blue-600 p-1 text-xs text-white">
                                            💾
                                        </button>
                                        <button type="button" @click="cancelEdit"
                                            class="mr-2 mb-2 rounded bg-gray-400 p-1 text-xs text-white">
                                            ❌
                                        </button>
                                    </template>
                                    <template v-else>
                                        <button type="button" @click.stop="startEdit(type)"
                                            class="mr-2 mb-1 rounded bg-yellow-500 p-1 text-xs text-white">
                                            ✏️
                                        </button>
                                        <button type="button" @click.stop="confirmDelete(type)"
                                            class="mr-2 mb-1 rounded bg-red-600 p-1 text-xs text-white">
                                            🗑️
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <!-- Add new type -->
                            <div class="flex gap-1 border-2-t p-2">
                                <input v-model="form.new_type_name" placeholder="جۆری نوێ"
                                    class="flex-1 rounded border-2 px-1 py-0.5" />
                                <button type="button" @click="addNewType"
                                    class="rounded bg-green-400 px-2 text-xs text-white">➕</button>
                            </div>
                        </div>
                    </div>
                    <div class="flex-1">
                        <label class="mb-1 block">ژماره‌ی پسووڵە:</label>
                        <input v-model="form.receipt_number" type="text" class="w-1/2 rounded border-2 px-2 py-1" />
                    </div>
                </div>

                <!-- Row 2: Expense Type & Date -->
                <div class="relative flex flex-col gap-4 md:flex-row">
                    <div class="flex-1">
                        <label class="mb-1 block">بڕی خەرجی:</label>
                        <input v-model="form.amount" @input="handleAmountInput" type="text"
                            class="w-full rounded border-2 px-2 py-1" />
                    </div>
                    <div class="flex-1">
                        <label class="mb-1 block">ناونیشان:</label>
                        <input v-model="form.location" type="text" class="w-full rounded border-2 px-2 py-1" />
                    </div>
                    <div class="flex-1">
                        <label class="mb-1 block">کڕیار:</label>
                        <input v-model="form.customer" type="text" class="w-full rounded border-2 px-2 py-1" />
                    </div>

                    <div class="flex-1">
                        <label class="mb-1 block">بەروار:</label>
                        <input type="date" v-model="form.expense_date"class="w-full rounded flex justify-center border-2 px-2 py-1" />
                    </div>
                </div>

                <!-- Description -->
                <div>
                    <label class="mb-1 block">تێبینی:</label>
                    <textarea v-model="form.description" rows="4" class="w-full rounded border-2 px-2 py-1"></textarea>
                </div>

                <!-- Submit -->
                <div class="flex justify-center">
                    <button type="submit"
                        class="rounded bg-blue-600 px-4 py-2 text-white transition hover:bg-blue-700">💾
                        تۆمارکردن</button>
                </div>
            </form>

            <!-- Delete Modal -->
            <div v-if="showDeleteModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="w-full max-w-md rounded-lg bg-blue-100 p-6 shadow-lg" dir="rtl">
                    <h2 class="mb-4 text-lg font-semibold">دڵنیاکردنەوەی سڕینەوە</h2>
                    <p class="mb-4">ئایا دڵنیای کە دەتەوێت ئەم جۆرە بسڕیتەوە؟</p>
                    <div class="flex justify-end gap-2">
                        <button @click="closeModal"
                            class="rounded bg-gray-300 px-4 py-2 hover:bg-gray-400">پاشگەزبوونەوە</button>
                        <button @click="deleteTypeConfirmed"
                            class="rounded bg-red-600 px-4 py-2 text-white hover:bg-red-700">سڕینەوە</button>
                    </div>
                </div>
            </div>
        </div>
    </Layout>
</template>

<style scoped>
@media (max-width: 768px) {

    input,
    textarea {
        width: 100% !important;
    }
}
</style>
