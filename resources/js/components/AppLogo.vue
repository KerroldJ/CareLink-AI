<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name || 'CareLink-AI';
</script>

<template>
    <div
        class="flex aspect-square size-8 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-600 to-sky-500 text-white shadow-xs"
    >
        <AppLogoIcon class="size-5" />
    </div>
    <div class="ml-1.5 grid flex-1 text-left text-sm leading-tight">
        <span class="truncate font-semibold tracking-tight">{{ name }}</span>
        <span class="truncate text-[11px] text-muted-foreground"
            >Guidance Portal</span
        >
    </div>
</template>
