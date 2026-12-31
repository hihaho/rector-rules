<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source;

use Illuminate\Database\Eloquent\Model;

/** @property string $title */
final class RuntimeCast extends Model
{
    /** @phpstan-ignore constant.notFound, missingType.iterableValue */
    protected $casts = ['title' => \CAST_DEFINED_AT_RUNTIME];
}
