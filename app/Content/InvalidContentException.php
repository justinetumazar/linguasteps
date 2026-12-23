<?php

namespace App\Content;

use RuntimeException;

class InvalidContentException extends RuntimeException
{
    public function __construct(string $file, string $problem)
    {
        parent::__construct("{$file}: {$problem}");
    }
}
