<?php

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Fixture;

final class NullsafeFormatNode
{
    public NullsafeFormatNode $next;

    public ?NullsafeFormatNode $maybe = null;

    public function step(mixed ...$arguments): self
    {
        return $this;
    }
}

function comments_in_chain(NullsafeFormatNode $node): NullsafeFormatNode
{
    return $node->step()
        // why this step
        ?->step()
        /* the last one */
        ?->step();
}

function properties_on_own_lines(NullsafeFormatNode $node): NullsafeFormatNode
{
    return $node
        ?->next
        ?->next;
}

function first_call_after_a_property(NullsafeFormatNode $node): NullsafeFormatNode
{
    return $node->next
        ?->step();
}

function multi_line_arguments(NullsafeFormatNode $node): NullsafeFormatNode
{
    return $node?->step(
        'a', // first
        'b',
    );
}

function only_the_first_operator_is_redundant(NullsafeFormatNode $node): ?NullsafeFormatNode
{
    return $node
        ?->maybe
        // can be null
        ?->step();
}
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Fixture;

final class NullsafeFormatNode
{
    public NullsafeFormatNode $next;

    public ?NullsafeFormatNode $maybe = null;

    public function step(mixed ...$arguments): self
    {
        return $this;
    }
}

function comments_in_chain(NullsafeFormatNode $node): NullsafeFormatNode
{
    return $node->step()
        // why this step
        ->step()
        /* the last one */
        ->step();
}

function properties_on_own_lines(NullsafeFormatNode $node): NullsafeFormatNode
{
    return $node
        ->next
        ->next;
}

function first_call_after_a_property(NullsafeFormatNode $node): NullsafeFormatNode
{
    return $node->next
        ->step();
}

function multi_line_arguments(NullsafeFormatNode $node): NullsafeFormatNode
{
    return $node->step(
        'a', // first
        'b',
    );
}

function only_the_first_operator_is_redundant(NullsafeFormatNode $node): ?NullsafeFormatNode
{
    return $node
        ->maybe
        // can be null
        ?->step();
}
