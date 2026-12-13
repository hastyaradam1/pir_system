<script setup>
import { router, useForm } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { computed, ref } from 'vue'
import { toast } from 'vue3-toastify'

const props = defineProps({
  windows: Array,
  departments: Array,
  types: Object,
  weekdays: Object,
  currentEducationYear: String,
  serverNow: String,
})

const editingId = ref(null)
const showDeleteModal = ref(false)
const deleteTarget = ref(null)

const form = useForm({
  department_id: '',
  title: '',
  type: 'weekly_plan',
  schedule_mode: 'weekly',
  education_year: props.currentEducationYear || '',
  start_weekday: 0,
  start_time: '08:00',
  end_weekday: 5,
  end_time: '23:59',
  starts_at: '',
  ends_at: '',
  is_active: true,
})

const isWeekly = computed(() => form.schedule_mode === 'weekly')

function typeLabel(type) {
  return props.types?.[type] || type
}

function statusLabel(w) {
  const key = w.status || (w.is_open_now ? 'open' : (w.is_active ? 'closed' : 'inactive'))
  return {
    open: 'کراوەیە ئێستا',
    waiting: 'چاوەڕوان (هێشتا دەستپێنەکردووە)',
    closed: 'داخراو (کۆتایی هاتووە)',
    inactive: 'ناچالاک',
  }[key] || key
}

function statusClass(w) {
  const key = w.status || (w.is_open_now ? 'open' : (w.is_active ? 'closed' : 'inactive'))
  return {
    open: 'bg-emerald-100 text-emerald-800',
    waiting: 'bg-amber-100 text-amber-800',
    closed: 'bg-red-100 text-red-700',
    inactive: 'bg-gray-100 text-gray-600',
  }[key]
}

function weekdayLabel(day) {
  return props.weekdays?.[day] || day
}

function resetForm() {
  editingId.value = null
  form.clearErrors()
  form.department_id = ''
  form.title = ''
  form.type = 'weekly_plan'
  form.schedule_mode = 'weekly'
  form.education_year = props.currentEducationYear || ''
  form.start_weekday = 0
  form.start_time = '08:00'
  form.end_weekday = 5
  form.end_time = '23:59'
  form.starts_at = ''
  form.ends_at = ''
  form.is_active = true
}

function editWindow(w) {
  editingId.value = w.id
  form.department_id = w.department_id ?? ''
  form.title = w.title
  form.type = w.type
  form.schedule_mode = w.schedule_mode
  form.education_year = w.education_year || props.currentEducationYear || ''
  form.start_weekday = w.start_weekday ?? 0
  form.start_time = w.start_time || '08:00'
  form.end_weekday = w.end_weekday ?? 5
  form.end_time = w.end_time || '23:59'
  form.starts_at = w.starts_at || ''
  form.ends_at = w.ends_at || ''
  form.is_active = !!w.is_active
}

function submit() {
  form.clearErrors()

  if (form.schedule_mode === 'weekly') {
    form.starts_at = null
    form.ends_at = null
  } else {
    form.start_weekday = null
    form.end_weekday = null
    form.start_time = null
    form.end_time = null
  }

  const opts = {
    preserveScroll: true,
    onSuccess: () => resetForm(),
    onError: (errors) => toast.error(Object.values(errors)[0] || 'هەڵە'),
  }

  if (editingId.value) {
    form.put(route('admin.teacher-upload-windows.update', editingId.value), opts)
  } else {
    form.post(route('admin.teacher-upload-windows.store'), opts)
  }
}

function toggleWindow(w) {
  router.post(route('admin.teacher-upload-windows.toggle', w.id), {}, { preserveScroll: true })
}

function openDelete(w) {
  deleteTarget.value = w
  showDeleteModal.value = true
}

function confirmDelete() {
  if (!deleteTarget.value) return
  router.delete(route('admin.teacher-upload-windows.destroy', deleteTarget.value.id), {
    preserveScroll: true,
    onSuccess: () => {
      showDeleteModal.value = false
      deleteTarget.value = null
    },
  })
}
</script>

