<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'Create your account',
        description:
            'Join CareLink-AI to access school guidance and student support tools',
    },
});
</script>

<template>
    <div>
        <Head title="Create account" />

        <Form
            v-bind="store.form()"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <div class="grid gap-4">
                <div class="grid gap-2">
                    <Label for="name">Full name</Label>
                    <Input
                        id="name"
                        type="text"
                        required
                        v-focus
                        autocomplete="name"
                        name="name"
                        placeholder="e.g., Maria Santos"
                        :aria-invalid="Boolean(errors.name)"
                        class="h-10"
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">School email</Label>
                    <Input
                        id="email"
                        type="email"
                        required
                        autocomplete="email"
                        name="email"
                        placeholder="name@school.edu"
                        :aria-invalid="Boolean(errors.email)"
                        class="h-10"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Password</Label>
                    <PasswordInput
                        id="password"
                        required
                        autocomplete="new-password"
                        name="password"
                        placeholder="Create a password"
                        :passwordrules="passwordRules"
                        :aria-invalid="Boolean(errors.password)"
                        class="h-10"
                    />
                    <p
                        v-if="!errors.password"
                        class="text-xs text-muted-foreground"
                    >
                        Use at least 8 characters to keep your account secure.
                    </p>
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">Confirm password</Label>
                    <PasswordInput
                        id="password_confirmation"
                        required
                        autocomplete="new-password"
                        name="password_confirmation"
                        placeholder="Re-enter your password"
                        :passwordrules="passwordRules"
                        :aria-invalid="Boolean(errors.password_confirmation)"
                        class="h-10"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>

                <Button
                    type="submit"
                    class="mt-1 h-10 w-full font-semibold shadow-xs"
                    :disabled="processing"
                    data-test="register-user-button"
                >
                    <Spinner v-if="processing" />
                    Create account
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Already have an account?
                <TextLink :href="login()">Sign in</TextLink>
            </div>
        </Form>
    </div>
</template>
