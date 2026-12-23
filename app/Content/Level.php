<?php

namespace App\Content;

final readonly class Level
{
    /**
     * @param  list<Lesson>  $lessons
     */
    public function __construct(
        public string $key,
        public string $title,
        public int $position,
        public array $lessons,
    ) {}
}
