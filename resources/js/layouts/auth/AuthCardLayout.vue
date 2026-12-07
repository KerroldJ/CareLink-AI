<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Moon, Sun } from '@lucide/vue';
import { onMounted, ref } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { useAppearance } from '@/composables/useAppearance';
import { login } from '@/routes';

const page = usePage();
const name = page.props.name || 'CareLink-AI';

const { resolvedAppearance, updateAppearance } = useAppearance();
const isMounted = ref(false);

onMounted(() => {
    isMounted.value = true;
});

function toggleTheme(): void {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
}

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-background px-4 py-10 sm:px-6"
    >
        <!-- Subtle ambient background accents -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -top-32 left-1/2 h-80 w-[40rem] -translate-x-1/2 rounded-full bg-indigo-500/12 blur-3xl dark:bg-indigo-400/15"
        />
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -bottom-32 left-1/2 h-72 w-[34rem] -translate-x-1/2 rounded-full bg-sky-400/16 blur-3xl dark:bg-sky-400/12"
        />

        <!-- Theme Switcher -->
        <button
            v-if="isMounted"
            type="button"
            @click="toggleTheme"
            :aria-label="
                resolvedAppearance === 'dark'
                    ? 'Switch to light mode'
                    : 'Switch to dark mode'
            "
            class="absolute top-5 right-5 z-10 inline-flex size-9 items-center justify-center rounded-lg border border-border bg-card/90 text-muted-foreground shadow-xs backdrop-blur-xs transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:top-6 sm:right-6"
        >
            <Sun v-if="resolvedAppearance === 'dark'" class="size-4" />
            <Moon v-else class="size-4" />
        </button>

        <!-- Centered Auth Column -->
        <div
            class="relative z-10 flex w-full max-w-[430px] flex-col items-center gap-6"
        >
            <!-- CareLink-AI Brand Header -->
            <Link
                :href="login()"
                class="flex flex-col items-center gap-2.5 text-center focus-visible:outline-none"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-md ring-4 shadow-indigo-500/20 ring-indigo-500/12 dark:from-indigo-500 dark:to-sky-400"
                >
                    <AppLogoIcon class="size-7" />
                </div>
                <div class="flex flex-col gap-0.5">
                    <span
                        class="text-xl font-bold tracking-tight text-foreground"
                    >
                        {{ name }}
                    </span>
                    <span class="text-xs font-medium text-muted-foreground">
                        School &amp; Student Guidance Information System
                    </span>
                </div>
            </Link>

            <!-- Form Card -->
            <div
                class="w-full overflow-hidden rounded-2xl border border-border/80 bg-card shadow-sm"
            >
                <div
                    aria-hidden="true"
                    class="h-1 w-full bg-gradient-to-r from-indigo-600 via-indigo-500 to-sky-400 dark:from-indigo-400 dark:via-indigo-500 dark:to-sky-400"
                />
                <div class="p-6 sm:p-8">
                    <div
                        v-if="title || description"
                        class="mb-6 flex flex-col gap-1.5 text-center"
                    >
                        <h1
                            v-if="title"
                            class="text-xl font-bold tracking-tight text-card-foreground sm:text-2xl"
                        >
                            {{ title }}
                        </h1>
                        <p
                            v-if="description"
                            class="text-sm leading-relaxed text-muted-foreground"
                        >
                            {{ description }}
                        </p>
                    </div>

                    <slot />
                </div>
            </div>

            <!-- Portal Footer -->
            <p class="text-center text-xs text-muted-foreground">
                Safe &bull; Confidential &bull; Student-Centered Guidance Portal
            </p>
        </div>
    </div>
</template>
