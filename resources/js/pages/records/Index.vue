<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    CheckCircle2,
    FileUser,
    GraduationCap,
    Lock,
    Search,
    Shield,
    UserPlus,
    X,
} from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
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
import { getInitials } from '@/composables/useInitials';
import {
    index as learnerRecordsIndex,
    show as learnerRecordsShow,
} from '@/routes/learner-records';
import { store as storeAdvisoryLearner } from '@/routes/learner-records/students';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Learner Records',
                href: learnerRecordsIndex(),
            },
        ],
    },
});

type LearnerSummary = {
    id: number;
    name: string;
    email: string;
    student_id_number: string | null;
    grade_level_id: number | null;
    section_id: number | null;
    grade_level: string | null;
    school_level_label: string | null;
    section: string | null;
    lrn: string | null;
    guardian_name: string | null;
    guardian_phone: string | null;
    has_profile: boolean;
    has_parental_consent: boolean;
};

type GradeFilterOption = {
    id: number;
    name: string;
    school_level_label: string;
    sections: { id: number; name: string }[];
};

type AdvisorySectionOption = {
    id: number;
    grade_level_name: string;
    section_name: string;
    label: string;
};

type Props = {
    learners: Paginated<LearnerSummary>;
    gradeLevels: GradeFilterOption[];
    advisorySections: AdvisorySectionOption[];
    filters: {
        search: string;
        grade_level_id: string;
        section_id: string;
    };
    stats: {
        total_learners: number;
        profiles_completed: number;
        consented_learners: number;
    };
    canManageProfiles: boolean;
    canEnrollAdvisoryLearners: boolean;
    canViewConfidentialNotes: boolean;
    isAdviserScope: boolean;
};

const props = defineProps<Props>();

const isEnrollDialogOpen = ref(false);

const enrollForm = useForm({
    name: '',
    email: '',
    student_id_number: '',
    section_id:
        props.advisorySections.length > 0
            ? String(props.advisorySections[0].id)
            : '',
    password: '',
    password_confirmation: '',
});

function openEnrollDialog(): void {
    enrollForm.clearErrors();

    if (!enrollForm.section_id && props.advisorySections.length > 0) {
        enrollForm.section_id = String(props.advisorySections[0].id);
    }

    isEnrollDialogOpen.value = true;
}

function submitEnrollLearner(): void {
    enrollForm.post(storeAdvisoryLearner().url, {
        preserveScroll: true,
        onSuccess: () => {
            isEnrollDialogOpen.value = false;
            enrollForm.reset(
                'name',
                'email',
                'student_id_number',
                'password',
                'password_confirmation',
            );
        },
    });
}

const search = ref(props.filters.search);
const gradeFilter = ref(props.filters.grade_level_id || 'all');
const sectionFilter = ref(props.filters.section_id || 'all');

const availableSections = computed(() => {
    if (gradeFilter.value === 'all') {
        return props.gradeLevels.flatMap((grade) =>
            grade.sections.map((section) => ({
                id: section.id,
                label: `${grade.name} · ${section.name}`,
            })),
        );
    }

    const grade = props.gradeLevels.find(
        (item) => String(item.id) === gradeFilter.value,
    );

    return (
        grade?.sections.map((section) => ({
            id: section.id,
            label: section.name,
        })) ?? []
    );
});

const hasActiveFilters = computed(
    () =>
        search.value.trim() !== '' ||
        gradeFilter.value !== 'all' ||
        sectionFilter.value !== 'all',
);

