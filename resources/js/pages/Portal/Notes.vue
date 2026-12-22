<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Award, FileText, GraduationCap } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    students: any[];
    selectedStudentId: number;
    student: string;
    class?: string;
    periods: any[];
    periodId?: number;
    details: any[];
    average: number | null;
    rank: number | null;
    totalStudents: number;
}>();

const fmt = (v: number | null) => (v === null || v === undefined ? '—' : v.toFixed(2).replace('.', ','));

const subtitle = computed(() => [props.class, 'Résultats par période'].filter(Boolean).join(' · '));
</script>

<template>
    <Head title="Mes notes" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Notes de {{ student }}</h1>
                <p class="page-subtitle">{{ subtitle }}</p>
            </div>
            <Link href="/mon-espace/bulletins" class="ui-btn ui-btn-outline">
                <FileText class="size-4" />
                Télécharger le bulletin
            </Link>
        </div>

        <div v-if="students.length > 1" class="flex flex-wrap items-center gap-2">
            <span class="text-sm text-muted-foreground">Élève :</span>
            <Link
                v-for="s in students"
                :key="s.id"
                :href="`/mon-espace/notes?student_id=${s.id}${periodId ? `&period_id=${periodId}` : ''}`"
                class="chip"
                :class="s.id === selectedStudentId ? 'chip-active' : ''"
            >{{ s.name }}</Link>
        </div>

        <div v-if="periods.length" class="flex flex-wrap items-center gap-2">
            <span class="text-sm text-muted-foreground">Période :</span>
            <Link
                v-for="p in periods"
                :key="p.id"
                :href="`/mon-espace/notes?student_id=${selectedStudentId}&period_id=${p.id}`"
                class="chip"
                :class="p.id === periodId ? 'chip-active' : ''"
            >{{ p.label }}</Link>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary/10 text-primary">
                    <Award class="size-5" />
                </div>
                <div>
                    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Moyenne générale</p>
                    <p class="mt-1 text-xl font-semibold">
                        {{ fmt(average) }} <span class="text-sm font-normal text-muted-foreground">/ 20</span>
                    </p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-violet-100 text-violet-600 dark:bg-violet-950/60 dark:text-violet-300">
                    <GraduationCap class="size-5" />
                </div>
                <div>
                    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Rang</p>
                    <p class="mt-1 text-xl font-semibold">
                        {{ rank !== null ? `${rank} / ${totalStudents}` : '—' }}
                    </p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                    <FileText class="size-5" />
                </div>
                <div>
                    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Matières suivies</p>
                    <p class="mt-1 text-xl font-semibold">{{ details.length }}</p>
                </div>
            </div>
        </div>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Matière</th>
                        <th>Coefficient</th>
                        <th>Moyenne /20</th>
                        <th>Moyenne × Coef.</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="d in details" :key="d.assignment_id">
                        <td class="font-medium">{{ d.subject }}</td>
                        <td>
                            <span class="ui-badge ui-badge-muted">{{ d.coefficient }}</span>
                        </td>
                        <td :class="d.average === null ? 'text-muted-foreground' : d.average >= 10 ? 'font-medium text-emerald-700 dark:text-emerald-400' : 'font-medium text-red-600 dark:text-red-400'">
                            {{ fmt(d.average) }}
                        </td>
                        <td>{{ d.average !== null ? fmt(d.average * d.coefficient) : '—' }}</td>
                    </tr>
                    <tr v-if="details.length === 0">
                        <td colspan="4" class="cell-empty">Aucune note disponible.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
