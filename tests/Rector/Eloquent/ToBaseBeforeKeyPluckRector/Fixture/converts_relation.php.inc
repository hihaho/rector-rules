<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @param HasMany<Article, Model> $articles
 */
function converts_relation(HasMany $articles): void
{
    $ids = $articles->pluck('id');
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @param HasMany<Article, Model> $articles
 */
function converts_relation(HasMany $articles): void
{
    $ids = $articles->toBase()->pluck('id');
}

?>
