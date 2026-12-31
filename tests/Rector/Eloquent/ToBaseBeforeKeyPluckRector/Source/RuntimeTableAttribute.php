<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/** @property int $id */
#[Table(\PREFIX_DEFINED_AT_RUNTIME . 'articles')] // @phpstan-ignore constant.notFound, binaryOp.invalid
final class RuntimeTableAttribute extends Model {}
