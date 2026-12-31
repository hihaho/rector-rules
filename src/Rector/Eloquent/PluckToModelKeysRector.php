<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent;

use Hihaho\RectorRules\Rector\CodeQuality\Concerns\PreservesFluentNewline;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ReadsModelDeclaration;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesModelKey;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesQueriedModel;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Only for a loaded collection. On a query, `modelKeys()` builds a model for every row just as
 * `pluck()` does, and {@see ToBaseBeforeKeyPluckRector} avoids that.
 *
 * @see \Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\PluckToModelKeysRectorTest
 */
final class PluckToModelKeysRector extends AbstractRector
{
    use PreservesFluentNewline;
    use ReadsModelDeclaration;
    use ResolvesModelKey;
    use ResolvesQueriedModel;

    /**
     * Query methods that take a list of values and ignore its keys, with the position of
     * that list. They accept an array and a collection alike.
     *
     * @var array<string, int>
     */
    private const array VALUE_LIST_METHODS = [
        'wherein' => 1,
        'orwherein' => 1,
        'wherenotin' => 1,
        'orwherenotin' => 1,
        'whereintegerinraw' => 1,
        'orwhereintegerinraw' => 1,
        'whereintegernotinraw' => 1,
        'orwhereintegernotinraw' => 1,
        'wherekey' => 0,
        'wherekeynot' => 0,
    ];

