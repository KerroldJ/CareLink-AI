<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Activity,
    Building2,
    Eye,
    FilePlus2,
    PencilLine,
    ScrollText,
    Search,
    Trash2,
    UserCheck,
    X,
} from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { getInitials } from '@/composables/useInitials';
import { index as auditLogsIndex } from '@/routes/audit-logs';
import type { AuditLogRecord, Paginated, TenantSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Audit Logs',
                href: auditLogsIndex(),
            },
        ],
    },
});

type FilterOption = {
    value: string;
    label: string;
};

type Props = {
    logs: Paginated<AuditLogRecord>;
    filters: {
        search: string;
        action: string;
        role: string;
        tenant_id: string;
    };
    stats: {
        total: number;
        created: number;
        updated: number;
        deleted: number;
    };
    actionOptions: FilterOption[];
    roleOptions: FilterOption[];
    campuses: TenantSummary[];
    canFilterByCampus: boolean;
};

const props = defineProps<Props>();

const search = ref(props.filters.search);
const action = ref(props.filters.action || 'all');
const role = ref(props.filters.role || 'all');
const tenantId = ref(props.filters.tenant_id || 'all');

const hasActiveFilters = computed(
    () =>
        search.value.trim() !== '' ||
        action.value !== 'all' ||
        role.value !== 'all' ||
        (props.canFilterByCampus && tenantId.value !== 'all'),
);

