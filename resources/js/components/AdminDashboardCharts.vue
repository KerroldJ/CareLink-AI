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

export type AdminChartsPayload = {
    roleDistribution: {
        role: string;
        label: string;
        count: number;
    }[];
    campusBreakdown: {
        code: string;
        name: string;
        students: number;
        principals: number;
        counselors: number;
        other_staff: number;
        total: number;
    }[];
    activityTrend: {
        labels: string[];
        screenings: number[];
        cases: number[];
        appointments: number[];
    };
};

const props = defineProps<{
    charts: AdminChartsPayload;
}>();

const campusBarData = computed<ChartData<'bar'>>(() => ({
    labels: props.charts.campusBreakdown.map((item) => item.code),
    datasets: [
        {
            label: 'Students',
            data: props.charts.campusBreakdown.map((item) => item.students),
            backgroundColor: 'rgba(16, 185, 129, 0.85)',
            borderRadius: 6,
        },
        {
            label: 'Principals',
            data: props.charts.campusBreakdown.map((item) => item.principals),
            backgroundColor: 'rgba(14, 165, 233, 0.85)',
            borderRadius: 6,
        },
        {
            label: 'Guidance Associates',
            data: props.charts.campusBreakdown.map((item) => item.counselors),
            backgroundColor: 'rgba(139, 92, 246, 0.85)',
            borderRadius: 6,
        },
        {
            label: 'Other Staff',
            data: props.charts.campusBreakdown.map((item) => item.other_staff),
            backgroundColor: 'rgba(245, 158, 11, 0.85)',
            borderRadius: 6,
        },
    ],
}));

const campusBarOptions: ChartOptions<'bar'> = {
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
            stacked: true,
            grid: { display: false },
        },
        y: {
            stacked: true,
            beginAtZero: true,
            ticks: { precision: 0 },
            grid: { color: 'rgba(148, 163, 184, 0.18)' },
        },
    },
};

const roleColors: Record<string, string> = {
    admin: '#2563eb',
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
    labels: props.charts.activityTrend.labels,
    datasets: [
        {
            label: 'Well-Being Screenings',
            data: props.charts.activityTrend.screenings,
            borderColor: '#0ea5e9',
            backgroundColor: 'rgba(14, 165, 233, 0.14)',
            fill: true,
            tension: 0.35,
            pointRadius: 3.5,
            pointHoverRadius: 5,
        },
        {
            label: 'Guidance Cases',
            data: props.charts.activityTrend.cases,
            borderColor: '#8b5cf6',
            backgroundColor: 'rgba(139, 92, 246, 0.12)',
            fill: true,
            tension: 0.35,
            pointRadius: 3.5,
            pointHoverRadius: 5,
        },
        {
            label: 'Appointments',
            data: props.charts.activityTrend.appointments,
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
    <div class="grid gap-6 lg:grid-cols-12" data-test="admin-dashboard-charts">
        <!-- Bar Graph: Accounts by School Campus -->
        <Card class="border-border/80 shadow-xs lg:col-span-7">
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">
                    Accounts by School Campus
                </CardTitle>
                <CardDescription>
                    Stacked breakdown of students, principals, counselors, and
                    staff per campus.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-4 sm:p-5">
                <div class="h-72 w-full">
                    <Bar :data="campusBarData" :options="campusBarOptions" />
                </div>
            </CardContent>
        </Card>

        <!-- Pie / Doughnut Graph: Accounts by Role -->
        <Card class="border-border/80 shadow-xs lg:col-span-5">
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">
                    Account Distribution by Role
                </CardTitle>
                <CardDescription>
                    Share of all registered accounts across CareLink-AI roles.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-4 sm:p-5">
                <div class="h-72 w-full">
                    <Doughnut
                        :data="roleDoughnutData"
                        :options="roleDoughnutOptions"
                    />
                </div>
            </CardContent>
        </Card>

        <!-- Line Graph: 7-Day Division Activity Trend -->
        <Card class="border-border/80 shadow-xs lg:col-span-12">
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">
                    7-Day Division Activity Trend
                </CardTitle>
                <CardDescription>
                    Daily trend of well-being screenings, guidance cases, and
                    counseling appointments across all campuses.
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
