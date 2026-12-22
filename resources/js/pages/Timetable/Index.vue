<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarDays, Clock, Plus, Trash2 } from '@lucide/vue';

const props = defineProps<{
    classes: any[];
    selectedClassId: number | null;
    slots: any[];
    assignments: any[];
    days: string[];
    canManage: boolean;
    activeYear: any;
}>();

const form = useForm({
    teaching_assignment_id: '',
    day: props.days[0] ?? 'lundi',
    starts_at: '08:00',
    ends_at: '10:00',
});

const changeClass = (id: number) => router.get('/timetable', { class_id: id }, { preserveState: true });

const submit = () => form.post('/timetable', {
    preserveScroll: true,
    onSuccess: () => form.reset('teaching_assignment_id'),
});
</script>

<template>
    <Head title="Emploi du temps" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">Emploi du temps</h1>
                <p class="page-subtitle">Créneaux de cours par classe et par jour.</p>
            </div>
            <span v-if="activeYear" class="ui-badge ui-badge-primary px-3 py-1">
                Année active : {{ activeYear.label }}
            </span>
        </div>

        <div class="flex flex-wrap gap-2">
            <button
                v-for="c in classes"
                :key="c.id"
                class="chip"
                :class="c.id === selectedClassId ? 'chip-active' : ''"
                @click="changeClass(c.id)"
            >
                {{ c.name }}
            </button>
        </div>

        <div v-if="selectedClassId" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <div v-for="day in days" :key="day" class="card p-4">
                <div class="mb-3 flex items-center gap-2">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
                        <CalendarDays class="size-4" />
                    </span>
                    <h2 class="text-sm font-semibold capitalize">{{ day }}</h2>
                </div>
                <div class="flex flex-col gap-2">
                    <div
                        v-for="s in slots.filter((x) => x.day === day)"
                        :key="s.id"
                        class="rounded-xl border border-border/70 bg-muted/30 p-3 text-sm transition hover:border-primary/30"
                    >
                        <p class="flex items-center gap-1.5 font-medium">
                            <Clock class="size-3.5 text-muted-foreground" />
                            {{ s.starts_at }} – {{ s.ends_at }}
                        </p>
                        <p class="mt-1">{{ s.subject }}</p>
                        <p class="mt-0.5 text-xs text-muted-foreground">{{ s.teacher }} · coef. {{ s.coefficient }}</p>
                        <button
                            v-if="canManage"
                            class="ui-link-danger mt-2 text-xs"
                            @click="router.delete(`/timetable/${s.id}`, { preserveScroll: true })"
                        >
                            <Trash2 class="size-3" />
                            Supprimer
                        </button>
                    </div>
                    <p v-if="slots.filter((x) => x.day === day).length === 0" class="rounded-xl border border-dashed border-border/80 p-3 text-center text-xs text-muted-foreground">
                        Aucun cours.
                    </p>
                </div>
            </div>
        </div>
        <div v-else class="card p-8 text-center text-sm text-muted-foreground">Aucune classe.</div>

        <form v-if="canManage && selectedClassId" class="filter-bar" @submit.prevent="submit">
            <h2 class="w-full text-sm font-semibold text-foreground">Ajouter un créneau</h2>
            <label class="ui-label">
                Cours
                <select v-model="form.teaching_assignment_id" class="ui-input w-64">
                    <option value="">Choisir</option>
                    <option v-for="a in assignments" :key="a.id" :value="a.id">{{ a.label }}</option>
                </select>
            </label>
            <label class="ui-label">
                Jour
                <select v-model="form.day" class="ui-input w-36 capitalize">
                    <option v-for="d in days" :key="d" :value="d" class="capitalize">{{ d }}</option>
                </select>
            </label>
            <label class="ui-label">
                Début
                <input v-model="form.starts_at" type="time" class="ui-input w-32" />
            </label>
            <label class="ui-label">
                Fin
                <input v-model="form.ends_at" type="time" class="ui-input w-32" />
            </label>
            <button class="ui-btn ui-btn-primary" :disabled="form.processing">
                <Plus class="size-4" />
                Ajouter
            </button>
            <span v-if="Object.keys(form.errors).length" class="error-text w-full">Vérifiez les champs du créneau.</span>
        </form>
    </div>
</template>
