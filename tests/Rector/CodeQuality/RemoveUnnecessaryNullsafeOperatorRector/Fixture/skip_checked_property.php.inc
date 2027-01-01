<?php

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Source\ArticleResource;

function skip_checked_property(ArticleResource $resource): mixed
{
    if ($resource->maybePoster === null) {
        return null;
    }

    return $resource->maybePoster?->original;
}
