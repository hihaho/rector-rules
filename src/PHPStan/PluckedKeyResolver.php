<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\PHPStan;

use Hihaho\RectorRules\Rector\Eloquent\Concerns\ReadsModelDeclaration;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesColumnType;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesIntegerKey;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesModelKey;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesQueriedModel;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;

/**
 * Runs the checks of ToBaseBeforeKeyPluckRector outside Rector. PHPStan can ask for a type
 * while it resolves another one, so each question gets its own instance with its own scope.
 *
 * @internal
 */
final readonly class PluckedKeyResolver
{
    use ReadsModelDeclaration;
    use ResolvesColumnType;
    use ResolvesIntegerKey;
    use ResolvesModelKey;
    use ResolvesQueriedModel;

    public function __construct(
        private Scope $scope,
    ) {}

    /** The type of the key in `$toBase->pluck($column)`, or null when it is not a plain integer key. */
    public function resolve(MethodCall|StaticCall $toBase, Expr $column): ?Type
    {
        $query = $this->previousInChain($toBase);
        if ($query === null) {
            return null;
        }

        $model = $this->resolveModelOfPluckedKey($this->scope, $query, $column);
        $keyName = $model instanceof Type ? $this->resolveKeyName($model->getObjectClassReflections()[0]) : null;

        return $model instanceof Type && $keyName !== null
            ? $model->getInstanceProperty($keyName, $this->scope)->getReadableType()
            : null;
    }

    protected function getType(Node $node): Type
    {
        return match (true) {
            $node instanceof Expr => $this->scope->getType($node),
            $node instanceof Name => $this->scope->resolveTypeByName($node),
            default => new MixedType(),
        };
    }

    /** The scope that Rector stores on a node does not exist here. */
    private function resolveGenericType(Expr $expr): Type
    {
        return $this->scope->getType($expr);
    }
}
