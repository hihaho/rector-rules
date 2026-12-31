<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent\Concerns;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use Rector\Contract\Rector\RectorInterface;
use Rector\NodeTypeResolver\Node\AttributeKey;

/**
 * Resolves the model a query call runs against.
 *
 * Implementation detail — not part of the package's public API.
 *
 * @phpstan-require-implements RectorInterface
 */
trait ResolvesQueriedModel
{
    abstract protected function getType(Node $node): Type;

    /**
     * The model type behind a query builder, a relation, or a model class called statically.
     *
     * A method Eloquent forwards to the base query builder is typed as that builder through
     * its `@mixin`, although the chain stays on the Eloquent one. Climb past those links.
     */
    private function resolveQueriedModel(Expr|Name $receiver): ?Type
    {
        if ($this->readsFromAnotherTable($receiver)) {
            return null;
        }

        $current = $receiver;

        while (true) {
            if ($current instanceof Name) {
                return $this->resolveStaticModel($current);
            }

            $type = TypeCombinator::removeNull($this->resolveGenericType($current));

            if (new ObjectType(EloquentBuilder::class)->isSuperTypeOf($type)->yes()) {
                return $type->getTemplateType(EloquentBuilder::class, 'TModel');
            }

            if (new ObjectType(Relation::class)->isSuperTypeOf($type)->yes()) {
                return $type->getTemplateType(Relation::class, 'TRelatedModel');
            }

            if ($type->getObjectClassNames() !== [QueryBuilder::class] || $this->isCallTo($current, ['tobase', 'getquery'])) {
                return null;
            }

            $previous = $this->previousInChain($current);
            if ($previous === null) {
                return null;
            }

            $current = $previous;
        }
    }

    private function resolveStaticModel(Name $class): ?Type
    {
        if ($class->isSpecialClassName()) {
            return null;
        }

        $type = $this->getType($class);

        return new ObjectType(Model::class)->isSuperTypeOf($type)->yes() ? $type : null;
    }

    /**
     * Rector's getType() drops the generics from the result of a call, so `Article::query()`
     * would lose its model. PHPStan's scope keeps them.
     */
    private function resolveGenericType(Expr $expr): Type
    {
        $scope = $expr->getAttribute(AttributeKey::SCOPE);

        return $scope instanceof Scope ? $scope->getType($expr) : $this->getType($expr);
    }

    /** After `from('articles as a')` the model's own table no longer describes the columns. */
    private function readsFromAnotherTable(Expr|Name $receiver): bool
    {
        $current = $receiver;

        while ($current instanceof Expr) {
            if ($this->isCallTo($current, ['from', 'fromsub', 'fromraw'])) {
                return true;
            }

            $current = $this->previousInChain($current);
        }

        return false;
    }

    private function previousInChain(Expr $expr): Expr|Name|null
    {
        if ($expr instanceof MethodCall || $expr instanceof NullsafeMethodCall) {
            return $expr->var;
        }

        return $expr instanceof StaticCall && $expr->class instanceof Name ? $expr->class : null;
    }

    /** @param list<string> $lowercasedNames */
    private function isCallTo(Expr $expr, array $lowercasedNames): bool
    {
        return ($expr instanceof MethodCall || $expr instanceof NullsafeMethodCall || $expr instanceof StaticCall)
            && $expr->name instanceof Identifier
            && in_array(strtolower($expr->name->toString()), $lowercasedNames, true);
    }

    /**
     * Whether calling the method reaches the framework's own implementation, not an override
     * that may do something else.
     *
     * @param list<class-string> $frameworkClasses
     */
    private function isFrameworkMethod(Type $type, string $methodName, array $frameworkClasses): bool
    {
        foreach ($type->getObjectClassReflections() as $classReflection) {
            if ($classReflection->hasNativeMethod($methodName)
                && ! in_array($classReflection->getNativeMethod($methodName)->getDeclaringClass()->getName(), $frameworkClasses, true)) {
                return false;
            }
        }

        return true;
    }
}
