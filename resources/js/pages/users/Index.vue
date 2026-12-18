<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    BookUser,
    Building2,
    Check,
    CheckCircle2,
    ClipboardList,
    Clock,
    Copy,
    Globe,
    GraduationCap,
    HeartHandshake,
    KeyRound,
    Link2,
    Pencil,
    Plus,
    RefreshCw,
    Search,
    Shield,
    ShieldCheck,
    Trash2,
    UserCheck,
    Users,
    X,
} from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import {
    approve as approveUser,
    regenerateEnrollmentCode,
    toggleStudentRegistration,
} from '@/actions/App/Http/Controllers/UserController';
import CampusSelect from '@/components/CampusSelect.vue';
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
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { getInitials } from '@/composables/useInitials';
import { index as gradeLevelsIndex } from '@/routes/grade-levels';
import { store as impersonateUser } from '@/routes/impersonation';
import {
    destroy as destroyUser,
    index as usersIndex,
    resetPassword as resetUserPassword,
    store as storeUser,
    update as updateUser,
} from '@/routes/users';
import type {
    GradeLevelOption,
    ManagedUser,
    Paginated,
    RoleOption,
    TenantSummary,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Users',
                href: usersIndex(),
            },
        ],
    },
});

type Props = {
    users: Paginated<ManagedUser>;
    filters: {
        search: string;
        role: string;
        tenant_id: string;
    };
    stats: {
        total: number;
        principals: number;
        registrars?: number;
        counselors: number;
        advisers?: number;
        students: number;
        pending_approvals?: number;
    };
    activeCampusEnrollment?: {
        id: number;
        name: string;
        code: string;
        enrollment_code: string | null;
        allow_student_registration: boolean;
    } | null;
    assignableRoles: RoleOption[];
    filterRoles: RoleOption[];
    campuses: TenantSummary[];
    gradeLevels: GradeLevelOption[];
    canSelectCampus: boolean;
};

const props = defineProps<Props>();
const page = usePage();

const authUser = computed(() => page.props.auth.user);
const currentTenant = computed(() => page.props.tenancy?.currentTenant ?? null);
const canManageAcademics = computed(() => {
    const roles = authUser.value?.roles ?? [];
    const permissions = authUser.value?.permissions ?? [];

    return (
        (roles.includes('principal') ||
            roles.includes('registrar') ||
            roles.includes('counselor')) &&
        permissions.includes('academics.view')
    );
});

const search = ref(props.filters.search);
const roleFilter = ref(props.filters.role || 'all');
const tenantFilter = ref(props.filters.tenant_id || 'all');

watch(
    () => props.filters.tenant_id,
    (nextTenantId) => {
        tenantFilter.value = nextTenantId || 'all';
    },
);

const hasActiveFilters = computed(
    () =>
        search.value.trim() !== '' ||
        roleFilter.value !== 'all' ||
        (props.canSelectCampus && tenantFilter.value !== 'all'),
);

