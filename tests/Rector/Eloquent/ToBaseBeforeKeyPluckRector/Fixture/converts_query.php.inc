<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article> $query
 */
function converts_query(Builder $query): void
{
    $ids = $query->pluck('id');
    $ids = $query->pluck('id')->all();
    $ids = $query->where('active', true)->orderBy('id')->pluck(Article::ID);
    $ids = $query->pluck('id', 'slug');
    $ids = Article::query()->pluck(column: 'id');
    $ids = Article::pluck('id');
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article> $query
 */
function converts_query(Builder $query): void
{
    $ids = $query->toBase()->pluck('id');
    $ids = $query->toBase()->pluck('id')->all();
    $ids = $query->where('active', true)->orderBy('id')->toBase()->pluck(Article::ID);
    $ids = $query->toBase()->pluck('id', 'slug');
    $ids = Article::query()->toBase()->pluck(column: 'id');
    $ids = Article::query()->toBase()->pluck('id');
}

?>
