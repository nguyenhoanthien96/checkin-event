<?php

use App\Dtos\ImportUser\ImportUserStatus;

describe('ImportUserStatus -> progressPercent()', function () {

    it('tính toán tỷ lệ hoàn thành chính xác và được làm tròn mượt mà', function ($current, $total, $expected) {
        $status = new ImportUserStatus(current: $current, total: $total, memory: 0);

        expect($status->progressPercent())->toBe($expected);
    })->with([
                'Trường hợp thông thường (50/100)' => [50, 100, 50.0],
                'Làm tròn nghệ thuật (1/3)' => [1, 3, 33.33],
                'Về đích (100/100)' => [100, 100, 100.0],
                'An toàn khi chia cho 0' => [0, 0, 0.0],
                'Không bao giờ vượt quá 100%' => [120, 100, 100.0],
                'Xử lý dữ liệu âm một cách tinh tế' => [-5, 100, 0.0],
            ]);

});