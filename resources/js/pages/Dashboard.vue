<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    BarChart3,
    BookHeart,
    BookOpen,
    BookUser,
    Building2,
    CalendarCheck2,
    CalendarClock,
    CalendarDays,
    CheckCircle2,
    ClipboardList,
    Clock,
    FolderKanban,
    GraduationCap,
    HeartHandshake,
    IdCard,
    Layers,
    MapPin,
    Share2,
    Shield,
    ShieldCheck,
    Sparkles,
    Ticket,
    UserCheck,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AdminDashboardCharts from '@/components/AdminDashboardCharts.vue';
import type { AdminChartsPayload } from '@/components/AdminDashboardCharts.vue';
import TenantDashboardCharts from '@/components/TenantDashboardCharts.vue';
import type { TenantChartsPayload } from '@/components/TenantDashboardCharts.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { getInitials } from '@/composables/useInitials';
import { dashboard } from '@/routes';
import { index as alertsIndex } from '@/routes/alerts';
import { index as analyticsIndex } from '@/routes/analytics';
import { index as appointmentsIndex } from '@/routes/appointments';
import { index as casesIndex } from '@/routes/cases';
import { index as excusePassesIndex } from '@/routes/excuse-passes';
import { index as gradeLevelsIndex } from '@/routes/grade-levels';
import { edit as editProfile } from '@/routes/profile';
import { index as referralsIndex } from '@/routes/referrals';
import { index as resourcesIndex } from '@/routes/resources';
import { index as schedulesIndex } from '@/routes/schedules';
import { checkIn as screeningsCheckIn } from '@/routes/screenings';
import { edit as editSecurity } from '@/routes/security';
import { index as tenantsIndex } from '@/routes/tenants';
import { index as triageIndex } from '@/routes/triage';
import { index as usersIndex } from '@/routes/users';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

type DashboardCampus = {
    id: number;
    name: string;
    code: string;
    address: string | null;
    is_active: boolean;
};

type CampusOverviewItem = {
    id: number;
    name: string;
    code: string;
    is_active: boolean;
    users_count: number;
    principals_count: number;
    counselors_count: number;
    students_count: number;
};

type AcademicSectionItem = {
    id: number;
    name: string;
    students_count: number;
};

type AcademicOverviewItem = {
    id: number;
    name: string;
    sections_count: number;
    students_count: number;
    sections: AcademicSectionItem[];
};

type RecentUserItem = {
    id: number;
    name: string;
    email: string;
    role: string | null;
    role_label: string;
    tenant_name: string | null;
    tenant_code: string | null;
    student_id_number: string | null;
    employee_id: string | null;
    grade_level: string | null;
    section: string | null;
    created_at_human: string | null;
};

type DashboardStats = {
    campuses_total: number;
    campuses_active: number;
    campuses_inactive: number;
    users_total: number;
    principals: number;
    counselors: number;
    students: number;
    assigned_students: number;
    unassigned_students: number;
    grade_levels: number;
    sections: number;
};

type DashboardHighlights = {
    open_severe_alerts: number;
    total_screenings: number;
    open_cases: number;
    appointments_completed: number;
    unreviewed_triage: number;
    urgent_triage: number;
    upcoming_appointments: number;
    pending_referrals: number;
};

type Props = {
    role:
        | 'admin'
        | 'principal'
        | 'registrar'
        | 'counselor'
        | 'adviser'
        | 'student';
    roleLabel: string;
    campus: DashboardCampus | null;
    stats: DashboardStats;
    campusesOverview: CampusOverviewItem[];
    adminCharts?: AdminChartsPayload;
    tenantCharts?: TenantChartsPayload;
    academicOverview: AcademicOverviewItem[];
    recentUsers: RecentUserItem[];
    highlights?: DashboardHighlights;
    upcomingPasses?: {
        id: number;
        excuse_pass_code: string;
        learner_name: string;
        date_display: string;
        time_display: string;
    }[];
    learnerHub?: {
        metrics: {
            upcoming_appointments: number;
            completed_appointments: number;
            check_ins_count: number;
            last_check_in_human: string | null;
            active_referrals: number;
            total_referrals: number;
            today_classes_count: number;
        };
        placement: {
            adviser_name: string | null;
            school_level_label: string | null;
        };
        todaySchedule: {
            day_label: string;
            is_today: boolean;
            items: {
                id: number;
                time_display: string;
                subject_name: string;
                teacher_name: string | null;
                is_core_subject: boolean;
            }[];
        };
        upcomingAppointments: {
            id: number;
            date_display: string;
            time_display: string;
            location: string;
            excuse_pass_code: string;
            counselor_name: string;
            mode_label: string;
            type_label: string;
            status: string;
            status_label: string;
        }[];
        recentReferrals: {
            id: number;
            status: string;
            status_label: string;
            urgency_label: string;
            counselor_name: string | null;
            created_at_display: string | null;
        }[];
        upcomingActivities: {
            id: number;
            title: string;
            type_label: string;
            date_display: string;
            time_display: string;
            blocks_counseling: boolean;
        }[];
        featuredResources: {
            id: number;
            title: string;
            category_label: string;
            summary: string;
            reading_minutes: number;
        }[];
    } | null;
};

const props = defineProps<Props>();
const page = usePage();

const authUser = computed(() => page.props.auth.user);
const firstName = computed(
    () => authUser.value?.name?.trim().split(/\s+/)[0] || 'there',
);

const isAdmin = computed(() => props.role === 'admin');
const isPrincipal = computed(() => props.role === 'principal');
const isRegistrar = computed(() => props.role === 'registrar');
const isCounselor = computed(() => props.role === 'counselor');
const isAdviser = computed(() => props.role === 'adviser');
const isStudent = computed(() => props.role === 'student');

const subtitle = computed(() => {
    if (isAdmin.value) {
        return 'Monitor school campuses, user accounts, and division-wide guidance coverage.';
    }

    if (isPrincipal.value) {
        return 'Oversee your campus staff, enrolled learners, and academic structure.';
    }

    if (isRegistrar.value) {
        return 'Manage campus teachers, class sections, timetables, and official learner rosters.';
    }

    if (isCounselor.value) {
        return 'Track enrolled learners and manage grade levels and sections for your campus.';
    }

    if (isAdviser.value) {
        return 'Monitor your advisory class learners and approved non-confidential guidance excuse notices.';
    }

    return 'Track your guidance sessions, class timetable, counseling requests, and campus profile.';
});

function referralStatusBadgeClass(status: string): string {
    switch (status) {
        case 'pending':
            return 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300';
        case 'accepted':
        case 'in_progress':
            return 'border-sky-500/30 bg-sky-500/10 text-sky-700 dark:text-sky-300';
        case 'completed':
            return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
        case 'declined':
            return 'border-destructive/30 bg-destructive/10 text-destructive';
        default:
            return 'border-border bg-muted text-muted-foreground';
    }
}

