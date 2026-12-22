<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Download, FileText } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    students: any[];
    selectedStudentId: number;
    student: string;
    class?: string;
    enrollmentId?: number;
    periods: any[];
}>();

const subtitle = computed(() => [props.class ?? 'Espace élève', 'Téléchargement au format PDF'].join(' · '));
</script>

<template>
    <Head title="Mes bulletins" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Bulletins de {{ student }}</h1>
                <p class="page-subtitle">{{ subtitle }}</p>
            </div>
        </div>

        <div v-if="students.length > 1" class="flex flex-wrap items-center gap-2">
            <span class="text-sm text-muted-foreground">Élève :</span>
            <Link
                v-for="s in students"
                :key="s.id"
                :href="`/mon-espace/bulletins?student_id=${s.id}`"
                class="chip"
                :class="s.id === selectedStudentId ? 'chip-active' : ''"
            >{{ s.name }}</Link>
        </div>

        <div v-if="enrollmentId" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="p in periods" :key="p.id" class="card flex items-center justify-between gap-3 p-4 transition hover:border-primary/30 hover:shadow-md">
                <div class="flex items-center gap-3">
                    <span class="stat-icon bg-primary/10 text-primary">
                        <FileText class="size-5" />
                    </span>
                    <span class="text-sm font-semibold">{{ p.label }}</span>
                </div>
                <a :href="`/bulletins/${enrollmentId}/${p.id}/pdf`" class="ui-btn ui-btn-outline ui-btn-sm">
                    <Download class="size-3.5" />
                    PDF
                </a>
            </div>
        </div>
        <div v-else class="card p-8 text-center text-sm text-muted-foreground">
            Aucune inscription pour l'année scolaire active.
        </div>
    </div>
</template>
