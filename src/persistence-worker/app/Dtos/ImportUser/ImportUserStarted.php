<?php

namespace App\Dtos\ImportUser;

class ImportUserStarted
{
    public function __construct(
        public int $total,
        public string $startedAt,
        public array $options = []
    ) {
    }
}