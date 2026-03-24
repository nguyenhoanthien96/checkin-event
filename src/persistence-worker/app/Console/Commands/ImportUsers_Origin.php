<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportUsers_Origin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-users-origin';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Tắt kiểm tra ràng buộc để tăng tốc
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('users')->truncate();

        // CHIÊU 1: Tắt tuyệt đối Query Log
        DB::connection()->disableQueryLog();

        // CHIÊU 2: Tắt Event Dispatcher (Để Laravel chạy im lặng nhất có thể)
        $dispatcher = DB::getEventDispatcher();
        DB::unsetEventDispatcher();

        $startTime = microtime(true);
        $this->info("Bắt đầu Seeding... RAM khởi điểm: " . round(memory_get_usage() / 1024 / 1024, 2) . " MB");

        $total = 500000;
        $chunkSize = 5000; // Mỗi mẻ 5000 bản ghi là con số "vàng" cho RAM
        $startTime = microtime(true);

        for ($i = 0; $i < ($total / $chunkSize); $i++) {
            $batch = [];
            for ($j = 0; $j < $chunkSize; $j++) {
                $id = ($i * $chunkSize) + $j + 1;
                $batch[] = [
                    'fullname' => "Người dùng số $id",
                    'email' => "user_$id@example.com",
                    'phone' => '09' . str_pad($id, 8, '0', STR_PAD_LEFT),
                    'created_at' => now(),
                ];
            }
            // Đổ dữ liệu vào DB theo từng mẻ
            DB::table('users')->insert($batch);

            // Tuyệt kỹ: Giải phóng bộ nhớ ngay lập tức
            unset($batch);

            // CHIÊU 3: Ép PHP dọn rác ngay lập tức sau mỗi Batch
            if ($i % 5 === 0) { // Cứ 5 vòng lặp ép dọn rác 1 lần cho đỡ tốn CPU
                gc_collect_cycles();
            }

            // TUYỆT KỸ: Theo dõi RAM biến thiên
            $currentMem = round(memory_get_usage() / 1024 / 1024, 2);
            $peakMem = round(memory_get_peak_usage() / 1024 / 1024, 2);

            $this->info(sprintf(
                "Đã xong: %d users | RAM hiện tại: %s MB | RAM Đỉnh: %s MB",
                ($i + 1) * $chunkSize,
                $currentMem,
                $peakMem
            ));
        }

        // Trả lại Event Dispatcher sau khi xong việc
        if (isset($dispatcher)) {
            DB::setEventDispatcher($dispatcher);
        }

        $time = microtime(true) - $startTime;
        $this->warn("Hoàn thành Cách 2 trong: " . round($time, 2) . " giây.");
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }
}
