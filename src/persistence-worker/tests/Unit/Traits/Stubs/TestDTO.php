<?php

namespace Tests\Unit\Traits\Stubs;

final readonly class TestDTO
{
    public function __construct(
        public int $id,
        public string $name,
    ) {
    }
}