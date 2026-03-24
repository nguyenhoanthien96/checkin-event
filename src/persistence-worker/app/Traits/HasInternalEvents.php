<?php

namespace App\Traits;

use function get_class;
use function spl_object_hash;
use function serialize;
use function is_object;
use function is_array;
use BackedEnum;
use LogicException;

/**
 * @template TEvent of BackedEnum
 */
trait HasInternalEvents
{
    /** @var array<string, array<callable>> */
    private array $listeners = [];

    /** @var bool Chốt an toàn chống đệ quy */
    private bool $isInternalFiring = false;

    private function resolveInternalEventKeys(BackedEnum $event): array
    {
        return [get_class($event), $event->value];
    }

    private function getCallbackId(callable $callback): string
    {
        if (is_object($callback)) {
            return spl_object_hash((object) $callback);
        }
        if (is_array($callback) && isset($callback[0], $callback[1])) {
            $id = is_object($callback[0]) ? spl_object_hash($callback[0]) : $callback[0];
            return "{$id}::{$callback[1]}";
        }
        return serialize($callback);
    }

    /**
     * @param TEvent $event
     */
    public function on(BackedEnum $event, callable $callback): self
    {
        [$class, $value] = $this->resolveInternalEventKeys($event);

        $callbackId = $this->getCallbackId($callback);
        $this->listeners[$class][$value][$callbackId] = $callback;

        return $this;
    }

    /**
     * @param TEvent $event
     */
    protected function fire(BackedEnum $event, ...$args)
    {
        $this->preventNesting($event);

        $this->securely(function () use ($event, $args) {
            $this->dispatchToListeners($event, $args);
        });
    }

    public function forgetInternalEvents()
    {
        $this->listeners = [];
    }

    /** 🛠️ Hàm "Gác cổng": Tách biệt logic kiểm tra */
    private function preventNesting(BackedEnum $event): void
    {
        if ($this->isInternalFiring) {
            throw new LogicException("Event nesting is strictly prohibited: Cannot fire [{$event->value}] during another event.");
        }
    }

    /** 🛠️ Hàm "Bảo an": Tách biệt logic quản lý khóa */
    private function securely(callable $work): void
    {
        $this->isInternalFiring = true;
        try {
            $work();
        } finally {
            $this->isInternalFiring = false;
        }
    }

    /** 🛠️ Hàm "Vận chuyển": Tập trung vào việc loop listeners */
    private function dispatchToListeners(BackedEnum $event, array $args): void
    {
        [$class, $value] = $this->resolveInternalEventKeys($event);

        foreach ($this->listeners[$class][$value] ?? [] as $callback) {
            $callback(...$args);
        }
    }
}