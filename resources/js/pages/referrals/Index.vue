<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    FolderOpen,
    Plus,
    Share2,
    XCircle,
} from '@lucide/vue';
import { ref } from 'vue';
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
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { show as casesShow } from '@/routes/cases';
import {
    index as referralsIndex,
    store as storeReferral,
} from '@/routes/referrals';
import { update as updateReferralStatus } from '@/routes/referrals/status';
import type { Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Referrals',
                href: referralsIndex(),
            },
        ],
    },
});

type ReferralItem = {
    id: number;
    guidance_case_id: number | null;
    case_code: string | null;
    learner: {
        id: number;
        name: string;
        grade_level: string | null;
        section: string | null;
    };
    direction: string;
    direction_label: string;
    referred_by_name: string;
    external_agency: string | null;
    observable_reason: string;
    urgency: string;
    urgency_label: string;
    status: string;
    status_label: string;
    outcome_summary: string | null;
    created_at_display: string | null;
};

type Props = {
    referrals: Paginated<ReferralItem>;
    learners: { id: number; name: string; grade_section: string }[];
    openCases: { id: number; label: string; learner_id: number }[];
    canManageReferrals: boolean;
    isLearnerSelfRequest: boolean;
};

const props = defineProps<Props>();

const isDialogOpen = ref(false);

const form = useForm({
    learner_id: props.isLearnerSelfRequest && props.learners[0] ? String(props.learners[0].id) : '',
    guidance_case_id: 'none',
    direction: props.canManageReferrals ? 'outbound' : 'inbound',
    external_agency: '',
    observable_reason: '',
    urgency: 'moderate',
});

function submitReferral(): void {
    form.transform((data) => ({
        ...data,
        guidance_case_id:
            data.guidance_case_id === 'none' ? '' : data.guidance_case_id,
    })).post(storeReferral().url, {
        preserveScroll: true,
        onSuccess: () => {
            isDialogOpen.value = false;
            form.observable_reason = '';
            form.external_agency = '';
        },
    });
}

