<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CalendarCheck2,
    CheckCircle2,
    Clock,
    Lock,
    Sparkles,
    UserRound,
} from '@lucide/vue';
import { ref, watch } from 'vue';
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
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { getInitials } from '@/composables/useInitials';
import { index as appointmentsIndex } from '@/routes/appointments';
import { show as learnerRecordsShow } from '@/routes/learner-records';
import { index as triageIndex, review as markReviewed } from '@/routes/triage';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'AI Triage Queue',
                href: triageIndex(),
            },
        ],
    },
});

type SubmissionItem = {
    id: number;
    learner: {
        id: number;
        name: string;
        student_id_number: string | null;
        grade_level: string | null;
        section: string | null;
    };
    instrument_title: string;
    school_level_label: string;
    normalized_score: number;
    priority_level: 'low' | 'moderate' | 'high_urgent';
    priority_label: string;
    domain_scores: { key: string; label: string; score: number }[];
    ai_triage_summary: string;
    ai_priority_factors: string[];
    recommended_response_window: string;
    learner_reflection: string | null;
    reviewed_at: string | null;
    reviewer_name: string | null;
    submitted_at_display: string;
};

type Props = {
    submissions: Paginated<SubmissionItem>;
    filters: {
        priority: string;
        review: string;
    };
    stats: {
        total: number;
        unreviewed: number;
        high_urgent: number;
        moderate: number;
    };
};

const props = defineProps<Props>();

const priorityFilter = ref(props.filters.priority);
const reviewFilter = ref(props.filters.review);

