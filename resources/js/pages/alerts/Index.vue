<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Building2,
    CheckCircle2,
    Shield,
} from '@lucide/vue';
import { ref, watch } from 'vue';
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
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    acknowledge as acknowledgeAlert,
    index as alertsIndex,
} from '@/routes/alerts';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Severe-Case Alerts',
                href: alertsIndex(),
            },
        ],
    },
});

type AlertItem = {
    id: number;
    alert_code: string;
    priority_label: string;
    grade_band_label: string;
    concern_domains: string[];
    summary_message: string;
    campus: {
        id: number;
        name: string;
        code: string;
        municipality: string | null;
    };
    acknowledged_at_display: string | null;
    acknowledger_name: string | null;
    created_at_display: string | null;
};

type Props = {
    alerts: Paginated<AlertItem>;
    filters: {
        status: string;
    };
    stats: {
        total: number;
        open: number;
        acknowledged: number;
    };
};

const props = defineProps<Props>();
const statusFilter = ref(props.filters.status);

watch(statusFilter, (val) => {
    router.get(
        alertsIndex().url,
        { status: val },
        { preserveState: true, preserveScroll: true, replace: true },
    );
});

function handleAcknowledge(id: number): void {
    router.post(acknowledgeAlert(id).url, {}, { preserveScroll: true });
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Severe-Case Alerts" />

        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        Severe-Case Alerts
                    </h1>
                    <Badge variant="secondary" class="gap-1">
                        <Shield class="size-3" />
                        Strictly Anonymized (RA 12080)
                    </Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    High/Urgent well-being alert notifications for school and
                    division oversight without disclosing learner identities or
                    clinical counseling notes.
                </p>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <Card class="border-destructive/30 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Open Alerts
                    </CardTitle>
                    <AlertTriangle class="size-4 text-destructive" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-destructive">
                        {{ stats.open }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Awaiting acknowledgment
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
                        Acknowledged
                    </CardTitle>
                    <CheckCircle2 class="size-4 text-emerald-500" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ stats.acknowledged }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Reviewed by leadership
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
                        Total Alerts
                    </CardTitle>
                    <Shield class="size-4 text-primary" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.total }}</div>
                    <p class="text-xs text-muted-foreground">
                        Anonymized oversight log
                    </p>
                </CardContent>
            </Card>
        </div>

        <Card class="border-border/80 shadow-xs">
            <CardHeader
                class="flex flex-col gap-3 border-b border-border/70 pb-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <CardTitle class="text-base">
                        Anonymized Alert Feed
                    </CardTitle>
                    <CardDescription>
                        Each alert references only an anonymized code, school
                        campus, grade band, and concern domain.
                    </CardDescription>
                </div>
                <Select v-model="statusFilter">
                    <SelectTrigger class="h-9 w-44">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="open">Open alerts</SelectItem>
                        <SelectItem value="acknowledged">
                            Acknowledged
                        </SelectItem>
                        <SelectItem value="all">All alerts</SelectItem>
                    </SelectContent>
                </Select>
            </CardHeader>

            <CardContent class="p-4 sm:p-5">
                <p
                    v-if="alerts.data.length === 0"
                    class="py-10 text-center text-xs text-muted-foreground"
                >
                    No severe-case alerts match this filter.
                </p>

                <div v-else class="flex flex-col gap-3">
                    <div
                        v-for="alert in alerts.data"
                        :key="alert.id"
                        class="flex flex-col gap-3 rounded-xl border border-border/80 bg-card p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex flex-col gap-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge
                                    variant="outline"
                                    class="border-destructive/40 bg-destructive/10 font-mono text-destructive"
                                >
                                    {{ alert.alert_code }}
                                </Badge>
                                <Badge variant="secondary">
                                    {{ alert.grade_band_label }}
                                </Badge>
                                <Badge variant="outline" class="gap-1 text-xs">
                                    <Building2 class="size-3" />
                                    {{ alert.campus.name }}
                                </Badge>
                            </div>
                            <p class="text-sm text-foreground">
                                {{ alert.summary_message }}
                            </p>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    v-for="domain in alert.concern_domains"
                                    :key="domain"
                                    class="rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground"
                                >
                                    {{ domain }}
                                </span>
                                <span class="text-xs text-muted-foreground">
                                    &bull; {{ alert.created_at_display }}
                                </span>
                            </div>
                        </div>

                        <div class="shrink-0">
                            <Button
                                v-if="!alert.acknowledged_at_display"
                                size="sm"
                                class="gap-1.5"
                                @click="handleAcknowledge(alert.id)"
                            >
                                <CheckCircle2 class="size-4" />
                                Acknowledge
                            </Button>
                            <Badge
                                v-else
                                variant="secondary"
                                class="gap-1 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300"
                            >
                                <CheckCircle2 class="size-3" />
                                Acknowledged by {{ alert.acknowledger_name }}
                            </Badge>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
