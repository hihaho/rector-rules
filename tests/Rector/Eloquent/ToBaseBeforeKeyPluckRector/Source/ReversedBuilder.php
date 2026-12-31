<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** @extends Builder<Model> */
final class ReversedBuilder extends Builder
{
    public function pluck($column, $key = null): Collection
    {
        return parent::pluck($column, $key)->reverse();
    }
}
