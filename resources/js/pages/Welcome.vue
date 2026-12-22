<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookOpen,
    CalendarDays,
    ClipboardList,
    FileText,
    Lock,
    Users,
    Wallet,
} from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { dashboard, login } from '@/routes';

const features = [
    {
        icon: Users,
        title: 'Élèves & inscriptions',
        text: 'Dossiers élèves, tuteurs et inscription par année scolaire.',
    },
    {
        icon: ClipboardList,
        title: 'Notes & moyennes',
        text: 'Interrogations, devoirs et calcul automatique des moyennes.',
    },
    {
        icon: FileText,
        title: 'Bulletins PDF',
        text: 'Bulletins individuels ou par classe, avec rang et décision.',
    },
    {
        icon: CalendarDays,
        title: 'Absences & emploi du temps',
        text: 'Suivi des absences par période et planning des cours.',
    },
    {
        icon: Wallet,
        title: 'Paiements & reçus',
        text: 'Versements, soldes et reçus PDF numérotés.',
    },
    {
        icon: Lock,
        title: 'Accès par rôle',
        text: 'Administration, secrétariat, enseignants, élèves et parents.',
    },
];
</script>

<template>
    <Head title="Accueil" />
    <div class="relative min-h-svh overflow-hidden bg-background">
        <!-- Décor de fond -->
        <div class="pointer-events-none absolute inset-x-0 top-0 -z-0 h-[34rem]">
            <div
                class="animate-float-slow absolute -top-40 -left-24 size-[30rem] rounded-full bg-indigo-400/20 blur-3xl dark:bg-indigo-500/10"
            ></div>
            <div
                class="absolute -top-32 right-0 size-[26rem] rounded-full bg-violet-400/20 blur-3xl dark:bg-violet-500/10"
            ></div>
            <div
                class="absolute inset-0 opacity-[0.35] dark:opacity-[0.15]"
                style="
                    background-image: linear-gradient(to right, oklch(0.5 0.03 275 / 0.08) 1px, transparent 1px),
                        linear-gradient(to bottom, oklch(0.5 0.03 275 / 0.08) 1px, transparent 1px);
                    background-size: 44px 44px;
                    mask-image: linear-gradient(to bottom, black, transparent 85%);
                "
            ></div>
        </div>

        <div class="relative mx-auto flex min-h-svh w-full max-w-6xl flex-col px-6 py-6 lg:px-8">
            <header class="flex items-center justify-between gap-4">
                <Link href="/" class="flex items-center gap-2.5">
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 via-indigo-600 to-violet-600 text-white shadow-lg shadow-indigo-500/25"
                    >
                        <AppLogoIcon class="size-5" />
                    </div>
                    <div class="leading-tight">
                        <p class="text-sm font-semibold tracking-tight">Gestion scolaire</p>
                        <p class="text-[11px] text-muted-foreground">Espace établissement</p>
                    </div>
                </Link>

                <nav class="flex items-center gap-2">
                    <template v-if="$page.props.auth.user">
                        <Link :href="dashboard()" class="ui-btn ui-btn-primary">
                            Tableau de bord
                            <ArrowRight class="size-4" />
                        </Link>
                    </template>
                    <template v-else>
                        <Link :href="login()" class="ui-btn ui-btn-outline">
                            Se connecter
                        </Link>
                    </template>
                </nav>
            </header>

            <main class="flex flex-1 flex-col justify-center py-16">
                <div class="mx-auto max-w-3xl text-center">
                    <span
                        class="ui-badge ui-badge-primary mb-5 px-3 py-1 text-xs"
                    >
                        <BookOpen class="size-3.5" />
                        Plateforme de gestion scolaire
                    </span>
                    <h1
                        class="text-4xl leading-[1.1] font-semibold tracking-tight text-foreground sm:text-5xl lg:text-6xl"
                    >
                        La gestion de votre école,
                        <span
                            class="bg-gradient-to-r from-indigo-600 to-violet-600 bg-clip-text text-transparent dark:from-indigo-400 dark:to-violet-400"
                        >
                            simple et claire.
                        </span>
                    </h1>
                    <p
                        class="mx-auto mt-5 max-w-xl text-base leading-relaxed text-muted-foreground sm:text-lg"
                    >
                        Inscriptions, notes, bulletins, absences et paiements :
                        tout votre établissement réuni dans un seul espace fluide.
                    </p>
                    <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                        <Link :href="login()" class="ui-btn ui-btn-primary h-11 px-6">
                            Accéder à mon espace
                            <ArrowRight class="size-4" />
                        </Link>
                    </div>
                </div>

                <div class="mx-auto mt-16 grid w-full max-w-5xl gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="f in features"
                        :key="f.title"
                        class="card group p-5 transition-all duration-200 hover:-translate-y-1 hover:border-primary/30 hover:shadow-md"
                    >
                        <div
                            class="mb-3 flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary transition group-hover:bg-primary group-hover:text-primary-foreground"
                        >
                            <component :is="f.icon" class="size-5" />
                        </div>
                        <h3 class="text-sm font-semibold text-foreground">{{ f.title }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-muted-foreground">
                            {{ f.text }}
                        </p>
                    </div>
                </div>
            </main>

            <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-border/60 pt-5 text-xs text-muted-foreground">
                <span>© {{ new Date().getFullYear() }} Gestion scolaire</span>
                <span>Montants en FCFA · Interface en français</span>
            </footer>
        </div>
    </div>
</template>
