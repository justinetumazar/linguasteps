<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\Support\WritesContent;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use WritesContent;

    protected function setUp(): void
    {
        parent::setUp();

        // Repeatable quizzes, so a test cannot pass or fail by luck.
        $this->app->instance(Randomizer::class, new Randomizer(new Mt19937(1)));

        $this->writeLessons([
            'one' => [
                $this->item('ㅏ', 'a', ['spoken_text' => '아', 'note' => 'Like the a in father.']),
                $this->item('ㅓ', 'eo', ['spoken_text' => '어']),
                $this->item('ㅗ', 'o', ['spoken_text' => '오']),
                $this->item('나무', 'tree', ['tiles' => ['ㄴ', 'ㅏ', 'ㅁ', 'ㅜ']]),
            ],
            'two' => [
                $this->item('물', 'water'),
                $this->item('집', 'house'),
                $this->item('빵', 'bread'),
                $this->item('바다', 'sea'),
            ],
        ]);
    }

    #[TestWith(['/', 'HomePage', 'LinguaSteps'])]
    #[TestWith(['/lessons/one', 'LessonPage', 'Lesson one - LinguaSteps'])]
    #[TestWith(['/lessons/one/quiz', 'QuizPage', 'Quiz: Lesson one - LinguaSteps'])]
    #[TestWith(['/review', 'ReviewPage', 'Review - LinguaSteps'])]
    public function test_visitor_can_open_every_page(string $url, string $component, string $title): void
    {
        config(['app.name' => 'LinguaSteps']);

        $this->get($url)
            ->assertOk()
            ->assertSee("<title>{$title}</title>", false)
            ->assertSee("data-component=\"{$component}\"", false)
            ->assertSee('<noscript>', false);
    }

    public function test_every_page_knows_the_lessons_in_order(): void
    {
        foreach (['/', '/lessons/one', '/lessons/one/quiz', '/review'] as $url) {
            $course = $this->pageData($this->get($url))['course'];

            $this->assertSame([
                'key' => 'one',
                'title' => 'Lesson one',
                'level' => 'Level 1',
                'isChecked' => false,
                'url' => '/lessons/one',
                'items' => ['one-0', 'one-1', 'one-2', 'one-3'],
            ], $course[0]);
            $this->assertSame(['one', 'two'], array_column($course, 'key'));
        }
    }

    public function test_checked_lesson_is_marked_as_checked(): void
    {
        $this->writeContent('ko/01/two.json', [
            'key' => 'two',
            'title' => 'Lesson two',
            'position' => 2,
            'is_checked' => true,
            'items' => array_map(
                fn (int $number) => ['key' => "two-{$number}", ...$this->item("text {$number}", "meaning {$number}")],
                range(0, 3),
            ),
        ]);

        $this->assertSame([false, true], array_column($this->pageData($this->get('/'))['course'], 'isChecked'));
    }

    public function test_lesson_page_has_its_own_items_only(): void
    {
        $data = $this->pageData($this->get('/lessons/one'));

        $this->assertSame('one', $data['lessonKey']);
        $this->assertSame('/lessons/one/quiz', $data['quizUrl']);
        $this->assertCount(4, $data['items']);
        $this->assertSame([
            'key' => 'one-0',
            'text' => 'ㅏ',
            'meaning' => 'a',
            'pronunciation' => 'a',
            'spokenText' => '아',
            'audioFile' => null,
            'note' => 'Like the a in father.',
        ], $data['items'][0]);
        $this->assertSame('나무', $data['items'][3]['spokenText']);
    }

    #[TestWith(['/lessons/one/quiz', false])]
    #[TestWith(['/lessons/one/quiz?listening=0', false])]
    #[TestWith(['/lessons/one/quiz?listening=abc', false])]
    #[TestWith(['/lessons/one/quiz?listening=1', true])]
    public function test_quiz_has_listening_questions_only_when_asked(string $url, bool $expected): void
    {
        $data = $this->pageData($this->get($url));

        $this->assertSame('one', $data['lessonKey']);
        $this->assertCount(8, $data['questions']);
        $this->assertSame($expected, in_array('listen', array_column($data['questions'], 'type'), true));
    }

    public function test_review_page_has_the_items_of_every_lesson(): void
    {
        $items = $this->pageData($this->get('/review'))['items'];

        $this->assertCount(8, $items);
        $this->assertSame('물', collect($items)->firstWhere('key', 'two-0')['text']);
    }

    #[TestWith(['/lessons/no-such-lesson'])]
    #[TestWith(['/lessons/no-such-lesson/quiz'])]
    public function test_unknown_lesson_returns_404(string $url): void
    {
        $this->get($url)->assertNotFound();
    }

    public function test_lesson_text_cannot_break_out_of_the_page_data(): void
    {
        $attack = '</script><script>alert(1)</script>';
        $this->writeLessons(['one' => [
            $this->item('ㅏ', 'a', ['note' => $attack]),
            $this->item('ㅓ', 'eo'),
            $this->item('ㅗ', 'o'),
            $this->item('ㅜ', 'u'),
        ]]);

        $response = $this->get('/lessons/one')->assertDontSee($attack, false);

        $this->assertSame($attack, $this->pageData($response)['items'][0]['note']);
    }

    private function pageData(TestResponse $response): array
    {
        $response->assertOk();

        $found = preg_match(
            '~<script type="application/json" id="page-data">(.*?)</script>~s',
            $response->getContent(),
            $matches,
        );

        $this->assertSame(1, $found, 'The page has no page data.');

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }
}
