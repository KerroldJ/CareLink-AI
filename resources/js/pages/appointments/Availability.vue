<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CalendarOff, Clock, Plus, Trash2 } from '@lucide/vue';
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
import {
    destroy as destroyAvailability,
    index as availabilityIndex,
    store as storeAvailability,
} from '@/routes/availability';
import {
    destroy as destroyUnavailability,
    store as storeUnavailability,
} from '@/routes/unavailabilities';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'My Availability',
                href: availabilityIndex(),
            },
        ],
    },
});

type AvailabilityItem = {
    id: number;
    day_of_week: number;
    start_time: string;
    end_time: string;
    slot_duration_minutes: number;
    is_active: boolean;
};

type UnavailabilityItem = {
    id: number;
    starts_at: string;
    ends_at: string;
    starts_at_display: string;
    ends_at_display: string;
    reason: string | null;
};

type Props = {
    availabilities: AvailabilityItem[];
    unavailabilities: UnavailabilityItem[];
};

defineProps<Props>();

const dayNames: Record<number, string> = {
    1: 'Monday',
    2: 'Tuesday',
    3: 'Wednesday',
    4: 'Thursday',
    5: 'Friday',
};

const isSlotDialogOpen = ref(false);
const slotForm = useForm({
    day_of_week: '1',
    start_time: '08:00',
    end_time: '12:00',
    slot_duration_minutes: '45',
    is_active: true,
});

function submitSlot(): void {
    slotForm.post(storeAvailability().url, {
        preserveScroll: true,
        onSuccess: () => {
            isSlotDialogOpen.value = false;
            slotForm.reset();
        },
    });
}

function removeSlot(id: number): void {
    router.delete(destroyAvailability(id).url, { preserveScroll: true });
}

const isBlackoutDialogOpen = ref(false);
const blackoutForm = useForm({
    starts_at: '',
    ends_at: '',
    reason: '',
});

function submitBlackout(): void {
    blackoutForm.post(storeUnavailability().url, {
        preserveScroll: true,
        onSuccess: () => {
            isBlackoutDialogOpen.value = false;
            blackoutForm.reset();
        },
    });
}

