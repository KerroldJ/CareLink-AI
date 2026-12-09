<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    BookOpen,
    Building2,
    ChevronRight,
    GraduationCap,
    Layers,
    Pencil,
    Plus,
    Search,
    Trash2,
    UserCheck,
    UserPlus,
    X,
} from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import CampusSelect from '@/components/CampusSelect.vue';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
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
    destroy as destroyGradeLevel,
    index as gradeLevelsIndex,
    store as storeGradeLevel,
    update as updateGradeLevel,
} from '@/routes/grade-levels';
import {
    destroy as destroySection,
    store as storeSection,
    update as updateSection,
} from '@/routes/sections';
import type {
    GradeLevelRecord,
    SchoolLevelOption,
    SectionRecord,
    TenantPrincipalSummary,
    TenantSummary,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Grades & Sections',
                href: gradeLevelsIndex(),
            },
        ],
    },
});

type Props = {
    gradeLevels: GradeLevelRecord[];
    filters: {
        search: string;
        tenant_id: string;
    };
    stats: {
        grade_levels: number;
        sections: number;
        students: number;
    };
    campuses: TenantSummary[];
    advisers: TenantPrincipalSummary[];
    schoolLevelOptions: SchoolLevelOption[];
    canSelectCampus: boolean;
};

const props = defineProps<Props>();
const page = usePage();

const currentTenant = computed(() => page.props.tenancy?.currentTenant ?? null);

const search = ref(props.filters.search);
const tenantFilter = ref(props.filters.tenant_id || 'all');
const levelBandFilter = ref<string>('all');
const selectedGradeId = ref<number | null>(props.gradeLevels[0]?.id ?? null);

const filteredGradeLevels = computed(() => {
    if (levelBandFilter.value === 'all') {
        return props.gradeLevels;
    }

    return props.gradeLevels.filter(
        (grade) => grade.school_level === levelBandFilter.value,
    );
});

watch(
    filteredGradeLevels,
    (list) => {
        if (list.length === 0) {
            selectedGradeId.value = null;

            return;
        }

        if (!list.some((grade) => grade.id === selectedGradeId.value)) {
            selectedGradeId.value = list[0].id;
        }
    },
    { immediate: true },
);

const selectedGrade = computed<GradeLevelRecord | null>(
    () =>
        filteredGradeLevels.value.find(
            (grade) => grade.id === selectedGradeId.value,
        ) ??
        filteredGradeLevels.value[0] ??
        null,
);

const assignedAdviserSectionsCount = computed(() =>
    props.gradeLevels.reduce(
        (total, grade) =>
            total + grade.sections.filter((s) => s.adviser !== null).length,
        0,
    ),
);

const unassignedAdviserSectionsCount = computed(() =>
    Math.max(0, props.stats.sections - assignedAdviserSectionsCount.value),
);

function gradeHasUnassignedSection(grade: GradeLevelRecord): boolean {
    return grade.sections.some((section) => section.adviser === null);
}

function schoolLevelBadgeClass(level: string): string {
    switch (level) {
        case 'elementary':
            return 'border-amber-500/25 bg-amber-500/10 text-amber-700 dark:text-amber-300';
        case 'junior_high':
            return 'border-sky-500/25 bg-sky-500/10 text-sky-700 dark:text-sky-300';
        case 'senior_high':
            return 'border-violet-500/25 bg-violet-500/10 text-violet-700 dark:text-violet-300';
        case 'college':
            return 'border-teal-500/25 bg-teal-500/10 text-teal-700 dark:text-teal-300';
        default:
            return 'border-border bg-muted text-muted-foreground';
    }
}

const hasActiveFilters = computed(
    () =>
        search.value.trim() !== '' ||
        levelBandFilter.value !== 'all' ||
        (props.canSelectCampus && tenantFilter.value !== 'all'),
);

