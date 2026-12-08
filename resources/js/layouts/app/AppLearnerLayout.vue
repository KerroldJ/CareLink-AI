<script setup lang="ts">
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookHeart,
    CalendarCheck2,
    ChevronDown,
    FileUser,
    HeartHandshake,
    LayoutGrid,
    Share2,
    Ticket,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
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
import { index as learnerRecordsIndex } from '@/routes/learner-records';
import { index as referralsIndex } from '@/routes/referrals';
import { index as resourcesIndex } from '@/routes/resources';
import { checkIn as screeningsCheckIn } from '@/routes/screenings';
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

    if (isAdviser.value && permissions.value.includes('records.view')) {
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

    return items;
});
</script>

<template>
    <div class="flex min-h-screen w-full flex-col bg-background">
        <header
            class="sticky top-0 z-30 border-b border-border/70 bg-background/85 backdrop-blur-md"
        >
            <div
                class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-3 px-4 sm:px-6"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <Link
                        :href="dashboard()"
                        class="flex shrink-0 items-center rounded-lg focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <AppLogo />
                    </Link>

                    <template v-if="breadcrumbs && breadcrumbs.length > 0">
                        <span
                            class="hidden h-5 w-px bg-border/80 sm:inline-block"
                            aria-hidden="true"
                        />
                        <div class="hidden min-w-0 sm:block">
                            <Breadcrumbs :breadcrumbs="breadcrumbs" />
                        </div>
                    </template>
                </div>

                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                    <NotificationBell />

                    <DropdownMenu v-if="user">
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="ghost"
                                class="h-10 gap-2 rounded-full px-1.5 hover:bg-accent/70 sm:pr-3"
                                data-test="floating-nav-user-button"
                            >
                                <Avatar
                                    class="size-8 overflow-hidden rounded-full ring-1 ring-border/70"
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
                                    class="hidden max-w-36 truncate text-sm font-medium text-foreground sm:inline"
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
        </header>

        <main
            class="mx-auto flex w-full max-w-6xl flex-1 flex-col overflow-x-clip pb-28 sm:pb-32"
        >
            <slot />
        </main>

        <div
            class="pointer-events-none fixed inset-x-0 bottom-3 z-40 flex justify-center px-3 sm:bottom-5 sm:px-6"
        >
            <nav
                :aria-label="
                    isAdviser
                        ? 'Class adviser navigation'
                        : 'Learner navigation'
                "
                class="pointer-events-auto flex max-w-full items-center gap-1 overflow-x-auto rounded-full border border-primary/25 bg-gradient-to-b from-sky-50/95 via-white/95 to-teal-50/95 p-1.5 shadow-[0_12px_36px_-6px_rgba(14,116,144,0.24),0_4px_12px_-2px_rgba(15,23,42,0.08)] ring-1 ring-primary/15 backdrop-blur-xl dark:border-primary/30 dark:bg-slate-900/95 dark:bg-none dark:shadow-[0_14px_36px_-6px_rgba(0,0,0,0.6)] dark:ring-primary/20 sm:gap-1.5 sm:p-2"
            >
                <Link
                    v-for="item in navItems"
                    :key="item.title"
                    :href="item.href"
                    prefetch
                    :aria-current="isActiveItem(item) ? 'page' : undefined"
                    class="group flex shrink-0 flex-col items-center justify-center gap-0.5 rounded-full px-3 py-1.5 text-[11px] font-medium transition-all duration-200 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:flex-row sm:gap-2 sm:px-4 sm:py-2 sm:text-xs"
                    :class="
                        isActiveItem(item)
                            ? 'bg-primary text-primary-foreground shadow-md shadow-primary/30 ring-1 ring-primary/20'
                            : 'text-slate-600 hover:bg-primary/10 hover:text-primary dark:text-slate-300 dark:hover:bg-primary/20 dark:hover:text-white'
                    "
                >
                    <component
                        :is="item.icon"
                        class="size-4 shrink-0 transition-transform duration-200 group-hover:scale-105"
                    />
                    <span class="whitespace-nowrap sm:hidden">
                        {{ item.shortTitle }}
                    </span>
                    <span class="hidden whitespace-nowrap sm:inline">
                        {{ item.title }}
                    </span>
                </Link>
            </nav>
        </div>

        <Toaster />
    </div>
</template>
