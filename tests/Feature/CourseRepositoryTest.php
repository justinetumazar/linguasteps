<?php

namespace Tests\Feature;

use App\Content\InvalidContentException;
use App\Content\Item;
use App\Services\CourseRepository;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class CourseRepositoryTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->path = sys_get_temp_dir().'/linguasteps-'.bin2hex(random_bytes(6));

        // File names are in the opposite order to the positions on purpose.
        $this->write('ko/language.json', ['code' => 'ko', 'name' => 'Korean']);
        $this->write('ko/a-words/level.json', ['key' => 'words', 'title' => 'Words', 'position' => 2]);
        $this->write('ko/a-words/a.json', self::lesson('words-01', 1));
        $this->write('ko/b-hangul/level.json', ['key' => 'hangul', 'title' => 'Hangul', 'position' => 1]);
        $this->write('ko/b-hangul/a.json', self::lesson('hangul-02', 2));
        $this->write('ko/b-hangul/b.json', self::lesson('hangul-01', 1));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->path);

        parent::tearDown();
    }

    public function test_levels_and_lessons_are_read_in_position_order(): void
    {
        $language = $this->repository()->language('ko');

        $this->assertSame('Korean', $language->name);
        $this->assertSame(['hangul', 'words'], array_column($language->levels, 'key'));
        $this->assertSame(['hangul-01', 'hangul-02'], array_column($language->levels[0]->lessons, 'key'));
    }

    public function test_optional_fields_have_safe_defaults(): void
    {
        $lesson = $this->repository()->lesson('hangul-01');

        $this->assertFalse($lesson->isChecked);
        $this->assertCount(4, $lesson->items);
        $this->assertSame('가', $lesson->items[0]->text);
        $this->assertNull($lesson->items[0]->spokenText);
        $this->assertNull($lesson->items[0]->audioFile);
        $this->assertNull($lesson->items[0]->note);
        $this->assertNull($lesson->items[0]->tiles);
        $this->assertNull($lesson->items[0]->soundGroup);
    }

    public function test_unknown_lesson_is_not_found(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->repository()->lesson('no-such-lesson');
    }

    public function test_item_sound_uses_the_group_then_the_spoken_text_then_the_text(): void
    {
        $items = self::items('hangul-01');
        $items[1]['spoken_text'] = '아';
        $items[2]['spoken_text'] = '애';
        $items[2]['sound_group'] = 'ae-e';
        $this->write('ko/b-hangul/b.json', self::lesson('hangul-01', 1, $items));

        $sounds = array_map(fn (Item $item) => $item->sound(), $this->repository()->lesson('hangul-01')->items);

        $this->assertSame(['가', '아', 'ae-e', '라'], $sounds);
    }

    #[DataProvider('invalidLessons')]
    public function test_invalid_lesson_is_rejected_with_the_file_and_the_problem(array|string $content, string $problem): void
    {
        // Read last, so clashes with other files are reported against this one.
        $this->write('ko/b-hangul/z-broken.json', $content);

        $this->assertRejected('z-broken.json', $problem);
    }

    public static function invalidLessons(): array
    {
        $withFirstItem = function (array $changes): array {
            $items = self::items('broken');
            $items[0] = array_filter([...$items[0], ...$changes], fn ($value) => $value !== null);

            return self::lesson('broken', 3, $items);
        };

        return [
            'broken JSON' => ['{"key": ', 'JSON'],
            'missing text' => [$withFirstItem(['text' => null]), 'text'],
            'missing meaning' => [$withFirstItem(['meaning' => null]), 'meaning'],
            'item key used in another file' => [$withFirstItem(['key' => 'words-01-1']), 'words-01-1'],
            'position used by another lesson' => [self::lesson('broken', 1), 'position'],
            'fewer than 4 items' => [self::lesson('broken', 3, array_slice(self::items('broken'), 0, 3)), '4 items'],
            'only one tile' => [$withFirstItem(['tiles' => ['가']]), 'tiles'],
            // Looks like 가 but is stored as two characters, so comparing answers would fail.
            'text not in NFC form' => [$withFirstItem(['text' => "\u{1100}\u{1161}"]), 'NFC'],
        ];
    }

    public function test_empty_content_folder_is_rejected(): void
    {
        File::cleanDirectory($this->path);

        $this->assertRejected(basename($this->path), 'No languages');
    }

    public function test_missing_content_folder_is_rejected(): void
    {
        File::deleteDirectory($this->path);

        $this->assertRejected(basename($this->path), 'No languages');
    }

    private function repository(): CourseRepository
    {
        return new CourseRepository($this->path);
    }

    private function assertRejected(string $file, string $problem): void
    {
        try {
            $this->repository()->language('ko');
        } catch (InvalidContentException $exception) {
            $this->assertStringContainsString($file, $exception->getMessage());
            $this->assertStringContainsString($problem, $exception->getMessage());

            return;
        }

        $this->fail('The invalid content was accepted.');
    }

    private function write(string $file, array|string $content): void
    {
        File::ensureDirectoryExists(dirname("{$this->path}/{$file}"));
        File::put("{$this->path}/{$file}", is_string($content) ? $content : json_encode($content, JSON_THROW_ON_ERROR));
    }

    private static function lesson(string $key, int $position, ?array $items = null): array
    {
        return [
            'key' => $key,
            'title' => "Lesson {$key}",
            'position' => $position,
            'items' => $items ?? self::items($key),
        ];
    }

    private static function items(string $lessonKey): array
    {
        return [
            ['key' => "{$lessonKey}-1", 'text' => '가', 'meaning' => 'ga', 'pronunciation' => 'ga'],
            ['key' => "{$lessonKey}-2", 'text' => '나', 'meaning' => 'na', 'pronunciation' => 'na'],
            ['key' => "{$lessonKey}-3", 'text' => '다', 'meaning' => 'da', 'pronunciation' => 'da'],
            ['key' => "{$lessonKey}-4", 'text' => '라', 'meaning' => 'ra', 'pronunciation' => 'ra'],
        ];
    }
}
