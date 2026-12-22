<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';

const props = defineProps<{
    user: any;
    roles: Record<string, string>;
}>();

const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    role: props.user?.role ?? 'secretary',
    password: '',
});

const submit = () => {
    if (props.user) {
        form.put(`/users/${props.user.id}`);
    } else {
        form.post('/users');
    }
};
</script>

<template>
    <Head :title="user ? 'Modifier un compte' : 'Nouveau compte'" />
    <div class="page">
        <div class="page-heading">
            <div>
                <h1 class="page-title">{{ user ? 'Modifier le compte' : 'Nouveau compte' }}</h1>
                <p class="page-subtitle">Identité, rôle et mot de passe de connexion.</p>
            </div>
            <Link href="/users" class="ui-btn ui-btn-outline">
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
                Rôle
                <select v-model="form.role" class="ui-input">
                    <option v-for="(label, key) in roles" :key="key" :value="key">{{ label }}</option>
                </select>
                <span v-if="form.errors.role" class="error-text">{{ form.errors.role }}</span>
            </label>
            <label class="ui-label">
                Mot de passe {{ user ? '(laisser vide pour ne pas changer)' : '' }}
                <input v-model="form.password" type="password" class="ui-input" />
                <span v-if="form.errors.password" class="error-text">{{ form.errors.password }}</span>
            </label>
            <div class="form-actions">
                <button class="ui-btn ui-btn-primary" :disabled="form.processing">
                    <Save class="size-4" />
                    Enregistrer
                </button>
                <Link href="/users" class="ui-btn ui-btn-outline">Annuler</Link>
            </div>
        </form>
    </div>
</template>
