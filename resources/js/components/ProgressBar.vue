<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: Number, required: true },
    max: { type: Number, required: true },
});
</script>

<template>
    <div
        role="progressbar"
        :aria-label="label"
        :aria-valuenow="value"
        :aria-valuemax="max"
        aria-valuemin="0"
        class="h-2 overflow-hidden rounded-full bg-neutral-200 dark:bg-neutral-700"
    >
        <div class="h-full bg-blue-600" :style="{ width: `${max ? (value / max) * 100 : 0}%` }"></div>
    </div>
</template>
