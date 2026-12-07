<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CalendarDays,
    Clock,
    Pencil,
    Plus,
    ShieldAlert,
    Trash2,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import {
    destroy as destroyClassSchedule,
    store as storeClassSchedule,
    update as updateClassSchedule,
} from '@/routes/class-schedules';
import { index as schedulesIndex } from '@/routes/schedules';
import {
    destroy as destroySchoolActivity,
    store as storeSchoolActivity,
    update as updateSchoolActivity,
} from '@/routes/school-activities';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Timetables & Activities',
                href: schedulesIndex(),
            },
        ],
    },
});

type GradeOption = {
    id: number;
    name: string;
    school_level_label: string;
    sections: { id: number; name: string }[];
};

type ScheduleBlock = {
    id: number;
    section_id: number;
    day_of_week: number;
    start_time: string;
    end_time: string;
    subject_name: string;
    teacher_name: string | null;
    is_core_subject: boolean;
};

type ActivityItem = {
    id: number;
    grade_level_id: number | null;
    grade_level_name: string | null;
    section_id: number | null;
    section_name: string | null;
    title: string;
    activity_type: string;
    activity_type_label: string;
    description: string | null;
    starts_at: string;
    ends_at: string;
    starts_at_display: string;
    ends_at_display: string;
    blocks_counseling: boolean;
};

type Props = {
    gradeLevels: GradeOption[];
    selectedSectionId: string;
    schedules: ScheduleBlock[];
    activities: ActivityItem[];
    activityTypeOptions: { value: string; label: string }[];
    stats: {
        total_blocks: number;
        core_blocks: number;
        blocking_activities: number;
    };
};

const props = defineProps<Props>();

const sectionFilter = ref(props.selectedSectionId);

const sectionOptions = computed(() =>
    props.gradeLevels.flatMap((grade) =>
        grade.sections.map((section) => ({
            id: String(section.id),
            label: `${grade.name} · ${section.name}`,
        })),
    ),
);

watch(sectionFilter, (next) => {
    if (!next) {
        return;
    }

    router.get(
        schedulesIndex().url,
        { section_id: next },
        { preserveState: true, preserveScroll: true, replace: true },
    );
});

const dayNames: Record<number, string> = {
    1: 'Monday',
    2: 'Tuesday',
    3: 'Wednesday',
    4: 'Thursday',
    5: 'Friday',
};

const schedulesByDay = computed(() => {
    const map: Record<number, ScheduleBlock[]> = {
        1: [],
        2: [],
        3: [],
        4: [],
        5: [],
    };

    for (const item of props.schedules) {
        map[item.day_of_week]?.push(item);
    }

    return map;
});

// Class Schedule Dialog
const isScheduleDialogOpen = ref(false);
const editingSchedule = ref<ScheduleBlock | null>(null);
const scheduleForm = useForm({
    section_id: props.selectedSectionId,
    day_of_week: '1',
    start_time: '08:00',
    end_time: '09:00',
    subject_name: '',
    teacher_name: '',
    is_core_subject: true,
});

function openCreateSchedule(day = 1): void {
    editingSchedule.value = null;
    scheduleForm.clearErrors();
    scheduleForm.defaults({
        section_id: sectionFilter.value,
        day_of_week: String(day),
        start_time: '08:00',
        end_time: '09:00',
        subject_name: '',
        teacher_name: '',
        is_core_subject: true,
    });
    scheduleForm.reset();
    isScheduleDialogOpen.value = true;
}

function openEditSchedule(block: ScheduleBlock): void {
    editingSchedule.value = block;
    scheduleForm.clearErrors();
    scheduleForm.defaults({
        section_id: String(block.section_id),
        day_of_week: String(block.day_of_week),
        start_time: block.start_time,
        end_time: block.end_time,
        subject_name: block.subject_name,
        teacher_name: block.teacher_name ?? '',
        is_core_subject: block.is_core_subject,
    });
    scheduleForm.reset();
    isScheduleDialogOpen.value = true;
}

function submitSchedule(): void {
    if (editingSchedule.value) {
        scheduleForm.put(updateClassSchedule(editingSchedule.value.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                isScheduleDialogOpen.value = false;
            },
        });

        return;
    }

    scheduleForm.post(storeClassSchedule().url, {
        preserveScroll: true,
        onSuccess: () => {
            isScheduleDialogOpen.value = false;
        },
    });
}

