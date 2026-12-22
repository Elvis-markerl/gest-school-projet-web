<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    CalendarDays,
    ClipboardList,
    FileText,
    GraduationCap,
    LayoutGrid,
    Library,
    School,
    UserCheck,
    UserCog,
    Users,
    Wallet,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';

type NavItem = { title: string; href: string; icon: Component };

const page = usePage<any>();
const role = computed<string>(() => page.props.auth?.user?.role ?? '');
const currentUrl = computed(() => {
    const url = page.url.split('?')[0];

    return url.length > 1 ? url.replace(/\/$/, '') : url;
});

type NavSection = { label: string; items: NavItem[] };

const sectionsByRole: Record<string, NavSection[]> = {
    admin: [
        {
            label: 'Pilotage',
            items: [
                { title: 'Tableau de bord', href: '/dashboard', icon: LayoutGrid },
            ],
        },
        {
            label: 'Scolarité',
            items: [
                { title: 'Élèves', href: '/students', icon: Users },
                { title: 'Enseignants', href: '/teachers', icon: GraduationCap },
                { title: 'Affectations', href: '/assignments', icon: UserCheck },
                { title: 'Classes', href: '/classes', icon: School },
                { title: 'Matières', href: '/subjects', icon: Library },
                { title: 'Années scolaires', href: '/school-years', icon: BookOpen },
            ],
        },
        {
            label: 'Vie scolaire',
            items: [
                { title: 'Notes', href: '/grades', icon: ClipboardList },
                { title: 'Bulletins', href: '/bulletins', icon: FileText },
                { title: 'Absences', href: '/absences', icon: CalendarDays },
                { title: 'Emploi du temps', href: '/timetable', icon: CalendarDays },
            ],
        },
        {
            label: 'Finances & accès',
            items: [
                { title: 'Paiements', href: '/payments', icon: Wallet },
                { title: 'Comptes', href: '/users', icon: UserCog },
            ],
        },
    ],
    secretary: [
        {
            label: 'Secrétariat',
            items: [
                { title: 'Tableau de bord', href: '/dashboard', icon: LayoutGrid },
                { title: 'Élèves', href: '/students', icon: Users },
                { title: 'Paiements', href: '/payments', icon: Wallet },
                { title: 'Emploi du temps', href: '/timetable', icon: CalendarDays },
            ],
        },
    ],
    teacher: [
        {
            label: 'Enseignement',
            items: [
                { title: 'Tableau de bord', href: '/dashboard', icon: LayoutGrid },
                { title: 'Notes', href: '/grades', icon: ClipboardList },
                { title: 'Bulletins', href: '/bulletins', icon: FileText },
                { title: 'Absences', href: '/absences', icon: CalendarDays },
                { title: 'Emploi du temps', href: '/timetable', icon: CalendarDays },
            ],
        },
    ],
    student: [
        {
            label: 'Mon espace',
            items: [
                { title: 'Tableau de bord', href: '/dashboard', icon: LayoutGrid },
                { title: 'Mes notes', href: '/mon-espace/notes', icon: ClipboardList },
                { title: 'Mes bulletins', href: '/mon-espace/bulletins', icon: FileText },
                { title: 'Mes absences', href: '/mon-espace/absences', icon: CalendarDays },
                { title: 'Mes paiements', href: '/mon-espace/paiements', icon: Wallet },
                { title: 'Emploi du temps', href: '/timetable', icon: CalendarDays },
            ],
        },
    ],
    parent: [
        {
            label: 'Espace parent',
            items: [
                { title: 'Tableau de bord', href: '/dashboard', icon: LayoutGrid },
                { title: 'Notes', href: '/mon-espace/notes', icon: ClipboardList },
                { title: 'Bulletins', href: '/mon-espace/bulletins', icon: FileText },
                { title: 'Absences', href: '/mon-espace/absences', icon: CalendarDays },
                { title: 'Paiements', href: '/mon-espace/paiements', icon: Wallet },
                { title: 'Emploi du temps', href: '/timetable', icon: CalendarDays },
            ],
        },
    ],
};

const sections = computed<NavSection[]>(() => sectionsByRole[role.value] ?? []);

const isActive = (href: string): boolean => {
    if (href === '/dashboard') {
        return currentUrl.value === '/dashboard';
    }

    return (
        currentUrl.value === href ||
        currentUrl.value.startsWith(href + '/')
    );
};
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader class="px-2 pt-3 pb-1">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="h-14 rounded-xl px-2 hover:bg-sidebar-accent/60 data-[active=true]:bg-transparent"
                    >
                        <Link href="/dashboard" class="flex items-center gap-2">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="px-2 py-2">
            <SidebarGroup v-for="section in sections" :key="section.label" class="p-0">
                <SidebarGroupLabel
                    class="px-3 text-[10px] font-semibold tracking-[0.14em] text-sidebar-foreground/45 uppercase group-data-[collapsible=icon]:hidden"
                >
                    {{ section.label }}
                </SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu class="gap-0.5">
                        <SidebarMenuItem v-for="item in section.items" :key="item.href">
                            <SidebarMenuButton
                                as-child
                                :is-active="isActive(item.href)"
                                :tooltip="item.title"
                                class="h-9 rounded-lg px-3 text-sidebar-foreground/80 transition-all duration-150 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-accent data-[active=true]:font-semibold data-[active=true]:text-sidebar-accent-foreground data-[active=true]:shadow-[inset_3px_0_0_0_var(--sidebar-primary)] data-[active=true]:[&>svg]:text-sidebar-primary"
                            >
                                <Link
                                    :href="item.href"
                                    prefetch
                                    class="flex items-center gap-2.5"
                                >
                                    <component :is="item.icon" class="size-[18px] shrink-0" />
                                    <span class="truncate">{{ item.title }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
        </SidebarContent>

        <SidebarFooter class="border-t border-sidebar-border/70 p-2">
            <NavUser />
        </SidebarFooter>
        <slot />
    </Sidebar>
</template>
