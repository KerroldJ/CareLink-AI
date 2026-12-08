<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Building2,
    CalendarClock,
    Clock,
    FileUser,
    HeartHandshake,
    Layers,
    LayoutGrid,
    Sparkles,
    Users,
} from '@lucide/vue';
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
import { index as alertsIndex } from '@/routes/alerts';
import { index as availabilityIndex } from '@/routes/availability';
import { index as gradeLevelsIndex } from '@/routes/grade-levels';
import { index as learnerRecordsIndex } from '@/routes/learner-records';
import { index as schedulesIndex } from '@/routes/schedules';
import { checkIn as screeningsCheckIn } from '@/routes/screenings';
import { index as tenantsIndex } from '@/routes/tenants';
import { index as triageIndex } from '@/routes/triage';
import { index as usersIndex } from '@/routes/users';
import type { NavGroup, NavItem } from '@/types';

const page = usePage();

const roles = computed<string[]>(() => page.props.auth.user?.roles ?? []);
const permissions = computed<string[]>(
    () => page.props.auth.user?.permissions ?? [],
);

const isPrincipalOrCounselor = computed(
    () =>
        roles.value.includes('principal') || roles.value.includes('counselor'),
);

const canViewAcademics = computed(
    () =>
        isPrincipalOrCounselor.value &&
        permissions.value.includes('academics.view'),
);

const canManageSchedules = computed(
    () =>
        isPrincipalOrCounselor.value &&
        permissions.value.includes('schedules.manage'),
);

const canViewLearnerRecords = computed(
    () =>
        (isPrincipalOrCounselor.value || roles.value.includes('adviser')) &&
        permissions.value.includes('records.view'),
);

const canManageAvailability = computed(
    () =>
        roles.value.includes('counselor') &&
        permissions.value.includes('appointments.manage'),
);

const canTakeScreening = computed(
    () =>
        roles.value.includes('student') &&
        permissions.value.includes('screenings.take'),
);

const canViewTriage = computed(
    () =>
        roles.value.includes('counselor') &&
        permissions.value.includes('screenings.triage'),
);

const canViewSevereAlerts = computed(
    () =>
        (roles.value.includes('admin') || isPrincipalOrCounselor.value) &&
        permissions.value.includes('alerts.severe.view'),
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

    const academicItems: NavItem[] = [];

    if (canViewAcademics.value) {
        academicItems.push({
            title: 'Grades & Sections',
            href: gradeLevelsIndex(),
            icon: Layers,
        });
    }

    if (canManageSchedules.value) {
        academicItems.push({
            title: 'Timetables & Activities',
            href: schedulesIndex(),
            icon: CalendarClock,
        });
    }

    if (academicItems.length > 0) {
        groups.push({
            label: 'Academic Management',
            items: academicItems,
        });
    }

    const guidanceItems: NavItem[] = [];

    if (canTakeScreening.value) {
        guidanceItems.push({
            title: 'Well-Being Check-In',
            href: screeningsCheckIn(),
            icon: HeartHandshake,
        });
    }

    if (canViewTriage.value) {
        guidanceItems.push({
            title: 'AI Triage Queue',
            href: triageIndex(),
            icon: Sparkles,
        });
    }

    if (canViewSevereAlerts.value) {
        guidanceItems.push({
            title: 'Severe-Case Alerts',
            href: alertsIndex(),
            icon: AlertTriangle,
        });
    }

    if (canViewLearnerRecords.value) {
        guidanceItems.push({
            title: 'Learner Records',
            href: learnerRecordsIndex(),
            icon: FileUser,
        });
    }

    if (canManageAvailability.value) {
        guidanceItems.push({
            title: 'My Availability',
            href: availabilityIndex(),
            icon: Clock,
        });
    }

    if (guidanceItems.length > 0) {
        groups.push({
            label: 'Guidance & Learner Care',
            items: guidanceItems,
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
