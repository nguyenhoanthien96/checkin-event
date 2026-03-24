<?php
namespace App\Contracts;

use BackedEnum;

interface Observable
{
    public function on(BackedEnum $event, callable $callback): self;
}