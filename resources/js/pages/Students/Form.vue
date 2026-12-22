<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save, Trash2, UserPlus } from '@lucide/vue';
import { reactive } from 'vue';

const props = defineProps<{ student: any; classes: any[]; activeYear: any }>();

const form = useForm({
    matricule: props.student?.matricule ?? `E${new Date().getFullYear()}-`,
    first_name: props.student?.first_name ?? '',
    last_name: props.student?.last_name ?? '',
    birth_date: props.student?.birth_date?.substring(0, 10) ?? '',
    gender: props.student?.gender ?? 'M',
    email: '',
    guardian_name: '',
    guardian_email: '',
    guardian_phone: '',
});

const enrollForm = reactive({ class_id: '' as number | string });
const enroll = () => {
    if (!enrollForm.class_id) return;
    router.post('/enrollments', { student_id: props.student.id, class_id: enrollForm.class_id }, { preserveScroll: true });
};

const submit = () => {
    if (props.student) form.put(`/students/${props.student.id}`);
    else form.post('/students');
};
</script>

<template>
    <Head :title="student ? 'Modifier un élève' : 'Nouvel élève'" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">{{ student ? 'Modifier l’élève' : 'Nouvel élève' }}</h1>
                <p class="page-subtitle">Identité, compte de connexion et parents / tuteurs.</p>
            </div>
            <Link href="/students" class="ui-btn ui-btn-outline">
                <ArrowLeft class="size-4" />
                Retour à la liste
            </Link>
        </div>

        <form class="form-card flex flex-col gap-5" @submit.prevent="submit">
            <div class="form-grid">
                <label class="ui-label">
                    Matricule
                    <input v-model="form.matricule" class="ui-input" />
                    <span v-if="form.errors.matricule" class="error-text">{{ form.errors.matricule }}</span>
                </label>
                <label class="ui-label">
                    Sexe
                    <select v-model="form.gender" class="ui-input">
                        <option value="M">Masculin</option>
                        <option value="F">Féminin</option>
                    </select>
                </label>
                <label class="ui-label">
                    Nom
                    <input v-model="form.last_name" class="ui-input" />
                    <span v-if="form.errors.last_name" class="error-text">{{ form.errors.last_name }}</span>
                </label>
                <label class="ui-label">
                    Prénom
                    <input v-model="form.first_name" class="ui-input" />
                    <span v-if="form.errors.first_name" class="error-text">{{ form.errors.first_name }}</span>
                </label>
                <label class="ui-label">
                    Date de naissance
                    <input v-model="form.birth_date" type="date" class="ui-input" />
                    <span v-if="form.errors.birth_date" class="error-text">{{ form.errors.birth_date }}</span>
                </label>
                <label class="ui-label">
                    E-mail du compte élève (facultatif)
                    <input v-model="form.email" type="email" class="ui-input" :disabled="!!student?.user" />
                    <span v-if="student?.user" class="text-xs text-muted-foreground">Compte existant : {{ student.user.email }}</span>
                    <span v-if="form.errors.email" class="error-text">{{ form.errors.email }}</span>
                </label>
            </div>

            <fieldset class="rounded-xl border border-border/70 bg-muted/30 p-4">
                <legend class="px-1 text-sm font-semibold text-foreground">Ajouter un parent / tuteur</legend>
                <div class="grid gap-4 md:grid-cols-3">
                    <label class="ui-label">
                        Nom
                        <input v-model="form.guardian_name" class="ui-input" />
                    </label>
                    <label class="ui-label">
                        E-mail (identifiant)
                        <input v-model="form.guardian_email" type="email" class="ui-input" />
                        <span v-if="form.errors.guardian_email" class="error-text">{{ form.errors.guardian_email }}</span>
                    </label>
                    <label class="ui-label">
                        Téléphone
                        <input v-model="form.guardian_phone" class="ui-input" />
                    </label>
                </div>
                <p class="mt-3 text-xs text-muted-foreground">Le mot de passe initial des comptes créés est « password ».</p>
            </fieldset>

            <div class="form-actions">
                <button class="ui-btn ui-btn-primary" :disabled="form.processing">
                    <Save class="size-4" />
                    Enregistrer
                </button>
                <Link href="/students" class="ui-btn ui-btn-outline">Annuler</Link>
            </div>
        </form>

        <template v-if="student">
            <div class="card max-w-2xl p-5">
                <h2 class="card-title mb-3">Parents / tuteurs</h2>
                <ul class="divide-y divide-border/60 text-sm">
                    <li v-for="g in student.guardians" :key="g.id" class="flex flex-wrap items-center gap-x-2 py-2.5">
                        <span class="font-medium">{{ g.name }}</span>
                        <span class="text-muted-foreground">— {{ g.email }} — {{ g.phone ?? 'sans téléphone' }}</span>
                    </li>
                    <li v-if="student.guardians.length === 0" class="py-2 text-muted-foreground">Aucun parent lié.</li>
                </ul>
            </div>

            <div class="card max-w-2xl p-5">
                <h2 class="card-title mb-3">Inscriptions</h2>
                <div class="overflow-x-auto">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th>Année</th>
                                <th>Classe</th>
                                <th class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="e in student.enrollments" :key="e.id">
                                <td>{{ e.year }}</td>
                                <td>{{ e.class }}</td>
                                <td class="text-right">
                                    <button class="ui-link-danger" @click="router.delete(`/enrollments/${e.id}`)">
                                        <Trash2 class="size-3.5" />
                                        Retirer
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="student.enrollments.length === 0">
                                <td colspan="3" class="cell-empty">Aucune inscription.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <form v-if="activeYear" class="mt-4 flex flex-wrap items-center gap-2" @submit.prevent="enroll">
                    <span class="text-sm text-muted-foreground">Inscrire en {{ activeYear.label }} :</span>
                    <select v-model="enrollForm.class_id" class="ui-input h-9 w-44 text-sm">
                        <option value="">Choisir une classe</option>
                        <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <button class="ui-btn ui-btn-outline ui-btn-sm">
                        <UserPlus class="size-3.5" />
                        Inscrire
                    </button>
                </form>
                <p v-else class="mt-3 text-sm text-red-600">Aucune année scolaire active.</p>
            </div>
        </template>
    </div>
</template>
