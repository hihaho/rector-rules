<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source;

use Illuminate\Database\Eloquent\Collection;
use Override;

/** @extends Collection<int, Article> */
final class ArticleCollection extends Collection
{
    #[Override]
    public function modelKeys(): array
    {
        return array_reverse(parent::modelKeys());
    }
}
