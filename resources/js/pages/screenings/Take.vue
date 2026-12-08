<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    HeartHandshake,
    Lock,
    PhoneCall,
    Send,
    Sparkles,
} from '@lucide/vue';
import { computed } from 'vue';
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
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    checkIn as screeningsCheckIn,
    store as storeScreening,
} from '@/routes/screenings';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Well-Being Check-In',
                href: screeningsCheckIn(),
            },
        ],
    },
});

type QuestionItem = {
    id: number;
    domain: string;
    domain_label: string;
    prompt: string;
    response_options: { value: number; label: string }[];
};

type PastCheckIn = {
    id: number;
    instrument_title: string;
    submitted_at_display: string;
    reviewed: boolean;
    support_message: string;
};

type Props = {
    instrument: {
        id: number;
        code: string;
        title: string;
        school_level: string;
        school_level_label: string;
        description: string | null;
        questions: QuestionItem[];
    } | null;
    pastCheckIns: PastCheckIn[];
};

const props = defineProps<Props>();

const form = useForm<{
    screening_instrument_id: number | null;
    answers: Record<string, number>;
    learner_reflection: string;
}>({
    screening_instrument_id: props.instrument?.id ?? null,
    answers: {},
    learner_reflection: '',
});

const answeredCount = computed(() => Object.keys(form.answers).length);
const totalQuestions = computed(() => props.instrument?.questions.length ?? 0);
const allAnswered = computed(
    () => totalQuestions.value > 0 && answeredCount.value === totalQuestions.value,
);

function selectAnswer(questionId: number, value: number): void {
    form.answers = {
        ...form.answers,
        [String(questionId)]: value,
    };
}

function submitCheckIn(): void {
    form.post(storeScreening().url, {
        preserveScroll: true,
        onSuccess: () => {
            form.answers = {};
            form.learner_reflection = '';
        },
    });
}
</script>

