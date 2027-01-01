<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent;

use Hihaho\RectorRules\Rector\CodeQuality\Concerns\PreservesFluentNewline;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ReadsModelDeclaration;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesColumnType;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesIntegerKey;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesModelKey;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesQueriedModel;
use PhpParser\Node;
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
    use ResolvesIntegerKey;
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

        // toBase() drops the callbacks of afterQuery(), and the chain does not show one that an
        // earlier statement added to the query.
        if (stripos($this->getFile()->getOriginalFileContent(), 'afterQuery') !== false) {
            return null;
        }

        $receiver = $node instanceof StaticCall ? $node->class : $node->var;
        $scope = $node->getAttribute(AttributeKey::SCOPE);
        if (! $scope instanceof Scope || ! $this->resolveModelOfPluckedKey($scope, $receiver, $column->value) instanceof Type) {
            return null;
        }

        if ($receiver instanceof Name) {
            return new MethodCall(new MethodCall(new StaticCall($receiver, 'query'), 'toBase'), $node->name, $node->args);
        }

        if (! $node instanceof MethodCall) {
            return null;
        }

        $toBase = new MethodCall($node->var, 'toBase');
        $this->preserveFluentNewline($toBase, $node);
        $this->preserveFluentNewline($node);

        // Changing the call keeps its comments and the layout of its arguments, a new one does not.
        $node->var = $toBase;

        return $node;
    }
}
