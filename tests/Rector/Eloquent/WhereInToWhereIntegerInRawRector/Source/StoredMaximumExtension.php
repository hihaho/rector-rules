<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source;

use Illuminate\Database\Eloquent\Builder;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;

/**
 * Stand-in for phpstan-laravel, which types max() with the column type it reads
 * from the migrations.
 *
 * @internal test double
 */
final class StoredMaximumExtension implements DynamicMethodReturnTypeExtension
{
    public function getClass(): string
    {
        return Builder::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'max';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): ?Type
    {
        $column = $methodCall->getArgs()[0]->value ?? null;

        return match ($column instanceof String_ ? $column->value : null) {
            // Cast to int by the model, but stored as text.
            'imported_id' => new StringType(),
            default => null,
        };
    }
}
