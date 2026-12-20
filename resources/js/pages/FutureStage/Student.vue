<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const page = usePage()


type ChoiceOption = {
  value: string
  label: string
}

const props = defineProps<{
  enabled: boolean
  closesAt: string | null
  educationYear: string
  student: {
    id: number
    name: string
    class_name: string | null
  }
  options: ChoiceOption[]
  currentChoices: {
    choice_1: string | null
    choice_2: string | null
    choice_3: string | null
  } | null
}>()

// ── Countdown timer ──
const now = ref(Date.now())
let timer: ReturnType<typeof setInterval> | null = null

onMounted(() => {
  timer = setInterval(() => {
    now.value = Date.now()
  }, 1000)

  if (page.props.flash?.success) toast.success(page.props.flash.success)
  if (page.props.flash?.error) toast.error(page.props.flash.error)
})

onUnmounted(() => {
  if (timer) clearInterval(timer)
})

const remaining = computed(() => {
  if (!props.closesAt) return null
  const diff = new Date(props.closesAt).getTime() - now.value
  if (diff <= 0) return null

  const days = Math.floor(diff / (1000 * 60 * 60 * 24))
  const hours = Math.floor((diff / (1000 * 60 * 60)) % 24)
  const minutes = Math.floor((diff / (1000 * 60)) % 60)
  const seconds = Math.floor((diff / 1000) % 60)

  return { days, hours, minutes, seconds, total: diff }
})

const isStillOpen = computed(() => {
  return props.enabled && remaining.value !== null
})

// ── Ranked choices logic ──
function buildInitialRanked(): ChoiceOption[] {
  if (!props.currentChoices) return []
  const result: ChoiceOption[] = []
  for (const key of ['choice_1', 'choice_2', 'choice_3'] as const) {
    const val = props.currentChoices[key]
    if (val) {
      const opt = props.options.find((o) => o.value === val)
      if (opt) result.push(opt)
    }
  }
  return result
}

const ranked = ref<ChoiceOption[]>(buildInitialRanked())

const available = computed(() => {
  const usedValues = ranked.value.map((r) => r.value)
  return props.options.filter((o) => !usedValues.includes(o.value))
})

const isComplete = computed(() => ranked.value.length === props.options.length)

const form = useForm({
  choice_1: props.currentChoices?.choice_1 || '',
  choice_2: props.currentChoices?.choice_2 || '',
  choice_3: props.currentChoices?.choice_3 || '',
})

function addChoice(option: ChoiceOption) {
  if (ranked.value.length >= 3) return
  ranked.value.push(option)
  syncForm()
}

function removeChoice(index: number) {
  ranked.value.splice(index, 1)
  syncForm()
}

function moveUp(index: number) {
  if (index <= 0) return
  const temp = ranked.value[index]
  ranked.value[index] = ranked.value[index - 1]
  ranked.value[index - 1] = temp
  ranked.value = [...ranked.value]
  syncForm()
}

function moveDown(index: number) {
  if (index >= ranked.value.length - 1) return
  const temp = ranked.value[index]
  ranked.value[index] = ranked.value[index + 1]
  ranked.value[index + 1] = temp
  ranked.value = [...ranked.value]
  syncForm()
}

function syncForm() {
  form.choice_1 = ranked.value[0]?.value || ''
  form.choice_2 = ranked.value[1]?.value || ''
  form.choice_3 = ranked.value[2]?.value || ''
}

function submit() {
  form.post(route('student.future-stage.store'), {
    preserveScroll: true,
  })
}


const rankLabels = ['یەکەم', 'دووەم', 'سێیەم']
const rankColors = [
  { bg: 'bg-amber-50', border: 'border-amber-400', text: 'text-amber-700', badge: 'bg-amber-500' },
  { bg: 'bg-slate-50', border: 'border-slate-400', text: 'text-slate-600', badge: 'bg-slate-400' },
  { bg: 'bg-orange-50', border: 'border-orange-400', text: 'text-orange-700', badge: 'bg-orange-400' },
]

function pad(n: number): string {
  return n.toString().padStart(2, '0')
}
</script>

