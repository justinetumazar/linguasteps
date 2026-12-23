<script setup>
import { onMounted, ref } from 'vue';
import { koreanVoice, play } from '../speech.js';

const props = defineProps({
    text: { type: String, required: true },
    audioFile: { type: String, default: null },
    // Listening questions must not show what is being said.
    hideText: { type: Boolean, default: false },
});

const canPlay = ref(props.audioFile !== null);

onMounted(async () => {
    canPlay.value ||= (await koreanVoice()) !== null;
});
</script>

<template>
    <button v-if="canPlay" type="button" class="button" @click="play(text, audioFile)">
        <template v-if="hideText">Play sound</template>
        <template v-else>
            Hear&nbsp;<span lang="ko">{{ text }}</span>
        </template>
    </button>
</template>
