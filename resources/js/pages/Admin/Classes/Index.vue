<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import Pagination from '@/components/Pagination.vue';

defineProps<{ classes: any; filters: any }>();
const q = ref('');
const money = (v: number) => new Intl.NumberFormat('fr-FR').format(v ?? 0) + ' FCFA';
</script>

<template>
    <Head title="Classes" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Classes</h1>
                <p class="page-subtitle">Niveaux, frais de scolarité et effectifs.</p>
            </div>
            <Link href="/classes/create" class="ui-btn ui-btn-primary">
                <Plus class="size-4" />
                Nouvelle classe
            </Link>
        </div>

        <form class="search-form" @submit.prevent="router.get('/classes', { q }, { preserveState: true })">
            <div class="relative w-full max-w-sm">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input v-model="q" placeholder="Rechercher une classe" class="ui-input pl-9" />
            </div>
            <button class="ui-btn ui-btn-outline">Rechercher</button>
        </form>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Niveau</th>
                        <th>Frais de scolarité</th>
                        <th>Élèves inscrits</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="c in classes.data" :key="c.id">
                        <td class="font-medium">{{ c.name }}</td>
                        <td>
                            <span class="ui-badge ui-badge-primary">{{ c.level }}</span>
                        </td>
                        <td>{{ money(c.tuition_fee) }}</td>
                        <td>{{ c.enrollments_count }}</td>
                        <td>
                            <div class="flex items-center justify-end gap-3">
                                <Link :href="`/classes/${c.id}/edit`" class="ui-link">
                                    <Pencil class="size-3.5" />
                                    Modifier
                                </Link>
                                <button class="ui-link-danger" @click="router.delete(`/classes/${c.id}`)">
                                    <Trash2 class="size-3.5" />
                                    Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="classes.data.length === 0">
                        <td colspan="5" class="cell-empty">Aucune classe trouvée.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="classes.links" :from="classes.from" :to="classes.to" :total="classes.total" />
    </div>
</template>
