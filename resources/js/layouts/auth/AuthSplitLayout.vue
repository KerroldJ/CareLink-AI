<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Moon, ShieldCheck, Sparkles, Sun, Users } from '@lucide/vue';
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

const highlights = [
    {
        icon: ShieldCheck,
        title: 'Confidential Guidance Records',
        description:
            'Secure counseling notes, appointment history, and student progress tracking in one place.',
    },
    {
        icon: Sparkles,
        title: 'AI-Assisted Early Support',
        description:
            'Thoughtful insights that help counselors recognize needs early and respond with care.',
    },
    {
        icon: Users,
        title: 'Connected School Community',
        description:
            'Smooth collaboration across students, guidance counselors, and academic advisers.',
    },
];

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="grid min-h-svh bg-background lg:grid-cols-[1.05fr_1fr]">
        <!-- Brand Showcase Panel (Desktop) -->
        <aside
            class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-[#0B3B3A] via-[#0F5250] to-[#146C66] p-10 text-teal-50 lg:flex xl:p-14 dark:from-[#082424] dark:via-[#0C3635] dark:to-[#104946]"
        >
            <!-- Ambient decorative gradients & subtle grid -->
            <div
                aria-hidden="true"
                class="pointer-events-none absolute -top-24 -left-24 size-96 rounded-full bg-teal-300/15 blur-3xl"
            />
            <div
                aria-hidden="true"
                class="pointer-events-none absolute -right-24 -bottom-24 size-96 rounded-full bg-amber-300/15 blur-3xl"
            />
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 opacity-[0.06]"
                style="
                    background-image: radial-gradient(
                        circle at 1px 1px,
                        white 1px,
                        transparent 0
                    );
                    background-size: 28px 28px;
                "
            />

            <!-- Brand Header -->
            <div class="relative z-10 flex items-center justify-between">
                <Link
                    :href="login()"
                    class="inline-flex items-center gap-3 focus-visible:outline-none"
                >
                    <div
                        class="flex size-11 items-center justify-center rounded-xl bg-white/12 text-white ring-1 ring-white/20 backdrop-blur-sm"
                    >
                        <AppLogoIcon class="size-6" />
                    </div>
                    <div class="flex flex-col">
                        <span
                            class="text-lg font-bold tracking-tight text-white"
                        >
                            {{ name }}
                        </span>
                        <span class="text-xs font-medium text-teal-100/80">
                            Guidance Information System
                        </span>
                    </div>
                </Link>
            </div>

            <!-- Main Editorial Copy & Highlights -->
            <div
                class="relative z-10 my-auto flex max-w-lg flex-col gap-8 py-10"
            >
                <div class="flex flex-col gap-4">
                    <div
                        class="inline-flex w-fit items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-medium text-teal-50 ring-1 ring-white/15 backdrop-blur-sm"
                    >
                        <span
                            class="size-2 rounded-full bg-amber-300"
                            aria-hidden="true"
                        />
                        <span>Schools &amp; Student Wellbeing Portal</span>
                    </div>

                    <h2
                        class="text-3xl leading-tight font-bold tracking-tight text-white xl:text-4xl"
                    >
                        Guiding every student toward clarity, resilience, and
                        success.
                    </h2>

                    <p
                        class="text-sm leading-relaxed text-teal-100/85 xl:text-base"
                    >
                        A calm, confidential guidance workspace designed to
                        connect students with school counselors and intelligent
                        support tools whenever they need a helping hand.
                    </p>
                </div>

                <div class="grid gap-3.5">
                    <div
                        v-for="item in highlights"
                        :key="item.title"
                        class="flex items-start gap-3.5 rounded-xl bg-white/8 p-4 ring-1 ring-white/12 backdrop-blur-xs"
                    >
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-teal-300/15 text-teal-100 ring-1 ring-teal-200/20"
                        >
                            <component :is="item.icon" class="size-4" />
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <p class="text-sm font-semibold text-white">
                                {{ item.title }}
                            </p>
                            <p class="text-xs leading-relaxed text-teal-100/80">
                                {{ item.description }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Trust Strip -->
            <div
                class="relative z-10 flex items-center justify-between border-t border-white/12 pt-6 text-xs text-teal-100/75"
            >
                <span>Safe &bull; Confidential &bull; Student-Centered</span>
                <span>{{ name }}</span>
            </div>
        </aside>

        <!-- Auth Form Panel -->
        <main
            class="relative flex min-h-svh flex-col justify-between px-6 py-6 sm:px-10 lg:px-14 lg:py-8"
        >
            <!-- Top Bar (Mobile Brand + Theme Switcher) -->
            <div class="flex items-center justify-between gap-4">
                <Link
                    :href="login()"
                    class="inline-flex items-center gap-2.5 lg:invisible"
                >
                    <div
                        class="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground shadow-xs"
                    >
                        <AppLogoIcon class="size-5" />
                    </div>
                    <div class="flex flex-col leading-tight">
                        <span class="text-sm font-bold tracking-tight">
                            {{ name }}
                        </span>
                        <span class="text-[11px] text-muted-foreground">
                            Guidance Portal
                        </span>
                    </div>
                </Link>

                <button
                    v-if="isMounted"
                    type="button"
                    @click="toggleTheme"
                    :aria-label="
                        resolvedAppearance === 'dark'
                            ? 'Switch to light mode'
                            : 'Switch to dark mode'
                    "
                    class="inline-flex size-9 items-center justify-center rounded-lg border border-border bg-card text-muted-foreground shadow-xs transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <Sun v-if="resolvedAppearance === 'dark'" class="size-4" />
                    <Moon v-else class="size-4" />
                </button>
            </div>

            <!-- Form Container -->
            <div
                class="mx-auto my-auto flex w-full max-w-[440px] flex-col py-8"
            >
                <div
                    class="rounded-2xl border border-border/80 bg-card p-6 shadow-sm sm:p-8"
                >
                    <div
                        v-if="title || description"
                        class="mb-6 flex flex-col gap-1.5"
                    >
                        <h1
                            v-if="title"
                            class="text-2xl font-bold tracking-tight text-card-foreground"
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

            <!-- Subtle Portal Footer -->
            <p class="text-center text-xs text-muted-foreground">
                Protected School Guidance Information System &bull;
                Confidentiality First
            </p>
        </main>
    </div>
</template>
