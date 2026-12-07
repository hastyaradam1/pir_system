<script setup>
import { ref, onMounted, watch } from "vue"
import { Link, useForm, usePage } from "@inertiajs/vue3"
import Layout from "@/layouts/AppLayout.vue"
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage();
watch(
  () => page.props.flash,
  (flash) => {
    if (flash.success) toast.success(flash.success)
    if (flash.errors) toast.error(flash.errors)
  },
  { immediate: true } // run once immediately if flash already exists
)
const props = defineProps({
  graduation: Object,
  errors: Object,
  flash: Object,
})

const showPaymentModal = ref(false)

const form = useForm({
  pay_loans: "",
  pay_loans_date: new Date().toISOString().slice(0, 10),
  note: "",
})

const openPaymentModal = () => {
  showPaymentModal.value = true
  form.reset()
  form.clearErrors()
}

const closePaymentModal = () => {
  showPaymentModal.value = false
  form.reset()
  form.clearErrors()
}

const submitPayment = () => {
  form.put(route("student_graduations.payment.update", props.graduation.id), {
    onSuccess: () => {
      showPaymentModal.value = false
    },
  })
}

onMounted(() => {
  if (props.errors.pay_loans || props.errors.pay_loans_date) {
    showPaymentModal.value = true
  }
})
</script>

