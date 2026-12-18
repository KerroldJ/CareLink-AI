<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Building2, Clock, GraduationCap, RefreshCw } from '@lucide/vue';
import { ref } from 'vue';
import TextLink from '@/components/TextLink.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { dashboard, logout } from '@/routes';

defineOptions({
    layout: {
        title: 'Account Pending Approval',
        description:
            'Your learner registration has been submitted and is awaiting school verification',
    },
});

defineProps<{
    learner: {
        name: string;
        email: string;
        student_id_number: string | null;
        grade_level: string | null;
        section: string | null;
        campus_name: string | null;
        campus_code: string | null;
    };
}>();

const checking = ref(false);

function checkStatus(): void {
    checking.value = true;
    router.visit(dashboard().url, {
        onFinish: () => {
            checking.value = false;
        },
    });
}
</script>

<template>
    <div class="flex flex-col gap-5">
        <Head title="Pending Approval" />

        <div
            class="flex items-start gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-3.5 text-xs text-amber-800 dark:text-amber-300"
        >
            <Clock class="mt-0.5 size-4 shrink-0" />
            <div class="flex flex-col gap-1">
                <span class="font-semibold">Awaiting Campus Verification</span>
                <span>
                    Your School Registrar or Principal needs to verify and
                    approve your learner account before you can access the
                    CareLink-AI guidance portal.
                </span>
            </div>
        </div>

        <div
            class="flex flex-col divide-y divide-border/70 rounded-xl border border-border/80 bg-muted/20 px-4 text-xs"
        >
            <div class="flex items-center justify-between gap-2 py-2.5">
                <span class="text-muted-foreground">Learner</span>
                <span class="font-semibold text-foreground">
                    {{ learner.name }}
                </span>
            </div>
            <div class="flex items-center justify-between gap-2 py-2.5">
                <span class="text-muted-foreground">Student ID</span>
                <span class="font-mono font-medium text-foreground">
                    {{ learner.student_id_number || '—' }}
                </span>
            </div>
            <div class="flex items-center justify-between gap-2 py-2.5">
                <span class="text-muted-foreground">School Campus</span>
                <span
                    class="inline-flex items-center gap-1 font-medium text-foreground"
                >
                    <Building2 class="size-3 text-primary" />
                    {{
                        learner.campus_name
                            ? `${learner.campus_name} (${learner.campus_code})`
                            : '—'
                    }}
                </span>
            </div>
            <div class="flex items-center justify-between gap-2 py-2.5">
                <span class="text-muted-foreground">Grade &amp; Section</span>
                <Badge variant="secondary" class="gap-1 text-[11px]">
                    <GraduationCap class="size-3" />
                    {{
                        learner.grade_level && learner.section
                            ? `${learner.grade_level} · ${learner.section}`
                            : '—'
                    }}
                </Badge>
            </div>
        </div>

        <div class="flex flex-col gap-3">
            <Button
                type="button"
                class="h-10 w-full gap-2 font-semibold shadow-xs"
                :disabled="checking"
                @click="checkStatus"
            >
                <Spinner v-if="checking" />
                <RefreshCw v-else class="size-4" />
                Check approval status
            </Button>

            <TextLink
                :href="logout()"
                as="button"
                class="mx-auto text-center text-sm"
            >
                Sign out
            </TextLink>
        </div>
    </div>
</template>
