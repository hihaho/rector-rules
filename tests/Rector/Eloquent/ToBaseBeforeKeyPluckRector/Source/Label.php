<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source;

use Illuminate\Database\Eloquent\Model;

/** @property int $id */
final class Label extends Model
{
    protected function getIdAttribute(int $id): int
    {
        return $id * 10;
    }
}
