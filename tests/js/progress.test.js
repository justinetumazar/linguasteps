import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    addDays,
    answerCard,
    dueCards,
    dueCount,
    finishLesson,
    localDay,
    nextLesson,
    openStore,
    sync,
} from '../../resources/js/progress.js';

// A zone ahead of UTC, so a day taken from UTC by mistake would be wrong.
process.env.TZ = 'Asia/Singapore';

const TODAY = '2026-12-22';
const TOMORROW = '2026-12-23';

const course = [
    { key: 'one', items: ['one-a', 'one-b'] },
    { key: 'two', items: ['two-a', 'two-b'] },
    { key: 'three', items: ['three-a'] },
];

const empty = () => openStore(fakeStorage()).read();
const newVisitor = () => sync(empty(), course, TODAY);
const pass = (progress, key, day = TODAY) => finishLesson(progress, course, key, 10, 10, day);

function fakeStorage(saved = {}) {
    const values = new Map(Object.entries(saved));

    return {
        values,
        getItem: (key) => values.get(key) ?? null,
        setItem: (key, value) => values.set(key, String(value)),
        removeItem: (key) => values.delete(key),
    };
}

test('a new visitor has only the first lesson open', () => {
    const progress = newVisitor();

    assert.deepEqual(progress.opened, ['one']);
    assert.equal(nextLesson(progress, course).key, 'one');
    assert.equal(dueCount(progress, course, TODAY), 0);
});

test('80 percent passes the lesson, opens the next one and adds cards due tomorrow', () => {
    const progress = finishLesson(newVisitor(), course, 'one', 8, 10, TODAY);

    assert.equal(progress.passed.one, 80);
    assert.equal(nextLesson(progress, course).key, 'two');
    assert.deepEqual(progress.cards, {
        'one-a': { step: 0, due: TOMORROW },
        'one-b': { step: 0, due: TOMORROW },
    });
});

test('70 percent does not pass', () => {
    const before = newVisitor();

    assert.deepEqual(finishLesson(before, course, 'one', 7, 10, TODAY), before);
});

test('finishing a locked lesson changes nothing', () => {
    const before = newVisitor();

    assert.deepEqual(pass(before, 'three'), before);
});

test('retaking a passed lesson keeps its cards, open lessons and best score', () => {
    const passed = pass(newVisitor(), 'one');
    const reviewed = answerCard(passed, 'one-a', true, TOMORROW);

    assert.deepEqual(finishLesson(reviewed, course, 'one', 8, 10, TOMORROW), reviewed);
    assert.deepEqual(finishLesson(reviewed, course, 'one', 2, 10, TOMORROW), reviewed);
});

test('there is no next lesson when all are passed', () => {
    const progress = ['one', 'two', 'three'].reduce((current, key) => pass(current, key), newVisitor());

    assert.equal(nextLesson(progress, course), null);
});

test('a new item in a passed lesson gets a card due tomorrow', () => {
    const passed = pass(newVisitor(), 'one');
    const changed = [{ key: 'one', items: ['one-a', 'one-b', 'one-new'] }, ...course.slice(1)];

    const progress = sync(passed, changed, '2026-12-30');

    assert.deepEqual(progress.cards['one-new'], { step: 0, due: '2026-12-31' });
    assert.deepEqual(progress.cards['one-a'], passed.cards['one-a']);
});

test('lessons added before an open lesson all open, and the first becomes the next one', () => {
    const passed = pass(newVisitor(), 'one');
    const added = [
        { key: 'added-1', items: ['added-1-a'] },
        { key: 'added-2', items: ['added-2-a'] },
    ];
    const changed = [course[0], ...added, ...course.slice(1)];

    const progress = sync(passed, changed, TODAY);

    assert.equal(nextLesson(progress, changed).key, 'added-1');
    assert.deepEqual([...progress.opened].sort(), ['added-1', 'added-2', 'one', 'two']);
});

test('a known card waits longer each time, up to 60 days', () => {
    let progress = pass(newVisitor(), 'one');
    const gaps = [];

    for (let round = 0; round < 6; round++) {
        const { due } = progress.cards['one-a'];
        progress = answerCard(progress, 'one-a', true, due);
        gaps.push([3, 7, 14, 30, 60].find((gap) => addDays(due, gap) === progress.cards['one-a'].due));
    }

    assert.deepEqual(gaps, [3, 7, 14, 30, 60, 60]);
});

