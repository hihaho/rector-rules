<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\PHPStan;

use Illuminate\Support\Collection;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\DynamicStaticMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\Type;

/**
 * Gives `pluck('id')` on an Eloquent query, a relation or a model the integer type of the key.
 *
 * @internal
 *
 * @see \Hihaho\RectorRules\Tests\PHPStan\PluckReturnTypeExtensionTest
 */
final readonly class PluckReturnTypeExtension implements DynamicMethodReturnTypeExtension, DynamicStaticMethodReturnTypeExtension
{
    /** @param class-string $class */
    public function __construct(
        private string $class,
    ) {}

    public function getClass(): string
    {
        return $this->class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'pluck';
    }

    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        return $this->isMethodSupported($methodReflection);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): ?Type
    {
        return $this->resolveType($methodCall, $methodCall->var, $scope);
    }

    public function getTypeFromStaticMethodCall(MethodReflection $methodReflection, StaticCall $methodCall, Scope $scope): ?Type
    {
        return $this->resolveType($methodCall, $methodCall->class, $scope);
    }

    private function resolveType(MethodCall|StaticCall $pluck, Expr|Name $query, Scope $scope): ?Type
    {
        $resolver = new PluckedKeyResolver($scope);

        // PHPStan combines this type with the one from phpstan-laravel, which knows the type of
        // the key column. A less precise key type here would make the combined type worse.
        if (! $resolver->numbersValues($pluck)) {
            return null;
        }

        $valueType = $resolver->resolve($pluck, $query);

        return $valueType instanceof Type
            ? new GenericObjectType(Collection::class, [new IntegerType(), $valueType])
            : null;
    }
}
