<?php

namespace Tests\Unit\Traits\Stubs;

enum TestEvent: string
{
    case START = 'start';
    case PULSE = 'pulse';
    case FINISHED = 'finished';
}