<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source;

final readonly class Price
{
    /** @param array<string, mixed> $parts */
    public function __construct(
        public string $name,
        public array $parts,
    ) {}
}
