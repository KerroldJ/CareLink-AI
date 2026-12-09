<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Calendar as CalendarIcon,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    LayoutGrid,
    List,
    Pencil,
    Plus,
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
const activeTab = ref<'timetable' | 'activities'>('timetable');
const timetableView = ref<'calendar' | 'list'>('calendar');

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

const weekdays = [
    { value: 1, name: 'Monday', short: 'MON' },
    { value: 2, name: 'Tuesday', short: 'TUE' },
    { value: 3, name: 'Wednesday', short: 'WED' },
    { value: 4, name: 'Thursday', short: 'THU' },
    { value: 5, name: 'Friday', short: 'FRI' },
] as const;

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

// Weekly Calendar Time Grid helpers
const HOUR_HEIGHT = 68; // pixels per hour

function parseMinutes(hhmm: string): number {
    const [rawH, rawM] = hhmm.split(':');
    const h = Number.parseInt(rawH ?? '0', 10);
    const m = Number.parseInt(rawM ?? '0', 10);

    return h * 60 + m;
}

function formatHourLabel(hour24: number): string {
    const period = hour24 >= 12 ? 'PM' : 'AM';
    const hour12 = hour24 % 12 === 0 ? 12 : hour24 % 12;

    return `${hour12}:00 ${period}`;
}

function formatTimeRange12(start: string, end: string): string {
    const formatOne = (hhmm: string): string => {
        const mins = parseMinutes(hhmm);
        const h = Math.floor(mins / 60);
        const m = mins % 60;
        const period = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 === 0 ? 12 : h % 12;

        return `${h12}:${String(m).padStart(2, '0')} ${period}`;
    };

    return `${formatOne(start)} – ${formatOne(end)}`;
}

const gridStartHour = computed(() => {
    let minHour = 7;

    for (const block of props.schedules) {
        const startHour = Math.floor(parseMinutes(block.start_time) / 60);

        if (startHour < minHour) {
            minHour = Math.max(6, startHour);
        }
    }

    return minHour;
});

const gridEndHour = computed(() => {
    let maxHour = 17;

    for (const block of props.schedules) {
        const endHour = Math.ceil(parseMinutes(block.end_time) / 60);

        if (endHour > maxHour) {
            maxHour = Math.min(21, endHour);
        }
    }

    return maxHour;
});

const gridHours = computed<number[]>(() => {
    const hours: number[] = [];

    for (let h = gridStartHour.value; h < gridEndHour.value; h++) {
        hours.push(h);
    }

    return hours;
});

const gridTotalHeight = computed(() => gridHours.value.length * HOUR_HEIGHT);

function getBlockStyle(block: ScheduleBlock): Record<string, string> {
    const startMins = parseMinutes(block.start_time);
    const endMins = parseMinutes(block.end_time);
    const gridOriginMins = gridStartHour.value * 60;
    const durationMins = Math.max(30, endMins - startMins);

    const topPx = ((startMins - gridOriginMins) / 60) * HOUR_HEIGHT + 2;
    const heightPx = Math.max(36, (durationMins / 60) * HOUR_HEIGHT - 4);

    return {
        top: `${topPx}px`,
        height: `${heightPx}px`,
    };
}

// Monthly School Activities Calendar
const today = new Date();
const todayKey = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

const initialCalendarDate = (() => {
    if (props.activities.length > 0) {
        const firstDate = props.activities[0].starts_at.slice(0, 10);
        const [y, m] = firstDate.split('-').map((n) => Number.parseInt(n, 10));

        if (!Number.isNaN(y) && !Number.isNaN(m)) {
            return new Date(y, m - 1, 1);
        }
    }

    return new Date(today.getFullYear(), today.getMonth(), 1);
})();

const calendarYear = ref(initialCalendarDate.getFullYear());
const calendarMonth = ref(initialCalendarDate.getMonth()); // 0-indexed

const calendarMonthLabel = computed(() =>
    new Date(calendarYear.value, calendarMonth.value, 1).toLocaleDateString(
        'en-US',
        { month: 'long', year: 'numeric' },
    ),
);

function prevMonth(): void {
    if (calendarMonth.value === 0) {
        calendarMonth.value = 11;
        calendarYear.value -= 1;
    } else {
        calendarMonth.value -= 1;
    }
}

