<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent\Concerns;

use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use PHPStan\Type\Type;
use Rector\Contract\Rector\RectorInterface;

/**
 * Finds the constant with which a model names one of its columns, such as `Article::TITLE`.
 *
 * Implementation detail — not part of the package's public API.
 *
 * @phpstan-require-implements RectorInterface
 */
trait ResolvesColumnConstant
{
    private function createColumnConstant(Type $model, string $columnName): ?ClassConstFetch
    {
        $classReflections = $model->getObjectClassReflections();
        $constantName = strtoupper($columnName);
        if (count($classReflections) !== 1 || $classReflections[0]->isAnonymous() || ! $classReflections[0]->hasConstant($constantName)) {
            return null;
        }

        $constant = $classReflections[0]->getConstant($constantName);

        // Every model inherits CREATED_AT and UPDATED_AT, so those say nothing about the project's style.
        if (! $constant->isPublic() || $constant->getDeclaringClass()->getName() === Model::class) {
            return null;
        }

        // PHPStan types a constant declared as `const string` as string, without its value. Evaluating
        // the value fails when it uses a constant that exists only at runtime, so read the literal.
        $value = $constant->getValueExpr();
        if (! $value instanceof String_ || $value->value !== $columnName) {
            return null;
        }

        return new ClassConstFetch(new FullyQualified($classReflections[0]->getName()), new Identifier($constantName));
    }
}
