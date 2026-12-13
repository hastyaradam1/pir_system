<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ref, nextTick } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

const props = defineProps({
  student: Object,
  years_educations: Number,
  totalAmount: Number,
  totalPaid: Number,
  totalLoan: Number,
});

const showPhoneModal = ref(false);
const phoneInputRef = ref(null);

const phoneForm = useForm({
  phone_number: '',
});

function openPhoneModal() {
  phoneForm.clearErrors();
  phoneForm.phone_number = props.student?.phone_number ?? '';
  showPhoneModal.value = true;
  nextTick(() => {
    phoneInputRef.value?.focus();
  });
}

function closePhoneModal() {
  showPhoneModal.value = false;
  phoneForm.clearErrors();
}

function savePhone() {
  phoneForm.put(route('student_fees.update_phone', props.student.id), {
    preserveScroll: true,
    onSuccess: () => {
      showPhoneModal.value = false;
      toast.success('ژمارەی مۆبایل بە سەرکەوتوویی تۆمارکرا');
    },
    onError: () => {
      toast.error('هەڵەیەک ڕوویدا لە نوێکردنەوەی ژمارەی مۆبایل');
    },
  });
}
</script>

<template>
  <Layout>
    <div class="container mx-auto p-4" dir="rtl">
      <!-- Page Header -->
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-xl sm:text-2xl md:text-3xl font-bold">زانیاری قیستی خوێندکار</h2>
        <Link
          :href="route('student_fees.index')"
          class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition text-sm sm:text-base"
        >
          ↩️ 
        </Link>
      </div>

      <!-- 👨‍🎓 Desktop Student Info Card -->
      <div class="hidden sm:block bg-white shadow-md rounded-lg p-6 mb-8 mx-auto" dir="rtl">
        <h2 class="text-lg sm:text-xl md:text-2xl font-bold text-gray-800 mb-6 flex items-center gap-2">
          👨‍🎓 زانیاری قوتابی
        </h2>
        <div class="flex flex-wrap gap-y-4 text-gray-700 text-sm sm:text-base md:text-lg">
          <div class="w-full my-2 sm:w-1/4"><strong>🧍‍♂️ ناو:</strong> {{ student.name }}</div>
          <div class="w-full my-2 sm:w-1/4"><strong>🏫 پۆل:</strong> {{ student.class?.class_name ?? 'N/A' }}</div>
          
          <div class="w-full my-2 sm:w-1/4">
            <strong>⚧️ ڕەگەز:</strong>
            <span v-if="student.gender === 'male'">نێر</span>
            <span v-else-if="student.gender === 'female'">مێ</span>
            <span v-else>نەناسراو</span>
          </div>
          <div class="w-full my-2 sm:w-1/4"><strong>👥 گرووپ:</strong> {{ student.group ?? 'N/A' }}</div>
          <div
            class="w-full my-2 sm:w-1/3 cursor-pointer select-none rounded px-1 py-0.5 hover:bg-blue-50 transition"
            title="دوو جار کلیک بکە بۆ گۆڕین یان زیادکردنی ژمارەی مۆبایل"
            @dblclick="openPhoneModal"
          >
            <strong>📞 ژمارەی مۆبایل:</strong>
            <span class="mr-1 inline-block font-medium text-gray-800" dir="ltr">
              {{ student.phone_number || 'نییە' }}
            </span>
          </div>
          <div class="w-full my-2 sm:w-1/3"><strong>📊 کۆی پارەی {{ years_educations }} ساڵی خوێندن:</strong> <span class="text-blue-600 font-semibold">{{ totalAmount.toLocaleString() }}</span> دینار</div>
          <div class="w-full my-2 sm:w-1/3"><strong>💰 کۆی پارەی وەرگیراو:</strong> <span class="text-green-600 font-semibold">{{ totalPaid.toLocaleString() }}</span> دینار</div>
          <div class="w-full my-2 sm:w-1/3"><strong>💸 کۆی قەرز:</strong> <span class="text-red-600 font-semibold">{{ totalLoan.toLocaleString() }}</span> دینار</div>
        </div>
      </div>

      <!-- 👨‍🎓 Mobile Student Info Card -->
      <div class="block sm:hidden bg-white shadow-md rounded-lg p-4 mb-6 mx-auto" dir="rtl">
        <h2 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
          👨‍🎓 زانیاری قوتابی
        </h2>
        <div class="flex flex-col gap-2 text-gray-700 text-sm">
          <div><strong>🧍‍♂️ ناو:</strong> {{ student.name }}</div>
          <div><strong>🏫 پۆل:</strong> {{ student.class?.class_name ?? 'N/A' }}</div>
          <div>
            <strong>⚧️ ڕەگەز:</strong>
            <span v-if="student.gender === 'male'">نێر</span>
            <span v-else-if="student.gender === 'female'">مێ</span>
            <span v-else>نەناسراو</span>
          </div>
          <div><strong>👥 گرووپ:</strong> {{ student.group ?? 'N/A' }}</div>
          <div
            class="cursor-pointer select-none rounded py-0.5 hover:bg-blue-50 transition"
            title="دوو جار کلیک بکە بۆ گۆڕین یان زیادکردنی ژمارەی مۆبایل"
            @dblclick="openPhoneModal"
          >
            <strong>📞 ژمارەی مۆبایل:</strong>
            <span class="mr-1 inline-block font-medium text-gray-800" dir="ltr">
              {{ student.phone_number || 'نییە' }}
            </span>
          </div>
          <div><strong>📊 کۆی پارەی {{ years_educations }} ساڵی خوێندن:</strong> <span class="text-blue-600 font-semibold">{{ totalAmount.toLocaleString() }}</span> دینار</div>
          <div><strong>💰 کۆی پارەی وەرگیراو:</strong> <span class="text-green-600 font-semibold">{{ totalPaid.toLocaleString() }}</span> دینار</div>
          <div><strong>💸 کۆی قەرز:</strong> <span class="text-red-600 font-semibold">{{ totalLoan.toLocaleString() }}</span> دینار</div>
        </div>
      </div>

     <!-- 💰 Fee Details (Desktop + Mobile) -->
