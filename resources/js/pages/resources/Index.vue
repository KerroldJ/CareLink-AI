<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    BookOpen,
    Clock,
    HeartHandshake,
    Pencil,
    PhoneCall,
    Plus,
    Search,
    Sparkles,
    Trash2,
} from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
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
    destroy as destroyResource,
    index as resourcesIndex,
    store as storeResource,
    update as updateResource,
} from '@/routes/resources';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Self-Help Library',
                href: resourcesIndex(),
            },
        ],
    },
});

type ResourceItem = {
    id: number;
    title: string;
    slug: string;
    category: string;
    category_label: string;
    school_level: string;
    school_level_label: string;
    summary: string;
    content: string;
    reading_minutes: number;
    is_featured: boolean;
    is_published: boolean;
};

type Props = {
    resources: ResourceItem[];
    categoryOptions: { value: string; label: string }[];
    levelOptions: { value: string; label: string }[];
    filters: {
        category: string;
        school_level: string;
        search: string;
    };
    canManageResources: boolean;
};

const props = defineProps<Props>();

const search = ref(props.filters.search);
const categoryFilter = ref(props.filters.category || 'all');
const levelFilter = ref(props.filters.school_level || 'all');

function applyFilters(): void {
    router.get(
        resourcesIndex().url,
        {
            search: search.value.trim() || undefined,
            category:
                categoryFilter.value !== 'all'
                    ? categoryFilter.value
                    : undefined,
            school_level: levelFilter.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

watchDebounced(search, () => applyFilters(), { debounce: 300 });
watch([categoryFilter, levelFilter], () => applyFilters());

// Reading Drawer
const readingResource = ref<ResourceItem | null>(null);
const isReadingOpen = ref(false);

function openReader(item: ResourceItem): void {
    readingResource.value = item;
    isReadingOpen.value = true;
}

// Manage Drawer (Admin / Guidance Associate)
const isEditorOpen = ref(false);
const editingResource = ref<ResourceItem | null>(null);

const form = useForm({
    title: '',
    category: 'stress_anxiety',
    school_level: 'all',
    summary: '',
    content: '',
    reading_minutes: 3,
    is_featured: false,
    is_published: true,
});

function openCreate(): void {
    editingResource.value = null;
    form.clearErrors();
    form.defaults({
        title: '',
        category: 'stress_anxiety',
        school_level: 'all',
        summary: '',
        content: '',
        reading_minutes: 3,
        is_featured: false,
        is_published: true,
    });
    form.reset();
    isEditorOpen.value = true;
}

function openEdit(item: ResourceItem): void {
    editingResource.value = item;
    form.clearErrors();
    form.defaults({
        title: item.title,
        category: item.category,
        school_level: item.school_level,
        summary: item.summary,
        content: item.content,
        reading_minutes: item.reading_minutes,
        is_featured: item.is_featured,
        is_published: item.is_published,
    });
    form.reset();
    isEditorOpen.value = true;
}

function submitForm(): void {
    if (editingResource.value) {
        form.put(updateResource(editingResource.value.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                isEditorOpen.value = false;
            },
        });

        return;
    }

    form.post(storeResource().url, {
        preserveScroll: true,
        onSuccess: () => {
            isEditorOpen.value = false;
        },
    });
}

function removeResource(item: ResourceItem): void {
    router.delete(destroyResource(item.id).url, { preserveScroll: true });
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Self-Help Resource Library" />

        <!-- Calming Web Header -->
        <div
            class="flex flex-col gap-4 rounded-2xl border border-primary/15 bg-gradient-to-br from-primary/8 via-background to-teal-500/8 p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-2">
                    <Badge
                        variant="outline"
                        class="gap-1 border-teal-500/30 bg-background/80 text-teal-700 dark:text-teal-300"
                    >
                        <HeartHandshake class="size-3" />
                        RA 12080 Well-Being Library
                    </Badge>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    Self-Help &amp; Coping Resource Library
                </h1>
                <p class="text-sm text-muted-foreground">
                    Practical breathing exercises, study-stress toolkits,
                    emotional wellness guides, and verified support hotlines for
                    SDO Cotabato learners and educators.
                </p>
            </div>
            <Button
                v-if="canManageResources"
                class="w-fit gap-2 shadow-xs"
                @click="openCreate"
            >
                <Plus class="size-4" />
                Add Resource Guide
            </Button>
        </div>

        <!-- Always-Visible Crisis Support Banner -->
        <Card class="border-teal-500/30 bg-teal-500/6 shadow-xs">
            <CardContent
                class="flex flex-col gap-2 p-4 text-xs sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-start gap-3">
                    <PhoneCall
                        class="mt-0.5 size-4 shrink-0 text-teal-600 dark:text-teal-400"
                    />
                    <div>
                        <span class="font-semibold text-foreground">
                            Immediate Crisis &amp; Helpline Support (Philippines):
                        </span>
                        <span class="ml-1 text-muted-foreground">
                            NCMH Crisis Hotline <strong>1553</strong> (toll-free
                            landline) &bull; Mobile:
                            <strong>0917-899-8727</strong> /
                            <strong>0966-351-4518</strong> &bull; DepEd Learner
                            Rights &amp; Protection Office
                        </span>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Filters -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search"
                    type="search"
                    placeholder="Search coping guides, breathing tips, or study strategies..."
                    class="h-10 pl-9"
                />
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Select v-model="categoryFilter">
                    <SelectTrigger class="h-10 w-52">
                        <SelectValue placeholder="All categories" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All categories</SelectItem>
                        <SelectItem
                            v-for="opt in categoryOptions"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ opt.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>

                <Select v-model="levelFilter">
                    <SelectTrigger class="h-10 w-44">
                        <SelectValue placeholder="All grade levels" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="opt in levelOptions"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ opt.label }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
        </div>

        <!-- Resource Cards Grid -->
        <div
            v-if="resources.length === 0"
            class="rounded-2xl border border-dashed border-border p-12 text-center text-xs text-muted-foreground"
        >
            No self-help resources match your current filters.
        </div>

        <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <Card
                v-for="item in resources"
                :key="item.id"
                class="flex flex-col justify-between border-border/80 shadow-xs transition-colors hover:border-primary/35"
            >
                <CardHeader class="gap-2 pb-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <Badge variant="secondary" class="text-[10px]">
                            {{ item.category_label }}
                        </Badge>
                        <div class="flex items-center gap-1.5">
                            <Badge
                                v-if="item.is_featured"
                                variant="outline"
                                class="gap-1 border-primary/30 bg-primary/8 text-[10px] text-primary"
                            >
                                <Sparkles class="size-2.5" />
                                Featured
                            </Badge>
                            <Badge variant="outline" class="text-[10px]">
                                {{ item.school_level_label }}
                            </Badge>
                        </div>
                    </div>
                    <CardTitle class="text-base leading-snug">
                        {{ item.title }}
                    </CardTitle>
                    <CardDescription class="line-clamp-3 text-xs">
                        {{ item.summary }}
                    </CardDescription>
                </CardHeader>
                <CardContent
                    class="flex items-center justify-between gap-2 border-t border-border/60 pt-3"
                >
                    <span
                        class="inline-flex items-center gap-1 text-xs text-muted-foreground"
                    >
                        <Clock class="size-3.5" />
                        {{ item.reading_minutes }} min read
                    </span>
                    <div class="flex items-center gap-1">
                        <Button
                            v-if="canManageResources"
                            variant="ghost"
                            size="icon"
                            class="size-8"
                            @click="openEdit(item)"
                        >
                            <Pencil class="size-3.5" />
                        </Button>
                        <Button
                            v-if="canManageResources"
                            variant="ghost"
                            size="icon"
                            class="size-8 text-destructive hover:bg-destructive/10 hover:text-destructive"
                            @click="removeResource(item)"
                        >
                            <Trash2 class="size-3.5" />
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            class="gap-1.5"
                            @click="openReader(item)"
                        >
                            <BookOpen class="size-3.5" />
                            Read Guide
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Right-Side Guide Reader Drawer -->
        <Sheet v-model:open="isReadingOpen">
            <SheetContent
                side="right"
                class="flex h-full w-full flex-col gap-0 p-0 sm:max-w-xl"
            >
                <SheetHeader
                    v-if="readingResource"
                    class="border-b border-border/70 px-6 py-5 pr-12"
                >
                    <div class="mb-1 flex flex-wrap items-center gap-2">
                        <Badge variant="secondary" class="text-[11px]">
                            {{ readingResource.category_label }}
                        </Badge>
                        <Badge variant="outline" class="text-[11px]">
                            {{ readingResource.school_level_label }}
                        </Badge>
                    </div>
                    <SheetTitle class="text-lg">
                        {{ readingResource.title }}
                    </SheetTitle>
                    <SheetDescription>
                        {{ readingResource.reading_minutes }} min read &bull;
                        {{ readingResource.summary }}
                    </SheetDescription>
                </SheetHeader>
                <div
                    v-if="readingResource"
                    class="flex-1 overflow-y-auto px-6 py-5 text-sm leading-relaxed whitespace-pre-line text-foreground"
                >
                    {{ readingResource.content }}
                </div>
                <SheetFooter
                    class="mt-0 flex-row items-center justify-end border-t border-border/70 bg-muted/20 px-6 py-4"
                >
                    <Button variant="outline" @click="isReadingOpen = false">
                        Close Guide
                    </Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>

        <!-- Right-Side CMS Editor Drawer -->
        <Sheet v-model:open="isEditorOpen">
            <SheetContent
                side="right"
                class="flex h-full w-full flex-col gap-0 p-0 sm:max-w-xl"
                @open-auto-focus.prevent
            >
                <SheetHeader class="border-b border-border/70 px-6 py-5 pr-12">
                    <SheetTitle>
                        {{
                            editingResource
                                ? 'Edit Self-Help Guide'
                                : 'Publish Self-Help Guide'
                        }}
                    </SheetTitle>
                    <SheetDescription>
                        Create grade-appropriate well-being articles and coping
                        exercises.
                    </SheetDescription>
                </SheetHeader>
                <form
                    class="flex min-h-0 flex-1 flex-col"
                    @submit.prevent="submitForm"
                >
                    <div
                        class="flex flex-1 flex-col gap-4 overflow-y-auto px-6 py-5"
                    >
                        <div class="flex flex-col gap-2">
                            <Label for="res-title">Title</Label>
                            <Input
                                id="res-title"
                                v-model="form.title"
                                required
                                placeholder="e.g., 5-4-3-2-1 Grounding Exercise for Exam Nerves"
                            />
                            <InputError :message="form.errors.title" />
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div class="flex flex-col gap-2 sm:col-span-1">
                                <Label>Category</Label>
                                <Select v-model="form.category">
                                    <SelectTrigger class="h-10 w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="opt in categoryOptions"
                                            :key="opt.value"
                                            :value="opt.value"
                                        >
                                            {{ opt.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div class="flex flex-col gap-2 sm:col-span-1">
                                <Label>Grade Band</Label>
                                <Select v-model="form.school_level">
                                    <SelectTrigger class="h-10 w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="opt in levelOptions"
                                            :key="opt.value"
                                            :value="opt.value"
                                        >
                                            {{ opt.label }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div class="flex flex-col gap-2 sm:col-span-1">
                                <Label for="res-mins">Read mins</Label>
                                <Input
                                    id="res-mins"
                                    v-model.number="form.reading_minutes"
                                    type="number"
                                    min="1"
                                    max="60"
                                    required
                                />
                            </div>
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="res-summary">Short Summary</Label>
                            <Input
                                id="res-summary"
                                v-model="form.summary"
                                required
                                placeholder="Brief supportive overview shown on the library card..."
                            />
                            <InputError :message="form.errors.summary" />
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="res-content">Full Guide Content</Label>
                            <textarea
                                id="res-content"
                                v-model="form.content"
                                rows="7"
                                required
                                placeholder="Write calm, practical steps learners can follow..."
                                class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                            <InputError :message="form.errors.content" />
                        </div>

                        <div class="flex flex-wrap items-center gap-6">
                            <div class="flex items-center gap-2">
                                <Checkbox
                                    id="res-featured"
                                    :model-value="form.is_featured"
                                    @update:model-value="
                                        (val) =>
                                            (form.is_featured = Boolean(val))
                                    "
                                />
                                <Label for="res-featured" class="text-xs">
                                    Feature at top of library
                                </Label>
                            </div>
                            <div class="flex items-center gap-2">
                                <Checkbox
                                    id="res-published"
                                    :model-value="form.is_published"
                                    @update:model-value="
                                        (val) =>
                                            (form.is_published = Boolean(val))
                                    "
                                />
                                <Label for="res-published" class="text-xs">
                                    Published
                                </Label>
                            </div>
                        </div>
                    </div>
                    <SheetFooter
                        class="mt-0 flex-row items-center justify-end gap-2 border-t border-border/70 bg-muted/20 px-6 py-4"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            @click="isEditorOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            <Spinner v-if="form.processing" />
                            {{
                                editingResource
                                    ? 'Save Changes'
                                    : 'Publish Guide'
                            }}
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    </div>
</template>
