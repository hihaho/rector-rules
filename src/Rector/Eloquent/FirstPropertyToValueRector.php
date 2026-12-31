<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\Eloquent;

use Hihaho\RectorRules\Rector\CodeQuality\Concerns\PreservesFluentNewline;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ReadsModelCasts;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ReadsModelDeclaration;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesColumnConstant;
use Hihaho\RectorRules\Rector\Eloquent\Concerns\ResolvesQueriedModel;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Isset_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PostDec;
use PhpParser\Node\Expr\PostInc;
use PhpParser\Node\Expr\PreDec;
use PhpParser\Node\Expr\PreInc;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Unset_;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\PhpParser\AstResolver;
use Rector\Rector\AbstractRector;
use Rector\Reflection\ReflectionResolver;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * `value()` runs the same query, but selects one column instead of all of them. The model it
 * builds has only that column, so anything that reads another one gives a different result.
 *
 * @see \Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\FirstPropertyToValueRectorTest
 */
final class FirstPropertyToValueRector extends AbstractRector
{
    use PreservesFluentNewline;
    use ReadsModelCasts;
    use ReadsModelDeclaration;
    use ResolvesColumnConstant;
    use ResolvesQueriedModel;

    /** @var array<string, string> */
    private const array VALUE_METHODS = [
        'first' => 'value',
        'firstorfail' => 'valueOrFail',
        'sole' => 'soleValue',
    ];

    /**
     * With one of these in the chain, selecting a single column can be ambiguous, change which
     * rows match, or leave out the column that an eager load needs.
     *
     * @var list<string>
     */
    private const array UNSAFE_CHAIN_METHODS = ['distinct', 'union', 'unionall', 'with', 'withonly', 'afterquery'];

    private const string KEEP = 'hihaho_keep_property_fetch';

