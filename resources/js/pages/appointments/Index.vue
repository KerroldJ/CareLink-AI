<script setup lang="ts">
import { Head, router, useForm, useHttp } from '@inertiajs/vue3';
import {
    CalendarCheck2,
    CalendarClock,
    CheckCircle2,
    Clock,
    MapPin,
    Plus,
    Sparkles,
    Ticket,
    XCircle,
} from '@lucide/vue';
import { onMounted, ref, watch } from 'vue';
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
import { Checkbox } from '@/components/ui/checkbox';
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
    index as appointmentsIndex,
    store as storeAppointment,
    suggest as suggestSlots,
} from '@/routes/appointments';
import { update as updateAppointmentStatus } from '@/routes/appointments/status';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Appointments',
                href: appointmentsIndex(),
            },
        ],
    },
});

type AppointmentItem = {
    id: number;
    learner: {
        id: number | null;
        name: string;
        grade_level: string | null;
        section: string | null;
    };
    counselor_name: string;
    starts_at: string;
    ends_at: string;
    date_display: string;
    time_display: string;
    status: string;
    status_label: string;
    appointment_type: string;
    appointment_type_label: string;
    mode: string;
    mode_label: string;
    location: string;
    slot_rationale: string | null;
    excuse_pass_code: string;
    adviser_notified: boolean;
};

type SuggestedSlot = {
    starts_at: string;
    ends_at: string;
    starts_at_input: string;
    ends_at_input: string;
    display_label: string;
    day_label: string;
    time_range: string;
    conflict_score: number;
    rationale: string;
    overlaps_subject: string | null;
    is_core_override: boolean;
};

type Props = {
    appointments: Paginated<AppointmentItem>;
    learners: { id: number; name: string; grade_section: string }[];
    filters: { status: string };
    prefill: {
        learner_id: string;
        submission_id: string;
        priority: string;
    };
    stats: {
        upcoming: number;
        completed: number;
        total: number;
    };
    canManageAppointments: boolean;
    isLearnerView: boolean;
};

const props = defineProps<Props>();

const statusFilter = ref(props.filters.status || 'upcoming');

watch(statusFilter, (val) => {
    router.get(
        appointmentsIndex().url,
        { status: val },
        { preserveState: true, preserveScroll: true, replace: true },
    );
});

// Conflict-Free Auto-Scheduler Drawer
const isScheduleDrawerOpen = ref(false);
const suggestedSlots = ref<SuggestedSlot[]>([]);
const hasSearchedSlots = ref(false);

const slotHttp = useHttp({
    learner_id: '',
    priority_level: 'moderate',
    duration_minutes: 45,
    allow_core_override: false,
});

const appointmentForm = useForm({
    learner_id: '',
    screening_submission_id: '',
    starts_at: '',
    ends_at: '',
    appointment_type: 'initial',
    mode: 'in_person',
    location: 'School Guidance Office',
    slot_rationale: '',
});

function openScheduler(
    learnerId = '',
    submissionId = '',
    priority = 'moderate',
): void {
    appointmentForm.clearErrors();
    appointmentForm.reset();
    appointmentForm.learner_id = learnerId;
    appointmentForm.screening_submission_id = submissionId;
    appointmentForm.appointment_type =
        priority === 'high_urgent' ? 'emergency' : 'initial';
    slotHttp.learner_id = learnerId;
    slotHttp.priority_level = priority || 'moderate';
    slotHttp.duration_minutes = 45;
    slotHttp.allow_core_override = false;
    suggestedSlots.value = [];
    hasSearchedSlots.value = false;
    isScheduleDrawerOpen.value = true;

    if (learnerId) {
        findConflictFreeSlots();
    }
}

function findConflictFreeSlots(): void {
    if (!appointmentForm.learner_id) {
        return;
    }

    slotHttp.learner_id = appointmentForm.learner_id;
    slotHttp.post(suggestSlots().url, {
        onSuccess: (response: unknown) => {
            const payload = response as { slots?: SuggestedSlot[] };
            suggestedSlots.value = payload.slots ?? [];
            hasSearchedSlots.value = true;

            if (suggestedSlots.value.length > 0) {
                selectSlot(suggestedSlots.value[0]);
            }
        },
    });
}

