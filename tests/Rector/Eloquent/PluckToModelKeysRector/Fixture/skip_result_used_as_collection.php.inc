<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;
use Illuminate\Support\Collection;

/**
 * @param Collection<int, int> $items
 */
function skip_result_used_as_collection(Collection $items): void
{
    $ids = Article::all()->pluck('id');
    $ids = Article::all()->pluck('id')->unique()->all();
    $items->whereIn('id', Article::all()->pluck('id'));
}
