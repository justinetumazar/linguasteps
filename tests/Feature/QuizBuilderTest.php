<?php

namespace Tests\Feature;

use App\Services\CourseRepository;
use App\Services\QuizBuilder;
use PHPUnit\Framework\Attributes\TestWith;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\WritesContent;
use Tests\TestCase;

class QuizBuilderTest extends TestCase
{
    use WritesContent;

    #[TestWith([4, 8])]
    #[TestWith([9, 9])]
    #[TestWith([12, 10])]
    public function test_quiz_has_between_8_and_10_questions(int $items, int $questions): void
    {
        $this->writeLessons(['one' => $this->numberedItems($items)]);

        foreach ($this->quizzes('one') as $quiz) {
            $this->assertCount($questions, $quiz);
        }
    }

    public function test_every_item_is_asked_before_any_repeats_and_repeats_change_type(): void
    {
        $this->writeLessons(['one' => $this->numberedItems(5)]);

        foreach ($this->quizzes('one') as $quiz) {
            $this->assertCount(5, array_unique(array_column(array_slice($quiz, 0, 5), 'itemKey')));

            $asked = array_map(fn (array $question) => $question['itemKey'].$question['type'], $quiz);
            $this->assertSame($asked, array_unique($asked));
        }
    }

    public function test_choices_are_four_different_values_with_the_answer_in_any_place(): void
    {
        $this->writeLessons(['one' => $this->numberedItems(6)]);
        $places = [];

        foreach ($this->questions('one', ['meaning', 'text', 'listen']) as $question) {
            $this->assertCount(4, array_unique($question['choices']));
            $this->assertContains($question['answer'], $question['choices']);
            $places[] = array_search($question['answer'], $question['choices'], true);
        }

        $this->assertCount(4, array_unique($places));
    }

    public function test_wrong_choices_never_come_from_later_lessons(): void
    {
        $this->writeLessons([
            'one' => $this->numberedItems(4, 'early'),
            'two' => $this->numberedItems(4, 'current'),
            'three' => $this->numberedItems(4, 'late'),
        ]);
        $choices = [];

        foreach ($this->quizzes('two') as $quiz) {
            array_push($choices, ...array_merge(...array_column($quiz, 'choices')));
        }

        $this->assertStringContainsString('early', implode(' ', $choices));
        $this->assertStringNotContainsString('late', implode(' ', $choices));
    }

    public function test_same_sounding_items_never_share_a_listening_question(): void
    {
        $sounds = ['애' => 'ae-e', '에' => 'ae-e', '아' => '아', '오' => '오', '우' => '우'];
        $this->writeLessons(['one' => [
            $this->item('ㅐ', 'ae', ['spoken_text' => '애', 'sound_group' => 'ae-e']),
            $this->item('ㅔ', 'e', ['spoken_text' => '에', 'sound_group' => 'ae-e']),
            $this->item('ㅏ', 'a', ['spoken_text' => '아']),
            $this->item('ㅇ', 'silent', ['spoken_text' => '아']),
            $this->item('ㅗ', 'o', ['spoken_text' => '오']),
            $this->item('ㅜ', 'u', ['spoken_text' => '우']),
        ]]);

        foreach ($this->questions('one', ['listen']) as $question) {
            $heard = array_map(fn (string $choice) => $sounds[$choice], $question['choices']);

            $this->assertCount(4, array_unique($heard));
        }
    }

    public function test_listening_choices_show_the_syllables_that_are_heard(): void
    {
        $this->writeLessons(['one' => [
            $this->item('ㄱ', 'g', ['spoken_text' => '가']),
            $this->item('ㄴ', 'n', ['spoken_text' => '나']),
            $this->item('ㅏ', 'a', ['spoken_text' => '아']),
            $this->item('고', 'go'),
        ]]);

        // Hearing 가 with both ㄱ and ㅏ on screen would leave two fair answers.
        foreach ($this->questions('one', ['listen']) as $question) {
            $this->assertEqualsCanonicalizing(['가', '나', '아', '고'], $question['choices']);
            $this->assertSame($question['spokenText'], $question['answer']);
        }
    }

