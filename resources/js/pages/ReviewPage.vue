<script setup>
import { computed, ref } from 'vue';
import HearButton from '../components/HearButton.vue';
import PageShell from '../components/PageShell.vue';
import ProgressBar from '../components/ProgressBar.vue';
import { answerCard, dueCards, dueCount, localDay } from '../progress.js';
import { useProgress } from '../useProgress.js';

const props = defineProps({
    items: { type: Array, required: true },
    course: { type: Array, required: true },
});

const { progress, change, canSave } = useProgress(props.course);

const itemsByKey = new Map(props.items.map((item) => [item.key, item]));
const session = dueCards(progress.value, props.course, localDay());

const position = ref(0);
// Missed cards come back once at the end, for practice only.
const missed = ref([]);
const isShown = ref(false);

const isPractice = computed(() => position.value >= session.length);
const card = computed(() => itemsByKey.get([...session, ...missed.value][position.value]));
const stillDue = computed(() => dueCount(progress.value, props.course, localDay()));

function answer(knew) {
    if (!isShown.value) {
        return;
    }

    const { key } = card.value;

    if (!isPractice.value) {
        change((current) => answerCard(current, key, knew, localDay()));

        if (!knew) {
            missed.value.push(key);
        }
    }

    isShown.value = false;
    position.value++;
}

function continueReview() {
    window.location.reload();
}
</script>

<template>
    <PageShell :can-save="canSave" aside="Daily review">
        <template v-if="card">
            <h1 class="sr-only">Daily review</h1>
            <div class="flex flex-col gap-2">
                <p class="muted">
                    <template v-if="isPractice">Practice: cards you missed</template>
                    <template v-else>Card {{ position + 1 }} of {{ session.length }}</template>
                </p>
                <ProgressBar label="Cards reviewed" :value="Math.min(position, session.length)" :max="session.length" />
            </div>

            <div aria-live="polite" :class="isShown ? 'card' : 'card-front'">
                <p lang="ko" class="korean">{{ card.text }}</p>
                <div v-if="isShown" class="card-details">
                    <p class="text-xl lg:text-3xl">{{ card.meaning }}</p>
                    <p v-if="card.pronunciation !== card.meaning" class="muted">{{ card.pronunciation }}</p>
                    <HearButton :key="card.key" :text="card.spokenText" :audio-file="card.audioFile" />
                    <p v-if="card.note" class="max-w-md">{{ card.note }}</p>
                </div>
            </div>

            <div v-if="isShown" class="grid grid-cols-2 gap-3 lg:mx-auto lg:w-full lg:max-w-2xl">
                <button type="button" class="button" @click="answer(false)">Didn't know</button>
                <button type="button" class="button" @click="answer(true)">Knew it</button>
            </div>
            <button v-else type="button" class="button button-main lg:min-w-64 lg:self-center" @click="isShown = true">Show answer</button>
        </template>

        <div v-else role="status" class="flex flex-1 flex-col justify-center gap-4">
            <h1 class="text-2xl font-semibold">{{ session.length ? 'Review finished' : 'No cards to review today' }}</h1>
            <p v-if="stillDue">{{ stillDue }} more {{ stillDue === 1 ? 'card is' : 'cards are' }} due.</p>
            <div class="flex flex-wrap gap-3">
                <button v-if="stillDue" type="button" class="button button-main" @click="continueReview">Keep going</button>
                <a href="/" class="button">All lessons</a>
            </div>
        </div>
    </PageShell>
</template>