<div class="bg-white shadow-md rounded-lg p-4">
  <h3 class="text-lg sm:text-xl md:text-2xl font-bold text-gray-800 mb-4">
    💰 زانیاری پارەدانەکان
  </h3>

  <!-- Desktop Table -->
  <div class="hidden md:block overflow-x-auto">
    <table v-if="student.fees && student.fees.length"
      class="min-w-full border border-gray-300 text-gray-700 text-sm md:text-base"
      dir="rtl">
      <thead class="bg-gray-100">
        <tr>
          <th class="border px-3 py-2 text-center">📅 پسووڵەی خوێندن</th>
          <th class="border px-3 py-2 text-center">📅 ساڵی خوێندنی</th>
          <th class="border px-3 py-2 text-center">💵 کۆی پارە</th>
          <th class="border px-3 py-2 text-center">✅ پارەی دراو</th>
          <th class="border px-3 py-2 text-center">🧾 بڕی ماوە</th>
          <th class="border px-3 py-2 text-center">📋 لیستی پارەدان</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="fee in student.fees" :key="fee.id" class="border-b hover:bg-gray-50">
          <td class="border px-3 py-2 text-center">قۆناغی {{ fee.school_year }}</td>
          <td class="border px-3 py-2 text-center">{{ fee.education_year }}</td>
          <td class="border px-3 py-2 text-center">{{ Number(fee.amount).toLocaleString() }} دینار</td>
          <td class="border px-3 py-2 text-center">{{ Number(fee.paid_amount).toLocaleString() }} دینار</td>
          <td class="border px-3 py-2 text-center text-red-600">{{ Number(fee.amount - fee.paid_amount).toLocaleString() }} دینار</td>
          <td class="border px-3 py-2">
            <ul v-if="fee.payments && fee.payments.length"
              class="list-disc list-inside max-h-32 overflow-y-auto text-gray-600">
              <li v-for="payment in fee.payments" :key="payment.id">
                🗓️ {{ new Date(payment.payment_date).toISOString().slice(0, 10) }} – 💳 {{ Number(payment.amount).toLocaleString() }} دینار
              </li>
            </ul>
            <span v-else class="text-red-500">🚫 هیچ پارەیەک نەدراوە.</span>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <!-- Mobile Card Design -->
  <div class="space-y-4 md:hidden">
    <div v-for="fee in student.fees" :key="fee.id" class="border rounded-lg p-3 shadow-sm">
      <p class="mb-2"><span class="font-bold">📅 پسووڵەی خوێندن:</span> قۆناغی {{ fee.school_year }}</p>
      <p class="mb-2"><span class="font-bold">📅 ساڵی خوێندنی:</span> {{ fee.education_year }}</p>
      <p class="mb-2"><span class="font-bold">💵 کۆی پارە:</span> {{ fee.amount.toLocaleString() }} دینار</p>
      <p class="mb-2"><span class="font-bold">✅ پارەی دراو:</span> {{ fee.paid_amount.toLocaleString() }} دینار</p>
      <p class="text-red-600 mb-2"><span class="font-bold">🧾 بڕی ماوە:</span> {{ (fee.amount - fee.paid_amount).toLocaleString() }} دینار</p>

      <div>
        <span class="font-bold">📋 لیستی پارەدان:</span>
        <ul v-if="fee.payments && fee.payments.length"
          class="list-disc list-inside max-h-32 overflow-y-auto text-gray-600 text-sm mt-1">
          <li v-for="payment in fee.payments" :key="payment.id">
            🗓️ {{ new Date(payment.payment_date).toISOString().slice(0, 10) }} – 💳 {{ payment.amount.toLocaleString() }} دینار
          </li>
        </ul>
        <span v-else class="text-red-500">🚫 هیچ پارەیەک نەدراوە.</span>
      </div>
    </div>
  </div>
  </div>
    </div>

    <!-- Simple Phone Number Modal -->
    <div
      v-if="showPhoneModal"
      class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
      dir="rtl"
      @click.self="closePhoneModal"
    >
      <div class="bg-white rounded-xl shadow-lg w-full max-w-sm p-5 border border-gray-200">
        <h3 class="text-base sm:text-lg font-bold text-gray-800 mb-3">
          📞 زیادکردنی ژمارەی مۆبایلی نوێ
        </h3>

        <p class="text-sm text-gray-600 mb-3">
          قوتابی: <span class="font-semibold text-gray-800">{{ student.name }}</span>
        </p>

        <div class="mb-4">
          <input
            ref="phoneInputRef"
            v-model="phoneForm.phone_number"
            type="text"
            dir="ltr"
            placeholder="0750 000 0000"
            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm text-left focus:outline-none focus:ring-2 focus:ring-blue-500"
            @keyup.enter="savePhone"
            @keyup.esc="closePhoneModal"
          />
          <p v-if="phoneForm.errors.phone_number" class="text-red-600 text-xs mt-1">
            {{ phoneForm.errors.phone_number }}
          </p>
        </div>

        <div class="flex justify-end gap-2">
          <button
            type="button"
            class="px-4 py-1.5 rounded-lg bg-gray-200 hover:bg-gray-300 text-gray-800 text-sm font-medium transition cursor-pointer"
            @click="closePhoneModal"
          >
            نەخێر
          </button>
          <button
            type="button"
            :disabled="phoneForm.processing"
            class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-sm font-medium transition cursor-pointer"
            @click="savePhone"
          >
            {{ phoneForm.processing ? '...' : 'بەڵێ' }}
          </button>
        </div>
      </div>
    </div>
  </Layout>
</template>
