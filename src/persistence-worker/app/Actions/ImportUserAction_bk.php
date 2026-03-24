<?php
namespace App\Actions;

use App\Enums\ImportUserEvent;
use Illuminate\Support\Facades\DB;
use App\Dtos\ImportUser\ImportUserStatus;
use App\Dtos\ImportUser\ImportUserStarted;
use App\Dtos\ImportUser\ImportUserFinished;
use App\Traits\HasInternalEvents;

class ImportUserAction_bk
{
    /** @use HasInternalEvents<ImportUserEvent> */
    use HasInternalEvents;

    public function execute(int $total, int $chunkSize): void
    {
        $startTime = microtime(true);
        // "Lên đồ" cho Started
        $this->fire(ImportUserEvent::STARTED, new ImportUserStarted(total: $total, startedAt: now()->toDateTimeString()));

        for ($i = 0; $i < ceil($total / $chunkSize); $i++) {
            $remaining = $total - ($i * $chunkSize);
            $currentBatchSize = min($chunkSize, $remaining); // Xử lý lẻ ở batch cuối

            $batch = $this->generateUserDataBatch($i, $currentBatchSize);
            DB::table('users')->insert($batch);
            $batch = null;
            $this->cleanUp($i);

            // Fire PULSE mang theo toàn bộ trạng thái
            $this->fire(ImportUserEvent::PULSE, new ImportUserStatus(
                current: ($i * $chunkSize) + $currentBatchSize,
                total: $total,
                memory: $this->getMemoryUsage(),
                warning: ($i % 10 === 0) ? "Đã xong mẻ thứ $i" : null
            ));
        }

        // "Lên đồ" cho Finished với đầy đủ thông số tài nguyên
        $this->fire(ImportUserEvent::FINISHED, new ImportUserFinished(
            totalProcessed: $total,
            durationSeconds: round(microtime(true) - $startTime, 2),
            peakMemoryMb: $this->getPeakMemoryUsage()
        ));
    }

    protected function cleanUp(int $iteration): void
    {
        if ($iteration % 5 === 0) {
            gc_collect_cycles();
        }
    }

    protected function getMemoryUsage(): float
    {
        return round(memory_get_usage() / 1024 / 1024, 2);
    }

    protected function getPeakMemoryUsage(): float
    {
        return round(memory_get_peak_usage() / 1024 / 1024, 2);
    }

    protected function generateUserDataBatch(int $index, int $chunkSize): array
    {
        $now = now(); // Dùng biến tạm như ní đã ngộ ra để tiết kiệm RAM
        return array_map(fn($j) => [
            'fullname' => "Người dùng số " . ($id = $index * $chunkSize + $j + 1),
            'email' => "user_$id@example.com",
            'phone' => '09' . str_pad($id, 8, '0', STR_PAD_LEFT),
            'created_at' => $now,
        ], range(0, $chunkSize - 1));
    }
}