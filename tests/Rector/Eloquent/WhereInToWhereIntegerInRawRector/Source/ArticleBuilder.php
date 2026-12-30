<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source;

use Illuminate\Database\Eloquent\Builder;

/** @extends Builder<Article> */
final class ArticleBuilder extends Builder
{
    /** @param array<int> $values */
    public function whereIn(string $column, array $values): static
    {
        $this->query->distinct()->whereIn($column, $values);

        return $this;
    }
}
