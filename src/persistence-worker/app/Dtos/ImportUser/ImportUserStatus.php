<?php

namespace App\Dtos\ImportUser;

class ImportUserStatus
{
    public function __construct(
        public int $current,
        public int $total,
        public float $memory,
        public ?string $warning = null
    ) {
    }

    public function progressPercent(): float
    {
        // Xử lý Edge Case: Chia cho 0
        if ($this->total <= 0 || $this->current <= 0) {
            return 0.0;
        }

        $percent = ($this->current / $this->total) * 100;
        // "Chốt chặn" tối đa 100
        return round(min($percent, 100), 2);
    }
}