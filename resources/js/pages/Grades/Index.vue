<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowUpRight, Filter } from '@lucide/vue';
import { ref } from 'vue';
import Pagination from '@/components/Pagination.vue';

const props = defineProps<{
    assignments: any;
    classes: any[];
    subjects: any[];
    periods: any[];
    filters: any;
    activeYear: any;
}>();

const classId = ref(props.filters.class_id ?? '');
const subjectId = ref(props.filters.subject_id ?? '');
const periodId = ref(props.periods.length ? props.periods[0].id : '');

const filter = () => {
    router.get('/grades', { class_id: classId.value || undefined, subject_id: subjectId.value || undefined }, { preserveState: true });
};
</script>

<template>
    <Head title="Notes" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Saisie des notes</h1>
                <p class="page-subtitle">Choisissez une classe et une matière, puis saisissez les notes.</p>
            </div>
            <span v-if="activeYear" class="ui-badge ui-badge-primary px-3 py-1">
                Année active : {{ activeYear.label }}
            </span>
        </div>

        <div class="filter-bar">
            <label class="ui-label">
                Classe
                <select v-model="classId" class="ui-input w-44">
                    <option value="">Toutes</option>
                    <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </label>
            <label class="ui-label">
                Matière
                <select v-model="subjectId" class="ui-input w-44">
                    <option value="">Toutes</option>
                    <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
            </label>
            <label class="ui-label">
                Période
                <select v-model="periodId" class="ui-input w-48">
                    <option v-for="p in periods" :key="p.id" :value="p.id">{{ p.label }}{{ p.is_closed ? ' (clôturée)' : '' }}</option>
                </select>
            </label>
            <button class="ui-btn ui-btn-outline" @click="filter">
                <Filter class="size-4" />
                Filtrer
            </button>
        </div>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Classe</th>
                        <th>Matière</th>
                        <th>Enseignant</th>
                        <th>Coefficient</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="a in assignments.data" :key="a.id">
                        <td class="font-medium">{{ a.class }}</td>
                        <td>{{ a.subject }}</td>
                        <td class="text-muted-foreground">{{ a.teacher }}</td>
                        <td>
                            <span class="ui-badge ui-badge-muted">{{ a.coefficient }}</span>
                        </td>
                        <td class="text-right">
                            <Link :href="`/grades/${a.id}?period_id=${periodId}`" class="ui-link">
                                Saisir les notes
                                <ArrowUpRight class="size-3.5" />
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="assignments.data.length === 0">
                        <td colspan="5" class="cell-empty">Aucune affectation trouvée.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="assignments.links" :from="assignments.from" :to="assignments.to" :total="assignments.total" />
    </div>
</template>
