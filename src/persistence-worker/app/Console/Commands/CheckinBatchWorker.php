<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class CheckinBatchWorker extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:checkin-batch-worker';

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
        // $x = Redis::set('checkin_batch_worker', '10');
        // $x = Redis::get('checkin_batch_worker');
        // dd($x);
        $this->info('Checkin Batch Worker started');

        // Tuyệt kỹ: Bắt nó thức trắng đêm để làm việc
        while (true) {
            $this->comment('Worker is heartbeat: ' . now()->toDateTimeString());
            sleep(5); // Nghỉ 5 giây rồi in tiếp cho đỡ đầy log
        }
    }
}