function setStatus(id: number, status: string): void {
    router.patch(
        updateReferralStatus(id).url,
        { status },
        { preserveScroll: true },
    );
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head
            :title="
                isLearnerSelfRequest
                    ? 'Request Counseling'
                    : 'Guidance Referrals'
            "
        />

        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    {{
                        isLearnerSelfRequest
                            ? 'Confidential Counseling Requests'
                            : 'Guidance Referrals'
                    }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{
                        canManageReferrals
                            ? 'Review inbound referrals from Class Advisers, Principals, and Learners, and track outbound external referrals.'
                            : isLearnerSelfRequest
                              ? 'Request a private conversation with your School Guidance Associate anytime.'
                              : 'Initiate learner support referrals to the School Guidance Office using observable classroom indicators.'
                    }}
                </p>
            </div>
            <Button class="w-fit gap-2 shadow-xs" @click="isDialogOpen = true">
                <Plus class="size-4" />
                {{
                    isLearnerSelfRequest
                        ? 'Request Counseling'
                        : canManageReferrals
                          ? 'Log External Referral'
                          : 'Refer a Learner'
                }}
            </Button>
        </div>

        <Card class="border-border/80 shadow-xs">
            <CardHeader class="border-b border-border/70 pb-4">
                <CardTitle class="text-base">
                    {{
                        canManageReferrals
                            ? 'Campus Referral Queue'
                            : 'Submitted Requests & Referrals'
                    }}
                </CardTitle>
                <CardDescription>
                    Accepting an inbound referral automatically opens a
                    confidential Guidance Case.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-4 sm:p-5">
                <p
                    v-if="referrals.data.length === 0"
                    class="py-12 text-center text-xs text-muted-foreground"
                >
                    No referrals recorded yet.
                </p>

                <div v-else class="flex flex-col gap-3">
                    <div
                        v-for="item in referrals.data"
                        :key="item.id"
                        class="flex flex-col gap-3 rounded-xl border border-border/80 bg-card p-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="flex flex-col gap-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="text-sm font-semibold text-foreground"
                                >
                                    {{ item.learner.name }}
                                </span>
                                <Badge variant="outline" class="text-[11px]">
                                    {{ item.direction_label }}
                                </Badge>
                                <Badge variant="secondary" class="text-[11px]">
                                    {{ item.urgency_label }}
                                </Badge>
                                <Badge
                                    variant="outline"
                                    class="border-primary/30 bg-primary/10 text-[11px] text-primary"
                                >
                                    {{ item.status_label }}
                                </Badge>
                            </div>
                            <p class="text-xs text-foreground">
                                {{ item.observable_reason }}
                            </p>
                            <span class="text-xs text-muted-foreground">
                                Submitted by {{ item.referred_by_name }}
                                <template v-if="item.external_agency">
                                    &bull; External Agency:
                                    {{ item.external_agency }}
                                </template>
                                &bull; {{ item.created_at_display }}
                            </span>
                        </div>

                        <div
                            v-if="canManageReferrals"
                            class="flex shrink-0 flex-wrap items-center gap-2"
                        >
                            <Button
                                v-if="item.guidance_case_id"
                                size="sm"
                                variant="outline"
                                as-child
                            >
                                <Link
                                    :href="casesShow(item.guidance_case_id)"
                                    class="gap-1.5"
                                >
                                    <FolderOpen class="size-3.5" />
                                    {{ item.case_code }}
                                </Link>
                            </Button>
                            <Button
                                v-if="item.status === 'pending'"
                                size="sm"
                                class="gap-1"
                                @click="setStatus(item.id, 'accepted')"
                            >
                                <CheckCircle2 class="size-3.5" />
                                Accept &amp; Open Case
                            </Button>
                            <Button
                                v-if="
                                    ['accepted', 'in_progress'].includes(
                                        item.status,
                                    )
                                "
                                size="sm"
                                variant="outline"
                                class="gap-1 text-emerald-700 dark:text-emerald-300"
                                @click="setStatus(item.id, 'completed')"
                            >
                                <CheckCircle2 class="size-3.5" />
                                Complete
                            </Button>
                            <Button
                                v-if="item.status === 'pending'"
                                size="sm"
                                variant="ghost"
                                class="gap-1 text-destructive"
                                @click="setStatus(item.id, 'declined')"
                            >
                                <XCircle class="size-3.5" />
                                Decline
                            </Button>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Referral Initiation Dialog -->
        <Dialog v-model:open="isDialogOpen">
            <DialogContent
                class="flex max-h-[90vh] flex-col gap-0 overflow-hidden p-0 sm:max-w-lg"
                @open-auto-focus.prevent
            >
                <DialogHeader
                    class="border-b border-border/70 px-6 py-5 pr-12 text-left"
                >
                    <DialogTitle class="flex items-center gap-2">
                        <Share2 class="size-4 text-primary" />
                        {{
                            isLearnerSelfRequest
                                ? 'Request Confidential Counseling'
                                : canManageReferrals
                                  ? 'Log External Specialist Referral'
                                  : 'Refer Learner to Guidance'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            isLearnerSelfRequest
                                ? 'Only your School Guidance Associate will see your message.'
                                : 'Share observable indicators so the Guidance Office can triage and schedule conflict-free support.'
                        }}
                    </DialogDescription>
                </DialogHeader>
                <form
                    class="flex min-h-0 flex-1 flex-col"
                    @submit.prevent="submitReferral"
                >
                    <div
                        class="flex flex-1 flex-col gap-4 overflow-y-auto px-6 py-5"
                    >
                        <div
                            v-if="!isLearnerSelfRequest"
                            class="flex flex-col gap-2"
                        >
                            <Label>Learner</Label>
                            <Select v-model="form.learner_id">
                                <SelectTrigger class="h-10 w-full">
                                    <SelectValue
                                        placeholder="Select a learner"
                                    />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="learner in learners"
                                        :key="learner.id"
                                        :value="String(learner.id)"
                                    >
                                        {{ learner.name }}
                                        {{
                                            learner.grade_section
                                                ? `(${learner.grade_section})`
                                                : ''
                                        }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError :message="form.errors.learner_id" />
                        </div>

                        <div
                            v-if="canManageReferrals"
                            class="flex flex-col gap-2"
                        >
                            <Label>Linked Guidance Case (optional)</Label>
                            <Select v-model="form.guidance_case_id">
                                <SelectTrigger class="h-10 w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">
                                        No linked case
                                    </SelectItem>
                                    <SelectItem
                                        v-for="c in openCases"
                                        :key="c.id"
                                        :value="String(c.id)"
                                    >
                                        {{ c.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div
                            v-if="canManageReferrals"
                            class="flex flex-col gap-2"
                        >
                            <Label for="ext-agency">
                                External Agency / Specialist
                            </Label>
                            <Input
                                id="ext-agency"
                                v-model="form.external_agency"
                                required
                                placeholder="e.g., RHU / DSWD / DepEd Division Psychosocial Unit"
                            />
                            <InputError
                                :message="form.errors.external_agency"
                            />
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label>Urgency</Label>
                            <Select v-model="form.urgency">
                                <SelectTrigger class="h-10 w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="high_urgent">
                                        High / Urgent (Immediate Attention)
                                    </SelectItem>
                                    <SelectItem value="moderate">
                                        Moderate (Within 3–5 school days)
                                    </SelectItem>
                                    <SelectItem value="low">
                                        Routine Support
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="ref-notes">
                                {{
                                    isLearnerSelfRequest
                                        ? 'How can we help you today?'
                                        : 'Observable behavioral indicators / referral reason'
                                }}
                            </Label>
                            <textarea
                                id="ref-notes"
                                v-model="form.observable_reason"
                                rows="4"
                                required
                                placeholder="Describe what you have observed or what support is needed..."
                                class="w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            />
                            <InputError
                                :message="form.errors.observable_reason"
                            />
                        </div>
                    </div>

                    <DialogFooter
                        class="mt-0 flex-row items-center justify-end gap-2 border-t border-border/70 bg-muted/20 px-6 py-4"
                    >
                        <Button
                            type="button"
                            variant="outline"
                            @click="isDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            <Spinner v-if="form.processing" />
                            Submit
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
