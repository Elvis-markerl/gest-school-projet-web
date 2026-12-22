<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarDays,
    ClipboardList,
    ShieldCheck,
    Wallet,
} from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const features = [
    {
        icon: ClipboardList,
        title: 'Notes & bulletins',
        text: 'Saisie des notes par période et bulletins PDF prêts à imprimer.',
    },
    {
        icon: Wallet,
        title: 'Paiements & reçus',
        text: 'Suivi des versements, des soldes et des reçus en un clic.',
    },
    {
        icon: CalendarDays,
        title: 'Vie scolaire',
        text: 'Absences, emploi du temps et espace élève ou parent.',
    },
];
</script>

<template>
    <div class="min-h-svh bg-background lg:grid lg:grid-cols-[1.05fr_1fr]">
        <!-- Panneau de marque -->
        <aside
            class="relative hidden overflow-hidden bg-gradient-to-br from-indigo-950 via-indigo-900 to-violet-900 p-12 text-white lg:flex lg:flex-col lg:justify-between"
        >
            <div
                class="animate-float-slow pointer-events-none absolute -top-32 -left-24 size-[26rem] rounded-full bg-indigo-400/25 blur-3xl"
            ></div>
            <div
                class="pointer-events-none absolute -right-24 -bottom-32 size-[24rem] rounded-full bg-violet-400/25 blur-3xl"
            ></div>
            <div
                class="pointer-events-none absolute inset-0 opacity-[0.07]"
                style="
                    background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0);
                    background-size: 26px 26px;
                "
            ></div>

            <Link :href="home()" class="relative flex items-center gap-3">
                <div
                    class="flex size-11 items-center justify-center rounded-2xl bg-white/10 text-white ring-1 ring-white/25 backdrop-blur"
                >
                    <AppLogoIcon class="size-6" />
                </div>
                <div class="leading-tight">
                    <p class="text-base font-semibold tracking-tight">Gestion scolaire</p>
                    <p class="text-xs text-indigo-200/80">Espace établissement</p>
                </div>
            </Link>

            <div class="relative max-w-md">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-indigo-100 ring-1 ring-white/15"
                >
                    <ShieldCheck class="size-3.5" />
                    Plateforme sécurisée
                </span>
                <h2 class="mt-5 text-4xl leading-tight font-semibold tracking-tight">
                    La scolarité,<br />simple et claire.
                </h2>
                <p class="mt-4 text-sm leading-relaxed text-indigo-100/80">
                    Inscriptions, notes, bulletins, absences et paiements réunis
                    dans un seul espace, pensé pour toute l'équipe pédagogique.
                </p>

                <ul class="mt-8 flex flex-col gap-4">
                    <li
                        v-for="f in features"
                        :key="f.title"
                        class="flex items-start gap-3"
                    >
                        <span
                            class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/10 text-indigo-100 ring-1 ring-white/15"
                        >
                            <component :is="f.icon" class="size-4" />
                        </span>
                        <span>
                            <span class="block text-sm font-medium">{{ f.title }}</span>
                            <span class="block text-xs text-indigo-200/70">{{ f.text }}</span>
                        </span>
                    </li>
                </ul>
            </div>

            <p class="relative text-xs text-indigo-200/60">
                © {{ new Date().getFullYear() }} — Gestion scolaire
            </p>
        </aside>

        <!-- Formulaire -->
        <main class="flex min-h-svh items-center justify-center p-6 md:p-10">
            <div class="page-enter w-full max-w-md">
                <Link
                    :href="home()"
                    class="mb-8 flex items-center gap-2.5 lg:hidden"
                >
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-md shadow-indigo-500/25"
                    >
                        <AppLogoIcon class="size-5" />
                    </div>
                    <span class="text-base font-semibold tracking-tight">
                        Gestion scolaire
                    </span>
                </Link>

                <div class="mb-7 space-y-1.5">
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ title }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </div>

                <slot />
            </div>
        </main>
    </div>
</template>