function applyFilters(): void {
    router.get(
        auditLogsIndex().url,
        {
            search: search.value.trim() || undefined,
            action: action.value !== 'all' ? action.value : undefined,
            role: role.value !== 'all' ? role.value : undefined,
            tenant_id: props.canFilterByCampus ? tenantId.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

watchDebounced(search, () => applyFilters(), { debounce: 300 });
watch([action, role, tenantId], () => applyFilters());

function resetFilters(): void {
    search.value = '';
    action.value = 'all';
    role.value = 'all';

    if (props.canFilterByCampus) {
        tenantId.value = 'all';
    }
}

const inspectingLog = ref<AuditLogRecord | null>(null);
const isInspectDialogOpen = computed({
    get: () => inspectingLog.value !== null,
    set: (value: boolean) => {
        if (!value) {
            inspectingLog.value = null;
        }
    },
});

function actionBadgeClass(actionValue: string): string {
    switch (actionValue) {
        case 'created':
            return 'border-emerald-500/25 bg-emerald-500/12 text-emerald-700 hover:bg-emerald-500/12 dark:text-emerald-300';
        case 'updated':
            return 'border-sky-500/25 bg-sky-500/12 text-sky-700 hover:bg-sky-500/12 dark:text-sky-300';
        case 'deleted':
            return 'border-destructive/25 bg-destructive/12 text-destructive hover:bg-destructive/12';
        case 'impersonation_started':
        case 'impersonation_stopped':
            return 'border-amber-500/25 bg-amber-500/12 text-amber-800 hover:bg-amber-500/12 dark:text-amber-300';
        default:
            return 'border-border bg-muted text-muted-foreground';
    }
}

function formatJson(value: Record<string, unknown> | null): string {
    if (!value) {
        return '—';
    }

    return JSON.stringify(value, null, 2);
}

function formatTimestamp(iso: string | null): string {
    if (!iso) {
        return '—';
    }

    return new Date(iso).toLocaleString();
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Audit Logs" />

        <!-- Page Header -->
        <div
            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    Audit Logs
                </h1>
                <p class="text-sm text-muted-foreground">
                    Immutable activity trail stored in the dedicated
                    <span class="font-mono text-xs text-foreground"
                        >audit.audit_logs</span
                    >
                    schema across CRUD operations and impersonation sessions.
                </p>
            </div>
        </div>

        <!-- Summary KPI Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card class="border-border/80 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Total Events
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <Activity class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.total }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Recorded audit entries in scope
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
                        Created
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400"
                    >
                        <FilePlus2 class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.created }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        New records created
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
                        Updated
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-400"
                    >
                        <PencilLine class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.updated }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Record modifications tracked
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
                        Deleted
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-destructive/12 text-destructive"
                    >
                        <Trash2 class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.deleted }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Removed records logged
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Audit Log Table Card -->
        <Card class="border-border/80 shadow-xs">
            <CardHeader class="gap-4 border-b border-border/70 pb-5">
                <div>
                    <CardTitle class="text-base">Activity Trail</CardTitle>
                    <CardDescription>
                        Filter by actor role, action type, campus, or search by
                        description, user, record, or IP address.
                    </CardDescription>
                </div>

                <!-- Filters -->
                <div
                    class="flex flex-col gap-3 lg:flex-row lg:items-center"
                >
                    <div class="relative flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            type="search"
                            placeholder="Search description, user, model, ID, or IP..."
                            class="h-10 pl-9"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Select v-model="action">
                            <SelectTrigger class="h-10 w-44">
                                <SelectValue placeholder="All actions" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All actions</SelectItem>
                                <SelectItem
                                    v-for="option in actionOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <Select v-model="role">
                            <SelectTrigger class="h-10 w-48">
                                <SelectValue placeholder="All roles" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All roles</SelectItem>
                                <SelectItem
                                    v-for="option in roleOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <Select v-if="canFilterByCampus" v-model="tenantId">
                            <SelectTrigger class="h-10 w-52">
                                <SelectValue placeholder="All campuses" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all"
                                    >All campuses</SelectItem
                                >
                                <SelectItem
                                    v-for="campus in campuses"
                                    :key="campus.id"
                                    :value="String(campus.id)"
                                >
                                    {{ campus.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <Button
                            v-if="hasActiveFilters"
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="h-10 gap-1.5 text-muted-foreground"
                            @click="resetFilters"
                        >
                            <X class="size-4" />
                            Reset
                        </Button>
                    </div>
                </div>
            </CardHeader>

            <CardContent class="p-0">
                <div
                    v-if="logs.data.length === 0"
                    class="flex flex-col items-center justify-center gap-3 px-6 py-14 text-center"
                >
                    <div
                        class="flex size-12 items-center justify-center rounded-2xl bg-primary/10 text-primary"
                    >
                        <ScrollText class="size-6" />
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-semibold text-foreground">
                            No audit logs found
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                hasActiveFilters
                                    ? 'Try adjusting your search or filter criteria.'
                                    : 'Audited CRUD operations and impersonation events will appear here.'
                            }}
                        </p>
                    </div>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr
                                class="border-b border-border/70 bg-muted/40 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                <th class="px-5 py-3.5">Actor</th>
                                <th class="px-5 py-3.5">Action</th>
                                <th class="px-5 py-3.5">Event & Target</th>
                                <th
                                    v-if="canFilterByCampus"
                                    class="px-5 py-3.5"
                                >
                                    Campus
                                </th>
                                <th class="px-5 py-3.5">When</th>
                                <th class="px-5 py-3.5 text-right">Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            <tr
                                v-for="entry in logs.data"
                                :key="entry.id"
                                class="transition-colors hover:bg-muted/30"
                            >
                                <td class="px-5 py-4 align-top">
                                    <div
                                        v-if="entry.user"
                                        class="flex items-start gap-2.5"
                                    >
                                        <Avatar class="mt-0.5 size-7 rounded-lg">
                                            <AvatarFallback
                                                class="rounded-lg bg-primary/10 text-[11px] font-semibold text-primary"
                                            >
                                                {{
                                                    getInitials(entry.user.name)
                                                }}
                                            </AvatarFallback>
                                        </Avatar>
                                        <div
                                            class="flex min-w-0 flex-col gap-0.5 leading-tight"
                                        >
                                            <span
                                                class="truncate text-sm font-medium text-foreground"
                                            >
                                                {{ entry.user.name }}
                                            </span>
                                            <span
                                                class="truncate text-xs text-muted-foreground"
                                            >
                                                {{ entry.user.role_label }}
                                            </span>
                                            <span
                                                v-if="entry.impersonator"
                                                class="mt-0.5 inline-flex items-center gap-1 text-[11px] font-medium text-amber-700 dark:text-amber-300"
                                            >
                                                <UserCheck class="size-3" />
                                                via {{ entry.impersonator.name }}
                                            </span>
                                        </div>
                                    </div>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground"
                                    >
                                        System
                                    </span>
                                </td>

                                <td class="px-5 py-4 align-top">
                                    <Badge
                                        :class="actionBadgeClass(entry.action)"
                                    >
                                        {{ entry.action_label }}
                                    </Badge>
                                </td>

                                <td class="px-5 py-4 align-top">
                                    <div class="flex flex-col gap-1">
                                        <span
                                            class="text-sm font-medium text-foreground"
                                        >
                                            {{
                                                entry.description ||
                                                entry.action_label
                                            }}
                                        </span>
                                        <div
                                            class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
                                        >
                                            <span
                                                v-if="entry.auditable_type"
                                                class="font-mono"
                                            >
                                                {{ entry.auditable_type }}#{{
                                                    entry.auditable_id
                                                }}
                                            </span>
                                            <span
                                                v-if="entry.ip_address"
                                                class="font-mono text-[11px]"
                                            >
                                                {{ entry.ip_address }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td
                                    v-if="canFilterByCampus"
                                    class="px-5 py-4 align-top"
                                >
                                    <div
                                        v-if="entry.tenant"
                                        class="inline-flex items-center gap-1.5 text-xs text-foreground"
                                    >
                                        <Building2
                                            class="size-3.5 text-muted-foreground"
                                        />
                                        <span>{{ entry.tenant.name }}</span>
                                    </div>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground"
                                    >
                                        Division-wide
                                    </span>
                                </td>

                                <td class="px-5 py-4 align-top">
                                    <div class="flex flex-col gap-0.5 text-xs">
                                        <span
                                            class="font-medium text-foreground"
                                        >
                                            {{ entry.created_at_human || '—' }}
                                        </span>
                                        <span class="text-muted-foreground">
                                            {{
                                                formatTimestamp(
                                                    entry.created_at,
                                                )
                                            }}
                                        </span>
                                    </div>
                                </td>

                                <td class="px-5 py-4 text-right align-top">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        class="h-8 gap-1.5 px-2.5 text-xs"
                                        @click="inspectingLog = entry"
                                    >
                                        <Eye class="size-3.5" />
                                        Inspect
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div
                    v-if="logs.total > 0"
                    class="flex flex-col items-center justify-between gap-3 border-t border-border/70 px-5 py-3.5 text-xs text-muted-foreground sm:flex-row"
                >
                    <span>
                        Showing {{ logs.from }} to {{ logs.to }} of
                        {{ logs.total }} audit events
                    </span>
                    <div
                        v-if="logs.last_page > 1"
                        class="flex items-center gap-2"
                    >
                        <Button
                            v-if="logs.prev_page_url"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <Link :href="logs.prev_page_url" preserve-scroll>
                                Previous
                            </Link>
                        </Button>
                        <Button v-else variant="outline" size="sm" disabled>
                            Previous
                        </Button>

                        <span class="px-1 font-medium text-foreground">
                            Page {{ logs.current_page }} of
                            {{ logs.last_page }}
                        </span>

                        <Button
                            v-if="logs.next_page_url"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <Link :href="logs.next_page_url" preserve-scroll>
                                Next
                            </Link>
                        </Button>
                        <Button v-else variant="outline" size="sm" disabled>
                            Next
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Inspect Audit Entry Dialog -->
        <Dialog v-model:open="isInspectDialogOpen">
            <DialogContent
                class="max-h-[85vh] overflow-y-auto sm:max-w-2xl"
                @open-auto-focus.prevent
            >
                <DialogHeader v-if="inspectingLog">
                    <DialogTitle class="flex items-center gap-2">
                        <span>Audit Event #{{ inspectingLog.id }}</span>
                        <Badge :class="actionBadgeClass(inspectingLog.action)">
                            {{ inspectingLog.action_label }}
                        </Badge>
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            inspectingLog.description ||
                            'Detailed change snapshot captured for this event.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <div v-if="inspectingLog" class="grid gap-4 py-2 text-xs">
                    <div
                        class="grid gap-3 rounded-lg border border-border/70 bg-muted/30 p-3 sm:grid-cols-2"
                    >
                        <div>
                            <p class="font-medium text-muted-foreground">
                                Actor
                            </p>
                            <p class="mt-0.5 font-medium text-foreground">
                                {{
                                    inspectingLog.user
                                        ? `${inspectingLog.user.name} (${inspectingLog.user.role_label})`
                                        : 'System'
                                }}
                            </p>
                        </div>
                        <div>
                            <p class="font-medium text-muted-foreground">
                                Timestamp
                            </p>
                            <p class="mt-0.5 font-medium text-foreground">
                                {{ formatTimestamp(inspectingLog.created_at) }}
                            </p>
                        </div>
                        <div v-if="inspectingLog.impersonator">
                            <p class="font-medium text-muted-foreground">
                                Impersonated By
                            </p>
                            <p
                                class="mt-0.5 font-medium text-amber-700 dark:text-amber-300"
                            >
                                {{ inspectingLog.impersonator.name }} ({{
                                    inspectingLog.impersonator.email
                                }})
                            </p>
                        </div>
                        <div>
                            <p class="font-medium text-muted-foreground">
                                Target Record
                            </p>
                            <p class="mt-0.5 font-mono text-foreground">
                                {{
                                    inspectingLog.auditable_type
                                        ? `${inspectingLog.auditable_type}#${inspectingLog.auditable_id}`
                                        : '—'
                                }}
                            </p>
                        </div>
                        <div>
                            <p class="font-medium text-muted-foreground">
                                Request
                            </p>
                            <p
                                class="mt-0.5 truncate font-mono text-foreground"
                            >
                                {{ inspectingLog.method || 'CLI' }}
                                {{ inspectingLog.ip_address || '' }}
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <p
                                class="font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                Previous Values
                            </p>
                            <pre
                                class="max-h-64 overflow-auto rounded-lg border border-border/70 bg-muted/40 p-3 font-mono text-[11px] text-foreground"
                                >{{ formatJson(inspectingLog.old_values) }}</pre
                            >
                        </div>
                        <div class="space-y-1.5">
                            <p
                                class="font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                New Values
                            </p>
                            <pre
                                class="max-h-64 overflow-auto rounded-lg border border-border/70 bg-muted/40 p-3 font-mono text-[11px] text-foreground"
                                >{{ formatJson(inspectingLog.new_values) }}</pre
                            >
                        </div>
                    </div>

                    <div v-if="inspectingLog.metadata" class="space-y-1.5">
                        <p
                            class="font-semibold tracking-wide text-muted-foreground uppercase"
                        >
                            Metadata
                        </p>
                        <pre
                            class="max-h-40 overflow-auto rounded-lg border border-border/70 bg-muted/40 p-3 font-mono text-[11px] text-foreground"
                            >{{ formatJson(inspectingLog.metadata) }}</pre
                        >
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
