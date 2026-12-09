<script setup lang="ts">
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookHeart,
    CalendarCheck2,
    CalendarClock,
    ChevronDown,
    FileUser,
    HeartHandshake,
    Layers,
    LayoutGrid,
    Share2,
    Ticket,
    Users,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NotificationBell from '@/components/NotificationBell.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Toaster } from '@/components/ui/sonner';
import UserMenuContent from '@/components/UserMenuContent.vue';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { useInitials } from '@/composables/useInitials';
import { dashboard } from '@/routes';
import { index as appointmentsIndex } from '@/routes/appointments';
import { index as excusePassesIndex } from '@/routes/excuse-passes';
import { index as gradeLevelsIndex } from '@/routes/grade-levels';
import { index as learnerRecordsIndex } from '@/routes/learner-records';
import { index as referralsIndex } from '@/routes/referrals';
import { index as resourcesIndex } from '@/routes/resources';
import { index as schedulesIndex } from '@/routes/schedules';
import { checkIn as screeningsCheckIn } from '@/routes/screenings';
import { index as usersIndex } from '@/routes/users';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

type FloatingNavItem = {
    title: string;
    shortTitle: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon: Component;
    exact?: boolean;
};

const page = usePage();
const user = computed(() => page.props.auth.user);
const roles = computed<string[]>(() => page.props.auth.user?.roles ?? []);
const permissions = computed<string[]>(
    () => page.props.auth.user?.permissions ?? [],
);

const isStudent = computed(() => roles.value.includes('student'));
const isAdviser = computed(() => roles.value.includes('adviser'));
const isRegistrar = computed(() => roles.value.includes('registrar'));

const navAriaLabel = computed(() => {
    if (isRegistrar.value) {
        return 'School registrar navigation';
    }

    if (isAdviser.value) {
        return 'Class adviser navigation';
    }

    return 'Learner navigation';
});

const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
const { getInitials } = useInitials();

function isActiveItem(item: FloatingNavItem): boolean {
    return item.exact
        ? isCurrentUrl(item.href)
        : isCurrentOrParentUrl(item.href);
}

const showAvatar = computed(
    () => Boolean(user.value?.avatar && user.value.avatar !== ''),
);

const navItems = computed<FloatingNavItem[]>(() => {
    const items: FloatingNavItem[] = [
        {
            title: 'Dashboard',
            shortTitle: 'Home',
            href: dashboard(),
            icon: LayoutGrid,
            exact: true,
        },
    ];

    if (isRegistrar.value && permissions.value.includes('academics.view')) {
        items.push({
            title: 'Grades & Sections',
            shortTitle: 'Grades',
            href: gradeLevelsIndex(),
            icon: Layers,
        });
    }

    if (isRegistrar.value && permissions.value.includes('schedules.manage')) {
        items.push({
            title: 'Timetables',
            shortTitle: 'Schedules',
            href: schedulesIndex(),
            icon: CalendarClock,
        });
    }

    if (isStudent.value && permissions.value.includes('screenings.take')) {
        items.push({
            title: 'Well-Being Check-In',
            shortTitle: 'Check-In',
            href: screeningsCheckIn(),
            icon: HeartHandshake,
        });
    }

    if (isStudent.value && permissions.value.includes('appointments.view')) {
        items.push({
            title: 'Appointments',
            shortTitle: 'Sessions',
            href: appointmentsIndex(),
            icon: CalendarCheck2,
        });
    }

    if (
        (isStudent.value || isAdviser.value) &&
        (permissions.value.includes('referrals.create') ||
            permissions.value.includes('referrals.manage'))
    ) {
        items.push({
            title: isStudent.value ? 'Request Counseling' : 'Referrals',
            shortTitle: isStudent.value ? 'Request' : 'Referrals',
            href: referralsIndex(),
            icon: Share2,
        });
    }

    if (isAdviser.value && permissions.value.includes('excuses.view')) {
        items.push({
            title: 'Excuse Passes',
            shortTitle: 'Excuses',
            href: excusePassesIndex(),
            icon: Ticket,
        });
    }

    if (
        (isAdviser.value || isRegistrar.value) &&
        permissions.value.includes('records.view')
    ) {
        items.push({
            title: 'Learner Records',
            shortTitle: 'Learners',
            href: learnerRecordsIndex(),
            icon: FileUser,
        });
    }

    if (permissions.value.includes('resources.view')) {
        items.push({
            title: 'Self-Help Library',
            shortTitle: 'Library',
            href: resourcesIndex(),
            icon: BookHeart,
        });
    }

    if (isRegistrar.value && permissions.value.includes('users.view')) {
        items.push({
            title: 'Users',
            shortTitle: 'Users',
            href: usersIndex(),
            icon: Users,
        });
    }

    return items;
});
</script>

