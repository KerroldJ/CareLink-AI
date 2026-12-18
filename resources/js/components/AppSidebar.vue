<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    BarChart3,
    BookHeart,
    Building2,
    CalendarCheck2,
    CalendarClock,
    Clock,
    FileUser,
    FolderKanban,
    HeartHandshake,
    Layers,
    LayoutGrid,
    ScrollText,
    Share2,
    Sparkles,
    Ticket,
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
import { index as analyticsIndex } from '@/routes/analytics';
import { index as appointmentsIndex } from '@/routes/appointments';
import { index as auditLogsIndex } from '@/routes/audit-logs';
import { index as availabilityIndex } from '@/routes/availability';
import { index as casesIndex } from '@/routes/cases';
import { index as excusePassesIndex } from '@/routes/excuse-passes';
import { index as gradeLevelsIndex } from '@/routes/grade-levels';
import { index as learnerRecordsIndex } from '@/routes/learner-records';
import { index as referralsIndex } from '@/routes/referrals';
import { index as resourcesIndex } from '@/routes/resources';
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

const isCampusAcademicStaff = computed(
    () => isPrincipalOrCounselor.value || roles.value.includes('registrar'),
);

const canViewAcademics = computed(
    () =>
        isCampusAcademicStaff.value &&
        permissions.value.includes('academics.view'),
);

const canManageSchedules = computed(
    () =>
        isCampusAcademicStaff.value &&
        permissions.value.includes('schedules.manage'),
);

const canViewLearnerRecords = computed(
    () =>
        (isCampusAcademicStaff.value || roles.value.includes('adviser')) &&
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

const canViewAppointments = computed(
    () =>
        (isPrincipalOrCounselor.value || roles.value.includes('student')) &&
        permissions.value.includes('appointments.view'),
);

const canViewExcusePasses = computed(
    () =>
        (roles.value.includes('adviser') || isPrincipalOrCounselor.value) &&
        permissions.value.includes('excuses.view'),
);

const canManageCases = computed(
    () =>
        roles.value.includes('counselor') &&
        permissions.value.includes('cases.manage'),
);

const canUseReferrals = computed(
    () =>
        (isPrincipalOrCounselor.value ||
            roles.value.includes('adviser') ||
            roles.value.includes('student')) &&
        (permissions.value.includes('referrals.create') ||
            permissions.value.includes('referrals.manage')),
);

const canViewAnalytics = computed(
    () =>
        permissions.value.includes('analytics.division') ||
        permissions.value.includes('analytics.campus'),
);

const canViewResources = computed(() =>
    permissions.value.includes('resources.view'),
);

const canViewAuditLogs = computed(
    () =>
        (roles.value.includes('admin') || isCampusAcademicStaff.value) &&
        permissions.value.includes('audit_logs.view'),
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

    if (canManageCases.value) {
        guidanceItems.push({
            title: 'Case Management',
            href: casesIndex(),
            icon: FolderKanban,
        });
    }

    if (canViewAppointments.value) {
        guidanceItems.push({
            title: 'Appointments',
            href: appointmentsIndex(),
            icon: CalendarCheck2,
        });
    }

    if (canUseReferrals.value) {
        guidanceItems.push({
            title: roles.value.includes('student')
                ? 'Request Counseling'
                : 'Referrals',
            href: referralsIndex(),
            icon: Share2,
        });
    }

    if (canViewExcusePasses.value) {
        guidanceItems.push({
            title: 'Excuse Passes',
            href: excusePassesIndex(),
            icon: Ticket,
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

    if (canViewResources.value) {
        guidanceItems.push({
            title: 'Self-Help Library',
            href: resourcesIndex(),
            icon: BookHeart,
        });
    }

    if (guidanceItems.length > 0) {
        groups.push({
            label: 'Guidance & Learner Care',
            items: guidanceItems,
        });
    }

    if (canViewAnalytics.value) {
        groups.push({
            label: 'Analytics & Reports',
            items: [
                {
                    title: 'Analytics & Heatmaps',
                    href: analyticsIndex(),
                    icon: BarChart3,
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

    if (canViewAuditLogs.value) {
        groups.push({
            label: 'Audit & Governance',
            items: [
                {
                    title: 'Audit Logs',
                    href: auditLogsIndex(),
                    icon: ScrollText,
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