function applyFilters(): void {
    router.get(
        learnerRecordsIndex().url,
        {
            search: search.value.trim() || undefined,
            grade_level_id:
                gradeFilter.value !== 'all' ? gradeFilter.value : undefined,
            section_id:
                sectionFilter.value !== 'all' ? sectionFilter.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

watchDebounced(search, () => applyFilters(), { debounce: 300 });
watch(gradeFilter, () => {
    sectionFilter.value = 'all';
    applyFilters();
});
watch(sectionFilter, () => applyFilters());

function resetFilters(): void {
    search.value = '';
    gradeFilter.value = 'all';
    sectionFilter.value = 'all';
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Learner Records" />

        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        Learner Records
                    </h1>
                    <Badge
                        v-if="canViewConfidentialNotes"
                        variant="outline"
                        class="gap-1 border-violet-500/25 bg-violet-500/10 text-violet-700 dark:text-violet-300"
                    >
                        <Lock class="size-3" />
                        Clinical Access Authorized
                    </Badge>
                    <Badge
                        v-else
                        variant="secondary"
                        class="gap-1 text-muted-foreground"
                    >
                        <Shield class="size-3" />
                        Non-Confidential View (RA 12080)
                    </Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{
                        isAdviserScope
                            ? 'View and enroll learners in your assigned advisory section(s).'
                            : 'Centralized campus learner directory, digital profiles, guardian details, and timetables.'
                    }}
                </p>
            </div>

            <Button
                v-if="canEnrollAdvisoryLearners"
                class="w-fit gap-2 shadow-xs"
                @click="openEnrollDialog"
                data-test="enroll-advisory-learner-button"
            >
                <UserPlus class="size-4" />
                Enroll Learner
            </Button>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid gap-4 sm:grid-cols-3">
            <Card class="border-border/80 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Enrolled Learners
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <GraduationCap class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.total_learners }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        In your authorized scope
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
                        Digital Profiles Completed
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-400"
                    >
                        <FileUser class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.profiles_completed }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        With LRN &amp; guardian contact records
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
                        Parental Consent Recorded
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400"
                    >
                        <CheckCircle2 class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.consented_learners }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Verified guidance service consent
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Directory Card -->
        <Card class="border-border/80 shadow-xs">
            <CardHeader class="gap-4 border-b border-border/70 pb-5">
                <div>
                    <CardTitle class="text-base">Learner Directory</CardTitle>
                    <CardDescription>
                        Select any learner to open their 360&deg; profile,
                        guardian contact info, and academic timetable.
                    </CardDescription>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            type="search"
                            placeholder="Search by learner name, email, or student ID..."
                            class="h-10 pl-9"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Select v-model="gradeFilter">
                            <SelectTrigger class="h-10 w-44">
                                <SelectValue placeholder="All grade levels" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">
                                    All grade levels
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

                        <Select v-model="sectionFilter">
                            <SelectTrigger class="h-10 w-44">
                                <SelectValue placeholder="All sections" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">
                                    All sections
                                </SelectItem>
                                <SelectItem
                                    v-for="section in availableSections"
                                    :key="section.id"
                                    :value="String(section.id)"
                                >
                                    {{ section.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

                        <Button
                            v-if="hasActiveFilters"
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="h-10 gap-1.5 text-muted-foreground"
                            @click="resetFilters"
                        >
                            <X class="size-4" />
                            Reset
                        </Button>
                    </div>
                </div>
            </CardHeader>

            <CardContent class="p-0">
                <div
                    v-if="learners.data.length === 0"
                    class="flex flex-col items-center justify-center gap-2 px-6 py-14 text-center"
                >
                    <GraduationCap class="size-8 text-muted-foreground/60" />
                    <p class="text-sm font-semibold text-foreground">
                        No learners found
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Try adjusting your search or grade/section filters.
                    </p>
                </div>

                <div v-else class="divide-y divide-border/70">
                    <Link
                        v-for="learner in learners.data"
                        :key="learner.id"
                        :href="learnerRecordsShow(learner.id)"
                        class="group flex flex-col gap-3 px-5 py-4 transition-colors hover:bg-muted/30 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex min-w-0 items-center gap-3.5">
                            <Avatar class="size-10 shrink-0">
                                <AvatarFallback
                                    class="bg-primary/10 text-xs font-semibold text-primary"
                                >
                                    {{ getInitials(learner.name) }}
                                </AvatarFallback>
                            </Avatar>
                            <div class="flex min-w-0 flex-col gap-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="truncate text-sm font-semibold text-foreground group-hover:text-primary"
                                    >
                                        {{ learner.name }}
                                    </span>
                                    <Badge
                                        v-if="learner.school_level_label"
                                        variant="outline"
                                        class="text-[11px]"
                                    >
                                        {{ learner.school_level_label }}
                                    </Badge>
                                    <Badge
                                        v-if="learner.has_parental_consent"
                                        variant="secondary"
                                        class="bg-emerald-500/12 text-[11px] text-emerald-700 dark:text-emerald-300"
                                    >
                                        Consent on file
                                    </Badge>
                                </div>
                                <div
                                    class="flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground"
                                >
                                    <span>
                                        {{
                                            learner.grade_level &&
                                            learner.section
                                                ? `${learner.grade_level} · ${learner.section}`
                                                : 'Unassigned section'
                                        }}
                                    </span>
                                    <span v-if="learner.lrn">
                                        &bull; LRN: {{ learner.lrn }}
                                    </span>
                                    <span v-else-if="learner.student_id_number">
                                        &bull; ID:
                                        {{ learner.student_id_number }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex shrink-0 items-center gap-3 text-xs text-muted-foreground"
                        >
                            <span
                                v-if="learner.guardian_name"
                                class="hidden md:inline"
                            >
                                Guardian: {{ learner.guardian_name }}
                            </span>
                            <span
                                class="inline-flex items-center gap-1 font-medium text-primary"
                            >
                                Open Profile
                                <ArrowRight
                                    class="size-3.5 transition-transform group-hover:translate-x-0.5"
                                />
                            </span>
                        </div>
                    </Link>
                </div>

                <!-- Pagination -->
                <div
                    v-if="learners.last_page > 1"
                    class="flex items-center justify-between border-t border-border/70 px-5 py-3.5 text-xs text-muted-foreground"
                >
                    <span>
                        Showing {{ learners.from }} to {{ learners.to }} of
                        {{ learners.total }} learners
                    </span>
                    <div class="flex items-center gap-2">
                        <Button
                            v-if="learners.prev_page_url"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <Link :href="learners.prev_page_url" preserve-scroll
                                >Previous</Link
                            >
                        </Button>
                        <Button
                            v-if="learners.next_page_url"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <Link :href="learners.next_page_url" preserve-scroll
                                >Next</Link
                            >
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Advisory Section Learner Enrollment Dialog -->
        <Dialog v-model:open="isEnrollDialogOpen">
            <DialogContent
                class="flex max-h-[90vh] flex-col gap-0 overflow-hidden p-0 sm:max-w-lg"
                @open-auto-focus.prevent
            >
                <DialogHeader
                    class="border-b border-border/70 px-6 py-5 pr-12 text-left"
                >
                    <DialogTitle class="flex items-center gap-2">
                        <UserPlus class="size-4 text-primary" />
                        Enroll Learner into Advisory Class
                    </DialogTitle>
                    <DialogDescription>
                        Learners enrolled here remain permanently assigned to
                        this class section even if the class adviser changes.
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="flex min-h-0 flex-1 flex-col"
                    @submit.prevent="submitEnrollLearner"
                >
                    <div
                        class="flex flex-1 flex-col gap-4 overflow-y-auto px-6 py-5"
                    >
                        <div class="flex flex-col gap-2">
                            <Label>Advisory Section</Label>
                            <Select v-model="enrollForm.section_id">
                                <SelectTrigger class="h-10 w-full">
                                    <SelectValue
                                        placeholder="Select your advisory section"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="section in advisorySections"
                                        :key="section.id"
                                        :value="String(section.id)"
                                    >
                                        {{ section.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError
                                :message="enrollForm.errors.section_id"
                            />
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="advisory-learner-name">Full Name</Label>
                            <Input
                                id="advisory-learner-name"
                                v-model="enrollForm.name"
                                required
                                placeholder="e.g., Maria Clara Santos"
                            />
                            <InputError :message="enrollForm.errors.name" />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <Label for="advisory-learner-email">
                                    Email Address
                                </Label>
                                <Input
                                    id="advisory-learner-email"
                                    v-model="enrollForm.email"
                                    type="email"
                                    required
                                    placeholder="learner@school.edu.ph"
                                />
                                <InputError
                                    :message="enrollForm.errors.email"
                                />
                            </div>

                            <div class="flex flex-col gap-2">
                                <Label for="advisory-learner-id">
                                    Student ID / LRN
                                </Label>
                                <Input
                                    id="advisory-learner-id"
                                    v-model="enrollForm.student_id_number"
                                    required
                                    placeholder="e.g., 2026-00125"
                                />
                                <InputError
                                    :message="
                                        enrollForm.errors.student_id_number
                                    "
                                />
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="flex flex-col gap-2">
                                <Label for="advisory-learner-password">
                                    Initial Password
                                </Label>
                                <PasswordInput
                                    id="advisory-learner-password"
                                    v-model="enrollForm.password"
                                    required
                                    autocomplete="new-password"
                                />
                                <InputError
                                    :message="enrollForm.errors.password"
                                />
                            </div>

                            <div class="flex flex-col gap-2">
                                <Label for="advisory-learner-password-confirm">
                                    Confirm Password
                                </Label>
                                <PasswordInput
                                    id="advisory-learner-password-confirm"
                                    v-model="enrollForm.password_confirmation"
                                    required
                                    autocomplete="new-password"
                                />
                            </div>
                        </div>
                    </div>

                    <DialogFooter
                        class="mt-0 flex-row items-center justify-end gap-2 border-t border-border/70 bg-muted/20 px-6 py-4"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            @click="isEnrollDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="enrollForm.processing"
                            data-test="submit-enroll-advisory-learner"
                        >
                            <Spinner v-if="enrollForm.processing" />
                            Enroll Learner
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
