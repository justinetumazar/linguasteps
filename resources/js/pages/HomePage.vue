<script setup>
import { computed } from 'vue';
import PageShell from '../components/PageShell.vue';
import ProgressBar from '../components/ProgressBar.vue';
import { dueCount, localDay, nextLesson } from '../progress.js';
import { useProgress } from '../useProgress.js';

const props = defineProps({
    language: { type: String, required: true },
    course: { type: Array, required: true },
    reviewUrl: { type: String, required: true },
});

const { progress, canSave } = useProgress(props.course);

const due = computed(() => dueCount(progress.value, props.course, localDay()));
const next = computed(() => nextLesson(progress.value, props.course));

const levels = computed(() => {
    const lessons = props.course.map((lesson, index) => ({
        ...lesson,
        number: index + 1,
        best: progress.value.passed[lesson.key],
        isOpen: progress.value.opened.includes(lesson.key),
    }));

    return [...new Set(lessons.map(({ level }) => level))].map((title) => {
        const group = lessons.filter(({ level }) => level === title);

        return { title, lessons: group, passed: group.filter(({ best }) => best !== undefined).length };
    });
});
</script>

<template>
    <PageShell :can-save="canSave" :aside="language">
        <h1 class="sr-only">Your {{ language }} lessons</h1>

        <div class="grid gap-8 lg:grid-cols-[20rem_1fr] lg:items-start lg:gap-12">
            <section aria-label="Today" class="flex flex-col gap-3">
                <div class="flex items-center justify-between gap-4">
                    <span v-if="due">{{ due }} {{ due === 1 ? 'card' : 'cards' }} to review</span>
                    <span v-else class="muted">No cards to review today</span>
                    <a v-if="due" :href="reviewUrl" class="button">Review</a>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <template v-if="next">
                        <span>Next: {{ next.title }}</span>
                        <a :href="next.url" class="button button-main">Start lesson</a>
                    </template>
                    <span v-else>You have passed every lesson.</span>
                </div>
            </section>

            <div class="flex min-w-0 flex-col gap-8">
                <section v-for="level in levels" :key="level.title" class="flex flex-col gap-3">
                    <div class="flex items-baseline justify-between">
                        <h2 class="font-semibold">{{ level.title }}</h2>
                        <span class="muted">{{ level.passed }} of {{ level.lessons.length }} lessons</span>
                    </div>
                    <ProgressBar :label="`${level.title} lessons passed`" :value="level.passed" :max="level.lessons.length" />
                    <ol class="grid gap-x-8 sm:grid-cols-2 xl:grid-cols-3">
                        <li v-for="lesson in level.lessons" :key="lesson.key" class="border-b border-neutral-200 dark:border-neutral-800">
                            <a
                                v-if="lesson.isOpen"
                                :href="lesson.url"
                                class="flex min-h-11 items-center justify-between gap-4 py-2 hover:underline"
                            >
                                <span>{{ lesson.number }}. {{ lesson.title }}</span>
                                <span v-if="lesson.best !== undefined" class="text-sm text-green-800 dark:text-green-300">
                                    Passed, {{ lesson.best }}%
                                </span>
                                <span v-else class="text-sm text-blue-700 dark:text-blue-300">Open</span>
                            </a>
                            <div v-else class="muted flex min-h-11 items-center justify-between gap-4 py-2">
                                <span class="text-base">{{ lesson.number }}. {{ lesson.title }}</span>
                                <span>Locked</span>
                            </div>
                        </li>
                    </ol>
                </section>
            </div>
        </div>

        <p v-if="canSave" class="muted mt-auto">Your progress is saved in this browser only.</p>
    </PageShell>
</template>
