<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent\Concerns;

use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use Rector\Contract\Rector\RectorInterface;
use Rector\PhpParser\AstResolver;

/**
 * Reads the casts of a model from `$casts` and `casts()`.
 *
 * Implementation detail — not part of the package's public API.
 *
 * @phpstan-require-implements RectorInterface
 * @property-read AstResolver $astResolver
 * @property-read NodeFinder $nodeFinder
 * @property-read ReflectionProvider $reflectionProvider
 */
trait ReadsModelCasts
{
    abstract protected function getName(Node $node): ?string;

    abstract private function resolveConstantString(Expr $expr): ?string;

    abstract private function resolveDefault(ClassReflection $model, string $property): mixed;

    /** A custom cast receives all attributes of the model, so it may read another column. */
    private function hasIndependentCast(ClassReflection $model, string $columnName): bool
    {
        $casts = $this->resolveDefault($model, 'casts');
        if (! is_array($casts) || (isset($casts[$columnName]) && ! $this->isIndependentCast($casts[$columnName]))) {
            return false;
        }

        foreach ([$model, ...$model->getParents()] as $class) {
            if (! $class->is(Model::class) || $class->getName() === Model::class) {
                break;
            }

            if ($class->getNativeMethod('casts')->getDeclaringClass()->getName() !== $class->getName()) {
                continue;
            }

            $method = $this->astResolver->resolveClassMethod($class->getName(), 'casts');
            if (! $method instanceof ClassMethod || ! $this->castsIndependently($method, $columnName)) {
                return false;
            }
        }

        return true;
    }

    private function castsIndependently(ClassMethod $method, string $columnName): bool
    {
        foreach ($this->nodeFinder->findInstanceOf($method, ArrayItem::class) as $item) {
            if (! $item->key instanceof Expr) {
                continue;
            }

            $key = $this->resolveConstantString($item->key);
            if ($key !== null && $key !== $columnName) {
                continue;
            }

            // `ArticleStatus::class` as well as `AsEnumCollection::of(ArticleStatus::class)`.
            $isClassReference = $item->value instanceof StaticCall || $item->value instanceof ClassConstFetch && $this->isName($item->value->name, 'class');
            $cast = $isClassReference && $item->value->class instanceof Name
                ? $this->getName($item->value->class)
                : $this->resolveConstantString($item->value);
            if ($key === null || ! $this->isIndependentCast($cast)) {
                return false;
            }
        }

        return true;
    }

    /** @return array<mixed> */
    private function builtInCasts(): array
    {
        $casts = $this->resolveDefault($this->reflectionProvider->getClass(Model::class), 'primitiveCastTypes');

        return is_array($casts) ? $casts : [];
    }

    private function isIndependentCast(mixed $cast): bool
    {
        if (! is_string($cast)) {
            return false;
        }

        $className = explode(':', $cast, 2)[0];
        if (str_starts_with($className, 'Illuminate\\Database\\Eloquent\\Casts\\')) {
            return true;
        }

        // Class names are case-insensitive, so the built-in `datetime` would pass for PHP's DateTime.
        if (in_array($className, $this->builtInCasts(), true)) {
            return true;
        }

        return ! $this->reflectionProvider->hasClass($className) || $this->reflectionProvider->getClass($className)->isEnum();
    }
}
