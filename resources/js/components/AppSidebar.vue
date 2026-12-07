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
import type { NavItem } from '@/types';

const page = usePage();

const permissions = computed<string[]>(
    () => page.props.auth.user?.permissions ?? [],
);

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];

    if (permissions.value.includes('tenants.view')) {
        items.push({
            title: 'School Campuses',
            href: tenantsIndex(),
            icon: Building2,
        });
    }

    if (permissions.value.includes('academics.view')) {
        items.push({
            title: 'Grades & Sections',
            href: gradeLevelsIndex(),
            icon: Layers,
        });
    }

    if (permissions.value.includes('users.view')) {
        items.push({
            title: 'Users',
            href: usersIndex(),
            icon: Users,
        });
    }

    return items;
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
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
