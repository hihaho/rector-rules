<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent;

use Hihaho\RectorRules\Rector\Eloquent\Concerns\ReadsModelDeclaration;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesColumnType;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesQueriedModel;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Query\Builder as QueryBuilder;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * @see \Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\WhereInToWhereIntegerInRawRectorTest
 */
final class WhereInToWhereIntegerInRawRector extends AbstractRector
{
    use ReadsModelDeclaration;
    use ResolvesColumnType;
    use ResolvesQueriedModel;

    /**
     * Each pair shares its parameter names and order, so the arguments carry over as they are.
     *
     * @var array<string, string>
     */
    private const array RAW_METHODS = [
        'wherein' => 'whereIntegerInRaw',
        'orwherein' => 'orWhereIntegerInRaw',
        'wherenotin' => 'whereIntegerNotInRaw',
        'orwherenotin' => 'orWhereIntegerNotInRaw',
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Convert whereIn() and its or/not variants to the whereIntegerInRaw() counterpart when the column and every value are known to be integers',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
/** @param list<int> $ids */
public function published(array $ids): Builder
{
    return Article::query()->whereIn('id', $ids);
}
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
/** @param list<int> $ids */
public function published(array $ids): Builder
{
    return Article::query()->whereIntegerInRaw('id', $ids);
}
CODE_SAMPLE,
                ),
            ],
        );
    }

    /** @return array<class-string<Node>> */
    public function getNodeTypes(): array
    {
        return [MethodCall::class, NullsafeMethodCall::class, StaticCall::class];
    }

    public function refactor(Node $node): ?Node
    {
        if (! $node instanceof MethodCall && ! $node instanceof NullsafeMethodCall && ! $node instanceof StaticCall) {
            return null;
        }

        if (! $node->name instanceof Identifier) {
            return null;
        }

        $methodName = $node->name->toString();
        $rawMethod = self::RAW_METHODS[strtolower($methodName)] ?? null;
        if ($rawMethod === null || $node->isFirstClassCallable()) {
            return null;
        }

        $values = $this->findArgument($node->getArgs(), 'values', 1);
        if (! $values instanceof Arg || ! $this->holdsOnlyIntegers($this->resolveGenericType($values->value))) {
            return null;
        }

        $receiver = $node instanceof StaticCall ? $node->class : $node->var;
        if (! $this->isFrameworkMethod(TypeCombinator::removeNull($this->getType($receiver)), $methodName, [QueryBuilder::class])) {
            return null;
        }

        $model = $this->resolveQueriedModel($receiver);
        $column = $this->findArgument($node->getArgs(), 'column', 0);
        if (! $model instanceof Type || ! $column instanceof Arg || ! $this->isIntegerColumn($node, $column->value, $model)) {
            return null;
        }

        if (! $this->buildsFrameworkQuery($model, [$methodName], [QueryBuilder::class])) {
            return null;
        }

        $node->name = new Identifier($rawMethod);

        return $node;
    }

    /** @param array<Arg> $args */
    private function findArgument(array $args, string $name, int $position): ?Arg
    {
        foreach ($args as $index => $arg) {
            if ($arg->unpack) {
                return null;
            }

            if ($arg->name instanceof Identifier ? $arg->name->toString() === $name : $index === $position) {
                return $arg;
            }
        }

        return null;
    }

    /**
     * The raw methods cast each value to int, so a null or a non-numeric string would
     * silently become 0. Anything not proven to be an integer is left alone.
     */
    private function holdsOnlyIntegers(Type $type): bool
    {
        if ($type->isArray()->yes()) {
            $valueType = $type->getIterableValueType();
        } elseif (new ObjectType(Arrayable::class)->isSuperTypeOf($type)->yes()) {
            $valueType = $type->getTemplateType(Arrayable::class, 'TValue');
        } else {
            return false;
        }

        return $valueType->isInteger()->yes();
    }

    /**
     * Inlined integers do not compare with every column the way bound ones do: PostgreSQL
     * rejects them against text. Require the column itself to be an integer.
     */
    private function isIntegerColumn(Node $node, Expr $column, Type $model): bool
    {
        $scope = $node->getAttribute(AttributeKey::SCOPE);
        $columnNames = $this->getType($column)->getConstantStrings();
        if (! $scope instanceof Scope || $columnNames === []) {
            return false;
        }

        foreach ($columnNames as $columnName) {
            $columnType = $this->resolveColumnType($scope, $model, $columnName->getValue());
            if (! $columnType instanceof Type || ! TypeCombinator::removeNull($columnType)->isInteger()->yes()) {
                return false;
            }
        }

        return true;
    }
}
