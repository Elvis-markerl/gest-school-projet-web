<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, CheckCircle2, XCircle } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    students: any[];
    selectedStudentId: number;
    student: string;
    class?: string;
    absences: any[];
    totals: any[];
    totalOfYear: number;
}>();

const subtitle = computed(() => [props.class ?? 'Espace élève', 'Détail et cumul par période'].join(' · '));
</script>

<template>
    <Head title="Mes absences" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Absences de {{ student }}</h1>
                <p class="page-subtitle">{{ subtitle }}</p>
            </div>
        </div>

        <div v-if="students.length > 1" class="flex flex-wrap items-center gap-2">
            <span class="text-sm text-muted-foreground">Élève :</span>
            <Link
                v-for="s in students"
                :key="s.id"
                :href="`/mon-espace/absences?student_id=${s.id}`"
                class="chip"
                :class="s.id === selectedStudentId ? 'chip-active' : ''"
            >{{ s.name }}</Link>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div v-for="t in totals" :key="t.period" class="stat-card">
                <div class="stat-icon bg-primary/10 text-primary">
                    <CalendarDays class="size-5" />
                </div>
                <div>
                    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">{{ t.period }}</p>
                    <p class="mt-1 text-xl font-semibold">{{ t.hours }} h</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                    <CalendarDays class="size-5" />
                </div>
                <div>
                    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Total année</p>
                    <p class="mt-1 text-xl font-semibold">{{ totalOfYear }} h</p>
                </div>
            </div>
        </div>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Heures</th>
                        <th>Justifiée</th>
                        <th>Motif</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="a in absences" :key="a.id">
                        <td class="text-muted-foreground">{{ a.date }}</td>
                        <td>{{ a.hours }} h</td>
                        <td>
                            <span class="ui-badge" :class="a.is_justified ? 'ui-badge-success' : 'ui-badge-warning'">
                                <CheckCircle2 v-if="a.is_justified" class="size-3" />
                                <XCircle v-else class="size-3" />
                                {{ a.is_justified ? 'Oui' : 'Non' }}
                            </span>
                        </td>
                        <td class="text-muted-foreground">{{ a.reason ?? '—' }}</td>
                    </tr>
                    <tr v-if="absences.length === 0">
                        <td colspan="4" class="cell-empty">Aucune absence enregistrée.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
