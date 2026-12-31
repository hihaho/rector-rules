<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param Collection<int, Article> $articles
 */
function skip_collection_with_unknown_keys(Collection $articles): void
{
    $ids = $articles->pluck('id')->all();
    $ids = $articles->pluck('id')->values()->all();
    $ids = $articles->filter()->pluck('id')->all();
    $ids = array_reverse($articles->pluck('id')->all(), true);
}
