<?php

namespace App\Contracts\Persistence;

use App\Contracts\Observable;

interface ObservableBulkPersistence extends BulkPersistenceInterface, Observable
{
}