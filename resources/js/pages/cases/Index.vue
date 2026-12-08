<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    BriefcaseMedical,
    CheckCircle2,
    FolderOpen,
    Lock,
    Plus,
} from '@lucide/vue';
import { ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import {
    index as casesIndex,
    show as casesShow,
    store as storeCase,
} from '@/routes/cases';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Case Management',
                href: casesIndex(),
            },
        ],
    },
});

type CaseItem = {
    id: number;
    case_code: string;
    learner: {
        id: number;
        name: string;
        grade_level: string | null;
        section: string | null;
    };
    counselor_name: string;
    source_label: string;
    priority_level: string;
    priority_label: string;
    status: string;
    status_label: string;
    status_step: number;
    primary_concern_label: string;
    sessions_count: number;
    interventions_count: number;
    referrals_count: number;
    opened_at_display: string;
};

type Props = {
    cases: Paginated<CaseItem>;
    learners: { id: number; name: string; grade_section: string }[];
    statusOptions: { value: string; label: string; step: number }[];
    domainOptions: { value: string; label: string }[];
    filters: { status: string; priority: string };
    stats: {
        open: number;
        urgent: number;
        active_intervention: number;
        resolved: number;
    };
};

const props = defineProps<Props>();

const statusFilter = ref(props.filters.status || 'open');
const priorityFilter = ref(props.filters.priority || 'all');

