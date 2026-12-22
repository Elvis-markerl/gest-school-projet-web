<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';

const props = defineProps<{ subject: any }>();
const form = useForm({ name: props.subject?.name ?? '' });
const submit = () => {
    if (props.subject) form.put(`/subjects/${props.subject.id}`);
    else form.post('/subjects');
};
</script>

<template>
    <Head :title="subject ? 'Modifier une matière' : 'Nouvelle matière'" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">{{ subject ? 'Modifier la matière' : 'Nouvelle matière' }}</h1>
                <p class="page-subtitle">Nom affiché sur les notes et les bulletins.</p>
            </div>
            <Link href="/subjects" class="ui-btn ui-btn-outline">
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
            <div class="form-actions">
                <button class="ui-btn ui-btn-primary" :disabled="form.processing">
                    <Save class="size-4" />
                    Enregistrer
                </button>
                <Link href="/subjects" class="ui-btn ui-btn-outline">Annuler</Link>
            </div>
        </form>
    </div>
</template>
