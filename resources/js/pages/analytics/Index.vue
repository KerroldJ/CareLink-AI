<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    BarChart3,
    CalendarCheck2,
    CheckCircle2,
    FileSpreadsheet,
    FileText,
    MapPin,
    Shield,
} from '@lucide/vue';
import {
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Title,
    Tooltip,
} from 'chart.js';
import { computed, ref, watch } from 'vue';
import { Bar } from 'vue-chartjs';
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
import { index as analyticsIndex } from '@/routes/analytics';
import { csv as exportCsv, pdf as exportPdf } from '@/routes/analytics/export';
import type { SchoolLevelOption } from '@/types';

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    BarElement,
    CategoryScale,
    LinearScale,
);

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Analytics & Reports',
                href: analyticsIndex(),
            },
        ],
    },
});

type Props = {
    isDivisionScope: boolean;
    scopeTitle: string;
    generatedAt: string;
    filters: {
        days: number;
        school_level: string;
        municipality: string;
    };
    municipalities: string[];
    schoolLevelOptions: SchoolLevelOption[];
    canExportReports: boolean;
    summary: {
        total_screenings: number;
        urgent_screenings: number;
        moderate_screenings: number;
        low_screenings: number;
        open_cases: number;
        resolved_cases: number;
        interventions_total: number;
        interventions_completed: number;
        intervention_completion_rate: number;
        appointments_scheduled: number;
        appointments_completed: number;
        open_severe_alerts: number;
    };
    screeningTrends: {
        labels: string[];
        low: number[];
        moderate: number[];
        high_urgent: number[];
    };
    topConcerns: {
        key: string;
        label: string;
        average_score: number;
        elevated_count: number;
    }[];
    caseLifecycle: {
        status: string;
        label: string;
        step: number;
        count: number;
    }[];
    schoolHeatmap: {
        tenant_id: number;
        name: string;
        code: string;
        municipality: string;
        district: string;
        school_level_label: string;
        students_count: number;
        screenings_count: number;
        urgent_count: number;
        open_cases_count: number;
        demand_index: number;
        demand_tier: string;
    }[];
    municipalityHeatmap: {
        municipality: string;
        schools_count: number;
        screenings_count: number;
        urgent_count: number;
        open_cases_count: number;
        demand_index: number;
        demand_tier: string;
    }[];
};

const props = defineProps<Props>();

const daysFilter = ref(String(props.filters.days));
const schoolLevelFilter = ref(props.filters.school_level || 'all');
const municipalityFilter = ref(props.filters.municipality || 'all');

const exportQuery = computed(() => ({
    days: daysFilter.value,
    school_level:
        props.isDivisionScope && schoolLevelFilter.value !== 'all'
            ? schoolLevelFilter.value
            : undefined,
    municipality:
        props.isDivisionScope && municipalityFilter.value !== 'all'
            ? municipalityFilter.value
            : undefined,
}));

watch([daysFilter, schoolLevelFilter, municipalityFilter], () => {
    router.get(analyticsIndex().url, exportQuery.value, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
});

const csvDownloadUrl = computed(() =>
    exportCsv({ query: exportQuery.value }).url,
);
const pdfDownloadUrl = computed(() =>
    exportPdf({ query: exportQuery.value }).url,
);

const trendChartData = computed(() => ({
    labels: props.screeningTrends.labels,
    datasets: [
        {
            label: 'Low Priority',
            backgroundColor: '#10b981',
            borderRadius: 4,
            data: props.screeningTrends.low,
        },
        {
            label: 'Moderate',
            backgroundColor: '#f59e0b',
            borderRadius: 4,
            data: props.screeningTrends.moderate,
        },
        {
            label: 'High / Urgent',
            backgroundColor: '#ef4444',
            borderRadius: 4,
            data: props.screeningTrends.high_urgent,
        },
    ],
}));

const trendChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { position: 'bottom' as const },
    },
    scales: {
        x: { stacked: true, grid: { display: false } },
        y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } },
    },
};

const concernsChartData = computed(() => ({
    labels: props.topConcerns.map((c) => c.label),
    datasets: [
        {
            label: 'Average Risk Score (0-100)',
            backgroundColor: '#4f46e5',
            borderRadius: 6,
            data: props.topConcerns.map((c) => c.average_score),
        },
    ],
}));

const concernsChartOptions = {
    indexAxis: 'y' as const,
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
    },
    scales: {
        x: { beginAtZero: true, max: 100 },
        y: { grid: { display: false } },
    },
};