watch([statusFilter, priorityFilter], () => {
    router.get(
        casesIndex().url,
        {
            status: statusFilter.value,
            priority:
                priorityFilter.value !== 'all'
                    ? priorityFilter.value
                    : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
});

const isNewCaseDrawerOpen = ref(false);
const caseForm = useForm({
    learner_id: '',
    priority_level: 'moderate',
    primary_concern_domain: 'emotional',
    initial_note: '',
});

function submitCase(): void {
    caseForm.post(storeCase().url, {
        onSuccess: () => {
            isNewCaseDrawerOpen.value = false;
            caseForm.reset();
        },
    });
}

function priorityBadgeClass(level: string): string {
    if (level === 'high_urgent') {
        return 'border-destructive/40 bg-destructive/12 text-destructive';
    }

    if (level === 'moderate') {
        return 'border-amber-500/35 bg-amber-500/12 text-amber-700 dark:text-amber-300';
    }

    return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Case Management" />

        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        Case Management Pipeline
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
                    Track learner cases from screening or referral through
                    consultation, active intervention, external referral, and
                    resolution.
                </p>
            </div>
            <Button
                class="w-fit gap-2 shadow-xs"
                @click="isNewCaseDrawerOpen = true"
            >
                <Plus class="size-4" />
                Open New Case
            </Button>
        </div>

        <!-- KPI Row -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card class="border-border/80 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Open Cases
                    </CardTitle>
                    <FolderOpen class="size-4 text-primary" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.open }}</div>
                    <p class="text-xs text-muted-foreground">
                        Active across all lifecycle stages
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
                        Urgent Open
                    </CardTitle>
                    <AlertTriangle class="size-4 text-destructive" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-destructive">
                        {{ stats.urgent }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Requires priority follow-through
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
                        Active Intervention
                    </CardTitle>
                    <BriefcaseMedical class="size-4 text-sky-500" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ stats.active_intervention }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        With ongoing action plans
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
                        Resolved / Closed
                    </CardTitle>
                    <CheckCircle2 class="size-4 text-emerald-500" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.resolved }}</div>
                    <p class="text-xs text-muted-foreground">
                        Completed guidance cases
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Case List -->
        <Card class="border-border/80 shadow-xs">
            <CardHeader
                class="flex flex-col gap-3 border-b border-border/70 pb-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <CardTitle class="text-base">Learner Cases</CardTitle>
                    <CardDescription>
                        Open any case to document encrypted consultation notes,
                        interventions, and referrals.
                    </CardDescription>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <Select v-model="statusFilter">
                        <SelectTrigger class="h-9 w-52">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="open">All open stages</SelectItem>
                            <SelectItem
                                v-for="option in statusOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.step }}. {{ option.label }}
                            </SelectItem>
                            <SelectItem value="all">All cases</SelectItem>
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
                <p
                    v-if="cases.data.length === 0"
                    class="py-12 text-center text-xs text-muted-foreground"
                >
                    No guidance cases match your current filter.
                </p>

                <div v-else class="flex flex-col gap-3">
                    <Link
                        v-for="item in cases.data"
                        :key="item.id"
                        :href="casesShow(item.id)"
                        class="group flex flex-col gap-3 rounded-xl border border-border/80 bg-card p-4 transition-colors hover:border-primary/40 hover:bg-muted/25 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex flex-col gap-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge
                                    variant="outline"
                                    class="font-mono text-[11px]"
                                >
                                    {{ item.case_code }}
                                </Badge>
                                <span
                                    class="text-sm font-semibold text-foreground group-hover:text-primary"
                                >
                                    {{ item.learner.name }}
                                </span>
                                <Badge
                                    variant="outline"
                                    :class="
                                        priorityBadgeClass(item.priority_level)
                                    "
                                >
                                    {{ item.priority_label }}
                                </Badge>
                                <Badge variant="secondary" class="text-[11px]">
                                    Stage {{ item.status_step }}/6:
                                    {{ item.status_label }}
                                </Badge>
                            </div>
                            <span class="text-xs text-muted-foreground">
                                {{
                                    item.learner.grade_level &&
                                    item.learner.section
                                        ? `${item.learner.grade_level} · ${item.learner.section}`
                                        : 'Campus Learner'
                                }}
                                &bull; {{ item.primary_concern_label }} &bull;
                                {{ item.source_label }} &bull; Opened
                                {{ item.opened_at_display }}
                            </span>
                        </div>

                        <div
                            class="flex shrink-0 items-center gap-3 text-xs text-muted-foreground"
                        >
                            <span>{{ item.sessions_count }} sessions</span>
                            <span>
                                &bull; {{ item.interventions_count }} plans
                            </span>
                            <span
                                class="inline-flex items-center gap-1 font-medium text-primary"
                            >
                                Open
                                <ArrowRight
                                    class="size-3.5 transition-transform group-hover:translate-x-0.5"
                                />
                            </span>
                        </div>
                    </Link>
                </div>
            </CardContent>
        </Card>

        <!-- Open New Case Drawer -->
        <Sheet v-model:open="isNewCaseDrawerOpen">
            <SheetContent
                side="right"
                class="flex h-full w-full flex-col gap-0 p-0 sm:max-w-lg"
                @open-auto-focus.prevent
            >
                <SheetHeader
                    class="border-b border-border/70 px-6 py-5 pr-12"
                >
                    <SheetTitle>Open New Guidance Case</SheetTitle>
                    <SheetDescription>
                        Start a confidential case record for direct counselor
                        intake.
                    </SheetDescription>
                </SheetHeader>
                <form
                    class="flex min-h-0 flex-1 flex-col"
                    @submit.prevent="submitCase"
                >
                    <div
                        class="flex flex-1 flex-col gap-4 overflow-y-auto px-6 py-5"
                    >
                        <div class="flex flex-col gap-2">
                            <Label>Learner</Label>
                            <Select v-model="caseForm.learner_id">
                                <SelectTrigger class="h-10 w-full">
                                    <SelectValue
                                        placeholder="Select a learner"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="learner in learners"
                                        :key="learner.id"
                                        :value="String(learner.id)"
                                    >
                                        {{ learner.name }}
                                        {{
                                            learner.grade_section
                                                ? `(${learner.grade_section})`
                                                : ''
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="caseForm.errors.learner_id" />
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <Label>Priority level</Label>
                                <Select v-model="caseForm.priority_level">
                                    <SelectTrigger class="h-10 w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="high_urgent">
                                            High / Urgent
                                        </SelectItem>
                                        <SelectItem value="moderate">
                                            Moderate
                                        </SelectItem>
                                        <SelectItem value="low">Low</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label>Primary concern domain</Label>
                                <Select
                                    v-model="caseForm.primary_concern_domain"
                                >
                                    <SelectTrigger class="h-10 w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="domain in domainOptions"
                                            :key="domain.value"
                                            :value="domain.value"
                                        >
                                            {{ domain.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="case-note">
                                Intake audit note (optional)
                            </Label>
                            <Input
                                id="case-note"
                                v-model="caseForm.initial_note"
                                placeholder="e.g., Walk-in consultation request"
                            />
                        </div>
                    </div>

                    <SheetFooter
                        class="mt-0 flex-row items-center justify-end gap-2 border-t border-border/70 bg-muted/20 px-6 py-4"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            @click="isNewCaseDrawerOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="caseForm.processing">
                            <Spinner v-if="caseForm.processing" />
                            Open Case
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    </div>
</template>
