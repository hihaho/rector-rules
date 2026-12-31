<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source;

use Illuminate\Database\Eloquent\Model;

/** @property string $title */
final class RuntimeEagerLoad extends Model
{
    /** @phpstan-ignore constant.notFound, missingType.iterableValue */
    protected $with = [\RELATION_DEFINED_AT_RUNTIME];
}
