const PASS_PERCENT = 80;

export function passes(correct, total) {
    return total > 0 && correct * 100 >= total * PASS_PERCENT;
}

export function startQuiz(questions) {
    return { questions, queue: questions.map((_, index) => index), answered: 0, correct: 0 };
}

export function currentQuestion(state) {
    return state.questions[state.queue[0]] ?? null;
}

/** Missed questions come back once after the scored round, for practice only. */
export function isPractice(state) {
    return state.answered >= state.questions.length;
}

export function isFinished(state) {
    return state.queue.length === 0;
}

export function score(state) {
    return { correct: state.correct, total: state.questions.length };
}

export function answerQuestion(state, value) {
    const [index, ...rest] = state.queue;
    const correct = isSame(value, state.questions[index].answer);

    if (isPractice(state)) {
        return { correct, state: { ...state, queue: rest } };
    }

    return {
        correct,
        state: {
            ...state,
            queue: correct ? rest : [...rest, index],
            answered: state.answered + 1,
            correct: state.correct + (correct ? 1 : 0),
        },
    };
}

function isSame(value, answer) {
    return Array.isArray(answer)
        ? Array.isArray(value) && value.length === answer.length && answer.every((tile, index) => tile === value[index])
        : value === answer;
}