    public function test_items_with_the_same_meaning_are_never_rival_choices(): void
    {
        $this->writeLessons(['one' => [
            $this->item('감사합니다', 'thank you'),
            $this->item('고맙습니다', 'thank you'),
            $this->item('네', 'yes'),
            $this->item('아니요', 'no'),
            $this->item('물', 'water'),
        ]]);

        foreach ($this->questions('one', ['text', 'listen']) as $question) {
            $this->assertNotCount(2, array_intersect(['감사합니다', '고맙습니다'], $question['choices']));
        }
    }

    public function test_listening_questions_appear_only_when_there_is_a_voice(): void
    {
        $this->writeLessons(['one' => $this->numberedItems(6)]);

        $types = fn (bool $listening) => array_column(array_merge(...$this->quizzes('one', $listening)), 'type');

        $this->assertContains('listen', $types(true));
        $this->assertNotContains('listen', $types(false));
    }

    public function test_build_question_has_every_answer_tile_and_two_extra(): void
    {
        $this->writeLessons(['one' => [
            // The repeated tiles must both be offered, or the answer could not be built.
            $this->item('나나', 'nana', ['tiles' => ['ㄴ', 'ㅏ', 'ㄴ', 'ㅏ']]),
            $this->item('고', 'go', ['tiles' => ['ㄱ', 'ㅗ']]),
            $this->item('무', 'mu', ['tiles' => ['ㅁ', 'ㅜ']]),
            $this->item('ㅡ', 'eu'),
        ]]);

        foreach ($this->questions('one', ['build']) as $question) {
            $this->assertNotSame('eu', $question['prompt']);

            $extra = $question['choices'];
            foreach ($question['answer'] as $tile) {
                $place = array_search($tile, $extra, true);
                $this->assertNotFalse($place);
                unset($extra[$place]);
            }

            $this->assertCount(2, $extra);
            $this->assertSame([], array_intersect($extra, $question['answer']));
        }
    }

    #[TestWith(['meaning', '고', 'go'])]
    #[TestWith(['text', 'go', '고'])]
    #[TestWith(['listen', null, '고'])]
    #[TestWith(['build', 'go', ['ㄱ', 'ㅗ']])]
    public function test_question_shows_the_right_prompt_and_answer(string $type, ?string $prompt, string|array $answer): void
    {
        $this->writeLessons(['one' => [
            $this->item('고', 'go', ['tiles' => ['ㄱ', 'ㅗ'], 'audio_file' => 'go.mp3']),
            ...$this->numberedItems(4),
        ]]);

        $question = collect($this->questions('one', [$type]))->firstWhere('itemKey', 'one-0');

        $this->assertSame($prompt, $question['prompt']);
        $this->assertSame($answer, $question['answer']);
        $this->assertSame('고', $question['spokenText']);
        $this->assertSame('go.mp3', $question['audioFile']);
    }

    public function test_unknown_lesson_is_not_found(): void
    {
        $this->writeLessons(['one' => $this->numberedItems(4)]);

        $this->expectException(NotFoundHttpException::class);

        $this->app->make(QuizBuilder::class)->build('no-such-lesson', true);
    }

    /**
     * Quizzes are random, so each rule is checked on 50 repeatable quizzes.
     */
    private function quizzes(string $lessonKey, bool $listening = true): array
    {
        return array_map(
            fn (int $seed) => (new QuizBuilder(
                $this->app->make(CourseRepository::class),
                new Randomizer(new Mt19937($seed)),
            ))->build($lessonKey, $listening),
            range(1, 50),
        );
    }

    private function questions(string $lessonKey, array $types): array
    {
        $questions = array_filter(
            array_merge(...$this->quizzes($lessonKey)),
            fn (array $question) => in_array($question['type'], $types, true),
        );

        $this->assertNotEmpty($questions);

        return $questions;
    }

    private function numberedItems(int $count, string $name = 'item'): array
    {
        return array_map(
            fn (int $number) => $this->item("{$name}-text-{$number}", "{$name}-meaning-{$number}"),
            range(1, $count),
        );
    }
}
