<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;

/**
 * @param list<int> $ids
 */
function converts_static_model_call(array $ids): void
{
    Article::whereIn('id', $ids)->get();
    Article::query()->whereIn('id', $ids);
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;

/**
 * @param list<int> $ids
 */
function converts_static_model_call(array $ids): void
{
    Article::whereIntegerInRaw('id', $ids)->get();
    Article::query()->whereIntegerInRaw('id', $ids);
}

?>
