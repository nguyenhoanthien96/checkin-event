<?php

namespace Tests\Unit\Traits\Stubs;

enum AnotherTestEvent: string
{
    case START = 'start';
    case PULSE = 'pulse';
    case FINISHED = 'finished';
}