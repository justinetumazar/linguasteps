<?php

namespace Tests\Support;

use App\Services\CourseRepository;
use Illuminate\Support\Facades\File;

/**
 * Gives a test its own lesson files, so it does not depend on the real course.
 */
trait WritesContent
{
    private string $contentPath;

    protected function setUpWritesContent(): void
    {
        $this->contentPath = sys_get_temp_dir().'/linguasteps-'.bin2hex(random_bytes(6));
    }

    protected function tearDownWritesContent(): void
    {
        File::deleteDirectory($this->contentPath);
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $lessons  lesson key => items, in course order
     */
    private function writeLessons(array $lessons): void
    {
        $this->writeContent('ko/language.json', ['code' => 'ko', 'name' => 'Korean']);
        $this->writeContent('ko/01/level.json', ['key' => 'level-1', 'title' => 'Level 1', 'position' => 1]);

        foreach (array_keys($lessons) as $index => $key) {
            $this->writeContent("ko/01/{$key}.json", [
                'key' => $key,
                'title' => "Lesson {$key}",
                'position' => $index + 1,
                'items' => array_map(
                    fn (array $item, int $number) => ['key' => "{$key}-{$number}", ...$item],
                    $lessons[$key],
                    array_keys($lessons[$key]),
                ),
            ]);
        }

        $this->app->instance(CourseRepository::class, new CourseRepository($this->contentPath));
    }

    /**
     * @return array<string, mixed>
     */
    private function item(string $text, string $meaning, array $extra = []): array
    {
        return ['text' => $text, 'meaning' => $meaning, 'pronunciation' => $meaning, ...$extra];
    }

    private function writeContent(string $file, array $content): void
    {
        File::ensureDirectoryExists(dirname("{$this->contentPath}/{$file}"));
        File::put("{$this->contentPath}/{$file}", json_encode($content, JSON_THROW_ON_ERROR));
    }
}
