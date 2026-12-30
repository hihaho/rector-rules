<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent\Concerns;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\Type;
use Rector\Contract\Rector\RectorInterface;

/**
 * Reads the primary key of a model from its declaration.
 *
 * Implementation detail — not part of the package's public API.
 *
 * @phpstan-require-implements RectorInterface
 */
trait ResolvesModelKey
{
    abstract protected function getType(Node $node): Type;

    private function isPrimaryKey(Type $model, Expr $column): bool
    {
        $columnNames = $this->getType($column)->getConstantStrings();
        $classReflections = $model->getObjectClassReflections();
        if (count($columnNames) !== 1 || $classReflections === []) {
            return false;
        }

        foreach ($classReflections as $classReflection) {
            if ($this->resolveKeyName($classReflection) !== $columnNames[0]->getValue()) {
                return false;
            }
        }

        return true;
    }

    private function resolveKeyName(ClassReflection $model): ?string
    {
        // An abstract model says nothing about the key of the models that extend it.
        if ($model->isAbstract() || ! $model->is(Model::class)) {
            return null;
        }

        if (! $this->keepsFrameworkMethods($model, ['getKeyName', 'getKey', 'getQualifiedKeyName'])) {
            return null;
        }

        $keyName = $this->resolveDefault($model, 'primaryKey');
        if ($keyName === 'id') {
            $keyName = $this->resolveTableArgument($model, 'key', 1) ?? $keyName;
        }

        return is_string($keyName) ? $keyName : null;
    }

    private function resolveTableName(ClassReflection $model): ?string
    {
        if (! $this->keepsFrameworkMethods($model, ['getTable'])) {
            return null;
        }

        $tableName = $this->resolveDefault($model, 'table')
            ?? $this->resolveTableArgument($model, 'name', 0)
            ?? Str::snake(Str::pluralStudly(class_basename($model->getName())));

        return is_string($tableName) ? $tableName : null;
    }

    /** Whether Laravel casts the key to int by itself, as it does for an auto-increment key. */
    private function hasIncrementingIntegerKey(ClassReflection $model): bool
    {
        if (! $this->keepsFrameworkMethods($model, ['getIncrementing', 'getKeyType', 'getCasts'])) {
            return false;
        }

        if ($this->resolveDefault($model, 'incrementing') !== true
            || $this->resolveTableArgument($model, 'incrementing', 3) === false
            || $this->resolveAttributeArguments($model, WithoutIncrementing::class) !== null) {
            return false;
        }

        $keyType = $this->resolveDefault($model, 'keyType');
        if ($keyType === 'int') {
            $keyType = $this->resolveTableArgument($model, 'keyType', 2) ?? $keyType;
        }

        return in_array($keyType, ['int', 'integer'], true);
    }

    /** @param list<string> $methods */
    private function keepsFrameworkMethods(ClassReflection $model, array $methods): bool
    {
        foreach ($methods as $method) {
            if ($model->getNativeMethod($method)->getDeclaringClass()->getName() !== Model::class) {
                return false;
            }
        }

        return true;
    }

    private function resolveDefault(ClassReflection $model, string $property): mixed
    {
        return $model->getNativeReflection()->getProperty($property)->getDefaultValue();
    }

    /** Laravel 13's `#[Table(key: 'uuid')]` replaces the defaults of the key properties. */
    private function resolveTableArgument(ClassReflection $model, string $name, int $position): mixed
    {
        $arguments = $this->resolveAttributeArguments($model, Table::class);

        return $arguments[$name] ?? $arguments[$position] ?? null;
    }

    /** @return array<array-key, mixed>|null */
    private function resolveAttributeArguments(ClassReflection $model, string $attributeClass): ?array
    {
        foreach ([$model, ...$model->getParents()] as $class) {
            foreach ($class->getNativeReflection()->getAttributes() as $attribute) {
                if ($attribute->getName() === $attributeClass) {
                    return $attribute->getArguments();
                }
            }
        }

        return null;
    }
}
