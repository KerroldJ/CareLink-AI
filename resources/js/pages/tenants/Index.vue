<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Building2,
    CheckCircle2,
    GraduationCap,
    Mail,
    MapPin,
    Pencil,
    Phone,
    Plus,
    Search,
    ShieldCheck,
    Trash2,
    X,
} from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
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
import { getInitials } from '@/composables/useInitials';
import {
    destroy as destroyTenant,
    index as tenantsIndex,
    store as storeTenant,
    update as updateTenant,
} from '@/routes/tenants';
import { index as usersIndex } from '@/routes/users';
import type { Paginated, SchoolLevelOption, TenantRecord } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'School Campuses',
                href: tenantsIndex(),
            },
        ],
    },
});

type Props = {
    tenants: Paginated<TenantRecord>;
    filters: {
        search: string;
        status: string;
    };
    stats: {
        total: number;
        active: number;
        principals: number;
        students: number;
    };
    schoolLevelOptions: SchoolLevelOption[];
};

const props = defineProps<Props>();

const search = ref(props.filters.search);
const status = ref(props.filters.status || 'all');

const hasActiveFilters = computed(
    () => search.value.trim() !== '' || status.value !== 'all',
);

function applyFilters(): void {
    router.get(
        tenantsIndex().url,
        {
            search: search.value.trim() || undefined,
            status: status.value !== 'all' ? status.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

watchDebounced(search, () => applyFilters(), { debounce: 300 });
watch(status, () => applyFilters());

function resetFilters(): void {
    search.value = '';
    status.value = 'all';
}

// Create / Edit Dialog state
const isFormDialogOpen = ref(false);
const editingTenant = ref<TenantRecord | null>(null);
const codeTouched = ref(false);
const slugTouched = ref(false);

const tenantForm = useForm({
    name: '',
    code: '',
    school_id_code: '',
    slug: '',
    address: '',
    municipality: '',
    district: '',
    school_level: 'integrated',
    contact_email: '',
    contact_phone: '',
    is_active: true,
});

function slugify(value: string): string {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

function generateCodePreview(name: string): string {
    const words = name
        .trim()
        .split(/[^a-zA-Z0-9]+/)
        .filter(Boolean);

    if (words.length === 0) {
        return '';
    }

    const ignored = new Set(['carelink', 'school', 'campus', 'the', 'of']);
    const meaningful = words.filter((word) => !ignored.has(word.toLowerCase()));
    const firstWord = (meaningful[0] ?? words[0])
        .toUpperCase()
        .replace(/[^A-Z0-9]/g, '')
        .slice(0, 8);

    return firstWord ? `CL-${firstWord}` : '';
}

watch(
    () => tenantForm.name,
    (newName) => {
        if (!editingTenant.value) {
            if (!codeTouched.value) {
                tenantForm.code = generateCodePreview(newName);
            }

            if (!slugTouched.value) {
                tenantForm.slug = slugify(newName);
            }
        }
    },
);

function openCreateDialog(): void {
    editingTenant.value = null;
    codeTouched.value = false;
    slugTouched.value = false;
    tenantForm.clearErrors();
    tenantForm.defaults({
        name: '',
        code: '',
        school_id_code: '',
        slug: '',
        address: '',
        municipality: '',
        district: '',
        school_level: 'integrated',
        contact_email: '',
        contact_phone: '',
        is_active: true,
    });
    tenantForm.reset();
    isFormDialogOpen.value = true;
}

function openEditDialog(tenant: TenantRecord): void {
    editingTenant.value = tenant;
    codeTouched.value = true;
    slugTouched.value = true;
    tenantForm.clearErrors();
    tenantForm.defaults({
        name: tenant.name,
        code: tenant.code,
        school_id_code: tenant.school_id_code ?? '',
        slug: tenant.slug,
        address: tenant.address ?? '',
        municipality: tenant.municipality ?? '',
        district: tenant.district ?? '',
        school_level: tenant.school_level || 'integrated',
        contact_email: tenant.contact_email ?? '',
        contact_phone: tenant.contact_phone ?? '',
        is_active: tenant.is_active,
    });
    tenantForm.reset();
    isFormDialogOpen.value = true;
}

function submitTenantForm(): void {
    if (editingTenant.value) {
        tenantForm.put(updateTenant(editingTenant.value.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                isFormDialogOpen.value = false;
            },
        });

        return;
    }

    tenantForm.post(storeTenant().url, {
        preserveScroll: true,
        onSuccess: () => {
            isFormDialogOpen.value = false;
        },
    });
}

// Delete Dialog state
const deletingTenant = ref<TenantRecord | null>(null);
const isDeleteDialogOpen = computed({
    get: () => deletingTenant.value !== null,
    set: (value: boolean) => {
        if (!value) {
            deletingTenant.value = null;
            deleteForm.clearErrors();
        }
    },
});

const deleteForm = useForm({});

function openDeleteDialog(tenant: TenantRecord): void {
    deleteForm.clearErrors();
    deletingTenant.value = tenant;
}

function confirmDelete(): void {
    if (!deletingTenant.value) {
        return;
    }

    deleteForm.delete(destroyTenant(deletingTenant.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            deletingTenant.value = null;
        },
    });
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="School Campuses" />

        <!-- Page Header -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    School Campuses
                </h1>
                <p class="text-sm text-muted-foreground">
                    Manage CareLink-AI campus tenants, principals, counselors,
                    and student scopes.
                </p>
            </div>
            <Button
                class="w-fit gap-2 shadow-xs"
                @click="openCreateDialog"
                data-test="add-tenant-button"
            >
                <Plus class="size-4" />
                Add School Campus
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
                        Total Campuses
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    >
                        <Building2 class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.total }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Registered school tenants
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
                        Active Campuses
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400"
                    >
                        <CheckCircle2 class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.active }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Currently accepting guidance access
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
                        Campus Principals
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
                        Assigned across campuses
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
                        Enrolled Students
                    </CardTitle>
                    <div
                        class="flex size-8 items-center justify-center rounded-lg bg-violet-500/12 text-violet-600 dark:text-violet-400"
                    >
                        <GraduationCap class="size-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold tracking-tight">
                        {{ stats.students }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Student accounts linked to campuses
                    </p>
                </CardContent>
            </Card>
        </div>

        <!-- Directory Card -->
        <Card class="border-border/80 shadow-xs">
            <CardHeader class="gap-4 border-b border-border/70 pb-5">
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <CardTitle class="text-base">
                            Campus Directory
                        </CardTitle>
                        <CardDescription>
                            Inspect each school campus, view its assigned
                            principal, or manage campus details.
                        </CardDescription>
                    </div>
                </div>

                <!-- Filters -->
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            type="search"
                            placeholder="Search by campus name, code, address, or email..."
                            class="h-10 pl-9"
                        />
                    </div>

                    <div class="flex items-center gap-2">
                        <Select v-model="status">
                            <SelectTrigger class="h-10 w-40">
                                <SelectValue placeholder="All statuses" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all"
                                    >All statuses</SelectItem
                                >
                                <SelectItem value="active">Active</SelectItem>
                                <SelectItem value="inactive"
                                    >Inactive</SelectItem
                                >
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
                    v-if="tenants.data.length === 0"
                    class="flex flex-col items-center justify-center gap-3 px-6 py-14 text-center"
                >
                    <div
                        class="flex size-12 items-center justify-center rounded-2xl bg-primary/10 text-primary"
                    >
                        <Building2 class="size-6" />
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-semibold text-foreground">
                            No school campuses found
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                hasActiveFilters
                                    ? 'Try adjusting your search or status filter.'
                                    : 'Create your first school campus to start onboarding principals and students.'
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
                        Add School Campus
                    </Button>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr
                                class="border-b border-border/70 bg-muted/40 text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                <th class="px-5 py-3.5">School Campus</th>
                                <th class="px-5 py-3.5">Contact</th>
                                <th class="px-5 py-3.5">
                                    Campus Head / Principal
                                </th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            <tr
                                v-for="tenant in tenants.data"
                                :key="tenant.id"
                                class="transition-colors hover:bg-muted/30"
                            >
                                <td class="px-5 py-4 align-top">
                                    <div class="flex items-start gap-3">
                                        <div
                                            class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                                        >
                                            <Building2 class="size-4" />
                                        </div>
                                        <div class="flex flex-col gap-1">
                                            <div
                                                class="flex flex-wrap items-center gap-2"
                                            >
                                                <span
                                                    class="font-semibold text-foreground"
                                                >
                                                    {{ tenant.name }}
                                                </span>
                                                <Badge
                                                    variant="secondary"
                                                    class="font-mono text-[11px]"
                                                >
                                                    {{ tenant.code }}
                                                </Badge>
                                            </div>
                                            <span
                                                class="text-xs text-muted-foreground"
                                            >
                                                /{{ tenant.slug }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-5 py-4 align-top">
                                    <div
                                        class="flex flex-col gap-1 text-xs text-muted-foreground"
                                    >
                                        <span
                                            v-if="tenant.address"
                                            class="inline-flex items-center gap-1.5"
                                        >
                                            <MapPin class="size-3.5 shrink-0" />
                                            {{ tenant.address }}
                                        </span>
                                        <span
                                            v-if="tenant.contact_email"
                                            class="inline-flex items-center gap-1.5"
                                        >
                                            <Mail class="size-3.5 shrink-0" />
                                            {{ tenant.contact_email }}
                                        </span>
                                        <span
                                            v-if="tenant.contact_phone"
                                            class="inline-flex items-center gap-1.5"
                                        >
                                            <Phone class="size-3.5 shrink-0" />
                                            {{ tenant.contact_phone }}
                                        </span>
                                        <span
                                            v-if="
                                                !tenant.address &&
                                                !tenant.contact_email &&
                                                !tenant.contact_phone
                                            "
                                            class="text-muted-foreground/70"
                                        >
                                            No contact details
                                        </span>
                                    </div>
                                </td>

                                <td class="px-5 py-4 align-top">
                                    <div
                                        v-if="tenant.principals.length > 0"
                                        class="flex flex-col gap-2"
                                    >
                                        <Link
                                            v-for="principal in tenant.principals"
                                            :key="principal.id"
                                            :href="
                                                usersIndex({
                                                    query: {
                                                        tenant_id: tenant.id,
                                                        role: 'principal',
                                                    },
                                                })
                                            "
                                            class="group flex items-center gap-2.5"
                                        >
                                            <Avatar class="size-7 rounded-lg">
                                                <AvatarFallback
                                                    class="rounded-lg bg-sky-500/12 text-[11px] font-semibold text-sky-700 dark:text-sky-300"
                                                >
                                                    {{
                                                        getInitials(
                                                            principal.name,
                                                        )
                                                    }}
                                                </AvatarFallback>
                                            </Avatar>
                                            <div
                                                class="flex min-w-0 flex-col leading-tight"
                                            >
                                                <span
                                                    class="truncate text-sm font-medium text-foreground group-hover:text-primary"
                                                >
                                                    {{ principal.name }}
                                                </span>
                                                <span
                                                    class="truncate text-xs text-muted-foreground"
                                                >
                                                    {{ principal.email }}
                                                </span>
                                            </div>
                                        </Link>
                                    </div>
                                    <div
                                        v-else
                                        class="flex flex-col gap-1 text-xs"
                                    >
                                        <span class="text-muted-foreground/75">
                                            Unassigned
                                        </span>
                                        <Link
                                            :href="
                                                usersIndex({
                                                    query: {
                                                        tenant_id: tenant.id,
                                                    },
                                                })
                                            "
                                            class="w-fit font-medium text-primary hover:underline"
                                        >
                                            Assign principal
                                        </Link>
                                    </div>
                                </td>

                                <td class="px-5 py-4 align-top">
                                    <Badge
                                        v-if="tenant.is_active"
                                        class="border-emerald-500/25 bg-emerald-500/12 text-emerald-700 hover:bg-emerald-500/12 dark:text-emerald-300"
                                    >
                                        Active
                                    </Badge>
                                    <Badge
                                        v-else
                                        variant="secondary"
                                        class="text-muted-foreground"
                                    >
                                        Inactive
                                    </Badge>
                                </td>

                                <td class="px-5 py-4 text-right align-top">
                                    <div
                                        class="inline-flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="size-8"
                                            :aria-label="`Edit ${tenant.name}`"
                                            @click="openEditDialog(tenant)"
                                        >
                                            <Pencil class="size-4" />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="size-8 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                            :aria-label="`Delete ${tenant.name}`"
                                            @click="openDeleteDialog(tenant)"
                                        >
                                            <Trash2 class="size-4" />
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div
                    v-if="tenants.total > 0"
                    class="flex flex-col items-center justify-between gap-3 border-t border-border/70 px-5 py-3.5 text-xs text-muted-foreground sm:flex-row"
                >
                    <span>
                        Showing {{ tenants.from }} to {{ tenants.to }} of
                        {{ tenants.total }} school campuses
                    </span>
                    <div
                        v-if="tenants.last_page > 1"
                        class="flex items-center gap-2"
                    >
                        <Button
                            v-if="tenants.prev_page_url"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <Link :href="tenants.prev_page_url" preserve-scroll>
                                Previous
                            </Link>
                        </Button>
                        <Button v-else variant="outline" size="sm" disabled>
                            Previous
                        </Button>

                        <span class="px-1 font-medium text-foreground">
                            Page {{ tenants.current_page }} of
                            {{ tenants.last_page }}
                        </span>

                        <Button
                            v-if="tenants.next_page_url"
                            variant="outline"
                            size="sm"
                            as-child
                        >
                            <Link :href="tenants.next_page_url" preserve-scroll>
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

        <!-- Create / Edit School Campus Dialog -->
        <Dialog v-model:open="isFormDialogOpen">
            <DialogContent class="sm:max-w-lg" @open-auto-focus.prevent>
                <DialogHeader>
                    <DialogTitle>
                        {{
                            editingTenant
                                ? 'Edit School Campus'
                                : 'Add School Campus'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            editingTenant
                                ? 'Update school campus identity, contact information, or active status.'
                                : 'Register a new school campus tenant to manage its principals, counselors, and students.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <form
                    class="grid gap-4 py-2"
                    @submit.prevent="submitTenantForm"
                >
                    <div class="grid gap-2">
                        <Label for="tenant-name">
                            Campus name
                            <span class="font-normal text-destructive"
                                >(required)</span
                            >
                        </Label>
                        <Input
                            id="tenant-name"
                            v-model="tenantForm.name"
                            required
                            placeholder="e.g., CareLink North High Campus"
                            :aria-invalid="Boolean(tenantForm.errors.name)"
                        />
                        <InputError :message="tenantForm.errors.name" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="tenant-code">
                                Campus code
                                <span class="font-normal text-destructive"
                                    >(required)</span
                                >
                            </Label>
                            <Input
                                id="tenant-code"
                                v-model="tenantForm.code"
                                required
                                placeholder="e.g., CL-NORTH"
                                class="font-mono uppercase"
                                :aria-invalid="Boolean(tenantForm.errors.code)"
                                @input="codeTouched = true"
                            />
                            <InputError :message="tenantForm.errors.code" />
                        </div>

                        <div class="grid gap-2">
                            <Label for="tenant-slug">
                                Campus slug
                                <span class="font-normal text-destructive"
                                    >(required)</span
                                >
                            </Label>
                            <Input
                                id="tenant-slug"
                                v-model="tenantForm.slug"
                                required
                                placeholder="e.g., carelink-north-high"
                                :aria-invalid="Boolean(tenantForm.errors.slug)"
                                @input="slugTouched = true"
                            />
                            <InputError :message="tenantForm.errors.slug" />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="tenant-school-id">
                                DepEd School ID (optional)
                            </Label>
                            <Input
                                id="tenant-school-id"
                                v-model="tenantForm.school_id_code"
                                placeholder="e.g., 304401"
                                class="font-mono"
                                :aria-invalid="
                                    Boolean(tenantForm.errors.school_id_code)
                                "
                            />
                            <InputError
                                :message="tenantForm.errors.school_id_code"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label for="tenant-school-level">
                                School level
                            </Label>
                            <Select v-model="tenantForm.school_level">
                                <SelectTrigger
                                    id="tenant-school-level"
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
                            <InputError
                                :message="tenantForm.errors.school_level"
                            />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="tenant-municipality">
                                Municipality (optional)
                            </Label>
                            <Input
                                id="tenant-municipality"
                                v-model="tenantForm.municipality"
                                placeholder="e.g., Kabacan"
                                :aria-invalid="
                                    Boolean(tenantForm.errors.municipality)
                                "
                            />
                            <InputError
                                :message="tenantForm.errors.municipality"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label for="tenant-district">
                                District (optional)
                            </Label>
                            <Input
                                id="tenant-district"
                                v-model="tenantForm.district"
                                placeholder="e.g., Kabacan North"
                                :aria-invalid="
                                    Boolean(tenantForm.errors.district)
                                "
                            />
                            <InputError :message="tenantForm.errors.district" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="tenant-address">Address (optional)</Label>
                        <Input
                            id="tenant-address"
                            v-model="tenantForm.address"
                            placeholder="Street address, city"
                            :aria-invalid="Boolean(tenantForm.errors.address)"
                        />
                        <InputError :message="tenantForm.errors.address" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label for="tenant-email"
                                >Contact email (optional)</Label
                            >
                            <Input
                                id="tenant-email"
                                v-model="tenantForm.contact_email"
                                type="email"
                                placeholder="guidance@campus.edu"
                                :aria-invalid="
                                    Boolean(tenantForm.errors.contact_email)
                                "
                            />
                            <InputError
                                :message="tenantForm.errors.contact_email"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label for="tenant-phone"
                                >Contact phone (optional)</Label
                            >
                            <Input
                                id="tenant-phone"
                                v-model="tenantForm.contact_phone"
                                placeholder="(02) 8123-4567"
                                :aria-invalid="
                                    Boolean(tenantForm.errors.contact_phone)
                                "
                            />
                            <InputError
                                :message="tenantForm.errors.contact_phone"
                            />
                        </div>
                    </div>

                    <div
                        class="flex items-center gap-2.5 rounded-lg border border-border/70 bg-muted/30 px-3.5 py-2.5"
                    >
                        <Checkbox
                            id="tenant-active"
                            :model-value="tenantForm.is_active"
                            @update:model-value="
                                (val) => (tenantForm.is_active = Boolean(val))
                            "
                        />
                        <Label
                            for="tenant-active"
                            class="cursor-pointer text-sm font-medium select-none"
                        >
                            Campus is active
                        </Label>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isFormDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="tenantForm.processing">
                            <Spinner v-if="tenantForm.processing" />
                            {{
                                editingTenant ? 'Save changes' : 'Create campus'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Delete Confirmation Dialog -->
        <Dialog v-model:open="isDeleteDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete School Campus</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete
                        <span class="font-semibold text-foreground">
                            {{ deletingTenant?.name }}
                        </span>
                        ? This action cannot be undone.
                    </DialogDescription>
                </DialogHeader>

                <InputError
                    :message="
                        (deleteForm.errors as Record<string, string>).tenant
                    "
                />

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
                        Delete campus
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
