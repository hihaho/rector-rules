<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param Collection<int, Article> $articles
 */
function converts_function_ignoring_keys(Collection $articles): void
{
    $found = in_array(1, $articles->pluck('id')->all(), true);
    $list = implode(',', $articles->pluck('id')->toArray());
    $ids = array_values($articles->pluck('id')->all());
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param Collection<int, Article> $articles
 */
function converts_function_ignoring_keys(Collection $articles): void
{
    $found = in_array(1, $articles->modelKeys(), true);
    $list = implode(',', $articles->modelKeys());
    $ids = array_values($articles->modelKeys());
}

?>
