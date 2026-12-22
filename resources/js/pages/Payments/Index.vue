<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { FileText, Filter, Receipt, Trash2, Wallet } from '@lucide/vue';
import { ref } from 'vue';
import Pagination from '@/components/Pagination.vue';

const props = defineProps<{
    enrollments: any;
    payments: any[];
    totals: any;
    filters: any;
    activeYear: any;
    methods: Record<string, string>;
}>();

const page = usePage<any>();
const isAdmin = page.props.auth?.user?.role === 'admin';
const q = ref(props.filters.q ?? '');
const money = (v: number) => new Intl.NumberFormat('fr-FR').format(v ?? 0) + ' FCFA';

const filter = () => router.get('/payments', { q: q.value || undefined }, { preserveState: true });

const form = useForm({
    enrollment_id: '',
    amount: 0,
    paid_on: new Date().toISOString().substring(0, 10),
    method: 'especes',
});

const selectEnrollment = (e: any) => {
    form.enrollment_id = e.id;
    form.amount = e.balance;
};

const submit = () => form.post('/payments', {
    preserveScroll: true,
    onSuccess: () => form.reset('amount'),
});
</script>

<template>
    <Head title="Paiements" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Paiements</h1>
                <p class="page-subtitle">Versements des élèves, soldes et reçus PDF.</p>
            </div>
            <span v-if="activeYear" class="ui-badge ui-badge-primary px-3 py-1">
                Année active : {{ activeYear.label }}
            </span>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary/10 text-primary">
                    <Wallet class="size-5" />
                </div>
                <div>
                    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Total attendu</p>
                    <p class="mt-1 text-xl font-semibold">{{ money(totals.expected) }}</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                    <Receipt class="size-5" />
                </div>
                <div>
                    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Total encaissé</p>
                    <p class="mt-1 text-xl font-semibold text-emerald-700 dark:text-emerald-400">{{ money(totals.paid) }}</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-red-100 text-red-600 dark:bg-red-950/60 dark:text-red-300">
                    <Wallet class="size-5" />
                </div>
                <div>
                    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Reste à encaisser</p>
                    <p class="mt-1 text-xl font-semibold text-red-600 dark:text-red-400">{{ money(totals.remaining) }}</p>
                </div>
            </div>
        </div>

        <form class="filter-bar" @submit.prevent="submit">
            <h2 class="w-full text-sm font-semibold text-foreground">Enregistrer un versement</h2>
            <label class="ui-label">
                Élève
                <select v-model="form.enrollment_id" class="ui-input w-64">
                    <option value="">Choisir un élève inscrit</option>
                    <option v-for="e in enrollments.data" :key="e.id" :value="e.id">{{ e.student }} ({{ e.class }})</option>
                </select>
            </label>
            <label class="ui-label">
                Montant (FCFA)
                <input v-model.number="form.amount" type="number" min="1" class="ui-input w-40" />
            </label>
            <label class="ui-label">
                Date
                <input v-model="form.paid_on" type="date" class="ui-input w-40" />
            </label>
            <label class="ui-label">
                Moyen
                <select v-model="form.method" class="ui-input w-40">
                    <option v-for="(label, key) in methods" :key="key" :value="key">{{ label }}</option>
                </select>
            </label>
            <button class="ui-btn ui-btn-primary" :disabled="form.processing">
                Encaisser
            </button>
            <div v-if="Object.keys(form.errors).length" class="w-full text-sm text-red-600">
                <p v-for="(err, key) in form.errors" :key="key">{{ err }}</p>
            </div>
        </form>

        <form class="search-form" @submit.prevent="filter">
            <input v-model="q" placeholder="Nom ou matricule" class="ui-input max-w-sm" />
            <button class="ui-btn ui-btn-outline">
                <Filter class="size-4" />
                Rechercher
            </button>
        </form>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Élève</th>
                        <th>Classe</th>
                        <th>Frais</th>
                        <th>Payé</th>
                        <th>Solde</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="e in enrollments.data" :key="e.id">
                        <td>
                            <span class="font-medium">{{ e.student }}</span>
                            <span class="ml-1 text-xs text-muted-foreground">({{ e.matricule }})</span>
                        </td>
                        <td>
                            <span class="ui-badge ui-badge-muted">{{ e.class }}</span>
                        </td>
                        <td>{{ money(e.tuition_fee) }}</td>
                        <td class="text-emerald-700 dark:text-emerald-400">{{ money(e.paid) }}</td>
                        <td :class="e.balance > 0 ? 'font-medium text-red-600 dark:text-red-400' : 'font-medium text-emerald-700 dark:text-emerald-400'">
                            {{ money(e.balance) }}
                        </td>
                        <td class="text-right">
                            <button v-if="e.balance > 0" class="ui-btn ui-btn-outline ui-btn-sm" @click="selectEnrollment(e)">
                                Payer
                            </button>
                            <span v-else class="ui-badge ui-badge-success">Soldé</span>
                        </td>
                    </tr>
                    <tr v-if="enrollments.data.length === 0">
                        <td colspan="6" class="cell-empty">Aucun élève inscrit.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="enrollments.links" :from="enrollments.from" :to="enrollments.to" :total="enrollments.total" />

        <div class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Derniers versements</h2>
                    <p class="text-xs text-muted-foreground">Reçus disponibles au téléchargement</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th>Reçu</th>
                            <th>Élève</th>
                            <th>Classe</th>
                            <th>Date</th>
                            <th>Montant</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="p in payments" :key="p.id">
                            <td class="font-mono text-xs text-muted-foreground">{{ p.receipt_number }}</td>
                            <td class="font-medium">{{ p.student }}</td>
                            <td>
                                <span class="ui-badge ui-badge-muted">{{ p.class }}</span>
                            </td>
                            <td class="text-muted-foreground">{{ p.paid_on }}</td>
                            <td class="font-medium">{{ money(p.amount) }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-3">
                                    <a :href="`/payments/${p.id}/receipt`" class="ui-link">
                                        <FileText class="size-3.5" />
                                        Imprimer
                                    </a>
                                    <button v-if="isAdmin" class="ui-link-danger" @click="router.delete(`/payments/${p.id}`)">
                                        <Trash2 class="size-3.5" />
                                        Supprimer
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="payments.length === 0">
                            <td colspan="6" class="cell-empty">Aucun paiement enregistré.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