function heatTierClass(tier: string): string {
    switch (tier) {
        case 'Critical':
            return 'border-destructive/40 bg-destructive/12 text-destructive';
        case 'High':
            return 'border-orange-500/40 bg-orange-500/12 text-orange-700 dark:text-orange-300';
        case 'Moderate':
            return 'border-amber-500/35 bg-amber-500/12 text-amber-700 dark:text-amber-300';
        default:
            return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
    }
}

function heatBarClass(index: number): string {
    if (index >= 75) {
        return 'bg-destructive';
    }
    if (index >= 50) {
        return 'bg-orange-500';
    }
    if (index >= 20) {
        return 'bg-amber-500';
    }

    return 'bg-emerald-500';
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Analytics & Reports" />

        <!-- Header & Exports -->
        <div
            class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
        >
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        Well-Being &amp; Intervention Analytics
                    </h1>
                    <Badge variant="secondary" class="gap-1">
                        <Shield class="size-3" />
                        Aggregated &amp; Anonymized (RA 12080)
                    </Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{ scopeTitle }} &bull; Last {{ filters.days }} days
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Select v-model="daysFilter">
                    <SelectTrigger class="h-9 w-36">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="30">Last 30 days</SelectItem>
                        <SelectItem value="90">Last 90 days</SelectItem>
                        <SelectItem value="180">Last 6 months</SelectItem>
                        <SelectItem value="365">Last 12 months</SelectItem>
                    </SelectContent>
                </Select>

                <Select v-if="isDivisionScope" v-model="schoolLevelFilter">
                    <SelectTrigger class="h-9 w-40">
                        <SelectValue placeholder="All levels" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All school levels</SelectItem>
                        <SelectItem
                            v-for="opt in schoolLevelOptions"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ opt.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <Select
                    v-if="isDivisionScope && municipalities.length > 0"
                    v-model="municipalityFilter"
                >
                    <SelectTrigger class="h-9 w-44">
                        <SelectValue placeholder="All municipalities" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All municipalities</SelectItem>
                        <SelectItem
                            v-for="mun in municipalities"
                            :key="mun"
                            :value="mun"
                        >
                            {{ mun }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <template v-if="canExportReports">
                    <Button variant="outline" size="sm" as-child>
                        <a :href="csvDownloadUrl" class="gap-1.5">
                            <FileSpreadsheet class="size-4" />
                            Export CSV
                        </a>
                    </Button>
                    <Button size="sm" as-child class="shadow-xs">
                        <a :href="pdfDownloadUrl" class="gap-1.5">
                            <FileText class="size-4" />
                            Export PDF
                        </a>
                    </Button>
                </template>
            </div>
        </div>

        <!-- KPI Row -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <Card class="border-border/80 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Well-Being Screenings
                    </CardTitle>
                    <BarChart3 class="size-4 text-primary" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ summary.total_screenings }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ summary.urgent_screenings }} urgent &bull;
                        {{ summary.moderate_screenings }} moderate
                    </p>
                </CardContent>
            </Card>

            <Card class="border-destructive/30 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Active Cases &amp; Alerts
                    </CardTitle>
                    <AlertTriangle class="size-4 text-destructive" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ summary.open_cases }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ summary.open_severe_alerts }} open anonymized alerts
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
                        Intervention Completion
                    </CardTitle>
                    <CheckCircle2 class="size-4 text-emerald-500" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ summary.intervention_completion_rate }}%
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ summary.interventions_completed }} of
                        {{ summary.interventions_total }} plans completed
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
                        Service Utilization
                    </CardTitle>
                    <CalendarCheck2 class="size-4 text-sky-500" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ summary.appointments_completed }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Completed sessions &bull;
                        {{ summary.appointments_scheduled }} upcoming
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Charts Row -->
        <div class="grid gap-6 lg:grid-cols-12">
            <Card class="border-border/80 shadow-xs lg:col-span-7">
                <CardHeader class="border-b border-border/70 pb-4">
                    <CardTitle class="text-base">
                        Screening Trends by Priority Level
                    </CardTitle>
                    <CardDescription>
                        Monthly distribution of Low, Moderate, and High/Urgent
                        check-ins.
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-4">
                    <div class="h-64">
                        <Bar
                            :data="trendChartData"
                            :options="trendChartOptions"
                        />
                    </div>
                </CardContent>
            </Card>

            <Card class="border-border/80 shadow-xs lg:col-span-5">
                <CardHeader class="border-b border-border/70 pb-4">
                    <CardTitle class="text-base">
                        Top Well-Being Concern Domains
                    </CardTitle>
                    <CardDescription>
                        Average anonymized domain risk score (0–100).
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-4">
                    <div class="h-64">
                        <Bar
                            :data="concernsChartData"
                            :options="concernsChartOptions"
                        />
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Case Lifecycle Funnel -->
        <Card class="border-border/80 shadow-xs">
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">
                    Case Lifecycle Funnel (6-Stage RA 12080 Workflow)
                </CardTitle>
            </CardHeader>
            <CardContent class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6">
                <div
                    v-for="stage in caseLifecycle"
                    :key="stage.status"
                    class="flex flex-col gap-1 rounded-xl border border-border/80 bg-muted/20 p-3.5"
                >
                    <span class="text-[10px] font-semibold uppercase text-muted-foreground">
                        Stage {{ stage.step }}
                    </span>
                    <span class="text-2xl font-bold text-foreground">
                        {{ stage.count }}
                    </span>
                    <span class="text-xs text-muted-foreground">
                        {{ stage.label }}
                    </span>
                </div>
            </CardContent>
        </Card>

        <!-- SDO Cotabato Geographic Municipality Heatmap (Division View) -->
        <Card
            v-if="isDivisionScope && municipalityHeatmap.length > 0"
            class="border-border/80 shadow-xs"
        >
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="flex items-center gap-2 text-base">
                    <MapPin class="size-4 text-primary" />
                    SDO Cotabato Geographic Demand Heatmap (By Municipality)
                </CardTitle>
                <CardDescription>
                    Identifies high-demand municipalities for targeted
                    psychosocial staffing and resource allocation.
                </CardDescription>
            </CardHeader>
            <CardContent
                class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4"
            >
                <div
                    v-for="mun in municipalityHeatmap"
                    :key="mun.municipality"
                    class="flex flex-col gap-2 rounded-xl border p-4"
                    :class="heatTierClass(mun.demand_tier)"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold">
                            {{ mun.municipality }}
                        </span>
                        <Badge variant="outline" class="bg-background/80 text-[10px]">
                            {{ mun.demand_tier }}
                        </Badge>
                    </div>
                    <div class="text-2xl font-bold">
                        {{ mun.demand_index }}
                        <span class="text-xs font-normal opacity-80">/100</span>
                    </div>
                    <span class="text-xs opacity-90">
                        {{ mun.schools_count }} schools &bull;
                        {{ mun.urgent_count }} urgent &bull;
                        {{ mun.open_cases_count }} open cases
                    </span>
                </div>
            </CardContent>
        </Card>

        <!-- School-Level Demand Heatmap Table -->
        <Card class="border-border/80 shadow-xs">
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">
                    School-Level Support Demand Heatmap
                </CardTitle>
                <CardDescription>
                    Ranked by composite support-service demand index (urgent
                    flags, moderate check-ins, and open cases).
                </CardDescription>
            </CardHeader>
            <CardContent class="overflow-x-auto p-0">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-border/70 bg-muted/30 text-[11px] uppercase text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">School Campus</th>
                            <th class="px-4 py-3">Municipality</th>
                            <th class="px-4 py-3">Level</th>
                            <th class="px-4 py-3 text-right">Screenings</th>
                            <th class="px-4 py-3 text-right">Urgent</th>
                            <th class="px-4 py-3 text-right">Open Cases</th>
                            <th class="px-4 py-3">Demand Intensity</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/70">
                        <tr
                            v-for="school in schoolHeatmap"
                            :key="school.tenant_id"
                            class="hover:bg-muted/20"
                        >
                            <td class="px-4 py-3 font-medium text-foreground">
                                {{ school.name }}
                                <span class="ml-1 font-mono text-[10px] text-muted-foreground">
                                    ({{ school.code }})
                                </span>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">
                                {{ school.municipality }}
                            </td>
                            <td class="px-4 py-3">
                                <Badge variant="secondary" class="text-[10px]">
                                    {{ school.school_level_label }}
                                </Badge>
                            </td>
                            <td class="px-4 py-3 text-right font-mono">
                                {{ school.screenings_count }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-destructive">
                                {{ school.urgent_count }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono">
                                {{ school.open_cases_count }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 w-24 overflow-hidden rounded-full bg-muted">
                                        <div
                                            class="h-full rounded-full"
                                            :class="
                                                heatBarClass(
                                                    school.demand_index,
                                                )
                                            "
                                            :style="{
                                                width: `${school.demand_index}%`,
                                            }"
                                        />
                                    </div>
                                    <Badge
                                        variant="outline"
                                        class="text-[10px]"
                                        :class="
                                            heatTierClass(school.demand_tier)
                                        "
                                    >
                                        {{ school.demand_index }} ·
                                        {{ school.demand_tier }}
                                    </Badge>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>
    </div>
</template>
