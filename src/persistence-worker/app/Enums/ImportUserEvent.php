<?php

namespace App\Enums;

enum ImportUserEvent: string
{
    case STARTED = 'import.started';
    case PULSE = 'import.pulse';    // Thay thế cho cả Progress và Warning
    case FINISHED = 'import.finished';
}