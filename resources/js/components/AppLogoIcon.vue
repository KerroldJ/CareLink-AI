<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 40 40"
        fill="none"
        :class="className"
        v-bind="$attrs"
    >
        <!-- Protective guidance shield outline -->
        <path
            d="M20 3.5L6.5 8.8V19.2C6.5 27.6 12.2 34.8 20 37.2C27.8 34.8 33.5 27.6 33.5 19.2V8.8L20 3.5Z"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linejoin="round"
        />
        <!-- Connected heart / care arc -->
        <path
            d="M20 27.2C20 27.2 12.8 22.8 12.8 17.6C12.8 15.1 14.7 13.3 17 13.3C18.5 13.3 19.5 14.1 20 15.1C20.5 14.1 21.5 13.3 23 13.3C25.3 13.3 27.2 15.1 27.2 17.6C27.2 22.8 20 27.2 20 27.2Z"
            fill="currentColor"
        />
        <!-- Guidance spark node -->
        <circle cx="20" cy="9.4" r="1.75" fill="currentColor" />
    </svg>
</template>
