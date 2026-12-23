import { onMounted, onUnmounted, shallowRef } from 'vue';
import { localDay, openStore, sync } from './progress.js';

/** Gives a page the visitor's progress and keeps it current. */
export function useProgress(course) {
    const store = openStore(browserStorage());
    const progress = shallowRef();

    function change(rule) {
        progress.value = store.update(rule);
    }

    function refresh() {
        change((current) => sync(current, course, localDay()));
    }

    // The Back button can restore an old copy of the page, from before a lesson was passed.
    function refreshIfRestored(event) {
        if (event.persisted) {
            refresh();
        }
    }

    refresh();
    onMounted(() => window.addEventListener('pageshow', refreshIfRestored));
    onUnmounted(() => window.removeEventListener('pageshow', refreshIfRestored));

    return { progress, change, canSave: store.canSave };
}

function browserStorage() {
    try {
        return window.localStorage;
    } catch {
        return null;
    }
}
