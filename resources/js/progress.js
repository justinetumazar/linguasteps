import { passes } from './quiz-state.js';

/** Days until a card returns, by step. */
export const GAPS = [1, 3, 7, 14, 30, 60];

const SESSION_SIZE = 30;
const STORAGE_KEY = 'linguasteps.progress.v1';
const DAMAGED_KEY = 'linguasteps.progress.damaged';
const PROBE_KEY = 'linguasteps.probe';

const emptyProgress = () => ({ version: 1, opened: [], passed: {}, cards: {} });

/** The visitor's own calendar day, so a new day starts at their midnight. */
export function localDay(date = new Date()) {
    const pad = (number) => String(number).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

export function addDays(day, count) {
    const [year, month, date] = day.split('-').map(Number);

    // UTC has no clock changes, so every day here is exactly one day long.
    return new Date(Date.UTC(year, month - 1, date + count)).toISOString().slice(0, 10);
}

/**
 * Brings progress in line with the course. It only ever adds, so changing lessons never locks
 * or resets anything.
 */
export function sync(progress, course, today) {
    const opened = new Set(progress.opened);
    const cards = { ...progress.cards };
    const lastOpen = course.findLastIndex((lesson) => opened.has(lesson.key));
    let allPassed = true;

    course.forEach((lesson, index) => {
        if (allPassed || index < lastOpen) {
            opened.add(lesson.key);
        }

        if (!isPassed(progress, lesson.key)) {
            allPassed = false;

            return;
        }

        for (const item of lesson.items) {
            cards[item] ??= { step: 0, due: addDays(today, GAPS[0]) };
        }
    });

    return { ...progress, opened: [...opened], cards };
}

export function finishLesson(progress, course, lessonKey, correct, total, today) {
    if (!progress.opened.includes(lessonKey) || !passes(correct, total)) {
        return progress;
    }

    const best = Math.max(progress.passed[lessonKey] ?? 0, Math.round((correct * 100) / total));

    return sync({ ...progress, passed: { ...progress.passed, [lessonKey]: best } }, course, today);
}

export function nextLesson(progress, course) {
    return course.find((lesson) => progress.opened.includes(lesson.key) && !isPassed(progress, lesson.key)) ?? null;
}

export function dueCards(progress, course, today) {
    return allDueCards(progress, course, today).slice(0, SESSION_SIZE);
}

export function dueCount(progress, course, today) {
    return allDueCards(progress, course, today).length;
}

export function answerCard(progress, itemKey, knew, today) {
    const card = progress.cards[itemKey];

    // A card that is not due was already answered, for example by a double click.
    if (!card || card.due > today) {
        return progress;
    }

    const step = knew ? Math.min(card.step + 1, GAPS.length - 1) : 0;

    return { ...progress, cards: { ...progress.cards, [itemKey]: { step, due: addDays(today, GAPS[step]) } } };
}

/** Keeps progress in the browser, or only in memory when the browser blocks storage. */
export function openStore(storage) {
    const canSave = isWritable(storage);
    let memory = emptyProgress();

    const read = () => (canSave ? readSaved(storage) : memory);

    return {
        canSave,
        read,
        // Starts from the latest saved copy, because another tab may have changed it.
        update(change) {
            memory = change(read());

            if (canSave) {
                storage.setItem(STORAGE_KEY, JSON.stringify(memory));
            }

            return memory;
        },
    };
}

function allDueCards(progress, course, today) {
    return course
        .flatMap((lesson) => lesson.items)
        .filter((item) => progress.cards[item] && progress.cards[item].due <= today)
        .sort((a, b) => progress.cards[a].due.localeCompare(progress.cards[b].due));
}

function isPassed(progress, lessonKey) {
    return progress.passed[lessonKey] !== undefined;
}

function isWritable(storage) {
    try {
        storage.setItem(PROBE_KEY, '1');
        storage.removeItem(PROBE_KEY);

        return true;
    } catch {
        return false;
    }
}

function readSaved(storage) {
    const saved = storage.getItem(STORAGE_KEY);

    if (saved === null) {
        return emptyProgress();
    }

    const progress = parse(saved);

    if (isValid(progress)) {
        return progress;
    }

    storage.setItem(DAMAGED_KEY, saved);
    storage.removeItem(STORAGE_KEY);

    return emptyProgress();
}

function parse(text) {
    try {
        return JSON.parse(text);
    } catch {
        return null;
    }
}

function isValid(progress) {
    const isMap = (value) => typeof value === 'object' && value !== null && !Array.isArray(value);

    return (
        isMap(progress) &&
        progress.version === 1 &&
        Array.isArray(progress.opened) &&
        isMap(progress.passed) &&
        isMap(progress.cards) &&
        Object.values(progress.cards).every(
            (card) => isMap(card) && GAPS[card.step] !== undefined && /^\d{4}-\d{2}-\d{2}$/.test(card.due),
        )
    );
}
