<?php

namespace App\Services;

use App\Content\Item;
use App\Content\Lesson;

/**
 * Prepares the data that each page hands to its Vue component.
 */
class PageData
{
    public function __construct(
        private readonly CourseRepository $courses,
        private readonly QuizBuilder $quizzes,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function home(): array
    {
        return [
            'language' => $this->courses->language()->name,
            'course' => $this->course(),
            'reviewUrl' => route('review', absolute: false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function lesson(string $key): array
    {
        $lesson = $this->courses->lesson($key);

        return [
            'lessonKey' => $lesson->key,
            'title' => $lesson->title,
            'items' => array_map($this->item(...), $lesson->items),
            'quizUrl' => route('quiz', $lesson->key, absolute: false),
            'course' => $this->course(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function quiz(string $key, bool $listening): array
    {
        $lesson = $this->courses->lesson($key);

        return [
            'lessonKey' => $lesson->key,
            'title' => $lesson->title,
            'questions' => $this->quizzes->build($key, $listening),
            'course' => $this->course(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function review(): array
    {
        return [
            'items' => array_map($this->item(...), array_merge(...array_column($this->lessons(), 'items'))),
            'course' => $this->course(),
        ];
    }

    /**
     * What the browser needs to work out progress. Links have no host, so they work behind any address.
     *
     * @return list<array<string, mixed>>
     */
    private function course(): array
    {
        $course = [];

        foreach ($this->courses->language()->levels as $level) {
            foreach ($level->lessons as $lesson) {
                $course[] = [
                    'key' => $lesson->key,
                    'title' => $lesson->title,
                    'level' => $level->title,
                    'isChecked' => $lesson->isChecked,
                    'url' => route('lesson', $lesson->key, absolute: false),
                    'items' => array_column($lesson->items, 'key'),
                ];
            }
        }

        return $course;
    }

    /**
     * @return list<Lesson>
     */
    private function lessons(): array
    {
        return array_merge(...array_column($this->courses->language()->levels, 'lessons'));
    }

    /**
     * @return array<string, ?string>
     */
    private function item(Item $item): array
    {
        return [
            'key' => $item->key,
            'text' => $item->text,
            'meaning' => $item->meaning,
            'pronunciation' => $item->pronunciation,
            'spokenText' => $item->spokenText ?? $item->text,
            'audioFile' => $item->audioFile,
            'note' => $item->note,
        ];
    }
}
