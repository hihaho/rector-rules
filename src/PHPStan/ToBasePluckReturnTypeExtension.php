<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\PHPStan;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\Type;

/**
 * Gives `$query->toBase()->pluck('id')` the integer type that `$query->pluck('id')` has.
 *
 * @internal
 *
 * @see \Hihaho\RectorRules\Tests\PHPStan\ToBasePluckReturnTypeExtensionTest
 */
final class ToBasePluckReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
    public function getClass(): string
    {
        return Builder::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'pluck';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): ?Type
    {
        $toBase = $methodCall->var;
        if (! $toBase instanceof MethodCall && ! $toBase instanceof StaticCall) {
            return null;
        }

        if (! $toBase->name instanceof Identifier || strtolower($toBase->name->toString()) !== 'tobase') {
            return null;
        }

        if ($methodReflection->getDeclaringClass()->getName() !== Builder::class) {
            return null;
        }

        // An unpacked argument can set the column as well as the key.
        if (array_any($methodCall->getArgs(), static fn (Arg $arg): bool => $arg->unpack)) {
            return null;
        }

        $column = $this->findArgument($methodCall, 'column', 0);
        if (! $column instanceof Arg) {
            return null;
        }

        $valueType = new PluckedKeyResolver($scope)->resolve($toBase, $column->value);
        if (! $valueType instanceof Type) {
            return null;
        }

        $key = $this->findArgument($methodCall, 'key', 1);
        $declaredType = $methodReflection->getVariants()[0]->getReturnType();
        $keyType = ! $key instanceof Arg || $scope->getType($key->value)->isNull()->yes()
            ? new IntegerType()
            : $this->resolveKeyType($methodCall, $toBase, $scope) ?? $declaredType->getTemplateType(Collection::class, 'TKey');

        return new GenericObjectType(Collection::class, [$keyType, $valueType]);
    }

    /** The keys come from the base query in both calls, so the Eloquent call knows their type. */
    private function resolveKeyType(MethodCall $pluck, MethodCall|StaticCall $toBase, Scope $scope): ?Type
    {
        $query = $toBase instanceof MethodCall
            ? new MethodCall($toBase->var, $pluck->name, $pluck->args)
            : new StaticCall($toBase->class, $pluck->name, $pluck->args);
        $type = $scope->getType($query);

        return $type->getObjectClassNames() === [Collection::class] ? $type->getTemplateType(Collection::class, 'TKey') : null;
    }

    private function findArgument(MethodCall $call, string $name, int $position): ?Arg
    {
        foreach ($call->getArgs() as $index => $arg) {
            if ($arg->name instanceof Identifier ? $arg->name->toString() === $name : $index === $position) {
                return $arg;
            }
        }

        return null;
    }
}
