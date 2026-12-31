<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;

/** @property int $id */
#[UseEloquentBuilder(\BUILDER_DEFINED_AT_RUNTIME)] // @phpstan-ignore constant.notFound, argument.type
final class RuntimeBuilder extends Model {}
