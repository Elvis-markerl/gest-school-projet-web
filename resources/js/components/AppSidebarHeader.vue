<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage<any>();
const user = computed(() => page.props.auth?.user);

const roleLabels: Record<string, string> = {
    admin: 'Administrateur',
    secretary: 'Secrétariat',
    teacher: 'Enseignant',
    student: 'Élève',
    parent: 'Parent',
};

const roleLabel = computed(() => roleLabels[user.value?.role] ?? 'Utilisateur');
</script>

<template>
    <header
        class="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-2 border-b border-border/60 bg-background/80 px-4 backdrop-blur-md transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-14 md:px-6"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1 rounded-lg hover:bg-muted" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>
        <div v-if="user" class="flex items-center gap-2 text-sm">
            <span class="ui-badge ui-badge-primary">{{ roleLabel }}</span>
            <span class="hidden text-muted-foreground sm:inline">{{ user.name }}</span>
        </div>
    </header>
</template>
