import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    answerQuestion,
    currentQuestion,
    isFinished,
    isPractice,
    passes,
    score,
    startQuiz,
} from '../../resources/js/quiz-state.js';

const questions = [
    { itemKey: 'a', answer: 'go' },
    { itemKey: 'b', answer: ['ㄱ', 'ㅗ'] },
    { itemKey: 'c', answer: 'na' },
];

const answerAll = (state, values) => values.reduce((current, value) => answerQuestion(current, value).state, state);

test('80 percent is the pass mark', () => {
    assert.equal(passes(8, 10), true);
    assert.equal(passes(7, 10), false);
    assert.equal(passes(8, 9), true);
    assert.equal(passes(7, 9), false);
    assert.equal(passes(0, 0), false);
});

test('questions are asked in order and the quiz then ends', () => {
    let state = startQuiz(questions);
    const asked = [];

    for (const { answer } of questions) {
        asked.push(currentQuestion(state).itemKey);
        assert.equal(isFinished(state), false);
        state = answerQuestion(state, answer).state;
    }

    assert.deepEqual(asked, ['a', 'b', 'c']);
    assert.equal(isFinished(state), true);
    assert.equal(currentQuestion(state), null);
    assert.deepEqual(score(state), { correct: 3, total: 3 });
});

test('a missed question returns once at the end and still counts as wrong', () => {
    let state = answerAll(startQuiz(questions), ['wrong', ['ㄱ', 'ㅗ'], 'na']);

    assert.equal(isPractice(state), true);
    assert.equal(currentQuestion(state).itemKey, 'a');

    const result = answerQuestion(state, 'go');

    assert.equal(result.correct, true);
    assert.equal(isFinished(result.state), true);
    assert.deepEqual(score(result.state), { correct: 2, total: 3 });
});

test('a question missed again in practice does not return a second time', () => {
    const state = answerAll(startQuiz(questions), ['wrong', ['ㄱ', 'ㅗ'], 'na', 'wrong']);

    assert.equal(isFinished(state), true);
});

test('tiles must be in the right order', () => {
    const state = answerQuestion(startQuiz(questions), 'go').state;

    assert.equal(answerQuestion(state, ['ㄱ', 'ㅗ']).correct, true);
    assert.equal(answerQuestion(state, ['ㅗ', 'ㄱ']).correct, false);
    assert.equal(answerQuestion(state, ['ㄱ']).correct, false);
});

test('answering never changes the state it is given', () => {
    const state = startQuiz(questions);
    const copy = structuredClone(state);

    answerQuestion(state, 'wrong');

    assert.deepEqual(state, copy);
});