function applyFilters(): void {
    router.get(
        usersIndex().url,
        {
            search: search.value.trim() || undefined,
            role: roleFilter.value !== 'all' ? roleFilter.value : undefined,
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
watch([roleFilter, tenantFilter], () => applyFilters());

function resetFilters(): void {
    search.value = '';
    roleFilter.value = 'all';

    if (props.canSelectCampus) {
        tenantFilter.value = 'all';
    }
}

function roleBadgeClasses(role: string | null): string {
    switch (role) {
        case 'admin':
            return 'border-indigo-500/25 bg-indigo-500/12 text-indigo-700 dark:text-indigo-300';
        case 'principal':
            return 'border-sky-500/25 bg-sky-500/12 text-sky-700 dark:text-sky-300';
        case 'registrar':
            return 'border-cyan-500/25 bg-cyan-500/12 text-cyan-700 dark:text-cyan-300';
        case 'counselor':
            return 'border-violet-500/25 bg-violet-500/12 text-violet-700 dark:text-violet-300';
        case 'adviser':
            return 'border-amber-500/25 bg-amber-500/12 text-amber-700 dark:text-amber-300';
        case 'student':
            return 'border-emerald-500/25 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300';
        default:
            return 'border-border bg-secondary text-secondary-foreground';
    }
}

function roleIcon(role: string) {
    switch (role) {
        case 'admin':
            return Shield;
        case 'principal':
            return ShieldCheck;
        case 'registrar':
            return ClipboardList;
        case 'counselor':
            return HeartHandshake;
        case 'adviser':
            return BookUser;
        default:
            return GraduationCap;
    }
}

// Create / Edit Dialog state
const isFormDialogOpen = ref(false);
const editingUser = ref<ManagedUser | null>(null);

const userForm = useForm({
    name: '',
    email: '',
    role: '',
    tenant_id: '',
    student_id_number: '',
    employee_id: '',
    grade_level_id: '',
    section_id: '',
    password: '',
    password_confirmation: '',
});

const selectedRoleRequiresCampus = computed(() => {
    const matched = props.assignableRoles.find(
        (item) => item.value === userForm.role,
    );

    return matched ? matched.campus_scoped : userForm.role !== 'admin';
});

const isStudentRoleSelected = computed(() => userForm.role === 'student');
const isEmployeeRoleSelected = computed(() => {
    const matched = props.assignableRoles.find(
        (item) => item.value === userForm.role,
    );

    if (matched) {
        return matched.is_employee;
    }

    return (
        userForm.role === 'principal' ||
        userForm.role === 'registrar' ||
        userForm.role === 'counselor' ||
        userForm.role === 'adviser'
    );
});

const availableGradeLevels = computed(() => {
    if (!userForm.tenant_id) {
        return [];
    }

    return props.gradeLevels.filter(
        (grade) => String(grade.tenant_id) === userForm.tenant_id,
    );
});

const availableSections = computed(() => {
    if (!userForm.grade_level_id) {
        return [];
    }

    const selectedGrade = availableGradeLevels.value.find(
        (grade) => String(grade.id) === userForm.grade_level_id,
    );

    return selectedGrade?.sections ?? [];
});

watch(
    () => userForm.tenant_id,
    () => {
        const gradeStillValid = availableGradeLevels.value.some(
            (grade) => String(grade.id) === userForm.grade_level_id,
        );

        if (!gradeStillValid) {
            userForm.grade_level_id = '';
            userForm.section_id = '';
        }
    },
);

watch(
    () => userForm.grade_level_id,
    () => {
        const sectionStillValid = availableSections.value.some(
            (section) => String(section.id) === userForm.section_id,
        );

        if (!sectionStillValid) {
            userForm.section_id = '';
        }
    },
);

function defaultTenantIdForForm(): string {
    if (!props.canSelectCampus) {
        return props.campuses[0] ? String(props.campuses[0].id) : '';
    }

    return '';
}

function openCreateDialog(): void {
    editingUser.value = null;
    userForm.clearErrors();

    userForm.defaults({
        name: '',
        email: '',
        role: '',
        tenant_id: defaultTenantIdForForm(),
        student_id_number: '',
        employee_id: '',
        grade_level_id: '',
        section_id: '',
        password: '',
        password_confirmation: '',
    });
    userForm.reset();
    isFormDialogOpen.value = true;
}

function openEditDialog(user: ManagedUser): void {
    editingUser.value = user;
    userForm.clearErrors();
    userForm.defaults({
        name: user.name,
        email: user.email,
        role: user.role ?? props.assignableRoles[0]?.value ?? 'student',
        tenant_id: user.tenant_id ? String(user.tenant_id) : '',
        student_id_number: user.student_id_number ?? '',
        employee_id: user.employee_id ?? '',
        grade_level_id: user.grade_level_id ? String(user.grade_level_id) : '',
        section_id: user.section_id ? String(user.section_id) : '',
        password: '',
        password_confirmation: '',
    });
    userForm.reset();
    isFormDialogOpen.value = true;
}

function submitUserForm(): void {
    if (editingUser.value) {
        userForm.put(updateUser(editingUser.value.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                isFormDialogOpen.value = false;
            },
        });

        return;
    }

    userForm.post(storeUser().url, {
        preserveScroll: true,
        onSuccess: () => {
            isFormDialogOpen.value = false;
        },
    });
}

// Enrollment Code & Learner Approval Actions
const approvingUserId = ref<number | null>(null);
const updatingEnrollment = ref(false);
const copiedItem = ref<'code' | 'link' | null>(null);

function handleApproveUser(user: ManagedUser): void {
    if (approvingUserId.value !== null) {
        return;
    }

    approvingUserId.value = user.id;

    router.post(
        approveUser(user.id).url,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                approvingUserId.value = null;
            },
        },
    );
}

function handleRegenerateEnrollmentCode(): void {
    if (!props.activeCampusEnrollment || updatingEnrollment.value) {
        return;
    }

    updatingEnrollment.value = true;

    router.post(
        regenerateEnrollmentCode(props.activeCampusEnrollment.id).url,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                updatingEnrollment.value = false;
            },
        },
    );
}

function handleToggleStudentRegistration(): void {
    if (!props.activeCampusEnrollment || updatingEnrollment.value) {
        return;
    }

    updatingEnrollment.value = true;

    router.patch(
        toggleStudentRegistration(props.activeCampusEnrollment.id).url,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                updatingEnrollment.value = false;
            },
        },
    );
}

async function copyEnrollmentText(type: 'code' | 'link'): Promise<void> {
    const code = props.activeCampusEnrollment?.enrollment_code;

    if (!code) {
        return;
    }

    const value =
        type === 'code'
            ? code
            : `${window.location.origin}/register?code=${encodeURIComponent(code)}`;

    try {
        await navigator.clipboard.writeText(value);
        copiedItem.value = type;
        window.setTimeout(() => {
            if (copiedItem.value === type) {
                copiedItem.value = null;
            }
        }, 2000);
    } catch {
        // Clipboard API unavailable
    }
}

