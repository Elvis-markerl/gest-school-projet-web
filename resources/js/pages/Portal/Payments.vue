<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Download, Receipt, Wallet } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    students: any[];
    selectedStudentId: number;
    student: string;
    class?: string;
    tuitionFee: number;
    paid: number;
    balance: number;
    payments: any[];
}>();

const subtitle = computed(() => [props.class ?? 'Espace élève', 'Scolarité et reçus'].join(' · '));

const money = (v: number) => new Intl.NumberFormat('fr-FR').format(v ?? 0) + ' FCFA';
</script>

<template>
    <Head title="Mes paiements" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Paiements de {{ student }}</h1>
                <p class="page-subtitle">{{ subtitle }}</p>
            </div>
        </div>

        <div v-if="students.length > 1" class="flex flex-wrap items-center gap-2">
            <span class="text-sm text-muted-foreground">Élève :</span>
            <Link
                v-for="s in students"
                :key="s.id"
                :href="`/mon-espace/paiements?student_id=${s.id}`"
                class="chip"
                :class="s.id === selectedStudentId ? 'chip-active' : ''"
            >{{ s.name }}</Link>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary/10 text-primary">
                    <Wallet class="size-5" />
                </div>
                <div>
                    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Frais de scolarité</p>
                    <p class="mt-1 text-xl font-semibold">{{ money(tuitionFee) }}</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                    <Receipt class="size-5" />
                </div>
                <div>
                    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Total versé</p>
                    <p class="mt-1 text-xl font-semibold text-emerald-700 dark:text-emerald-400">{{ money(paid) }}</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" :class="balance > 0 ? 'bg-red-100 text-red-600 dark:bg-red-950/60 dark:text-red-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'">
                    <Wallet class="size-5" />
                </div>
                <div>
                    <p class="text-xs font-medium tracking-wide text-muted-foreground uppercase">Solde restant</p>
                    <p class="mt-1 text-xl font-semibold" :class="balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-700 dark:text-emerald-400'">
                        {{ money(balance) }}
                    </p>
                </div>
            </div>
        </div>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Reçu</th>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Moyen</th>
                        <th class="text-right">PDF</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in payments" :key="p.id">
                        <td class="font-mono text-xs text-muted-foreground">{{ p.receipt_number }}</td>
                        <td class="text-muted-foreground">{{ p.paid_on }}</td>
                        <td class="font-medium">{{ money(p.amount) }}</td>
                        <td class="text-muted-foreground">{{ p.method }}</td>
                        <td class="text-right">
                            <a :href="`/payments/${p.id}/receipt`" class="ui-link">
                                <Download class="size-3.5" />
                                Télécharger
                            </a>
                        </td>
                    </tr>
                    <tr v-if="payments.length === 0">
                        <td colspan="5" class="cell-empty">Aucun paiement enregistré.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
