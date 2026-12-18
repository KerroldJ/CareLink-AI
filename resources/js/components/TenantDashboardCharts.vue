<script setup lang="ts">
import {
    ArcElement,
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Filler,
    Legend,
    LinearScale,
    LineElement,
    PointElement,
    Title,
    Tooltip,
} from 'chart.js';
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Bar, Doughnut, Line } from 'vue-chartjs';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    ArcElement,
    BarElement,
    LineElement,
    PointElement,
    CategoryScale,
    LinearScale,
    Filler,
);

export type TenantChartsPayload = {
    gradeEnrollment: {
        name: string;
        students: number;
        sections: number;
    }[];
    roleDistribution: {
        role: string;
        label: string;
        count: number;
    }[];
    activityTrend: {
        labels: string[];
        screenings: number[];
        cases: number[];
        appointments: number[];
    } | null;
};

const props = defineProps<{
    charts: TenantChartsPayload;
}>();

const gradeBarData = computed<ChartData<'bar'>>(() => ({
    labels: props.charts.gradeEnrollment.map((item) => item.name),
    datasets: [
        {
            label: 'Enrolled Students',
            data: props.charts.gradeEnrollment.map((item) => item.students),
            backgroundColor: 'rgba(16, 185, 129, 0.85)',
            borderRadius: 6,
        },
        {
            label: 'Class Sections',
            data: props.charts.gradeEnrollment.map((item) => item.sections),
            backgroundColor: 'rgba(14, 165, 233, 0.85)',
            borderRadius: 6,
        },
    ],
}));

const gradeBarOptions: ChartOptions<'bar'> = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                boxWidth: 8,
                padding: 16,
            },
        },
    },
    scales: {
        x: {
            grid: { display: false },
        },
        y: {
            beginAtZero: true,
            ticks: { precision: 0 },
            grid: { color: 'rgba(148, 163, 184, 0.18)' },
        },
    },
};

const roleColors: Record<string, string> = {
    principal: '#0ea5e9',
    registrar: '#06b6d4',
    counselor: '#8b5cf6',
    adviser: '#f59e0b',
    student: '#10b981',
};

const nonZeroRoles = computed(() =>
    props.charts.roleDistribution.filter((item) => item.count > 0),
);

const roleDoughnutData = computed<ChartData<'doughnut'>>(() => ({
    labels: nonZeroRoles.value.map((item) => item.label),
    datasets: [
        {
            data: nonZeroRoles.value.map((item) => item.count),
            backgroundColor: nonZeroRoles.value.map(
                (item) => roleColors[item.role] ?? '#64748b',
            ),
            borderWidth: 2,
            borderColor: 'transparent',
            hoverOffset: 6,
        },
    ],
}));

const roleDoughnutOptions: ChartOptions<'doughnut'> = {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '64%',
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                boxWidth: 8,
                padding: 14,
            },
        },
    },
};

const activityLineData = computed<ChartData<'line'>>(() => ({
    labels: props.charts.activityTrend?.labels ?? [],
    datasets: [
        {
            label: 'Well-Being Screenings',
            data: props.charts.activityTrend?.screenings ?? [],
            borderColor: '#0ea5e9',
            backgroundColor: 'rgba(14, 165, 233, 0.14)',
            fill: true,
            tension: 0.35,
            pointRadius: 3.5,
            pointHoverRadius: 5,
        },
        {
            label: 'Guidance Cases',
            data: props.charts.activityTrend?.cases ?? [],
            borderColor: '#8b5cf6',
            backgroundColor: 'rgba(139, 92, 246, 0.12)',
            fill: true,
            tension: 0.35,
            pointRadius: 3.5,
            pointHoverRadius: 5,
        },
        {
            label: 'Appointments',
            data: props.charts.activityTrend?.appointments ?? [],
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.12)',
            fill: true,
            tension: 0.35,
            pointRadius: 3.5,
            pointHoverRadius: 5,
        },
    ],
}));

const activityLineOptions: ChartOptions<'line'> = {
    responsive: true,
    maintainAspectRatio: false,
    interaction: {
        mode: 'index',
        intersect: false,
    },
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                boxWidth: 8,
                padding: 16,
            },
        },
    },
    scales: {
        x: {
            grid: { display: false },
        },
        y: {
            beginAtZero: true,
            ticks: { precision: 0 },
            grid: { color: 'rgba(148, 163, 184, 0.18)' },
        },
    },
};
</script>

<template>
    <div
        class="grid gap-6 lg:grid-cols-12"
        data-test="tenant-dashboard-charts"
    >
        <!-- Bar Graph: Learners & Sections by Grade Level -->
        <Card class="border-border/80 shadow-xs lg:col-span-7">
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">
                    Enrollment &amp; Sections by Grade Level
                </CardTitle>
                <CardDescription>
                    Enrolled learners and active sections configured in your
                    campus.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-4 sm:p-5">
                <div
                    v-if="charts.gradeEnrollment.length === 0"
                    class="flex h-72 items-center justify-center text-xs text-muted-foreground"
                >
                    No grade levels configured yet for this campus.
                </div>
                <div v-else class="h-72 w-full">
                    <Bar :data="gradeBarData" :options="gradeBarOptions" />
                </div>
            </CardContent>
        </Card>

        <!-- Pie / Doughnut Graph: Campus Accounts by Role -->
        <Card class="border-border/80 shadow-xs lg:col-span-5">
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">
                    Campus Accounts by Role
                </CardTitle>
                <CardDescription>
                    Distribution of staff and learner accounts in your campus.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-4 sm:p-5">
                <div
                    v-if="nonZeroRoles.length === 0"
                    class="flex h-72 items-center justify-center text-xs text-muted-foreground"
                >
                    No accounts recorded in this campus yet.
                </div>
                <div v-else class="h-72 w-full">
                    <Doughnut
                        :data="roleDoughnutData"
                        :options="roleDoughnutOptions"
                    />
                </div>
            </CardContent>
        </Card>

        <!-- Line Graph: 7-Day Campus Guidance Activity Trend (Principal & Counselor) -->
        <Card
            v-if="charts.activityTrend"
            class="border-border/80 shadow-xs lg:col-span-12"
        >
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">
                    7-Day Campus Guidance Activity Trend
                </CardTitle>
                <CardDescription>
                    Daily well-being screenings, guidance cases, and
                    appointments within your campus.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-4 sm:p-5">
                <div class="h-72 w-full">
                    <Line
                        :data="activityLineData"
                        :options="activityLineOptions"
                    />
                </div>
            </CardContent>
        </Card>
    </div>
</template>
