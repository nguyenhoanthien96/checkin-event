<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;
use App\Actions\ImportUserAction;
use App\Dtos\Common\StreamStarted;
use App\Dtos\Common\StreamProgress;
use App\Dtos\Common\StreamCompleted;

class ImportUsers extends Command
{
    protected $signature = 'app:import-users {--total=500000} {--chunk=5000}';
    protected $description = 'Import users thần tốc với cơ chế bảo vệ tài nguyên';

    public function handle(ImportUserAction $action)
    {
        $total = (int)$this->option('total');
        $chunkSize = (int)$this->option('chunk');

        try {
            $this->prepareEnvironment();
            $this->registerImportUserEvents($action);
            $action->execute($total, $chunkSize);

        }
        catch (Throwable $e) {
            $this->error("Thảm họa xảy ra: " . $e->getMessage());
        }
        finally {
            $this->restoreEnvironment();
        }

        return self::SUCCESS;
    }

    private function registerImportUserEvents(ImportUserAction $action): void
    {
        $action->onStarted(function (StreamStarted $data) {
            $this->info("🚀 Bắt đầu lúc: {$data->startedAt} | Mục tiêu: {$data->total} records");
        })->onProgress(function (StreamProgress $status) {
            $this->line("Đã xong: {$status->current} users | Tiến độ: {$status->progressPercent()}% | RAM: {$status->memory} MB");

            if ($status->warning) {
                $this->warn($status->warning);
            }
        })->onFinished(function (StreamCompleted $report) {
            $this->warn("✅ Hoàn thành: {$report->totalProcessed} users");
            $this->warn("⏱️ Thời gian: {$report->durationSeconds}s | RAM: " . $this->getMemoryUsage() . " MB | 💾 RAM đỉnh: {$report->peakMemoryMb} MB");
        });
    }

    private function prepareEnvironment(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::connection()->disableQueryLog();
        DB::unsetEventDispatcher();
        DB::table('users')->truncate();
        $this->info("Hạ tầng đã sẵn sàng. RAM: " . $this->getMemoryUsage() . " MB");
    }

    private function restoreEnvironment(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        if ($dispatcher = DB::getEventDispatcher()) {
            DB::setEventDispatcher($dispatcher);
        }
        $this->info("Hệ thống đã được khôi phục trạng thái an toàn.");
    }

    private function getMemoryUsage(): float
    {
        return round(memory_get_usage() / 1024 / 1024, 2);
    }
}