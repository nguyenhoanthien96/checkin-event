<?php

namespace Tests\Unit\Traits\Stubs;

use stdClass;

class StaticListenerStub
{
    private static ?stdClass $spy = null;

    public static function setSpy(stdClass $spy): void
    {
        self::$spy = $spy;
    }

    public static function handle(): void
    {
        if (self::$spy) {
            self::$spy->called = true;
        }
    }
}