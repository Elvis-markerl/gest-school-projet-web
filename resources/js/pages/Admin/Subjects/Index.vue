<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import Pagination from '@/components/Pagination.vue';

defineProps<{ subjects: any; filters: any }>();
const q = ref('');
</script>

<template>
    <Head title="Matières" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Matières</h1>
                <p class="page-subtitle">Liste des matières enseignées dans l'établissement.</p>
            </div>
            <Link href="/subjects/create" class="ui-btn ui-btn-primary">
                <Plus class="size-4" />
                Nouvelle matière
            </Link>
        </div>

        <form class="search-form" @submit.prevent="router.get('/subjects', { q }, { preserveState: true })">
            <div class="relative w-full max-w-sm">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input v-model="q" placeholder="Rechercher une matière" class="ui-input pl-9" />
            </div>
            <button class="ui-btn ui-btn-outline">Rechercher</button>
        </form>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Matière</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="s in subjects.data" :key="s.id">
                        <td class="font-medium">{{ s.name }}</td>
                        <td>
                            <div class="flex items-center justify-end gap-3">
                                <Link :href="`/subjects/${s.id}/edit`" class="ui-link">
                                    <Pencil class="size-3.5" />
                                    Modifier
                                </Link>
                                <button class="ui-link-danger" @click="router.delete(`/subjects/${s.id}`)">
                                    <Trash2 class="size-3.5" />
                                    Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="subjects.data.length === 0">
                        <td colspan="2" class="cell-empty">Aucune matière trouvée.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="subjects.links" :from="subjects.from" :to="subjects.to" :total="subjects.total" />
    </div>
</template>
