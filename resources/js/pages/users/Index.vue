<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    Building2,
    GraduationCap,
    HeartHandshake,
    Pencil,
    Plus,
    Search,
    ShieldCheck,
    Trash2,
    Users,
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
    destroy as destroyUser,
    index as usersIndex,
    store as storeUser,
    update as updateUser,
} from '@/routes/users';
import type {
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
        counselors: number;
        students: number;
    };
    assignableRoles: RoleOption[];
    filterRoles: RoleOption[];
    campuses: TenantSummary[];
    canSelectCampus: boolean;
};

const props = defineProps<Props>();
const page = usePage();

const authUser = computed(() => page.props.auth.user);
const currentTenant = computed(() => page.props.tenancy?.currentTenant ?? null);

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
        case 'counselor':
            return 'border-violet-500/25 bg-violet-500/12 text-violet-700 dark:text-violet-300';
        case 'student':
            return 'border-emerald-500/25 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300';
        default:
            return 'border-border bg-secondary text-secondary-foreground';
    }
}

// Create / Edit Dialog state
const isFormDialogOpen = ref(false);
const editingUser = ref<ManagedUser | null>(null);

const userForm = useForm({
    name: '',
    email: '',
    role: 'student',
    tenant_id: '',
    student_id_number: '',
    grade_level: '',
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

function defaultTenantIdForForm(): string {
    if (!props.canSelectCampus) {
        return props.campuses[0] ? String(props.campuses[0].id) : '';
    }

    if (tenantFilter.value !== 'all') {
        return tenantFilter.value;
    }

    if (currentTenant.value) {
        return String(currentTenant.value.id);
    }

    return props.campuses[0] ? String(props.campuses[0].id) : '';
}

function openCreateDialog(): void {
    editingUser.value = null;
    userForm.clearErrors();
    const defaultRole = props.assignableRoles.some((r) => r.value === 'student')
        ? 'student'
        : (props.assignableRoles[0]?.value ?? 'student');

    userForm.defaults({
        name: '',
        email: '',
        role: defaultRole,
        tenant_id: defaultTenantIdForForm(),
        student_id_number: '',
        grade_level: '',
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
        grade_level: user.grade_level ?? '',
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

// Delete Dialog state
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
                            ? 'Manage principals, guidance counselors, students, and system administrators across campuses.'
                            : 'Manage guidance counselors and student accounts within your school campus.'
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
                            placeholder="Search by name, email, or student ID..."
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

                        <Select v-if="canSelectCampus" v-model="tenantFilter">
                            <SelectTrigger class="h-10 w-52">
                                <SelectValue placeholder="All campuses" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">
                                    All campuses
                                </SelectItem>
                                <SelectItem
                                    v-for="campus in campuses"
                                    :key="campus.id"
                                    :value="String(campus.id)"
                                >
                                    {{ campus.name }} ({{ campus.code }})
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
                                <th class="px-5 py-3.5">Student Info</th>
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
                                            managedUser.grade_level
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
                                            v-if="managedUser.grade_level"
                                            class="text-muted-foreground"
                                        >
                                            {{ managedUser.grade_level }}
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
                                            managedUser.can_update ||
                                            managedUser.can_delete
                                        "
                                        class="inline-flex items-center justify-end gap-1"
                                    >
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

        <!-- Create / Edit User Dialog -->
        <Dialog v-model:open="isFormDialogOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>
                        {{ editingUser ? 'Edit User Account' : 'Add New User' }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            editingUser
                                ? 'Update account details, role, or campus assignment.'
                                : 'Create a verified account with role and campus access.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <form class="grid gap-4 py-2" @submit.prevent="submitUserForm">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="user-name">Full name</Label>
                            <Input
                                id="user-name"
                                v-model="userForm.name"
                                required
                                placeholder="e.g., Maria Santos"
                                :aria-invalid="Boolean(userForm.errors.name)"
                            />
                            <InputError :message="userForm.errors.name" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="user-email">School email</Label>
                            <Input
                                id="user-email"
                                v-model="userForm.email"
                                type="email"
                                required
                                placeholder="name@school.edu"
                                :aria-invalid="Boolean(userForm.errors.email)"
                            />
                            <InputError :message="userForm.errors.email" />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="user-role">Role</Label>
                            <Select v-model="userForm.role">
                                <SelectTrigger id="user-role" class="w-full">
                                    <SelectValue placeholder="Select a role" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="roleOption in assignableRoles"
                                        :key="roleOption.value"
                                        :value="roleOption.value"
                                    >
                                        {{ roleOption.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="userForm.errors.role" />
                        </div>

                        <div
                            v-if="canSelectCampus && selectedRoleRequiresCampus"
                            class="grid gap-2"
                        >
                            <Label for="user-campus">School campus</Label>
                            <Select v-model="userForm.tenant_id">
                                <SelectTrigger id="user-campus" class="w-full">
                                    <SelectValue
                                        placeholder="Select a campus"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="campus in campuses"
                                        :key="campus.id"
                                        :value="String(campus.id)"
                                    >
                                        {{ campus.name }} ({{ campus.code }})
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="userForm.errors.tenant_id" />
                        </div>

                        <div
                            v-else-if="!canSelectCampus && currentTenant"
                            class="grid gap-2"
                        >
                            <Label>School campus</Label>
                            <div
                                class="flex h-9 items-center gap-2 rounded-md border border-border bg-muted/40 px-3 text-sm text-muted-foreground"
                            >
                                <Building2 class="size-4 shrink-0" />
                                <span class="truncate">{{
                                    currentTenant.name
                                }}</span>
                            </div>
                        </div>

                        <div
                            v-else-if="
                                canSelectCampus && !selectedRoleRequiresCampus
                            "
                            class="grid gap-2"
                        >
                            <Label>School campus</Label>
                            <div
                                class="flex h-9 items-center rounded-md border border-border bg-muted/40 px-3 text-xs text-muted-foreground"
                            >
                                Global Administrator (All Campuses)
                            </div>
                        </div>
                    </div>

                    <div
                        v-if="isStudentRoleSelected"
                        class="grid gap-4 rounded-xl border border-border/70 bg-muted/25 p-3.5 sm:grid-cols-2"
                    >
                        <div class="grid gap-2">
                            <Label for="user-student-id"
                                >Student ID (optional)</Label
                            >
                            <Input
                                id="user-student-id"
                                v-model="userForm.student_id_number"
                                placeholder="e.g., 2026-00142"
                                :aria-invalid="
                                    Boolean(userForm.errors.student_id_number)
                                "
                            />
                            <InputError
                                :message="userForm.errors.student_id_number"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label for="user-grade-level"
                                >Grade / Section (optional)</Label
                            >
                            <Input
                                id="user-grade-level"
                                v-model="userForm.grade_level"
                                placeholder="e.g., Grade 10 - Narra"
                                :aria-invalid="
                                    Boolean(userForm.errors.grade_level)
                                "
                            />
                            <InputError
                                :message="userForm.errors.grade_level"
                            />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="user-password">
                                {{
                                    editingUser
                                        ? 'New password (optional)'
                                        : 'Password'
                                }}
                            </Label>
                            <PasswordInput
                                id="user-password"
                                v-model="userForm.password"
                                :required="!editingUser"
                                autocomplete="new-password"
                                :placeholder="
                                    editingUser
                                        ? 'Leave blank to keep current'
                                        : 'Create password'
                                "
                                :aria-invalid="
                                    Boolean(userForm.errors.password)
                                "
                            />
                            <InputError :message="userForm.errors.password" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="user-password-confirmation">
                                Confirm password
                            </Label>
                            <PasswordInput
                                id="user-password-confirmation"
                                v-model="userForm.password_confirmation"
                                :required="
                                    !editingUser || Boolean(userForm.password)
                                "
                                autocomplete="new-password"
                                placeholder="Re-enter password"
                                :aria-invalid="
                                    Boolean(
                                        userForm.errors.password_confirmation,
                                    )
                                "
                            />
                            <InputError
                                :message="userForm.errors.password_confirmation"
                            />
                        </div>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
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
