<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\ArticleCollection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection as Support;

function skip_unknown_model(Builder $query, QueryBuilder $base, Collection $models, Support $items, ArticleCollection $articles, $unknown): void
{
    $ids = $query->pluck('id')->all();
    $ids = $base->pluck('id')->all();
    $ids = $models->values()->pluck('id')->all();
    $ids = $items->values()->pluck('id')->all();
    $ids = $articles->values()->pluck('id')->all();
    $ids = $unknown->pluck('id')->all();
}
