<script setup>
import { computed, onMounted, ref } from 'vue';
import HearButton from '../components/HearButton.vue';
import LockedNotice from '../components/LockedNotice.vue';
import PageShell from '../components/PageShell.vue';
import { nextLesson } from '../progress.js';
import { koreanVoice } from '../speech.js';
import { useProgress } from '../useProgress.js';

const props = defineProps({
    lessonKey: { type: String, required: true },
    title: { type: String, required: true },
    items: { type: Array, required: true },
    quizUrl: { type: String, required: true },
    course: { type: Array, required: true },
});

const { progress, canSave } = useProgress(props.course);

const lesson = props.course.find(({ key }) => key === props.lessonKey);
const isOpen = computed(() => progress.value.opened.includes(props.lessonKey));
const index = ref(0);
const item = computed(() => props.items[index.value]);
const isLast = computed(() => index.value === props.items.length - 1);
const hasNoVoice = ref(false);

onMounted(async () => {
    hasNoVoice.value = (await koreanVoice()) === null;
});

async function startQuiz() {
    const listening = (await koreanVoice()) !== null;

    window.location.href = listening ? `${props.quizUrl}?listening=1` : props.quizUrl;
}
</script>

<template>
    <PageShell :can-save="canSave" :aside="isOpen ? `${index + 1} of ${items.length}` : ''">
        <LockedNotice v-if="!isOpen" :next="nextLesson(progress, course)" />
        <template v-else>
            <div class="flex items-center justify-between gap-4">
                <h1 class="text-xl font-semibold">{{ title }}</h1>
                <span v-if="!lesson.isChecked" class="rounded-lg bg-amber-100 px-2 py-1 text-xs text-amber-950">
                    Not yet checked
                </span>
            </div>

            <p v-if="hasNoVoice" role="status" class="muted">
                No Korean voice found. Listening questions are turned off.
            </p>

            <div aria-live="polite" class="card">
                <p lang="ko" class="korean">{{ item.text }}</p>
                <div class="card-details">
                    <p class="text-xl lg:text-3xl">{{ item.meaning }}</p>
                    <p v-if="item.pronunciation !== item.meaning" class="muted">{{ item.pronunciation }}</p>
                    <HearButton :key="item.key" :text="item.spokenText" :audio-file="item.audioFile" />
                    <p v-if="item.note" class="max-w-md">{{ item.note }}</p>
                </div>
            </div>

            <div class="flex justify-between gap-4 lg:justify-center lg:*:min-w-48">
                <a v-if="index === 0" href="/" class="button">All lessons</a>
                <button v-else type="button" class="button" @click="index--">Back</button>
                <button v-if="isLast" type="button" class="button button-main" @click="startQuiz">Take the quiz</button>
                <button v-else type="button" class="button button-main" @click="index++">Next</button>
            </div>
        </template>
    </PageShell>
</template>
