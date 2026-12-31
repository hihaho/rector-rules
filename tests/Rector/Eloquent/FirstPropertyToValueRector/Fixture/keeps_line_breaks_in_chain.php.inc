<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;

function keeps_line_breaks_in_chain(): void
{
    $title = Article::query()
        ->where('active', true)
        ->latest()
        ->first()?->title;

    $title = Article::query()
        ->where('active', true)->first()?->title;

    $title = Article::query()
        ->where('active', true)
        // The newest one
        ->first()?->title;
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;

function keeps_line_breaks_in_chain(): void
{
    $title = Article::query()
        ->where('active', true)
        ->latest()
        ->value('title');

    $title = Article::query()
        ->where('active', true)->value('title');

    $title = Article::query()
        ->where('active', true)
        // The newest one
        ->value('title');
}

?>
