<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @param HasMany<Article, Model> $articles
 * @param list<int> $ids
 */
function converts_relation(HasMany $articles, array $ids): void
{
    $articles->whereIn('id', $ids);
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @param HasMany<Article, Model> $articles
 * @param list<int> $ids
 */
function converts_relation(HasMany $articles, array $ids): void
{
    $articles->whereIntegerInRaw('id', $ids);
}

?>