<template>
    <div class="flex min-h-screen w-full flex-col bg-background">
        <!-- Sticky Floating Header Navigation -->
        <div
            class="pointer-events-none sticky top-0 z-40 mx-auto w-full max-w-7xl px-3 pt-3 sm:px-6 sm:pt-4"
        >
            <header
                class="pointer-events-auto flex flex-col gap-2 rounded-2xl border border-primary/25 bg-gradient-to-b from-sky-50/95 via-white/95 to-teal-50/95 px-3 py-2.5 shadow-[0_12px_36px_-8px_rgba(14,116,144,0.22),0_4px_12px_-2px_rgba(15,23,42,0.07)] ring-1 ring-primary/15 backdrop-blur-xl dark:border-primary/30 dark:bg-slate-900/95 dark:bg-none dark:shadow-[0_14px_36px_-8px_rgba(0,0,0,0.6)] dark:ring-primary/20 xl:flex-row xl:items-center xl:justify-between xl:gap-4 xl:rounded-full xl:px-4 xl:py-2"
            >
                <!-- Top Row (Logo + Right Controls; Desktop Left) -->
                <div
                    class="flex items-center justify-between gap-3 xl:contents"
                >
                    <Link
                        :href="dashboard()"
                        class="flex shrink-0 items-center rounded-lg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none xl:order-1"
                    >
                        <AppLogo />
                    </Link>

                    <div
                        class="flex shrink-0 items-center gap-1.5 sm:gap-2 xl:order-3"
                    >
                        <NotificationBell />

                        <DropdownMenu v-if="user">
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="ghost"
                                    class="h-9 gap-2 rounded-full px-1.5 hover:bg-primary/10 sm:pr-3"
                                    data-test="floating-nav-user-button"
                                >
                                    <Avatar
                                        class="size-7 overflow-hidden rounded-full ring-1 ring-primary/20"
                                    >
                                        <AvatarImage
                                            v-if="showAvatar"
                                            :src="user.avatar!"
                                            :alt="user.name"
                                        />
                                        <AvatarFallback
                                            class="bg-primary/10 text-xs font-semibold text-primary"
                                        >
                                            {{ getInitials(user.name) }}
                                        </AvatarFallback>
                                    </Avatar>
                                    <span
                                        class="hidden max-w-32 truncate text-xs font-medium text-foreground sm:inline"
                                    >
                                        {{ user.name }}
                                    </span>
                                    <ChevronDown
                                        class="hidden size-3.5 text-muted-foreground sm:inline"
                                    />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                align="end"
                                :side-offset="8"
                                class="w-56 rounded-xl"
                            >
                                <UserMenuContent :user="user" />
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>

                <!-- Floating Header Menu Links (Centered on Desktop, Scrollable Row Below on Tablet/Mobile) -->
                <nav
                    :aria-label="navAriaLabel"
                    class="flex max-w-full items-center gap-1 overflow-x-auto border-t border-primary/15 pt-2 xl:order-2 xl:border-t-0 xl:pt-0"
                >
                    <Link
                        v-for="item in navItems"
                        :key="item.title"
                        :href="item.href"
                        prefetch
                        :aria-current="isActiveItem(item) ? 'page' : undefined"
                        class="group flex shrink-0 items-center justify-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium transition-all duration-200 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:px-3.5"
                        :class="
                            isActiveItem(item)
                                ? 'bg-primary text-primary-foreground shadow-sm shadow-primary/30 ring-1 ring-primary/20'
                                : 'text-slate-600 hover:bg-primary/10 hover:text-primary dark:text-slate-300 dark:hover:bg-primary/20 dark:hover:text-white'
                        "
                    >
                        <component
                            :is="item.icon"
                            class="size-3.5 shrink-0 transition-transform duration-200 group-hover:scale-105"
                        />
                        <span class="whitespace-nowrap sm:hidden">
                            {{ item.shortTitle }}
                        </span>
                        <span class="hidden whitespace-nowrap sm:inline">
                            {{ item.title }}
                        </span>
                    </Link>
                </nav>
            </header>
        </div>

        <main
            class="mx-auto flex w-full max-w-7xl flex-1 flex-col overflow-x-clip pt-2 pb-10"
        >
            <slot />
        </main>

        <Toaster />
    </div>
</template>