watch([priorityFilter, reviewFilter], () => {
    router.get(
        triageIndex().url,
        {
            priority:
                priorityFilter.value !== 'all'
                    ? priorityFilter.value
                    : undefined,
            review: reviewFilter.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
});

function priorityBadgeClass(level: string): string {
    if (level === 'high_urgent') {
        return 'border-destructive/40 bg-destructive/12 text-destructive';
    }

    if (level === 'moderate') {
        return 'border-amber-500/35 bg-amber-500/12 text-amber-700 dark:text-amber-300';
    }

    return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
}

function handleMarkReviewed(id: number): void {
    router.post(markReviewed(id).url, {}, { preserveScroll: true });
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="AI Triage Queue" />

        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        AI-Assisted Triage Queue
                    </h1>
                    <Badge
                        variant="outline"
                        class="gap-1 border-violet-500/25 bg-violet-500/10 text-violet-700 dark:text-violet-300"
                    >
                        <Lock class="size-3" />
                        Confidential — Guidance Associate Only
                    </Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    Well-being check-ins prioritized by urgency with explainable
                    risk factors to assist prompt counselor outreach.
                </p>
            </div>
        </div>

        <!-- KPI Row -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card class="border-destructive/30 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        High / Urgent Open
                    </CardTitle>
                    <AlertTriangle class="size-4 text-destructive" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-destructive">
                        {{ stats.high_urgent }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Outreach within 24–48 hours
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
                        Moderate Open
                    </CardTitle>
                    <Clock class="size-4 text-amber-500" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.moderate }}</div>
                    <p class="text-xs text-muted-foreground">
                        Schedule within 3–5 school days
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
                        Awaiting Review
                    </CardTitle>
                    <Sparkles class="size-4 text-primary" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.unreviewed }}</div>
                    <p class="text-xs text-muted-foreground">
                        Pending guidance review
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
                        Total Check-Ins
                    </CardTitle>
                    <CheckCircle2 class="size-4 text-emerald-500" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.total }}</div>
                    <p class="text-xs text-muted-foreground">
                        Recorded in your campus
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Filters & Queue -->
        <Card class="border-border/80 shadow-xs">
            <CardHeader
                class="flex flex-col gap-3 border-b border-border/70 pb-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <CardTitle class="text-base">
                        Prioritized Screening Submissions
                    </CardTitle>
                    <CardDescription>
                        Sorted automatically: Unreviewed &rarr; Highest Priority
                        &rarr; Most Recent.
                    </CardDescription>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Select v-model="reviewFilter">
                        <SelectTrigger class="h-9 w-40">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="unreviewed">
                                Unreviewed only
                            </SelectItem>
                            <SelectItem value="reviewed">Reviewed</SelectItem>
                            <SelectItem value="all">All submissions</SelectItem>
                        </SelectContent>
                    </Select>

                    <Select v-model="priorityFilter">
                        <SelectTrigger class="h-9 w-40">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">All priorities</SelectItem>
                            <SelectItem value="high_urgent">
                                High / Urgent
                            </SelectItem>
                            <SelectItem value="moderate">Moderate</SelectItem>
                            <SelectItem value="low">Low</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </CardHeader>

            <CardContent class="p-4 sm:p-5">
                <div
                    v-if="submissions.data.length === 0"
                    class="py-12 text-center text-xs text-muted-foreground"
                >
                    No screening submissions match your current filters.
                </div>

                <div v-else class="flex flex-col gap-4">
                    <div
                        v-for="item in submissions.data"
                        :key="item.id"
                        class="rounded-2xl border border-border/80 bg-card p-4 shadow-xs"
                    >
                        <div
                            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div class="flex items-start gap-3">
                                <Avatar class="size-10 shrink-0">
                                    <AvatarFallback
                                        class="bg-primary/10 text-xs font-semibold text-primary"
                                    >
                                        {{ getInitials(item.learner.name) }}
                                    </AvatarFallback>
                                </Avatar>
                                <div class="flex flex-col gap-1">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <span
                                            class="text-sm font-semibold text-foreground"
                                        >
                                            {{ item.learner.name }}
                                        </span>
                                        <Badge
                                            variant="outline"
                                            :class="
                                                priorityBadgeClass(
                                                    item.priority_level,
                                                )
                                            "
                                        >
                                            {{ item.priority_label }} &middot;
                                            {{ item.normalized_score }}/100
                                        </Badge>
                                        <Badge
                                            variant="secondary"
                                            class="text-[11px]"
                                        >
                                            {{ item.school_level_label }}
                                        </Badge>
                                    </div>
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            item.learner.grade_level &&
                                            item.learner.section
                                                ? `${item.learner.grade_level} · ${item.learner.section}`
                                                : 'Unassigned section'
                                        }}
                                        &bull; Submitted
                                        {{ item.submitted_at_display }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <Button variant="outline" size="sm" as-child>
                                    <Link
                                        :href="
                                            appointmentsIndex({
                                                query: {
                                                    learner_id: String(
                                                        item.learner.id,
                                                    ),
                                                    submission_id: String(
                                                        item.id,
                                                    ),
                                                    priority:
                                                        item.priority_level,
                                                },
                                            })
                                        "
                                        class="gap-1.5"
                                    >
                                        <CalendarCheck2 class="size-3.5" />
                                        Schedule
                                    </Link>
                                </Button>
                                <Button variant="outline" size="sm" as-child>
                                    <Link
                                        :href="
                                            learnerRecordsShow(item.learner.id)
                                        "
                                        class="gap-1.5"
                                    >
                                        <UserRound class="size-3.5" />
                                        Profile
                                    </Link>
                                </Button>
                                <Button
                                    v-if="!item.reviewed_at"
                                    size="sm"
                                    class="gap-1.5"
                                    @click="handleMarkReviewed(item.id)"
                                >
                                    <CheckCircle2 class="size-3.5" />
                                    Mark Reviewed
                                </Button>
                                <Badge
                                    v-else
                                    variant="secondary"
                                    class="gap-1 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300"
                                >
                                    <CheckCircle2 class="size-3" />
                                    Reviewed by {{ item.reviewer_name }}
                                </Badge>
                            </div>
                        </div>

                        <!-- AI Triage Summary & Explainable Factors -->
                        <div
                            class="mt-3.5 rounded-xl border border-border/70 bg-muted/25 p-3.5 text-xs"
                        >
                            <div
                                class="mb-1.5 flex items-center gap-1.5 font-semibold text-foreground"
                            >
                                <Sparkles class="size-3.5 text-primary" />
                                AI Triage Explanation
                            </div>
                            <p class="text-muted-foreground">
                                {{ item.ai_triage_summary }}
                            </p>
                            <ul
                                class="mt-2 flex flex-wrap gap-1.5"
                            >
                                <li
                                    v-for="(
                                        factor, idx
                                    ) in item.ai_priority_factors"
                                    :key="idx"
                                    class="rounded-md border border-border/80 bg-background px-2 py-0.5 text-[11px] text-foreground"
                                >
                                    {{ factor }}
                                </li>
                            </ul>
                            <p class="mt-2 font-medium text-primary">
                                Recommended SLA:
                                {{ item.recommended_response_window }}
                            </p>
                        </div>

                        <!-- Domain Score Bars -->
                        <div class="mt-3 grid gap-2 sm:grid-cols-3 lg:grid-cols-5">
                            <div
                                v-for="domain in item.domain_scores"
                                :key="domain.key"
                                class="rounded-lg border border-border/60 px-2.5 py-2 text-xs"
                            >
                                <div class="flex items-center justify-between">
                                    <span
                                        class="truncate text-[11px] text-muted-foreground"
                                    >
                                        {{ domain.label }}
                                    </span>
                                    <span class="font-mono font-semibold">
                                        {{ domain.score }}
                                    </span>
                                </div>
                                <div
                                    class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-muted"
                                >
                                    <div
                                        class="h-full rounded-full"
                                        :class="
                                            domain.score >= 70
                                                ? 'bg-destructive'
                                                : domain.score >= 45
                                                  ? 'bg-amber-500'
                                                  : 'bg-emerald-500'
                                        "
                                        :style="{ width: `${domain.score}%` }"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Confidential Learner Reflection -->
                        <div
                            v-if="item.learner_reflection"
                            class="mt-3 rounded-xl border border-violet-500/25 bg-violet-500/5 p-3 text-xs"
                        >
                            <span
                                class="font-semibold text-violet-700 dark:text-violet-300"
                            >
                                Learner Reflection (Encrypted):
                            </span>
                            <p class="mt-1 text-foreground">
                                &ldquo;{{ item.learner_reflection }}&rdquo;
                            </p>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
