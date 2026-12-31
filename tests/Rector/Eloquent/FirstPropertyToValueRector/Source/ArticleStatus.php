<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source;

enum ArticleStatus: string
{
    case Draft = 'draft';
}
