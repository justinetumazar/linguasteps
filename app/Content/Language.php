<?php

namespace App\Content;

final readonly class Language
{
    /**
     * @param  list<Level>  $levels
     */
    public function __construct(
        public string $code,
        public string $name,
        public array $levels,
    ) {}
}
