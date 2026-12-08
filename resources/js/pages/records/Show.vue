<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Building2,
    CalendarClock,
    CheckCircle2,
    Clock,
    Lock,
    Save,
    Shield,
    UserRound,
} from '@lucide/vue';
import { computed, ref } from 'vue';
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
import { index as learnerRecordsIndex } from '@/routes/learner-records';
import { update as updateLearnerProfile } from '@/routes/learner-records/profile';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Learner Records',
                href: learnerRecordsIndex(),
            },
            {
                title: 'Digital Profile',
                href: '#',
            },
        ],
    },
});

type TimetableBlock = {
    id: number;
    day_of_week: number;
    start_time: string;
    end_time: string;
    subject_name: string;
    teacher_name: string | null;
    is_core_subject: boolean;
};

type ActivityItem = {
    id: number;
    title: string;
    activity_type: string;
    activity_type_label: string;
    starts_at: string;
    ends_at: string;
    blocks_counseling: boolean;
};

type ConfidentialNoteItem = {
    id: number;
    case_id: number;
    case_code: string;
    counselor_name: string;
    conducted_at_display: string;
    duration_minutes: number;
    modality_label: string;
    session_notes: string;
    assessment_summary: string | null;
};

type Props = {
    learner: {
        id: number;
        name: string;
        email: string;
        student_id_number: string | null;
        grade_level: string | null;
        school_level_label: string | null;
        section: string | null;
        adviser: { id: number; name: string; email: string } | null;
        campus: {
            id: number;
            name: string;
            code: string;
            municipality: string | null;
        } | null;
    };
    profile: {
        lrn: string;
        birthdate: string;
        sex: string;
        guardian_name: string;
        guardian_relationship: string;
        guardian_phone: string;
        home_address: string;
        emergency_contact_notes: string;
        has_parental_consent: boolean;
        parental_consent_signed_at: string | null;
    };
    timetable: TimetableBlock[];
    upcomingActivities: ActivityItem[];
    canManageProfile: boolean;
    canViewConfidentialNotes: boolean;
    confidentialNotes: ConfidentialNoteItem[] | null;
};

const props = defineProps<Props>();

const activeTab = ref<'profile' | 'timetable' | 'confidential'>('profile');

const dayNames: Record<number, string> = {
    1: 'Monday',
    2: 'Tuesday',
    3: 'Wednesday',
    4: 'Thursday',
    5: 'Friday',
};

const timetableByDay = computed(() => {
    const grouped: Record<number, TimetableBlock[]> = {
        1: [],
        2: [],
        3: [],
        4: [],
        5: [],
    };

    for (const block of props.timetable) {
        if (!grouped[block.day_of_week]) {
            grouped[block.day_of_week] = [];
        }

        grouped[block.day_of_week].push(block);
    }

    return grouped;
});

const profileForm = useForm({
    lrn: props.profile.lrn,
    birthdate: props.profile.birthdate,
    sex: props.profile.sex || 'unspecified',
    guardian_name: props.profile.guardian_name,
    guardian_relationship: props.profile.guardian_relationship,
    guardian_phone: props.profile.guardian_phone,
    home_address: props.profile.home_address,
    emergency_contact_notes: props.profile.emergency_contact_notes,
    has_parental_consent: props.profile.has_parental_consent,
});

