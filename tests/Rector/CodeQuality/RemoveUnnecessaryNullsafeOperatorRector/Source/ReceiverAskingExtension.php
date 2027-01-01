<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Source;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ExpressionTypeResolverExtension;
use PHPStan\Type\Type;

/**
 * Stand-in for phpstan-laravel, which asks for the type of every property receiver. PHPStan
 * treats that receiver as non-null at that moment, and the scope remembers the answer.
 *
 * @internal test double
 */
final class ReceiverAskingExtension implements ExpressionTypeResolverExtension
{
    public function getType(Expr $expr, Scope $scope): ?Type
    {
        if ($expr instanceof NullsafePropertyFetch || $expr instanceof NullsafeMethodCall) {
            $scope->getType($expr->var);
            $scope->getNativeType($expr->var);
        }

        return null;
    }
}
