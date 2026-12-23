<?php

namespace App\Content;

final readonly class Item
{
    /**
     * @param  list<string>|null  $tiles
     */
    public function __construct(
        public string $key,
        public string $text,
        public string $meaning,
        public string $pronunciation,
        public ?string $spokenText = null,
        public ?string $audioFile = null,
        public ?string $note = null,
        public ?array $tiles = null,
        public ?string $soundGroup = null,
    ) {}

    /**
     * Items with the same sound must not compete in a listening question.
     */
    public function sound(): string
    {
        return $this->soundGroup ?? $this->spokenText ?? $this->text;
    }
}
