<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\CodeQuality\Support;

use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;

/**
 * Finds an assertion on a count, such as `Event::assertDispatchedTimes($event, 1)`.
 * The count is what the test checks, so it stays even when it equals the default.
 *
 * @internal
 */
final class CountAssertion
{
    public function matches(CallLike $node): bool
    {
        return ($node instanceof MethodCall || $node instanceof StaticCall)
            && $node->name instanceof Identifier
            && preg_match('/^assert\w*Times$/', $node->name->toString()) === 1;
    }
}
