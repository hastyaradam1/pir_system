<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import StudentLayout from '@/layouts/app/StudentNavbar.vue';
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import type { AppPageProps } from '@/types';
import type { BreadcrumbItemType } from '@/types';

interface Props {
  breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
  breadcrumbs: () => [],
});

// Use typed page props
const page = usePage<AppPageProps>();

// Determine layout based on role
const Layout = computed(() => {
  const userRole = page.props.auth.user?.role;

  if (userRole === 'Student') return StudentLayout; // Student layout
  return AppLayout; // Authenticated non-student or guest
});
</script>

<template>
  <component :is="Layout">
    <slot />
  </component>
</template>
