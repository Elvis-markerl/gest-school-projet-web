<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';

const props = defineProps<{ schoolClass: any }>();
const form = useForm({
    name: props.schoolClass?.name ?? '',
    level: props.schoolClass?.level ?? '',
    tuition_fee: props.schoolClass?.tuition_fee ?? 0,
});
const submit = () => {
    if (props.schoolClass) form.put(`/classes/${props.schoolClass.id}`);
    else form.post('/classes');
};
</script>

<template>
    <Head :title="schoolClass ? 'Modifier une classe' : 'Nouvelle classe'" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">{{ schoolClass ? 'Modifier la classe' : 'Nouvelle classe' }}</h1>
                <p class="page-subtitle">Nom, niveau et frais annuels de scolarité.</p>
            </div>
            <Link href="/classes" class="ui-btn ui-btn-outline">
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
                Niveau
                <input v-model="form.level" placeholder="6ème" class="ui-input" />
                <span v-if="form.errors.level" class="error-text">{{ form.errors.level }}</span>
            </label>
            <label class="ui-label">
                Frais de scolarité (FCFA)
                <input v-model.number="form.tuition_fee" type="number" min="0" class="ui-input" />
                <span v-if="form.errors.tuition_fee" class="error-text">{{ form.errors.tuition_fee }}</span>
            </label>
            <div class="form-actions">
                <button class="ui-btn ui-btn-primary" :disabled="form.processing">
                    <Save class="size-4" />
                    Enregistrer
                </button>
                <Link href="/classes" class="ui-btn ui-btn-outline">Annuler</Link>
            </div>
        </form>
    </div>
</template>
