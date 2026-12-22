<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    links: { url: string | null; label: string; active: boolean }[];
    from?: number | null;
    to?: number | null;
    total?: number | null;
}>();
</script>

<template>
    <div v-if="links && links.length > 3" class="mt-1 flex flex-wrap items-center justify-between gap-3 text-sm">
        <span v-if="total" class="text-muted-foreground">
            {{ from }}–{{ to }} sur {{ total }}
        </span>
        <div class="flex flex-wrap gap-1.5">
            <template v-for="(link, i) in links" :key="i">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-state
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border border-border bg-card px-3 text-xs font-medium transition hover:border-primary/40 hover:bg-accent hover:text-accent-foreground"
                    :class="link.active ? 'border-primary bg-primary text-primary-foreground shadow-sm hover:border-primary hover:bg-primary hover:text-primary-foreground' : 'text-muted-foreground'"
                    v-html="link.label"
                />
                <span
                    v-else
                    class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border border-border/50 px-3 text-xs text-muted-foreground opacity-50"
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>
