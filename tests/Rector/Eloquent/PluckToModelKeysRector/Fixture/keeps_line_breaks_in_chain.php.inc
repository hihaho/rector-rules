<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;

function keeps_line_breaks_in_chain(): void
{
    $ids = Article::query()
        ->where('active', true)
        ->get()
        ->pluck('id')
        ->all();

    $ids = Article::query()
        ->where('active', true)
        ->get()->pluck('id')->all();

    $ids = Article::query()
        ->where('active', true)
        ->get()
        // Only the keys
        ->pluck('id')
        ->all();
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;

function keeps_line_breaks_in_chain(): void
{
    $ids = Article::query()
        ->where('active', true)
        ->get()
        ->modelKeys();

    $ids = Article::query()
        ->where('active', true)
        ->get()->modelKeys();

    $ids = Article::query()
        ->where('active', true)
        ->get()
        // Only the keys
        ->modelKeys();
}

?>
