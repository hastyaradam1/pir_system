<script setup>
import { useForm, Link } from '@inertiajs/vue3'
import Layout from '@/layouts/AppLayout.vue'

// Props passed from controller
const props = defineProps({
  subject: Object,
  teachers: Array,
  classes: Array
})

// Form state pre-filled with subject data
const form = useForm({
  name: props.subject.name || '',
  subject_code: props.subject.subject_code || '',
  sub_unit: props.subject.sub_unit || '',
  sort: props.subject.sort==0 ? 0 : props.subject.sort ,
  practically: props.subject.practically ,
  description: props.subject.description || '',
  teacher_id: props.subject.teacher_id || ''
})

const preventScrollChange = (e) => {
  e.target.blur()
  e.preventDefault()
  setTimeout(() => {
    e.target.focus()
  }, 0)
}

console.log(props.subject.practically)

// Submit form
const submit = () => {
  form.put(route('subject.update', props.subject.id))
}
</script>

<template>
  <Layout>
    <div class="roles" dir="rtl">
      <!-- Header -->
      <div class="flex items-center justify-between p-2 my-1 md:my-4">
        <div>
          <h2 class="text-gray-700 text-lg md:text-2xl uppercase font-bold">
            نوێکردنەوەی بابەت
          </h2>
        </div>
        <div class="flex flex-wrap items-center">
          <Link
            :href="route('subject.index')"
            class="bg-gray-700 text-white text-base uppercase py-2 px-4 flex items-center rounded"
          >
            <span class=" font-semibold">↩️</span>
          </Link>
        </div>
      </div>

      <!-- Form -->
      <div class="table w-full mt-8 bg-white rounded">
        <form @submit.prevent="submit" class="w-full max-w-xl px-6 py-12">
          <!-- Name -->
          <div class="md:flex md:items-center text-sm md:text-lg mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">
                ناوی بابەت
              </label>
            </div>
            <div class="md:w-2/3">
              <input
                v-model="form.name"
                type="text"
                class="bg-gray-200 appearance-none border-2 border-gray-200 rounded w-full py-2 px-4 text-gray-700 leading-tight focus:outline-none focus:bg-white focus:border-blue-500"
              />
              <p v-if="form.errors.name" class="text-red-500 text-xs italic">
                {{ form.errors.name }}
              </p>
            </div>
          </div>

          <!-- Subject Code (Class Select) -->
          <div class="md:flex md:items-center text-sm md:text-lg mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">
                کۆدی بابەت (قۆناغ)
              </label>
            </div>
            <div class="md:w-2/3">
              <div class="relative">
                <select
                  v-model="form.subject_code"
                  class="block appearance-none w-full bg-gray-200 border border-gray-200 text-gray-700 py-3 px-4 pr-8 rounded leading-tight focus:outline-none focus:bg-white focus:border-gray-700"
                >
                  <option value="">--هەڵبژاردنی قۆناغ--</option>
                  <option v-for="cls in classes" :key="cls.id" :value="cls.id">
                    {{ cls.id }} - {{ cls.class_name }}
                  </option>
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                  <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                    <path d="M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 5.757 6.586 4.343 8z"/>
                  </svg>
                </div>
              </div>
              <p v-if="form.errors.subject_code" class="text-red-500 text-xs italic">
                {{ form.errors.subject_code }}
              </p>
            </div>
          </div>
          <!-- Sort -->
          <div class="md:flex md:items-center text-sm md:text-lg mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">
                ڕیزبەندی
              </label>
            </div>
            <div class="md:w-2/3">
              <input
                v-model="form.sort"
                @wheel="preventScrollChange"
                type="number"
                class="bg-gray-200 appearance-none border-2 border-gray-200 rounded w-full py-2 px-4 text-gray-700 leading-tight focus:outline-none focus:bg-white focus:border-blue-500"
              />
              <p v-if="form.errors.sort" class="text-red-500 text-xs italic">
                {{ form.errors.sort }}
              </p>
            </div>
          </div>
          

          <!-- Sub Unit -->
          <div class="md:flex md:items-center text-sm md:text-lg mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">
                یەکەی خوێندن
              </label>
            </div>
            <div class="md:w-2/3">
              <input
                v-model="form.sub_unit"
                @wheel="preventScrollChange"
                  
                type="number"
                class="bg-gray-200 appearance-none border-2 border-gray-200 rounded w-full py-2 px-4 text-gray-700 leading-tight focus:outline-none focus:bg-white focus:border-blue-500"
              />
              <p v-if="form.errors.sub_unit" class="text-red-500 text-xs italic">
                {{ form.errors.sub_unit }}
              </p>
            </div>
          </div>

          <!-- Practically -->
          <div class="md:flex md:items-center text-sm md:text-lg mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">
                بابەتێکی پڕاکتیکیە؟
              </label>
            </div>
            <div class="md:w-2/3">
              <select
                v-model="form.practically"
                class="block appearance-none w-full bg-gray-200 border border-gray-200 text-gray-700 py-3 px-4 pr-8 rounded leading-tight focus:outline-none focus:bg-white focus:border-gray-700"
              >
                <option value="">--هەڵبژاردن--</option>
                <option value="1">بەڵێ</option>
                <option value="0">نەخێر</option>
              </select>
              <p v-if="form.errors.practically" class="text-red-500 text-xs italic">
                {{ form.errors.practically }}
              </p>
            </div>
          </div>

          <!-- Description -->
          <div class="md:flex md:items-center text-sm md:text-lg mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">
                وردەکاری بابەت
              </label>
            </div>
            <div class="md:w-2/3">
              <input
                v-model="form.description"
                type="text"
                class="bg-gray-200 appearance-none border-2 border-gray-200 rounded w-full py-2 px-4 text-gray-700 leading-tight focus:outline-none focus:bg-white focus:border-blue-500"
              />
              <p v-if="form.errors.description" class="text-red-500 text-xs italic">
                {{ form.errors.description }}
              </p>
            </div>
          </div>

          <!-- Teacher -->
          <div class="md:flex md:items-center text-sm md:text-lg mb-6">
            <div class="md:w-1/3">
              <label class="block text-gray-700 font-bold md:text-right mb-1 md:mb-0 pr-4">
                هەڵبژاردنی مامۆستا
              </label>
            </div>
            <div class="md:w-2/3 block text-gray-600 font-bold">
              <div class="relative">
                <select
                  v-model="form.teacher_id"
                  class="block appearance-none w-full bg-gray-200 border border-gray-200 text-gray-700 py-3 px-4 pr-8 rounded leading-tight focus:outline-none focus:bg-white focus:border-gray-700"
                >
                  <option value="">--هەڵبژاردنی مامۆستا--</option>
                  <option v-for="teacher in teachers" :key="teacher.id" :value="teacher.id">
                    {{ teacher.user ? teacher.user.name : 'Unknown' }}
                  </option>
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                  <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                    <path d="M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 5.757 6.586 4.343 8z"/>
                  </svg>
                </div>
              </div>
              <p v-if="form.errors.teacher_id" class="text-red-500 text-xs italic">
                {{ form.errors.teacher_id }}
              </p>
            </div>
          </div>

          <!-- Submit -->
          <div class="md:flex md:items-center">
            <div class="md:w-1/3"></div>
            <div class="md:w-2/3">
              <button
                type="submit"
                :disabled="form.processing"
                class="shadow bg-blue-500 text-sm md:text-base hover:bg-blue-400 focus:shadow-outline focus:outline-none text-white font-bold py-2 px-4 rounded"
              >
                <span v-if="form.processing">⏳ نوێکردنەوە...</span>
                <span v-else>نوێکردنەوە</span>
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </Layout>
</template>