    /**
     * Functions that ignore the keys of the array at the given position.
     *
     * @var array<string, int>
     */
    private const array VALUE_LIST_FUNCTIONS = [
        'in_array' => 1,
        'implode' => 1,
        'array_values' => 0,
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Convert pluck() of the primary key on a loaded collection to modelKeys() where both give the same result',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
$ids = Article::all()->pluck('id')->all();
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
$ids = Article::all()->modelKeys();
CODE_SAMPLE,
                ),
            ],
        );
    }

    /** @return array<class-string<Node>> */
    public function getNodeTypes(): array
    {
        return [MethodCall::class, StaticCall::class, FuncCall::class];
    }

    public function refactor(Node $node): ?Node
    {
        if ($node instanceof FuncCall) {
            return $this->refactorFunctionArgument($node);
        }

        if (! $node instanceof MethodCall && ! $node instanceof StaticCall) {
            return null;
        }

        if (! $node->name instanceof Identifier) {
            return null;
        }

        $position = self::VALUE_LIST_METHODS[strtolower($node->name->toString())] ?? null;
        if ($position !== null) {
            return $this->refactorQueryArgument($node, $position);
        }

        $pluck = $this->findPluckedArray($node);

        return $pluck instanceof Expr ? $this->createModelKeysCall($pluck, ignoresKeys: false) : null;
    }

    private function refactorFunctionArgument(FuncCall $funcCall): ?FuncCall
    {
        if (! $funcCall->name instanceof Name || $funcCall->isFirstClassCallable()) {
            return null;
        }

        $position = self::VALUE_LIST_FUNCTIONS[strtolower($funcCall->name->toString())] ?? null;
        if ($position === null) {
            return null;
        }

        $argument = $this->positionalArgument($funcCall->getArgs(), $position);
        $pluck = $argument instanceof Arg ? $this->findPluckedArray($argument->value) : null;
        $modelKeys = $pluck instanceof Expr ? $this->createModelKeysCall($pluck, ignoresKeys: true) : null;
        if (! $argument instanceof Arg || ! $modelKeys instanceof Expr) {
            return null;
        }

        $argument->value = $modelKeys;

        return $funcCall;
    }

    private function refactorQueryArgument(MethodCall|StaticCall $node, int $position): MethodCall|StaticCall|null
    {
        if ($node->isFirstClassCallable()) {
            return null;
        }

        $argument = $this->positionalArgument($node->getArgs(), $position);
        if (! $argument instanceof Arg) {
            return null;
        }

        // These methods take the collection from a bare pluck() as well as the array.
        $pluck = $this->findPluckedArray($argument->value) ?? $this->skipValuesCall($argument->value);
        if (! $this->isCallTo($pluck, ['pluck']) || ! $this->isQuery($node instanceof StaticCall ? $node->class : $node->var)) {
            return null;
        }

        $modelKeys = $this->createModelKeysCall($pluck, ignoresKeys: true);
        if (! $modelKeys instanceof Expr) {
            return null;
        }

        $argument->value = $modelKeys;

        return $node;
    }

    /** @param array<Arg> $args */
    private function positionalArgument(array $args, int $position): ?Arg
    {
        foreach (array_slice($args, 0, $position + 1) as $arg) {
            if ($arg->unpack || $arg->name instanceof Identifier) {
                return null;
            }
        }

        return $args[$position] ?? null;
    }

    /** The `pluck()` call that `->all()` or `->toArray()` turns into an array. */
    private function findPluckedArray(Expr $expr): ?Expr
    {
        if (! $expr instanceof MethodCall || ! $this->isCallTo($expr, ['all', 'toarray']) || $expr->args !== []) {
            return null;
        }

        $pluck = $this->skipValuesCall($expr->var);

        return $this->isCallTo($pluck, ['pluck']) ? $pluck : null;
    }

    /** `pluck()` without a key numbers its result from zero, so a `values()` after it does nothing. */
    private function skipValuesCall(Expr $expr): Expr
    {
        return $expr instanceof MethodCall && $this->isCallTo($expr, ['values']) && $expr->args === []
            ? $expr->var
            : $expr;
    }

    private function createModelKeysCall(Expr $pluck, bool $ignoresKeys): ?MethodCall
    {
        if (! $pluck instanceof MethodCall) {
            return null;
        }

        if ($pluck->isFirstClassCallable() || count($pluck->args) !== 1) {
            return null;
        }

        $argument = $pluck->getArgs()[0];
        if ($argument->unpack) {
            return null;
        }

        $model = $this->resolveCollectedModel($pluck->var, $ignoresKeys);
        if (! $model instanceof Type || ! $this->isPrimaryKey($model, $argument->value)) {
            return null;
        }

        if (! $this->buildsFrameworkCollection($model, ['pluck', 'modelKeys'], [EloquentCollection::class])) {
            return null;
        }

        $this->preserveFluentNewline($pluck);
        $pluck->name = new Identifier('modelKeys');
        $pluck->args = [];

        return $pluck;
    }

    /**
     * `pluck()` numbers its result from zero, while `modelKeys()` keeps the keys of the
     * collection, so after a `filter()` the two differ. They match on a collection that is
     * known to be numbered from zero, and anywhere the keys are ignored.
     */
    private function resolveCollectedModel(Expr $receiver, bool $ignoresKeys): ?Type
    {
        $type = $this->resolveGenericType($receiver);
        if (! new ObjectType(EloquentCollection::class)->isSuperTypeOf($type)->yes()) {
            return null;
        }

        foreach (['pluck', 'modelKeys'] as $method) {
            if (! $this->isFrameworkMethod($type, $method, [EloquentCollection::class])) {
                return null;
            }
        }

        if (! $ignoresKeys && ! $this->isNumberedFromZero($receiver)) {
            return null;
        }

        return $type->getTemplateType(EloquentCollection::class, 'TModel');
    }

    /** A fresh query result, or a collection that `values()` just renumbered. */
    private function isNumberedFromZero(Expr $expr): bool
    {
        if ($expr instanceof StaticCall) {
            return $this->isCallTo($expr, ['all']) && $this->isQuery($expr->class);
        }

        if (! $expr instanceof MethodCall) {
            return false;
        }

        return $this->isCallTo($expr, ['values'])
            || ($this->isCallTo($expr, ['get']) && $this->isQuery($expr->var));
    }

    private function isQuery(Expr|Name $receiver): bool
    {
        if ($receiver instanceof Expr && new ObjectType(QueryBuilder::class)->isSuperTypeOf($this->getType($receiver))->yes()) {
            return true;
        }

        return $this->resolveQueriedModel($receiver) instanceof Type;
    }
}
