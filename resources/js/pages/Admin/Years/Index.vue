<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarPlus, CheckCircle2, Pencil, Plus, Trash2 } from '@lucide/vue';
import { reactive, ref } from 'vue';

defineProps<{ years: any[] }>();

const yearForm = useForm({ label: '', starts_on: '', ends_on: '' });
const createYear = () => yearForm.post('/school-years', { onSuccess: () => yearForm.reset() });

const periodForms = reactive<Record<number, any>>({});
const periodForm = (yearId: number) => {
    if (!periodForms[yearId]) {
        periodForms[yearId] = { label: '', starts_on: '', ends_on: '' };
    }
    return periodForms[yearId];
};
const addPeriod = (yearId: number) => {
    router.post('/periods', { school_year_id: yearId, ...periodForm(yearId) }, {
        onSuccess: () => {
            periodForms[yearId] = { label: '', starts_on: '', ends_on: '' };
        },
    });
};

const editing = ref<number | null>(null);
const editForm = useForm({ label: '', starts_on: '', ends_on: '' });
const startEdit = (year: any) => {
    editing.value = year.id;
    editForm.label = year.label;
    editForm.starts_on = year.starts_on?.substring(0, 10) ?? '';
    editForm.ends_on = year.ends_on?.substring(0, 10) ?? '';
};
const saveEdit = (yearId: number) => editForm.put(`/school-years/${yearId}`, { onSuccess: () => (editing.value = null) });
</script>

<template>
    <Head title="Années scolaires" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Années scolaires</h1>
                <p class="page-subtitle">Une seule année est active à la fois. Découpez-la en périodes.</p>
            </div>
        </div>

        <form class="filter-bar" @submit.prevent="createYear">
            <label class="ui-label">
                Libellé
                <input v-model="yearForm.label" placeholder="2027-2028" class="ui-input w-44" />
            </label>
            <label class="ui-label">
                Début
                <input v-model="yearForm.starts_on" type="date" class="ui-input" />
            </label>
            <label class="ui-label">
                Fin
                <input v-model="yearForm.ends_on" type="date" class="ui-input" />
            </label>
            <button class="ui-btn ui-btn-primary" :disabled="yearForm.processing">
                <Plus class="size-4" />
                Créer l'année
            </button>
            <span v-if="yearForm.errors.label || yearForm.errors.starts_on || yearForm.errors.ends_on" class="error-text w-full">
                Vérifiez le libellé et les dates.
            </span>
        </form>

        <div v-for="year in years" :key="year.id" class="card p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-lg font-semibold text-foreground">{{ year.label }}</span>
                        <span v-if="year.is_active" class="ui-badge ui-badge-success">
                            <CheckCircle2 class="size-3.5" />
                            Active
                        </span>
                        <span v-else class="ui-badge ui-badge-muted">Inactive</span>
                    </div>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ year.starts_on?.substring(0, 10) }} → {{ year.ends_on?.substring(0, 10) }} ·
                        {{ year.enrollments_count }} inscription(s)
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button v-if="!year.is_active" class="ui-btn ui-btn-outline ui-btn-sm" @click="router.post(`/school-years/${year.id}/activate`)">
                        <CheckCircle2 class="size-3.5" />
                        Activer
                    </button>
                    <button class="ui-btn ui-btn-outline ui-btn-sm" @click="startEdit(year)">
                        <Pencil class="size-3.5" />
                        Modifier
                    </button>
                    <button v-if="!year.is_active" class="ui-btn ui-btn-danger ui-btn-sm" @click="router.delete(`/school-years/${year.id}`)">
                        <Trash2 class="size-3.5" />
                        Supprimer
                    </button>
                </div>
            </div>

            <form v-if="editing === year.id" class="mt-4 flex flex-wrap items-end gap-3 rounded-xl border border-border/70 bg-muted/30 p-3" @submit.prevent="saveEdit(year.id)">
                <input v-model="editForm.label" class="ui-input h-9 w-36 text-sm" placeholder="Libellé" />
                <input v-model="editForm.starts_on" type="date" class="ui-input h-9 text-sm" />
                <input v-model="editForm.ends_on" type="date" class="ui-input h-9 text-sm" />
                <button class="ui-btn ui-btn-primary ui-btn-sm">Enregistrer</button>
            </form>

            <div class="mt-5">
                <h2 class="mb-2 text-sm font-semibold tracking-wide text-muted-foreground uppercase">Périodes</h2>
                <div class="overflow-x-auto rounded-xl border border-border/70">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th>Période</th>
                                <th>Début</th>
                                <th>Fin</th>
                                <th>Statut</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="p in year.periods" :key="p.id">
                                <td class="font-medium">{{ p.label }}</td>
                                <td class="text-muted-foreground">{{ p.starts_on?.substring(0, 10) ?? '—' }}</td>
                                <td class="text-muted-foreground">{{ p.ends_on?.substring(0, 10) ?? '—' }}</td>
                                <td>
                                    <span class="ui-badge" :class="p.is_closed ? 'ui-badge-warning' : 'ui-badge-success'">
                                        {{ p.is_closed ? 'Clôturée' : 'Ouverte' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-3">
                                        <button class="ui-link" @click="router.post(`/periods/${p.id}/toggle-close`)">
                                            {{ p.is_closed ? 'Réouvrir' : 'Clôturer' }}
                                        </button>
                                        <button class="ui-link-danger" @click="router.delete(`/periods/${p.id}`)">
                                            Supprimer
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="year.periods.length === 0">
                                <td colspan="5" class="cell-empty">Aucune période définie.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <form class="mt-3 flex flex-wrap items-center gap-2" @submit.prevent="addPeriod(year.id)">
                    <input v-model="periodForm(year.id).label" placeholder="Trimestre 1" class="ui-input h-9 w-36 text-sm" />
                    <input v-model="periodForm(year.id).starts_on" type="date" class="ui-input h-9 text-sm" />
                    <input v-model="periodForm(year.id).ends_on" type="date" class="ui-input h-9 text-sm" />
                    <button class="ui-btn ui-btn-outline ui-btn-sm">
                        <CalendarPlus class="size-3.5" />
                        Ajouter une période
                    </button>
                </form>
            </div>
        </div>

        <div v-if="years.length === 0" class="card p-8 text-center text-sm text-muted-foreground">
            Aucune année scolaire enregistrée.
        </div>
    </div>
</template>
