<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Welcome back',
        description: 'Sign in to access your CareLink-AI guidance portal',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister?: boolean;
}>();
</script>

<template>
    <div>
        <Head title="Sign in" />

        <div
            v-if="status"
            role="status"
            class="mb-5 rounded-lg border border-primary/25 bg-primary/10 px-3.5 py-2.5 text-sm font-medium text-primary"
        >
            {{ status }}
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <div class="grid gap-4">
                <div class="grid gap-2">
                    <Label for="email">School email</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        v-focus
                        autocomplete="email"
                        placeholder="name@school.edu"
                        :aria-invalid="Boolean(errors.email)"
                        class="h-10"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <Label for="password">Password</Label>
                        <TextLink
                            v-if="canResetPassword"
                            :href="request()"
                            class="text-xs"
                        >
                            Forgot password?
                        </TextLink>
                    </div>
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        placeholder="Enter your password"
                        :aria-invalid="Boolean(errors.password)"
                        class="h-10"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center justify-between pt-0.5">
                    <Label
                        for="remember"
                        class="flex cursor-pointer items-center gap-2.5 text-sm font-normal text-muted-foreground select-none"
                    >
                        <Checkbox id="remember" name="remember" />
                        <span>Keep me signed in</span>
                    </Label>
                </div>

                <Button
                    type="submit"
                    class="mt-1 h-10 w-full font-semibold shadow-xs"
                    :disabled="processing"
                    data-test="login-button"
                >
                    <Spinner v-if="processing" />
                    Sign in
                </Button>
            </div>

            <div
                v-if="canRegister"
                class="flex flex-col gap-1.5 text-center text-sm text-muted-foreground"
            >
                <div>
                    Are you a student?
                    <TextLink href="/register"
                        >Create a learner account</TextLink
                    >
                </div>
                <p class="text-xs text-muted-foreground/85">
                    Faculty &amp; staff accounts are provisioned by your school
                    administrator.
                </p>
            </div>
            <p v-else class="text-center text-xs text-muted-foreground">
                Accounts are provisioned by your school. Contact your School
                Registrar or Class Adviser for access.
            </p>
        </Form>
    </div>
</template>