// Reset Password Dialog state
const resettingPasswordUser = ref<ManagedUser | null>(null);
const isResetPasswordDialogOpen = computed({
    get: () => resettingPasswordUser.value !== null,
    set: (value: boolean) => {
        if (!value) {
            resettingPasswordUser.value = null;
            resetPasswordForm.clearErrors();
            resetPasswordForm.reset();
        }
    },
});

const resetPasswordForm = useForm({
    password: '',
    password_confirmation: '',
});

function openResetPasswordDialog(user: ManagedUser): void {
    resetPasswordForm.clearErrors();
    resetPasswordForm.reset();
    resettingPasswordUser.value = user;
}

function submitResetPassword(): void {
    if (!resettingPasswordUser.value) {
        return;
    }

    resetPasswordForm.put(
        resetUserPassword(resettingPasswordUser.value.id).url,
        {
            preserveScroll: true,
            onSuccess: () => {
                resettingPasswordUser.value = null;
                resetPasswordForm.reset();
            },
        },
    );
}

// Delete Dialog state
const impersonatingUserId = ref<number | null>(null);

function handleImpersonate(user: ManagedUser): void {
    if (!user.can_impersonate || impersonatingUserId.value !== null) {
        return;
    }

    impersonatingUserId.value = user.id;

    router.post(
        impersonateUser(user.id).url,
        {},
        {
            onFinish: () => {
                impersonatingUserId.value = null;
            },
        },
    );
}

const deletingUser = ref<ManagedUser | null>(null);
const isDeleteDialogOpen = computed({
    get: () => deletingUser.value !== null,
    set: (value: boolean) => {
        if (!value) {
            deletingUser.value = null;
        }
    },
});

const deleteForm = useForm({});

function openDeleteDialog(user: ManagedUser): void {
    deletingUser.value = user;
}