function deleteSchedule(block: ScheduleBlock): void {
    router.delete(destroyClassSchedule(block.id).url, { preserveScroll: true });
}

// School Activity Dialog
const isActivityDialogOpen = ref(false);
const editingActivity = ref<ActivityItem | null>(null);
const activityForm = useForm({
    grade_level_id: 'all',
    title: '',
    activity_type: 'exam',
    description: '',
    starts_at: '',
    ends_at: '',
    blocks_counseling: true,
});

function openCreateActivity(): void {
    editingActivity.value = null;
    activityForm.clearErrors();
    activityForm.defaults({
        grade_level_id: 'all',
        title: '',
        activity_type: 'exam',
        description: '',
        starts_at: '',
        ends_at: '',
        blocks_counseling: true,
    });
    activityForm.reset();
    isActivityDialogOpen.value = true;
}

function openEditActivity(activity: ActivityItem): void {
    editingActivity.value = activity;
    activityForm.clearErrors();
    activityForm.defaults({
        grade_level_id: activity.grade_level_id
            ? String(activity.grade_level_id)
            : 'all',
        title: activity.title,
        activity_type: activity.activity_type,
        description: activity.description ?? '',
        starts_at: activity.starts_at,
        ends_at: activity.ends_at,
        blocks_counseling: activity.blocks_counseling,
    });
    activityForm.reset();
    isActivityDialogOpen.value = true;
}

function submitActivity(): void {
    const transform = (data: {
        grade_level_id: string;
        title: string;
        activity_type: string;
        description: string;
        starts_at: string;
        ends_at: string;
        blocks_counseling: boolean;
    }) => ({
        ...data,
        grade_level_id:
            data.grade_level_id === 'all' ? '' : data.grade_level_id,
    });

    if (editingActivity.value) {
        activityForm
            .transform(transform)
            .put(updateSchoolActivity(editingActivity.value.id).url, {
                preserveScroll: true,
                onSuccess: () => {
                    isActivityDialogOpen.value = false;
                },
            });

        return;
    }

    activityForm.transform(transform).post(storeSchoolActivity().url, {
        preserveScroll: true,
        onSuccess: () => {
            isActivityDialogOpen.value = false;
        },
    });
}