function removeBlackout(id: number): void {
    router.delete(destroyUnavailability(id).url, { preserveScroll: true });
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <Head title="Consultation Availability" />

        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex flex-col gap-1">
                <h1 class="text-2xl font-bold tracking-tight text-foreground">
                    Consultation Availability
                </h1>
                <p class="text-sm text-muted-foreground">
                    Set your weekly open consultation hours and blackout windows
                    used by the conflict-free appointment scheduler.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    class="gap-1.5"
                    @click="isBlackoutDialogOpen = true"
                >
                    <CalendarOff class="size-4" />
                    Add Blackout Date
                </Button>
                <Button
                    size="sm"
                    class="gap-1.5 shadow-xs"
                    @click="isSlotDialogOpen = true"
                >
                    <Plus class="size-4" />
                    Add Weekly Window
                </Button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Recurring Weekly Windows -->
            <Card class="border-border/80 shadow-xs lg:col-span-7">
                <CardHeader class="border-b border-border/70 pb-4">
                    <CardTitle class="text-base">
                        Weekly Consultation Windows
                    </CardTitle>
                    <CardDescription>
                        Open hours when learners may be auto-assigned
                        appointments.
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-4 sm:p-5">
                    <p
                        v-if="availabilities.length === 0"
                        class="py-10 text-center text-xs text-muted-foreground"
                    >
                        No weekly availability windows configured yet.
                    </p>
                    <div v-else class="flex flex-col gap-2.5">
                        <div
                            v-for="slot in availabilities"
                            :key="slot.id"
                            class="flex items-center justify-between gap-3 rounded-xl border border-border/80 px-4 py-3 text-sm"
                        >
                            <div class="flex flex-wrap items-center gap-2.5">
                                <Clock class="size-4 text-primary" />
                                <span class="font-semibold text-foreground">
                                    {{ dayNames[slot.day_of_week] }}
                                </span>
                                <span class="font-mono text-xs text-foreground">
                                    {{ slot.start_time }}–{{ slot.end_time }}
                                </span>
                                <Badge variant="secondary" class="text-[11px]">
                                    {{ slot.slot_duration_minutes }} min slots
                                </Badge>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-8 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                @click="removeSlot(slot.id)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Blackout / Unavailability Dates -->
            <Card class="border-border/80 shadow-xs lg:col-span-5">
                <CardHeader class="border-b border-border/70 pb-4">
                    <CardTitle class="text-base">
                        Unavailability &amp; Leave Blackouts
                    </CardTitle>
                    <CardDescription>
                        Meetings, trainings, or leave periods excluded from
                        scheduling.
                    </CardDescription>
                </CardHeader>
                <CardContent class="p-4">
                    <p
                        v-if="unavailabilities.length === 0"
                        class="py-10 text-center text-xs text-muted-foreground"
                    >
                        No blackout dates scheduled.
                    </p>
                    <div v-else class="flex flex-col gap-3">
                        <div
                            v-for="block in unavailabilities"
                            :key="block.id"
                            class="flex items-start justify-between gap-2 rounded-xl border border-border/80 p-3 text-xs"
                        >
                            <div class="flex flex-col gap-1">
                                <span class="font-semibold text-foreground">
                                    {{ block.reason || 'Unavailable' }}
                                </span>
                                <span class="text-muted-foreground">
                                    {{ block.starts_at_display }} &rarr;
                                    {{ block.ends_at_display }}
                                </span>
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="size-7 text-destructive hover:bg-destructive/10 hover:text-destructive"
                                @click="removeBlackout(block.id)"
                            >
                                <Trash2 class="size-3.5" />
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Add Weekly Window Dialog -->
        <Dialog v-model:open="isSlotDialogOpen">
            <DialogContent class="sm:max-w-md" @open-auto-focus.prevent>
                <DialogHeader>
                    <DialogTitle>Add Weekly Availability Window</DialogTitle>
                    <DialogDescription>
                        Specify recurring hours when you accept guidance
                        consultations.
                    </DialogDescription>
                </DialogHeader>
                <form
                    class="flex flex-col gap-4 pt-1"
                    @submit.prevent="submitSlot"
                >
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-2">
                            <Label>Day of week</Label>
                            <Select v-model="slotForm.day_of_week">
                                <SelectTrigger class="h-10 w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="1">Monday</SelectItem>
                                    <SelectItem value="2">Tuesday</SelectItem>
                                    <SelectItem value="3">Wednesday</SelectItem>
                                    <SelectItem value="4">Thursday</SelectItem>
                                    <SelectItem value="5">Friday</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div class="flex flex-col gap-2">
                            <Label>Session duration</Label>
                            <Select v-model="slotForm.slot_duration_minutes">
                                <SelectTrigger class="h-10 w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="30">30 minutes</SelectItem>
                                    <SelectItem value="45">45 minutes</SelectItem>
                                    <SelectItem value="60">60 minutes</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-2">
                            <Label for="avail-start">Start time</Label>
                            <Input
                                id="avail-start"
                                v-model="slotForm.start_time"
                                type="time"
                                required
                            />
                            <InputError :message="slotForm.errors.start_time" />
                        </div>
                        <div class="flex flex-col gap-2">
                            <Label for="avail-end">End time</Label>
                            <Input
                                id="avail-end"
                                v-model="slotForm.end_time"
                                type="time"
                                required
                            />
                            <InputError :message="slotForm.errors.end_time" />
                        </div>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isSlotDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button type="submit" :disabled="slotForm.processing">
                            <Spinner v-if="slotForm.processing" />
                            Save window
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Add Blackout Dialog -->
        <Dialog v-model:open="isBlackoutDialogOpen">
            <DialogContent class="sm:max-w-md" @open-auto-focus.prevent>
                <DialogHeader>
                    <DialogTitle>Add Unavailability Blackout</DialogTitle>
                    <DialogDescription>
                        Prevent appointment scheduling during off-campus
                        meetings or leave.
                    </DialogDescription>
                </DialogHeader>
                <form
                    class="flex flex-col gap-4 pt-1"
                    @submit.prevent="submitBlackout"
                >
                    <div class="flex flex-col gap-2">
                        <Label for="blk-reason">Reason (optional)</Label>
                        <Input
                            id="blk-reason"
                            v-model="blackoutForm.reason"
                            placeholder="e.g., SDO Cotabato Guidance Conference"
                        />
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="flex flex-col gap-2">
                            <Label for="blk-start">Starts at</Label>
                            <Input
                                id="blk-start"
                                v-model="blackoutForm.starts_at"
                                type="datetime-local"
                                required
                            />
                            <InputError
                                :message="blackoutForm.errors.starts_at"
                            />
                        </div>
                        <div class="flex flex-col gap-2">
                            <Label for="blk-end">Ends at</Label>
                            <Input
                                id="blk-end"
                                v-model="blackoutForm.ends_at"
                                type="datetime-local"
                                required
                            />
                            <InputError
                                :message="blackoutForm.errors.ends_at"
                            />
                        </div>
                    </div>

                    <DialogFooter class="gap-2 pt-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="isBlackoutDialogOpen = false"
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            :disabled="blackoutForm.processing"
                        >
                            <Spinner v-if="blackoutForm.processing" />
                            Save blackout
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
