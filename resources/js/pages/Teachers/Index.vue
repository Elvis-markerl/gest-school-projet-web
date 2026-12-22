<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import Pagination from '@/components/Pagination.vue';

defineProps<{ teachers: any; filters: any }>();
const q = ref('');
</script>

<template>
    <Head title="Enseignants" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Enseignants</h1>
                <p class="page-subtitle">Équipe pédagogique et comptes de connexion.</p>
            </div>
            <Link href="/teachers/create" class="ui-btn ui-btn-primary">
                <Plus class="size-4" />
                Nouvel enseignant
            </Link>
        </div>

        <form class="search-form" @submit.prevent="router.get('/teachers', { q }, { preserveState: true })">
            <div class="relative w-full max-w-sm">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input v-model="q" placeholder="Nom ou e-mail" class="ui-input pl-9" />
            </div>
            <button class="ui-btn ui-btn-outline">Rechercher</button>
        </form>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>E-mail</th>
                        <th>Téléphone</th>
                        <th>Affectations</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="t in teachers.data" :key="t.id">
                        <td class="font-medium">{{ t.name }}</td>
                        <td class="text-muted-foreground">{{ t.email }}</td>
                        <td class="text-muted-foreground">{{ t.phone ?? '—' }}</td>
                        <td>
                            <span class="ui-badge ui-badge-primary">{{ t.assignments_count }}</span>
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-3">
                                <Link :href="`/teachers/${t.id}/edit`" class="ui-link">
                                    <Pencil class="size-3.5" />
                                    Modifier
                                </Link>
                                <button class="ui-link-danger" @click="router.delete(`/teachers/${t.id}`)">
                                    <Trash2 class="size-3.5" />
                                    Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="teachers.data.length === 0">
                        <td colspan="5" class="cell-empty">Aucun enseignant trouvé.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="teachers.links" :from="teachers.from" :to="teachers.to" :total="teachers.total" />
    </div>
</template>
