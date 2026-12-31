<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Page;

function converts_qualified_key(): void
{
    $ids = Article::query()->pluck('articles.id');
    $ids = Page::query()->pluck('site_pages.id');
    $ids = Page::query()->pluck('pages.id');
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Page;

function converts_qualified_key(): void
{
    $ids = Article::query()->toBase()->pluck('articles.id');
    $ids = Page::query()->toBase()->pluck('site_pages.id');
    $ids = Page::query()->pluck('pages.id');
}

?>
