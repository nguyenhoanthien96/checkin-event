<?php

namespace App\Services\Persistence;

use function count;
use Illuminate\Support\Facades\DB;
use Throwable;
use App\Traits\HasInternalEvents;
use App\Enums\BulkStreamEvent;
use App\Dtos\Common\StreamStarted;
use App\Dtos\Common\StreamProgress;
use App\Dtos\Common\StreamCompleted;
use App\Contracts\Persistence\ObservableBulkPersistence;

class MySQLBulkPersistenceEngine implements ObservableBulkPersistence
{
    /** @use HasInternalEvents<BulkStreamEvent> */
    use HasInternalEvents;

    /**
     * @param string $table Tên bảng (users, checkins...)
     * @param iterable $generator Dòng chảy dữ liệu (Lazy Loading)
     * @param int $chunkSize Mẻ 5.000 dòng
     */
    public function execute(BulkDataStream $dataStream): void
    {
        $startTime = microtime(true);
        $this->fire(BulkStreamEvent::STARTED, new StreamStarted(total: $dataStream->total(), startedAt: now()->toDateTimeString()));

        $processed = 0;
        $batch = [];

        foreach ($dataStream as $data) {
            $batch[] = $data;

            if (count($batch) === $dataStream->chunkSize()) {
                $this->persist($dataStream->tableName(), $batch);
                $processed += count($batch);
                $batch = [];

                $this->fire(BulkStreamEvent::PULSE, new StreamProgress(
                    current: $processed,
                    total: $dataStream->total(),
                    memory: $this->getMemoryUsage(),
                    // warning: ($processed % 10 === 0) ? "Đã xong mẻ thứ ($processed)" : null
                ));
            }
        }

        if (!empty($batch)) {
            $this->persist($dataStream->tableName(), $batch);
            $processed += count($batch);
            $batch = [];
        }

        $this->fire(BulkStreamEvent::FINISHED, new StreamCompleted(
            totalProcessed: $dataStream->total(),
            durationSeconds: round(microtime(true) - $startTime, 2),
            peakMemoryMb: $this->getPeakMemoryUsage()
        ));
    }

    protected function persist(string $table, array $batch): void
    {
        try {
            DB::table($table)->insert($batch);
        } catch (Throwable $e) {
            throw $e;
        }
    }

    protected function getPeakMemoryUsage(): float
    {
        return round(memory_get_peak_usage() / 1024 / 1024, 2);
    }

    protected function getMemoryUsage(): float
    {
        return round(memory_get_usage() / 1024 / 1024, 2);
    }
}