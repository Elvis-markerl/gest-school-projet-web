<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import Pagination from '@/components/Pagination.vue';

defineProps<{ assignments: any; filters: any; classes: any[]; activeYear: any }>();
const q = ref('');
</script>

<template>
    <Head title="Affectations" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Affectations</h1>
                <p class="page-subtitle">Enseignant / classe / matière et coefficient.</p>
            </div>
            <Link href="/assignments/create" class="ui-btn ui-btn-primary">
                <Plus class="size-4" />
                Nouvelle affectation
            </Link>
        </div>

        <form class="search-form" @submit.prevent="router.get('/assignments', { q, class_id: filters.class_id }, { preserveState: true })">
            <div class="relative w-full max-w-xs">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input v-model="q" placeholder="Matière ou enseignant" class="ui-input pl-9" />
            </div>
            <button class="ui-btn ui-btn-outline">Rechercher</button>
        </form>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Classe</th>
                        <th>Matière</th>
                        <th>Enseignant</th>
                        <th>Coefficient</th>
                        <th>Année</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="a in assignments.data" :key="a.id">
                        <td class="font-medium">{{ a.class }}</td>
                        <td>{{ a.subject }}</td>
                        <td class="text-muted-foreground">{{ a.teacher }}</td>
                        <td>
                            <span class="ui-badge ui-badge-primary">{{ a.coefficient }}</span>
                        </td>
                        <td class="text-muted-foreground">{{ a.year }}</td>
                        <td>
                            <div class="flex items-center justify-end gap-3">
                                <Link :href="`/assignments/${a.id}/edit`" class="ui-link">
                                    <Pencil class="size-3.5" />
                                    Modifier
                                </Link>
                                <button class="ui-link-danger" @click="router.delete(`/assignments/${a.id}`)">
                                    <Trash2 class="size-3.5" />
                                    Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="assignments.data.length === 0">
                        <td colspan="6" class="cell-empty">Aucune affectation trouvée.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="assignments.links" :from="assignments.from" :to="assignments.to" :total="assignments.total" />
    </div>
</template>
