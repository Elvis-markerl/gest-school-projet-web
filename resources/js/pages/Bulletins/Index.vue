<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, FileText, Filter } from '@lucide/vue';
import { ref } from 'vue';

const props = defineProps<{
    classes: any[];
    periods: any[];
    filters: any;
    results: any[];
    activeYear: any;
}>();

const classId = ref(props.filters.class_id ?? '');
const periodId = ref(props.filters.period_id ?? '');
const apply = () => {
    router.get('/bulletins', { class_id: classId.value || undefined, period_id: periodId.value || undefined });
};
const fmt = (v: number | null) => (v === null || v === undefined ? '—' : v.toFixed(2).replace('.', ','));
</script>

<template>
    <Head title="Bulletins" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Bulletins de notes</h1>
                <p class="page-subtitle">Générez les bulletins individuels ou toute la classe en PDF.</p>
            </div>
            <span v-if="activeYear" class="ui-badge ui-badge-primary px-3 py-1">
                Année active : {{ activeYear.label }}
            </span>
        </div>

        <div class="filter-bar">
            <label class="ui-label">
                Classe
                <select v-model="classId" class="ui-input w-44">
                    <option value="">Choisir</option>
                    <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </label>
            <label class="ui-label">
                Période
                <select v-model="periodId" class="ui-input w-48">
                    <option value="">Choisir</option>
                    <option v-for="p in periods" :key="p.id" :value="p.id">{{ p.label }}</option>
                </select>
            </label>
            <button class="ui-btn ui-btn-primary" @click="apply">
                <Filter class="size-4" />
                Afficher
            </button>
            <a
                v-if="filters.class_id && filters.period_id"
                :href="`/bulletins/class/${filters.class_id}/${filters.period_id}/pdf`"
                class="ui-btn ui-btn-outline"
            >
                <Download class="size-4" />
                Tous les bulletins (PDF)
            </a>
        </div>

        <div v-if="filters.class_id && filters.period_id" class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Rang</th>
                        <th>Élève</th>
                        <th>Matricule</th>
                        <th>Moyenne générale</th>
                        <th class="text-right">Bulletin PDF</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="r in results" :key="r.enrollment_id">
                        <td>
                            <span v-if="r.rank" class="ui-badge ui-badge-primary">{{ r.rank }}</span>
                            <span v-else class="text-muted-foreground">—</span>
                        </td>
                        <td class="font-medium">{{ r.name }}</td>
                        <td class="font-mono text-xs text-muted-foreground">{{ r.matricule }}</td>
                        <td>
                            <span
                                class="font-semibold"
                                :class="r.average === null ? 'text-muted-foreground' : r.average >= 10 ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'"
                            >
                                {{ fmt(r.average) }} / 20
                            </span>
                        </td>
                        <td class="text-right">
                            <a :href="`/bulletins/${r.enrollment_id}/${filters.period_id}/pdf`" class="ui-link">
                                <FileText class="size-3.5" />
                                Télécharger
                            </a>
                        </td>
                    </tr>
                    <tr v-if="results.length === 0">
                        <td colspan="5" class="cell-empty">Aucun élève inscrit dans cette classe.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-else class="card flex flex-col items-center gap-2 p-10 text-center">
            <span class="stat-icon bg-primary/10 text-primary">
                <FileText class="size-5" />
            </span>
            <p class="text-sm font-medium">Choisissez une classe et une période</p>
            <p class="text-xs text-muted-foreground">La liste des élèves et les boutons de téléchargement apparaîtront ici.</p>
        </div>
    </div>
</template>
