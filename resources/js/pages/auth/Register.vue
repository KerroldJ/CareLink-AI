<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    Building2,
    Check,
    CheckCircle2,
    GraduationCap,
    KeyRound,
    ShieldCheck,
} from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import { lookupCampus } from '@/actions/App/Http/Controllers/StudentRegistrationController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { login } from '@/routes';
import type { GradeLevelOption } from '@/types';

const props = defineProps<{
    passwordRules: string;
    initialCode?: string;
}>();

defineOptions({
    layout: {
        title: 'Student Registration',
        description:
            'Verify your school enrollment code to create your learner account',
    },
});

type VerifiedCampus = {
    id: number;
    name: string;
    code: string;
    enrollment_code: string;
};

const codeInput = ref(props.initialCode ?? '');
const verifyingCode = ref(false);
const codeError = ref<string | null>(null);
const verifiedCampus = ref<VerifiedCampus | null>(null);
const campusGradeLevels = ref<GradeLevelOption[]>([]);

const form = useForm({
    enrollment_code: props.initialCode ?? '',
    student_id_number: '',
    name: '',
    email: '',
    grade_level_id: '',
    section_id: '',
    password: '',
    password_confirmation: '',
});

const availableSections = computed(() => {
    if (!form.grade_level_id) {
        return [];
    }

    const selectedGrade = campusGradeLevels.value.find(
        (grade) => String(grade.id) === form.grade_level_id,
    );

    return selectedGrade?.sections ?? [];
});

watch(
    () => form.grade_level_id,
    () => {
        const sectionStillValid = availableSections.value.some(
            (section) => String(section.id) === form.section_id,
        );

        if (!sectionStillValid) {
            form.section_id = '';
        }
    },
);

async function verifyCampusCode(): Promise<void> {
    const trimmed = codeInput.value.trim().toUpperCase();

    if (!trimmed) {
        codeError.value = 'Please enter your campus enrollment code.';

        return;
    }

    verifyingCode.value = true;
    codeError.value = null;

    try {
        const response = await fetch(
            lookupCampus.url({ query: { code: trimmed } }),
            {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            },
        );

        const data = (await response.json()) as {
            campus?: VerifiedCampus;
            gradeLevels?: GradeLevelOption[];
            message?: string;
        };

        if (!response.ok || !data.campus) {
            verifiedCampus.value = null;
            campusGradeLevels.value = [];
            codeError.value =
                data.message || 'Invalid or inactive campus enrollment code.';

            return;
        }

        verifiedCampus.value = data.campus;
        campusGradeLevels.value = data.gradeLevels ?? [];
        form.enrollment_code = data.campus.enrollment_code;
        form.grade_level_id = '';
        form.section_id = '';
        form.clearErrors('enrollment_code');
    } catch {
        codeError.value =
            'Unable to verify campus code right now. Please try again.';
    } finally {
        verifyingCode.value = false;
    }
}

function resetVerifiedCampus(): void {
    verifiedCampus.value = null;
    campusGradeLevels.value = [];
    form.enrollment_code = '';
    form.grade_level_id = '';
    form.section_id = '';
    codeError.value = null;
}

onMounted(() => {
    if (props.initialCode) {
        void verifyCampusCode();
    }
});

function submit(): void {
    if (!verifiedCampus.value) {
        codeError.value = 'Please verify your campus enrollment code first.';

        return;
    }

    form.post('/register', {
        onFinish: () => {
            form.reset('password', 'password_confirmation');
        },
    });
}
</script>

