<script setup>
import { computed, nextTick, onMounted, ref, shallowRef, useTemplateRef } from 'vue';
import HearButton from '../components/HearButton.vue';
import LockedNotice from '../components/LockedNotice.vue';
import PageShell from '../components/PageShell.vue';
import ProgressBar from '../components/ProgressBar.vue';
import { finishLesson, localDay, nextLesson } from '../progress.js';
import { answerQuestion, currentQuestion, isFinished, isPractice, passes, score, startQuiz } from '../quiz-state.js';
import { koreanVoice, play } from '../speech.js';
import { useProgress } from '../useProgress.js';

const props = defineProps({
    lessonKey: { type: String, required: true },
    title: { type: String, required: true },
    questions: { type: Array, required: true },
    course: { type: Array, required: true },
});

const instructions = {
    meaning: 'What does this mean, or how does it sound?',
    text: 'Choose the Korean for this',
    listen: 'Listen, then choose what you heard',
    build: 'Tap the tiles in order to write this',
};

const { progress, change, canSave } = useProgress(props.course);

const lesson = props.course.find(({ key }) => key === props.lessonKey);
const isOpen = computed(() => progress.value.opened.includes(props.lessonKey));
const next = computed(() => nextLesson(progress.value, props.course));

const quiz = shallowRef(startQuiz(props.questions));
const question = computed(() => currentQuestion(quiz.value));
const result = computed(() => score(quiz.value));
const hasPassed = computed(() => passes(result.value.correct, result.value.total));

// Set after an answer. The question stays on screen until the learner moves on.
const answered = shallowRef(null);
const chosen = ref(null);
const tiles = ref([]);

const prompt = useTemplateRef('prompt');
const nextButton = useTemplateRef('nextButton');

onMounted(async () => {
    // A link made in another browser can ask for listening questions that cannot be heard here.
    if (props.questions.some(({ type }) => type === 'listen') && (await koreanVoice()) === null) {
        window.location.replace(window.location.pathname);
    }
});

async function submit(value) {
    if (answered.value) {
        return;
    }

    chosen.value = value;
    answered.value = answerQuestion(quiz.value, value);
    await nextTick();
    nextButton.value?.focus();
}

async function moveOn() {
    if (!answered.value) {
        return;
    }

    quiz.value = answered.value.state;
    answered.value = null;
    chosen.value = null;
    tiles.value = [];

    if (isFinished(quiz.value)) {
        const { correct, total } = result.value;
        change((current) => finishLesson(current, props.course, props.lessonKey, correct, total, localDay()));
    }

    await nextTick();
    prompt.value?.focus();

    if (question.value?.type === 'listen') {
        play(question.value.spokenText, question.value.audioFile);
    }
}

function choiceColours(choice) {
    if (!answered.value) {
        return '';
    }

    if (choice === question.value.answer) {
        return 'border-green-700 bg-green-100 text-green-950 hover:bg-green-100';
    }

    return choice === chosen.value ? 'border-red-700 bg-red-100 text-red-950 hover:bg-red-100' : '';
}

function tryAgain() {
    window.location.reload();
}
</script>

<template>
    <PageShell :can-save="canSave" :aside="title">
        <LockedNotice v-if="!isOpen" :next="next" />

        <template v-else-if="question">
            <div class="flex flex-col gap-2">
                <p class="muted">
                    <template v-if="isPractice(quiz)">Practice: questions you missed</template>
                    <template v-else>Question {{ quiz.answered + 1 }} of {{ questions.length }}</template>
                </p>
                <ProgressBar label="Questions answered" :value="quiz.answered" :max="questions.length" />
            </div>

            <div ref="prompt" tabindex="-1" class="flex flex-1 flex-col items-center justify-center gap-4 text-center outline-none">
                <h1>{{ instructions[question.type] }}</h1>
                <HearButton
                    v-if="question.type === 'listen'"
                    :text="question.spokenText"
                    :audio-file="question.audioFile"
                    hide-text
                />
                <p v-else-if="question.type === 'meaning'" lang="ko" class="korean">
                    {{ question.prompt }}
                </p>
                <p v-else class="text-3xl font-semibold lg:text-5xl">{{ question.prompt }}</p>
            </div>

            <div v-if="question.type === 'build'" class="flex flex-col gap-4">
                <div class="flex min-h-14 flex-wrap justify-center gap-2 border-b border-neutral-400 pb-2">
                    <button
                        v-for="(place, position) in tiles"
                        :key="place"
                        type="button"
                        lang="ko"
                        class="button text-xl"
                        :aria-label="`Remove ${question.choices[place]}`"
                        :disabled="answered !== null"
                        @click="tiles.splice(position, 1)"
                    >
                        {{ question.choices[place] }}
                    </button>
                </div>
                <div class="flex flex-wrap justify-center gap-2">
                    <button
                        v-for="(tile, place) in question.choices"
                        :key="place"
                        type="button"
                        lang="ko"
                        class="button text-xl disabled:opacity-30"
                        :disabled="answered !== null || tiles.includes(place)"
                        @click="tiles.push(place)"
                    >
                        {{ tile }}
                    </button>
                </div>
                <button
                    v-if="!answered && tiles.length"
                    type="button"
                    class="button button-main self-center"
                    @click="submit(tiles.map((place) => question.choices[place]))"
                >
                    Check
                </button>
            </div>

            <div v-else class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <button
                    v-for="choice in question.choices"
                    :key="choice"
                    type="button"
                    :lang="question.type === 'meaning' ? null : 'ko'"
                    class="button min-h-16 text-lg lg:min-h-24 lg:text-2xl"
                    :class="choiceColours(choice)"
                    :disabled="answered !== null"
                    @click="submit(choice)"
                >
                    {{ choice }}
                </button>
            </div>

            <div class="flex min-h-12 items-center justify-between gap-4">
                <p role="status">
                    <template v-if="answered?.correct">Correct</template>
                    <template v-else-if="answered">
                        Not quite. The answer is
                        <span :lang="question.type === 'meaning' ? null : 'ko'">
                            {{ question.type === 'build' ? question.spokenText : question.answer }}</span
                        >.
                    </template>
                </p>
                <button v-if="answered" ref="nextButton" type="button" class="button button-main" @click="moveOn">
                    Next
                </button>
            </div>
        </template>

        <div v-else ref="prompt" tabindex="-1" class="flex flex-1 flex-col justify-center gap-4 outline-none">
            <h1 class="text-2xl font-semibold">{{ hasPassed ? 'You passed' : 'Not passed yet' }}</h1>
            <p>You got {{ result.correct }} of {{ result.total }} right the first time.</p>
            <p v-if="!hasPassed">You need 80% to pass.</p>
            <p v-if="hasPassed && !next">You have passed every lesson.</p>
            <div class="flex flex-wrap gap-3">
                <a v-if="hasPassed && next" :href="next.url" class="button button-main">Next: {{ next.title }}</a>
                <button v-if="!hasPassed" type="button" class="button button-main" @click="tryAgain">Try again</button>
                <a v-if="!hasPassed" :href="lesson.url" class="button">Back to the lesson</a>
                <a href="/" class="button">All lessons</a>
            </div>
        </div>
    </PageShell>
</template>
