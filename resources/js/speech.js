const VOICE_WAIT_MS = 3000;

let voiceSearch;
// Kept here because some browsers stop speaking when the utterance is garbage collected.
let utterance;

/** Finds a Korean voice, or null. The browser is searched only once per page. */
export function koreanVoice() {
    return (voiceSearch ??= findVoice());
}

export async function play(text, audioFile = null) {
    if (audioFile) {
        await new Audio(`/audio/${audioFile}`).play();

        return;
    }

    const voice = await koreanVoice();

    if (!voice) {
        return;
    }

    utterance = new SpeechSynthesisUtterance(text);
    utterance.voice = voice;
    utterance.lang = voice.lang;
    utterance.rate = 0.8;

    speechSynthesis.cancel();
    speechSynthesis.speak(utterance);
}

function findVoice() {
    if (!('speechSynthesis' in window)) {
        return Promise.resolve(null);
    }

    const find = () => speechSynthesis.getVoices().find((voice) => /^ko\b/i.test(voice.lang.replace('_', '-')));

    // Browsers often load voices after the page, so an empty list at first means nothing yet.
    return new Promise((resolve) => {
        const finish = (voice) => {
            clearTimeout(timer);
            speechSynthesis.removeEventListener('voiceschanged', check);
            resolve(voice ?? null);
        };
        const check = () => {
            const voice = find();

            if (voice) {
                finish(voice);
            }
        };
        const timer = setTimeout(() => finish(find()), VOICE_WAIT_MS);

        speechSynthesis.addEventListener('voiceschanged', check);
        check();
    });
}
