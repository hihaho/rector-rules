<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param Builder<Article> $query
 * @param Collection<int, Article> $articles
 */
function converts_renumbered_collection(Builder $query, Collection $articles): void
{
    $ids = $query->get()->pluck('id')->all();
    $ids = Article::all()->pluck('id')->all();
    $ids = $articles->filter()->values()->pluck('id')->all();
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param Builder<Article> $query
 * @param Collection<int, Article> $articles
 */
function converts_renumbered_collection(Builder $query, Collection $articles): void
{
    $ids = $query->get()->modelKeys();
    $ids = Article::all()->modelKeys();
    $ids = $articles->filter()->values()->modelKeys();
}

?>