function selectSlot(slot: SuggestedSlot): void {
    appointmentForm.starts_at = slot.starts_at_input;
    appointmentForm.ends_at = slot.ends_at_input;
    appointmentForm.slot_rationale = slot.rationale;
}

function submitAppointment(): void {
    appointmentForm.post(storeAppointment().url, {
        preserveScroll: true,
        onSuccess: () => {
            isScheduleDrawerOpen.value = false;
        },
    });
}

function changeStatus(id: number, status: string): void {
    router.patch(
        updateAppointmentStatus(id).url,
        { status },
        { preserveScroll: true },
    );
}

function statusBadgeClass(status: string): string {
    switch (status) {
        case 'completed':
            return 'border-emerald-500/30 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300';
        case 'cancelled':
        case 'no_show':
            return 'border-destructive/30 bg-destructive/10 text-destructive';
        default:
            return 'border-primary/30 bg-primary/10 text-primary';
    }
}

onMounted(() => {
    if (props.canManageAppointments && props.prefill.learner_id) {
        openScheduler(
            props.prefill.learner_id,
            props.prefill.submission_id,
            props.prefill.priority,
        );
    }
});
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Guidance Appointments" />

        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    {{
                        isLearnerView
                            ? 'My Guidance Appointments'
                            : 'Guidance Appointments'
                    }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{
                        canManageAppointments
                            ? 'Auto-schedule conflict-free sessions across learner class timetables, school exams, and your availability.'
                            : isLearnerView
                              ? 'View your system-assigned guidance appointments and approved class excuse pass codes.'
                              : 'Anonymized campus appointment utilization overview.'
                    }}
                </p>
            </div>
            <Button
                v-if="canManageAppointments"
                class="w-fit gap-2 shadow-xs"
                @click="openScheduler()"
            >
                <Plus class="size-4" />
                Auto-Schedule Session
            </Button>
        </div>

        <!-- Summary KPI Cards -->
        <div class="grid gap-4 sm:grid-cols-3">
            <Card class="border-border/80 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Upcoming Sessions
                    </CardTitle>
                    <CalendarClock class="size-4 text-primary" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.upcoming }}</div>
                    <p class="text-xs text-muted-foreground">
                        Scheduled &amp; active sessions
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
                        Completed
                    </CardTitle>
                    <CalendarCheck2 class="size-4 text-emerald-500" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.completed }}</div>
                    <p class="text-xs text-muted-foreground">
                        Finished consultations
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
                        Total Appointments
                    </CardTitle>
                    <Clock class="size-4 text-sky-500" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">{{ stats.total }}</div>
                    <p class="text-xs text-muted-foreground">
                        All recorded sessions
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Appointments List -->
        <Card class="border-border/80 shadow-xs">
            <CardHeader
                class="flex flex-col gap-3 border-b border-border/70 pb-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <CardTitle class="text-base">
                        Scheduled Guidance Sessions
                    </CardTitle>
                    <CardDescription>
                        Each scheduled session automatically generates a
                        non-confidential Class Excuse Pass.
                    </CardDescription>
                </div>
                <Select v-model="statusFilter">
                    <SelectTrigger class="h-9 w-44">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="upcoming">Upcoming</SelectItem>
                        <SelectItem value="completed">Completed</SelectItem>
                        <SelectItem value="cancelled">Cancelled</SelectItem>
                        <SelectItem value="all">All statuses</SelectItem>
                    </SelectContent>
                </Select>
            </CardHeader>
            <CardContent class="p-4 sm:p-5">
                <p
                    v-if="appointments.data.length === 0"
                    class="py-12 text-center text-xs text-muted-foreground"
                >
                    No appointments found for this filter.
                </p>
                <div v-else class="flex flex-col gap-3">
                    <div
                        v-for="item in appointments.data"
                        :key="item.id"
                        class="flex flex-col gap-3 rounded-xl border border-border/80 bg-card p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex flex-col gap-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="text-sm font-semibold text-foreground"
                                >
                                    {{ item.learner.name }}
                                </span>
                                <Badge
                                    variant="outline"
                                    :class="statusBadgeClass(item.status)"
                                >
                                    {{ item.status_label }}
                                </Badge>
                                <Badge variant="secondary" class="text-[11px]">
                                    {{ item.appointment_type_label }}
                                </Badge>
                                <Badge
                                    variant="outline"
                                    class="gap-1 font-mono text-[11px]"
                                >
                                    <Ticket class="size-3 text-primary" />
                                    {{ item.excuse_pass_code }}
                                </Badge>
                            </div>
                            <div
                                class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground"
                            >
                                <span class="font-medium text-foreground">
                                    {{ item.date_display }} &bull;
                                    {{ item.time_display }}
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <MapPin class="size-3" />
                                    {{ item.location }}
                                </span>
                                <span v-if="item.learner.grade_level">
                                    &bull; {{ item.learner.grade_level }}
                                    {{
                                        item.learner.section
                                            ? `· ${item.learner.section}`
                                            : ''
                                    }}
                                </span>
                            </div>
                            <p
                                v-if="item.slot_rationale"
                                class="flex items-center gap-1 text-xs text-primary"
                            >
                                <Sparkles class="size-3 shrink-0" />
                                {{ item.slot_rationale }}
                            </p>
                        </div>

                        <div
                            v-if="
                                canManageAppointments &&
                                ['scheduled', 'confirmed', 'rescheduled'].includes(
                                    item.status,
                                )
                            "
                            class="flex shrink-0 flex-wrap items-center gap-2"
                        >
                            <Button
                                size="sm"
                                variant="outline"
                                class="gap-1 text-emerald-700 dark:text-emerald-300"
                                @click="changeStatus(item.id, 'completed')"
                            >
                                <CheckCircle2 class="size-3.5" />
                                Complete
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                class="gap-1 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                @click="changeStatus(item.id, 'cancelled')"
                            >
                                <XCircle class="size-3.5" />
                                Cancel
                            </Button>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Right-Side Auto-Scheduler Drawer -->
        <Sheet v-model:open="isScheduleDrawerOpen">
            <SheetContent
                side="right"
                class="flex h-full w-full flex-col gap-0 p-0 sm:max-w-xl"
                @open-auto-focus.prevent
            >
                <SheetHeader
                    class="border-b border-border/70 px-6 py-5 pr-12"
                >
                    <SheetTitle>
                        Intelligent Conflict-Free Scheduler
                    </SheetTitle>
                    <SheetDescription>
                        Finds open slots that avoid core academic classes,
                        campus exams, and calendar conflicts.
                    </SheetDescription>
                </SheetHeader>

                <form
                    class="flex min-h-0 flex-1 flex-col"
                    @submit.prevent="submitAppointment"
                >
                    <div
                        class="flex flex-1 flex-col gap-5 overflow-y-auto px-6 py-5"
                    >
                        <div class="flex flex-col gap-2">
                            <Label>Learner</Label>
                            <Select v-model="appointmentForm.learner_id">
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
                            <InputError
                                :message="appointmentForm.errors.learner_id"
                            />
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <Label>Urgency / Priority SLA</Label>
                                <Select v-model="slotHttp.priority_level">
                                    <SelectTrigger class="h-10 w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="high_urgent">
                                            High / Urgent (24–48h)
                                        </SelectItem>
                                        <SelectItem value="moderate">
                                            Moderate (3–5 school days)
                                        </SelectItem>
                                        <SelectItem value="low">
                                            Low (Within 10 school days)
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div class="flex flex-col gap-2">
                                <Label>Session type</Label>
                                <Select
                                    v-model="appointmentForm.appointment_type"
                                >
                                    <SelectTrigger class="h-10 w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="initial">
                                            Initial Consultation
                                        </SelectItem>
                                        <SelectItem value="follow_up">
                                            Follow-Up Session
                                        </SelectItem>
                                        <SelectItem value="emergency">
                                            Urgent / Emergency Support
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div
                            v-if="slotHttp.priority_level === 'high_urgent'"
                            class="flex items-center gap-2.5"
                        >
                            <Checkbox
                                id="allow-core-override"
                                :model-value="slotHttp.allow_core_override"
                                @update:model-value="
                                    (val) =>
                                        (slotHttp.allow_core_override =
                                            Boolean(val))
                                "
                            />
                            <Label
                                for="allow-core-override"
                                class="text-xs font-normal text-muted-foreground"
                            >
                                Allow urgent override of core subject periods if
                                no vacant slot exists
                            </Label>
                        </div>

                        <Button
                            type="button"
                            variant="secondary"
                            class="w-full gap-1.5"
                            :disabled="
                                !appointmentForm.learner_id ||
                                slotHttp.processing
                            "
                            @click="findConflictFreeSlots"
                        >
                            <Spinner v-if="slotHttp.processing" />
                            <Sparkles v-else class="size-4 text-primary" />
                            Find Conflict-Free Slots
                        </Button>

                        <!-- Suggested Slots -->
                        <div v-if="hasSearchedSlots" class="flex flex-col gap-2">
                            <Label class="text-xs uppercase text-muted-foreground">
                                Top Recommended Slots
                            </Label>
                            <p
                                v-if="suggestedSlots.length === 0"
                                class="rounded-xl border border-dashed border-border p-4 text-center text-xs text-muted-foreground"
                            >
                                No conflict-free slots matched your weekly
                                availability. Verify your availability windows
                                or select a custom time below.
                            </p>
                            <button
                                v-for="(slot, idx) in suggestedSlots"
                                :key="idx"
                                type="button"
                                class="flex flex-col gap-1 rounded-xl border p-3 text-left text-xs transition-all"
                                :class="
                                    appointmentForm.starts_at ===
                                    slot.starts_at_input
                                        ? 'border-primary bg-primary/8 ring-1 ring-primary/30'
                                        : 'border-border hover:border-primary/40 hover:bg-muted/30'
                                "
                                @click="selectSlot(slot)"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span class="font-semibold text-foreground">
                                        {{ slot.display_label }}
                                    </span>
                                    <Badge
                                        variant="secondary"
                                        class="text-[10px]"
                                    >
                                        {{
                                            slot.conflict_score === 0
                                                ? 'Zero Conflict'
                                                : slot.is_core_override
                                                  ? 'Urgent Override'
                                                  : 'Flexible Period'
                                        }}
                                    </Badge>
                                </div>
                                <span class="text-muted-foreground">
                                    {{ slot.rationale }}
                                </span>
                            </button>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <Label for="appt-start">Starts at</Label>
                                <Input
                                    id="appt-start"
                                    v-model="appointmentForm.starts_at"
                                    type="datetime-local"
                                    required
                                />
                                <InputError
                                    :message="appointmentForm.errors.starts_at"
                                />
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="appt-end">Ends at</Label>
                                <Input
                                    id="appt-end"
                                    v-model="appointmentForm.ends_at"
                                    type="datetime-local"
                                    required
                                />
                                <InputError
                                    :message="appointmentForm.errors.ends_at"
                                />
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <Label>Mode</Label>
                                <Select v-model="appointmentForm.mode">
                                    <SelectTrigger class="h-10 w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="in_person">
                                            In-Person
                                        </SelectItem>
                                        <SelectItem value="online">
                                            Online
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div class="flex flex-col gap-2">
                                <Label for="appt-location">Location / Link</Label>
                                <Input
                                    id="appt-location"
                                    v-model="appointmentForm.location"
                                    required
                                />
                            </div>
                        </div>
                    </div>

                    <SheetFooter
                        class="mt-0 flex-row items-center justify-end gap-2 border-t border-border/70 bg-muted/20 px-6 py-4"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            @click="isScheduleDrawerOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="appointmentForm.processing"
                        >
                            <Spinner v-if="appointmentForm.processing" />
                            Confirm &amp; Notify
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    </div>
</template>
