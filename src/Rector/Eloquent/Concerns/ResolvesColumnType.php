<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent\Concerns;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\Expr\TypeExpr;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use Rector\Contract\Rector\RectorInterface;

/**
 * Implementation detail — not part of the package's public API.
 *
 * @phpstan-require-implements RectorInterface
 */
trait ResolvesColumnType
{
    /**
     * A property has the type the casts give it, which may not be the type of the column.
     * phpstan-laravel types two calls from the column itself, so ask those first. It leaves
     * getRawOriginal() untyped for a scalar cast, and types max() of a boolean as an integer,
     * so neither is enough alone.
     */
    private function resolveColumnType(Scope $scope, Type $model, string $columnName): ?Type
    {
        $column = [new Arg(new String_($columnName))];

        $storedType = $scope->getType(new MethodCall(new TypeExpr($model), 'getRawOriginal', $column));
        if (! $storedType instanceof MixedType) {
            return $storedType;
        }

        $query = new TypeExpr(new GenericObjectType(EloquentBuilder::class, [$model]));
        $maximumType = TypeCombinator::removeNull($scope->getType(new MethodCall($query, 'max', $column)));
        if ($maximumType->isInteger()->no()) {
            return $maximumType;
        }

        if (! $model->hasInstanceProperty($columnName)->yes()) {
            return null;
        }

        return $model->getInstanceProperty($columnName, $scope)->getReadableType();
    }
}
