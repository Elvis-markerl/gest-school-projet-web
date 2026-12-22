<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Info, Save } from '@lucide/vue';

const props = defineProps<{
    assignment: any;
    periods: any[];
    periodId: number;
    canEdit: boolean;
    enrollments: any[];
    grades: Record<string, any>;
}>();

const clean: Record<string, any> = {};
for (const e of props.enrollments) {
    const g = props.grades[e.id] ?? {};
    clean[e.id] = {
        interro1: g.interro1 ?? '',
        interro2: g.interro2 ?? '',
        devoir1: g.devoir1 ?? '',
        devoir2: g.devoir2 ?? '',
    };
}

const form = useForm({
    period_id: props.periodId,
    grades: clean as Record<string, any>,
});

const changePeriod = (id: number) => {
    router.get(`/grades/${props.assignment.id}`, { period_id: id }, { preserveState: true });
};

const submit = () => form.post(`/grades/${props.assignment.id}/bulk`, { preserveScroll: true });
</script>

<template>
    <Head title="Saisie des notes" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Notes — {{ assignment.class }} / {{ assignment.subject }}</h1>
                <p class="page-subtitle">
                    Enseignant : {{ assignment.teacher }} · Coefficient : {{ assignment.coefficient }} · {{ assignment.year }}
                </p>
            </div>
            <Link href="/grades" class="ui-btn ui-btn-outline">
                <ArrowLeft class="size-4" />
                Retour
            </Link>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="text-sm font-medium text-muted-foreground">Période :</span>
            <button
                v-for="p in periods"
                :key="p.id"
                class="chip"
                :class="p.id === periodId ? 'chip-active' : ''"
                @click="changePeriod(p.id)"
            >
                {{ p.label }}{{ p.is_closed ? ' (clôturée)' : '' }}
            </button>
        </div>

        <div
            v-if="!canEdit"
            class="flex items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 p-3.5 text-sm text-amber-800 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-300"
        >
            <Info class="mt-0.5 size-4 shrink-0" />
            <span>Lecture seule : cette période est clôturée ou vous n'êtes pas autorisé à la modifier.</span>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <p class="flex items-start gap-2 text-sm text-muted-foreground">
                <Info class="mt-0.5 size-4 shrink-0" />
                Moyenne de la matière = (moyenne des interrogations + devoir 1 + devoir 2) / 3. Notes entre 0 et 20.
            </p>
            <div class="table-card">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th>Élève</th>
                            <th>Interro 1</th>
                            <th>Interro 2</th>
                            <th>Devoir 1</th>
                            <th>Devoir 2</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="e in enrollments" :key="e.id">
                            <td>
                                <span class="font-medium">{{ e.name }}</span>
                                <span class="ml-1 text-xs text-muted-foreground">({{ e.matricule }})</span>
                            </td>
                            <td v-for="field in ['interro1', 'interro2', 'devoir1', 'devoir2']" :key="field">
                                <input
                                    v-model="form.grades[e.id][field]"
                                    type="number"
                                    min="0"
                                    max="20"
                                    step="0.01"
                                    :disabled="!canEdit"
                                    class="ui-input h-9 w-24 px-2 text-sm"
                                />
                            </td>
                        </tr>
                        <tr v-if="enrollments.length === 0">
                            <td colspan="5" class="cell-empty">Aucun élève inscrit dans cette classe.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <span v-if="Object.keys(form.errors).length" class="error-text">
                Certaines notes sont invalides. Chaque note doit être comprise entre 0 et 20.
            </span>
            <div v-if="canEdit">
                <button class="ui-btn ui-btn-primary" :disabled="form.processing">
                    <Save class="size-4" />
                    Enregistrer les notes
                </button>
            </div>
        </form>
    </div>
</template>
