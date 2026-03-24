<?php
namespace App\Actions;

use App\Contracts\Persistence\ObservableBulkPersistence;
use App\Services\Generators\UserGenerator;
use App\Services\Persistence\BulkDataStream;
use App\Enums\BulkStreamEvent;

class ImportUserAction
{
    public function __construct(
        // Inject Interface máy bơm (MySQL hoặc Redis tùy ní cấu hình)
        protected ObservableBulkPersistence $engine,
        // Inject thằng sản xuất dữ liệu
        protected UserGenerator $generator
    ) {
    }

    public function execute(int $total, int $chunkSize): void
    {
        // 1. "Mở vòi nước": Tạo ra Generator
        $userGenerator = $this->generator->generate($total);

        // 2. "Đóng gói": Biến Generator thành Dòng chảy có tri thức (Metadata)
        $stream = new BulkDataStream(
            generator: $userGenerator,
            total: $total,
            table: 'users',
            chunkSize: $chunkSize
        );

        // 3. "Bơm": Đẩy vào Engine để thực hiện tà thuật Batching
        $this->engine->execute($stream);
    }

    public function onProgress(callable $callback): self
    {
        $this->engine->on(BulkStreamEvent::PULSE, $callback);
        return $this;
    }

    public function onStarted(callable $callback): self
    {
        $this->engine->on(BulkStreamEvent::STARTED, $callback);
        return $this;
    }

    public function onFinished(callable $callback): self
    {
        $this->engine->on(BulkStreamEvent::FINISHED, $callback);
        return $this;
    }
}