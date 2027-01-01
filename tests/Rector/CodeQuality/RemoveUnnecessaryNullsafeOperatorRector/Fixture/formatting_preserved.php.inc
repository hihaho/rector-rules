<?php

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Source\FormatNode;

function comments_in_chain(FormatNode $node): FormatNode
{
    return $node->step()
        // why this step
        ?->step()
        /* the last one */
        ?->step();
}

function properties_on_own_lines(FormatNode $node): FormatNode
{
    return $node
        ?->next
        ?->next;
}

function first_call_after_a_property(FormatNode $node): FormatNode
{
    return $node->next
        ?->step();
}

function multi_line_arguments(FormatNode $node): FormatNode
{
    return $node?->step(
        'a', // first
        'b',
    );
}

function only_the_first_operator_is_redundant(FormatNode $node): ?FormatNode
{
    return $node
        ?->maybe
        // can be null
        ?->step();
}
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Source\FormatNode;

function comments_in_chain(FormatNode $node): FormatNode
{
    return $node->step()
        // why this step
        ->step()
        /* the last one */
        ->step();
}

function properties_on_own_lines(FormatNode $node): FormatNode
{
    return $node
        ->next
        ->next;
}

function first_call_after_a_property(FormatNode $node): FormatNode
{
    return $node->next
        ->step();
}

function multi_line_arguments(FormatNode $node): FormatNode
{
    return $node->step(
        'a', // first
        'b',
    );
}

function only_the_first_operator_is_redundant(FormatNode $node): ?FormatNode
{
    return $node
        ->maybe
        // can be null
        ?->step();
}
