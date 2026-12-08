<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarCheck2,
    CheckCircle2,
    ClipboardList,
    FileLock2,
    History,
    Plus,
    Share2,
} from '@lucide/vue';
import { ref } from 'vue';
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
import { index as appointmentsIndex } from '@/routes/appointments';
import { index as casesIndex } from '@/routes/cases';
import {
    store as storeIntervention,
    update as updateIntervention,
} from '@/routes/cases/interventions';
import { store as storeSession } from '@/routes/cases/sessions';
import { update as updateCaseStatus } from '@/routes/cases/status';
import { store as storeReferral } from '@/routes/referrals';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Case Management',
                href: casesIndex(),
            },
            {
                title: 'Case Workbench',
                href: '#',
            },
        ],
    },
});

type Props = {
    guidanceCase: {
        id: number;
        case_code: string;
        learner: {
            id: number;
            name: string;
            email: string;
            student_id_number: string | null;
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
        resolution_category: string | null;
        opened_at_display: string;
        closed_at_display: string | null;
    };
    sessions: {
        id: number;
        counselor_name: string;
        conducted_at_display: string;
        duration_minutes: number;
        modality_label: string;
        session_notes: string;
        assessment_summary: string | null;
        risk_observations: string | null;
    }[];
    interventions: {
        id: number;
        goal: string;
        strategy: string;
        target_date_display: string | null;
        status: string;
        status_label: string;
        outcome_notes: string | null;
        creator_name: string;
    }[];
    referrals: {
        id: number;
        direction: string;
        direction_label: string;
        external_agency: string | null;
        observable_reason: string;
        urgency_label: string;
        status: string;
        status_label: string;
        referred_by_name: string;
        created_at_display: string | null;
    }[];
    statusLogs: {
        id: number;
        from_label: string;
        to_label: string;
        note: string | null;
        actor_name: string;
        created_at_display: string | null;
    }[];
    statusOptions: { value: string; label: string; step: number }[];
};

const props = defineProps<Props>();

// Lifecycle transition
const nextStatus = ref(props.guidanceCase.status);
const transitionNote = ref('');

function submitTransition(): void {
    router.patch(
        updateCaseStatus(props.guidanceCase.id).url,
        {
            status: nextStatus.value,
            note: transitionNote.value || undefined,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                transitionNote.value = '';
            },
        },
    );
}

// Consultation Session Drawer
const isSessionDrawerOpen = ref(false);
const sessionForm = useForm({
    conducted_at: new Date().toISOString().slice(0, 16),
    duration_minutes: 45,
    modality: 'in_person',
    session_notes: '',
    assessment_summary: '',
    risk_observations: '',
});

function submitSession(): void {
    sessionForm.post(storeSession(props.guidanceCase.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            isSessionDrawerOpen.value = false;
            sessionForm.reset();
        },
    });
}

// Intervention Plan Drawer
const isInterventionDrawerOpen = ref(false);
const interventionForm = useForm({
    goal: '',
    strategy: '',
    target_date: '',
});

function submitIntervention(): void {
    interventionForm.post(storeIntervention(props.guidanceCase.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            isInterventionDrawerOpen.value = false;
            interventionForm.reset();
        },
    });
}

function markInterventionCompleted(interventionId: number): void {
    router.patch(
        updateIntervention({
            guidance_case: props.guidanceCase.id,
            intervention: interventionId,
        }).url,
        { status: 'completed' },
        { preserveScroll: true },
    );
}

// External Referral Drawer
const isReferralDrawerOpen = ref(false);
const referralForm = useForm({
    learner_id: props.guidanceCase.learner.id,
    guidance_case_id: props.guidanceCase.id,
    direction: 'outbound',
    external_agency: '',
    observable_reason: '',
    urgency: props.guidanceCase.priority_level,
});

