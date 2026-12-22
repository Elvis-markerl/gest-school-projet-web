<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';

const props = defineProps<{ teacher: any }>();
const form = useForm({
    name: props.teacher?.name ?? '',
    email: props.teacher?.email ?? '',
    phone: props.teacher?.phone ?? '',
    password: '',
});
const submit = () => {
    if (props.teacher) form.put(`/teachers/${props.teacher.id}`);
    else form.post('/teachers');
};
</script>

<template>
    <Head :title="teacher ? 'Modifier un enseignant' : 'Nouvel enseignant'" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">{{ teacher ? 'Modifier l’enseignant' : 'Nouvel enseignant' }}</h1>
                <p class="page-subtitle">Identité et accès à l'espace enseignant.</p>
            </div>
            <Link href="/teachers" class="ui-btn ui-btn-outline">
                <ArrowLeft class="size-4" />
                Retour à la liste
            </Link>
        </div>

        <form class="form-card flex flex-col gap-4" @submit.prevent="submit">
            <label class="ui-label">
                Nom
                <input v-model="form.name" class="ui-input" />
                <span v-if="form.errors.name" class="error-text">{{ form.errors.name }}</span>
            </label>
            <label class="ui-label">
                E-mail
                <input v-model="form.email" type="email" class="ui-input" />
                <span v-if="form.errors.email" class="error-text">{{ form.errors.email }}</span>
            </label>
            <label class="ui-label">
                Téléphone
                <input v-model="form.phone" class="ui-input" />
            </label>
            <label class="ui-label">
                Mot de passe {{ teacher ? '(laisser vide pour ne pas changer)' : '' }}
                <input v-model="form.password" type="password" class="ui-input" />
                <span v-if="form.errors.password" class="error-text">{{ form.errors.password }}</span>
            </label>
            <div class="form-actions">
                <button class="ui-btn ui-btn-primary" :disabled="form.processing">
                    <Save class="size-4" />
                    Enregistrer
                </button>
                <Link href="/teachers" class="ui-btn ui-btn-outline">Annuler</Link>
            </div>
        </form>
    </div>
</template>