<template>
    <div class="mx-auto flex h-full w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Well-Being Check-In" />

        <!-- Calming Header Banner -->
        <div
            class="rounded-2xl border border-primary/20 bg-gradient-to-br from-primary/8 via-background to-teal-500/8 p-5 shadow-xs"
        >
            <div class="flex flex-wrap items-center gap-2">
                <Badge
                    variant="outline"
                    class="gap-1 border-primary/30 bg-background/80 text-primary"
                >
                    <Lock class="size-3" />
                    Private &amp; Confidential (RA 12080)
                </Badge>
                <Badge v-if="instrument" variant="secondary">
                    {{ instrument.school_level_label }}
                </Badge>
            </div>
            <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-foreground">
                {{ instrument?.title || 'Well-Being Check-In' }}
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                {{
                    instrument?.description ||
                    'Take a quiet moment to check in with yourself. Your answers are confidentially shared only with your School Guidance Associate.'
                }}
            </p>
        </div>

        <!-- Active Check-In Form -->
        <Card v-if="instrument" class="border-border/80 shadow-xs">
            <CardHeader class="border-b border-border/70 pb-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <CardTitle class="text-base">
                            Check-In Questions
                        </CardTitle>
                        <CardDescription>
                            Answer honestly — there are no right or wrong
                            answers.
                        </CardDescription>
                    </div>
                    <Badge variant="outline" class="font-mono text-xs">
                        {{ answeredCount }} / {{ totalQuestions }} answered
                    </Badge>
                </div>
            </CardHeader>
            <CardContent class="p-5">
                <form
                    class="flex flex-col gap-6"
                    @submit.prevent="submitCheckIn"
                >
                    <div
                        v-for="(question, idx) in instrument.questions"
                        :key="question.id"
                        class="flex flex-col gap-3 rounded-xl border border-border/80 bg-card p-4"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <p class="text-sm font-medium text-foreground">
                                <span class="mr-1.5 font-semibold text-primary">
                                    {{ idx + 1 }}.
                                </span>
                                {{ question.prompt }}
                            </p>
                            <Badge
                                variant="secondary"
                                class="shrink-0 text-[10px]"
                            >
                                {{ question.domain_label }}
                            </Badge>
                        </div>

                        <div
                            class="grid gap-2"
                            :class="
                                question.response_options.length <= 3
                                    ? 'sm:grid-cols-3'
                                    : 'sm:grid-cols-4'
                            "
                        >
                            <button
                                v-for="option in question.response_options"
                                :key="option.value"
                                type="button"
                                class="flex items-center justify-center rounded-xl border px-3 py-2.5 text-center text-xs font-medium transition-all focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                :class="
                                    form.answers[String(question.id)] ===
                                    option.value
                                        ? 'border-primary bg-primary/12 text-primary shadow-xs ring-1 ring-primary/30'
                                        : 'border-border bg-background text-muted-foreground hover:border-primary/40 hover:bg-muted/40 hover:text-foreground'
                                "
                                @click="
                                    selectAnswer(question.id, option.value)
                                "
                            >
                                {{ option.label }}
                            </button>
                        </div>
                    </div>

                    <InputError :message="form.errors.answers" />

                    <div class="flex flex-col gap-2">
                        <Label for="learner-reflection">
                            Anything else you want your School Guidance
                            Associate to know? (optional &amp; encrypted)
                        </Label>
                        <textarea
                            id="learner-reflection"
                            v-model="form.learner_reflection"
                            rows="3"
                            maxlength="2000"
                            placeholder="Share anything on your mind in your own words..."
                            class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm text-foreground shadow-xs placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        />
                        <InputError :message="form.errors.learner_reflection" />
                    </div>

                    <div
                        class="flex flex-col items-stretch justify-between gap-3 border-t border-border/70 pt-4 sm:flex-row sm:items-center"
                    >
                        <p class="flex items-center gap-1.5 text-xs text-muted-foreground">
                            <HeartHandshake class="size-4 text-primary" />
                            Reviewed strictly by your campus School Guidance
                            Associate.
                        </p>
                        <Button
                            type="submit"
                            :disabled="!allAnswered || form.processing"
                            class="gap-1.5"
                        >
                            <Spinner v-if="form.processing" />
                            <Send v-else class="size-4" />
                            Submit Confidential Check-In
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <!-- Immediate Support Notice -->
        <Card class="border-teal-500/30 bg-teal-500/5 shadow-xs">
            <CardContent class="flex items-start gap-3 p-4 text-xs">
                <PhoneCall class="mt-0.5 size-4 shrink-0 text-teal-600 dark:text-teal-400" />
                <div class="flex flex-col gap-0.5">
                    <span class="font-semibold text-foreground">
                        Need someone to talk to right now?
                    </span>
                    <span class="text-muted-foreground">
                        You can visit your School Guidance Office anytime or
                        call the National Center for Mental Health (NCMH) Crisis
                        Hotline at <strong>1553</strong> (toll-free landline) or
                        <strong>0917-899-8727</strong>.
                    </span>
                </div>
            </CardContent>
        </Card>

        <!-- Past Check-Ins -->
        <Card v-if="pastCheckIns.length > 0" class="border-border/80 shadow-xs">
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">Your Recent Check-Ins</CardTitle>
                <CardDescription>
                    A private record of your submitted check-ins.
                </CardDescription>
            </CardHeader>
            <CardContent class="divide-y divide-border/70 p-0">
                <div
                    v-for="item in pastCheckIns"
                    :key="item.id"
                    class="flex flex-col gap-1.5 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex flex-col gap-0.5">
                        <span class="text-sm font-medium text-foreground">
                            {{ item.instrument_title }}
                        </span>
                        <span class="text-xs text-muted-foreground">
                            {{ item.support_message }}
                        </span>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <Badge
                            v-if="item.reviewed"
                            variant="secondary"
                            class="gap-1 bg-emerald-500/12 text-[11px] text-emerald-700 dark:text-emerald-300"
                        >
                            <CheckCircle2 class="size-3" />
                            Reviewed
                        </Badge>
                        <Badge v-else variant="outline" class="gap-1 text-[11px]">
                            <Sparkles class="size-3" />
                            Received
                        </Badge>
                        <span class="text-xs text-muted-foreground">
                            {{ item.submitted_at_display }}
                        </span>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
