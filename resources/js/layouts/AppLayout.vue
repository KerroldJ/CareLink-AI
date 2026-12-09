<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLearnerLayout from '@/layouts/app/AppLearnerLayout.vue';
import AppSidebarLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();

const page = usePage();

const useFloatingDockLayout = computed<boolean>(() => {
    const roles = page.props.auth?.user?.roles ?? [];

    return (
        (roles.includes('student') ||
            roles.includes('adviser') ||
            roles.includes('registrar')) &&
        !roles.some((role) =>
            ['admin', 'principal', 'counselor'].includes(role),
        )
    );
});
</script>

<template>
    <component
        :is="useFloatingDockLayout ? AppLearnerLayout : AppSidebarLayout"
        :breadcrumbs="breadcrumbs"
    >
        <slot />
    </component>
</template>
