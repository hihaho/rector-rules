<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\CodeQuality\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use Rector\NodeNameResolver\NodeNameResolver;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\PhpParser\Node\Value\ValueResolver;

/**
 * Finds a constant that PHP itself defines (`true`, `false`, `null`, `COUNT_NORMAL`,
 * `DateTimeZone::ALL`), which
 * {@see \Hihaho\RectorRules\Rector\CodeQuality\RemoveDefaultValuedArgumentRector}
 * may treat as a literal. A constant defined in the project or a vendor package is
 * not one: the call names it on purpose, and its value can change after the rule ran,
 * so dropping the argument would stop the call from following that change.
 *
 * `self::`, `static::` and `parent::` always point into the class being refactored, and
 * a constant that cannot be resolved is treated as defined in code.
 *
 * @internal
 */
final readonly class BuiltinConstant
{
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private NodeNameResolver $nodeNameResolver,
        private ValueResolver $valueResolver,
    ) {}

    public function isBuiltin(Expr $value): bool
    {
        if ($value instanceof ConstFetch) {
            return $this->isBuiltinGlobalConstant($value);
        }

        return $value instanceof ClassConstFetch && $this->isBuiltinClassConstant($value);
    }

    private function isBuiltinGlobalConstant(ConstFetch $constFetch): bool
    {
        if ($this->valueResolver->isTrueOrFalse($constFetch) || $this->valueResolver->isNull($constFetch)) {
            return true;
        }

        $scope = $constFetch->getAttribute(AttributeKey::SCOPE);
        $namespaceAnswerer = $scope instanceof Scope ? $scope : null;
        if (! $this->reflectionProvider->hasConstant($constFetch->name, $namespaceAnswerer)) {
            return false;
        }

        return $this->reflectionProvider->getConstant($constFetch->name, $namespaceAnswerer)->isBuiltin()->yes();
    }

    private function isBuiltinClassConstant(ClassConstFetch $classConstFetch): bool
    {
        if (
            ! $classConstFetch->class instanceof Name
            || $classConstFetch->class->isSpecialClassName()
            || ! $classConstFetch->name instanceof Identifier
        ) {
            return false;
        }

        $className = $this->nodeNameResolver->getName($classConstFetch->class);
        if ($className === null || ! $this->reflectionProvider->hasClass($className)) {
            return false;
        }

        $classReflection = $this->reflectionProvider->getClass($className);
        $constantName = $classConstFetch->name->toString();
        if (! $classReflection->hasConstant($constantName)) {
            return false;
        }

        return $classReflection->getConstant($constantName)->isBuiltin()->yes();
    }
}
