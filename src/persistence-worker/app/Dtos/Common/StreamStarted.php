<?php

namespace App\Dtos\Common;

class StreamStarted
{
    public function __construct(
        public int $total,
        public string $startedAt,
        public array $options = []
    ) {
    }
}