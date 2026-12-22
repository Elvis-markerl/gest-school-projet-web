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
        viewBox="0 0 48 48"
        fill="none"
        :class="className"
        v-bind="$attrs"
        aria-hidden="true"
    >
        <path
            d="M7 16.5 24 9l17 7.5L24 24 7 16.5Z"
            fill="currentColor"
            fill-opacity="0.95"
        />
        <path
            d="M13 20.2v6.9c0 3.6 4.9 6.4 11 6.4s11-2.8 11-6.4v-6.9"
            stroke="currentColor"
            stroke-width="2.4"
            stroke-linecap="round"
            stroke-linejoin="round"
        />
        <path
            d="M41 16.5v9"
            stroke="currentColor"
            stroke-width="2.4"
            stroke-linecap="round"
        />
        <circle cx="41" cy="27" r="1.8" fill="currentColor" />
        <path
            d="M13.5 38.5h21"
            stroke="currentColor"
            stroke-width="2.4"
            stroke-linecap="round"
            opacity="0.55"
        />
    </svg>
</template>
