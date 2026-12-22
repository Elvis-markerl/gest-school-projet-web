<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    CalendarDays,
    ClipboardList,
    FileText,
    GraduationCap,
    School,
    UserCheck,
    Users,
    Wallet,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Tableau de bord', href: dashboard() }],
    },
});

const props = defineProps<{
    role: string;
    activeYear: any;
    stats?: Record<string, any>;
    recentPayments?: any[];
    assignments?: any[];
    children?: any[];
}>();

const page = usePage<any>();
const userName = computed(() => page.props.auth?.user?.name ?? '');

const roleLabels: Record<string, string> = {
    admin: 'Administrateur',
    secretary: 'Secrétariat',
    teacher: 'Enseignant',
    student: 'Élève',
    parent: 'Parent',
};

const roleLabel = computed(() => roleLabels[props.role] ?? '');

const money = (value: number) => new Intl.NumberFormat('fr-FR').format(value ?? 0) + ' FCFA';

const adminCards = computed(() => [
    {
        label: 'Effectif inscrit',
        value: `${props.stats?.students ?? 0} élèves`,
        hint: 'Élèves inscrits cette année',
        icon: Users,
        tone: 'bg-indigo-100 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-300',
    },
    {
        label: 'Enseignants / classes',
        value: `${props.stats?.teachers ?? 0} / ${props.stats?.classes ?? 0}`,
        hint: 'Équipe et classes ouvertes',
        icon: GraduationCap,
        tone: 'bg-violet-100 text-violet-600 dark:bg-violet-950/60 dark:text-violet-300',
    },
    {
        label: 'Absences',
        value: `${props.stats?.absences ?? 0}`,
        hint: `${props.stats?.absence_hours ?? 0} h cumulées`,
        icon: CalendarDays,
        tone: 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
    },
    {
        label: 'Montants encaissés',
        value: money(props.stats?.paid ?? 0),
        hint: `Reste : ${money(props.stats?.remaining ?? 0)}`,
        icon: Wallet,
        tone: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
    },
]);

const teacherCards = computed(() => [
    {
        label: 'Mes affectations',
        value: `${props.stats?.assignments ?? 0}`,
        hint: 'Classes et matières',
        icon: ClipboardList,
        tone: 'bg-indigo-100 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-300',
    },
    {
        label: 'Mes classes',
        value: `${props.stats?.classes ?? 0}`,
        hint: 'Classes prises en charge',
        icon: School,
        tone: 'bg-violet-100 text-violet-600 dark:bg-violet-950/60 dark:text-violet-300',
    },
    {
        label: 'Mes élèves',
        value: `${props.stats?.students ?? 0}`,
        hint: 'Élèves dans mes classes',
        icon: Users,
        tone: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
    },
    {
        label: 'Absences saisies',
        value: `${props.stats?.absences ?? 0}`,
        hint: 'Sur mes classes',
        icon: CalendarDays,
        tone: 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
    },
]);
</script>

