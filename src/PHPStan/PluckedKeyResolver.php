<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\PHPStan;

use Hihaho\RectorRules\Rector\Eloquent\Concerns\ReadsModelDeclaration;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesColumnType;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesIntegerKey;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesModelKey;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesQueriedModel;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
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

    /**
     * The type of the key that `$pluck` reads from `$query`, or null when it is not a plain
     * integer key.
     */
    public function resolve(MethodCall|StaticCall $pluck, Expr|Name $query): ?Type
    {
        // An unpacked argument can set the column as well as the key.
        if (array_any($pluck->getArgs(), static fn (Arg $arg): bool => $arg->unpack)) {
            return null;
        }

        $column = $this->findArgument($pluck, 'column', 0);
        $model = $column instanceof Arg ? $this->resolveModelOfPluckedKey($this->scope, $query, $column->value) : null;
        $keyName = $model instanceof Type ? $this->resolveKeyName($model->getObjectClassReflections()[0]) : null;

        return $model instanceof Type && $keyName !== null
            ? $model->getInstanceProperty($keyName, $this->scope)->getReadableType()
            : null;
    }

    /** Without a second argument, `pluck()` numbers the values. */
    public function numbersValues(MethodCall|StaticCall $pluck): bool
    {
        $key = $this->findArgument($pluck, 'key', 1);

        return ! $key instanceof Arg || $this->scope->getType($key->value)->isNull()->yes();
    }

    private function findArgument(MethodCall|StaticCall $call, string $name, int $position): ?Arg
    {
        foreach ($call->getArgs() as $index => $arg) {
            if ($arg->name instanceof Identifier ? $arg->name->toString() === $name : $index === $position) {
                return $arg;
            }
        }

        return null;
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
