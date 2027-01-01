<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\FixtureWithWhereIn;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param Builder<Article> $query
 * @param Collection<int, Article> $articles
 */
function converts_plucked_keys_in_where_in(Builder $query, Collection $articles): void
{
    $query->whereIn('id', $articles->pluck('id'));
    $query->whereNotIn('id', $articles->pluck('id'));
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\FixtureWithWhereIn;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param Builder<Article> $query
 * @param Collection<int, Article> $articles
 */
function converts_plucked_keys_in_where_in(Builder $query, Collection $articles): void
{
    $query->whereIntegerInRaw('id', $articles->modelKeys());
    $query->whereNotIn('id', $articles->modelKeys());
}

?>
