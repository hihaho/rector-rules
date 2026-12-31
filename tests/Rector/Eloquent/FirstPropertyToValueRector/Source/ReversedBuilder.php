<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends Builder<Model>
 */
final class ReversedBuilder extends Builder
{
    public function value($column): mixed
    {
        return [parent::value($column)];
    }
}
