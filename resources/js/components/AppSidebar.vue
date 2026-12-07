<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Building2, Layers, LayoutGrid, Users } from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as gradeLevelsIndex } from '@/routes/grade-levels';
import { index as tenantsIndex } from '@/routes/tenants';
import { index as usersIndex } from '@/routes/users';
import type { NavGroup } from '@/types';

const page = usePage();

const roles = computed<string[]>(() => page.props.auth.user?.roles ?? []);
const permissions = computed<string[]>(
    () => page.props.auth.user?.permissions ?? [],
);

const canViewAcademics = computed(
    () =>
        (roles.value.includes('principal') ||
            roles.value.includes('counselor')) &&
        permissions.value.includes('academics.view'),
);

const navGroups = computed<NavGroup[]>(() => {
    const groups: NavGroup[] = [
        {
            label: 'Overview',
            items: [
                {
                    title: 'Dashboard',
                    href: dashboard(),
                    icon: LayoutGrid,
                },
            ],
        },
    ];

    if (permissions.value.includes('tenants.view')) {
        groups.push({
            label: 'Campus Management',
            items: [
                {
                    title: 'School Campuses',
                    href: tenantsIndex(),
                    icon: Building2,
                },
            ],
        });
    }

    if (canViewAcademics.value) {
        groups.push({
            label: 'Academic Management',
            items: [
                {
                    title: 'Grades & Sections',
                    href: gradeLevelsIndex(),
                    icon: Layers,
                },
            ],
        });
    }

    if (permissions.value.includes('users.view')) {
        groups.push({
            label: 'User Management',
            items: [
                {
                    title: 'Users',
                    href: usersIndex(),
                    icon: Users,
                },
            ],
        });
    }

    return groups;
});
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :groups="navGroups" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