function deleteActivity(activity: ActivityItem): void {
    router.delete(destroySchoolActivity(activity.id).url, {
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Timetables & School Activities" />

        <!-- Page Header -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    Timetables &amp; School Activities
                </h1>
                <p class="text-sm text-muted-foreground">
                    Configure section class schedules and campus-wide
                    examinations/events for conflict-free counseling
                    appointments.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    class="gap-1.5"
                    @click="openCreateActivity"
                >
                    <Plus class="size-4" />
                    Add Activity / Exam
                </Button>
                <Button
                    size="sm"
                    class="gap-1.5 shadow-xs"
                    :disabled="!sectionFilter"
                    @click="openCreateSchedule(1)"
                >
                    <Plus class="size-4" />
                    Add Class Period
                </Button>
            </div>
        </div>

        <!-- KPI Summary -->
        <div class="grid gap-4 sm:grid-cols-3">
            <Card class="border-border/80 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Timetable Periods
                    </CardTitle>
                    <Clock class="size-4 text-primary" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ stats.total_blocks }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Configured across campus sections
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
                        Protected Core Periods
                    </CardTitle>
                    <ShieldAlert class="size-4 text-amber-500" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ stats.core_blocks }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Avoided during automated scheduling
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
                        Blocking Activities
                    </CardTitle>
                    <CalendarDays class="size-4 text-sky-500" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ stats.blocking_activities }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Upcoming exams &amp; school-wide events
                    </p>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Section Timetable -->
            <Card class="border-border/80 shadow-xs lg:col-span-7">
                <CardHeader
                    class="flex flex-col gap-3 border-b border-border/70 pb-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <CardTitle class="text-base">
                            Section Class Timetable
                        </CardTitle>
                        <CardDescription>
                            Select a section to view or edit Monday–Friday
                            subjects.
                        </CardDescription>
                    </div>
                    <Select v-model="sectionFilter">
                        <SelectTrigger class="h-9 w-56">
                            <SelectValue placeholder="Select a section" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="option in sectionOptions"
                                :key="option.id"
                                :value="option.id"
                            >
                                {{ option.label }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </CardHeader>
                <CardContent class="p-4 sm:p-5">
                    <div
                        v-if="sectionOptions.length === 0"
                        class="py-10 text-center text-xs text-muted-foreground"
                    >
                        Create grade levels and sections first before adding
                        class schedules.
                    </div>
                    <div v-else class="flex flex-col gap-3.5">
                        <div
                            v-for="day in [1, 2, 3, 4, 5]"
                            :key="day"
                            class="rounded-xl border border-border/75 p-3.5"
                        >
                            <div
                                class="mb-2 flex items-center justify-between gap-2"
                            >
                                <span
                                    class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                                >
                                    {{ dayNames[day] }}
                                </span>
                                <button
                                    type="button"
                                    class="text-xs font-medium text-primary hover:underline"
                                    @click="openCreateSchedule(day)"
                                >
                                    + Add period
                                </button>
                            </div>
                            <p
                                v-if="schedulesByDay[day].length === 0"
                                class="text-xs text-muted-foreground"
                            >
                                No classes configured.
                            </p>
                            <div v-else class="flex flex-col gap-2">
                                <div
                                    v-for="block in schedulesByDay[day]"
                                    :key="block.id"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-muted/30 px-3 py-2 text-xs"
                                >
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono font-medium">
                                            {{ block.start_time }}–{{
                                                block.end_time
                                            }}
                                        </span>
                                        <span
                                            class="font-semibold text-foreground"
                                        >
                                            {{ block.subject_name }}
                                        </span>
                                        <Badge
                                            :variant="
                                                block.is_core_subject
                                                    ? 'default'
                                                    : 'secondary'
                                            "
                                            class="text-[10px]"
                                        >
                                            {{
                                                block.is_core_subject
                                                    ? 'Core'
                                                    : 'Flexible'
                                            }}
                                        </Badge>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="size-7"
                                            @click="openEditSchedule(block)"
                                        >
                                            <Pencil class="size-3.5" />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="size-7 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                            @click="deleteSchedule(block)"
                                        >
                                            <Trash2 class="size-3.5" />
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- School Activities -->
            <Card class="border-border/80 shadow-xs lg:col-span-5">
                <CardHeader class="border-b border-border/70 pb-4">
                    <CardTitle class="text-base">
                        School Activities &amp; Exam Windows
                    </CardTitle>
                    <CardDescription>
                        Blocking activities prevent automated scheduling during
                        examinations or campus assemblies.
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-4">
                    <p
                        v-if="activities.length === 0"
                        class="py-10 text-center text-xs text-muted-foreground"
                    >
                        No school activities recorded yet.
                    </p>
                    <div v-else class="flex flex-col gap-3">
                        <div
                            v-for="activity in activities"
                            :key="activity.id"
                            class="rounded-xl border border-border/80 p-3.5 text-xs"
                        >
                            <div
                                class="flex items-start justify-between gap-2"
                            >
                                <div class="flex flex-col gap-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="text-sm font-semibold text-foreground"
                                        >
                                            {{ activity.title }}
                                        </span>
                                        <Badge
                                            variant="outline"
                                            class="text-[10px]"
                                        >
                                            {{ activity.activity_type_label }}
                                        </Badge>
                                    </div>
                                    <span class="text-muted-foreground">
                                        {{ activity.starts_at_display }} &rarr;
                                        {{ activity.ends_at_display }}
                                    </span>
                                    <span class="text-muted-foreground">
                                        Scope:
                                        {{
                                            activity.grade_level_name ??
                                            'All campus grade levels'
                                        }}
                                        &bull;
                                        {{
                                            activity.blocks_counseling
                                                ? 'Blocks counseling'
                                                : 'Non-blocking'
                                        }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-1">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="size-7"
                                        @click="openEditActivity(activity)"
                                    >
                                        <Pencil class="size-3.5" />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="size-7 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                        @click="deleteActivity(activity)"
                                    >
                                        <Trash2 class="size-3.5" />
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Add / Edit Class Period Dialog -->
        <Dialog v-model:open="isScheduleDialogOpen">
            <DialogContent class="sm:max-w-md" @open-auto-focus.prevent>
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingSchedule
                                ? 'Edit Class Period'
                                : 'Add Class Period'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        Mark core subjects (Math, Science, English, Filipino) so
                        counseling appointments never interrupt them.
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="flex flex-col gap-4 pt-1"
                    @submit.prevent="submitSchedule"
                >
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-2">
                            <Label>Day of week</Label>
                            <Select v-model="scheduleForm.day_of_week">
                                <SelectTrigger class="h-10 w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="1">Monday</SelectItem>
                                    <SelectItem value="2">Tuesday</SelectItem>
                                    <SelectItem value="3">Wednesday</SelectItem>
                                    <SelectItem value="4">Thursday</SelectItem>
                                    <SelectItem value="5">Friday</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="sched-subject">Subject name</Label>
                            <Input
                                id="sched-subject"
                                v-model="scheduleForm.subject_name"
                                required
                                placeholder="e.g., Mathematics 10"
                            />
                            <InputError
                                :message="scheduleForm.errors.subject_name"
                            />
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-2">
                            <Label for="sched-start">Start time</Label>
                            <Input
                                id="sched-start"
                                v-model="scheduleForm.start_time"
                                type="time"
                                required
                            />
                            <InputError
                                :message="scheduleForm.errors.start_time"
                            />
                        </div>
                        <div class="flex flex-col gap-2">
                            <Label for="sched-end">End time</Label>
                            <Input
                                id="sched-end"
                                v-model="scheduleForm.end_time"
                                type="time"
                                required
                            />
                            <InputError
                                :message="scheduleForm.errors.end_time"
                            />
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <Label for="sched-teacher">
                            Subject teacher (optional)
                        </Label>
                        <Input
                            id="sched-teacher"
                            v-model="scheduleForm.teacher_name"
                            placeholder="e.g., Mr. Santos"
                        />
                    </div>

                    <div class="flex items-center gap-2.5">
                        <Checkbox
                            id="sched-core"
                            :model-value="scheduleForm.is_core_subject"
                            @update:model-value="
                                (val) =>
                                    (scheduleForm.is_core_subject =
                                        Boolean(val))
                            "
                        />
                        <Label for="sched-core" class="text-sm font-normal">
                            Core academic subject (protected from counseling
                            slots)
                        </Label>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isScheduleDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="scheduleForm.processing"
                        >
                            <Spinner v-if="scheduleForm.processing" />
                            Save period
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Add / Edit School Activity Dialog -->
        <Dialog v-model:open="isActivityDialogOpen">
            <DialogContent class="sm:max-w-md" @open-auto-focus.prevent>
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingActivity
                                ? 'Edit School Activity'
                                : 'Add School Activity / Exam'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        Define examination blocks, assemblies, or holidays for
                        this campus.
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="flex flex-col gap-4 pt-1"
                    @submit.prevent="submitActivity"
                >
                    <div class="flex flex-col gap-2">
                        <Label for="act-title">Activity title</Label>
                        <Input
                            id="act-title"
                            v-model="activityForm.title"
                            required
                            placeholder="e.g., 2nd Quarterly Examination"
                        />
                        <InputError :message="activityForm.errors.title" />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-2">
                            <Label>Activity type</Label>
                            <Select v-model="activityForm.activity_type">
                                <SelectTrigger class="h-10 w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="option in activityTypeOptions"
                                        :key="option.value"
                                        :value="option.value"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label>Grade scope</Label>
                            <Select v-model="activityForm.grade_level_id">
                                <SelectTrigger class="h-10 w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        All campus grades
                                    </SelectItem>
                                    <SelectItem
                                        v-for="grade in gradeLevels"
                                        :key="grade.id"
                                        :value="String(grade.id)"
                                    >
                                        {{ grade.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-2">
                            <Label for="act-start">Starts at</Label>
                            <Input
                                id="act-start"
                                v-model="activityForm.starts_at"
                                type="datetime-local"
                                required
                            />
                            <InputError
                                :message="activityForm.errors.starts_at"
                            />
                        </div>
                        <div class="flex flex-col gap-2">
                            <Label for="act-end">Ends at</Label>
                            <Input
                                id="act-end"
                                v-model="activityForm.ends_at"
                                type="datetime-local"
                                required
                            />
                            <InputError
                                :message="activityForm.errors.ends_at"
                            />
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <Checkbox
                            id="act-blocks"
                            :model-value="activityForm.blocks_counseling"
                            @update:model-value="
                                (val) =>
                                    (activityForm.blocks_counseling =
                                        Boolean(val))
                            "
                        />
                        <Label for="act-blocks" class="text-sm font-normal">
                            Block automated counseling appointments during this
                            activity
                        </Label>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isActivityDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="activityForm.processing"
                        >
                            <Spinner v-if="activityForm.processing" />
                            Save activity
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
