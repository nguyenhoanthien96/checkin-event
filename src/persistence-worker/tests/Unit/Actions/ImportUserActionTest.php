<?php

namespace Tests\Unit\Actions;

use App\Actions\ImportUserAction;
use App\Enums\ImportUserEvent;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Mockery;

beforeEach(function () {
    DB::spy();
    DB::shouldReceive('table')->with('users')->andReturnSelf();
    DB::shouldReceive('insert')->andReturn(true);
    Carbon::setTestNow(now());
});

// it('should fire started event with correct total when execution begins', function () {
//     // Arrange
//     $action = mock(ImportUserAction::class)->makePartial()->shouldAllowMockingProtectedMethods();
//     $total = 100;

//     // Act
//     $action->execute($total, 50);

//     // Assert
//     // Sử dụng Trait HasInternalEvents để kiểm tra event (giả định hàm fire() dùng Event Laravel)
//     // Nếu fire() là custom logic, ta sẽ mock chính hàm fire.
//     $action->shouldHaveReceived('fire')->with(ImportUserEvent::STARTED, Mockery::any());
// });

it('should insert exactly the total number of users in chunks to the database', function () {
    // Arrange
    $action = new ImportUserAction();
    $total = 100;
    $chunkSize = 30; // 100/30 = 4 batches (30, 30, 30, 10)

    // Act
    $action->execute($total, $chunkSize);

    // Assert
    // Kiểm tra DB nhận đủ 4 lần insert
    DB::shouldHaveReceived('table')->with('users')->times(4);
    DB::shouldHaveReceived('insert')->times(4);
});

it('should fire pulse events with incremental progress for each batch', function () {
    // Arrange
    /** @var ImportUserAction|\Mockery\MockInterface|\Mockery\LegacyMockInterface $action */
    $action = mock(ImportUserAction::class)->makePartial()->shouldAllowMockingProtectedMethods();
    $action->shouldReceive('fire')->byDefault();

    // Act
    $action->execute(10, 5); // 2 batches

    // 🛡️ Assert: Kiểm tra hành vi (Spying)
    // Dùng Mockery::on() để soi vào ruột của DTO
    $expectation = $action->shouldHaveReceived('fire');
    /** @var Mockery\Expectation $expectation */
    $expectation->with(ImportUserEvent::PULSE, Mockery::on(fn($status) => $status->current === 5));
    $expectation->with(ImportUserEvent::PULSE, Mockery::on(fn($status) => $status->current === 10));
});

it('should fire pulse events with incremental progress', function () {
    // 🧱 Arrange & Assert (Hợp đồng ký trước)
    /** @var ImportUserAction|\Mockery\MockInterface|\Mockery\LegacyMockInterface $action */
    $action = mock(ImportUserAction::class)
        ->makePartial()
        ->shouldAllowMockingProtectedMethods();

    // 📜 Hợp đồng (Expectation) dùng cú pháp chuẩn Mockery
    // expects('fire') thay cho expect(fire: ...)
    // 🛡️ CHỐT CHẶN AN TOÀN (The Safety Net)
    // "Mọi cuộc gọi tới fire() mà tao không liệt kê dưới đây thì cứ cho qua thoải mái"
    $action->shouldReceive('fire')->byDefault();
    $action->expects('fire')->with(
        ImportUserEvent::PULSE,
        Mockery::on(fn($status) => $status->current === 5)
    );
    $action->expects('fire')->with(
        ImportUserEvent::PULSE,
        Mockery::on(fn($status) => $status->current === 10)
    );

    // 🚀 Act: Chỉ cần chạy, Pest sẽ tự "siết nợ" nếu hàm fire không được gọi đúng
    $action->execute(10, 5);

// 🛡️ Assert: Không cần làm gì thêm, expects() tự động fail nếu không được gọi
});

// it('should guarantee the lifecycle ends with a finished event containing metrics', function () {
//     // Arrange
//     $action = mock(ImportUserAction::class)->makePartial()->shouldAllowMockingProtectedMethods();

//     // Act
//     $action->execute(10, 10);

//     // Assert
//     $action->shouldHaveReceived('fire')->with(
//         ImportUserEvent::FINISHED,
//         Mockery::on(fn($finished) => $finished->totalProcessed === 10)
//     );
// });