<?php

namespace Tests\Unit\Traits;

use stdClass;
use Throwable;
use Exception;
use ReflectionClass;
use LogicException;
use RuntimeException;
use App\Traits\HasInternalEvents;
use Tests\Unit\Traits\Stubs\TestDTO;
use Tests\Unit\Traits\Stubs\TestEvent;
use Tests\Unit\Traits\Stubs\AnotherTestEvent;
use Tests\Unit\Traits\Stubs\StaticListenerStub;

function triggerStaticSpy(): void
{
    StaticListenerStub::handle();
}

describe('Trait: HasInternalEvents', function () {
    dataset('eventPayloads', [
        'Traditional Array' => [['user_id' => 1]],
        'Professional DTO' => [new TestDTO(1, 'Elite Architect')],
        'Raw Scalar' => ['Simple String Message'],
    ]);

    dataset('lifecycleSequences', [
        'Basic Lifecycle' => [[TestEvent::START, TestEvent::FINISHED]],
        'Complete Lifecycle' => [[TestEvent::START, TestEvent::PULSE, TestEvent::FINISHED]],
    ]);

    dataset('callableTypes', function () {
        yield 'Closure (Arrow Function)' => [
            fn($spy) => fn() => $spy->called = true
        ];

        yield 'Invokable Object' => [
            fn($spy) => new class ($spy) {
            public function __construct(private $spy)
                {
                }
                public function __invoke()
                {
                    $this->spy->called = true;
                }
                }
        ];

        yield 'Array Callable (Instance Method)' => [
            fn($spy) => [
                new class ($spy) {
            public function __construct(private $spy)
                {
                }
                public function handle()
                {
                    $this->spy->called = true;
                }
                    },
                    'handle'
                ]
        ];

        yield 'Static Method Callable' => [
            function ($spy) {
                StaticListenerStub::setSpy($spy);
                return [StaticListenerStub::class, 'handle'];
            }
        ];

        yield 'Global Function String' => [
            function ($spy) {
                // 1. Kết nối Spy với trạm thu tĩnh
                StaticListenerStub::setSpy($spy);

                // 2. Trả về tên hàm global để Trait gọi thông qua chuỗi
                return __NAMESPACE__ . '\triggerStaticSpy';
            }
        ];
    });

    describe('Happy Paths: The Success Promise', function () {
        it('should execute the callback and pass the payload when the correct Enum event is fired', function (mixed $payload) {
            // Arrange
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;

                public function run($data)
                {
                    $this->fire(TestEvent::START, $data);
                }
            };
            $spy = new stdClass();
            $spy->receivedData = null;

            // Act
            $action->on(TestEvent::START, function ($data) use ($spy) {
                $spy->receivedData = $data;
            });
            $action->run($payload);

            // Assert
            expect($spy->receivedData)->toBe($payload);
        })->with('eventPayloads');

        it('should trigger all registered listeners in the order they were registered', function () {
            // Arrange
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;

                public function run()
                {
                    $this->fire(TestEvent::START);
                }
            };
            $spy = new stdClass();
            $spy->history = [];

            // Act
            $action->on(TestEvent::START, fn() => $spy->history[] = 'first');
            $action->on(TestEvent::START, fn() => $spy->history[] = 'second');
            $action->run();

            // Assert
            expect($spy->history)->toBe(['first', 'second']);
        });

        it('should fire business events in the correct lifecycle sequence', function (array $sequence) {
            // Arrange: Tập trung vào logic bắn tin của Action
            $action = new class {
                use HasInternalEvents;
                public function executeSequence(array $steps)
                {
                    foreach ($steps as $s) {
                        $this->fire($s);
                    }
                }
            };
            $spy = new stdClass();
            $spy->history = [];

            foreach ($sequence as $event) {
                $action->on($event, fn() => $spy->history[] = $event);
            }

            // Act
            $action->executeSequence($sequence);

            // Assert: Cam kết về Nghiệp vụ (The Node)
            expect($spy->history)->toBe($sequence);
        })->with('lifecycleSequences');

        it('should only trigger listeners for the specific event fired, ensuring channel isolation', function () {
            // 1. Arrange: Đăng ký cho 2 loại sự kiện khác nhau
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function runOnlyStarted()
                {
                    $this->fire(TestEvent::START);
                }
            };
            $spy = new stdClass();
            $spy->startedCalled = 0;
            $spy->finishedCalled = 0;

            $action->on(TestEvent::START, fn() => $spy->startedCalled++);
            $action->on(TestEvent::FINISHED, fn() => $spy->finishedCalled++);

            // 2. Act: Chỉ bắn START
            $action->runOnlyStarted();

            // 3. Assert: Siết nợ tính cô lập (Lens 1)
            expect($spy->startedCalled)->toBe(1)
                ->and($spy->finishedCalled)->toBe(0); // FINISHED không được phép chảy
        });

        it('should ensure the transport layer never tampers with the original business cargo', function () {
            // 1. Arrange: Chuẩn bị một DTO bất biến
            $payload = new TestDTO(id: 1, name: 'Original');
            $expectedVars = get_object_vars($payload); // Chụp ảnh hiện trường lúc đầu

            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run($p)
                {
                    $this->fire(TestEvent::START, $p);
                }
            };

            $capturedPayload = null;
            $action->on(TestEvent::START, function ($data) use (&$capturedPayload) {
                $capturedPayload = $data;
            });

            // 2. Act
            $action->run($payload);

            // 3. Assert: Kiểm tra tính nguyên bản (Lens 2)
            expect($capturedPayload)->toBe($payload) // So sánh tham chiếu object
                ->and(get_object_vars($capturedPayload))->toBe($expectedVars) // Kiểm tra tính nguyên bản của ID
                ->and($capturedPayload->id)->toBe(1)
                ->and($capturedPayload->name)->toBe('Original');
        });

        it('should handle multiple event fires with correct sequential payloads', function () {
            // 1. Arrange: Chuẩn bị cho việc bắn liên tiếp
            $spy = new stdClass();
            $spy->receivedPayloads = [];
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function pulse($data)
                {
                    $this->fire(TestEvent::PULSE, $data);
                }
            };

            $action->on(TestEvent::PULSE, fn($data) => $spy->receivedPayloads[] = $data);

            // 2. Act: Bắn 2 lần với 2 payload khác nhau
            $action->pulse('first-pulse');
            $action->pulse('second-pulse');

            // 3. Assert: Tính tái sử dụng - Nhận đủ và đúng thứ tự
            expect($spy->receivedPayloads)->toBe(['first-pulse', 'second-pulse']);
        });

        it('should preserve the full context of the business event when multiple data points are transmitted across the wire', function () {
            // 1. Arrange: Chuẩn bị một vòi nước chờ nhận nhiều "luồng" dữ liệu
            $spy = new stdClass();
            $spy->received = [];

            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run()
                {
                    // Bắn event với 3 tham số khác nhau
                    $this->fire(TestEvent::START, 'arg1', 'arg2', 'arg3');
                }
            };

            // 2. Act: Listener nhận 3 tham số (Unpacking)
            $action->on(TestEvent::START, function (...$args) use ($spy) {
                $spy->received = $args;
            });

            $action->run();

            // 3. Assert: Kiểm tra tính vẹn toàn của "chiếc lưới" ...$args
            expect($spy->received)->toBe(['arg1', 'arg2', 'arg3']);
        });

        it('should remain stable and execute successfully even when no listeners are registered', function () {
            // 1. Arrange: Một Action đơn độc, không có ai lắng nghe
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run()
                {
                    $this->fire(TestEvent::START);
                }
            };

            // 2. Act & 3. Assert: Chạy mà không nổ lỗi là một thành công (Happy Path)
            expect(fn() => $action->run())->not->toThrow(Throwable::class);
        });

        it('should broadcast the exact same payload to all registered listeners', function () {
            // 1. Arrange: Đăng ký nhiều listener cho cùng một sự kiện
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run($data)
                {
                    $this->fire(TestEvent::START, $data);
                }
            };

            $spy = new stdClass();
            $spy->results = [];
            $payload = ['id' => 123];

            $action->on(TestEvent::START, fn($data) => $spy->results[] = $data);
            $action->on(TestEvent::START, fn($data) => $spy->results[] = $data);
            $action->on(TestEvent::START, fn($data) => $spy->results[] = $data);

            // 2. Act: Bắn 1 lần duy nhất
            $action->run($payload);

            // 3. Assert: Cả 3 listener đều phải nhận được đúng payload đó
            expect($spy->results)->toHaveCount(3)
                ->and($spy->results[0])->toBe($payload)
                ->and($spy->results[1])->toBe($payload)
                ->and($spy->results[2])->toBe($payload);
        });

        it('should allow listeners to access the up-to-date state of the host object when fired', function () {
            // 1. Arrange: Action có trạng thái thay đổi
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public string $status = 'pending';
                public function complete()
                {
                    $this->status = 'completed'; // Thay đổi trạng thái trước khi bắn tin
                    $this->fire(TestEvent::FINISHED);
                }
            };
            $spy = new stdClass();
            $spy->capturedStatus = '';

            // 2. Act: Listener kiểm tra trạng thái của Host
            $action->on(TestEvent::FINISHED, function () use ($action, $spy) {
                $spy->capturedStatus = $action->status;
            });
            $action->complete();

            // 3. Assert: Phải thấy được trạng thái 'completed'
            expect($spy->capturedStatus)->toBe('completed');
        });
    });

    describe('Edge Cases: Infrastructure & Boundary Resilience', function () {
        it('should not throw any exception when firing an event with zero listeners', function () {
            // Arrange
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run()
                {
                    $this->fire(TestEvent::START);
                }
            };

            // Act & Assert: Phải sống sót (Silent Fail)
            expect(fn() => $action->run())->not->toThrow(Throwable::class);
        });

        it('should ensure events from one instance do not trigger listeners of another instance', function () {
            // 1. Arrange: Tạo 2 instance riêng biệt của cùng một Class
            $actionA = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run()
                {
                    $this->fire(TestEvent::START);
                }
            };
            $actionB = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run()
                {
                    $this->fire(TestEvent::START);
                }
            };

            $spyA = new stdClass();
            $spyA->called = false;
            $spyB = new stdClass();
            $spyB->called = false;

            // Instance A chỉ nghe A, Instance B chỉ nghe B
            $actionA->on(TestEvent::START, fn() => $spyA->called = true);
            $actionB->on(TestEvent::START, fn() => $spyB->called = true);

            // 2. Act: Chỉ cho A chạy
            $actionA->run();

            // 3. Assert: A phải kêu, B phải im lặng (Horizontal Isolation)
            expect($spyA->called)->toBeTrue()
                ->and($spyB->called)->toBeFalse();
        });

        it('should clear all registered listeners when forgetInternalEvents is called to prevent memory leaks', function () {
            // Arrange: Chống "Rủi ro Ốc đảo" trong tiến trình chạy dài
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run()
                {
                    $this->fire(TestEvent::START);
                }
            };
            $count = 0;
            $action->on(TestEvent::START, function () use (&$count) {
                $count++;
            });

            // Act
            $action->run(); // Lần 1
            $action->forgetInternalEvents(); // Dọn dẹp hiện trường
            $action->run(); // Lần 2

            // Assert: Sổ cái không được tăng lên 2
            expect($count)->toBe(1);
        });

        it('should enforces encapsulation by keeping the fire method protected', function () {
            // Arrange: Dùng Reflection để kiểm tra "Móng nhà"
            $reflection = new ReflectionClass(new class {
                use HasInternalEvents;
            });
            $method = $reflection->getMethod('fire');

            // Assert: Không được để Public cái nút kích hoạt này
            expect($method->isProtected())->toBeTrue();
        });

        it('should support various PHP callables as listeners', function (callable $setupListener) {
            // 1. Arrange: Chuẩn bị Spy và Listener từ dataset
            $spy = new stdClass();
            $spy->called = false;
            $listener = $setupListener($spy);

            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run()
                {
                    $this->fire(TestEvent::START);
                }
            };

            // 2. Act: Đăng ký và kích hoạt
            $action->on(TestEvent::START, $listener);
            $action->run();

            // 3. Assert: Cam kết tính đa hình tuyệt đối
            expect($spy->called)->toBeTrue();
        })->with('callableTypes');

        it('should provide a fluent interface for chainable listener registration', function () {
            // 1. Arrange: Chuẩn bị đối tượng sử dụng Trait
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
            };

            // 2. Act: Đăng ký liên tiếp (Chaining)
            $result = $action
                ->on(TestEvent::START, fn() => null)
                ->on(TestEvent::FINISHED, fn() => null);

            // 3. Assert: Phải trả về chính instance đó để chứng minh tính Fluent
            expect($result)->toBe($action);
        });

        it('should prevent redundant executions by deduplicating identical listeners', function () {
            // 1. Arrange: Chuẩn bị một listener duy nhất
            $spy = new stdClass();
            $spy->calls = 0;
            $callback = function () use ($spy) {
                $spy->calls++;
            };

            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run()
                {
                    $this->fire(TestEvent::START);
                }
            };

            // 2. Act: Đăng ký cùng 1 callback 3 lần cho cùng 1 event
            $action->on(TestEvent::START, $callback)
                ->on(TestEvent::START, $callback)
                ->on(TestEvent::START, $callback);

            $action->run();

            // 3. Assert: Chỉ được phép chạy 1 lần duy nhất
            expect($spy->calls)->toBe(1); // Cam kết về Hiệu năng (Efficiency)
        });

        it('should correctly channel events from different Enum classes without collision', function () {
            // 1. Arrange: Hai Enum khác nhau có cùng giá trị 'START'
            // Giả sử có thêm AnotherEvent::START (value: 'start')
            $action = new class {
                /** @use HasInternalEvents<TestEvent|AnotherTestEvent> */
                use HasInternalEvents;
                public function run($e)
                {
                    $this->fire($e);
                }
            };

            $spy = new stdClass();
            $spy->testEventCalled = 0;
            $spy->anotherEventCalled = 0;

            $action->on(TestEvent::START, fn() => $spy->testEventCalled++);
            $action->on(AnotherTestEvent::START, fn() => $spy->anotherEventCalled++);

            // 2. Act: Chỉ bắn sự kiện của AnotherEvent
            $action->run(AnotherTestEvent::START);

            // 3. Assert: Chỉ vòi nước của AnotherEvent được chảy nhờ logic resolveInternalEventKeys
            expect($spy->testEventCalled)->toBe(0)
                ->and($spy->anotherEventCalled)->toBe(1);
        });
    });

    describe('Sad Path: Exceptions & Fault Tolerance', function () {
        it('should propagate exceptions from listeners to the host to avoid false success', function () {
            // Arrange
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run()
                {
                    $this->fire(TestEvent::START);
                }
            };
            $action->on(TestEvent::START, function () {
                throw new Exception('Listener Failed');
            });

            // Act & Assert: Lỗi phải nổi lên để ta biết mà xử lý
            expect(fn() => $action->run())->toThrow('Listener Failed');
        });

        it('should prevent nested event firing to preserve lifecycle integrity', function () {
            // 1. Arrange: Thiết lập một bẫy đệ quy
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function triggerStart()
                {
                    $this->fire(TestEvent::START);
                }
                public function triggerPulse()
                {
                    $this->fire(TestEvent::PULSE);
                }
            };

            // Khi START được bắn, cố tình gọi PULSE ngay lập tức (Nesting)
            $action->on(TestEvent::START, function () use ($action) {
                $action->triggerPulse();
            });

            // 2. Act & 3. Assert: Phải ném ra lỗi Logic thay vì chết lặng
            expect(fn() => $action->triggerStart())
                ->toThrow(LogicException::class, 'Event nesting is strictly prohibited');
        });

        it('should release the internal firing lock even when a listener throws an exception', function () {
            // 1. Arrange: Listener ném lỗi làm "vỡ ống dẫn"
            $action = new class {
                /** @use HasInternalEvents<TestEvent> */
                use HasInternalEvents;
                public function run()
                {
                    $this->fire(TestEvent::START);
                }
            };

            $action->on(TestEvent::START, function () {
                throw new RuntimeException('Listener Crashed');
            });

            // 2. Act: Thực thi lần 1 và bắt lỗi
            try {
                $action->run();
            } catch (RuntimeException) {
                // Lỗi đã được bắn ra, giờ là lúc kiểm tra tính "tự chữa lành"
            }

            // 3. Assert: Lần chạy thứ 2 không được ném LogicException (Nesting),
            // mà phải tiếp tục ném RuntimeException từ listener.
            // Điều này chứng minh cái khóa đã được mở thành công.
            expect(fn() => $action->run())->toThrow(RuntimeException::class, 'Listener Crashed');
        });
    });
});