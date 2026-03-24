<?php

namespace App\Contracts\Persistence;

use App\Services\Persistence\BulkDataStream;

interface BulkPersistenceInterface
{
    /**
     * @param BulkDataStream $dataStream Dòng chảy dữ liệu đã được đóng gói Metadata
     */
    public function execute(BulkDataStream $dataStream): void;
}