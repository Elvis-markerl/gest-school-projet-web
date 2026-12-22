<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';

const props = defineProps<{
    assignment: any;
    teachers: any[];
    classes: any[];
    subjects: any[];
    years: any[];
    activeYearId: number | null;
}>();

const form = useForm({
    teacher_id: props.assignment?.teacher_id ?? '',
    class_id: props.assignment?.class_id ?? '',
    subject_id: props.assignment?.subject_id ?? '',
    school_year_id: props.assignment?.school_year_id ?? props.activeYearId ?? '',
    coefficient: props.assignment?.coefficient ?? 1,
});

const submit = () => {
    if (props.assignment) form.put(`/assignments/${props.assignment.id}`);
    else form.post('/assignments');
};
</script>

<template>
    <Head :title="assignment ? 'Modifier une affectation' : 'Nouvelle affectation'" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">{{ assignment ? 'Modifier l’affectation' : 'Nouvelle affectation' }}</h1>
                <p class="page-subtitle">Reliez un enseignant, une classe et une matière pour l'année.</p>
            </div>
            <Link href="/assignments" class="ui-btn ui-btn-outline">
                <ArrowLeft class="size-4" />
                Retour à la liste
            </Link>
        </div>

        <form class="form-card flex flex-col gap-4" @submit.prevent="submit">
            <label class="ui-label">
                Enseignant
                <select v-model="form.teacher_id" class="ui-input">
                    <option value="">Choisir</option>
                    <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
                </select>
                <span v-if="form.errors.teacher_id" class="error-text">{{ form.errors.teacher_id }}</span>
            </label>
            <label class="ui-label">
                Classe
                <select v-model="form.class_id" class="ui-input">
                    <option value="">Choisir</option>
                    <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <span v-if="form.errors.class_id" class="error-text">{{ form.errors.class_id }}</span>
            </label>
            <label class="ui-label">
                Matière
                <select v-model="form.subject_id" class="ui-input">
                    <option value="">Choisir</option>
                    <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
                <span v-if="form.errors.subject_id" class="error-text">{{ form.errors.subject_id }}</span>
            </label>
            <label class="ui-label">
                Année scolaire
                <select v-model="form.school_year_id" class="ui-input">
                    <option v-for="y in years" :key="y.id" :value="y.id">{{ y.label }}{{ y.is_active ? ' (active)' : '' }}</option>
                </select>
                <span v-if="form.errors.school_year_id" class="error-text">{{ form.errors.school_year_id }}</span>
            </label>
            <label class="ui-label">
                Coefficient
                <input v-model.number="form.coefficient" type="number" min="1" max="20" class="ui-input" />
                <span v-if="form.errors.coefficient" class="error-text">{{ form.errors.coefficient }}</span>
            </label>
            <div class="form-actions">
                <button class="ui-btn ui-btn-primary" :disabled="form.processing">
                    <Save class="size-4" />
                    Enregistrer
                </button>
                <Link href="/assignments" class="ui-btn ui-btn-outline">Annuler</Link>
            </div>
        </form>
    </div>
</template>
