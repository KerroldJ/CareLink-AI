<script setup lang="ts">
import { Building2, Check, ChevronDown, Search, X } from '@lucide/vue';
import { onClickOutside } from '@vueuse/core';
import { computed, nextTick, ref, useTemplateRef } from 'vue';
import { cn } from '@/lib/utils';
import type { TenantSummary } from '@/types';

type Props = {
    modelValue: string;
    campuses: TenantSummary[];
    id?: string;
    placeholder?: string;
    searchPlaceholder?: string;
    includeAllOption?: boolean;
    allOptionLabel?: string;
    invalid?: boolean;
    class?: string;
};

const props = withDefaults(defineProps<Props>(), {
    placeholder: 'Select a school campus',
    searchPlaceholder: 'Search campus name or code...',
    includeAllOption: false,
    allOptionLabel: 'All campuses',
    invalid: false,
});

const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
}>();

const isOpen = ref(false);
const query = ref('');
const containerRef = useTemplateRef<HTMLElement>('containerRef');
const searchInputRef = useTemplateRef<HTMLInputElement>('searchInputRef');

onClickOutside(containerRef, () => {
    closeDropdown();
});

const selectedCampus = computed(() =>
    props.campuses.find((campus) => String(campus.id) === props.modelValue),
);

const displayLabel = computed(() => {
    if (props.includeAllOption && props.modelValue === 'all') {
        return props.allOptionLabel;
    }

    if (selectedCampus.value) {
        return `${selectedCampus.value.name} (${selectedCampus.value.code})`;
    }

    return '';
});

const filteredCampuses = computed(() => {
    const term = query.value.trim().toLowerCase();

    if (term === '') {
        return props.campuses;
    }

    return props.campuses.filter(
        (campus) =>
            campus.name.toLowerCase().includes(term) ||
            campus.code.toLowerCase().includes(term),
    );
});

async function openDropdown(): Promise<void> {
    isOpen.value = true;
    await nextTick();
    searchInputRef.value?.focus();
}

function closeDropdown(): void {
    isOpen.value = false;
    query.value = '';
}

function toggleDropdown(): void {
    if (isOpen.value) {
        closeDropdown();

        return;
    }

    void openDropdown();
}

function selectValue(value: string): void {
    emit('update:modelValue', value);
    closeDropdown();
}
</script>

<template>
    <div
        ref="containerRef"
        :class="cn('relative w-full min-w-0', props.class)"
        @keydown.escape.stop="closeDropdown"
    >
        <button
            :id="id"
            type="button"
            role="combobox"
            :aria-expanded="isOpen"
            :aria-invalid="invalid"
            :class="
                cn(
                    'flex h-10 w-full min-w-0 items-center justify-between gap-2 overflow-hidden rounded-md border border-input bg-transparent px-3 py-2 text-left text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-input/30 dark:hover:bg-input/50',
                    invalid &&
                        'border-destructive ring-destructive/20 dark:ring-destructive/40',
                )
            "
            @click="toggleDropdown"
        >
            <span
                class="min-w-0 flex-1 truncate"
                :class="
                    displayLabel ? 'text-foreground' : 'text-muted-foreground'
                "
            >
                {{ displayLabel || placeholder }}
            </span>
            <ChevronDown
                class="size-4 shrink-0 text-muted-foreground opacity-60 transition-transform duration-150"
                :class="isOpen && 'rotate-180'"
            />
        </button>

        <div
            v-if="isOpen"
            class="absolute right-0 left-0 z-50 mt-1.5 overflow-hidden rounded-lg border border-border bg-popover text-popover-foreground shadow-lg"
        >
            <!-- Search Bar -->
            <div class="border-b border-border/70 p-2">
                <div class="relative">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-2.5 size-3.5 -translate-y-1/2 text-muted-foreground"
                    />
                    <input
                        ref="searchInputRef"
                        v-model="query"
                        type="text"
                        :placeholder="searchPlaceholder"
                        class="h-8 w-full rounded-md border border-input bg-background pr-7 pl-8 text-xs text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring/40 focus:outline-none"
                    />
                    <button
                        v-if="query"
                        type="button"
                        aria-label="Clear search"
                        class="absolute top-1/2 right-1.5 -translate-y-1/2 rounded p-0.5 text-muted-foreground hover:text-foreground"
                        @click="query = ''"
                    >
                        <X class="size-3.5" />
                    </button>
                </div>
            </div>

            <!-- Options List -->
            <div class="max-h-56 overflow-y-auto p-1">
                <button
                    v-if="includeAllOption && query.trim() === ''"
                    type="button"
                    class="flex w-full items-center justify-between gap-2 rounded-md px-2.5 py-2 text-left text-sm transition-colors hover:bg-accent hover:text-accent-foreground"
                    :class="
                        modelValue === 'all' &&
                        'bg-accent/70 font-medium text-accent-foreground'
                    "
                    @click="selectValue('all')"
                >
                    <span class="truncate">{{ allOptionLabel }}</span>
                    <Check
                        v-if="modelValue === 'all'"
                        class="size-4 shrink-0 text-primary"
                    />
                </button>

                <button
                    v-for="campus in filteredCampuses"
                    :key="campus.id"
                    type="button"
                    class="flex w-full items-center justify-between gap-2 rounded-md px-2.5 py-2 text-left text-sm transition-colors hover:bg-accent hover:text-accent-foreground"
                    :class="
                        modelValue === String(campus.id) &&
                        'bg-accent/70 font-medium text-accent-foreground'
                    "
                    @click="selectValue(String(campus.id))"
                >
                    <div class="flex min-w-0 items-center gap-2">
                        <Building2
                            class="size-3.5 shrink-0 text-muted-foreground"
                        />
                        <span class="truncate">{{ campus.name }}</span>
                        <span
                            class="shrink-0 rounded bg-muted px-1.5 py-0.5 font-mono text-[11px] text-muted-foreground"
                        >
                            {{ campus.code }}
                        </span>
                    </div>
                    <Check
                        v-if="modelValue === String(campus.id)"
                        class="size-4 shrink-0 text-primary"
                    />
                </button>

                <div
                    v-if="filteredCampuses.length === 0"
                    class="px-3 py-6 text-center text-xs text-muted-foreground"
                >
                    No matching school campus found.
                </div>
            </div>
        </div>
    </div>
</template>
