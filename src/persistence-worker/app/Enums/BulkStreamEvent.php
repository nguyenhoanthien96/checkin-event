<?php

namespace App\Enums;

enum BulkStreamEvent: string
{
    case STARTED = 'started';
    case PULSE = 'pulse';
    case FINISHED = 'finished';
}