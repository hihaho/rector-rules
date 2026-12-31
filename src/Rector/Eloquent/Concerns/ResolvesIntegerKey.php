<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent\Concerns;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\Type;

/**
 * Decides whether a plucked key is the same integer with and without `toBase()`. The rule that
 * adds `toBase()` and the PHPStan extension that types the result share this decision.
 *
 * Implementation detail — not part of the package's public API.
 */
trait ResolvesIntegerKey
{
    abstract protected function getType(Node $node): Type;

    /** @param list<string> $lowercasedNames */
    abstract private function isCallTo(Expr $expr, array $lowercasedNames): bool;

    abstract private function previousInChain(Expr $expr): Expr|Name|null;

    /** @param list<class-string> $frameworkClasses */
    abstract private function isFrameworkMethod(Type $type, string $methodName, array $frameworkClasses): bool;

    abstract private function resolveQueriedModel(Expr|Name $receiver): ?Type;

    /**
     * @param list<string> $methods
     * @param list<class-string> $frameworkClasses
     */
    abstract private function buildsFrameworkQuery(Type $model, array $methods, array $frameworkClasses): bool;

    abstract private function isPrimaryKey(Type $model, Expr $column): bool;

    abstract private function resolveKeyName(ClassReflection $model): ?string;

    abstract private function resolveTableName(ClassReflection $model): ?string;

    abstract private function hasIncrementingIntegerKey(ClassReflection $model): bool;

    abstract private function hasAccessor(ClassReflection $model, string $column): bool;

    abstract private function resolveColumnType(Scope $scope, Type $model, string $columnName): ?Type;

    /** The model behind the Eloquent query, or null when `toBase()` may change the plucked values. */
    private function resolveModelOfPluckedKey(Scope $scope, Expr|Name $query, Expr $column): ?Type
    {
        if (! $this->keepsFrameworkQuery($query)) {
            return null;
        }

        $model = $this->resolveQueriedModel($query);
        if (! $model instanceof Type || ! $this->isKeyColumn($model, $column) || ! $this->isPlainIntegerKey($scope, $model)) {
            return null;
        }

        return $this->buildsFrameworkQuery($model, ['pluck', 'toBase'], [EloquentBuilder::class]) ? $model : null;
    }

    private function keepsFrameworkQuery(Expr|Name $receiver): bool
    {
        $type = $this->getType($receiver);
        if (! $this->isFrameworkMethod($type, 'pluck', [EloquentBuilder::class, QueryBuilder::class])
            || ! $this->isFrameworkMethod($type, 'toBase', [EloquentBuilder::class, Relation::class])) {
            return false;
        }

        // toBase() drops the callbacks that Eloquent's afterQuery() registered.
        while ($receiver instanceof Expr) {
            if ($this->isCallTo($receiver, ['afterquery'])) {
                return false;
            }

            $receiver = $this->previousInChain($receiver);
        }

        return true;
    }

    /** `pluck()` also casts the key when it is qualified with the table of the model. */
    private function isKeyColumn(Type $model, Expr $column): bool
    {
        if ($this->isPrimaryKey($model, $column)) {
            return true;
        }

        $columnNames = $this->getType($column)->getConstantStrings();
        $classReflections = $model->getObjectClassReflections();
        if (count($columnNames) !== 1 || count($classReflections) !== 1) {
            return false;
        }

        $tableName = $this->resolveTableName($classReflections[0]);
        $keyName = $this->resolveKeyName($classReflections[0]);

        return $tableName !== null && $keyName !== null && $columnNames[0]->getValue() === $tableName . '.' . $keyName;
    }

    /** The key is an integer in the database, and nothing but the cast to int changes it on read. */
    private function isPlainIntegerKey(Scope $scope, Type $model): bool
    {
        foreach ($model->getObjectClassReflections() as $classReflection) {
            $keyName = $this->resolveKeyName($classReflection);
            if ($keyName === null || ! $this->hasIncrementingIntegerKey($classReflection) || $this->hasAccessor($classReflection, $keyName)) {
                return false;
            }

            // An explicit cast on the key shows in the type of the property.
            if (! $model->hasInstanceProperty($keyName)->yes()
                || ! $model->getInstanceProperty($keyName, $scope)->getReadableType()->isInteger()->yes()) {
                return false;
            }

            if ($this->resolveColumnType($scope, $model, $keyName)?->isInteger()->yes() !== true) {
                return false;
            }
        }

        return true;
    }
}
