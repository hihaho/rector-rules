<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @param Builder<Article> $query
 * @param HasMany<Article, Model> $articles
 */
function skip_query(Builder $query, HasMany $articles): void
{
    $ids = $query->pluck('id')->all();
    $ids = $articles->pluck('id')->all();
    $ids = Article::query()->pluck('id')->values()->all();
    $ids = Article::pluck('id')->all();
    $query->whereIn('id', Article::query()->pluck('id'));
}
