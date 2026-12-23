<script setup>
defineProps({
    canSave: { type: Boolean, required: true },
    aside: { type: String, default: '' },
});
</script>

<template>
    <div class="mx-auto flex min-h-screen max-w-xl flex-col gap-6 p-4 sm:py-8">
        <header class="flex items-center justify-between">
            <a href="/" class="text-lg font-semibold">LinguaSteps</a>
            <span class="muted">{{ aside }}</span>
        </header>

        <p v-if="!canSave" role="status" class="rounded-lg bg-amber-100 p-3 text-sm text-amber-950">
            Your browser is blocking storage, so progress will not be saved.
        </p>

        <main class="flex flex-1 flex-col gap-6">
            <slot />
        </main>
    </div>
</template>
