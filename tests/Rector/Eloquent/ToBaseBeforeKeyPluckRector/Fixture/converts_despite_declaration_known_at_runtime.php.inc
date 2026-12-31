<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\RuntimeBuilder;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\RuntimeTable;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\RuntimeTableAttribute;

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

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\RuntimeBuilder;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\RuntimeTable;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\RuntimeTableAttribute;

function converts_despite_declaration_known_at_runtime(): void
{
    $ids = RuntimeTable::query()->pluck('runtime_tables.id');
    $ids = RuntimeTableAttribute::query()->pluck('id');
    $ids = RuntimeBuilder::query()->pluck('id');
    // A declaration that PHPStan cannot evaluate must not stop the rest of the file.
    $ids = RuntimeTable::query()->toBase()->pluck('id');
}

?>