<template>
  <div>
    <div class="mb-4">
      <h3 class="font-bold text-gray-800 text-lg">⏰ کاتی بارکردنی فایلەکان</h3>
      <p class="text-sm text-gray-500 mt-1">
        بۆ پلانی هەفتانە هەمیشە جۆری کات = <strong>هەفتانە (دووبارەبوونەوە)</strong> هەڵبژێرە — هەر هەفتەیەک خۆکارانە دووبارە دەبێتەوە.
        مەودای دیاریکراو تەنها بۆ تاقیکردنەوە/بەرنامەی وانەیە.
      </p>
    </div>

    <div class="bg-white border rounded-xl p-4 mb-5">
      <h4 class="font-bold text-gray-800 mb-3">
        {{ editingId ? 'دەستکاریکردنی کات' : 'زیادکردنی کاتی نوێ' }}
      </h4>

      <form class="grid grid-cols-1 md:grid-cols-2 gap-3" @submit.prevent="submit">
        <div>
          <label class="block text-sm font-semibold mb-1">بەش</label>
          <select v-model="form.department_id" class="w-full border rounded-lg px-3 py-2 text-sm">
            <option value="">هەموو بەشەکان (گشتی)</option>
            <option v-for="dept in departments" :key="dept.id" :value="dept.id">{{ dept.name }}</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-semibold mb-1">ناونیشان *</label>
          <input v-model="form.title" type="text" class="w-full border rounded-lg px-3 py-2 text-sm" required
            placeholder="نموونە: پلانی هەفتانە — یەکشەممە بۆ هەینی" />
        </div>

        <div>
          <label class="block text-sm font-semibold mb-1">جۆر *</label>
          <select v-model="form.type" class="w-full border rounded-lg px-3 py-2 text-sm" required>
            <option v-for="(label, type) in types" :key="type" :value="type">{{ label }}</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-semibold mb-1">جۆری کات *</label>
          <select v-model="form.schedule_mode" class="w-full border rounded-lg px-3 py-2 text-sm" required>
            <option value="weekly">هەفتانە (دووبارەبوونەوە)</option>
            <option value="fixed">مەودای دیاریکراو (بەروار)</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-semibold mb-1">ساڵی خوێندن</label>
          <input v-model="form.education_year" type="text" class="w-full border rounded-lg px-3 py-2 text-sm"
            :placeholder="currentEducationYear" />
        </div>

        <template v-if="isWeekly">
          <div>
            <label class="block text-sm font-semibold mb-1">ڕۆژی دەستپێک *</label>
            <select v-model.number="form.start_weekday" class="w-full border rounded-lg px-3 py-2 text-sm">
              <option v-for="(label, day) in weekdays" :key="day" :value="Number(day)">{{ label }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-semibold mb-1">کاتی دەستپێک *</label>
            <input v-model="form.start_time" type="time" class="w-full border rounded-lg px-3 py-2 text-sm" required />
          </div>
          <div>
            <label class="block text-sm font-semibold mb-1">ڕۆژی کۆتایی *</label>
            <select v-model.number="form.end_weekday" class="w-full border rounded-lg px-3 py-2 text-sm">
              <option v-for="(label, day) in weekdays" :key="day" :value="Number(day)">{{ label }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-semibold mb-1">کاتی کۆتایی *</label>
            <input v-model="form.end_time" type="time" class="w-full border rounded-lg px-3 py-2 text-sm" required />
          </div>
        </template>

        <template v-else>
          <div>
            <label class="block text-sm font-semibold mb-1">دەستپێک *</label>
            <input v-model="form.starts_at" type="datetime-local" class="w-full border rounded-lg px-3 py-2 text-sm" required />
          </div>
          <div>
            <label class="block text-sm font-semibold mb-1">کۆتایی *</label>
            <input v-model="form.ends_at" type="datetime-local" class="w-full border rounded-lg px-3 py-2 text-sm" required />
          </div>
        </template>

        <div class="flex items-center gap-2 md:col-span-2">
          <input id="is_active_panel" v-model="form.is_active" type="checkbox" class="rounded" />
          <label for="is_active_panel" class="text-sm font-semibold">چالاکە</label>
        </div>

        <div class="md:col-span-2 flex gap-2 justify-end">
          <button v-if="editingId" type="button" class="px-4 py-2 rounded-lg bg-gray-200 text-sm" @click="resetForm">هەڵوەشاندنەوە</button>
          <button type="submit" class="px-4 py-2 rounded-lg bg-blue-700 text-white text-sm" :disabled="form.processing">
            {{ editingId ? 'نوێکردنەوە' : 'زیادکردن' }}
          </button>
        </div>
      </form>
    </div>

    <div class="bg-white border rounded-xl overflow-x-auto">
      <table class="w-full text-sm border-collapse">
        <thead class="bg-gray-700 text-white">
          <tr>
            <th class="p-3 text-right">بەش</th>
            <th class="p-3 text-right">ناونیشان</th>
            <th class="p-3 text-right">جۆر</th>
            <th class="p-3 text-right">کات</th>
            <th class="p-3 text-right">دۆخ</th>
            <th class="p-3 text-center">کردار</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="!windows?.length">
            <td colspan="6" class="p-6 text-center text-gray-500">هیچ کاتێک دانەنراوە</td>
          </tr>
          <tr v-for="w in windows" :key="w.id" class="border-t hover:bg-gray-50">
            <td class="p-3 text-gray-700 font-medium">
              <span v-if="w.department_name" class="bg-blue-50 text-blue-700 px-2 py-0.5 rounded text-xs">
                {{ w.department_name }}
              </span>
              <span v-else class="text-gray-400 text-xs">هەموو بەشەکان</span>
            </td>
            <td class="p-3 font-semibold">{{ w.title }}</td>
            <td class="p-3">{{ typeLabel(w.type) }}</td>
            <td class="p-3 text-xs text-gray-700">
              <template v-if="w.schedule_mode === 'weekly'">
                هەفتانە: {{ weekdayLabel(w.start_weekday) }} {{ w.start_time }}
                → {{ weekdayLabel(w.end_weekday) }} {{ w.end_time }}
              </template>
              <template v-else>
                {{ w.starts_at?.replace('T', ' ') }} → {{ w.ends_at?.replace('T', ' ') }}
              </template>
              <div v-if="w.period" class="text-gray-500 mt-1">
                مەودای ئێستا: {{ w.period.starts_at }} → {{ w.period.ends_at }}
              </div>
            </td>
            <td class="p-3">
              <span
                class="text-xs px-2 py-1 rounded-full font-semibold"
                :class="statusClass(w)"
              >
                {{ statusLabel(w) }}
              </span>
            </td>
            <td class="p-3">
              <div class="flex flex-wrap justify-center gap-1">
                <button type="button" class="bg-blue-600 text-white text-xs px-2 py-1 rounded" @click="editWindow(w)">دەستکاری</button>
                <button type="button" class="bg-gray-700 text-white text-xs px-2 py-1 rounded" @click="toggleWindow(w)">
                  {{ w.is_active ? 'ناچالاک' : 'چالاک' }}
                </button>
                <button type="button" class="bg-red-600 text-white text-xs px-2 py-1 rounded" @click="openDelete(w)">سڕینەوە</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4" dir="rtl">
      <div class="bg-white rounded-lg p-5 w-full max-w-md">
        <h3 class="font-bold mb-2">سڕینەوە</h3>
        <p class="text-sm text-gray-600 mb-4">دڵنیایت لە سڕینەوەی «{{ deleteTarget?.title }}»؟</p>
        <div class="flex justify-end gap-2">
          <button type="button" class="px-4 py-2 rounded bg-gray-200" @click="showDeleteModal = false">پاشگەزبوونەوە</button>
          <button type="button" class="px-4 py-2 rounded bg-red-600 text-white" @click="confirmDelete">سڕینەوە</button>
        </div>
      </div>
    </div>
  </div>
</template>
