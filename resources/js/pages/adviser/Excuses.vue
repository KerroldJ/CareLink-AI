<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Clock, Shield, Ticket } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { index as excusePassesIndex } from '@/routes/excuse-passes';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Counseling Excuse Passes',
                href: excusePassesIndex(),
            },
        ],
    },
});

type ExcusePassItem = {
    id: number;
    excuse_pass_code: string;
    learner_name: string;
    grade_level: string | null;
    section: string | null;
    date_display: string;
    time_display: string;
    status_label: string;
    notice: string;
};

type Props = {
    passes: Paginated<ExcusePassItem>;
    isAdviserView: boolean;
};

defineProps<Props>();
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Counseling Excuse Passes" />

        <div class="flex flex-col gap-1.5">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    Approved Counseling Excuse Passes
                </h1>
                <Badge variant="secondary" class="gap-1">
                    <Shield class="size-3" />
                    Non-Confidential Notice (RA 12080)
                </Badge>
            </div>
            <p class="text-sm text-muted-foreground">
                {{
                    isAdviserView
                        ? 'Official Guidance Office excuse notices for learners in your advisory section. Clinical details remain strictly confidential.'
                        : 'Official Guidance Office excuse passes issued for scheduled learner consultations.'
                }}
            </p>
        </div>

        <Card class="border-border/80 shadow-xs">
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">Issued Excuse Passes</CardTitle>
                <CardDescription>
                    Shows only verified appointment date/time windows and pass
                    reference codes.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-4 sm:p-5">
                <p
                    v-if="passes.data.length === 0"
                    class="py-12 text-center text-xs text-muted-foreground"
                >
                    No counseling excuse passes have been issued yet.
                </p>
                <div v-else class="flex flex-col gap-3">
                    <div
                        v-for="pass in passes.data"
                        :key="pass.id"
                        class="flex flex-col gap-2 rounded-xl border border-border/80 bg-card p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex flex-col gap-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-foreground">
                                    {{ pass.learner_name }}
                                </span>
                                <Badge
                                    variant="outline"
                                    class="gap-1 font-mono text-[11px]"
                                >
                                    <Ticket class="size-3 text-primary" />
                                    {{ pass.excuse_pass_code }}
                                </Badge>
                                <Badge variant="secondary" class="text-[11px]">
                                    {{ pass.status_label }}
                                </Badge>
                            </div>
                            <span class="text-xs text-muted-foreground">
                                {{
                                    pass.grade_level && pass.section
                                        ? `${pass.grade_level} · ${pass.section}`
                                        : 'Campus Learner'
                                }}
                                &bull; {{ pass.notice }}
                            </span>
                        </div>
                        <div
                            class="flex shrink-0 items-center gap-1.5 text-xs font-medium text-foreground"
                        >
                            <Clock class="size-3.5 text-primary" />
                            <span>
                                {{ pass.date_display }} &bull;
                                {{ pass.time_display }}
                            </span>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
