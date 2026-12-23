<script setup>
defineProps({
    next: { type: Object, default: null },
});
</script>

<template>
    <h1 class="text-xl font-semibold">This lesson is locked</h1>
    <p>Pass the lessons before it first.</p>
    <a v-if="next" :href="next.url" class="button button-main self-start">Go to {{ next.title }}</a>
</template>
