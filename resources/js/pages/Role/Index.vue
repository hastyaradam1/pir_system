<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { useForm } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';
import { route } from 'ziggy-js';

const props = defineProps({
  roles: Array,
  successMessage: String,
  errorMessage: String,
});

const form = useForm();
const showDeleteModal = ref(false);
const roleToDelete = ref(null);

const page = usePage();
onMounted(() => {
  if (page.props.flash?.success) {
    toast.success(page.props.flash.success)
  }
  if (page.props.flash?.errors) {
    toast.error(page.props.flash.errors)
  }
})

const openDeleteModal = (role) => {
  if (role.name === 'admin') return; // prevent admin deletion
  roleToDelete.value = role;
  showDeleteModal.value = true;
};

const closeModal = () => {
  roleToDelete.value = null;
  showDeleteModal.value = false;
};

const deleteRole = () => {
  if (!roleToDelete.value) return;

  form.delete(route('role.destroy', roleToDelete.value.id));
  showDeleteModal.value = false;
};
</script>

<template>
  <Layout>
    <div class="roles-permissions container mx-auto p-4" dir="rtl">
      <!-- Header -->
      <div class="flex flex-wrap items-center justify-between my-4">
        <h2 class="text-gray-700 text-lg md:text-2xl uppercase font-bold">
          ڕۆڵەکان &amp; ڕێگەپێدان
        </h2>

        <div class="flex flex-wrap items-center gap-2">
          <!-- Create Role -->
          <Link
            :href="route('role.create')"
            class="bg-green-700 ml-3 text-white text-sm uppercase py-2 px-4 flex items-center rounded"
          >
            <span class="ml-2"> ➕ </span>
            <span class="text-md font-semibold">ڕۆڵەکان</span>
          </Link>

          <!-- Create Permission -->
          <Link
            :href="route('permission.create')"
            class="bg-gray-700 text-white text-sm uppercase py-2 px-4 flex items-center rounded"
          >
            <span class="ml-2">🔑</span>
            <span class="text-md font-semibold">ڕێگەپێدان</span>
          </Link>
        </div>
      </div>

      <!-- Table -->
      <div class="mt-8 bg-white rounded border border-gray-300 overflow-hidden">
        <!-- Head -->
        <div class="flex flex-wrap bg-gray-600 text-white uppercase text-sm font-semibold p-3">
          <div class="w-full md:w-3/12 px-2">ڕۆڵەکان</div>
          <div class="w-full md:w-6/12 px-2">ڕێگەپێدان</div>
          <div class="w-full md:w-3/12 px-2 text-center">کردارەکان</div>
        </div>

        <!-- Roles -->
        <div
          v-for="role in roles"
          :key="role.id"
          class="flex flex-wrap text-gray-700 border-t border-gray-300 p-3"
        >
          <div class="w-full md:w-3/12 px-2 font-semibold text-gray-600">
            {{ role.name }}
          </div>

          <div class="w-full md:w-6/12 px-2 flex flex-wrap gap-1">
            <span
              v-for="permission in role.permissions"
              :key="permission.id"
              class="bg-gray-200 text-sm px-2 border rounded-full"
            >
              {{ permission.name }}
            </span>
          </div>

          <div class="w-full md:w-3/12 text-sm px-2 text-right flex gap-2 justify-center">
            <Link :href="route('role.edit', role.id)" class="bg-green-600 px-1 py-1 rounded-lg text-white text-md">
              ✏️
            </Link>
            <button 
              v-if="role.name !== 'Admin'"
              @click="openDeleteModal(role)"
              class="bg-red-600 px-1 py-1 rounded-lg text-white text-md"
            >
              🗑️
            </button>
          </div>
        </div>
      </div>

      <!-- Delete Modal -->
      <div v-if="showDeleteModal"
           class="fixed inset-0 flex items-center justify-center  bg-opacity-50 p-4">
        <div class="bg-blue-100  rounded-lg shadow-lg p-6 w-full max-w-md" dir="rtl">
          <h2 class="text-lg font-semibold mb-4">دڵنیاکردنەوەی سڕینەوە</h2>
          <p class="mb-4">ئایا دڵنیای کە دەتەوێت ڕۆڵەکە بسڕیتەوە؟</p>
          <div class="flex justify-end gap-2">
            <button @click="closeModal" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">پاشگەزبوونەوە</button>
            <button @click="deleteRole" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">سڕینەوە</button>
          </div>
        </div>
      </div>

    </div>
  </Layout>
</template>