<template>
  <Head title="هەڵبژاردنی قۆناغی داهاتوو" />

  <AppLayout>
    <div class="mx-auto max-w-5xl  py-6 sm:py-10" dir="rtl">

      <!-- Header row -->
      <div class="mb-5 flex items-center justify-between">
        <h1 class="text-lg font-bold text-slate-900 sm:text-xl">هەڵبژاردنی قۆناغی داهاتوو</h1>
        <Link
          :href="route('home')"
          class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50"
        >
          گەڕانەوە
        </Link>
      </div>

      <!-- Main card -->
      <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">

        <!-- Student info bar -->
        <div class="border-b border-slate-100 bg-slate-50 px-5 py-3 flex items-center justify-between">
          <span class="text-lg font-semibold text-slate-700">{{ student.name }}</span>
        </div>

        <div class="p-5 space-y-5">

          <!-- ── Form closed ── -->
          <div v-if="!isStillOpen" class="rounded-xl border border-red-200 bg-red-50 px-4 py-6 text-center">
            <svg class="mx-auto mb-2 h-8 w-8 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p class="text-base font-semibold text-red-700">ئەم فۆڕمە لە ئێستادا داخراوە.</p>
          </div>

          <!-- ── Form is open ── -->
          <template v-else>

            <!-- Beautiful countdown timer -->
            <div v-if="remaining" class="flex items-center justify-between rounded-xl bg-gradient-to-r from-blue-600 to-indigo-700 px-5 py-3 shadow-md shadow-blue-200">
              <div class="flex items-center gap-2 text-white">
                <svg class="h-5 w-5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-sm font-bold">کاتی ماوە</span>
              </div>
              <div class="flex items-center gap-1.5 text-white" dir="ltr">
                <div v-if="remaining.days > 0" class="flex flex-col items-center">
                  <span class="flex h-8 min-w-[32px] items-center justify-center rounded bg-white/20 px-1 font-mono text-lg font-bold backdrop-blur-sm">{{ remaining.days }}</span>
                  <span class="text-[12px] mt-0.5 opacity-80">ڕۆژ</span>
                </div>
                <div v-if="remaining.days > 0" class="text-white/50 pb-3">:</div>
                <div class="flex flex-col items-center">
                  <span class="flex h-8 min-w-[32px] items-center justify-center rounded bg-white/20 px-1 font-mono text-lg font-bold backdrop-blur-sm">{{ pad(remaining.hours) }}</span>
                  <span class="text-[12px] mt-0.5 opacity-80">کاتژمێر</span>
                </div>
                <div class="text-white/50 pb-3">:</div>
                <div class="flex flex-col items-center">
                  <span class="flex h-8 min-w-[32px] items-center justify-center rounded bg-white/20 px-1 font-mono text-lg font-bold backdrop-blur-sm">{{ pad(remaining.minutes) }}</span>
                  <span class="text-[12px] mt-0.5 opacity-80">خولەک</span>
                </div>
                <div class="text-white/50 pb-3">:</div>
                <div class="flex flex-col items-center">
                  <span class="flex h-8 min-w-[32px] items-center justify-center rounded bg-white/20 px-1 font-mono text-lg font-bold backdrop-blur-sm animate-pulse">{{ pad(remaining.seconds) }}</span>
                  <span class="text-[12px] mt-0.5 opacity-80">چرکە</span>
                </div>
              </div>
            </div>

            <!-- Instruction -->
            <p class="text-base text-slate-600">
              هەر سێ بەشەکە بە ڕیزبەندی هەڵبژێرە — یەکەم = ئەوەی زیاتر حەزت لێیەتی.
            </p>

            <!-- Available options -->
            <div v-if="available.length > 0" class="grid gap-2.5 sm:grid-cols-3">
              <button
                v-for="option in available"
                :key="option.value"
                type="button"
                class="group rounded-xl border-2 border-dashed border-slate-200 bg-white px-3 py-4 text-center transition-all duration-150 hover:border-blue-400 hover:bg-blue-50 active:scale-[.97]"
                @click="addChoice(option)"
              >
                <span class="block text-base font-bold text-slate-800 group-hover:text-blue-700">{{ option.label }}</span>
                <span class="mt-1 block text-[12px] text-slate-400 group-hover:text-blue-500">+ زیادکردن</span>
              </button>
            </div>

            <!-- Ranked choices -->
            <TransitionGroup name="rank-list" tag="div" class="space-y-2.5">
              <div
                v-for="(item, index) in ranked"
                :key="item.value"
                class="flex items-center gap-3 rounded-xl border-2 px-4 py-3 transition-all duration-200"
                :class="[rankColors[index].bg, rankColors[index].border]"
              >
                <span
                  class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white"
                  :class="rankColors[index].badge"
                >{{ index + 1 }}</span>

                <div class="flex-1 min-w-0">
                  <span class="text-[12px] font-semibold" :class="rankColors[index].text">{{ rankLabels[index] }}</span>
                  <p class="text-base font-bold text-slate-900 truncate">{{ item.label }}</p>
                </div>

                <div class="flex items-center gap-1">
                  <button v-if="index > 0" type="button" class="rounded-md border border-slate-200 bg-white p-1 text-gray-800 transition hover:text-slate-700" @click="moveUp(index)">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7" /></svg>
                  </button>
                  <button v-if="index < ranked.length - 1" type="button" class="rounded-md border border-slate-200 bg-white p-1 text-gray-800 transition hover:text-slate-700" @click="moveDown(index)">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" /></svg>
                  </button>
                  <button type="button" class="rounded-md border border-red-200 bg-white p-1 text-red-500 transition hover:text-red-600" @click="removeChoice(index)">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                  </button>
                </div>
              </div>
            </TransitionGroup>

            <!-- Empty state -->
            <div v-if="ranked.length === 0" class="rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 py-8 text-center">
              <p class="text-sm text-slate-400">هێشتا هیچ بەشێکت هەڵنەبژاردووە</p>
            </div>

            <!-- Errors -->
            <p v-if="form.errors.choice_1" class="text-xs font-semibold text-red-600">{{ form.errors.choice_1 }}</p>
            <p v-if="form.errors.choice_2" class="text-xs font-semibold text-red-600">{{ form.errors.choice_2 }}</p>
            <p v-if="form.errors.choice_3" class="text-xs font-semibold text-red-600">{{ form.errors.choice_3 }}</p>

            <!-- Submit -->
            <button
              type="button"
              :disabled="form.processing || !isComplete"
              class="w-full rounded-xl bg-blue-700 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500"
              @click="submit"
            >
              {{ form.processing ? 'پاشەکەوت دەکرێت...' : 'پاشەکەوتکردن' }}
            </button>

          </template>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.rank-list-move,
.rank-list-enter-active,
.rank-list-leave-active {
  transition: all 0.3s ease;
}
.rank-list-enter-from {
  opacity: 0;
  transform: translateY(-10px);
}
.rank-list-leave-to {
  opacity: 0;
  transform: translateX(30px);
}
.rank-list-leave-active {
  position: absolute;
  width: 100%;
}
</style>
