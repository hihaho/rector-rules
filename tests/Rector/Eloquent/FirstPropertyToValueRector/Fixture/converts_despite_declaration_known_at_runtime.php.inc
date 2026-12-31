<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Illuminate\Database\Eloquent\Model;

/** @property string $title */
final class RuntimeEagerLoad extends Model
{
    protected $with = [\RELATION_DEFINED_AT_RUNTIME];
}

/** @property string $title */
final class RuntimeCast extends Model
{
    protected $casts = ['title' => \CAST_DEFINED_AT_RUNTIME];
}

/** @property string $title */
final class ReadableArticle extends Model {}

function converts_despite_declaration_known_at_runtime(): void
{
    $title = RuntimeEagerLoad::query()->first()?->title;
    $title = RuntimeCast::query()->first()?->title;
    // A declaration that PHPStan cannot evaluate must not stop the rest of the file.
    $title = ReadableArticle::query()->first()?->title;
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Illuminate\Database\Eloquent\Model;

/** @property string $title */
final class RuntimeEagerLoad extends Model
{
    protected $with = [\RELATION_DEFINED_AT_RUNTIME];
}

/** @property string $title */
final class RuntimeCast extends Model
{
    protected $casts = ['title' => \CAST_DEFINED_AT_RUNTIME];
}

/** @property string $title */
final class ReadableArticle extends Model {}

function converts_despite_declaration_known_at_runtime(): void
{
    $title = RuntimeEagerLoad::query()->first()?->title;
    $title = RuntimeCast::query()->first()?->title;
    // A declaration that PHPStan cannot evaluate must not stop the rest of the file.
    $title = ReadableArticle::query()->value('title');
}

?>