function nextMonth(): void {
    if (calendarMonth.value === 11) {
        calendarMonth.value = 0;
        calendarYear.value += 1;
    } else {
        calendarMonth.value += 1;
    }
}

function goToToday(): void {
    calendarYear.value = today.getFullYear();
    calendarMonth.value = today.getMonth();
}

type CalendarCell = {
    dateKey: string;
    dayNumber: number;
    isCurrentMonth: boolean;
    isToday: boolean;
    activities: ActivityItem[];
};

const monthCalendarCells = computed<CalendarCell[]>(() => {
    const year = calendarYear.value;
    const month = calendarMonth.value;
    const firstDayOfMonth = new Date(year, month, 1);
    const startWeekday = firstDayOfMonth.getDay(); // 0 (Sun) - 6 (Sat)
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const daysInPrevMonth = new Date(year, month, 0).getDate();

    const cells: CalendarCell[] = [];

    const makeDateKey = (y: number, mZeroBased: number, d: number): string => {
        const dt = new Date(y, mZeroBased, d);

        return `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
    };

    const activitiesForDate = (dateKey: string): ActivityItem[] =>
        props.activities.filter((activity) => {
            const startKey = activity.starts_at.slice(0, 10);
            const endKey = activity.ends_at.slice(0, 10);

            return dateKey >= startKey && dateKey <= endKey;
        });

    for (let i = startWeekday - 1; i >= 0; i--) {
        const dayNum = daysInPrevMonth - i;
        const key = makeDateKey(year, month - 1, dayNum);
        cells.push({
            dateKey: key,
            dayNumber: dayNum,
            isCurrentMonth: false,
            isToday: key === todayKey,
            activities: activitiesForDate(key),
        });
    }

    for (let d = 1; d <= daysInMonth; d++) {
        const key = makeDateKey(year, month, d);
        cells.push({
            dateKey: key,
            dayNumber: d,
            isCurrentMonth: true,
            isToday: key === todayKey,
            activities: activitiesForDate(key),
        });
    }

    const remaining = (7 - (cells.length % 7)) % 7;

    for (let d = 1; d <= remaining; d++) {
        const key = makeDateKey(year, month + 1, d);
        cells.push({
            dateKey: key,
            dayNumber: d,
            isCurrentMonth: false,
            isToday: key === todayKey,
            activities: activitiesForDate(key),
        });
    }

    return cells;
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

function openCreateSchedule(day = 1, startHour?: number): void {
    editingSchedule.value = null;
    scheduleForm.clearErrors();

    const start =
        startHour !== undefined
            ? `${String(startHour).padStart(2, '0')}:00`
            : '08:00';
    const end =
        startHour !== undefined
            ? `${String(Math.min(21, startHour + 1)).padStart(2, '0')}:00`
            : '09:00';

    scheduleForm.defaults({
        section_id: sectionFilter.value,
        day_of_week: String(day),
        start_time: start,
        end_time: end,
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

function openCreateActivity(dateKey?: string): void {
    editingActivity.value = null;
    activityForm.clearErrors();
    activityForm.defaults({
        grade_level_id: 'all',
        title: '',
        activity_type: 'exam',
        description: '',
        starts_at: dateKey ? `${dateKey}T08:00` : '',
        ends_at: dateKey ? `${dateKey}T16:00` : '',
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
        <div class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold tracking-tight text-foreground">
                Timetables &amp; School Activities
            </h1>
            <p class="text-sm text-muted-foreground">
                Configure weekly class calendars and campus exam windows for
                conflict-free counseling appointments.
            </p>
        </div>

        <!-- Calendar Section Tabs -->
        <div class="flex flex-col gap-4">
            <div
                role="tablist"
                aria-label="Timetables and school activities views"
                class="flex flex-wrap items-center gap-6 border-b border-border/70"
            >
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'timetable'"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors"
                    :class="
                        activeTab === 'timetable'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground'
                    "
                    @click="activeTab = 'timetable'"
                >
                    <CalendarIcon class="size-4" />
                    <span>Weekly Class Timetable</span>
                </button>

                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'activities'"
                    class="-mb-px inline-flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition-colors"
                    :class="
                        activeTab === 'activities'
                            ? 'border-primary text-primary'
                            : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground'
                    "
                    @click="activeTab = 'activities'"
                >
                    <CalendarDays class="size-4" />
                    <span>School Activities &amp; Exams</span>
                </button>
            </div>

            <!-- Weekly Class Timetable Calendar -->
            <Card
                v-if="activeTab === 'timetable'"
                role="tabpanel"
                class="gap-0 overflow-hidden border-border/80 py-0 shadow-xs"
            >
            <CardHeader
                class="flex flex-col gap-4 border-b border-border/70 py-5 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <CardTitle class="flex items-center gap-2 text-base">
                            <CalendarIcon class="size-4 text-primary" />
                            Weekly Class Timetable Calendar
                        </CardTitle>
                        <div class="flex items-center gap-2 text-[11px]">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border border-primary/25 bg-primary/10 px-2.5 py-0.5 font-medium text-primary"
                            >
                                <span class="size-2 rounded-full bg-primary" />
                                Core (Protected)
                            </span>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full border border-teal-500/25 bg-teal-500/10 px-2.5 py-0.5 font-medium text-teal-700 dark:text-teal-300"
                            >
                                <span
                                    class="size-2 rounded-full bg-teal-500"
                                />
                                Flexible
                            </span>
                        </div>
                    </div>
                    <CardDescription>
                        Click any empty time slot to add a class period, or
                        click an event block to edit it.
                    </CardDescription>
                </div>

                <div class="flex flex-wrap items-center gap-2">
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

                    <div
                        class="inline-flex items-center rounded-lg border border-border/80 bg-muted/40 p-0.5"
                    >
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                timetableView === 'calendar'
                                    ? 'bg-background text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="timetableView = 'calendar'"
                        >
                            <LayoutGrid class="size-3.5" />
                            Calendar
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                timetableView === 'list'
                                    ? 'bg-background text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="timetableView = 'list'"
                        >
                            <List class="size-3.5" />
                            List
                        </button>
                    </div>
                </div>
            </CardHeader>

            <CardContent class="p-0">
                <div
                    v-if="sectionOptions.length === 0"
                    class="py-12 text-center text-xs text-muted-foreground"
                >
                    Create grade levels and sections first before adding class
                    schedules.
                </div>

                <!-- Weekly Time-Grid Calendar View -->
                <div
                    v-else-if="timetableView === 'calendar'"
                    class="overflow-x-auto"
                >
                    <div class="min-w-[780px]">
                        <!-- Day Column Headers -->
                        <div
                            class="grid grid-cols-[76px_repeat(5,minmax(0,1fr))] border-b border-border/70 bg-muted/25"
                        >
                            <div
                                class="flex items-center justify-center border-r border-border/60 px-2 py-3 text-[10px] font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Time
                            </div>
                            <div
                                v-for="day in weekdays"
                                :key="day.value"
                                class="flex items-center justify-between gap-2 border-r border-border/60 px-3 py-2.5 last:border-r-0"
                            >
                                <div class="flex flex-col">
                                    <span
                                        class="text-[10px] font-semibold tracking-wider text-muted-foreground uppercase"
                                    >
                                        {{ day.short }}
                                    </span>
                                    <span
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        {{ day.name }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <Badge
                                        variant="secondary"
                                        class="h-5 px-1.5 text-[10px]"
                                    >
                                        {{ schedulesByDay[day.value].length }}
                                    </Badge>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="size-7 rounded-full text-primary hover:bg-primary/10"
                                        :title="`Add class on ${day.name}`"
                                        @click="openCreateSchedule(day.value)"
                                    >
                                        <Plus class="size-3.5" />
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <!-- Time Axis + Day Columns Body -->
                        <div
                            class="grid grid-cols-[76px_repeat(5,minmax(0,1fr))]"
                        >
                            <!-- Time Gutter -->
                            <div
                                class="relative border-r border-border/60 bg-muted/15"
                                :style="{ height: `${gridTotalHeight}px` }"
                            >
                                <div
                                    v-for="(hour, idx) in gridHours"
                                    :key="hour"
                                    class="absolute inset-x-0 flex items-start justify-end pr-2.5 text-[11px] font-medium text-muted-foreground"
                                    :style="{
                                        top: `${idx * HOUR_HEIGHT}px`,
                                        height: `${HOUR_HEIGHT}px`,
                                    }"
                                >
                                    <span
                                        class="-translate-y-2 rounded bg-background/80 px-1 text-[10px] tabular-nums"
                                        :class="idx === 0 ? 'translate-y-1' : ''"
                                    >
                                        {{ formatHourLabel(hour) }}
                                    </span>
                                </div>
                            </div>

                            <!-- 5 Weekday Columns -->
                            <div
                                v-for="day in weekdays"
                                :key="day.value"
                                class="relative border-r border-border/60 last:border-r-0"
                                :style="{ height: `${gridTotalHeight}px` }"
                            >
                                <!-- Clickable Hourly Slots -->
                                <button
                                    v-for="(hour, idx) in gridHours"
                                    :key="hour"
                                    type="button"
                                    class="group absolute inset-x-0 border-b border-border/50 text-left transition-colors last:border-b-0 hover:bg-primary/[0.04] focus-visible:bg-primary/[0.06] focus-visible:outline-none"
                                    :style="{
                                        top: `${idx * HOUR_HEIGHT}px`,
                                        height: `${HOUR_HEIGHT}px`,
                                    }"
                                    :title="`Add period on ${day.name} at ${formatHourLabel(hour)}`"
                                    @click="openCreateSchedule(day.value, hour)"
                                >
                                    <span
                                        class="pointer-events-none absolute top-1.5 right-1.5 hidden rounded bg-primary/10 px-1.5 py-0.5 text-[10px] font-medium text-primary group-hover:inline-block"
                                    >
                                        + Add
                                    </span>
                                </button>

                                <!-- Positioned Schedule Event Blocks -->
                                <div
                                    v-for="block in schedulesByDay[day.value]"
                                    :key="block.id"
                                    role="button"
                                    tabindex="0"
                                    class="group absolute inset-x-1.5 z-10 flex cursor-pointer flex-col justify-between overflow-hidden rounded-lg border px-2.5 py-1.5 shadow-xs transition-all hover:z-20 hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    :class="
                                        block.is_core_subject
                                            ? 'border-sky-200 border-l-4 border-l-primary bg-sky-50 hover:bg-sky-100 dark:border-sky-800 dark:border-l-primary dark:bg-sky-950 dark:hover:bg-sky-900'
                                            : 'border-teal-200 border-l-4 border-l-teal-500 bg-teal-50 hover:bg-teal-100 dark:border-teal-800 dark:border-l-teal-400 dark:bg-teal-950 dark:hover:bg-teal-900'
                                    "
                                    :style="getBlockStyle(block)"
                                    @click="openEditSchedule(block)"
                                    @keydown.enter.prevent="
                                        openEditSchedule(block)
                                    "
                                >
                                    <div
                                        class="flex items-start justify-between gap-1"
                                    >
                                        <div class="min-w-0">
                                            <p
                                                class="truncate text-xs leading-tight font-semibold text-foreground"
                                            >
                                                {{ block.subject_name }}
                                            </p>
                                            <p
                                                class="truncate text-[10px] text-muted-foreground tabular-nums"
                                            >
                                                {{
                                                    formatTimeRange12(
                                                        block.start_time,
                                                        block.end_time,
                                                    )
                                                }}
                                            </p>
                                        </div>

                                        <div
                                            class="flex shrink-0 items-center gap-0.5 opacity-0 transition-opacity group-hover:opacity-100 group-focus-within:opacity-100"
                                        >
                                            <button
                                                type="button"
                                                class="flex size-5 items-center justify-center rounded bg-background/85 text-foreground shadow-xs hover:text-primary"
                                                title="Edit period"
                                                @click.stop="
                                                    openEditSchedule(block)
                                                "
                                            >
                                                <Pencil class="size-3" />
                                            </button>
                                            <button
                                                type="button"
                                                class="flex size-5 items-center justify-center rounded bg-background/85 text-destructive shadow-xs hover:bg-destructive hover:text-white"
                                                title="Delete period"
                                                @click.stop="
                                                    deleteSchedule(block)
                                                "
                                            >
                                                <Trash2 class="size-3" />
                                            </button>
                                        </div>
                                    </div>

                                    <div
                                        class="mt-0.5 flex items-center justify-between gap-1"
                                    >
                                        <span
                                            v-if="block.teacher_name"
                                            class="truncate text-[10px] text-muted-foreground"
                                        >
                                            {{ block.teacher_name }}
                                        </span>
                                        <span
                                            class="ml-auto shrink-0 rounded px-1.5 py-0.5 text-[9px] font-semibold tracking-wide uppercase"
                                            :class="
                                                block.is_core_subject
                                                    ? 'bg-primary text-primary-foreground'
                                                    : 'bg-teal-600/15 text-teal-800 dark:bg-teal-400/20 dark:text-teal-200'
                                            "
                                        >
                                            {{
                                                block.is_core_subject
                                                    ? 'Core'
                                                    : 'Flexible'
                                            }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Compact List Fallback View -->
                <div v-else class="flex flex-col gap-3.5 p-4 sm:p-5">
                    <div
                        v-for="day in weekdays"
                        :key="day.value"
                        class="rounded-xl border border-border/75 p-3.5"
                    >
                        <div
                            class="mb-2 flex items-center justify-between gap-2"
                        >
                            <span
                                class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                {{ day.name }}
                            </span>
                            <button
                                type="button"
                                class="text-xs font-medium text-primary hover:underline"
                                @click="openCreateSchedule(day.value)"
                            >
                                + Add period
                            </button>
                        </div>
                        <p
                            v-if="schedulesByDay[day.value].length === 0"
                            class="text-xs text-muted-foreground"
                        >
                            No classes configured.
                        </p>
                        <div v-else class="flex flex-col gap-2">
                            <div
                                v-for="block in schedulesByDay[day.value]"
                                :key="block.id"
                                class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-muted/30 px-3 py-2 text-xs"
                            >
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono font-medium">
                                        {{ block.start_time }}–{{
                                            block.end_time
                                        }}
                                    </span>
                                    <span class="font-semibold text-foreground">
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

        <!-- Monthly School Activities & Exam Windows Calendar -->
        <Card
            v-else
            role="tabpanel"
            class="gap-0 overflow-hidden border-border/80 py-0 shadow-xs"
        >
            <CardHeader
                class="flex flex-col gap-3 border-b border-border/70 py-5 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <CalendarDays class="size-4 text-primary" />
                        School Activities &amp; Exam Calendar
                    </CardTitle>
                    <CardDescription>
                        Click any date to schedule an exam or school-wide
                        activity. Blocking events pause automated counseling
                        slots.
                    </CardDescription>
                </div>

                <div class="flex items-center gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-8 px-2.5 text-xs"
                        @click="goToToday"
                    >
                        Today
                    </Button>
                    <div
                        class="inline-flex items-center rounded-lg border border-border/80 bg-background"
                    >
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-8 rounded-r-none"
                            aria-label="Previous month"
                            @click="prevMonth"
                        >
                            <ChevronLeft class="size-4" />
                        </Button>
                        <span
                            class="min-w-36 px-3 text-center text-xs font-semibold text-foreground"
                        >
                            {{ calendarMonthLabel }}
                        </span>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-8 rounded-l-none"
                            aria-label="Next month"
                            @click="nextMonth"
                        >
                            <ChevronRight class="size-4" />
                        </Button>
                    </div>
                </div>
            </CardHeader>

            <CardContent class="p-0">
                <div class="grid xl:grid-cols-12">
                    <!-- 7-Column Month Calendar -->
                    <div
                        class="border-b border-border/70 xl:col-span-8 xl:border-r xl:border-b-0"
                    >
                        <div
                            class="grid grid-cols-7 border-b border-border/70 bg-muted/25 text-center text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            <div
                                v-for="dayLabel in [
                                    'Sun',
                                    'Mon',
                                    'Tue',
                                    'Wed',
                                    'Thu',
                                    'Fri',
                                    'Sat',
                                ]"
                                :key="dayLabel"
                                class="border-r border-border/50 py-2 last:border-r-0"
                            >
                                {{ dayLabel }}
                            </div>
                        </div>

                        <div class="grid grid-cols-7">
                            <div
                                v-for="cell in monthCalendarCells"
                                :key="cell.dateKey"
                                class="group flex min-h-24 flex-col gap-1 border-r border-b border-border/50 p-1.5 transition-colors last:border-r-0 hover:bg-muted/25 sm:min-h-28 sm:p-2"
                                :class="
                                    cell.isCurrentMonth
                                        ? 'bg-background'
                                        : 'bg-muted/20 text-muted-foreground/60'
                                "
                                @click="openCreateActivity(cell.dateKey)"
                            >
                                <div
                                    class="flex items-center justify-between gap-1"
                                >
                                    <span
                                        class="flex size-6 items-center justify-center rounded-full text-xs font-semibold tabular-nums"
                                        :class="
                                            cell.isToday
                                                ? 'bg-primary text-primary-foreground shadow-xs'
                                                : cell.isCurrentMonth
                                                  ? 'text-foreground'
                                                  : 'text-muted-foreground/60'
                                        "
                                    >
                                        {{ cell.dayNumber }}
                                    </span>
                                    <span
                                        class="hidden text-[10px] font-medium text-primary group-hover:inline"
                                    >
                                        +
                                    </span>
                                </div>

                                <div class="flex flex-col gap-1">
                                    <button
                                        v-for="act in cell.activities"
                                        :key="act.id"
                                        type="button"
                                        class="w-full truncate rounded-md border px-1.5 py-0.5 text-left text-[10px] font-medium transition-colors"
                                        :class="
                                            act.blocks_counseling
                                                ? 'border-amber-500/30 bg-amber-500/15 text-amber-900 hover:bg-amber-500/25 dark:text-amber-200'
                                                : 'border-sky-500/30 bg-sky-500/15 text-sky-900 hover:bg-sky-500/25 dark:text-sky-200'
                                        "
                                        :title="`${act.title} (${act.starts_at_display} – ${act.ends_at_display})`"
                                        @click.stop="openEditActivity(act)"
                                    >
                                        {{ act.title }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Scheduled Activities Sidebar List -->
                    <div class="flex flex-col gap-3 p-4 xl:col-span-4">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                All Scheduled Events ({{ activities.length }})
                            </span>
                            <button
                                type="button"
                                class="text-xs font-medium text-primary hover:underline"
                                @click="openCreateActivity()"
                            >
                                + Add event
                            </button>
                        </div>

                        <p
                            v-if="activities.length === 0"
                            class="py-10 text-center text-xs text-muted-foreground"
                        >
                            No school activities recorded yet.
                        </p>

                        <div
                            v-else
                            class="flex max-h-[420px] flex-col gap-2.5 overflow-y-auto pr-1"
                        >
                            <div
                                v-for="activity in activities"
                                :key="activity.id"
                                class="rounded-xl border border-border/80 bg-card p-3 text-xs transition-colors hover:border-primary/40"
                            >
                                <div
                                    class="flex items-start justify-between gap-2"
                                >
                                    <div class="flex min-w-0 flex-col gap-1">
                                        <div
                                            class="flex flex-wrap items-center gap-1.5"
                                        >
                                            <span
                                                class="text-sm font-semibold text-foreground"
                                            >
                                                {{ activity.title }}
                                            </span>
                                            <Badge
                                                variant="outline"
                                                class="text-[10px]"
                                                :class="
                                                    activity.blocks_counseling
                                                        ? 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300'
                                                        : 'border-sky-500/30 bg-sky-500/10 text-sky-700 dark:text-sky-300'
                                                "
                                            >
                                                {{
                                                    activity.activity_type_label
                                                }}
                                            </Badge>
                                        </div>
                                        <span class="text-muted-foreground">
                                            {{ activity.starts_at_display }}
                                            &rarr;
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
                                    <div class="flex shrink-0 items-center gap-1">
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

                    <div class="flex flex-col gap-2">
                        <Label for="act-start">Starts at</Label>
                        <Input
                            id="act-start"
                            v-model="activityForm.starts_at"
                            type="datetime-local"
                            required
                            class="h-10"
                        />
                        <InputError :message="activityForm.errors.starts_at" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <Label for="act-end">Ends at</Label>
                        <Input
                            id="act-end"
                            v-model="activityForm.ends_at"
                            type="datetime-local"
                            required
                            class="h-10"
                        />
                        <InputError :message="activityForm.errors.ends_at" />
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
