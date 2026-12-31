<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source;

use Illuminate\Database\Eloquent\Model;

/** @property int $id */
final class RuntimeTable extends Model
{
    /** @phpstan-ignore constant.notFound, binaryOp.invalid */
    protected $table = \PREFIX_DEFINED_AT_RUNTIME . 'articles';
}
