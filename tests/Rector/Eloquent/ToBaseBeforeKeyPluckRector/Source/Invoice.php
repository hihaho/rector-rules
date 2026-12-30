<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source;

use Illuminate\Database\Eloquent\Model;

/** @property string $id */
final class Invoice extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['id' => 'string'];
    }
}