function applyFilters(): void {
    router.get(
        gradeLevelsIndex().url,
        {
            search: search.value.trim() || undefined,
            tenant_id: props.canSelectCampus ? tenantFilter.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

watchDebounced(search, () => applyFilters(), { debounce: 300 });
watch(tenantFilter, () => applyFilters());

function resetFilters(): void {
    search.value = '';
    levelBandFilter.value = 'all';

    if (props.canSelectCampus) {
        tenantFilter.value = 'all';
    }
}

// Grade Level Create / Edit Dialog
const isGradeDialogOpen = ref(false);
const editingGradeLevel = ref<GradeLevelRecord | null>(null);

const gradeForm = useForm({
    tenant_id: '',
    name: '',
    school_level: 'junior_high',
    sort_order: 0,
});

function defaultCampusId(): string {
    if (!props.canSelectCampus) {
        return props.campuses[0] ? String(props.campuses[0].id) : '';
    }

    if (tenantFilter.value !== 'all') {
        return tenantFilter.value;
    }

    return props.campuses[0] ? String(props.campuses[0].id) : '';
}

function openCreateGradeDialog(): void {
    editingGradeLevel.value = null;
    gradeForm.clearErrors();
    gradeForm.defaults({
        tenant_id: defaultCampusId(),
        name: '',
        school_level: 'junior_high',
        sort_order: props.gradeLevels.length + 1,
    });
    gradeForm.reset();
    isGradeDialogOpen.value = true;
}

function openEditGradeDialog(gradeLevel: GradeLevelRecord): void {
    editingGradeLevel.value = gradeLevel;
    gradeForm.clearErrors();
    gradeForm.defaults({
        tenant_id: String(gradeLevel.tenant_id),
        name: gradeLevel.name,
        school_level: gradeLevel.school_level || 'junior_high',
        sort_order: gradeLevel.sort_order,
    });
    gradeForm.reset();
    isGradeDialogOpen.value = true;
}

function submitGradeForm(): void {
    if (editingGradeLevel.value) {
        gradeForm.put(updateGradeLevel(editingGradeLevel.value.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                isGradeDialogOpen.value = false;
            },
        });

        return;
    }

    gradeForm.post(storeGradeLevel().url, {
        preserveScroll: true,
        onSuccess: () => {
            isGradeDialogOpen.value = false;
        },
    });
}

// Grade Level Delete Dialog
const deletingGradeLevel = ref<GradeLevelRecord | null>(null);
const isDeleteGradeDialogOpen = computed({
    get: () => deletingGradeLevel.value !== null,
    set: (value: boolean) => {
        if (!value) {
            deletingGradeLevel.value = null;
            deleteGradeForm.clearErrors();
        }
    },
});
const deleteGradeForm = useForm({});

function openDeleteGradeDialog(gradeLevel: GradeLevelRecord): void {
    deleteGradeForm.clearErrors();
    deletingGradeLevel.value = gradeLevel;
}

function confirmDeleteGrade(): void {
    if (!deletingGradeLevel.value) {
        return;
    }

    deleteGradeForm.delete(destroyGradeLevel(deletingGradeLevel.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            deletingGradeLevel.value = null;
        },
    });
}

// Section Create / Edit Dialog
const isSectionDialogOpen = ref(false);
const targetGradeLevel = ref<GradeLevelRecord | null>(null);
const editingSection = ref<SectionRecord | null>(null);

const sectionForm = useForm({
    grade_level_id: '',
    adviser_id: 'none',
    name: '',
});

function openCreateSectionDialog(gradeLevel: GradeLevelRecord): void {
    targetGradeLevel.value = gradeLevel;
    editingSection.value = null;
    sectionForm.clearErrors();
    sectionForm.defaults({
        grade_level_id: String(gradeLevel.id),
        adviser_id: 'none',
        name: '',
    });
    sectionForm.reset();
    isSectionDialogOpen.value = true;
}

function openEditSectionDialog(
    gradeLevel: GradeLevelRecord,
    section: SectionRecord,
): void {
    targetGradeLevel.value = gradeLevel;
    editingSection.value = section;
    sectionForm.clearErrors();
    sectionForm.defaults({
        grade_level_id: String(gradeLevel.id),
        adviser_id: section.adviser_id ? String(section.adviser_id) : 'none',
        name: section.name,
    });
    sectionForm.reset();
    isSectionDialogOpen.value = true;
}

function submitSectionForm(): void {
    const payloadTransform = (data: {
        grade_level_id: string;
        adviser_id: string;
        name: string;
    }) => ({
        ...data,
        adviser_id: data.adviser_id === 'none' ? '' : data.adviser_id,
    });

    if (editingSection.value) {
        sectionForm
            .transform(payloadTransform)
            .put(updateSection(editingSection.value.id).url, {
                preserveScroll: true,
                onSuccess: () => {
                    isSectionDialogOpen.value = false;
                },
            });

        return;
    }

    sectionForm.transform(payloadTransform).post(storeSection().url, {
        preserveScroll: true,
        onSuccess: () => {
            isSectionDialogOpen.value = false;
        },
    });
}

// Section Delete Dialog
const deletingSection = ref<{
    gradeName: string;
    section: SectionRecord;
} | null>(null);
const isDeleteSectionDialogOpen = computed({
    get: () => deletingSection.value !== null,
    set: (value: boolean) => {
        if (!value) {
            deletingSection.value = null;
            deleteSectionForm.clearErrors();
        }
    },
});
const deleteSectionForm = useForm({});

function openDeleteSectionDialog(
    gradeLevel: GradeLevelRecord,
    section: SectionRecord,
): void {
    deleteSectionForm.clearErrors();
    deletingSection.value = {
        gradeName: gradeLevel.name,
        section,
    };
}

function confirmDeleteSection(): void {
    if (!deletingSection.value) {
        return;
    }

    deleteSectionForm.delete(
        destroySection(deletingSection.value.section.id).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                deletingSection.value = null;
            },
        },
    );
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Grades & Sections" />

        <!-- Page Header -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        Grades &amp; Sections
                    </h1>
                    <Badge
                        v-if="!canSelectCampus && currentTenant"
                        variant="secondary"
                        class="gap-1.5"
                    >
                        <Building2 class="size-3" />
                        {{ currentTenant.name }}
                    </Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    Configure grade levels and sections per school campus for
                    student enrollment dropdowns.
                </p>
            </div>
            <Button
                class="w-fit gap-2 shadow-xs"
                :disabled="campuses.length === 0"
                @click="openCreateGradeDialog"
                data-test="add-grade-level-button"
            >
                <Plus class="size-4" />
                Add Grade Level
            </Button>
        </div>

        <!-- Summary KPI Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card class="border-border/80 shadow-xs">
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle
                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                    >
                        Grade Levels
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <Layers class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.grade_levels }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Configured in current view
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
                        Active Sections
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-400"
                    >
                        <BookOpen class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.sections }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Across all grade levels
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
                        Adviser Coverage
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-amber-500/12 text-amber-600 dark:text-amber-400"
                    >
                        <UserCheck class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ assignedAdviserSectionsCount }} /
                        {{ stats.sections }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{
                            unassignedAdviserSectionsCount > 0
                                ? `${unassignedAdviserSectionsCount} section(s) need an adviser`
                                : 'All sections have an adviser'
                        }}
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
                        Enrolled Learners
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400"
                    >
                        <GraduationCap class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.students }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Placed in grades &amp; sections
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- ERP Master-Detail Academic Structure Workspace -->
        <Card class="gap-0 overflow-hidden border-border/80 py-0 shadow-xs">
            <!-- Top Filter Toolbar -->
            <div
                class="flex flex-col gap-3 border-b border-border/70 bg-muted/20 px-4 py-3.5 sm:px-5 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex flex-1 flex-wrap items-center gap-2.5">
                    <div class="relative min-w-56 flex-1 sm:max-w-sm">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            type="search"
                            placeholder="Search grade level or section..."
                            class="h-9 bg-background pl-9 text-sm"
                        />
                    </div>

                    <CampusSelect
                        v-if="canSelectCampus"
                        v-model="tenantFilter"
                        :campuses="campuses"
                        :include-all-option="true"
                        all-option-label="All campuses"
                        placeholder="All campuses"
                        class="w-56"
                    />

                    <Button
                        v-if="hasActiveFilters"
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="h-9 gap-1.5 text-xs text-muted-foreground"
                        @click="resetFilters"
                    >
                        <X class="size-3.5" />
                        Reset
                    </Button>
                </div>

                <!-- School Level Filter Pills -->
                <div
                    class="flex flex-wrap items-center gap-1 rounded-lg border border-border/70 bg-background p-1"
                >
                    <button
                        type="button"
                        class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
                        :class="
                            levelBandFilter === 'all'
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="levelBandFilter = 'all'"
                    >
                        All Bands
                    </button>
                    <button
                        v-for="option in schoolLevelOptions"
                        :key="option.value"
                        type="button"
                        class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
                        :class="
                            levelBandFilter === option.value
                                ? 'bg-primary text-primary-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="levelBandFilter = option.value"
                    >
                        {{ option.short_label }}
                    </button>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-if="filteredGradeLevels.length === 0"
                class="flex flex-col items-center justify-center gap-3 px-6 py-16 text-center"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-2xl bg-primary/10 text-primary"
                >
                    <Layers class="size-6" />
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-semibold text-foreground">
                        No grade levels found
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{
                            hasActiveFilters
                                ? 'Try clearing or adjusting your search or band filter.'
                                : campuses.length === 0
                                  ? 'Create a school campus first before adding grade levels and sections.'
                                  : 'Add your first grade level (e.g., Grade 10 or 1st Year) and its sections.'
                        }}
                    </p>
                </div>
                <Button
                    v-if="!hasActiveFilters && campuses.length > 0"
                    size="sm"
                    class="mt-1 gap-1.5"
                    @click="openCreateGradeDialog"
                >
                    <Plus class="size-4" />
                    Add Grade Level
                </Button>
            </div>

            <!-- Split Master-Detail Body -->
            <div v-else class="grid min-h-[420px] lg:grid-cols-12">
                <!-- Left Master Pane: Grade Levels List -->
                <div
                    class="flex flex-col border-b border-border/70 bg-muted/10 lg:col-span-4 lg:border-r lg:border-b-0"
                >
                    <div
                        class="flex items-center justify-between border-b border-border/60 px-4 py-2.5"
                    >
                        <span
                            class="text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            Grade Levels ({{ filteredGradeLevels.length }})
                        </span>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                            @click="openCreateGradeDialog"
                        >
                            <Plus class="size-3.5" />
                            New
                        </button>
                    </div>

                    <div
                        class="flex flex-col divide-y divide-border/50 overflow-y-auto lg:max-h-[540px]"
                    >
                        <button
                            v-for="grade in filteredGradeLevels"
                            :key="grade.id"
                            type="button"
                            class="group flex w-full items-center justify-between gap-3 border-l-3 px-4 py-3.5 text-left transition-colors"
                            :class="
                                selectedGrade?.id === grade.id
                                    ? 'border-l-primary bg-primary/[0.07]'
                                    : 'border-l-transparent hover:bg-muted/40'
                            "
                            @click="selectedGradeId = grade.id"
                        >
                            <div class="flex min-w-0 flex-col gap-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="truncate text-sm font-semibold"
                                        :class="
                                            selectedGrade?.id === grade.id
                                                ? 'text-primary'
                                                : 'text-foreground'
                                        "
                                    >
                                        {{ grade.name }}
                                    </span>
                                    <Badge
                                        variant="outline"
                                        class="h-5 px-1.5 text-[10px]"
                                        :class="
                                            schoolLevelBadgeClass(
                                                grade.school_level,
                                            )
                                        "
                                    >
                                        {{ grade.school_level_label }}
                                    </Badge>
                                </div>
                                <div
                                    class="flex flex-wrap items-center gap-x-2 text-xs text-muted-foreground"
                                >
                                    <span>
                                        {{ grade.sections_count }}
                                        {{
                                            grade.sections_count === 1
                                                ? 'section'
                                                : 'sections'
                                        }}
                                    </span>
                                    <span>&bull;</span>
                                    <span>
                                        {{ grade.students_count }}
                                        {{
                                            grade.students_count === 1
                                                ? 'learner'
                                                : 'learners'
                                        }}
                                    </span>
                                    <span
                                        v-if="gradeHasUnassignedSection(grade)"
                                        class="inline-flex items-center gap-0.5 text-amber-600 dark:text-amber-400"
                                        title="Contains section(s) without an assigned class adviser"
                                    >
                                        &bull;
                                        <AlertCircle class="size-3" />
                                    </span>
                                </div>
                            </div>

                            <ChevronRight
                                class="size-4 shrink-0 transition-transform"
                                :class="
                                    selectedGrade?.id === grade.id
                                        ? 'translate-x-0.5 text-primary'
                                        : 'text-muted-foreground/50 group-hover:text-foreground'
                                "
                            />
                        </button>
                    </div>
                </div>

                <!-- Right Detail Pane: Selected Grade Sections Table -->
                <div
                    v-if="selectedGrade"
                    class="flex flex-col lg:col-span-8"
                >
                    <!-- Detail Header -->
                    <div
                        class="flex flex-col gap-3 border-b border-border/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex items-start gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                            >
                                <Layers class="size-5" />
                            </div>
                            <div class="flex flex-col gap-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2
                                        class="text-lg font-bold tracking-tight text-foreground"
                                    >
                                        {{ selectedGrade.name }}
                                    </h2>
                                    <Badge
                                        variant="outline"
                                        class="text-[11px]"
                                        :class="
                                            schoolLevelBadgeClass(
                                                selectedGrade.school_level,
                                            )
                                        "
                                    >
                                        {{ selectedGrade.school_level_label }}
                                    </Badge>
                                    <Badge
                                        v-if="canSelectCampus"
                                        variant="secondary"
                                        class="gap-1 text-[11px]"
                                    >
                                        <Building2 class="size-3" />
                                        {{ selectedGrade.tenant.name }}
                                    </Badge>
                                </div>
                                <p class="text-xs text-muted-foreground">
                                    {{ selectedGrade.sections_count }}
                                    {{
                                        selectedGrade.sections_count === 1
                                            ? 'section'
                                            : 'sections'
                                    }}
                                    &bull;
                                    {{ selectedGrade.students_count }} enrolled
                                    {{
                                        selectedGrade.students_count === 1
                                            ? 'learner'
                                            : 'learners'
                                    }}
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <Button
                                type="button"
                                size="sm"
                                class="h-8 gap-1.5 text-xs shadow-xs"
                                @click="openCreateSectionDialog(selectedGrade)"
                            >
                                <Plus class="size-3.5" />
                                Add Section
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="h-8 gap-1.5 text-xs"
                                :aria-label="`Edit ${selectedGrade.name}`"
                                @click="openEditGradeDialog(selectedGrade)"
                            >
                                <Pencil class="size-3.5" />
                                Edit
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-8 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                :aria-label="`Delete ${selectedGrade.name}`"
                                @click="openDeleteGradeDialog(selectedGrade)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </div>

                    <!-- Sections Table -->
                    <div
                        v-if="selectedGrade.sections.length === 0"
                        class="flex flex-1 flex-col items-center justify-center gap-3 px-6 py-14 text-center"
                    >
                        <div
                            class="flex size-11 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                        >
                            <BookOpen class="size-5" />
                        </div>
                        <div class="space-y-1">
                            <p class="text-sm font-semibold text-foreground">
                                No sections in {{ selectedGrade.name }} yet
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Add your first class section and assign a Class
                                Adviser to start enrolling learners.
                            </p>
                        </div>
                        <Button
                            size="sm"
                            class="gap-1.5"
                            @click="openCreateSectionDialog(selectedGrade)"
                        >
                            <Plus class="size-4" />
                            Add First Section
                        </Button>
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr
                                    class="border-b border-border/70 bg-muted/25 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                                >
                                    <th class="px-5 py-3">Section</th>
                                    <th class="px-4 py-3">Class Adviser</th>
                                    <th class="px-4 py-3">Learners</th>
                                    <th class="px-5 py-3 text-right">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/60">
                                <tr
                                    v-for="section in selectedGrade.sections"
                                    :key="section.id"
                                    class="transition-colors hover:bg-muted/20"
                                >
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-2.5">
                                            <div
                                                class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-sky-500/10 text-sky-600 dark:text-sky-400"
                                            >
                                                <BookOpen class="size-4" />
                                            </div>
                                            <span
                                                class="font-semibold text-foreground"
                                            >
                                                {{ section.name }}
                                            </span>
                                        </div>
                                    </td>

                                    <td class="px-4 py-3.5">
                                        <div
                                            v-if="section.adviser"
                                            class="flex items-center gap-2"
                                        >
                                            <Avatar class="size-7 shrink-0">
                                                <AvatarFallback
                                                    class="bg-amber-500/12 text-[10px] font-semibold text-amber-700 dark:text-amber-300"
                                                >
                                                    {{
                                                        getInitials(
                                                            section.adviser
                                                                .name,
                                                        )
                                                    }}
                                                </AvatarFallback>
                                            </Avatar>
                                            <div
                                                class="flex min-w-0 flex-col leading-tight"
                                            >
                                                <span
                                                    class="truncate text-xs font-medium text-foreground"
                                                >
                                                    {{ section.adviser.name }}
                                                </span>
                                                <span
                                                    class="truncate text-[11px] text-muted-foreground"
                                                >
                                                    {{ section.adviser.email }}
                                                </span>
                                            </div>
                                        </div>
                                        <button
                                            v-else
                                            type="button"
                                            class="inline-flex items-center gap-1.5 rounded-full border border-dashed border-amber-500/50 bg-amber-500/8 px-2.5 py-1 text-xs font-medium text-amber-700 transition-colors hover:bg-amber-500/15 dark:text-amber-300"
                                            @click="
                                                openEditSectionDialog(
                                                    selectedGrade,
                                                    section,
                                                )
                                            "
                                        >
                                            <UserPlus class="size-3" />
                                            Assign adviser
                                        </button>
                                    </td>

                                    <td class="px-4 py-3.5">
                                        <Badge
                                            variant="secondary"
                                            class="gap-1 font-medium tabular-nums"
                                        >
                                            <GraduationCap class="size-3" />
                                            {{ section.students_count }}
                                        </Badge>
                                    </td>

                                    <td class="px-5 py-3.5 text-right">
                                        <div
                                            class="inline-flex items-center justify-end gap-1"
                                        >
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                class="size-8"
                                                :aria-label="`Edit section ${section.name}`"
                                                @click="
                                                    openEditSectionDialog(
                                                        selectedGrade,
                                                        section,
                                                    )
                                                "
                                            >
                                                <Pencil class="size-3.5" />
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                class="size-8 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                                :aria-label="`Delete section ${section.name}`"
                                                @click="
                                                    openDeleteSectionDialog(
                                                        selectedGrade,
                                                        section,
                                                    )
                                                "
                                            >
                                                <Trash2 class="size-3.5" />
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </Card>

        <!-- Create / Edit Grade Level Dialog -->
        <Dialog v-model:open="isGradeDialogOpen">
            <DialogContent class="sm:max-w-md" @open-auto-focus.prevent>
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingGradeLevel
                                ? 'Edit Grade Level'
                                : 'Add Grade Level'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            editingGradeLevel
                                ? 'Update this grade level name or display order.'
                                : 'Create a grade level for a specific school campus.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="flex flex-col gap-4 pt-1"
                    @submit.prevent="submitGradeForm"
                >
                    <div
                        v-if="canSelectCampus && !editingGradeLevel"
                        class="flex flex-col gap-2"
                    >
                        <Label for="grade-campus">
                            School campus
                            <span class="font-normal text-destructive"
                                >(required)</span
                            >
                        </Label>
                        <CampusSelect
                            id="grade-campus"
                            v-model="gradeForm.tenant_id"
                            :campuses="campuses"
                            placeholder="Select a school campus"
                            :invalid="Boolean(gradeForm.errors.tenant_id)"
                        />
                        <InputError :message="gradeForm.errors.tenant_id" />
                    </div>

                    <div
                        v-else-if="editingGradeLevel"
                        class="flex items-center gap-2 rounded-lg border border-border/80 bg-muted/35 px-3 py-2 text-xs text-muted-foreground"
                    >
                        <Building2 class="size-4 shrink-0 text-primary" />
                        <span class="truncate font-medium text-foreground">
                            {{ editingGradeLevel.tenant.name }} ({{
                                editingGradeLevel.tenant.code
                            }})
                        </span>
                    </div>

                    <div class="flex flex-col gap-2">
                        <Label for="grade-name">
                            Grade level name
                            <span class="font-normal text-destructive"
                                >(required)</span
                            >
                        </Label>
                        <Input
                            id="grade-name"
                            v-model="gradeForm.name"
                            required
                            class="h-10"
                            placeholder="e.g., Grade 10"
                            :aria-invalid="Boolean(gradeForm.errors.name)"
                        />
                        <InputError :message="gradeForm.errors.name" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <Label for="grade-school-level">
                            School level band
                            <span class="font-normal text-destructive"
                                >(required)</span
                            >
                        </Label>
                        <Select v-model="gradeForm.school_level">
                            <SelectTrigger
                                id="grade-school-level"
                                class="h-10 w-full"
                            >
                                <SelectValue
                                    placeholder="Select school level"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="option in schoolLevelOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="gradeForm.errors.school_level" />
                    </div>

                    <div class="flex flex-col gap-2">
                        <Label for="grade-sort">Display order (optional)</Label>
                        <Input
                            id="grade-sort"
                            v-model.number="gradeForm.sort_order"
                            type="number"
                            min="0"
                            max="999"
                            class="h-10"
                            placeholder="e.g., 10"
                            :aria-invalid="Boolean(gradeForm.errors.sort_order)"
                        />
                        <InputError :message="gradeForm.errors.sort_order" />
                    </div>

                    <DialogFooter class="gap-2 border-t border-border/70 pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isGradeDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="gradeForm.processing">
                            <Spinner v-if="gradeForm.processing" />
                            {{
                                editingGradeLevel
                                    ? 'Save changes'
                                    : 'Create grade level'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Create / Edit Section Dialog -->
        <Dialog v-model:open="isSectionDialogOpen">
            <DialogContent class="sm:max-w-md" @open-auto-focus.prevent>
                <DialogHeader>
                    <DialogTitle>
                        {{ editingSection ? 'Edit Section' : 'Add Section' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            editingSection
                                ? 'Rename this class section.'
                                : 'Add a class section under the selected grade level.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="flex flex-col gap-4 pt-1"
                    @submit.prevent="submitSectionForm"
                >
                    <div
                        v-if="targetGradeLevel"
                        class="flex items-center gap-2.5 rounded-lg border border-border/80 bg-muted/35 px-3 py-2 text-xs"
                    >
                        <Layers class="size-4 shrink-0 text-primary" />
                        <div class="flex min-w-0 flex-col leading-tight">
                            <span class="font-semibold text-foreground">
                                {{ targetGradeLevel.name }}
                            </span>
                            <span class="truncate text-muted-foreground">
                                {{ targetGradeLevel.tenant.name }} ({{
                                    targetGradeLevel.tenant.code
                                }})
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <Label for="section-name">
                            Section name
                            <span class="font-normal text-destructive"
                                >(required)</span
                            >
                        </Label>
                        <Input
                            id="section-name"
                            v-model="sectionForm.name"
                            required
                            class="h-10"
                            placeholder="e.g., Narra"
                            :aria-invalid="Boolean(sectionForm.errors.name)"
                        />
                        <InputError :message="sectionForm.errors.name" />
                        <InputError
                            :message="sectionForm.errors.grade_level_id"
                        />
                    </div>

                    <div class="flex flex-col gap-2">
                        <Label for="section-adviser">
                            Class adviser (optional)
                        </Label>
                        <Select v-model="sectionForm.adviser_id">
                            <SelectTrigger
                                id="section-adviser"
                                class="h-10 w-full"
                            >
                                <SelectValue
                                    placeholder="Unassigned class adviser"
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">
                                    Unassigned
                                </SelectItem>
                                <SelectItem
                                    v-for="adviser in advisers"
                                    :key="adviser.id"
                                    :value="String(adviser.id)"
                                >
                                    {{ adviser.name }} ({{ adviser.email }})
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="sectionForm.errors.adviser_id" />
                    </div>

                    <DialogFooter class="gap-2 border-t border-border/70 pt-4">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isSectionDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="sectionForm.processing"
                        >
                            <Spinner v-if="sectionForm.processing" />
                            {{
                                editingSection ? 'Save changes' : 'Add section'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Delete Grade Level Dialog -->
        <Dialog v-model:open="isDeleteGradeDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete Grade Level</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete
                        <span class="font-semibold text-foreground">
                            {{ deletingGradeLevel?.name }}
                        </span>
                        and its empty sections? This action cannot be undone.
                    </DialogDescription>
                </DialogHeader>

                <InputError
                    :message="
                        (deleteGradeForm.errors as Record<string, string>)
                            .grade_level
                    "
                />

                <DialogFooter class="gap-2 pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="isDeleteGradeDialogOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="deleteGradeForm.processing"
                        @click="confirmDeleteGrade"
                    >
                        <Spinner v-if="deleteGradeForm.processing" />
                        Delete grade level
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Delete Section Dialog -->
        <Dialog v-model:open="isDeleteSectionDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete Section</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete section
                        <span class="font-semibold text-foreground">
                            {{ deletingSection?.section.name }}
                        </span>
                        from {{ deletingSection?.gradeName }}? This action
                        cannot be undone.
                    </DialogDescription>
                </DialogHeader>

                <InputError
                    :message="
                        (deleteSectionForm.errors as Record<string, string>)
                            .section
                    "
                />

                <DialogFooter class="gap-2 pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="isDeleteSectionDialogOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="deleteSectionForm.processing"
                        @click="confirmDeleteSection"
                    >
                        <Spinner v-if="deleteSectionForm.processing" />
                        Delete section
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
