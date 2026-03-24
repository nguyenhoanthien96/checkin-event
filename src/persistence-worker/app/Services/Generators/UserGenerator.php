<?php

namespace App\Services\Generators;

use Generator;

class UserGenerator
{
    /**
     * @param int $total Tổng số lượng cần sinh
     * @return Generator
     */
    public function generate(int $total): Generator
    {
        $now = now();
        for ($i = 1; $i <= $total; $i++) {
            yield [
                'fullname' => "Người dùng số " . ($i),
                'email' => "user_$i@example.com",
                'phone' => '09' . str_pad($i, 8, '0', STR_PAD_LEFT),
                'created_at' => $now,
            ];

            if ($i % 10000 === 0) {
                gc_collect_cycles();
            }
        }
    }
}