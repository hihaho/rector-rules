<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source;

use Illuminate\Database\Eloquent\Model;

/** @property int $id */
final class BuilderFromProperty extends Model
{
    protected static string $builder = ReversedBuilder::class;
}
