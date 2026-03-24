<?php

namespace Tests\Unit\Actions;

use App\Actions\ImportUserAction;
use App\Contracts\Persistence\ObservableBulkPersistence;
use App\Enums\BulkStreamEvent;
use App\Services\Generators\UserGenerator;
use App\Services\Persistence\BulkDataStream;
use Mockery;

beforeEach(function () {
    $this->engine = Mockery::mock(ObservableBulkPersistence::class);
    $this->generator = Mockery::mock(UserGenerator::class);
    $this->action = new ImportUserAction($this->engine, $this->generator);
});

it('executes the bulk data stream using engine and generator', function () {
    $total = 100;
    $chunkSize = 30;

    // Arrange generator output
    $dummyGenerator = (function () {
        yield ['name' => 'test'];
    })();
    
    $this->generator->shouldReceive('generate')
        ->once()
        ->with($total)
        ->andReturn($dummyGenerator);

    // Arrange engine execution
    $this->engine->shouldReceive('execute')
        ->once()
        ->with(Mockery::on(function ($stream) use ($total, $chunkSize) {
            return $stream instanceof BulkDataStream
                && $stream->total() === $total
                && $stream->chunkSize() === $chunkSize
                && $stream->tableName() === 'users';
        }));

    // Act
    $this->action->execute($total, $chunkSize);
});

it('can register onStarted callback to engine', function () {
    $callback = fn() => 'started';
    $this->engine->shouldReceive('on')
        ->once()
        ->with(BulkStreamEvent::STARTED, $callback);

    $result = $this->action->onStarted($callback);

    expect($result)->toBe($this->action);
});

it('can register onProgress callback to engine', function () {
    $callback = fn() => 'progress';
    $this->engine->shouldReceive('on')
        ->once()
        ->with(BulkStreamEvent::PULSE, $callback);

    $result = $this->action->onProgress($callback);

    expect($result)->toBe($this->action);
});

it('can register onFinished callback to engine', function () {
    $callback = fn() => 'finished';
    $this->engine->shouldReceive('on')
        ->once()
        ->with(BulkStreamEvent::FINISHED, $callback);

    $result = $this->action->onFinished($callback);

    expect($result)->toBe($this->action);
});