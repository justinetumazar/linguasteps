<?php

namespace App\Services;

use App\Content\Item;
use LogicException;
use Random\Randomizer;

class QuizBuilder
{
    private const MIN_QUESTIONS = 8;

    private const MAX_QUESTIONS = 10;

    private const WRONG_CHOICES = 3;

    private const EXTRA_TILES = 2;

    public function __construct(
        private readonly CourseRepository $courses,
        private readonly Randomizer $random,
    ) {}

    /**
     * @return list<array{type: string, itemKey: string, prompt: ?string, choices: list<string>, answer: string|list<string>, spokenText: string, audioFile: ?string}>
     */
    public function build(string $lessonKey, bool $listening): array
    {
        $lessons = $this->courses->lessonsUpTo($lessonKey);
        $items = $this->random->shuffleArray(end($lessons)->items);
        $known = array_merge(...array_column($lessons, 'items'));

        $count = max(self::MIN_QUESTIONS, min(self::MAX_QUESTIONS, count($items)));
        $unused = [];
        $quiz = [];

        for ($number = 0; $number < $count; $number++) {
            $item = $items[$number % count($items)];

            if (empty($unused[$item->key])) {
                $unused[$item->key] = $this->random->shuffleArray($this->possibleQuestions($item, $known, $listening));
            }

            $quiz[] = array_pop($unused[$item->key]);
        }

        return $quiz;
    }

    /**
     * One question of each type that this item can be asked with.
     *
     * @param  list<Item>  $known
     * @return non-empty-list<array<string, mixed>>
     */
    private function possibleQuestions(Item $item, array $known, bool $listening): array
    {
        $questions = [];
        $rivals = $this->rivals($item, $known, false);

        if ($rivals !== null) {
            $questions[] = $this->question('meaning', $item, $item->text, $item->meaning, array_column($rivals, 'meaning'));
            $questions[] = $this->question('text', $item, $item->meaning, $item->text, array_column($rivals, 'text'));
        }

        $rivals = $listening ? $this->rivals($item, $known, true) : null;

        if ($rivals !== null) {
            // Show what is heard: a consonant is heard with a vowel, so ㄱ and ㅏ would both fit 가.
            $heard = fn (Item $choice) => $choice->spokenText ?? $choice->text;
            $questions[] = $this->question('listen', $item, null, $heard($item), array_map($heard, $rivals));
        }

        if ($item->tiles !== null) {
            $questions[] = $this->question('build', $item, $item->meaning, $item->tiles, $this->extraTiles($item, $known));
        }

        return $questions ?: throw new LogicException("Not enough different items to ask about [{$item->key}].");
    }

    /**
     * Wrong answers that cannot also be right: no shared text or meaning, nor sound when listening.
     *
     * @param  list<Item>  $known
     * @return list<Item>|null
     */
    private function rivals(Item $item, array $known, bool $listening): ?array
    {
        $chosen = [$item];

        foreach ($this->random->shuffleArray($known) as $other) {
            foreach ($chosen as $taken) {
                if ($other->text === $taken->text
                    || $other->meaning === $taken->meaning
                    || ($listening && $other->sound() === $taken->sound())) {
                    continue 2;
                }
            }

            $chosen[] = $other;

            if (count($chosen) > self::WRONG_CHOICES) {
                return array_slice($chosen, 1);
            }
        }

        return null;
    }

    /**
     * @param  list<Item>  $known
     * @return list<string>
     */
    private function extraTiles(Item $item, array $known): array
    {
        $tiles = array_merge(...array_map(fn (Item $other) => $other->tiles ?? [], $known));
        $unused = array_values(array_unique(array_diff($tiles, $item->tiles)));

        return array_slice($this->random->shuffleArray($unused), 0, self::EXTRA_TILES);
    }

    /**
     * @param  string|list<string>  $answer
     * @param  list<string>  $wrong
     * @return array<string, mixed>
     */
    private function question(string $type, Item $item, ?string $prompt, string|array $answer, array $wrong): array
    {
        return [
            'type' => $type,
            'itemKey' => $item->key,
            'prompt' => $prompt,
            'choices' => $this->random->shuffleArray([...(array) $answer, ...$wrong]),
            'answer' => $answer,
            'spokenText' => $item->spokenText ?? $item->text,
            'audioFile' => $item->audioFile,
        ];
    }
}
