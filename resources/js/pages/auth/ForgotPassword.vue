<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Forgot password',
        description:
            'Enter your school email address and we will send you a password reset link',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <div>
        <Head title="Forgot password" />

        <div
            v-if="status"
            role="status"
            class="mb-5 rounded-lg border border-primary/25 bg-primary/10 px-3.5 py-2.5 text-sm font-medium text-primary"
        >
            {{ status }}
        </div>

        <div class="flex flex-col gap-5">
            <Form
                v-bind="email.form()"
                v-slot="{ errors, processing }"
                class="grid gap-4"
            >
                <div class="grid gap-2">
                    <Label for="email">School email</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        autocomplete="email"
                        v-focus
                        placeholder="name@school.edu"
                        :aria-invalid="Boolean(errors.email)"
                        class="h-10"
                    />
                    <InputError :message="errors.email" />
                </div>

                <Button
                    type="submit"
                    class="mt-1 h-10 w-full font-semibold shadow-xs"
                    :disabled="processing"
                    data-test="email-password-reset-link-button"
                >
                    <Spinner v-if="processing" />
                    Send reset link
                </Button>
            </Form>

            <div class="text-center text-sm text-muted-foreground">
                Remembered your password?
                <TextLink :href="login()">Sign in</TextLink>
            </div>
        </div>
    </div>
</template>