function roleBadgeClass(role: string | null): string {
    switch (role) {
        case 'admin':
            return 'border-primary/25 bg-primary/10 text-primary';
        case 'principal':
            return 'border-sky-500/25 bg-sky-500/10 text-sky-700 dark:text-sky-300';
        case 'registrar':
            return 'border-cyan-500/25 bg-cyan-500/10 text-cyan-700 dark:text-cyan-300';
        case 'counselor':
            return 'border-violet-500/25 bg-violet-500/10 text-violet-700 dark:text-violet-300';
        case 'adviser':
            return 'border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-300';
        case 'student':
            return 'border-emerald-500/25 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
        default:
            return 'border-border bg-muted text-muted-foreground';
    }
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Dashboard" />

        <!-- Page Header -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        Welcome back, {{ firstName }}
                    </h1>
                    <Badge
                        variant="outline"
                        class="gap-1 font-medium"
                        :class="roleBadgeClass(role)"
                    >
                        <ShieldCheck v-if="isPrincipal" class="size-3" />
                        <ClipboardList v-else-if="isRegistrar" class="size-3" />
                        <HeartHandshake
                            v-else-if="isCounselor"
                            class="size-3"
                        />
                        <BookUser v-else-if="isAdviser" class="size-3" />
                        <Shield v-else-if="isAdmin" class="size-3" />
                        <GraduationCap v-else class="size-3" />
                        {{ roleLabel }}
                    </Badge>
                    <Badge v-if="campus" variant="secondary" class="gap-1.5">
                        <Building2 class="size-3" />
                        {{ campus.name }} ({{ campus.code }})
                    </Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{ subtitle }}
                </p>
            </div>

            <!-- Quick Header Actions -->
            <div class="flex flex-wrap items-center gap-2">
                <template v-if="isAdmin">
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="analyticsIndex()" class="gap-1.5">
                            <BarChart3 class="size-4" />
                            Analytics &amp; Heatmaps
                        </Link>
                    </Button>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="tenantsIndex()" class="gap-1.5">
                            <Building2 class="size-4" />
                            School Campuses
                        </Link>
                    </Button>
                    <Button size="sm" as-child class="shadow-xs">
                        <Link :href="usersIndex()" class="gap-1.5">
                            <Users class="size-4" />
                            Manage Users
                        </Link>
                    </Button>
                </template>

                <template v-else-if="isPrincipal">
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="analyticsIndex()" class="gap-1.5">
                            <BarChart3 class="size-4" />
                            Campus Analytics
                        </Link>
                    </Button>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="gradeLevelsIndex()" class="gap-1.5">
                            <Layers class="size-4" />
                            Grades &amp; Sections
                        </Link>
                    </Button>
                    <Button size="sm" as-child class="shadow-xs">
                        <Link :href="usersIndex()" class="gap-1.5">
                            <Users class="size-4" />
                            Manage Users
                        </Link>
                    </Button>
                </template>

                <template v-else-if="isRegistrar">
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="schedulesIndex()" class="gap-1.5">
                            <CalendarClock class="size-4" />
                            Timetables
                        </Link>
                    </Button>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="gradeLevelsIndex()" class="gap-1.5">
                            <Layers class="size-4" />
                            Grades &amp; Sections
                        </Link>
                    </Button>
                    <Button size="sm" as-child class="shadow-xs">
                        <Link :href="usersIndex()" class="gap-1.5">
                            <Users class="size-4" />
                            Manage Teachers &amp; Learners
                        </Link>
                    </Button>
                </template>

                <template v-else-if="isCounselor">
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="triageIndex()" class="gap-1.5">
                            <Sparkles class="size-4" />
                            AI Triage ({{ highlights?.unreviewed_triage ?? 0 }})
                        </Link>
                    </Button>
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="casesIndex()" class="gap-1.5">
                            <FolderKanban class="size-4" />
                            Cases ({{ highlights?.open_cases ?? 0 }})
                        </Link>
                    </Button>
                    <Button size="sm" as-child class="shadow-xs">
                        <Link :href="appointmentsIndex()" class="gap-1.5">
                            <CalendarCheck2 class="size-4" />
                            Appointments
                        </Link>
                    </Button>
                </template>

                <template v-else-if="isAdviser">
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="excusePassesIndex()" class="gap-1.5">
                            <Ticket class="size-4" />
                            Excuse Passes
                        </Link>
                    </Button>
                    <Button size="sm" as-child class="shadow-xs">
                        <Link :href="referralsIndex()" class="gap-1.5">
                            <Share2 class="size-4" />
                            Refer a Learner
                        </Link>
                    </Button>
                </template>

                <template v-else-if="isStudent">
                    <Button variant="outline" size="sm" as-child>
                        <Link :href="referralsIndex()" class="gap-1.5">
                            <Share2 class="size-4" />
                            Request Counseling
                        </Link>
                    </Button>
                    <Button size="sm" as-child class="shadow-xs">
                        <Link :href="screeningsCheckIn()" class="gap-1.5">
                            <HeartHandshake class="size-4" />
                            Well-Being Check-In
                        </Link>
                    </Button>
                </template>
            </div>
        </div>

        <!-- Anonymized Severe-Case Alert Banner (Admin / Principal / Counselor) -->
        <Card
            v-if="
                (isAdmin || isPrincipal || isCounselor) &&
                (highlights?.open_severe_alerts ?? 0) > 0
            "
            class="border-destructive/40 bg-destructive/6 shadow-xs"
        >
            <CardContent
                class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-start gap-3">
                    <AlertTriangle
                        class="mt-0.5 size-5 shrink-0 text-destructive"
                    />
                    <div class="flex flex-col gap-0.5">
                        <span class="text-sm font-semibold text-foreground">
                            {{ highlights?.open_severe_alerts }} Open Anonymized
                            Severe-Case
                            {{
                                (highlights?.open_severe_alerts ?? 0) === 1
                                    ? 'Alert'
                                    : 'Alerts'
                            }}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            High/Urgent well-being screening flags require
                            oversight acknowledgment (strictly anonymized per RA
                            12080).
                        </span>
                    </div>
                </div>
                <Button variant="destructive" size="sm" as-child class="w-fit">
                    <Link :href="alertsIndex()" class="gap-1.5">
                        Review Alerts
                        <ArrowRight class="size-3.5" />
                    </Link>
                </Button>
            </CardContent>
        </Card>

        <!-- ADMIN DASHBOARD -->
        <template v-if="isAdmin">
            <!-- KPI Row -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            School Campuses
                        </CardTitle>
                        <div
                            class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                        >
                            <Building2 class="size-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight">
                            {{ stats.campuses_total }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ stats.campuses_active }} active &bull;
                            {{ stats.campuses_inactive }} inactive
                        </p>
                    </CardContent>
                </Card>

                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            Total Accounts
                        </CardTitle>
                        <div
                            class="flex size-8 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-400"
                        >
                            <Users class="size-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight">
                            {{ stats.users_total }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Across all school campuses
                        </p>
                    </CardContent>
                </Card>

                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            Campus Leadership &amp; Guidance
                        </CardTitle>
                        <div
                            class="flex size-8 items-center justify-center rounded-lg bg-violet-500/12 text-violet-600 dark:text-violet-400"
                        >
                            <HeartHandshake class="size-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight">
                            {{ stats.principals + stats.counselors }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ stats.principals }} principals &bull;
                            {{ stats.counselors }} counselors
                        </p>
                    </CardContent>
                </Card>

                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            Enrolled Students
                        </CardTitle>
                        <div
                            class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400"
                        >
                            <GraduationCap class="size-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight">
                            {{ stats.students }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ stats.assigned_students }} placed in grades &amp;
                            sections
                        </p>
                    </CardContent>
                </Card>
            </div>

            <!-- Division Data Graphs (Bar, Pie/Doughnut, Line) -->
            <AdminDashboardCharts v-if="adminCharts" :charts="adminCharts" />

            <!-- Main Content Grid -->
            <div class="grid gap-6 lg:grid-cols-12">
                <!-- School Campuses Overview -->
                <Card class="border-border/80 shadow-xs lg:col-span-7">
                    <CardHeader
                        class="flex flex-row items-center justify-between gap-4 border-b border-border/70 pb-4"
                    >
                        <div>
                            <CardTitle class="text-base">
                                School Campuses Overview
                            </CardTitle>
                            <CardDescription>
                                Active campuses ranked by enrolled accounts.
                            </CardDescription>
                        </div>
                        <Button variant="ghost" size="sm" as-child>
                            <Link
                                :href="tenantsIndex()"
                                class="gap-1 text-xs text-primary"
                            >
                                View all
                                <ArrowRight class="size-3.5" />
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent class="p-4 sm:p-5">
                        <div
                            v-if="campusesOverview.length === 0"
                            class="flex flex-col items-center justify-center gap-3 px-6 py-10 text-center"
                        >
                            <div
                                class="flex size-11 items-center justify-center rounded-2xl bg-primary/10 text-primary"
                            >
                                <Building2 class="size-5" />
                            </div>
                            <div class="space-y-1">
                                <p
                                    class="text-sm font-semibold text-foreground"
                                >
                                    No school campuses yet
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Create your first school campus to start
                                    onboarding principals and guidance staff.
                                </p>
                            </div>
                            <Button size="sm" as-child class="mt-1">
                                <Link :href="tenantsIndex()">
                                    Add School Campus
                                </Link>
                            </Button>
                        </div>

                        <div v-else class="flex flex-col gap-3">
                            <Link
                                v-for="item in campusesOverview"
                                :key="item.id"
                                :href="
                                    usersIndex({
                                        query: { tenant_id: String(item.id) },
                                    })
                                "
                                class="group flex flex-col gap-3 rounded-xl border border-border/80 bg-card p-3.5 transition-colors hover:border-primary/40 hover:bg-muted/25 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <div
                                        class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                                    >
                                        <Building2 class="size-4" />
                                    </div>
                                    <div class="flex min-w-0 flex-col gap-0.5">
                                        <div
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <span
                                                class="truncate text-sm font-semibold text-foreground group-hover:text-primary"
                                            >
                                                {{ item.name }}
                                            </span>
                                            <Badge
                                                variant="outline"
                                                class="text-[11px]"
                                            >
                                                {{ item.code }}
                                            </Badge>
                                            <Badge
                                                :variant="
                                                    item.is_active
                                                        ? 'secondary'
                                                        : 'outline'
                                                "
                                                class="text-[11px]"
                                                :class="
                                                    item.is_active
                                                        ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-300'
                                                        : 'text-muted-foreground'
                                                "
                                            >
                                                {{
                                                    item.is_active
                                                        ? 'Active'
                                                        : 'Inactive'
                                                }}
                                            </Badge>
                                        </div>
                                        <span
                                            class="text-xs text-muted-foreground"
                                        >
                                            {{ item.principals_count }}
                                            principals &bull;
                                            {{ item.counselors_count }}
                                            counselors &bull;
                                            {{ item.students_count }} students
                                        </span>
                                    </div>
                                </div>

                                <div
                                    class="flex shrink-0 items-center gap-2 text-xs font-medium text-muted-foreground"
                                >
                                    <span
                                        class="rounded-full bg-muted px-2.5 py-1 text-foreground"
                                    >
                                        {{ item.users_count }} users
                                    </span>
                                    <ArrowRight
                                        class="size-3.5 transition-transform group-hover:translate-x-0.5 group-hover:text-primary"
                                    />
                                </div>
                            </Link>
                        </div>
                    </CardContent>
                </Card>

                <!-- Right Column: Recent Accounts & Quick Modules -->
                <div class="flex flex-col gap-6 lg:col-span-5">
                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between gap-4 border-b border-border/70 pb-4"
                        >
                            <div>
                                <CardTitle class="text-base">
                                    Recent Accounts
                                </CardTitle>
                                <CardDescription>
                                    Latest users created across campuses.
                                </CardDescription>
                            </div>
                            <Button variant="ghost" size="sm" as-child>
                                <Link
                                    :href="usersIndex()"
                                    class="gap-1 text-xs text-primary"
                                >
                                    View all
                                    <ArrowRight class="size-3.5" />
                                </Link>
                            </Button>
                        </CardHeader>
                        <CardContent class="p-4">
                            <p
                                v-if="recentUsers.length === 0"
                                class="py-6 text-center text-xs text-muted-foreground"
                            >
                                No user accounts found yet.
                            </p>
                            <div v-else class="flex flex-col gap-3">
                                <div
                                    v-for="member in recentUsers"
                                    :key="member.id"
                                    class="flex items-center justify-between gap-3"
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-3"
                                    >
                                        <Avatar class="size-8 shrink-0">
                                            <AvatarFallback
                                                class="bg-primary/10 text-xs font-semibold text-primary"
                                            >
                                                {{ getInitials(member.name) }}
                                            </AvatarFallback>
                                        </Avatar>
                                        <div class="flex min-w-0 flex-col">
                                            <span
                                                class="truncate text-sm font-medium text-foreground"
                                            >
                                                {{ member.name }}
                                            </span>
                                            <span
                                                class="truncate text-xs text-muted-foreground"
                                            >
                                                {{
                                                    member.tenant_code
                                                        ? `${member.tenant_code} · `
                                                        : ''
                                                }}{{ member.email }}
                                            </span>
                                        </div>
                                    </div>
                                    <Badge
                                        variant="outline"
                                        class="shrink-0 text-[11px]"
                                        :class="roleBadgeClass(member.role)"
                                    >
                                        {{ member.role_label }}
                                    </Badge>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card class="border-border/80 shadow-xs">
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base">
                                Quick Modules
                            </CardTitle>
                            <CardDescription>
                                Jump straight to system administration areas.
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-2 pt-0">
                            <Link
                                :href="tenantsIndex()"
                                class="group flex items-center justify-between rounded-xl border border-border/80 p-3 transition-colors hover:border-primary/40 hover:bg-muted/30"
                            >
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                                    >
                                        <Building2 class="size-4" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-medium text-foreground"
                                        >
                                            Campus Management
                                        </span>
                                        <span
                                            class="text-xs text-muted-foreground"
                                        >
                                            Add or configure school campuses
                                        </span>
                                    </div>
                                </div>
                                <ArrowRight
                                    class="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:text-primary"
                                />
                            </Link>

                            <Link
                                :href="usersIndex()"
                                class="group flex items-center justify-between rounded-xl border border-border/80 p-3 transition-colors hover:border-primary/40 hover:bg-muted/30"
                            >
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex size-8 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-400"
                                    >
                                        <Users class="size-4" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-medium text-foreground"
                                        >
                                            User Management
                                        </span>
                                        <span
                                            class="text-xs text-muted-foreground"
                                        >
                                            Manage principals, counselors, and
                                            students
                                        </span>
                                    </div>
                                </div>
                                <ArrowRight
                                    class="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:text-primary"
                                />
                            </Link>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </template>

        <!-- PRINCIPAL, REGISTRAR & GUIDANCE COUNSELOR DASHBOARD -->
        <template v-else-if="isPrincipal || isRegistrar || isCounselor">
            <!-- KPI Row -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <template v-if="isPrincipal">
                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between space-y-0 pb-2"
                        >
                            <CardTitle
                                class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Campus Accounts
                            </CardTitle>
                            <div
                                class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            >
                                <Users class="size-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div class="text-2xl font-bold tracking-tight">
                                {{ stats.users_total }}
                            </div>
                            <p class="text-xs text-muted-foreground">
                                Active accounts in your campus
                            </p>
                        </CardContent>
                    </Card>

                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between space-y-0 pb-2"
                        >
                            <CardTitle
                                class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Guidance Counselors
                            </CardTitle>
                            <div
                                class="flex size-8 items-center justify-center rounded-lg bg-violet-500/12 text-violet-600 dark:text-violet-400"
                            >
                                <HeartHandshake class="size-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div class="text-2xl font-bold tracking-tight">
                                {{ stats.counselors }}
                            </div>
                            <p class="text-xs text-muted-foreground">
                                Guidance staff assigned
                            </p>
                        </CardContent>
                    </Card>

                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between space-y-0 pb-2"
                        >
                            <CardTitle
                                class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Enrolled Students
                            </CardTitle>
                            <div
                                class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400"
                            >
                                <GraduationCap class="size-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div class="text-2xl font-bold tracking-tight">
                                {{ stats.students }}
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ stats.assigned_students }} placed in sections
                            </p>
                        </CardContent>
                    </Card>

                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between space-y-0 pb-2"
                        >
                            <CardTitle
                                class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Grades &amp; Sections
                            </CardTitle>
                            <div
                                class="flex size-8 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-400"
                            >
                                <Layers class="size-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div class="text-2xl font-bold tracking-tight">
                                {{ stats.grade_levels }}
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ stats.sections }} active class sections
                            </p>
                        </CardContent>
                    </Card>
                </template>

                <template v-else>
                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between space-y-0 pb-2"
                        >
                            <CardTitle
                                class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Enrolled Students
                            </CardTitle>
                            <div
                                class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400"
                            >
                                <GraduationCap class="size-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div class="text-2xl font-bold tracking-tight">
                                {{ stats.students }}
                            </div>
                            <p class="text-xs text-muted-foreground">
                                Students registered in campus
                            </p>
                        </CardContent>
                    </Card>

                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between space-y-0 pb-2"
                        >
                            <CardTitle
                                class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Placed Students
                            </CardTitle>
                            <div
                                class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            >
                                <UserCheck class="size-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div class="text-2xl font-bold tracking-tight">
                                {{ stats.assigned_students }}
                            </div>
                            <p class="text-xs text-muted-foreground">
                                {{ stats.unassigned_students }} awaiting section
                                placement
                            </p>
                        </CardContent>
                    </Card>

                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between space-y-0 pb-2"
                        >
                            <CardTitle
                                class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Grade Levels
                            </CardTitle>
                            <div
                                class="flex size-8 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-400"
                            >
                                <Layers class="size-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div class="text-2xl font-bold tracking-tight">
                                {{ stats.grade_levels }}
                            </div>
                            <p class="text-xs text-muted-foreground">
                                Configured for this campus
                            </p>
                        </CardContent>
                    </Card>

                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between space-y-0 pb-2"
                        >
                            <CardTitle
                                class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Class Sections
                            </CardTitle>
                            <div
                                class="flex size-8 items-center justify-center rounded-lg bg-violet-500/12 text-violet-600 dark:text-violet-400"
                            >
                                <BookOpen class="size-4" />
                            </div>
                        </CardHeader>
                        <CardContent>
                            <div class="text-2xl font-bold tracking-tight">
                                {{ stats.sections }}
                            </div>
                            <p class="text-xs text-muted-foreground">
                                Active sections across all grades
                            </p>
                        </CardContent>
                    </Card>
                </template>
            </div>

            <!-- Campus Data Graphs (Bar, Pie/Doughnut, Line) -->
            <TenantDashboardCharts v-if="tenantCharts" :charts="tenantCharts" />

            <!-- Main Content Grid -->
            <div class="grid gap-6 lg:grid-cols-12">
                <!-- Academic Structure Overview -->
                <Card class="border-border/80 shadow-xs lg:col-span-7">
                    <CardHeader
                        class="flex flex-row items-center justify-between gap-4 border-b border-border/70 pb-4"
                    >
                        <div>
                            <CardTitle class="text-base">
                                Academic Structure Overview
                            </CardTitle>
                            <CardDescription>
                                Grade levels, sections, and student counts for
                                your campus.
                            </CardDescription>
                        </div>
                        <Button variant="ghost" size="sm" as-child>
                            <Link
                                :href="gradeLevelsIndex()"
                                class="gap-1 text-xs text-primary"
                            >
                                Manage
                                <ArrowRight class="size-3.5" />
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent class="p-4 sm:p-5">
                        <div
                            v-if="academicOverview.length === 0"
                            class="flex flex-col items-center justify-center gap-3 px-6 py-10 text-center"
                        >
                            <div
                                class="flex size-11 items-center justify-center rounded-2xl bg-primary/10 text-primary"
                            >
                                <Layers class="size-5" />
                            </div>
                            <div class="space-y-1">
                                <p
                                    class="text-sm font-semibold text-foreground"
                                >
                                    No grade levels configured yet
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Add grade levels and sections so students
                                    can be organized by class.
                                </p>
                            </div>
                            <Button size="sm" as-child class="mt-1">
                                <Link :href="gradeLevelsIndex()">
                                    Configure Grades &amp; Sections
                                </Link>
                            </Button>
                        </div>

                        <div v-else class="flex flex-col gap-3">
                            <div
                                v-for="grade in academicOverview"
                                :key="grade.id"
                                class="rounded-xl border border-border/80 bg-card p-3.5"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <div
                                            class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                                        >
                                            <Layers class="size-4" />
                                        </div>
                                        <span
                                            class="text-sm font-semibold text-foreground"
                                        >
                                            {{ grade.name }}
                                        </span>
                                    </div>
                                    <span class="text-xs text-muted-foreground">
                                        {{ grade.sections_count }}
                                        {{
                                            grade.sections_count === 1
                                                ? 'section'
                                                : 'sections'
                                        }}
                                        &bull; {{ grade.students_count }}
                                        {{
                                            grade.students_count === 1
                                                ? 'student'
                                                : 'students'
                                        }}
                                    </span>
                                </div>

                                <div
                                    v-if="grade.sections.length > 0"
                                    class="mt-3 flex flex-wrap gap-1.5 border-t border-border/60 pt-2.5"
                                >
                                    <span
                                        v-for="section in grade.sections"
                                        :key="section.id"
                                        class="inline-flex items-center gap-1.5 rounded-md border border-border/70 bg-muted/30 px-2 py-0.5 text-xs text-foreground"
                                    >
                                        <span>{{ section.name }}</span>
                                        <span
                                            class="rounded-full bg-background px-1.5 text-[10px] text-muted-foreground"
                                        >
                                            {{ section.students_count }}
                                        </span>
                                    </span>
                                </div>
                                <p
                                    v-else
                                    class="mt-2.5 border-t border-border/60 pt-2 text-xs text-muted-foreground"
                                >
                                    No sections added yet under
                                    {{ grade.name }}.
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Right Column: Recent Campus Users / Students & Quick Modules -->
                <div class="flex flex-col gap-6 lg:col-span-5">
                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between gap-4 border-b border-border/70 pb-4"
                        >
                            <div>
                                <CardTitle class="text-base">
                                    {{
                                        isPrincipal
                                            ? 'Recent Campus Accounts'
                                            : 'Recently Enrolled Students'
                                    }}
                                </CardTitle>
                                <CardDescription>
                                    {{
                                        isPrincipal
                                            ? 'Newest staff and students in your campus.'
                                            : 'Latest student accounts in your campus.'
                                    }}
                                </CardDescription>
                            </div>
                            <Button
                                v-if="isPrincipal"
                                variant="ghost"
                                size="sm"
                                as-child
                            >
                                <Link
                                    :href="usersIndex()"
                                    class="gap-1 text-xs text-primary"
                                >
                                    View all
                                    <ArrowRight class="size-3.5" />
                                </Link>
                            </Button>
                        </CardHeader>
                        <CardContent class="p-4">
                            <p
                                v-if="recentUsers.length === 0"
                                class="py-6 text-center text-xs text-muted-foreground"
                            >
                                {{
                                    isPrincipal
                                        ? 'No accounts registered for this campus yet.'
                                        : 'No students enrolled in this campus yet.'
                                }}
                            </p>
                            <div v-else class="flex flex-col gap-3">
                                <div
                                    v-for="member in recentUsers"
                                    :key="member.id"
                                    class="flex items-center justify-between gap-3"
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-3"
                                    >
                                        <Avatar class="size-8 shrink-0">
                                            <AvatarFallback
                                                class="bg-primary/10 text-xs font-semibold text-primary"
                                            >
                                                {{ getInitials(member.name) }}
                                            </AvatarFallback>
                                        </Avatar>
                                        <div class="flex min-w-0 flex-col">
                                            <span
                                                class="truncate text-sm font-medium text-foreground"
                                            >
                                                {{ member.name }}
                                            </span>
                                            <span
                                                class="truncate text-xs text-muted-foreground"
                                            >
                                                <template
                                                    v-if="
                                                        member.grade_level &&
                                                        member.section
                                                    "
                                                >
                                                    {{ member.grade_level }}
                                                    &bull; {{ member.section }}
                                                </template>
                                                <template v-else>
                                                    {{ member.email }}
                                                </template>
                                            </span>
                                        </div>
                                    </div>
                                    <Badge
                                        variant="outline"
                                        class="shrink-0 text-[11px]"
                                        :class="roleBadgeClass(member.role)"
                                    >
                                        {{ member.role_label }}
                                    </Badge>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card class="border-border/80 shadow-xs">
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base">
                                Quick Modules
                            </CardTitle>
                            <CardDescription>
                                Direct shortcuts for your campus workspace.
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-2 pt-0">
                            <Link
                                :href="gradeLevelsIndex()"
                                class="group flex items-center justify-between rounded-xl border border-border/80 p-3 transition-colors hover:border-primary/40 hover:bg-muted/30"
                            >
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                                    >
                                        <Layers class="size-4" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-medium text-foreground"
                                        >
                                            Academic Management
                                        </span>
                                        <span
                                            class="text-xs text-muted-foreground"
                                        >
                                            Manage campus grade levels and
                                            sections
                                        </span>
                                    </div>
                                </div>
                                <ArrowRight
                                    class="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:text-primary"
                                />
                            </Link>

                            <Link
                                v-if="isPrincipal"
                                :href="usersIndex()"
                                class="group flex items-center justify-between rounded-xl border border-border/80 p-3 transition-colors hover:border-primary/40 hover:bg-muted/30"
                            >
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex size-8 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-400"
                                    >
                                        <Users class="size-4" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-medium text-foreground"
                                        >
                                            User Management
                                        </span>
                                        <span
                                            class="text-xs text-muted-foreground"
                                        >
                                            Onboard counselors and student
                                            accounts
                                        </span>
                                    </div>
                                </div>
                                <ArrowRight
                                    class="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:text-primary"
                                />
                            </Link>

                            <Link
                                v-else
                                :href="editProfile()"
                                class="group flex items-center justify-between rounded-xl border border-border/80 p-3 transition-colors hover:border-primary/40 hover:bg-muted/30"
                            >
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex size-8 items-center justify-center rounded-lg bg-violet-500/12 text-violet-600 dark:text-violet-400"
                                    >
                                        <CheckCircle2 class="size-4" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span
                                            class="text-sm font-medium text-foreground"
                                        >
                                            Account Settings
                                        </span>
                                        <span
                                            class="text-xs text-muted-foreground"
                                        >
                                            Update profile details and security
                                        </span>
                                    </div>
                                </div>
                                <ArrowRight
                                    class="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:text-primary"
                                />
                            </Link>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </template>

        <!-- CLASS ADVISER DASHBOARD -->
        <template v-else-if="isAdviser">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            Advisory Sections
                        </CardTitle>
                        <div
                            class="flex size-8 items-center justify-center rounded-lg bg-amber-500/12 text-amber-600 dark:text-amber-400"
                        >
                            <BookUser class="size-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight">
                            {{ stats.sections }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Sections assigned to you
                        </p>
                    </CardContent>
                </Card>

                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            Advisory Learners
                        </CardTitle>
                        <div
                            class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400"
                        >
                            <GraduationCap class="size-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight">
                            {{ stats.students }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Learners in your advisory class
                        </p>
                    </CardContent>
                </Card>

                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            Privacy Boundary
                        </CardTitle>
                        <div
                            class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                        >
                            <Shield class="size-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-sm font-semibold text-foreground">
                            Non-Confidential View
                        </div>
                        <p class="text-xs text-muted-foreground">
                            RA 12080 protects raw clinical counseling notes
                        </p>
                    </CardContent>
                </Card>
            </div>

            <div class="grid gap-6 lg:grid-cols-12">
                <Card class="border-border/80 shadow-xs lg:col-span-7">
                    <CardHeader class="border-b border-border/70 pb-4">
                        <CardTitle class="text-base">
                            My Advisory Classes
                        </CardTitle>
                        <CardDescription>
                            Grade levels and sections under your advisory care.
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="p-4 sm:p-5">
                        <p
                            v-if="academicOverview.length === 0"
                            class="py-8 text-center text-xs text-muted-foreground"
                        >
                            No advisory section has been assigned yet. Contact
                            your School Principal or Guidance Associate.
                        </p>
                        <div v-else class="flex flex-col gap-3">
                            <div
                                v-for="grade in academicOverview"
                                :key="grade.id"
                                class="rounded-xl border border-border/80 bg-card p-3.5"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        {{ grade.name }}
                                    </span>
                                    <span class="text-xs text-muted-foreground">
                                        {{ grade.students_count }} learners
                                    </span>
                                </div>
                                <div class="mt-2.5 flex flex-wrap gap-1.5">
                                    <span
                                        v-for="section in grade.sections"
                                        :key="section.id"
                                        class="inline-flex items-center gap-1.5 rounded-md border border-border/70 bg-muted/30 px-2 py-0.5 text-xs"
                                    >
                                        <span>{{ section.name }}</span>
                                        <span
                                            class="rounded-full bg-background px-1.5 text-[10px] text-muted-foreground"
                                        >
                                            {{ section.students_count }}
                                        </span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card class="border-border/80 shadow-xs lg:col-span-5">
                    <CardHeader class="border-b border-border/70 pb-4">
                        <CardTitle class="text-base">
                            Advisory Learners
                        </CardTitle>
                        <CardDescription>
                            Recent learners enrolled in your advisory class.
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="p-4">
                        <p
                            v-if="recentUsers.length === 0"
                            class="py-6 text-center text-xs text-muted-foreground"
                        >
                            No learners assigned to your sections yet.
                        </p>
                        <div v-else class="flex flex-col gap-3">
                            <div
                                v-for="member in recentUsers"
                                :key="member.id"
                                class="flex items-center justify-between gap-3"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <Avatar class="size-8 shrink-0">
                                        <AvatarFallback
                                            class="bg-primary/10 text-xs font-semibold text-primary"
                                        >
                                            {{ getInitials(member.name) }}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div class="flex min-w-0 flex-col">
                                        <span
                                            class="truncate text-sm font-medium text-foreground"
                                        >
                                            {{ member.name }}
                                        </span>
                                        <span
                                            class="truncate text-xs text-muted-foreground"
                                        >
                                            {{
                                                member.grade_level &&
                                                member.section
                                                    ? `${member.grade_level} · ${member.section}`
                                                    : member.email
                                            }}
                                        </span>
                                    </div>
                                </div>
                                <Badge
                                    variant="outline"
                                    class="shrink-0 text-[11px]"
                                    :class="roleBadgeClass(member.role)"
                                >
                                    {{ member.role_label }}
                                </Badge>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </template>

        <!-- STUDENT / LEARNER ERP WORKSPACE -->
        <template v-else-if="isStudent">
            <!-- ERP KPI Telemetry Strip -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            Upcoming Sessions
                        </CardTitle>
                        <div
                            class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                        >
                            <CalendarCheck2 class="size-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight">
                            {{ learnerHub?.metrics.upcoming_appointments ?? 0 }}
                        </div>
                        <p class="truncate text-xs text-muted-foreground">
                            {{
                                learnerHub?.upcomingAppointments[0]
                                    ? `Next: ${learnerHub.upcomingAppointments[0].date_display}`
                                    : `${learnerHub?.metrics.completed_appointments ?? 0} completed sessions`
                            }}
                        </p>
                    </CardContent>
                </Card>

                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            Well-Being Check-Ins
                        </CardTitle>
                        <div
                            class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400"
                        >
                            <HeartHandshake class="size-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight">
                            {{ learnerHub?.metrics.check_ins_count ?? 0 }}
                        </div>
                        <p class="truncate text-xs text-muted-foreground">
                            {{
                                learnerHub?.metrics.last_check_in_human
                                    ? `Last submitted ${learnerHub.metrics.last_check_in_human}`
                                    : 'Confidential & available anytime'
                            }}
                        </p>
                    </CardContent>
                </Card>

                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            Active Requests
                        </CardTitle>
                        <div
                            class="flex size-8 items-center justify-center rounded-lg bg-amber-500/12 text-amber-600 dark:text-amber-400"
                        >
                            <Share2 class="size-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight">
                            {{ learnerHub?.metrics.active_referrals ?? 0 }}
                        </div>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ learnerHub?.metrics.total_referrals ?? 0 }} total
                            counseling requests
                        </p>
                    </CardContent>
                </Card>

                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between space-y-0 pb-2"
                    >
                        <CardTitle
                            class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                        >
                            {{
                                learnerHub?.todaySchedule.is_today
                                    ? "Today's Classes"
                                    : `${learnerHub?.todaySchedule.day_label ?? 'Monday'} Classes`
                            }}
                        </CardTitle>
                        <div
                            class="flex size-8 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-400"
                        >
                            <CalendarClock class="size-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tracking-tight">
                            {{ learnerHub?.metrics.today_classes_count ?? 0 }}
                        </div>
                        <p class="truncate text-xs text-muted-foreground">
                            {{
                                authUser?.grade_level && authUser?.section
                                    ? `${authUser.grade_level} · ${authUser.section}`
                                    : 'Section assignment pending'
                            }}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <!-- Main 12-Column ERP Grid -->
            <div class="grid gap-6 lg:grid-cols-12">
                <!-- Primary Workspace (8 cols) -->
                <div class="flex flex-col gap-6 lg:col-span-8">
                    <!-- Upcoming Guidance Appointments & Digital Excuse Passes -->
                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between gap-4 border-b border-border/70 pb-4"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <CalendarCheck2
                                        class="size-4 text-primary"
                                    />
                                    Upcoming Guidance Appointments
                                </CardTitle>
                                <CardDescription>
                                    System-assigned conflict-free sessions &amp;
                                    digital Excuse Pass codes.
                                </CardDescription>
                            </div>
                            <Button variant="ghost" size="sm" as-child>
                                <Link
                                    :href="appointmentsIndex()"
                                    class="gap-1 text-xs text-primary"
                                >
                                    View all
                                    <ArrowRight class="size-3.5" />
                                </Link>
                            </Button>
                        </CardHeader>
                        <CardContent class="p-4 sm:p-5">
                            <div
                                v-if="
                                    !learnerHub ||
                                    learnerHub.upcomingAppointments.length === 0
                                "
                                class="flex flex-col items-center justify-center gap-2.5 rounded-xl border border-dashed border-border/80 bg-muted/15 px-6 py-8 text-center"
                            >
                                <div
                                    class="flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary"
                                >
                                    <CalendarCheck2 class="size-5" />
                                </div>
                                <div class="space-y-0.5">
                                    <p
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        No upcoming guidance sessions
                                    </p>
                                    <p
                                        class="max-w-md text-xs text-muted-foreground"
                                    >
                                        You can submit a confidential well-being
                                        check-in or request a counseling session
                                        whenever you need support.
                                    </p>
                                </div>
                                <div
                                    class="mt-1 flex flex-wrap items-center justify-center gap-2"
                                >
                                    <Button size="sm" as-child>
                                        <Link :href="screeningsCheckIn()">
                                            Well-Being Check-In
                                        </Link>
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        as-child
                                    >
                                        <Link :href="referralsIndex()">
                                            Request Counseling
                                        </Link>
                                    </Button>
                                </div>
                            </div>

                            <div
                                v-else
                                class="divide-y divide-border/70 rounded-xl border border-border/80 bg-card"
                            >
                                <div
                                    v-for="appt in learnerHub.upcomingAppointments"
                                    :key="appt.id"
                                    class="flex flex-col gap-3 p-3.5 transition-colors hover:bg-muted/20 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div class="flex min-w-0 flex-col gap-1">
                                        <div
                                            class="flex flex-wrap items-center gap-2"
                                        >
                                            <span
                                                class="text-sm font-semibold text-foreground"
                                            >
                                                {{ appt.date_display }} &bull;
                                                {{ appt.time_display }}
                                            </span>
                                            <Badge
                                                variant="secondary"
                                                class="text-[10px]"
                                            >
                                                {{ appt.type_label }}
                                            </Badge>
                                        </div>
                                        <div
                                            class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground"
                                        >
                                            <span
                                                class="inline-flex items-center gap-1"
                                            >
                                                <MapPin class="size-3" />
                                                {{ appt.location }}
                                            </span>
                                            <span
                                                class="inline-flex items-center gap-1"
                                            >
                                                <UserCheck class="size-3" />
                                                {{ appt.counselor_name }}
                                            </span>
                                        </div>
                                    </div>
                                    <div
                                        class="flex shrink-0 flex-wrap items-center gap-2"
                                    >
                                        <Badge
                                            variant="outline"
                                            class="border-emerald-500/30 bg-emerald-500/10 text-[11px] text-emerald-700 dark:text-emerald-300"
                                        >
                                            {{ appt.status_label }}
                                        </Badge>
                                        <Badge
                                            variant="outline"
                                            class="gap-1 border-primary/25 bg-primary/5 font-mono text-[11px] text-primary"
                                        >
                                            <Ticket class="size-3" />
                                            {{ appt.excuse_pass_code }}
                                        </Badge>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Academic Timetable & Counseling Requests Split Row -->
                    <div class="grid gap-6 md:grid-cols-2">
                        <!-- Section Class Timetable -->
                        <Card class="border-border/80 shadow-xs">
                            <CardHeader
                                class="flex flex-row items-center justify-between gap-2 border-b border-border/70 pb-4"
                            >
                                <div>
                                    <CardTitle
                                        class="flex items-center gap-2 text-base"
                                    >
                                        <CalendarClock
                                            class="size-4 text-sky-600 dark:text-sky-400"
                                        />
                                        Class Timetable
                                    </CardTitle>
                                    <CardDescription>
                                        {{
                                            learnerHub?.todaySchedule.is_today
                                                ? "Today's scheduled periods"
                                                : `Next school day (${learnerHub?.todaySchedule.day_label ?? 'Monday'})`
                                        }}
                                    </CardDescription>
                                </div>
                                <Badge
                                    variant="secondary"
                                    class="shrink-0 text-[11px]"
                                >
                                    {{
                                        learnerHub?.todaySchedule.day_label ??
                                        'Monday'
                                    }}
                                </Badge>
                            </CardHeader>
                            <CardContent class="p-4">
                                <p
                                    v-if="
                                        !learnerHub ||
                                        learnerHub.todaySchedule.items
                                            .length === 0
                                    "
                                    class="py-6 text-center text-xs text-muted-foreground"
                                >
                                    No timetable blocks published for your
                                    section on
                                    {{
                                        learnerHub?.todaySchedule.day_label ??
                                        'this day'
                                    }}.
                                </p>
                                <div v-else class="flex flex-col gap-2.5">
                                    <div
                                        v-for="block in learnerHub.todaySchedule
                                            .items"
                                        :key="block.id"
                                        class="flex items-start justify-between gap-3 rounded-xl border border-border/80 bg-muted/15 p-3"
                                    >
                                        <div
                                            class="flex min-w-0 flex-col gap-0.5"
                                        >
                                            <span
                                                class="truncate text-sm font-semibold text-foreground"
                                            >
                                                {{ block.subject_name }}
                                            </span>
                                            <span
                                                class="inline-flex items-center gap-1 text-xs text-muted-foreground"
                                            >
                                                <Clock class="size-3" />
                                                {{ block.time_display }}
                                            </span>
                                            <span
                                                v-if="block.teacher_name"
                                                class="truncate text-[11px] text-muted-foreground"
                                            >
                                                {{ block.teacher_name }}
                                            </span>
                                        </div>
                                        <Badge
                                            variant="outline"
                                            class="shrink-0 text-[10px]"
                                            :class="
                                                block.is_core_subject
                                                    ? 'border-sky-500/30 bg-sky-500/10 text-sky-700 dark:text-sky-300'
                                                    : 'border-border bg-background text-muted-foreground'
                                            "
                                        >
                                            {{
                                                block.is_core_subject
                                                    ? 'Core'
                                                    : 'Subject'
                                            }}
                                        </Badge>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        <!-- Counseling Requests Status Tracker -->
                        <Card class="border-border/80 shadow-xs">
                            <CardHeader
                                class="flex flex-row items-center justify-between gap-2 border-b border-border/70 pb-4"
                            >
                                <div>
                                    <CardTitle
                                        class="flex items-center gap-2 text-base"
                                    >
                                        <Share2
                                            class="size-4 text-amber-600 dark:text-amber-400"
                                        />
                                        Counseling Requests
                                    </CardTitle>
                                    <CardDescription>
                                        Status of your self-initiated requests.
                                    </CardDescription>
                                </div>
                                <Button variant="ghost" size="sm" as-child>
                                    <Link
                                        :href="referralsIndex()"
                                        class="gap-1 text-xs text-primary"
                                    >
                                        Manage
                                        <ArrowRight class="size-3.5" />
                                    </Link>
                                </Button>
                            </CardHeader>
                            <CardContent class="p-4">
                                <div
                                    v-if="
                                        !learnerHub ||
                                        learnerHub.recentReferrals.length === 0
                                    "
                                    class="flex flex-col items-center justify-center gap-2 py-6 text-center"
                                >
                                    <p class="text-xs text-muted-foreground">
                                        You haven't submitted any counseling
                                        requests yet.
                                    </p>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        as-child
                                    >
                                        <Link :href="referralsIndex()">
                                            Request a Session
                                        </Link>
                                    </Button>
                                </div>
                                <div v-else class="flex flex-col gap-2.5">
                                    <Link
                                        v-for="req in learnerHub.recentReferrals"
                                        :key="req.id"
                                        :href="referralsIndex()"
                                        class="group flex items-center justify-between gap-3 rounded-xl border border-border/80 bg-card p-3 transition-colors hover:border-primary/40 hover:bg-muted/20"
                                    >
                                        <div
                                            class="flex min-w-0 flex-col gap-0.5"
                                        >
                                            <span
                                                class="text-xs font-semibold text-foreground group-hover:text-primary"
                                            >
                                                Request #{{ req.id }}
                                                <span
                                                    v-if="
                                                        req.created_at_display
                                                    "
                                                    class="font-normal text-muted-foreground"
                                                >
                                                    &bull;
                                                    {{ req.created_at_display }}
                                                </span>
                                            </span>
                                            <span
                                                class="truncate text-[11px] text-muted-foreground"
                                            >
                                                {{
                                                    req.counselor_name
                                                        ? `Assigned: ${req.counselor_name}`
                                                        : `Priority: ${req.urgency_label}`
                                                }}
                                            </span>
                                        </div>
                                        <Badge
                                            variant="outline"
                                            class="shrink-0 text-[10px]"
                                            :class="
                                                referralStatusBadgeClass(
                                                    req.status,
                                                )
                                            "
                                        >
                                            {{ req.status_label }}
                                        </Badge>
                                    </Link>
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    <!-- Recommended Self-Help Guides -->
                    <Card class="border-border/80 shadow-xs">
                        <CardHeader
                            class="flex flex-row items-center justify-between gap-4 border-b border-border/70 pb-4"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-base"
                                >
                                    <BookHeart class="size-4 text-primary" />
                                    Recommended Self-Help Guides
                                </CardTitle>
                                <CardDescription>
                                    Grade-appropriate coping &amp; study
                                    wellness resources.
                                </CardDescription>
                            </div>
                            <Button variant="ghost" size="sm" as-child>
                                <Link
                                    :href="resourcesIndex()"
                                    class="gap-1 text-xs text-primary"
                                >
                                    Browse library
                                    <ArrowRight class="size-3.5" />
                                </Link>
                            </Button>
                        </CardHeader>
                        <CardContent class="p-4 sm:p-5">
                            <p
                                v-if="
                                    !learnerHub ||
                                    learnerHub.featuredResources.length === 0
                                "
                                class="py-6 text-center text-xs text-muted-foreground"
                            >
                                Explore coping tools and support hotlines in the
                                Self-Help Library.
                            </p>
                            <div v-else class="grid gap-3 sm:grid-cols-2">
                                <Link
                                    v-for="guide in learnerHub.featuredResources"
                                    :key="guide.id"
                                    :href="resourcesIndex()"
                                    class="group flex flex-col justify-between gap-2.5 rounded-xl border border-border/80 bg-card p-3.5 transition-colors hover:border-primary/40 hover:bg-muted/25"
                                >
                                    <div class="flex flex-col gap-1">
                                        <div
                                            class="flex items-center justify-between gap-2"
                                        >
                                            <Badge
                                                variant="outline"
                                                class="text-[10px]"
                                            >
                                                {{ guide.category_label }}
                                            </Badge>
                                            <Badge
                                                variant="secondary"
                                                class="shrink-0 text-[10px]"
                                            >
                                                {{ guide.reading_minutes }} min
                                            </Badge>
                                        </div>
                                        <span
                                            class="mt-1 text-sm font-semibold text-foreground group-hover:text-primary"
                                        >
                                            {{ guide.title }}
                                        </span>
                                        <span
                                            class="line-clamp-2 text-xs text-muted-foreground"
                                        >
                                            {{ guide.summary }}
                                        </span>
                                    </div>
                                </Link>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Right Context Rail (4 cols) -->
                <div class="flex flex-col gap-6 lg:col-span-4">
                    <!-- Learner Academic Dossier -->
                    <Card class="border-border/80 shadow-xs">
                        <CardHeader class="border-b border-border/70 pb-4">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <CardTitle class="text-base">
                                    Learner Profile
                                </CardTitle>
                                <Badge
                                    variant="outline"
                                    class="text-[11px]"
                                    :class="
                                        authUser?.grade_level &&
                                        authUser?.section
                                            ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                            : 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300'
                                    "
                                >
                                    {{
                                        authUser?.grade_level &&
                                        authUser?.section
                                            ? 'Enrolled'
                                            : 'Pending Placement'
                                    }}
                                </Badge>
                            </div>
                            <CardDescription>
                                Official campus enrollment &amp; advisory
                                record.
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="p-4 sm:p-5">
                            <div
                                class="mb-4 flex items-center gap-3 rounded-xl border border-border/70 bg-muted/20 p-3"
                            >
                                <Avatar class="size-10 shrink-0">
                                    <AvatarFallback
                                        class="bg-primary/10 text-sm font-semibold text-primary"
                                    >
                                        {{
                                            getInitials(
                                                authUser?.name ?? 'Learner',
                                            )
                                        }}
                                    </AvatarFallback>
                                </Avatar>
                                <div class="flex min-w-0 flex-col">
                                    <span
                                        class="truncate text-sm font-semibold text-foreground"
                                    >
                                        {{ authUser?.name }}
                                    </span>
                                    <span
                                        class="truncate font-mono text-xs text-muted-foreground"
                                    >
                                        ID:
                                        {{
                                            authUser?.student_id_number ||
                                            'Not set'
                                        }}
                                    </span>
                                </div>
                            </div>

                            <dl class="divide-y divide-border/70 text-xs">
                                <div
                                    class="flex items-center justify-between gap-2 py-2.5"
                                >
                                    <dt class="text-muted-foreground">
                                        Campus
                                    </dt>
                                    <dd
                                        class="truncate text-right font-medium text-foreground"
                                    >
                                        {{
                                            campus
                                                ? `${campus.name} (${campus.code})`
                                                : 'Not assigned'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-2 py-2.5"
                                >
                                    <dt class="text-muted-foreground">
                                        Grade &amp; Section
                                    </dt>
                                    <dd
                                        class="text-right font-medium text-foreground"
                                    >
                                        {{
                                            authUser?.grade_level &&
                                            authUser?.section
                                                ? `${authUser.grade_level} · ${authUser.section}`
                                                : 'Pending assignment'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    v-if="
                                        learnerHub?.placement.school_level_label
                                    "
                                    class="flex items-center justify-between gap-2 py-2.5"
                                >
                                    <dt class="text-muted-foreground">
                                        School Level
                                    </dt>
                                    <dd
                                        class="text-right font-medium text-foreground"
                                    >
                                        {{
                                            learnerHub.placement
                                                .school_level_label
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-2 py-2.5"
                                >
                                    <dt class="text-muted-foreground">
                                        Class Adviser
                                    </dt>
                                    <dd
                                        class="truncate text-right font-medium text-foreground"
                                    >
                                        {{
                                            learnerHub?.placement
                                                .adviser_name || 'Unassigned'
                                        }}
                                    </dd>
                                </div>
                                <div
                                    class="flex items-center justify-between gap-2 pt-2.5"
                                >
                                    <dt class="text-muted-foreground">Email</dt>
                                    <dd
                                        class="truncate text-right font-medium text-foreground"
                                    >
                                        {{ authUser?.email }}
                                    </dd>
                                </div>
                            </dl>
                        </CardContent>
                    </Card>

                    <!-- Upcoming Campus Calendar / Activities -->
                    <Card class="border-border/80 shadow-xs">
                        <CardHeader class="border-b border-border/70 pb-4">
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <CalendarDays class="size-4 text-primary" />
                                Campus Calendar
                            </CardTitle>
                            <CardDescription>
                                Upcoming exams, assemblies, and school events.
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="p-4">
                            <p
                                v-if="
                                    !learnerHub ||
                                    learnerHub.upcomingActivities.length === 0
                                "
                                class="py-5 text-center text-xs text-muted-foreground"
                            >
                                No upcoming campus activities posted.
                            </p>
                            <div v-else class="flex flex-col gap-2.5">
                                <div
                                    v-for="activity in learnerHub.upcomingActivities"
                                    :key="activity.id"
                                    class="flex flex-col gap-1 rounded-xl border border-border/80 bg-muted/15 p-3"
                                >
                                    <div
                                        class="flex items-start justify-between gap-2"
                                    >
                                        <span
                                            class="text-xs font-semibold text-foreground"
                                        >
                                            {{ activity.title }}
                                        </span>
                                        <Badge
                                            variant="secondary"
                                            class="shrink-0 text-[10px]"
                                        >
                                            {{ activity.type_label }}
                                        </Badge>
                                    </div>
                                    <span
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        {{ activity.date_display }} &bull;
                                        {{ activity.time_display }}
                                    </span>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Quick Services & Account Security -->
                    <Card class="border-border/80 shadow-xs">
                        <CardHeader class="border-b border-border/70 pb-4">
                            <CardTitle class="text-base">
                                Account &amp; Security
                            </CardTitle>
                            <CardDescription>
                                Keep your learner profile and credentials up to
                                date.
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-2 p-4">
                            <Link
                                :href="editProfile()"
                                class="group flex items-center justify-between rounded-xl border border-border/80 p-3 transition-colors hover:border-primary/40 hover:bg-muted/30"
                            >
                                <div class="flex items-center gap-3">
                                    <IdCard class="size-4 text-primary" />
                                    <span class="text-sm font-medium">
                                        Profile Information
                                    </span>
                                </div>
                                <ArrowRight
                                    class="size-4 text-muted-foreground group-hover:text-primary"
                                />
                            </Link>
                            <Link
                                :href="editSecurity()"
                                class="group flex items-center justify-between rounded-xl border border-border/80 p-3 transition-colors hover:border-primary/40 hover:bg-muted/30"
                            >
                                <div class="flex items-center gap-3">
                                    <Shield class="size-4 text-primary" />
                                    <span class="text-sm font-medium">
                                        Security &amp; Two-Factor Auth
                                    </span>
                                </div>
                                <ArrowRight
                                    class="size-4 text-muted-foreground group-hover:text-primary"
                                />
                            </Link>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </template>
    </div>
</template>
