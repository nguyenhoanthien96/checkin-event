<?php

namespace App\Dtos\ImportUser;

class ImportUserFinished
{
    public function __construct(
        public int $totalProcessed,
        public float $durationSeconds,
        public float $peakMemoryMb
    ) {
    }
}