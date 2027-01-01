<?php

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Fixture;

final class NullsafeDynamicNameNode
{
    public string $name = 'name';

    public function name(): string
    {
        return $this->name;
    }
}

function nested_dynamic_names(NullsafeDynamicNameNode $node, NullsafeDynamicNameNode $other): mixed
{
    return [$node?->{($other?->name)}, $node?->{$other?->name}, $node?->{($other?->name)}()];
}
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Fixture;

final class NullsafeDynamicNameNode
{
    public string $name = 'name';

    public function name(): string
    {
        return $this->name;
    }
}

function nested_dynamic_names(NullsafeDynamicNameNode $node, NullsafeDynamicNameNode $other): mixed
{
    return [$node->{$other->name}, $node->{$other->name}, $node->{$other->name}()];
}
