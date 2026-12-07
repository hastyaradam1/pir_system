<script setup >
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import Layout from '@/layouts/AppLayout.vue' ;

import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'
import { usePage } from '@inertiajs/vue3'
import { watch } from 'vue';

const page = usePage()



watch(() => page.props.flash, (flash) => {
  if (flash?.errors) {
    toast.error(flash.errors)
  }
  if (flash?.success) {
    toast.success(flash.success)
  }
}, { deep: true, immediate: true })



const form = useForm({
    login: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
  <Layout>
  <div class="w-full max-w-md mx-auto" dir="rtl">
    <Head title="Log in" />

    <!-- Logo Section -->
    <div class="text-center mb-3">
      <img src="/images/logo/images.png" alt="Logo" class="w-32 rounded-full mx-auto" />
    </div>
    <div class="text-center text-lg mb-6">
      پەیمانگەی ڕانیەی ناحکومی
    </div>

    <form @submit.prevent="submit" class="bg-white shadow rounded px-8 pt-6 pb-8 mb-4">
      <!-- Login Field -->
      <div class="mb-4">
        <label class="block text-gray-700 text-md font-bold mb-2" for="login">
          هەژمار:
        </label>
        <Input
          id="login"
          type="text"
          v-model="form.login"
          placeholder="ئیمەیڵ یان سڕیاڵ بنووسە ...."
          :class="{'border-red-500': form.errors.login}"
        />
        <InputError :message="form.errors.login" />
      </div>

      <!-- Password Field -->
      <div class="mb-4">
        <div class="flex items-center justify-between">
          <Label for="password">وشەی نهێنی:</Label>
        </div>
        <Input
          id="password"
          type="password"
          v-model="form.password"
          placeholder="******************"
          :class="{'border-red-500': form.errors.password}"
        />
        <InputError :message="form.errors.password" />
      </div>

      <!-- Remember Me -->
      <div class="mb-6">
        <Label class="flex items-center space-x-2">
          <Checkbox v-model="form.remember" />
          <span class="text-md">بیرم بخەوە</span>
        </Label>
      </div>

      <!-- Submit Button -->
      <Button type="submit" class="w-full bg-blue-900" :disabled="form.processing">
        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin mr-2" />
        چوونەژوورەوە
      </Button>
    </form>
  </div>
  </Layout>
</template>
