<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Filter, Plus, Trash2, XCircle } from '@lucide/vue';
import { ref } from 'vue';
import Pagination from '@/components/Pagination.vue';

const props = defineProps<{
    absences: any;
    enrollments: any[];
    classes: any[];
    filters: any;
    activeYear: any;
}>();

const page = usePage<any>();
const isAdmin = page.props.auth?.user?.role === 'admin';
const classId = ref(props.filters.class_id ?? '');
const q = ref(props.filters.q ?? '');

const filter = () => router.get('/absences', { class_id: classId.value || undefined, q: q.value || undefined }, { preserveState: true });

const form = useForm({
    enrollment_id: '',
    date: new Date().toISOString().substring(0, 10),
    hours: 1,
    is_justified: false,
    reason: '',
});

const submit = () => form.post('/absences', {
    preserveScroll: true,
    onSuccess: () => form.reset('reason', 'hours', 'is_justified'),
});

const toggleJustify = (a: any) => {
    router.patch(`/absences/${a.id}`, { is_justified: !a.is_justified, reason: a.reason ?? '' }, { preserveScroll: true });
};
</script>

<template>
    <Head title="Absences" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Absences</h1>
                <p class="page-subtitle">Enregistrer et justifier les absences des élèves.</p>
            </div>
            <span v-if="activeYear" class="ui-badge ui-badge-primary px-3 py-1">
                Année active : {{ activeYear.label }}
            </span>
        </div>

        <form class="filter-bar" @submit.prevent="submit">
            <h2 class="w-full text-sm font-semibold text-foreground">Enregistrer une absence</h2>
            <label class="ui-label">
                Élève
                <select v-model="form.enrollment_id" class="ui-input w-60">
                    <option value="">Choisir un élève</option>
                    <option v-for="e in enrollments" :key="e.id" :value="e.id">{{ e.name }}</option>
                </select>
            </label>
            <label class="ui-label">
                Date
                <input v-model="form.date" type="date" class="ui-input w-40" />
            </label>
            <label class="ui-label">
                Heures
                <input v-model.number="form.hours" type="number" min="0.5" max="24" step="0.5" class="ui-input w-24" />
            </label>
            <label class="ui-label">
                Motif
                <input v-model="form.reason" placeholder="Facultatif" class="ui-input w-52" />
            </label>
            <label class="mb-2.5 flex cursor-pointer items-center gap-2 text-sm text-muted-foreground">
                <input v-model="form.is_justified" type="checkbox" class="size-4 accent-[var(--primary)]" />
                Justifiée
            </label>
            <button class="ui-btn ui-btn-primary" :disabled="form.processing">
                <Plus class="size-4" />
                Ajouter
            </button>
            <span v-if="Object.keys(form.errors).length" class="error-text w-full">Vérifiez les champs.</span>
        </form>

        <form class="search-form" @submit.prevent="filter">
            <select v-model="classId" class="ui-input h-10 w-48">
                <option value="">Toutes les classes</option>
                <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <input v-model="q" placeholder="Rechercher un élève" class="ui-input max-w-xs" />
            <button class="ui-btn ui-btn-outline">
                <Filter class="size-4" />
                Filtrer
            </button>
        </form>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Élève</th>
                        <th>Classe</th>
                        <th>Heures</th>
                        <th>Justifiée</th>
                        <th>Motif</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="a in absences.data" :key="a.id">
                        <td class="text-muted-foreground">{{ a.date }}</td>
                        <td class="font-medium">{{ a.student }}</td>
                        <td>
                            <span class="ui-badge ui-badge-muted">{{ a.class }}</span>
                        </td>
                        <td>{{ a.hours }} h</td>
                        <td>
                            <span class="ui-badge" :class="a.is_justified ? 'ui-badge-success' : 'ui-badge-warning'">
                                <CheckCircle2 v-if="a.is_justified" class="size-3" />
                                <XCircle v-else class="size-3" />
                                {{ a.is_justified ? 'Oui' : 'Non' }}
                            </span>
                        </td>
                        <td class="text-muted-foreground">{{ a.reason ?? '—' }}</td>
                        <td>
                            <div class="flex items-center justify-end gap-3">
                                <button class="ui-link" @click="toggleJustify(a)">
                                    {{ a.is_justified ? 'Déjustifier' : 'Justifier' }}
                                </button>
                                <button v-if="isAdmin" class="ui-link-danger" @click="router.delete(`/absences/${a.id}`)">
                                    <Trash2 class="size-3.5" />
                                    Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="absences.data.length === 0">
                        <td colspan="7" class="cell-empty">Aucune absence enregistrée.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="absences.links" :from="absences.from" :to="absences.to" :total="absences.total" />
    </div>
</template>