function submitProfile(): void {
    profileForm
        .transform((data) => ({
            ...data,
            sex: data.sex === 'unspecified' ? '' : data.sex,
        }))
        .put(updateLearnerProfile(props.learner.id).url, {
            preserveScroll: true,
        });
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head :title="`${learner.name} — Learner Profile`" />

        <!-- Top Navigation & Learner Header -->
        <div class="flex flex-col gap-4">
            <Button variant="ghost" size="sm" class="w-fit gap-1.5 px-2" as-child>
                <Link :href="learnerRecordsIndex()">
                    <ArrowLeft class="size-4" />
                    Back to Learner Records
                </Link>
            </Button>

            <div
                class="flex flex-col gap-4 rounded-2xl border border-border/80 bg-card p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-center gap-4">
                    <Avatar class="size-14 shrink-0">
                        <AvatarFallback
                            class="bg-primary/10 text-base font-bold text-primary"
                        >
                            {{ getInitials(learner.name) }}
                        </AvatarFallback>
                    </Avatar>
                    <div class="flex flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-xl font-bold text-foreground">
                                {{ learner.name }}
                            </h1>
                            <Badge
                                v-if="learner.school_level_label"
                                variant="secondary"
                            >
                                {{ learner.school_level_label }}
                            </Badge>
                        </div>
                        <div
                            class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground"
                        >
                            <span>{{ learner.email }}</span>
                            <span v-if="learner.student_id_number">
                                &bull; Student ID:
                                {{ learner.student_id_number }}
                            </span>
                            <span v-if="learner.grade_level && learner.section">
                                &bull; {{ learner.grade_level }} &mdash;
                                {{ learner.section }}
                            </span>
                            <span v-if="learner.adviser">
                                &bull; Adviser: {{ learner.adviser.name }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Badge
                        v-if="learner.campus"
                        variant="outline"
                        class="gap-1.5"
                    >
                        <Building2 class="size-3" />
                        {{ learner.campus.name }}
                    </Badge>
                    <Badge
                        v-if="profile.has_parental_consent"
                        variant="secondary"
                        class="gap-1 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300"
                    >
                        <CheckCircle2 class="size-3" />
                        Parental Consent Verified
                    </Badge>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="flex flex-wrap gap-2 border-b border-border/70 pb-3">
            <Button
                type="button"
                size="sm"
                :variant="activeTab === 'profile' ? 'default' : 'outline'"
                class="gap-1.5"
                @click="activeTab = 'profile'"
            >
                <UserRound class="size-4" />
                Demographics &amp; Guardian
            </Button>
            <Button
                type="button"
                size="sm"
                :variant="activeTab === 'timetable' ? 'default' : 'outline'"
                class="gap-1.5"
                @click="activeTab = 'timetable'"
            >
                <CalendarClock class="size-4" />
                Class Timetable ({{ timetable.length }})
            </Button>
            <Button
                v-if="canViewConfidentialNotes"
                type="button"
                size="sm"
                :variant="activeTab === 'confidential' ? 'default' : 'outline'"
                class="gap-1.5"
                @click="activeTab = 'confidential'"
            >
                <Lock class="size-4" />
                Confidential Clinical Notes
            </Button>
        </div>

        <!-- TAB 1: Demographics & Guardian -->
        <Card
            v-if="activeTab === 'profile'"
            class="border-border/80 shadow-xs"
        >
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">
                    Learner Demographics &amp; Guardian Information
                </CardTitle>
                <CardDescription>
                    Non-clinical demographic details used for learner support
                    coordination and parental consent tracking.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-5">
                <form
                    class="flex flex-col gap-5"
                    @submit.prevent="submitProfile"
                >
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="flex flex-col gap-2">
                            <Label for="profile-lrn">
                                DepEd LRN (12-digit)
                            </Label>
                            <Input
                                id="profile-lrn"
                                v-model="profileForm.lrn"
                                :disabled="!canManageProfile"
                                placeholder="e.g., 120804120001"
                                class="font-mono"
                            />
                            <InputError :message="profileForm.errors.lrn" />
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="profile-birthdate">Birthdate</Label>
                            <Input
                                id="profile-birthdate"
                                v-model="profileForm.birthdate"
                                type="date"
                                :disabled="!canManageProfile"
                            />
                            <InputError
                                :message="profileForm.errors.birthdate"
                            />
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="profile-sex">Sex</Label>
                            <Select
                                v-model="profileForm.sex"
                                :disabled="!canManageProfile"
                            >
                                <SelectTrigger
                                    id="profile-sex"
                                    class="h-10 w-full"
                                >
                                    <SelectValue placeholder="Select" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="unspecified">
                                        Not specified
                                    </SelectItem>
                                    <SelectItem value="female">Female</SelectItem>
                                    <SelectItem value="male">Male</SelectItem>
                                    <SelectItem value="prefer_not_to_say">
                                        Prefer not to say
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="profileForm.errors.sex" />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="flex flex-col gap-2">
                            <Label for="guardian-name">Guardian full name</Label>
                            <Input
                                id="guardian-name"
                                v-model="profileForm.guardian_name"
                                :disabled="!canManageProfile"
                                placeholder="e.g., Elena Dela Cruz"
                            />
                            <InputError
                                :message="profileForm.errors.guardian_name"
                            />
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="guardian-rel">Relationship</Label>
                            <Input
                                id="guardian-rel"
                                v-model="profileForm.guardian_relationship"
                                :disabled="!canManageProfile"
                                placeholder="e.g., Mother"
                            />
                            <InputError
                                :message="
                                    profileForm.errors.guardian_relationship
                                "
                            />
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="guardian-phone">Guardian phone</Label>
                            <Input
                                id="guardian-phone"
                                v-model="profileForm.guardian_phone"
                                :disabled="!canManageProfile"
                                placeholder="+63 9XX XXX XXXX"
                            />
                            <InputError
                                :message="profileForm.errors.guardian_phone"
                            />
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="flex flex-col gap-2">
                            <Label for="home-address">Home address</Label>
                            <Input
                                id="home-address"
                                v-model="profileForm.home_address"
                                :disabled="!canManageProfile"
                                placeholder="Barangay, Municipality, Cotabato"
                            />
                            <InputError
                                :message="profileForm.errors.home_address"
                            />
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="emergency-notes">
                                Emergency contact notes
                            </Label>
                            <Input
                                id="emergency-notes"
                                v-model="profileForm.emergency_contact_notes"
                                :disabled="!canManageProfile"
                                placeholder="Alternate contact or preferred call hours"
                            />
                            <InputError
                                :message="
                                    profileForm.errors.emergency_contact_notes
                                "
                            />
                        </div>
                    </div>

                    <div
                        class="flex items-center gap-3 rounded-xl border border-border/80 bg-muted/25 p-3.5"
                    >
                        <Checkbox
                            id="parental-consent"
                            :model-value="profileForm.has_parental_consent"
                            :disabled="!canManageProfile"
                            @update:model-value="
                                (val) =>
                                    (profileForm.has_parental_consent =
                                        Boolean(val))
                            "
                        />
                        <div class="flex flex-col">
                            <Label
                                for="parental-consent"
                                class="text-sm font-medium"
                            >
                                Parental / Guardian Guidance Consent on File
                            </Label>
                            <span class="text-xs text-muted-foreground">
                                Confirms guardian awareness for school-based
                                guidance check-ins and consultations (RA 12080).
                            </span>
                        </div>
                    </div>

                    <div v-if="canManageProfile" class="flex justify-end">
                        <Button
                            type="submit"
                            :disabled="profileForm.processing"
                            class="gap-1.5"
                        >
                            <Spinner v-if="profileForm.processing" />
                            <Save v-else class="size-4" />
                            Save Learner Profile
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <!-- TAB 2: Class Timetable & School Activities -->
        <div
            v-else-if="activeTab === 'timetable'"
            class="grid gap-6 lg:grid-cols-12"
        >
            <Card class="border-border/80 shadow-xs lg:col-span-8">
                <CardHeader class="border-b border-border/70 pb-4">
                    <CardTitle class="text-base">
                        Weekly Academic Class Timetable
                    </CardTitle>
                    <CardDescription>
                        Core subjects are automatically protected during
                        conflict-free counseling appointment scheduling.
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-4 sm:p-5">
                    <p
                        v-if="timetable.length === 0"
                        class="py-10 text-center text-xs text-muted-foreground"
                    >
                        No class timetable blocks configured yet for this
                        learner's section.
                    </p>
                    <div v-else class="flex flex-col gap-4">
                        <div
                            v-for="day in [1, 2, 3, 4, 5]"
                            :key="day"
                            class="rounded-xl border border-border/70 p-3.5"
                        >
                            <p
                                class="mb-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                {{ dayNames[day] }}
                            </p>
                            <div
                                v-if="timetableByDay[day].length === 0"
                                class="text-xs text-muted-foreground"
                            >
                                No classes recorded
                            </div>
                            <div v-else class="flex flex-col gap-2">
                                <div
                                    v-for="block in timetableByDay[day]"
                                    :key="block.id"
                                    class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-muted/30 px-3 py-2 text-xs"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <Clock
                                            class="size-3.5 text-muted-foreground"
                                        />
                                        <span class="font-mono font-medium">
                                            {{ block.start_time }}–{{
                                                block.end_time
                                            }}
                                        </span>
                                        <span
                                            class="font-semibold text-foreground"
                                        >
                                            {{ block.subject_name }}
                                        </span>
                                    </div>
                                    <Badge
                                        :variant="
                                            block.is_core_subject
                                                ? 'default'
                                                : 'secondary'
                                        "
                                        class="text-[10px]"
                                    >
                                        {{
                                            block.is_core_subject
                                                ? 'Core Subject (Protected)'
                                                : 'Non-Core / Flexible'
                                        }}
                                    </Badge>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card class="border-border/80 shadow-xs lg:col-span-4">
                <CardHeader class="border-b border-border/70 pb-4">
                    <CardTitle class="text-base">
                        Upcoming School Activities
                    </CardTitle>
                    <CardDescription>
                        Exams &amp; campus events affecting appointment windows.
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-4">
                    <p
                        v-if="upcomingActivities.length === 0"
                        class="py-8 text-center text-xs text-muted-foreground"
                    >
                        No upcoming campus activities recorded.
                    </p>
                    <div v-else class="flex flex-col gap-3">
                        <div
                            v-for="activity in upcomingActivities"
                            :key="activity.id"
                            class="rounded-xl border border-border/80 p-3 text-xs"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-foreground">
                                    {{ activity.title }}
                                </span>
                                <Badge variant="outline" class="text-[10px]">
                                    {{ activity.activity_type_label }}
                                </Badge>
                            </div>
                            <p class="mt-1 text-muted-foreground">
                                {{
                                    activity.blocks_counseling
                                        ? 'Blocks counseling scheduling'
                                        : 'Does not block counseling'
                                }}
                            </p>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- TAB 3: Confidential Clinical Notes (Guidance Associate ONLY) -->
        <Card
            v-else-if="activeTab === 'confidential' && canViewConfidentialNotes"
            class="border-violet-500/30 shadow-xs"
        >
            <CardHeader class="border-b border-border/70 pb-4">
                <div class="flex items-center gap-2">
                    <Lock class="size-4 text-violet-600 dark:text-violet-400" />
                    <CardTitle class="text-base">
                        Confidential Counseling Notes (Encrypted Vault)
                    </CardTitle>
                </div>
                <CardDescription>
                    Accessible exclusively to authorized School Guidance
                    Associates. Protected from Division Admin, Principal, and
                    Class Adviser access under RA 12080.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-5">
                <div
                    v-if="!confidentialNotes || confidentialNotes.length === 0"
                    class="py-6 text-center"
                >
                    <Shield class="mx-auto mb-2 size-8 text-violet-500/70" />
                    <p class="text-sm font-semibold text-foreground">
                        No confidential consultation sessions logged yet
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Encrypted clinical consultation notes and intervention
                        logs will appear here once cases and consultations are
                        recorded.
                    </p>
                </div>
                <div v-else class="flex flex-col gap-3">
                    <div
                        v-for="note in confidentialNotes"
                        :key="note.id"
                        class="rounded-xl border border-violet-500/20 bg-violet-500/5 p-4 text-xs"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <Badge variant="outline" class="font-mono text-[10px]">
                                    {{ note.case_code }}
                                </Badge>
                                <span class="font-semibold text-foreground">
                                    {{ note.conducted_at_display }}
                                </span>
                            </div>
                            <span class="text-muted-foreground">
                                {{ note.counselor_name }} &middot;
                                {{ note.duration_minutes }} min
                            </span>
                        </div>
                        <p class="mt-2 whitespace-pre-line text-foreground">
                            {{ note.session_notes }}
                        </p>
                        <p
                            v-if="note.assessment_summary"
                            class="mt-2 border-t border-border/60 pt-2 text-muted-foreground"
                        >
                            <strong>Assessment:</strong>
                            {{ note.assessment_summary }}
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
