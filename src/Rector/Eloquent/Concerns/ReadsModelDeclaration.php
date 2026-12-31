<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent\Concerns;

use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use Rector\Contract\Rector\RectorInterface;
use Throwable;

/**
 * Reads what a model declares in its properties, attributes and methods.
 *
 * Implementation detail — not part of the package's public API.
 *
 * @phpstan-require-implements RectorInterface
 */
trait ReadsModelDeclaration
{
    /** @param list<class-string> $frameworkClasses */
    abstract private function isFrameworkMethod(Type $type, string $methodName, array $frameworkClasses): bool;

    /**
     * A model can have its own query builder. Without phpstan-laravel, `Article::query()` is
     * typed as Eloquent's builder all the same, and a static call names no builder at all.
     *
     * @param list<string> $methods
     * @param list<class-string> $frameworkClasses
     */
    private function buildsFrameworkQuery(Type $model, array $methods, array $frameworkClasses): bool
    {
        return $this->createsClassKeeping($model, $methods, $frameworkClasses, EloquentBuilder::class, 'newEloquentBuilder', UseEloquentBuilder::class, 'builderClass', 'builder');
    }

    /**
     * @param list<string> $methods
     * @param list<class-string> $frameworkClasses
     */
    private function buildsFrameworkCollection(Type $model, array $methods, array $frameworkClasses): bool
    {
        return $this->createsClassKeeping($model, $methods, $frameworkClasses, EloquentCollection::class, 'newCollection', CollectedBy::class, 'collectionClass', 'collectionClass');
    }

    /**
     * @param list<string> $methods
     * @param list<class-string> $frameworkClasses
     */
    private function createsClassKeeping(Type $model, array $methods, array $frameworkClasses, string $default, string $factory, string $attribute, string $argument, string $property): bool
    {
        foreach ($model->getObjectClassReflections() as $classReflection) {
            $created = $this->resolveCreatedType($classReflection, $default, $factory, $attribute, $argument, $property);
            if (! $created instanceof Type) {
                return false;
            }

            foreach ($methods as $method) {
                if (! $this->isFrameworkMethod($created, $method, $frameworkClasses)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function resolveCreatedType(ClassReflection $model, string $default, string $factory, string $attribute, string $argument, string $property): ?Type
    {
        $method = $model->getNativeMethod($factory);
        if ($method->getDeclaringClass()->getName() !== Model::class) {
            $returnType = $method->getVariants()[0]->getReturnType();

            // An override that declares no class of its own may return anything.
            return in_array($returnType->getObjectClassNames(), [[], [$default]], true) ? null : $returnType;
        }

        $arguments = $this->resolveAttributeArguments($model, $attribute) ?? [];
        $className = $arguments[$argument] ?? $arguments[0] ?? $this->resolveDefault($model, $property) ?? $default;

        return is_string($className) ? new ObjectType($className) : null;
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

    private function hasAccessor(ClassReflection $model, string $column): bool
    {
        return $model->hasNativeMethod('get' . Str::studly($column) . 'Attribute')
            || $model->hasNativeMethod(Str::camel($column));
    }

    /**
     * PHPStan throws on a value it cannot evaluate, such as a constant that exists only at
     * runtime. That gives false, which no caller accepts, because null means "not declared".
     */
    private function resolveDefault(ClassReflection $model, string $property): mixed
    {
        $reflection = $model->getNativeReflection();

        try {
            return $reflection->hasProperty($property) ? $reflection->getProperty($property)->getDefaultValue() : null;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Every argument is false when PHPStan cannot evaluate one of them, see resolveDefault().
     *
     * @return array<array-key, mixed>|null
     */
    private function resolveAttributeArguments(ClassReflection $model, string $attributeClass): ?array
    {
        foreach ([$model, ...$model->getParents()] as $class) {
            foreach ($class->getNativeReflection()->getAttributes() as $attribute) {
                if ($attribute->getName() !== $attributeClass) {
                    continue;
                }

                try {
                    return $attribute->getArguments();
                } catch (Throwable) {
                    return array_fill(0, 4, false);
                }
            }
        }

        return null;
    }
}