<template>
    <Head title="Tableau de bord" />

    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">
                    Bonjour, {{ userName }}
                </h1>
                <p class="page-subtitle">
                    Vue d'ensemble de votre espace
                    <span v-if="roleLabel">· {{ roleLabel }}</span>
                </p>
            </div>
            <span v-if="activeYear" class="ui-badge ui-badge-primary px-3 py-1 text-xs">
                Année active : {{ activeYear.label }}
            </span>
            <span v-else class="ui-badge ui-badge-danger px-3 py-1 text-xs">
                Aucune année scolaire active
            </span>
        </div>

        <!-- Admin / secrétariat -->
        <template v-if="role === 'admin' || role === 'secretary'">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div v-for="card in adminCards" :key="card.label" class="stat-card">
                    <div class="stat-icon" :class="card.tone">
                        <component :is="card.icon" class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                            {{ card.label }}
                        </p>
                        <p class="mt-1 truncate text-xl font-semibold text-foreground">
                            {{ card.value }}
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">{{ card.hint }}</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Derniers paiements</h2>
                        <p class="text-xs text-muted-foreground">Les 5 versements les plus récents</p>
                    </div>
                    <Link href="/payments" class="ui-link text-xs">
                        Voir tout
                        <ArrowUpRight class="size-3.5" />
                    </Link>
                </div>
                <div class="overflow-x-auto">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th>Reçu</th>
                                <th>Élève</th>
                                <th>Classe</th>
                                <th>Date</th>
                                <th class="text-right">Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="p in recentPayments ?? []" :key="p.id">
                                <td class="font-mono text-xs text-muted-foreground">{{ p.receipt_number }}</td>
                                <td class="font-medium">{{ p.student }}</td>
                                <td>
                                    <span class="ui-badge ui-badge-muted">{{ p.class }}</span>
                                </td>
                                <td class="text-muted-foreground">{{ p.paid_on }}</td>
                                <td class="text-right font-medium text-emerald-700 dark:text-emerald-400">
                                    {{ money(p.amount) }}
                                </td>
                            </tr>
                            <tr v-if="(recentPayments ?? []).length === 0">
                                <td colspan="5" class="cell-empty">Aucun paiement enregistré.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <Link href="/students" class="card group flex items-center gap-3 p-4 transition hover:border-primary/30 hover:shadow-md">
                    <span class="stat-icon bg-indigo-100 text-indigo-600 dark:bg-indigo-950/60 dark:text-indigo-300">
                        <Users class="size-5" />
                    </span>
                    <span class="text-sm font-medium">Gérer les élèves</span>
                </Link>
                <Link href="/grades" class="card group flex items-center gap-3 p-4 transition hover:border-primary/30 hover:shadow-md">
                    <span class="stat-icon bg-violet-100 text-violet-600 dark:bg-violet-950/60 dark:text-violet-300">
                        <ClipboardList class="size-5" />
                    </span>
                    <span class="text-sm font-medium">Saisir les notes</span>
                </Link>
                <Link href="/bulletins" class="card group flex items-center gap-3 p-4 transition hover:border-primary/30 hover:shadow-md">
                    <span class="stat-icon bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                        <FileText class="size-5" />
                    </span>
                    <span class="text-sm font-medium">Imprimer les bulletins</span>
                </Link>
            </div>
        </template>

        <!-- Enseignant -->
        <template v-if="role === 'teacher'">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div v-for="card in teacherCards" :key="card.label" class="stat-card">
                    <div class="stat-icon" :class="card.tone">
                        <component :is="card.icon" class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                            {{ card.label }}
                        </p>
                        <p class="mt-1 truncate text-xl font-semibold text-foreground">
                            {{ card.value }}
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">{{ card.hint }}</p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Mes classes et matières</h2>
                        <p class="text-xs text-muted-foreground">Accédez rapidement à la saisie des notes</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th>Classe</th>
                                <th>Matière</th>
                                <th>Coefficient</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="a in assignments ?? []" :key="a.id">
                                <td class="font-medium">{{ a.class }}</td>
                                <td>{{ a.subject }}</td>
                                <td>
                                    <span class="ui-badge ui-badge-muted">{{ a.coefficient }}</span>
                                </td>
                                <td class="text-right">
                                    <Link :href="`/grades/${a.id}`" class="ui-link">
                                        Saisir les notes
                                        <ArrowUpRight class="size-3.5" />
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="(assignments ?? []).length === 0">
                                <td colspan="4" class="cell-empty">Aucune affectation pour le moment.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>

        <!-- Élève / parent -->
        <template v-if="role === 'student' || role === 'parent'">
            <div class="grid gap-4 md:grid-cols-2">
                <div v-for="c in children ?? []" :key="c.id" class="card p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-semibold text-foreground">{{ c.name }}</h2>
                            <p class="text-sm text-muted-foreground">
                                {{ c.matricule }} · {{ c.class ?? 'Non inscrit' }}
                            </p>
                        </div>
                        <span class="stat-icon bg-primary/10 text-primary">
                            <GraduationCap class="size-5" />
                        </span>
                    </div>

                    <div class="mt-4 grid grid-cols-3 gap-2 text-sm">
                        <div class="rounded-xl bg-muted/60 p-3">
                            <p class="text-xs text-muted-foreground">Payé</p>
                            <p class="mt-0.5 font-semibold">{{ money(c.paid) }}</p>
                        </div>
                        <div class="rounded-xl bg-muted/60 p-3">
                            <p class="text-xs text-muted-foreground">Solde</p>
                            <p class="mt-0.5 font-semibold" :class="c.balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-700 dark:text-emerald-400'">
                                {{ money(c.balance) }}
                            </p>
                        </div>
                        <div class="rounded-xl bg-muted/60 p-3">
                            <p class="text-xs text-muted-foreground">Absences</p>
                            <p class="mt-0.5 font-semibold">{{ c.absence_hours }} h</p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <Link href="/mon-espace/notes" class="ui-btn ui-btn-outline ui-btn-sm">
                            <ClipboardList class="size-3.5" /> Notes
                        </Link>
                        <Link href="/mon-espace/bulletins" class="ui-btn ui-btn-outline ui-btn-sm">
                            <FileText class="size-3.5" /> Bulletins
                        </Link>
                        <Link href="/mon-espace/absences" class="ui-btn ui-btn-outline ui-btn-sm">
                            <CalendarDays class="size-3.5" /> Absences
                        </Link>
                        <Link href="/mon-espace/paiements" class="ui-btn ui-btn-outline ui-btn-sm">
                            <Wallet class="size-3.5" /> Paiements
                        </Link>
                    </div>
                </div>
                <div v-if="(children ?? []).length === 0" class="card p-8 text-center text-sm text-muted-foreground md:col-span-2">
                    Aucun élève associé à ce compte.
                </div>
            </div>
        </template>
    </div>
</template>
