<?php

namespace App\Content;

final readonly class Lesson
{
    /**
     * @param  list<Item>  $items
     */
    public function __construct(
        public string $key,
        public string $title,
        public int $position,
        public bool $isChecked,
        public array $items,
    ) {}
}
