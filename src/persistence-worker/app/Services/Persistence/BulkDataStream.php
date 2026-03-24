<?php

namespace App\Services\Persistence;

use IteratorAggregate;
use Traversable;

class BulkDataStream implements IteratorAggregate
{
    public function __construct(
        private iterable $generator,
        private int $total,
        private string $table,
        private int $chunkSize = 5000 // Con số vàng cho 1.0 vCPU
    ) {
    }

    // Giúp đối tượng có thể lặp trực tiếp trong foreach
    public function getIterator(): Traversable
    {
        return $this->generator;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function tableName(): string
    {
        return $this->table;
    }

    public function chunkSize(): int
    {
        return $this->chunkSize;
    }
}