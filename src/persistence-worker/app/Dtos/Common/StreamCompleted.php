<?php

namespace App\Dtos\Common;

class StreamCompleted
{
    public function __construct(
        public int $totalProcessed,
        public float $durationSeconds,
        public float $peakMemoryMb
    ) {
    }
}