    public function __construct(
        private readonly AstResolver $astResolver,
        private readonly NodeFinder $nodeFinder,
        private readonly ReflectionProvider $reflectionProvider,
        private readonly ReflectionResolver $reflectionResolver,
    ) {}

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Convert reading one property of the first model of a query to value(), valueOrFail() or soleValue()',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
$title = Article::query()->first()?->title;
$title = Article::query()->firstOrFail()->title;
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
$title = Article::query()->value('title');
$title = Article::query()->valueOrFail('title');
CODE_SAMPLE,
                ),
            ],
        );
    }

    /** @return array<class-string<Node>> */
    public function getNodeTypes(): array
    {
        return [
            PropertyFetch::class,
            NullsafePropertyFetch::class,
            Coalesce::class,
            // Visited before the property fetch inside them, to mark the ones that must stay.
            MethodCall::class,
            ArrayDimFetch::class,
            StaticCall::class,
            FuncCall::class,
            New_::class,
            StaticPropertyFetch::class,
            ClassConstFetch::class,
            Assign::class,
            AssignRef::class,
            AssignOp::class,
            PreInc::class,
            PreDec::class,
            PostInc::class,
            PostDec::class,
            Isset_::class,
            Unset_::class,
            Foreach_::class,
            ArrayItem::class,
        ];
    }

    public function refactor(Node $node): ?Node
    {
        $this->markFetchesToKeep($node);
        if ($node instanceof CallLike) {
            $this->markReferenceArguments($node);
        }

        if ($node instanceof Coalesce) {
            return $this->refactorCoalesce($node);
        }

        if ($node instanceof NullsafePropertyFetch) {
            return $this->createValueCall($node, ['first', 'firstorfail', 'sole']);
        }

        // Without `?->`, first() fails on an empty result where value() returns null.
        return $node instanceof PropertyFetch ? $this->createValueCall($node, ['firstorfail', 'sole']) : null;
    }

    /** `??` hides the error of reading a property of null, so a plain `->` is safe there. */
    private function refactorCoalesce(Coalesce $coalesce): ?Coalesce
    {
        if (! $coalesce->left instanceof PropertyFetch) {
            return null;
        }

        $valueCall = $this->createValueCall($coalesce->left, ['first']);
        if (! $valueCall instanceof Expr) {
            return null;
        }

        $coalesce->left = $valueCall;

        return $coalesce;
    }

    private function markFetchesToKeep(Node $node): void
    {
        // `first()?->a->b` stops at a missing row, while `value('a')->b` would fail on null.
        $chained = match (true) {
            $node instanceof PropertyFetch, $node instanceof MethodCall, $node instanceof ArrayDimFetch => $node->var,
            $node instanceof StaticCall, $node instanceof StaticPropertyFetch, $node instanceof ClassConstFetch => $node->class,
            default => null,
        };
        if ($chained instanceof NullsafePropertyFetch) {
            $chained->setAttribute(self::KEEP, true);
        }

        // The result of a call cannot be written to, unset or passed to isset().
        $written = match (true) {
            $node instanceof Assign, $node instanceof AssignOp => [$node->var],
            $node instanceof AssignRef => [$node->var, $node->expr],
            $node instanceof PreInc, $node instanceof PreDec, $node instanceof PostInc, $node instanceof PostDec => [$node->var],
            $node instanceof Isset_, $node instanceof Unset_ => $node->vars,
            $node instanceof Foreach_ => $node->byRef ? [$node->expr, $node->valueVar] : [$node->valueVar],
            $node instanceof ArrayItem && $node->byRef => [$node->value],
            default => [],
        };
        foreach ($written as $target) {
            foreach ($this->nodeFinder->find($target, static fn (Node $inner): bool => $inner instanceof PropertyFetch || $inner instanceof NullsafePropertyFetch) as $fetch) {
                $fetch->setAttribute(self::KEEP, true);
            }
        }
    }

    /** Only a property can be passed by reference, not the result of a call. */
    private function markReferenceArguments(CallLike $call): void
    {
        if ($call->isFirstClassCallable()) {
            return;
        }

        $parameters = null;
        foreach ($call->getArgs() as $position => $arg) {
            if (! $arg->value instanceof PropertyFetch || ! $arg->value->var instanceof CallLike) {
                continue;
            }

            $parameters ??= $this->reflectionResolver->resolveFunctionLikeReflectionFromCall($call)?->getVariants()[0]->getParameters() ?? [];
            $parameter = $parameters[$position] ?? $parameters[count($parameters) - 1] ?? null;
            if ($parameter?->passedByReference()->yes() === true) {
                $arg->value->setAttribute(self::KEEP, true);
            }
        }
    }

    /** @param list<string> $allowedMethods */
    private function createValueCall(PropertyFetch|NullsafePropertyFetch $fetch, array $allowedMethods): MethodCall|StaticCall|null
    {
        $call = $fetch->var;
        if (! $call instanceof MethodCall && ! $call instanceof StaticCall) {
            return null;
        }

        if (! $this->isCallTo($call, $allowedMethods) || ! $call->name instanceof Identifier || $call->isFirstClassCallable()) {
            return null;
        }

        if ($fetch->getAttribute(self::KEEP) === true) {
            return null;
        }

        $column = $fetch->name instanceof Identifier ? new String_($fetch->name->toString()) : $fetch->name;
        $columnName = $this->resolveConstantString($column);
        if ($columnName === null || ! $this->selectsColumn($call->getArgs(), $columnName)) {
            return null;
        }

        $receiver = $call instanceof StaticCall ? $call->class : $call->var;
        $method = strtolower($call->name->toString());
        $methods = [$method, self::VALUE_METHODS[$method]];
        $frameworkClasses = [EloquentBuilder::class, QueryBuilder::class, Relation::class];
        if (! $this->isFrameworkMethods($receiver, $methods, $frameworkClasses) || ! $this->isPlainChain($receiver)) {
            return null;
        }

        $model = $this->resolveQueriedModel($receiver);
        $scope = $fetch->getAttribute(AttributeKey::SCOPE);
        if (! $model instanceof Type || ! $scope instanceof Scope || ! $this->isIndependentColumn($scope, $model, $columnName)) {
            return null;
        }

        if (! $this->buildsFrameworkQuery($model, $methods, $frameworkClasses)) {
            return null;
        }

        if ($column instanceof String_) {
            $column = $this->selectedConstant($call->getArgs()) ?? $this->createColumnConstant($model, $columnName) ?? $column;
        }

        $arguments = [new Arg($column)];

        if ($call instanceof StaticCall) {
            return new StaticCall($call->class, self::VALUE_METHODS[$method], $arguments);
        }

        $this->preserveFluentNewline($call);
        $call->name = new Identifier(self::VALUE_METHODS[$method]);
        $call->args = $arguments;

        return $call;
    }

    private function resolveConstantString(Expr $expr): ?string
    {
        if ($expr instanceof String_) {
            return $expr->value;
        }

        $strings = $this->getType($expr)->getConstantStrings();

        return count($strings) === 1 ? $strings[0]->getValue() : null;
    }

    /**
     * Whether the call asks for all columns, or for exactly this one.
     *
     * @param array<Arg> $args
     */
    private function selectsColumn(array $args, string $columnName): bool
    {
        if ($args === []) {
            return true;
        }

        return count($args) === 1 && ! $args[0]->unpack && $this->resolveConstantString($this->unwrapColumn($args[0])) === $columnName;
    }

    /** @param array<Arg> $args */
    private function selectedConstant(array $args): ?ClassConstFetch
    {
        $column = $args === [] ? null : $this->unwrapColumn($args[0]);

        return $column instanceof ClassConstFetch ? $column : null;
    }

    private function unwrapColumn(Arg $arg): Expr
    {
        return $arg->value instanceof Array_ && count($arg->value->items) === 1 ? $arg->value->items[0]->value : $arg->value;
    }

    /**
     * @param list<string> $methods
     * @param list<class-string> $frameworkClasses
     */
    private function isFrameworkMethods(Expr|Name $receiver, array $methods, array $frameworkClasses): bool
    {
        $type = TypeCombinator::removeNull($this->getType($receiver));

        return array_all($methods, fn (string $method): bool => $this->isFrameworkMethod($type, $method, $frameworkClasses));
    }

    /** No joined table in the chain, neither from a join nor from a many-to-many or through relation. */
    private function isPlainChain(Expr|Name $receiver): bool
    {
        $current = $receiver;
        while ($current instanceof Expr) {
            if ($this->isCallTo($current, self::UNSAFE_CHAIN_METHODS) || $this->isJoin($current)) {
                return false;
            }

            $type = TypeCombinator::removeNull($this->getType($current));
            if (! new ObjectType(Relation::class)->isSuperTypeOf($type)->no() && ! $this->isRelationWithoutJoin($type)) {
                return false;
            }

            $current = $this->previousInChain($current);
        }

        return true;
    }

    private function isJoin(Expr $expr): bool
    {
        return ($expr instanceof MethodCall || $expr instanceof StaticCall)
            && $expr->name instanceof Identifier
            && str_contains(strtolower($expr->name->toString()), 'join');
    }

    private function isRelationWithoutJoin(Type $type): bool
    {
        if (new ObjectType(MorphTo::class)->isSuperTypeOf($type)->yes()) {
            return false;
        }

        return array_any(
            [HasMany::class, MorphMany::class, BelongsTo::class],
            static fn (string $relation): bool => new ObjectType($relation)->isSuperTypeOf($type)->yes(),
        );
    }

    /** The property is a column, and its value does not depend on the other columns. */
    private function isIndependentColumn(Scope $scope, Type $model, string $columnName): bool
    {
        $property = $model->hasInstanceProperty($columnName)->yes() ? $model->getInstanceProperty($columnName, $scope) : null;
        if ($property === null || ! $property->isWritable()) {
            return false;
        }

        foreach ($model->getObjectClassReflections() as $classReflection) {
            if ($classReflection->isAbstract() || $classReflection->hasNativeProperty($columnName) || $this->hasAccessor($classReflection, $columnName)) {
                return false;
            }

            if (! $this->keepsFrameworkMethods($classReflection, ['__get', 'getAttribute', 'getAttributeValue', 'getCasts', 'newFromBuilder'])) {
                return false;
            }

            // Eager loading needs the foreign key, which value() does not select.
            if ($this->resolveDefault($classReflection, 'with') !== [] || ! $this->hasIndependentCast($classReflection, $columnName)) {
                return false;
            }
        }

        return true;
    }
}
