<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ArrowRight, Eye, EyeOff, LoaderCircle, Lock, Mail } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
/* @chisel-passkeys */
import PasskeyVerify from '@/components/PasskeyVerify.vue';
/* @end-chisel-passkeys */

defineOptions({
    layout: {
        title: 'Connexion à votre espace',
        description: 'Saisissez vos identifiants pour accéder à la plateforme.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const showPassword = ref(false);
</script>

<template>
    <Head title="Connexion" />

    <div
        v-if="status"
        class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300"
    >
        {{ status }}
    </div>

    <!-- @chisel-passkeys -->
    <PasskeyVerify />
    <!-- @end-chisel-passkeys -->

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-5"
    >
        <div class="grid gap-2">
            <label
                for="email"
                class="text-sm font-medium text-foreground/85"
            >
                Adresse e-mail
            </label>
            <div class="relative">
                <Mail
                    class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    id="email"
                    type="email"
                    name="email"
                    required
                    v-focus
                    :tabindex="1"
                    autocomplete="email"
                    placeholder="vous@ecole.test"
                    class="ui-input h-11 pl-10"
                />
            </div>
            <InputError :message="errors.email" />
        </div>

        <div class="grid gap-2">
            <div class="flex items-center justify-between">
                <label
                    for="password"
                    class="text-sm font-medium text-foreground/85"
                >
                    Mot de passe
                </label>
                <TextLink
                    v-if="canResetPassword"
                    :href="request()"
                    class="text-sm font-medium text-primary hover:underline"
                    :tabindex="5"
                >
                    Mot de passe oublié ?
                </TextLink>
            </div>
            <div class="relative">
                <Lock
                    class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    id="password"
                    name="password"
                    required
                    :tabindex="2"
                    :type="showPassword ? 'text' : 'password'"
                    autocomplete="current-password"
                    placeholder="Votre mot de passe"
                    class="ui-input h-11 pr-11 pl-10"
                />
                <button
                    type="button"
                    class="absolute inset-y-0 right-0 flex cursor-pointer items-center px-3.5 text-muted-foreground transition hover:text-foreground"
                    :aria-label="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
                    :tabindex="-1"
                    @click="showPassword = !showPassword"
                >
                    <EyeOff v-if="showPassword" class="size-4" />
                    <Eye v-else class="size-4" />
                </button>
            </div>
            <InputError :message="errors.password" />
        </div>

        <div class="flex items-center justify-between">
            <label
                for="remember"
                class="flex cursor-pointer items-center gap-2.5 text-sm text-muted-foreground"
            >
                <Checkbox id="remember" name="remember" :tabindex="3" />
                <span>Se souvenir de moi</span>
            </label>
        </div>

        <button
            type="submit"
            class="ui-btn ui-btn-primary h-11 w-full shadow-md shadow-primary/20"
            :tabindex="4"
            :disabled="processing"
            data-test="login-button"
        >
            <LoaderCircle v-if="processing" class="size-4 animate-spin" />
            <span>{{ processing ? 'Connexion...' : 'Se connecter' }}</span>
            <ArrowRight v-if="!processing" class="size-4" />
        </button>
    </Form>

    <p class="mt-8 text-center text-xs text-muted-foreground">
        Accès réservé aux membres de l'établissement.
    </p>
</template>
