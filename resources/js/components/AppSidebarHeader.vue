<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck } from '@lucide/vue';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    read as markNotificationRead,
    readAll as markAllNotificationsRead,
} from '@/routes/notifications';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();
const notificationState = computed(
    () => page.props.notifications ?? { unreadCount: 0, items: [] },
);

function handleMarkRead(id: string): void {
    router.post(markNotificationRead(id).url, {}, { preserveScroll: true });
}

function handleMarkAllRead(): void {
    router.post(markAllNotificationsRead().url, {}, { preserveScroll: true });
}
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/70 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>

        <DropdownMenu>
            <DropdownMenuTrigger as-child>
                <Button
                    variant="ghost"
                    size="icon"
                    class="relative size-9"
                    aria-label="Notifications"
                >
                    <Bell class="size-4" />
                    <span
                        v-if="notificationState.unreadCount > 0"
                        class="absolute -top-0.5 -right-0.5 flex size-4 items-center justify-center rounded-full bg-primary text-[10px] font-bold text-primary-foreground"
                    >
                        {{
                            notificationState.unreadCount > 9
                                ? '9+'
                                : notificationState.unreadCount
                        }}
                    </span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" class="w-80">
                <DropdownMenuLabel
                    class="flex items-center justify-between gap-2"
                >
                    <span>Notifications</span>
                    <button
                        v-if="notificationState.unreadCount > 0"
                        type="button"
                        class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                        @click="handleMarkAllRead"
                    >
                        <CheckCheck class="size-3.5" />
                        Mark all read
                    </button>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <div
                    v-if="notificationState.items.length === 0"
                    class="px-3 py-6 text-center text-xs text-muted-foreground"
                >
                    No notifications yet.
                </div>
                <div v-else class="flex max-h-80 flex-col divide-y divide-border/60 overflow-y-auto">
                    <button
                        v-for="item in notificationState.items"
                        :key="item.id"
                        type="button"
                        class="flex flex-col gap-1 px-3 py-2.5 text-left text-xs transition-colors hover:bg-muted/40"
                        :class="!item.read_at ? 'bg-primary/5' : ''"
                        @click="handleMarkRead(item.id)"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-foreground">
                                {{ item.title }}
                            </span>
                            <span
                                v-if="!item.read_at"
                                class="size-2 shrink-0 rounded-full bg-primary"
                            />
                        </div>
                        <p class="text-muted-foreground">
                            {{ item.message }}
                        </p>
                        <span
                            v-if="item.created_at_human"
                            class="text-[10px] text-muted-foreground/80"
                        >
                            {{ item.created_at_human }}
                        </span>
                    </button>
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    </header>
</template>
