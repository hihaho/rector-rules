<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent;

use Hihaho\RectorRules\Rector\CodeQuality\Concerns\PreservesFluentNewline;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ReadsModelDeclaration;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesColumnType;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesModelKey;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesQueriedModel;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Type\Type;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Laravel casts an auto-increment key to int, and `Eloquent\Builder::pluck()` builds a model
 * for every row to cast a column. The database already returns that key as an integer, so
 * plucking from the base query gives the same values without the models.
 *
 * @see \Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\ToBaseBeforeKeyPluckRectorTest
 */
final class ToBaseBeforeKeyPluckRector extends AbstractRector
{
    use PreservesFluentNewline;
    use ReadsModelDeclaration;
    use ResolvesColumnType;
    use ResolvesModelKey;
    use ResolvesQueriedModel;

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Pluck an auto-increment key from the base query, so Eloquent does not build a model for every row',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
$ids = Article::query()->pluck('id');
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
$ids = Article::query()->toBase()->pluck('id');
CODE_SAMPLE,
                ),
            ],
        );
    }

    /** @return array<class-string<Node>> */
    public function getNodeTypes(): array
    {
        return [MethodCall::class, StaticCall::class];
    }

    public function refactor(Node $node): ?Node
    {
        if (! $node instanceof MethodCall && ! $node instanceof StaticCall) {
            return null;
        }

        if (! $this->isCallTo($node, ['pluck']) || $node->isFirstClassCallable()) {
            return null;
        }

        $column = $node->getArgs()[0] ?? null;
        if ($column === null || $column->unpack || ($column->name instanceof Identifier && $column->name->toString() !== 'column')) {
            return null;
        }

        $receiver = $node instanceof StaticCall ? $node->class : $node->var;
        if (! $this->keepsFrameworkQuery($receiver)) {
            return null;
        }

        $model = $this->resolveQueriedModel($receiver);
        if (! $model instanceof Type || ! $this->isKeyColumn($model, $column->value) || ! $this->isPlainIntegerKey($node, $model)) {
            return null;
        }

        if (! $this->buildsFrameworkQuery($model, ['pluck', 'toBase'], [EloquentBuilder::class])) {
            return null;
        }

        $query = $receiver instanceof Name ? new StaticCall($receiver, 'query') : $receiver;

        $toBase = new MethodCall($query, 'toBase');
        $pluck = new MethodCall($toBase, $node->name, $node->args);
        if ($node instanceof MethodCall) {
            $this->preserveFluentNewline($toBase, $node);
            $this->preserveFluentNewline($pluck, $node);
        }

        return $pluck;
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
    private function isPlainIntegerKey(Node $node, Type $model): bool
    {
        $scope = $node->getAttribute(AttributeKey::SCOPE);
        if (! $scope instanceof Scope) {
            return false;
        }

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
