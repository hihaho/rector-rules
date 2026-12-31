<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\RuntimeCast;
use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\RuntimeEagerLoad;

function converts_despite_declaration_known_at_runtime(): void
{
    $title = RuntimeEagerLoad::query()->first()?->title;
    $title = RuntimeCast::query()->first()?->title;
    // A declaration that PHPStan cannot evaluate must not stop the rest of the file.
    $title = Article::query()->first()?->title;
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\RuntimeCast;
use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\RuntimeEagerLoad;

function converts_despite_declaration_known_at_runtime(): void
{
    $title = RuntimeEagerLoad::query()->first()?->title;
    $title = RuntimeCast::query()->first()?->title;
    // A declaration that PHPStan cannot evaluate must not stop the rest of the file.
    $title = Article::query()->value('title');
}

?>
