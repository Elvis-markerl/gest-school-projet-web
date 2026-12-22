<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2, UserPlus } from '@lucide/vue';
import { reactive, ref } from 'vue';
import Pagination from '@/components/Pagination.vue';

defineProps<{ students: any; filters: any; activeYear: any; classes: any[] }>();
const q = ref('');
const chosen: Record<number, number | string> = reactive({});

const enroll = (studentId: number) => {
    if (!chosen[studentId]) return;
    router.post('/enrollments', { student_id: studentId, class_id: chosen[studentId] }, { preserveScroll: true });
};
</script>

<template>
    <Head title="Élèves" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Élèves</h1>
                <p class="page-subtitle">Dossiers des élèves et inscriptions par année scolaire.</p>
            </div>
            <div class="flex items-center gap-2">
                <span v-if="activeYear" class="ui-badge ui-badge-primary px-3 py-1">
                    Année active : {{ activeYear.label }}
                </span>
                <Link href="/students/create" class="ui-btn ui-btn-primary">
                    <Plus class="size-4" />
                    Nouvel élève
                </Link>
            </div>
        </div>

        <form class="search-form" @submit.prevent="router.get('/students', { q }, { preserveState: true })">
            <div class="relative w-full max-w-sm">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <input v-model="q" placeholder="Nom, prénom ou matricule" class="ui-input pl-9" />
            </div>
            <button class="ui-btn ui-btn-outline">Rechercher</button>
        </form>

        <div class="table-card">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>Matricule</th>
                        <th>Nom complet</th>
                        <th>Naissance</th>
                        <th>Sexe</th>
                        <th>Inscription</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="s in students.data" :key="s.id">
                        <td class="font-mono text-xs text-muted-foreground">{{ s.matricule }}</td>
                        <td class="font-medium">{{ s.full_name }}</td>
                        <td class="text-muted-foreground">{{ s.birth_date }}</td>
                        <td class="text-muted-foreground">{{ s.gender }}</td>
                        <td>
                            <span v-if="s.enrolled" class="ui-badge ui-badge-success">{{ s.class }}</span>
                            <span v-else class="flex flex-wrap items-center gap-1.5">
                                <select v-model="chosen[s.id]" class="ui-input h-8 w-40 text-xs">
                                    <option value="">Choisir une classe</option>
                                    <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
                                </select>
                                <button class="ui-btn ui-btn-outline ui-btn-sm" @click="enroll(s.id)">
                                    <UserPlus class="size-3.5" />
                                    Inscrire
                                </button>
                            </span>
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-3">
                                <Link :href="`/students/${s.id}/edit`" class="ui-link">
                                    <Pencil class="size-3.5" />
                                    Modifier
                                </Link>
                                <button class="ui-link-danger" @click="router.delete(`/students/${s.id}`)">
                                    <Trash2 class="size-3.5" />
                                    Supprimer
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="students.data.length === 0">
                        <td colspan="6" class="cell-empty">Aucun élève trouvé.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="students.links" :from="students.from" :to="students.to" :total="students.total" />
    </div>
</template>
