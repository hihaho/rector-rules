<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;

function keeps_line_breaks_in_chain(): void
{
    $ids = Article::query()
        ->where('active', true)
        ->orderBy('id')
        ->pluck('id');

    $ids = Article::query()
        ->where('active', true)
        ->pluck('id')
        ->all();

    $ids = Article::query()
        ->where('active', true)->pluck('id');

    $ids = Article::query()
        ->where('active', true)
        // Only the published ones
        ->pluck(
            'id',
            'slug',
        );
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;

function keeps_line_breaks_in_chain(): void
{
    $ids = Article::query()
        ->where('active', true)
        ->orderBy('id')
        ->toBase()
        ->pluck('id');

    $ids = Article::query()
        ->where('active', true)
        ->toBase()
        ->pluck('id')
        ->all();

    $ids = Article::query()
        ->where('active', true)->toBase()->pluck('id');

    $ids = Article::query()
        ->where('active', true)
        ->toBase()
        // Only the published ones
        ->pluck(
            'id',
            'slug',
        );
}

?>
