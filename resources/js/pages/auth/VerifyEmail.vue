<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Verify your email',
        description:
            'Please verify your school email address by clicking the link we just sent you',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <div>
        <Head title="Email verification" />

        <div
            v-if="status === 'verification-link-sent'"
            role="status"
            class="mb-5 rounded-lg border border-primary/25 bg-primary/10 px-3.5 py-2.5 text-sm font-medium text-primary"
        >
            A new verification link has been sent to the email address you
            provided during registration.
        </div>

        <Form
            v-bind="send.form()"
            class="flex flex-col gap-4 text-center"
            v-slot="{ processing }"
        >
            <Button
                type="submit"
                :disabled="processing"
                class="h-10 w-full font-semibold shadow-xs"
            >
                <Spinner v-if="processing" />
                Resend verification email
            </Button>

            <TextLink :href="logout()" as="button" class="mx-auto text-sm">
                Sign out
            </TextLink>
        </Form>
    </div>
</template>
