<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** @property int $id */
final class Token extends Model
{
    use HasUuids;
}
