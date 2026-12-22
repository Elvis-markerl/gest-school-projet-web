<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();

const page = usePage();
const pageKey = computed(() => `${page.component}-${page.url.split('?')[0]}`);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div :key="pageKey" class="page-enter flex-1">
            <slot />
        </div>
    </AppLayout>
</template>