function submitExternalReferral(): void {
    referralForm.post(storeReferral().url, {
        preserveScroll: true,
        onSuccess: () => {
            isReferralDrawerOpen.value = false;
            referralForm.external_agency = '';
            referralForm.observable_reason = '';
        },
    });
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head :title="`${guidanceCase.case_code} — Case Workbench`" />

        <div class="flex flex-col gap-4">
            <Button variant="ghost" size="sm" class="w-fit gap-1.5 px-2" as-child>
                <Link :href="casesIndex()">
                    <ArrowLeft class="size-4" />
                    Back to Case Pipeline
                </Link>
            </Button>

            <!-- Case Header -->
            <div
                class="flex flex-col gap-4 rounded-2xl border border-border/80 bg-card p-5 shadow-xs lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex flex-col gap-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge variant="outline" class="font-mono text-xs">
                            {{ guidanceCase.case_code }}
                        </Badge>
                        <h1 class="text-xl font-bold text-foreground">
                            {{ guidanceCase.learner.name }}
                        </h1>
                        <Badge variant="secondary">
                            {{ guidanceCase.priority_label }}
                        </Badge>
                        <Badge
                            variant="outline"
                            class="border-primary/30 bg-primary/10 text-primary"
                        >
                            {{ guidanceCase.status_label }}
                        </Badge>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{
                            guidanceCase.learner.grade_level &&
                            guidanceCase.learner.section
                                ? `${guidanceCase.learner.grade_level} · ${guidanceCase.learner.section}`
                                : 'Campus Learner'
                        }}
                        &bull; {{ guidanceCase.primary_concern_label }} &bull;
                        {{ guidanceCase.source_label }} &bull; Opened
                        {{ guidanceCase.opened_at_display }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Button variant="outline" size="sm" as-child>
                        <Link
                            :href="
                                appointmentsIndex({
                                    query: {
                                        learner_id: String(
                                            guidanceCase.learner.id,
                                        ),
                                        priority: guidanceCase.priority_level,
                                    },
                                })
                            "
                            class="gap-1.5"
                        >
                            <CalendarCheck2 class="size-4" />
                            Schedule Session
                        </Link>
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        class="gap-1.5"
                        @click="isReferralDrawerOpen = true"
                    >
                        <Share2 class="size-4" />
                        External Referral
                    </Button>
                    <Button
                        size="sm"
                        class="gap-1.5"
                        @click="isSessionDrawerOpen = true"
                    >
                        <Plus class="size-4" />
                        Log Session
                    </Button>
                </div>
            </div>
        </div>

        <!-- 6-Stage Lifecycle Stepper & Transition Controls -->
        <Card class="border-border/80 shadow-xs">
            <CardHeader class="pb-3">
                <CardTitle class="text-base">
                    Case Lifecycle Progress (Stage {{ guidanceCase.status_step }}
                    of 6)
                </CardTitle>
                <CardDescription>
                    Screened/Referred &rarr; Scheduled &rarr; Initial
                    Consultation &rarr; Active Intervention &rarr; External
                    Referral / Follow-Up &rarr; Resolved/Closed
                </CardDescription>
            </CardHeader>
            <CardContent class="flex flex-col gap-4">
                <div class="grid gap-2 sm:grid-cols-3 lg:grid-cols-6">
                    <div
                        v-for="stage in statusOptions"
                        :key="stage.value"
                        class="rounded-xl border px-3 py-2 text-xs transition-colors"
                        :class="
                            stage.step === guidanceCase.status_step
                                ? 'border-primary bg-primary/10 font-semibold text-primary'
                                : stage.step < guidanceCase.status_step
                                  ? 'border-emerald-500/30 bg-emerald-500/8 text-emerald-700 dark:text-emerald-300'
                                  : 'border-border/70 text-muted-foreground'
                        "
                    >
                        <span class="block text-[10px] uppercase">
                            Step {{ stage.step }}
                        </span>
                        <span class="leading-tight">{{ stage.label }}</span>
                    </div>
                </div>

                <div
                    class="flex flex-col gap-2 border-t border-border/70 pt-3 sm:flex-row sm:items-center"
                >
                    <Select v-model="nextStatus">
                        <SelectTrigger class="h-9 sm:w-64">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="stage in statusOptions"
                                :key="stage.value"
                                :value="stage.value"
                            >
                                {{ stage.step }}. {{ stage.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <Input
                        v-model="transitionNote"
                        class="h-9 flex-1"
                        placeholder="Optional transition note for audit trail..."
                    />
                    <Button size="sm" @click="submitTransition">
                        Update Stage
                    </Button>
                </div>
            </CardContent>
        </Card>

        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Left: Encrypted Consultation Sessions & Intervention Plans -->
            <div class="flex flex-col gap-6 lg:col-span-7">
                <Card class="border-violet-500/25 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between border-b border-border/70 pb-4"
                    >
                        <div>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <FileLock2 class="size-4 text-violet-600" />
                                Encrypted Consultation Sessions
                            </CardTitle>
                            <CardDescription>
                                Strictly confidential notes encrypted at rest.
                            </CardDescription>
                        </div>
                        <Button
                            size="sm"
                            variant="outline"
                            class="gap-1"
                            @click="isSessionDrawerOpen = true"
                        >
                            <Plus class="size-3.5" />
                            Log Session
                        </Button>
                    </CardHeader>
                    <CardContent class="p-4 sm:p-5">
                        <p
                            v-if="sessions.length === 0"
                            class="py-8 text-center text-xs text-muted-foreground"
                        >
                            No consultation sessions logged yet.
                        </p>
                        <div v-else class="flex flex-col gap-3">
                            <div
                                v-for="session in sessions"
                                :key="session.id"
                                class="rounded-xl border border-border/80 bg-muted/20 p-4 text-xs"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <span class="font-semibold text-foreground">
                                        {{ session.conducted_at_display }}
                                    </span>
                                    <Badge variant="secondary" class="text-[10px]">
                                        {{ session.modality_label }} &middot;
                                        {{ session.duration_minutes }} min
                                    </Badge>
                                </div>
                                <p class="mt-2 whitespace-pre-line text-foreground">
                                    {{ session.session_notes }}
                                </p>
                                <p
                                    v-if="session.assessment_summary"
                                    class="mt-2 border-t border-border/60 pt-2 text-muted-foreground"
                                >
                                    <strong>Assessment:</strong>
                                    {{ session.assessment_summary }}
                                </p>
                                <p
                                    v-if="session.risk_observations"
                                    class="mt-1 text-destructive"
                                >
                                    <strong>Risk Observations:</strong>
                                    {{ session.risk_observations }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card class="border-border/80 shadow-xs">
                    <CardHeader
                        class="flex flex-row items-center justify-between border-b border-border/70 pb-4"
                    >
                        <div>
                            <CardTitle
                                class="flex items-center gap-2 text-base"
                            >
                                <ClipboardList class="size-4 text-primary" />
                                Intervention Action Plans
                            </CardTitle>
                            <CardDescription>
                                Structured goals, strategies, and completion
                                outcomes.
                            </CardDescription>
                        </div>
                        <Button
                            size="sm"
                            variant="outline"
                            class="gap-1"
                            @click="isInterventionDrawerOpen = true"
                        >
                            <Plus class="size-3.5" />
                            Add Plan
                        </Button>
                    </CardHeader>
                    <CardContent class="p-4 sm:p-5">
                        <p
                            v-if="interventions.length === 0"
                            class="py-8 text-center text-xs text-muted-foreground"
                        >
                            No intervention plans added yet.
                        </p>
                        <div v-else class="flex flex-col gap-3">
                            <div
                                v-for="plan in interventions"
                                :key="plan.id"
                                class="flex flex-col gap-2 rounded-xl border border-border/80 p-3.5 text-xs"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <span
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        {{ plan.goal }}
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <Badge variant="secondary">
                                            {{ plan.status_label }}
                                        </Badge>
                                        <Button
                                            v-if="plan.status !== 'completed'"
                                            size="sm"
                                            variant="ghost"
                                            class="h-7 gap-1 text-xs text-emerald-700 dark:text-emerald-300"
                                            @click="
                                                markInterventionCompleted(
                                                    plan.id,
                                                )
                                            "
                                        >
                                            <CheckCircle2 class="size-3.5" />
                                            Complete
                                        </Button>
                                    </div>
                                </div>
                                <p class="text-muted-foreground">
                                    {{ plan.strategy }}
                                </p>
                                <span
                                    v-if="plan.target_date_display"
                                    class="text-[11px] text-muted-foreground"
                                >
                                    Target review:
                                    {{ plan.target_date_display }}
                                </span>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Right: Referrals & Audit Trail -->
            <div class="flex flex-col gap-6 lg:col-span-5">
                <Card class="border-border/80 shadow-xs">
                    <CardHeader class="border-b border-border/70 pb-4">
                        <CardTitle class="text-base">
                            Linked Referrals ({{ referrals.length }})
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="p-4">
                        <p
                            v-if="referrals.length === 0"
                            class="py-6 text-center text-xs text-muted-foreground"
                        >
                            No inbound or external referrals linked yet.
                        </p>
                        <div v-else class="flex flex-col gap-3">
                            <div
                                v-for="refItem in referrals"
                                :key="refItem.id"
                                class="rounded-xl border border-border/80 p-3 text-xs"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <Badge variant="outline" class="text-[10px]">
                                        {{ refItem.direction_label }}
                                    </Badge>
                                    <Badge variant="secondary" class="text-[10px]">
                                        {{ refItem.status_label }}
                                    </Badge>
                                </div>
                                <p
                                    v-if="refItem.external_agency"
                                    class="mt-1.5 font-semibold text-foreground"
                                >
                                    Agency: {{ refItem.external_agency }}
                                </p>
                                <p class="mt-1 text-muted-foreground">
                                    {{ refItem.observable_reason }}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card class="border-border/80 shadow-xs">
                    <CardHeader class="border-b border-border/70 pb-4">
                        <CardTitle class="flex items-center gap-2 text-base">
                            <History class="size-4 text-primary" />
                            Lifecycle Audit Trail
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="p-4">
                        <div class="flex flex-col gap-3 text-xs">
                            <div
                                v-for="log in statusLogs"
                                :key="log.id"
                                class="border-l-2 border-primary/40 pl-3"
                            >
                                <p class="font-semibold text-foreground">
                                    {{ log.from_label }} &rarr;
                                    {{ log.to_label }}
                                </p>
                                <p v-if="log.note" class="text-muted-foreground">
                                    {{ log.note }}
                                </p>
                                <span class="text-[11px] text-muted-foreground">
                                    {{ log.actor_name }} &bull;
                                    {{ log.created_at_display }}
                                </span>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Log Consultation Session Drawer -->
        <Sheet v-model:open="isSessionDrawerOpen">
            <SheetContent
                side="right"
                class="flex h-full w-full flex-col gap-0 p-0 sm:max-w-xl"
                @open-auto-focus.prevent
            >
                <SheetHeader class="border-b border-border/70 px-6 py-5 pr-12">
                    <SheetTitle>Log Encrypted Consultation Session</SheetTitle>
                    <SheetDescription>
                        Notes are encrypted at rest and restricted exclusively
                        to authorized School Guidance Associates.
                    </SheetDescription>
                </SheetHeader>
                <form
                    class="flex min-h-0 flex-1 flex-col"
                    @submit.prevent="submitSession"
                >
                    <div
                        class="flex flex-1 flex-col gap-4 overflow-y-auto px-6 py-5"
                    >
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div class="flex flex-col gap-2 sm:col-span-2">
                                <Label for="sess-date">Conducted at</Label>
                                <Input
                                    id="sess-date"
                                    v-model="sessionForm.conducted_at"
                                    type="datetime-local"
                                    required
                                />
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="sess-dur">Minutes</Label>
                                <Input
                                    id="sess-dur"
                                    v-model.number="
                                        sessionForm.duration_minutes
                                    "
                                    type="number"
                                    min="10"
                                    max="180"
                                    required
                                />
                            </div>
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="sess-notes">
                                Consultation Notes (Encrypted)
                            </Label>
                            <textarea
                                id="sess-notes"
                                v-model="sessionForm.session_notes"
                                rows="5"
                                required
                                placeholder="Document presenting concerns, coping strengths, and session discussion..."
                                class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                            <InputError
                                :message="sessionForm.errors.session_notes"
                            />
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="sess-assess">
                                Assessment Summary (optional)
                            </Label>
                            <textarea
                                id="sess-assess"
                                v-model="sessionForm.assessment_summary"
                                rows="3"
                                class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="sess-risk">
                                Safety / Risk Observations (optional)
                            </Label>
                            <textarea
                                id="sess-risk"
                                v-model="sessionForm.risk_observations"
                                rows="2"
                                class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                        </div>
                    </div>

                    <SheetFooter
                        class="mt-0 flex-row items-center justify-end gap-2 border-t border-border/70 bg-muted/20 px-6 py-4"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            @click="isSessionDrawerOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="sessionForm.processing"
                        >
                            <Spinner v-if="sessionForm.processing" />
                            Save Encrypted Note
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>

        <!-- Add Intervention Plan Drawer -->
        <Sheet v-model:open="isInterventionDrawerOpen">
            <SheetContent
                side="right"
                class="flex h-full w-full flex-col gap-0 p-0 sm:max-w-lg"
                @open-auto-focus.prevent
            >
                <SheetHeader class="border-b border-border/70 px-6 py-5 pr-12">
                    <SheetTitle>Add Intervention Action Plan</SheetTitle>
                    <SheetDescription>
                        Define concrete support goals and target review dates.
                    </SheetDescription>
                </SheetHeader>
                <form
                    class="flex min-h-0 flex-1 flex-col"
                    @submit.prevent="submitIntervention"
                >
                    <div
                        class="flex flex-1 flex-col gap-4 overflow-y-auto px-6 py-5"
                    >
                        <div class="flex flex-col gap-2">
                            <Label for="int-goal">Intervention Goal</Label>
                            <Input
                                id="int-goal"
                                v-model="interventionForm.goal"
                                required
                                placeholder="e.g., Reduce exam anxiety and improve sleep routine"
                            />
                            <InputError
                                :message="interventionForm.errors.goal"
                            />
                        </div>
                        <div class="flex flex-col gap-2">
                            <Label for="int-strategy">
                                Action Strategy &amp; Support Steps
                            </Label>
                            <textarea
                                id="int-strategy"
                                v-model="interventionForm.strategy"
                                rows="4"
                                required
                                placeholder="Outline weekly coping exercises, parent coordination, and check-ins..."
                                class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                        </div>
                        <div class="flex flex-col gap-2">
                            <Label for="int-date">Target Review Date</Label>
                            <Input
                                id="int-date"
                                v-model="interventionForm.target_date"
                                type="date"
                            />
                        </div>
                    </div>
                    <SheetFooter
                        class="mt-0 flex-row items-center justify-end gap-2 border-t border-border/70 bg-muted/20 px-6 py-4"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            @click="isInterventionDrawerOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="interventionForm.processing"
                        >
                            <Spinner v-if="interventionForm.processing" />
                            Add Plan
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>

        <!-- Outbound External Referral Drawer -->
        <Sheet v-model:open="isReferralDrawerOpen">
            <SheetContent
                side="right"
                class="flex h-full w-full flex-col gap-0 p-0 sm:max-w-lg"
                @open-auto-focus.prevent
            >
                <SheetHeader class="border-b border-border/70 px-6 py-5 pr-12">
                    <SheetTitle>Initiate External Specialist Referral</SheetTitle>
                    <SheetDescription>
                        Log a referral to RHU, DSWD, DepEd Division Psychosocial
                        Unit, or licensed external clinicians.
                    </SheetDescription>
                </SheetHeader>
                <form
                    class="flex min-h-0 flex-1 flex-col"
                    @submit.prevent="submitExternalReferral"
                >
                    <div
                        class="flex flex-1 flex-col gap-4 overflow-y-auto px-6 py-5"
                    >
                        <div class="flex flex-col gap-2">
                            <Label for="ref-agency">
                                Receiving Agency / Specialist
                            </Label>
                            <Input
                                id="ref-agency"
                                v-model="referralForm.external_agency"
                                required
                                placeholder="e.g., Cotabato Provincial RHU Mental Health Unit"
                            />
                            <InputError
                                :message="referralForm.errors.external_agency"
                            />
                        </div>
                        <div class="flex flex-col gap-2">
                            <Label for="ref-reason">
                                Referral Summary / Rationale
                            </Label>
                            <textarea
                                id="ref-reason"
                                v-model="referralForm.observable_reason"
                                rows="4"
                                required
                                class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                        </div>
                    </div>
                    <SheetFooter
                        class="mt-0 flex-row items-center justify-end gap-2 border-t border-border/70 bg-muted/20 px-6 py-4"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            @click="isReferralDrawerOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="referralForm.processing"
                        >
                            <Spinner v-if="referralForm.processing" />
                            Log External Referral
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    </div>
</template>
