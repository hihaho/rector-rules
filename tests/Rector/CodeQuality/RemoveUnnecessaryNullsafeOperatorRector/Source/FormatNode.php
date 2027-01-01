<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Source;

final class FormatNode
{
    public self $next;

    public ?self $maybe = null;

    public function step(mixed ...$arguments): self
    {
        return $this;
    }
}
