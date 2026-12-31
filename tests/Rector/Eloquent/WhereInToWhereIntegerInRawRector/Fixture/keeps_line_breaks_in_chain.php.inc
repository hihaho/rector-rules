<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;

function keeps_line_breaks_in_chain(): void
{
    $articles = Article::query()
        ->where('active', true)
        ->whereIn('id', [1, 2, 3])
        ->get();
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;

function keeps_line_breaks_in_chain(): void
{
    $articles = Article::query()
        ->where('active', true)
        ->whereIntegerInRaw('id', [1, 2, 3])
        ->get();
}

?>
