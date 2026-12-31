<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;

/** @property int $id */
#[UseEloquentBuilder(ReversedBuilder::class)]
final class BuilderFromAttribute extends Model {}