<template>
    <div class="flex flex-col gap-5">
        <Head title="Student Registration" />

        <!-- Clean 2-Step Progress Stepper -->
        <div class="flex items-center gap-2">
            <div class="flex items-center gap-2">
                <div
                    class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold transition-colors"
                    :class="
                        verifiedCampus
                            ? 'bg-emerald-500 text-white'
                            : 'bg-primary text-primary-foreground'
                    "
                >
                    <Check v-if="verifiedCampus" class="size-3.5" />
                    <span v-else>1</span>
                </div>
                <span
                    class="text-xs font-medium"
                    :class="
                        verifiedCampus
                            ? 'text-emerald-700 dark:text-emerald-400'
                            : 'text-foreground'
                    "
                >
                    School Code
                </span>
            </div>

            <div
                class="h-px flex-1 transition-colors"
                :class="verifiedCampus ? 'bg-emerald-500/50' : 'bg-border'"
            />

            <div class="flex items-center gap-2">
                <div
                    class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold transition-colors"
                    :class="
                        verifiedCampus
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-muted text-muted-foreground'
                    "
                >
                    2
                </div>
                <span
                    class="text-xs font-medium"
                    :class="
                        verifiedCampus
                            ? 'text-foreground'
                            : 'text-muted-foreground'
                    "
                >
                    Learner Details
                </span>
            </div>
        </div>

        <!-- Step 1: Campus Enrollment Code -->
        <form
            v-if="!verifiedCampus"
            class="flex flex-col gap-4"
            @submit.prevent="verifyCampusCode"
        >
            <div class="flex flex-col gap-2">
                <Label for="campus-enrollment-code">
                    Campus Enrollment Code
                    <span class="text-destructive">*</span>
                </Label>
                <div class="relative">
                    <KeyRound
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        id="campus-enrollment-code"
                        v-model="codeInput"
                        type="text"
                        required
                        v-focus
                        placeholder="e.g., OSH-7K4M92"
                        class="h-11 pl-9 font-mono text-sm tracking-wider uppercase placeholder:font-sans placeholder:tracking-normal placeholder:normal-case"
                        :aria-invalid="
                            Boolean(codeError || form.errors.enrollment_code)
                        "
                    />
                </div>
                <InputError
                    :message="codeError || form.errors.enrollment_code"
                />
                <p
                    v-if="!codeError && !form.errors.enrollment_code"
                    class="text-xs text-muted-foreground"
                >
                    Ask your School Registrar, Principal, or Class Adviser for
                    your school's enrollment code.
                </p>
            </div>

            <Button
                type="submit"
                class="h-10 w-full gap-2 font-semibold shadow-xs"
                :disabled="verifyingCode"
            >
                <Spinner v-if="verifyingCode" />
                <span>Verify &amp; Continue</span>
                <ArrowRight v-if="!verifyingCode" class="size-4" />
            </Button>

            <div
                class="flex items-center justify-center gap-2 rounded-lg bg-muted/40 px-3 py-2 text-[11px] text-muted-foreground"
            >
                <GraduationCap class="size-3.5 shrink-0 text-primary" />
                <span>
                    Learners only &bull; Accounts require campus approval
                </span>
            </div>
        </form>

        <!-- Step 2: Verified Campus Banner + Student Registration Form -->
        <form v-else class="flex flex-col gap-5" @submit.prevent="submit">
            <!-- Verified Campus Pill -->
            <div
                class="flex items-center justify-between gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/8 px-3.5 py-2.5"
            >
                <div class="flex min-w-0 items-center gap-2.5">
                    <CheckCircle2
                        class="size-4 shrink-0 text-emerald-600 dark:text-emerald-400"
                    />
                    <div class="flex min-w-0 flex-col">
                        <span
                            class="truncate text-xs font-semibold text-foreground"
                        >
                            {{ verifiedCampus.name }}
                        </span>
                        <span
                            class="inline-flex items-center gap-1.5 text-[11px] text-muted-foreground"
                        >
                            <Building2 class="size-3" />
                            <span>{{ verifiedCampus.code }}</span>
                            <Badge
                                variant="outline"
                                class="h-4 px-1 font-mono text-[10px]"
                            >
                                {{ verifiedCampus.enrollment_code }}
                            </Badge>
                        </span>
                    </div>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="h-7 shrink-0 text-xs"
                    @click="resetVerifiedCampus"
                >
                    Change
                </Button>
            </div>

            <!-- Academic Placement -->
            <div class="flex flex-col gap-3.5">
                <div class="flex flex-col gap-2">
                    <Label for="student_id_number">
                        Student ID / LRN
                        <span class="text-destructive">*</span>
                    </Label>
                    <Input
                        id="student_id_number"
                        v-model="form.student_id_number"
                        type="text"
                        required
                        placeholder="e.g., 2026-00142"
                        :aria-invalid="Boolean(form.errors.student_id_number)"
                        class="h-10 font-mono"
                    />
                    <InputError :message="form.errors.student_id_number" />
                </div>

                <div class="flex flex-col gap-3.5 sm:flex-row">
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <Label for="grade_level_id">
                            Grade level
                            <span class="text-destructive">*</span>
                        </Label>
                        <Select
                            v-model="form.grade_level_id"
                            required
                            :disabled="campusGradeLevels.length === 0"
                        >
                            <SelectTrigger
                                id="grade_level_id"
                                class="h-10 w-full"
                                :aria-invalid="
                                    Boolean(form.errors.grade_level_id)
                                "
                            >
                                <SelectValue
                                    :placeholder="
                                        campusGradeLevels.length === 0
                                            ? 'No grades yet'
                                            : 'Select grade'
                                    "
                                />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="grade in campusGradeLevels"
                                    :key="grade.id"
                                    :value="String(grade.id)"
                                >
                                    {{ grade.name }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.grade_level_id" />
                    </div>

                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <Label for="section_id">
                            Section
                            <span class="text-destructive">*</span>
                        </Label>
                        <Select
                            v-model="form.section_id"
                            required
                            :disabled="
                                !form.grade_level_id ||
                                availableSections.length === 0
                            "
                        >
                            <SelectTrigger
                                id="section_id"
                                class="h-10 w-full"
                                :aria-invalid="Boolean(form.errors.section_id)"
                            >
                                <SelectValue
                                    :placeholder="
                                        !form.grade_level_id
                                            ? 'Pick grade first'
                                            : availableSections.length === 0
                                              ? 'No sections'
                                              : 'Select section'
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
                        <InputError :message="form.errors.section_id" />
                    </div>
                </div>
            </div>

            <!-- Personal & Account Info -->
            <div class="flex flex-col gap-3.5 border-t border-border/70 pt-4">
                <div class="flex flex-col gap-2">
                    <Label for="name">
                        Full name
                        <span class="text-destructive">*</span>
                    </Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        type="text"
                        required
                        autocomplete="name"
                        placeholder="e.g., Maria Santos"
                        :aria-invalid="Boolean(form.errors.name)"
                        class="h-10"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="flex flex-col gap-2">
                    <Label for="email">
                        School email
                        <span class="text-destructive">*</span>
                    </Label>
                    <Input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        autocomplete="email"
                        placeholder="name@school.edu"
                        :aria-invalid="Boolean(form.errors.email)"
                        class="h-10"
                    />
                    <InputError :message="form.errors.email" />
                </div>
            </div>

            <!-- Password -->
            <div class="flex flex-col gap-3.5 border-t border-border/70 pt-4">
                <div class="flex flex-col gap-2">
                    <Label for="password">
                        Password
                        <span class="text-destructive">*</span>
                    </Label>
                    <PasswordInput
                        id="password"
                        v-model="form.password"
                        required
                        autocomplete="new-password"
                        placeholder="Create a password"
                        :passwordrules="passwordRules"
                        :aria-invalid="Boolean(form.errors.password)"
                        class="h-10"
                    />
                    <p
                        v-if="!form.errors.password"
                        class="text-xs text-muted-foreground"
                    >
                        Use at least 8 characters to keep your account secure.
                    </p>
                    <InputError :message="form.errors.password" />
                </div>

                <div class="flex flex-col gap-2">
                    <Label for="password_confirmation">
                        Confirm password
                        <span class="text-destructive">*</span>
                    </Label>
                    <PasswordInput
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        required
                        autocomplete="new-password"
                        placeholder="Re-enter your password"
                        :passwordrules="passwordRules"
                        :aria-invalid="
                            Boolean(form.errors.password_confirmation)
                        "
                        class="h-10"
                    />
                    <InputError :message="form.errors.password_confirmation" />
                </div>
            </div>

            <div class="flex flex-col gap-2.5">
                <Button
                    type="submit"
                    class="h-10 w-full gap-2 font-semibold shadow-xs"
                    :disabled="form.processing"
                    data-test="register-user-button"
                >
                    <Spinner v-if="form.processing" />
                    <ShieldCheck v-else class="size-4" />
                    Submit for Campus Approval
                </Button>
                <p class="text-center text-[11px] text-muted-foreground">
                    Your School Registrar or Principal will review and activate
                    your account.
                </p>
            </div>
        </form>

        <div
            class="border-t border-border/60 pt-4 text-center text-sm text-muted-foreground"
        >
            Already have an account?
            <TextLink :href="login()">Sign in</TextLink>
        </div>
    </div>
</template>