test('a missed card returns tomorrow and starts again', () => {
    const known = answerCard(pass(newVisitor(), 'one'), 'one-a', true, TOMORROW);
    const { due } = known.cards['one-a'];

    const missed = answerCard(known, 'one-a', false, due);

    assert.deepEqual(missed.cards['one-a'], { step: 0, due: addDays(due, 1) });
});

test('answering a card twice changes it only once', () => {
    const once = answerCard(pass(newVisitor(), 'one'), 'one-a', true, TOMORROW);

    assert.deepEqual(answerCard(once, 'one-a', true, TOMORROW), once);
    assert.deepEqual(answerCard(once, 'one-a', false, TOMORROW), once);
});

test('a session has at most 30 cards, oldest first, and the rest are still counted', () => {
    const items = Array.from({ length: 31 }, (_, number) => `item-${number}`);
    const cards = Object.fromEntries(items.map((key) => [key, { step: 0, due: TODAY }]));
    cards['item-30'].due = '2026-12-01';
    const progress = { ...empty(), cards };
    const bigCourse = [{ key: 'big', items }];

    const session = dueCards(progress, bigCourse, TODAY);

    assert.equal(session.length, 30);
    assert.equal(session[0], 'item-30');
    assert.equal(dueCount(progress, bigCourse, TODAY), 31);
});

test('cards for removed items are skipped', () => {
    const progress = pass(newVisitor(), 'one');
    const changed = [{ key: 'one', items: ['one-a'] }, ...course.slice(1)];

    assert.deepEqual(dueCards(progress, changed, TOMORROW), ['one-a']);
    assert.equal(dueCount(progress, changed, TOMORROW), 1);
});

test('the day changes at local midnight', () => {
    assert.equal(localDay(new Date(2026, 11, 22, 23, 59)), '2026-12-22');
    assert.equal(localDay(new Date(2026, 11, 23, 0, 0)), '2026-12-23');
});

test('days are added across months, years and leap days', () => {
    assert.equal(addDays('2026-12-31', 1), '2027-01-01');
    assert.equal(addDays('2028-02-28', 1), '2028-02-29');
    assert.equal(addDays('2026-12-22', 60), '2027-02-20');
});

test('rules never change the progress they are given', () => {
    const before = pass(newVisitor(), 'one');
    const copy = structuredClone(before);

    sync(before, course, TOMORROW);
    pass(before, 'two');
    answerCard(before, 'one-a', true, TOMORROW);

    assert.deepEqual(before, copy);
});

test('saved progress is there on the next visit', () => {
    const storage = fakeStorage();
    openStore(storage).update(() => pass(newVisitor(), 'one'));

    const store = openStore(storage);

    assert.equal(store.canSave, true);
    assert.equal(store.read().passed.one, 100);
});

test('two open tabs keep each other’s progress', () => {
    const storage = fakeStorage();
    openStore(storage).update(() => pass(newVisitor(), 'one'));
    const [first, second] = [openStore(storage), openStore(storage)];
    first.read();
    second.read();

    first.update((progress) => answerCard(progress, 'one-a', true, TOMORROW));
    second.update((progress) => answerCard(progress, 'one-b', true, TOMORROW));

    const { cards } = openStore(storage).read();
    assert.equal(cards['one-a'].step, 1);
    assert.equal(cards['one-b'].step, 1);
});

for (const [name, saved] of Object.entries({
    'broken text': '{"version":1,',
    'another shape': '{"version":1,"opened":"one"}',
    'a broken card': '{"version":1,"opened":[],"passed":{},"cards":{"one-a":{"step":99}}}',
    'an unknown version': '{"version":2,"opened":[],"passed":{},"cards":{}}',
})) {
    test(`damaged progress starts fresh and keeps a copy: ${name}`, () => {
        const storage = fakeStorage({ 'linguasteps.progress.v1': saved });

        const store = openStore(storage);

        assert.deepEqual(store.read(), { version: 1, opened: [], passed: {}, cards: {} });
        assert.equal(storage.values.get('linguasteps.progress.damaged'), saved);
    });
}

const blocked = () => {
    throw new Error('Storage is blocked');
};

for (const [name, storage] of Object.entries({
    'no storage': null,
    'storage that fails': { getItem: blocked, setItem: blocked, removeItem: blocked },
    'storage that cannot be written': { ...fakeStorage(), setItem: blocked },
})) {
    test(`the app still works for this visit with ${name}`, () => {
        const store = openStore(storage);

        store.update(() => pass(newVisitor(), 'one'));

        assert.equal(store.canSave, false);
        assert.equal(store.read().passed.one, 100);
    });
}
