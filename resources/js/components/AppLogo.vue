<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

defineProps<{
    compact?: boolean;
}>();
</script>

<template>
    <div class="flex min-w-0 items-center gap-2.5">
        <div
            class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-400 via-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-950/30 ring-1 ring-white/20"
        >
            <AppLogoIcon class="size-5" />
        </div>
        <div
            v-if="!compact"
            class="grid min-w-0 text-left leading-tight group-data-[collapsible=icon]:hidden"
        >
            <span class="truncate text-sm font-semibold tracking-tight">
                Gestion scolaire
            </span>
            <span class="truncate text-[11px] text-sidebar-foreground/55">
                Espace établissement
            </span>
        </div>
    </div>
</template>
