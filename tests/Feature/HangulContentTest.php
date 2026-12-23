<?php

namespace Tests\Feature;

use App\Content\Item;
use App\Content\Lesson;
use App\Services\CourseRepository;
use App\Services\QuizBuilder;
use Normalizer;
use PHPUnit\Framework\Attributes\TestWith;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

/**
 * Checks the real course files, so a typing mistake in a lesson is found before a learner sees it.
 */
class HangulContentTest extends TestCase
{
    // Unicode order. The position of each letter is used to split a syllable into its letters.
    private const CONSONANTS = 'ㄱㄲㄴㄷㄸㄹㅁㅂㅃㅅㅆㅇㅈㅉㅊㅋㅌㅍㅎ';

    private const VOWELS = 'ㅏㅐㅑㅒㅓㅔㅕㅖㅗㅘㅙㅚㅛㅜㅝㅞㅟㅠㅡㅢㅣ';

    private const FINALS = 'ㄱㄲㄳㄴㄵㄶㄷㄹㄺㄻㄼㄽㄾㄿㅀㅁㅂㅄㅅㅆㅇㅈㅊㅋㅌㅍㅎ';

    public function test_hangul_has_10_lessons(): void
    {
        $this->assertSame([
            'First vowels',
            'First consonants',
            'More consonants',
            'Y-vowels',
            'Strong-breath consonants',
            'Double consonants',
            'Combined vowels 1',
            'Combined vowels 2',
            'Final consonants',
            'Reading real words',
        ], array_column($this->lessons(), 'title'));
    }

    public function test_lessons_1_to_8_teach_each_of_the_40_letters_once(): void
    {
        $taught = array_column($this->letters(array_slice($this->lessons(), 0, 8)), 'text');

        $this->assertCount(40, $taught);
        $this->assertEqualsCanonicalizing(mb_str_split(self::CONSONANTS.self::VOWELS), $taught);
    }

    public function test_every_letter_is_heard_as_a_syllable_with_that_letter(): void
    {
        foreach ($this->letters($this->lessons()) as $letter) {
            $isVowel = in_array($letter->text, mb_str_split(self::VOWELS), true);

            // A letter has no sound of its own to play: a vowel is heard after silent ㅇ, a consonant before ㅏ.
            $this->assertSame(
                $isVowel ? ['ㅇ', $letter->text] : [$letter->text, 'ㅏ'],
                $this->split((string) $letter->spokenText),
                "{$letter->key} is heard as [{$letter->spokenText}].",
            );
        }
    }

    public function test_tiles_spell_the_text(): void
    {
        $spelled = array_filter($this->items($this->lessons()), fn (Item $item) => $item->tiles !== null);

        $this->assertNotEmpty($spelled);

        foreach ($spelled as $item) {
            $this->assertSame($this->split($item->text), $item->tiles, $item->key);
        }
    }

    public function test_each_meaning_belongs_to_one_item_only(): void
    {
        $meanings = [];

        foreach ($this->items($this->lessons()) as $item) {
            // "r / l" is two labels. Another item called "l" would then be a second right answer.
            array_push($meanings, ...explode(' / ', $item->meaning));
        }

        $this->assertSame([], array_diff_key($meanings, array_unique($meanings)));
    }

    #[TestWith(['애', '에'])]
    #[TestWith(['얘', '예'])]
    #[TestWith(['왜', '외'])]
    #[TestWith(['왜', '웨'])]
    public function test_vowels_that_now_sound_alike_count_as_the_same_sound(string $one, string $other): void
    {
        $sounds = [];

        foreach ($this->letters($this->lessons()) as $letter) {
            $sounds[$letter->spokenText] = $letter->sound();
        }

        $this->assertArrayHasKey($one, $sounds);
        $this->assertArrayHasKey($other, $sounds);
        $this->assertSame($sounds[$one], $sounds[$other]);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_a_quiz_can_be_built_for_every_lesson(bool $listening): void
    {
        $this->assertCount(10, $this->lessons());

        foreach ($this->lessons() as $lesson) {
            $types = [];

            // Quizzes are random, so each lesson is tried with 20 repeatable quizzes.
            foreach (range(1, 20) as $seed) {
                $random = new Randomizer(new Mt19937($seed));
                $quiz = (new QuizBuilder($this->app->make(CourseRepository::class), $random))->build($lesson->key, $listening);

                $this->assertGreaterThanOrEqual(8, count($quiz));
                array_push($types, ...array_column($quiz, 'type'));
            }

            $this->assertSame($listening, in_array('listen', $types, true), $lesson->key);
        }
    }

    /**
     * @return list<Lesson>
     */
    private function lessons(): array
    {
        return $this->app->make(CourseRepository::class)->language('ko')->levels[0]->lessons;
    }

    /**
     * @param  list<Lesson>  $lessons
     * @return list<Item>
     */
    private function items(array $lessons): array
    {
        return array_merge(...array_column($lessons, 'items'));
    }

    /**
     * @param  list<Lesson>  $lessons
     * @return list<Item>
     */
    private function letters(array $lessons): array
    {
        $letters = mb_str_split(self::CONSONANTS.self::VOWELS);

        return array_values(array_filter(
            $this->items($lessons),
            fn (Item $item) => in_array($item->text, $letters, true),
        ));
    }

    /**
     * Splits Korean text into its letters: 한국 becomes ㅎ ㅏ ㄴ ㄱ ㅜ ㄱ.
     *
     * @return list<string>
     */
    private function split(string $text): array
    {
        return array_map(function (string $part) {
            $code = mb_ord($part);

            return match (true) {
                $code >= 0x1100 && $code <= 0x1112 => mb_substr(self::CONSONANTS, $code - 0x1100, 1),
                $code >= 0x1161 && $code <= 0x1175 => mb_substr(self::VOWELS, $code - 0x1161, 1),
                $code >= 0x11A8 && $code <= 0x11C2 => mb_substr(self::FINALS, $code - 0x11A8, 1),
                default => $part,
            };
        }, mb_str_split(Normalizer::normalize($text, Normalizer::FORM_D)));
    }
}
