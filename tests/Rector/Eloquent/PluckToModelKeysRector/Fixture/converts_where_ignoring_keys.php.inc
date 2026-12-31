<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * @param Builder<Article> $query
 * @param Collection<int, Article> $articles
 */
function converts_where_ignoring_keys(Builder $query, QueryBuilder $base, Collection $articles): void
{
    $query->whereIn('id', $articles->pluck('id'));
    $query->whereIn('id', $articles->pluck('id')->all());
    $query->whereIn('id', $articles->pluck('id')->values());
    $query->whereIn('id', $articles->pluck('id')->values()->all());
    $query->orWhereNotIn('id', $articles->pluck('id'));
    $query->orWhereNotIn('id', $articles->pluck('id')->all());
    $query->orWhereNotIn('id', $articles->pluck('id')->values());
    $query->orWhereNotIn('id', $articles->pluck('id')->values()->all());
    $query->whereKey($articles->pluck('id'));
    $base->whereIn('id', $articles->pluck('id'));
    Article::whereIn('id', $articles->pluck('id'));
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * @param Builder<Article> $query
 * @param Collection<int, Article> $articles
 */
function converts_where_ignoring_keys(Builder $query, QueryBuilder $base, Collection $articles): void
{
    $query->whereIn('id', $articles->modelKeys());
    $query->whereIn('id', $articles->modelKeys());
    $query->whereIn('id', $articles->modelKeys());
    $query->whereIn('id', $articles->modelKeys());
    $query->orWhereNotIn('id', $articles->modelKeys());
    $query->orWhereNotIn('id', $articles->modelKeys());
    $query->orWhereNotIn('id', $articles->modelKeys());
    $query->orWhereNotIn('id', $articles->modelKeys());
    $query->whereKey($articles->modelKeys());
    $base->whereIn('id', $articles->modelKeys());
    Article::whereIn('id', $articles->modelKeys());
}

?>