<template>
  <Layout>
    <div class="container mx-auto px-4 py-8" dir="rtl">


      <!-- Header -->
      <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl md:text-2xl font-bold text-gray-800">👩‍🎓 زانیاریی خوێندکار</h2>
        <Link :href="route('student_graduations.index')"
          class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm md:text-base lg:text-lg">
        ↩️
        </Link>
      </div>

      <!-- Info Card -->
      <div class="bg-white shadow-lg rounded-lg p-6 max-w-5xl mx-auto text-sm md:text-base lg:text-lg">
        <div class="flex flex-col gap-4">
          <!-- Row 1 -->
          <div class="flex flex-col md:flex-row gap-6">
            <div class="flex-1 flex bg-gray-100 rounded p-4 m-2">
              <span class="font-semibold mx-1">🔢 ژمارەی سڕیاڵ:</span>
              <span class="text-blue-800">{{ graduation.serial_number }}</span>
            </div>
            <div class="flex-1 flex bg-gray-100 rounded p-4 m-2">
              <span class="font-semibold mx-1">🧑‍🎓 ناو:</span>
              <span class="text-blue-800">{{ graduation.name }}</span>
            </div>
            <div class="flex-1 flex bg-gray-100 rounded p-4 m-2">
              <span class="font-semibold mx-1">🏫 بەش:</span>
              <span class="text-blue-800 capitalize">{{ graduation.department }}</span>
            </div>
          </div>

          <!-- Row 2 -->
          <div class="flex flex-col md:flex-row gap-6">
            <div class="flex-1 flex bg-gray-100 rounded p-4 m-2">
              <span class="font-semibold mx-1">📋 ژمارەی تۆمار:</span>
              <span class="text-blue-800">{{ graduation.zh_tomar }}</span>
            </div>
            <div class="flex-1 flex bg-gray-100 rounded p-4 m-2">
              <span class="font-semibold mx-1">🎓 ساڵی دەرچوون:</span>
              <span class="text-blue-800">{{ graduation.graduation_year }}</span>
            </div>
            <div class="flex-1 flex bg-gray-100 rounded p-4 m-2">
              <span class="font-semibold mx-1">📊 تێکڕای نمرە:</span>
              <span class="text-blue-800">{{ graduation.average_score.toFixed(2) }}</span>
            </div>
          </div>

          <!-- Row 3 -->
          <div class="flex flex-col md:flex-row gap-6">
            <div class="flex-1 flex bg-gray-100 rounded p-2 m-2">
              <span class="font-semibold mx-1">💰 قەرزی کۆنی خوێندکار:</span>
              <span class="text-blue-800">{{ Number(graduation.study_loans).toLocaleString() }} دینار</span>
            </div>
          </div>

          <!-- Payment info if exists -->
          <div v-if="graduation.pay_loans > 0"
            class="flex flex-col md:flex-row gap-6 items-center">
            <div class="flex-1 flex bg-gray-100 rounded p-4 m-2">
              <span class="font-semibold mx-1">💸 دانەوەی پارە:</span>
              <span class="text-blue-800">{{ Number(graduation.pay_loans).toLocaleString() }} دینار</span>
            </div>
            <div v-if="graduation.pay_loans_date" class="flex-1 flex bg-gray-100 rounded p-4 m-2">
              <span class="font-semibold mx-1">📅 بەروار:</span>
              <span class="text-blue-800">{{ graduation.pay_loans_date.split('T')[0] }}</span>
            </div>

            <!-- Print button -->
            <div class="m-2">
              <a :href="route('student_graduations.payment.print', graduation.id)" target="_blank"
                class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm md:text-base">
                🖨️ چاپکردن
              </a>
            </div>
          </div>

          <!-- Payments History Table -->
          <div v-if="graduation.payments && graduation.payments.length > 0" class="mt-8">
            <h3 class="text-lg font-bold mb-4">📜 مێژووی پارەدان</h3>
            <div class="overflow-x-auto">
              <table class="w-full text-center border-collapse border border-gray-300">
                <thead>
                  <tr class="bg-gray-200">
                    <th class="border border-gray-300 px-4 py-2">#</th>
                    <th class="border border-gray-300 px-4 py-2">بڕی پارە (دینار)</th>
                    <th class="border border-gray-300 px-4 py-2">بەروار</th>
                    <th class="border border-gray-300 px-4 py-2">تێبینی</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(payment, index) in graduation.payments" :key="payment.id" class="hover:bg-gray-50">
                    <td class="border border-gray-300 px-4 py-2">{{ index + 1 }}</td>
                    <td class="border border-gray-300 px-4 py-2 text-green-700 font-bold">
                      {{ Number(payment.amount).toLocaleString() }}
                    </td>
                    <td class="border border-gray-300 px-4 py-2">{{ payment.payment_date ? payment.payment_date.split('T')[0] : '-' }}</td>
                    <td class="border border-gray-300 px-4 py-2">{{ payment.note || '-' }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Add payment button -->
          <div v-if="graduation.study_loans > 0 && graduation.study_loans > graduation.pay_loans" class="mt-8 text-center">
            <button type="button"
              class="bg-green-600 hover:bg-green-700 text-white px-3 py-2 m-1 rounded text-xs md:text-base lg:text-base"
              @click="openPaymentModal">
              ➕ دانەوەی پارەی قەرز
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Payment Modal -->
    <div v-if="showPaymentModal" class="fixed inset-0  bg-opacity-50 z-50 flex items-center justify-center">
      <div class="bg-white p-6 rounded-lg shadow-lg max-w-lg w-full">
        <h2 class="mb-4 text-green-600 font-bold text-center">💵 دانەوەی پارەی قەرزی خوێندکار</h2>
        <form @submit.prevent="submitPayment" class="text-right">
          <label for="pay_loans" class="block mb-1">دانەوەی پارە (دینار):</label>
          <input type="number" id="pay_loans" v-model="form.pay_loans" min="0" step="0.01"
            class="w-full mb-2 p-2 border rounded" required />
          <div v-if="form.errors.pay_loans" class="text-red-600 text-sm mb-2">
            ⚠️ {{ form.errors.pay_loans }}
          </div>

          <label for="pay_loans_date" class="block mb-1">بەروار:</label>
          <input type="date" id="pay_loans_date" v-model="form.pay_loans_date" class="w-full flex justify-end mb-4 p-2 border rounded"
            required />
          <div v-if="form.errors.pay_loans_date" class="text-red-600 text-sm mb-2">
            ⚠️ {{ form.errors.pay_loans_date }}
          </div>

          <label for="note" class="block mb-1">تێبینی (ئارەزوومەندانە):</label>
          <input type="text" id="note" v-model="form.note" class="w-full mb-4 p-2 border rounded" />
          <div v-if="form.errors.note" class="text-red-600 text-sm mb-2">
            ⚠️ {{ form.errors.note }}
          </div>

          <div class="flex justify-between">
            <button type="button" @click="closePaymentModal" class="bg-gray-400 px-4 py-2 rounded">
              داخستن
            </button>
            <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded" :disabled="form.processing">
              💾 ناردن
            </button>
          </div>
        </form>
      </div>
    </div>
  </Layout>
</template>
