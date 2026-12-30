<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;

function skip_keyed_pluck(): void
{
    $ids = Article::all()->pluck('id', 'slug')->all();
    $ids = Article::all()->pluck('id', 'slug')->values()->all();
}
