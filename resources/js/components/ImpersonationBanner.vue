<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { LogOut, UserCheck } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { destroy as leaveImpersonation } from '@/routes/impersonation';

const props = withDefaults(
    defineProps<{
        variant?: 'bar' | 'floating';
    }>(),
    {
        variant: 'bar',
    },
);

const page = usePage();
const leaving = ref(false);

const impersonation = computed(() => page.props.impersonation);
const user = computed(() => page.props.auth?.user);

const containerClass = computed(() =>
    props.variant === 'floating'
        ? 'pointer-events-auto mt-2 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-500/35 bg-amber-50/95 px-4 py-2 text-xs text-amber-950 shadow-sm backdrop-blur-md dark:bg-amber-950/90 dark:text-amber-100'
        : 'sticky top-0 z-30 flex flex-wrap items-center justify-between gap-2 border-b border-amber-500/30 bg-amber-50/95 px-4 py-2 text-xs text-amber-950 backdrop-blur-md dark:bg-amber-950/90 dark:text-amber-100',
);

function handleLeaveImpersonation(): void {
    leaving.value = true;

    router.delete(leaveImpersonation().url, {
        onFinish: () => {
            leaving.value = false;
        },
    });
}
</script>

<template>
    <div
        v-if="impersonation?.isImpersonating"
        role="status"
        :class="containerClass"
        data-test="impersonation-banner"
    >
        <div class="flex min-w-0 items-center gap-2">
            <UserCheck
                class="size-4 shrink-0 text-amber-700 dark:text-amber-300"
            />
            <span class="truncate">
                Impersonating
                <strong class="font-semibold">{{ user?.name }}</strong>
                <span
                    v-if="user?.email"
                    class="hidden text-amber-900/80 sm:inline dark:text-amber-200/80"
                >
                    ({{ user.email }})
                </span>
                <span
                    v-if="impersonation.impersonator"
                    class="hidden text-amber-900/75 md:inline dark:text-amber-200/75"
                >
                    &mdash; Signed in as
                    {{ impersonation.impersonator.name }}
                </span>
            </span>
        </div>

        <Button
            type="button"
            size="sm"
            variant="outline"
            class="h-7 shrink-0 gap-1.5 border-amber-600/35 bg-background/85 px-2.5 text-xs font-medium text-amber-950 hover:bg-amber-500/20 dark:border-amber-400/35 dark:text-amber-100"
            :disabled="leaving"
            data-test="leave-impersonation-button"
            @click="handleLeaveImpersonation"
        >
            <LogOut class="size-3.5" />
            {{ leaving ? 'Leaving...' : 'Leave Impersonation' }}
        </Button>
    </div>
</template>
