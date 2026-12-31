<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;

/** @property int $id */
final class RuntimeTable extends Model
{
    protected $table = \PREFIX_DEFINED_AT_RUNTIME . 'articles';
}

/** @property int $id */
#[Table(\PREFIX_DEFINED_AT_RUNTIME . 'articles')]
final class RuntimeTableAttribute extends Model {}

/** @property int $id */
#[UseEloquentBuilder(\BUILDER_DEFINED_AT_RUNTIME)]
final class RuntimeBuilder extends Model {}

function converts_despite_declaration_known_at_runtime(): void
{
    $ids = RuntimeTable::query()->pluck('runtime_tables.id');
    $ids = RuntimeTableAttribute::query()->pluck('id');
    $ids = RuntimeBuilder::query()->pluck('id');
    // A declaration that PHPStan cannot evaluate must not stop the rest of the file.
    $ids = RuntimeTable::query()->pluck('id');
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;

/** @property int $id */
final class RuntimeTable extends Model
{
    protected $table = \PREFIX_DEFINED_AT_RUNTIME . 'articles';
}

/** @property int $id */
#[Table(\PREFIX_DEFINED_AT_RUNTIME . 'articles')]
final class RuntimeTableAttribute extends Model {}

/** @property int $id */
#[UseEloquentBuilder(\BUILDER_DEFINED_AT_RUNTIME)]
final class RuntimeBuilder extends Model {}

function converts_despite_declaration_known_at_runtime(): void
{
    $ids = RuntimeTable::query()->pluck('runtime_tables.id');
    $ids = RuntimeTableAttribute::query()->pluck('id');
    $ids = RuntimeBuilder::query()->pluck('id');
    // A declaration that PHPStan cannot evaluate must not stop the rest of the file.
    $ids = RuntimeTable::query()->toBase()->pluck('id');
}

?>
