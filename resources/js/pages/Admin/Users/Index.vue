<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import Pagination from '@/components/Pagination.vue';

defineProps<{
    users: any;
    filters: any;
    roles: Record<string, string>;
}>();

const q = ref('');
</script>

<template>
    <Head title="Comptes" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Comptes utilisateurs</h1>
                <p class="page-subtitle">Accès à la plateforme et rôles de chaque compte.</p>
            </div>
            <Link href="/users/create" class="ui-btn ui-btn-primary">
                <Plus class="size-4" />
                Nouveau compte
            </Link>
        </div>

        <form class="search-form" @submit.prevent="router.get('/users', { q }, { preserveState: true })">
            <div class="relative w-full max-w-sm">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input v-model="q" placeholder="Rechercher un nom ou un e-mail" class="ui-input pl-9" />
            </div>
            <button class="ui-btn ui-btn-outline">Rechercher</button>
        </form>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>E-mail</th>
                        <th>Rôle</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="u in users.data" :key="u.id">
                        <td class="font-medium">{{ u.name }}</td>
                        <td class="text-muted-foreground">{{ u.email }}</td>
                        <td>
                            <span class="ui-badge ui-badge-primary">{{ u.role_label }}</span>
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-3">
                                <Link :href="`/users/${u.id}/edit`" class="ui-link">
                                    <Pencil class="size-3.5" />
                                    Modifier
                                </Link>
                                <button class="ui-link-danger" @click="router.delete(`/users/${u.id}`)">
                                    <Trash2 class="size-3.5" />
                                    Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="users.data.length === 0">
                        <td colspan="4" class="cell-empty">Aucun compte trouvé.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="users.links" :from="users.from" :to="users.to" :total="users.total" />
    </div>
</template>