function confirmDelete(): void {
    if (!deletingUser.value) {
        return;
    }

    deleteForm.delete(destroyUser(deletingUser.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            deletingUser.value = null;
        },
    });
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="User Management" />

        <!-- Page Header -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1
                        class="text-2xl font-bold tracking-tight text-foreground"
                    >
                        User Management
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
                    {{
                        canSelectCampus
                            ? 'Manage school principals, registrars, guidance associates, class advisers, learners, and division administrators across campuses.'
                            : 'Manage authorized school personnel, class advisers, and learners within your school campus.'
                    }}
                </p>
            </div>
            <Button
                class="w-fit gap-2 shadow-xs"
                @click="openCreateDialog"
                data-test="add-user-button"
            >
                <Plus class="size-4" />
                Add User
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
                        Total Users
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <Users class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.total }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Accounts in current view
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
                        Principals
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-sky-500/12 text-sky-600 dark:text-sky-400"
                    >
                        <ShieldCheck class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.principals }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Campus leadership accounts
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
                        Guidance Counselors
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-violet-500/12 text-violet-600 dark:text-violet-400"
                    >
                        <HeartHandshake class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.counselors }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Student support staff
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
                        Students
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
                        Active student accounts
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Campus Student Self-Registration & Enrollment Code Card -->
        <Card
            v-if="activeCampusEnrollment"
            class="border-border/80 bg-muted/15 shadow-xs"
        >
            <CardContent
                class="flex flex-col gap-4 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex flex-col gap-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-foreground">
                            Student Self-Registration Code
                        </span>
                        <Badge
                            variant="outline"
                            class="text-[11px]"
                            :class="
                                activeCampusEnrollment.allow_student_registration
                                    ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                    : 'border-border bg-muted text-muted-foreground'
                            "
                        >
                            {{
                                activeCampusEnrollment.allow_student_registration
                                    ? 'Open'
                                    : 'Paused'
                            }}
                        </Badge>
                        <Badge
                            v-if="(stats.pending_approvals ?? 0) > 0"
                            variant="outline"
                            class="gap-1 border-amber-500/30 bg-amber-500/10 text-[11px] text-amber-700 dark:text-amber-300"
                        >
                            <Clock class="size-3" />
                            {{ stats.pending_approvals }} Pending Approval
                        </Badge>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Share this code with
                        <strong class="text-foreground">{{
                            activeCampusEnrollment.name
                        }}</strong>
                        learners to lock their registration to this campus. New
                        registrations require approval below.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div
                        class="flex items-center gap-2 rounded-lg border border-primary/25 bg-background px-3 py-1.5"
                    >
                        <KeyRound class="size-3.5 text-primary" />
                        <span
                            class="font-mono text-sm font-bold tracking-wider text-foreground"
                        >
                            {{
                                activeCampusEnrollment.enrollment_code ||
                                'Not set'
                            }}
                        </span>
                    </div>

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-8 gap-1.5 text-xs"
                        :disabled="!activeCampusEnrollment.enrollment_code"
                        @click="copyEnrollmentText('code')"
                    >
                        <Check
                            v-if="copiedItem === 'code'"
                            class="size-3.5 text-emerald-600"
                        />
                        <Copy v-else class="size-3.5" />
                        {{ copiedItem === 'code' ? 'Copied' : 'Copy Code' }}
                    </Button>

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-8 gap-1.5 text-xs"
                        :disabled="!activeCampusEnrollment.enrollment_code"
                        @click="copyEnrollmentText('link')"
                    >
                        <Check
                            v-if="copiedItem === 'link'"
                            class="size-3.5 text-emerald-600"
                        />
                        <Link2 v-else class="size-3.5" />
                        {{ copiedItem === 'link' ? 'Copied' : 'Copy Link' }}
                    </Button>

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="h-8 gap-1.5 text-xs"
                        :disabled="updatingEnrollment"
                        @click="handleRegenerateEnrollmentCode"
                    >
                        <RefreshCw class="size-3.5" />
                        Regenerate
                    </Button>

                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="h-8 text-xs"
                        :disabled="updatingEnrollment"
                        @click="handleToggleStudentRegistration"
                    >
                        {{
                            activeCampusEnrollment.allow_student_registration
                                ? 'Pause'
                                : 'Enable'
                        }}
                    </Button>
                </div>
            </CardContent>
        </Card>

        <!-- Users Directory Card -->
        <Card class="border-border/80 shadow-xs">
            <CardHeader class="gap-4 border-b border-border/70 pb-5">
                <div>
                    <CardTitle class="text-base">User Directory</CardTitle>
                    <CardDescription>
                        Filter by role, search by name or student ID, and manage
                        account assignments.
                    </CardDescription>
                </div>

                <!-- Filters -->
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                    <div class="relative flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            type="search"
                            placeholder="Search by name, email, student ID, or employee ID..."
                            class="h-10 pl-9"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Select v-model="roleFilter">
                            <SelectTrigger class="h-10 w-44">
                                <SelectValue placeholder="All roles" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">All roles</SelectItem>
                                <SelectItem
                                    v-for="roleOption in filterRoles"
                                    :key="roleOption.value"
                                    :value="roleOption.value"
                                >
                                    {{ roleOption.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>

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
                    v-if="users.data.length === 0"
                    class="flex flex-col items-center justify-center gap-3 px-6 py-14 text-center"
                >
                    <div
                        class="flex size-12 items-center justify-center rounded-2xl bg-primary/10 text-primary"
                    >
                        <Users class="size-6" />
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-semibold text-foreground">
                            No users found
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                hasActiveFilters
                                    ? 'Try clearing or adjusting your search filters.'
                                    : 'Add a principal, guidance counselor, or student to get started.'
                            }}
                        </p>
                    </div>
                    <Button
                        v-if="!hasActiveFilters"
                        size="sm"
                        class="mt-1 gap-1.5"
                        @click="openCreateDialog"
                    >
                        <Plus class="size-4" />
                        Add User
                    </Button>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr
                                class="border-b border-border/70 bg-muted/40 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                <th class="px-5 py-3.5">User</th>
                                <th class="px-5 py-3.5">Role</th>
                                <th class="px-5 py-3.5">School Campus</th>
                                <th class="px-5 py-3.5">ID / Details</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            <tr
                                v-for="managedUser in users.data"
                                :key="managedUser.id"
                                class="transition-colors hover:bg-muted/30"
                            >
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <Avatar class="size-9 rounded-lg">
                                            <AvatarFallback
                                                class="rounded-lg bg-primary/12 text-xs font-semibold text-primary"
                                            >
                                                {{
                                                    getInitials(
                                                        managedUser.name,
                                                    )
                                                }}
                                            </AvatarFallback>
                                        </Avatar>
                                        <div class="flex flex-col">
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <span
                                                    class="font-semibold text-foreground"
                                                >
                                                    {{ managedUser.name }}
                                                </span>
                                                <Badge
                                                    v-if="
                                                        authUser?.id ===
                                                        managedUser.id
                                                    "
                                                    variant="outline"
                                                    class="text-[10px]"
                                                >
                                                    You
                                                </Badge>
                                                <Badge
                                                    v-if="
                                                        managedUser.is_approved ===
                                                        false
                                                    "
                                                    variant="outline"
                                                    class="gap-1 border-amber-500/30 bg-amber-500/10 text-[10px] text-amber-700 dark:text-amber-300"
                                                >
                                                    <Clock class="size-2.5" />
                                                    Pending Approval
                                                </Badge>
                                            </div>
                                            <span
                                                class="text-xs text-muted-foreground"
                                            >
                                                {{ managedUser.email }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4">
                                    <Badge
                                        :class="
                                            roleBadgeClasses(managedUser.role)
                                        "
                                    >
                                        {{ managedUser.role_label }}
                                    </Badge>
                                </td>

                                <td class="px-5 py-4">
                                    <div
                                        v-if="managedUser.tenant"
                                        class="flex flex-col"
                                    >
                                        <span
                                            class="font-medium text-foreground"
                                        >
                                            {{ managedUser.tenant.name }}
                                        </span>
                                        <span
                                            class="font-mono text-xs text-muted-foreground"
                                        >
                                            {{ managedUser.tenant.code }}
                                        </span>
                                    </div>
                                    <span
                                        v-else-if="managedUser.role === 'admin'"
                                        class="text-xs font-medium text-muted-foreground"
                                    >
                                        Global (All Campuses)
                                    </span>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground/70"
                                    >
                                        Unassigned
                                    </span>
                                </td>

                                <td class="px-5 py-4">
                                    <div
                                        v-if="
                                            managedUser.student_id_number ||
                                            managedUser.grade_level ||
                                            managedUser.section
                                        "
                                        class="flex flex-col text-xs"
                                    >
                                        <span
                                            v-if="managedUser.student_id_number"
                                            class="font-mono font-medium text-foreground"
                                        >
                                            {{ managedUser.student_id_number }}
                                        </span>
                                        <span
                                            v-if="
                                                managedUser.grade_level ||
                                                managedUser.section
                                            "
                                            class="text-muted-foreground"
                                        >
                                            {{
                                                [
                                                    managedUser.grade_level,
                                                    managedUser.section,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' • ')
                                            }}
                                        </span>
                                    </div>
                                    <div
                                        v-else-if="managedUser.employee_id"
                                        class="flex flex-col text-xs"
                                    >
                                        <span
                                            class="font-mono font-medium text-foreground"
                                        >
                                            {{ managedUser.employee_id }}
                                        </span>
                                        <span class="text-muted-foreground">
                                            Employee ID
                                        </span>
                                    </div>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground/60"
                                    >
                                        &mdash;
                                    </span>
                                </td>

                                <td class="px-5 py-4 text-right">
                                    <div
                                        v-if="
                                            managedUser.can_impersonate ||
                                            managedUser.can_update ||
                                            managedUser.can_delete
                                        "
                                        class="inline-flex items-center justify-end gap-1.5"
                                    >
                                        <Button
                                            v-if="managedUser.can_impersonate"
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            class="h-8 gap-1.5 px-2.5 text-xs"
                                            :disabled="
                                                impersonatingUserId !== null
                                            "
                                            :title="`Impersonate ${managedUser.name}`"
                                            :aria-label="`Impersonate ${managedUser.name}`"
                                            data-test="impersonate-user-button"
                                            @click="
                                                handleImpersonate(managedUser)
                                            "
                                        >
                                            <UserCheck class="size-3.5" />
                                            Impersonate
                                        </Button>
                                        <Button
                                            v-if="
                                                managedUser.can_update &&
                                                managedUser.is_approved ===
                                                    false
                                            "
                                            type="button"
                                            size="sm"
                                            class="h-8 gap-1.5 bg-emerald-600 px-2.5 text-xs text-white hover:bg-emerald-700"
                                            :disabled="approvingUserId !== null"
                                            data-test="approve-user-button"
                                            @click="
                                                handleApproveUser(managedUser)
                                            "
                                        >
                                            <CheckCircle2 class="size-3.5" />
                                            Approve
                                        </Button>
                                        <Button
                                            v-if="managedUser.can_update"
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            class="h-8 gap-1.5 px-2.5 text-xs"
                                            :title="`Reset password for ${managedUser.name}`"
                                            :aria-label="`Reset password for ${managedUser.name}`"
                                            data-test="reset-password-button"
                                            @click="
                                                openResetPasswordDialog(
                                                    managedUser,
                                                )
                                            "
                                        >
                                            <KeyRound class="size-3.5" />
                                            Reset Password
                                        </Button>
                                        <Button
                                            v-if="managedUser.can_update"
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="size-8"
                                            :aria-label="`Edit ${managedUser.name}`"
                                            @click="openEditDialog(managedUser)"
                                        >
                                            <Pencil class="size-4" />
                                        </Button>
                                        <Button
                                            v-if="managedUser.can_delete"
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="size-8 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                            :aria-label="`Delete ${managedUser.name}`"
                                            @click="
                                                openDeleteDialog(managedUser)
                                            "
                                        >
                                            <Trash2 class="size-4" />
                                        </Button>
                                    </div>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground/70"
                                    >
                                        Protected
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div
                    v-if="users.total > 0"
                    class="flex flex-col items-center justify-between gap-3 border-t border-border/70 px-5 py-3.5 text-xs text-muted-foreground sm:flex-row"
                >
                    <span>
                        Showing {{ users.from }} to {{ users.to }} of
                        {{ users.total }} users
                    </span>
                    <div
                        v-if="users.last_page > 1"
                        class="flex items-center gap-2"
                    >
                        <Button
                            v-if="users.prev_page_url"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <Link :href="users.prev_page_url" preserve-scroll>
                                Previous
                            </Link>
                        </Button>
                        <Button v-else variant="outline" size="sm" disabled>
                            Previous
                        </Button>

                        <span class="px-1 font-medium text-foreground">
                            Page {{ users.current_page }} of
                            {{ users.last_page }}
                        </span>

                        <Button
                            v-if="users.next_page_url"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <Link :href="users.next_page_url" preserve-scroll>
                                Next
                            </Link>
                        </Button>
                        <Button v-else variant="outline" size="sm" disabled>
                            Next
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Create / Edit User Drawer -->
        <Sheet v-model:open="isFormDialogOpen">
            <SheetContent
                side="right"
                class="flex h-full w-full flex-col gap-0 p-0 sm:max-w-xl"
                @open-auto-focus.prevent
            >
                <SheetHeader class="border-b border-border/70 px-6 py-5 pr-12">
                    <SheetTitle>
                        {{ editingUser ? 'Edit User Account' : 'Add New User' }}
                    </SheetTitle>
                    <SheetDescription>
                        {{
                            editingUser
                                ? 'Update school campus assignment, account role, or profile details.'
                                : 'Choose a school campus and role, then fill in the account details below.'
                        }}
                    </SheetDescription>
                </SheetHeader>

                <form
                    class="flex min-h-0 flex-1 flex-col"
                    @submit.prevent="submitUserForm"
                >
                    <div
                        class="flex flex-1 flex-col gap-5 overflow-y-auto px-6 py-5"
                    >
                        <!-- Section 1: School Campus -->
                        <div
                            v-if="canSelectCampus"
                            class="flex flex-col gap-3.5"
                        >
                            <p
                                class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                1. School Campus
                            </p>

                            <div
                                v-if="selectedRoleRequiresCampus"
                                class="flex min-w-0 flex-col gap-2"
                            >
                                <Label for="user-campus">
                                    School campus
                                    <span class="font-normal text-destructive"
                                        >(required)</span
                                    >
                                </Label>
                                <CampusSelect
                                    id="user-campus"
                                    v-model="userForm.tenant_id"
                                    :campuses="campuses"
                                    placeholder="Select School Campus"
                                    :invalid="
                                        Boolean(userForm.errors.tenant_id)
                                    "
                                />
                                <InputError
                                    :message="userForm.errors.tenant_id"
                                />
                            </div>

                            <div
                                v-else
                                class="flex items-center gap-2.5 rounded-xl border border-primary/20 bg-primary/8 px-3.5 py-2.5 text-xs text-primary"
                            >
                                <Globe class="size-4 shrink-0" />
                                <span>
                                    System Administrators have global access
                                    across all school campuses.
                                </span>
                            </div>
                        </div>

                        <!-- Section 2: Account Role -->
                        <div
                            class="flex flex-col gap-3.5"
                            :class="
                                canSelectCampus
                                    ? 'border-t border-border/70 pt-4'
                                    : ''
                            "
                        >
                            <p
                                class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                {{
                                    canSelectCampus
                                        ? '2. Account Role'
                                        : '1. Account Role'
                                }}
                            </p>

                            <div class="flex min-w-0 flex-col gap-2">
                                <Label for="user-role">
                                    Account role
                                    <span class="font-normal text-destructive"
                                        >(required)</span
                                    >
                                </Label>
                                <Select v-model="userForm.role" required>
                                    <SelectTrigger
                                        id="user-role"
                                        class="h-10 w-full"
                                        :aria-invalid="
                                            Boolean(userForm.errors.role)
                                        "
                                    >
                                        <SelectValue
                                            placeholder="Select Role"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="roleOption in assignableRoles"
                                            :key="roleOption.value"
                                            :value="roleOption.value"
                                        >
                                            <span
                                                class="inline-flex items-center gap-2"
                                            >
                                                <component
                                                    :is="
                                                        roleIcon(
                                                            roleOption.value,
                                                        )
                                                    "
                                                    class="size-3.5 shrink-0 text-muted-foreground"
                                                />
                                                <span>{{
                                                    roleOption.label
                                                }}</span>
                                            </span>
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError :message="userForm.errors.role" />
                            </div>
                        </div>

                        <!-- Section 3: Personal & Academic / Staff Details -->
                        <div
                            class="flex flex-col gap-3.5 border-t border-border/70 pt-4"
                        >
                            <p
                                class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                {{
                                    canSelectCampus
                                        ? '3. Account Details'
                                        : '2. Account Details'
                                }}
                            </p>

                            <div
                                v-if="isEmployeeRoleSelected"
                                class="flex flex-col gap-2"
                            >
                                <Label for="user-employee-id">
                                    Employee ID
                                    <span class="font-normal text-destructive"
                                        >(required)</span
                                    >
                                </Label>
                                <Input
                                    id="user-employee-id"
                                    v-model="userForm.employee_id"
                                    required
                                    class="h-10"
                                    placeholder="e.g., EMP-2026-001"
                                    :aria-invalid="
                                        Boolean(userForm.errors.employee_id)
                                    "
                                />
                                <InputError
                                    :message="userForm.errors.employee_id"
                                />
                            </div>

                            <div
                                v-if="isStudentRoleSelected"
                                class="flex flex-col gap-2"
                            >
                                <Label for="user-student-id">
                                    Student ID
                                    <span class="font-normal text-destructive"
                                        >(required)</span
                                    >
                                </Label>
                                <Input
                                    id="user-student-id"
                                    v-model="userForm.student_id_number"
                                    required
                                    class="h-10"
                                    placeholder="e.g., 2026-00142"
                                    :aria-invalid="
                                        Boolean(
                                            userForm.errors.student_id_number,
                                        )
                                    "
                                />
                                <InputError
                                    :message="userForm.errors.student_id_number"
                                />
                            </div>

                            <div class="flex flex-col gap-2">
                                <Label for="user-name">
                                    Full name
                                    <span class="font-normal text-destructive"
                                        >(required)</span
                                    >
                                </Label>
                                <Input
                                    id="user-name"
                                    v-model="userForm.name"
                                    required
                                    class="h-10"
                                    placeholder="e.g., Maria Santos"
                                    :aria-invalid="
                                        Boolean(userForm.errors.name)
                                    "
                                />
                                <InputError :message="userForm.errors.name" />
                            </div>

                            <div class="flex flex-col gap-2">
                                <Label for="user-email">
                                    School email
                                    <span class="font-normal text-destructive"
                                        >(required)</span
                                    >
                                </Label>
                                <Input
                                    id="user-email"
                                    v-model="userForm.email"
                                    type="email"
                                    required
                                    class="h-10"
                                    placeholder="name@school.edu"
                                    :aria-invalid="
                                        Boolean(userForm.errors.email)
                                    "
                                />
                                <InputError :message="userForm.errors.email" />
                            </div>

                            <template v-if="isStudentRoleSelected">
                                <div class="flex min-w-0 flex-col gap-2">
                                    <Label for="user-grade-level">
                                        Grade
                                        <span
                                            class="font-normal text-destructive"
                                            >(required)</span
                                        >
                                    </Label>
                                    <Select
                                        v-model="userForm.grade_level_id"
                                        :disabled="
                                            !userForm.tenant_id ||
                                            availableGradeLevels.length === 0
                                        "
                                    >
                                        <SelectTrigger
                                            id="user-grade-level"
                                            class="h-10 w-full"
                                            :aria-invalid="
                                                Boolean(
                                                    userForm.errors
                                                        .grade_level_id,
                                                )
                                            "
                                        >
                                            <SelectValue
                                                :placeholder="
                                                    !userForm.tenant_id
                                                        ? 'Select a school campus first'
                                                        : availableGradeLevels.length ===
                                                            0
                                                          ? 'No grade levels configured for this campus'
                                                          : 'Select a grade level'
                                                "
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="grade in availableGradeLevels"
                                                :key="grade.id"
                                                :value="String(grade.id)"
                                            >
                                                {{ grade.name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <p
                                        v-if="
                                            userForm.tenant_id &&
                                            availableGradeLevels.length === 0
                                        "
                                        class="text-xs text-muted-foreground"
                                    >
                                        No grade levels yet for this campus.
                                        <Link
                                            v-if="canManageAcademics"
                                            :href="
                                                gradeLevelsIndex({
                                                    query: {
                                                        tenant_id:
                                                            userForm.tenant_id,
                                                    },
                                                })
                                            "
                                            class="font-medium text-primary hover:underline"
                                        >
                                            Manage Grades &amp; Sections
                                        </Link>
                                        <span v-else>
                                            Ask the campus principal or guidance
                                            counselor to configure them.
                                        </span>
                                    </p>
                                    <InputError
                                        :message="
                                            userForm.errors.grade_level_id
                                        "
                                    />
                                </div>

                                <div class="flex min-w-0 flex-col gap-2">
                                    <Label for="user-section">
                                        Section
                                        <span
                                            class="font-normal text-destructive"
                                            >(required)</span
                                        >
                                    </Label>
                                    <Select
                                        v-model="userForm.section_id"
                                        :disabled="
                                            !userForm.grade_level_id ||
                                            availableSections.length === 0
                                        "
                                    >
                                        <SelectTrigger
                                            id="user-section"
                                            class="h-10 w-full"
                                            :aria-invalid="
                                                Boolean(
                                                    userForm.errors.section_id,
                                                )
                                            "
                                        >
                                            <SelectValue
                                                :placeholder="
                                                    !userForm.grade_level_id
                                                        ? 'Select a grade level first'
                                                        : availableSections.length ===
                                                            0
                                                          ? 'No sections configured for this grade'
                                                          : 'Select a section'
                                                "
                                            />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="section in availableSections"
                                                :key="section.id"
                                                :value="String(section.id)"
                                            >
                                                {{ section.name }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <p
                                        v-if="
                                            userForm.grade_level_id &&
                                            availableSections.length === 0
                                        "
                                        class="text-xs text-muted-foreground"
                                    >
                                        No sections yet under this grade level.
                                        <Link
                                            v-if="canManageAcademics"
                                            :href="
                                                gradeLevelsIndex({
                                                    query: {
                                                        tenant_id:
                                                            userForm.tenant_id,
                                                    },
                                                })
                                            "
                                            class="font-medium text-primary hover:underline"
                                        >
                                            Add sections
                                        </Link>
                                        <span v-else>
                                            Ask the campus principal or guidance
                                            counselor to add them.
                                        </span>
                                    </p>
                                    <InputError
                                        :message="userForm.errors.section_id"
                                    />
                                </div>
                            </template>
                        </div>

                        <!-- Section 4: Password (Create Only) -->
                        <div
                            v-if="!editingUser"
                            class="flex flex-col gap-3.5 border-t border-border/70 pt-4"
                        >
                            <p
                                class="text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                {{
                                    canSelectCampus
                                        ? '4. Account Security'
                                        : '3. Account Security'
                                }}
                            </p>

                            <div class="flex flex-col gap-3.5">
                                <div class="flex flex-col gap-2">
                                    <Label for="user-password">
                                        Password
                                        <span
                                            class="font-normal text-destructive"
                                            >(required)</span
                                        >
                                    </Label>
                                    <PasswordInput
                                        id="user-password"
                                        v-model="userForm.password"
                                        required
                                        autocomplete="new-password"
                                        class="h-10"
                                        placeholder="Create password"
                                        :aria-invalid="
                                            Boolean(userForm.errors.password)
                                        "
                                    />
                                    <InputError
                                        :message="userForm.errors.password"
                                    />
                                </div>

                                <div class="flex flex-col gap-2">
                                    <Label for="user-password-confirmation">
                                        Confirm password
                                        <span
                                            class="font-normal text-destructive"
                                            >(required)</span
                                        >
                                    </Label>
                                    <PasswordInput
                                        id="user-password-confirmation"
                                        v-model="userForm.password_confirmation"
                                        required
                                        autocomplete="new-password"
                                        class="h-10"
                                        placeholder="Re-enter password"
                                        :aria-invalid="
                                            Boolean(
                                                userForm.errors
                                                    .password_confirmation,
                                            )
                                        "
                                    />
                                    <InputError
                                        :message="
                                            userForm.errors
                                                .password_confirmation
                                        "
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <SheetFooter
                        class="mt-0 flex-row items-center justify-end gap-2 border-t border-border/70 bg-muted/20 px-6 py-4"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            @click="isFormDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="userForm.processing">
                            <Spinner v-if="userForm.processing" />
                            {{ editingUser ? 'Save changes' : 'Create user' }}
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>

        <!-- Reset Password Dialog -->
        <Dialog v-model:open="isResetPasswordDialogOpen">
            <DialogContent class="sm:max-w-md" @open-auto-focus.prevent>
                <DialogHeader>
                    <DialogTitle>Reset Password</DialogTitle>
                    <DialogDescription>
                        Set a new password for
                        <span class="font-semibold text-foreground">
                            {{ resettingPasswordUser?.name }}
                        </span>
                        ({{ resettingPasswordUser?.email }}).
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="flex flex-col gap-4 py-2"
                    @submit.prevent="submitResetPassword"
                >
                    <div class="flex flex-col gap-2">
                        <Label for="reset-user-password">
                            New password
                            <span class="text-destructive">*</span>
                        </Label>
                        <PasswordInput
                            id="reset-user-password"
                            v-model="resetPasswordForm.password"
                            required
                            autocomplete="new-password"
                            class="h-10"
                            placeholder="Enter new password"
                            :aria-invalid="
                                Boolean(resetPasswordForm.errors.password)
                            "
                        />
                        <InputError
                            :message="resetPasswordForm.errors.password"
                        />
                    </div>

                    <div class="flex flex-col gap-2">
                        <Label for="reset-user-password-confirmation">
                            Confirm new password
                            <span class="text-destructive">*</span>
                        </Label>
                        <PasswordInput
                            id="reset-user-password-confirmation"
                            v-model="resetPasswordForm.password_confirmation"
                            required
                            autocomplete="new-password"
                            class="h-10"
                            placeholder="Re-enter new password"
                            :aria-invalid="
                                Boolean(
                                    resetPasswordForm.errors
                                        .password_confirmation,
                                )
                            "
                        />
                        <InputError
                            :message="
                                resetPasswordForm.errors.password_confirmation
                            "
                        />
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isResetPasswordDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="resetPasswordForm.processing"
                        >
                            <Spinner v-if="resetPasswordForm.processing" />
                            Reset password
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Delete Confirmation Dialog -->
        <Dialog v-model:open="isDeleteDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete User Account</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete
                        <span class="font-semibold text-foreground">
                            {{ deletingUser?.name }}
                        </span>
                        ({{ deletingUser?.email }})? This action cannot be
                        undone.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter class="gap-2 pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="isDeleteDialogOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="deleteForm.processing"
                        @click="confirmDelete"
                    >
                        <Spinner v-if="deleteForm.processing" />
                        Delete user
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
