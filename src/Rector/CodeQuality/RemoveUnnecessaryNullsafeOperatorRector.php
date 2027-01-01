<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\CodeQuality;

use Hihaho\RectorRules\Rector\CodeQuality\Concerns\PreservesFluentNewline;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ExtendedParametersAcceptor;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\Rector\AbstractRector;
use Rector\ValueObject\PhpVersion;
use Rector\VersionBonding\Contract\MinPhpVersionInterface;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\ConfiguredCodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use Webmozart\Assert\Assert;

/**
 * @see \Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\RemoveUnnecessaryNullsafeOperatorRectorTest
 */
final class RemoveUnnecessaryNullsafeOperatorRector extends AbstractRector implements ConfigurableRectorInterface, MinPhpVersionInterface
{
    use PreservesFluentNewline;

    /**
     * Opt in to trusting phpdoc-derived non-nullability (e.g. Eloquent `@property`).
     * Off by default: a stale `@property` would let the rule strip a load-bearing
     * `?->` and PHPStan would not catch it (it trusts the same annotation).
     */
    public const string TRUST_PHPDOC_TYPES = 'trust_phpdoc_types';

    private bool $trustPhpDocTypes = false;

    public function configure(array $configuration): void
    {
        // Strict opt-in: only a literal `true` enables phpdoc trust. Casting would let
        // a truthy string like 'false' silently turn it on, and trusting stale phpdoc
        // can strip a load-bearing `?->` and introduce a runtime null dereference.
        $trust = $configuration[self::TRUST_PHPDOC_TYPES] ?? false;
        Assert::boolean($trust);
        $this->trustPhpDocTypes = $trust;
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Remove the nullsafe operator when the receiver can never be null',
            [
                new ConfiguredCodeSample(
                    <<<'CODE_SAMPLE'
return $this->resource->poster?->original;
CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
return $this->resource->poster->original;
CODE_SAMPLE,
                    [self::TRUST_PHPDOC_TYPES => false],
                ),
            ],
        );
    }

    /** @return array<class-string<Node>> */
    public function getNodeTypes(): array
    {
        return [NullsafePropertyFetch::class, NullsafeMethodCall::class];
    }

    public function refactor(Node $node): ?Node
    {
        if (! $node instanceof NullsafePropertyFetch && ! $node instanceof NullsafeMethodCall) {
            return null;
        }

        $scope = $node->getAttribute(AttributeKey::SCOPE);
        if (! $scope instanceof Scope) {
            return null;
        }

        $receiverType = $this->resolveReceiverType($node->var, $scope);
        if (! $receiverType instanceof Type) {
            return null;
        }

        // Only act when the receiver is definitely a non-null object access.
        // containsNull() guards union-with-null (the operator is load-bearing);
        // isObject()->yes() guards mixed / error / never / scalar receivers.
        if (TypeCombinator::containsNull($receiverType)) {
            return null;
        }

        if (! $receiverType->isObject()->yes()) {
            return null;
        }

        $replacement = $node instanceof NullsafePropertyFetch
            ? new PropertyFetch($node->var, $node->name)
            : new MethodCall($node->var, $node->name, $node->args);

        if ($replacement instanceof MethodCall) {
            $this->preserveFluentNewline($replacement);
        }

        $this->mirrorComments($replacement, $node);
        $this->preserveFormatting($replacement, $node);

        return $replacement;
    }

    /**
     * Rector prints a node of a new class from scratch, which drops the comments and line breaks
     * inside the chain. With an original node of the same class it reuses the source tokens, so
     * the `?->` token has to become `->` there.
     */
    private function preserveFormatting(PropertyFetch|MethodCall $replacement, NullsafePropertyFetch|NullsafeMethodCall $node): void
    {
        $original = $node->getAttribute(AttributeKey::ORIGINAL_NODE);
        if (! $original instanceof NullsafePropertyFetch && ! $original instanceof NullsafeMethodCall) {
            return;
        }

        // The printer can put a second pair of braces around a changed `{...}` name.
        if (! $original->name instanceof Identifier) {
            return;
        }

        $tokens = $this->getFile()->getOldTokens();

        for ($position = $original->var->getEndTokenPos() + 1; $position < $original->name->getStartTokenPos(); $position++) {
            if (! $tokens[$position]->is(T_NULLSAFE_OBJECT_OPERATOR)) {
                continue;
            }

            $tokens[$position]->id = T_OBJECT_OPERATOR;
            $tokens[$position]->text = '->';

            $replacement->setAttribute(AttributeKey::ORIGINAL_NODE, $original instanceof NullsafePropertyFetch
                ? new PropertyFetch($original->var, $original->name, $original->getAttributes())
                : new MethodCall($original->var, $original->name, $original->args, $original->getAttributes()));

            return;
        }
    }

    /**
     * Types come from the raw Scope methods: Rector's getType()/getNativeType() wrappers
     * drop `null` from `?Foo` in some cases, which would strip a load-bearing `?->`.
     * getNativeType (default) ignores phpdoc, so a stale `@property` resolves to `mixed`
     * and is left alone; trust_phpdoc_types opts into the phpdoc-aware getType.
     *
     * Only a variable is read from the scope. PHPStan treats the receiver of `?->` as non-null
     * while it processes the expression, and the scope remembers that answer if an extension
     * asks for the receiver in that window. A property or a call is resolved from its
     * declaration, and any other receiver keeps its `?->`.
     */
    private function resolveReceiverType(Expr $receiver, Scope $scope): ?Type
    {
        if ($receiver instanceof Variable) {
            // An unset variable reads as null, but its type only covers the branches that set it.
            return is_string($receiver->name) && $scope->hasVariableType($receiver->name)->yes()
                ? $this->resolveScopeType($receiver, $scope)
                : null;
        }

        if ($receiver instanceof PropertyFetch || $receiver instanceof NullsafePropertyFetch || $receiver instanceof StaticPropertyFetch) {
            return $this->resolvePropertyType($receiver, $scope);
        }

        if ($receiver instanceof MethodCall || $receiver instanceof NullsafeMethodCall || $receiver instanceof StaticCall) {
            return $this->resolveReturnType($receiver, $scope);
        }

        return null;
    }

    private function resolvePropertyType(PropertyFetch|NullsafePropertyFetch|StaticPropertyFetch $receiver, Scope $scope): ?Type
    {
        if (! $receiver->name instanceof Identifier) {
            return null;
        }

        $ownerType = $this->resolveOwnerType($receiver, $scope);
        if (! $ownerType instanceof Type) {
            return null;
        }

        $property = $receiver instanceof StaticPropertyFetch
            ? $scope->getStaticPropertyReflection($ownerType, $receiver->name->toString())
            : $scope->getInstancePropertyReflection($ownerType, $receiver->name->toString());

        return $this->trustPhpDocTypes ? $property?->getReadableType() : $property?->getNativeType();
    }

    private function resolveReturnType(MethodCall|NullsafeMethodCall|StaticCall $receiver, Scope $scope): ?Type
    {
        if (! $receiver->name instanceof Identifier) {
            return null;
        }

        $ownerType = $this->resolveOwnerType($receiver, $scope);
        $methodName = $receiver->name->toString();
        if (! $ownerType instanceof Type || ! $ownerType->hasMethod($methodName)->yes()) {
            return null;
        }

        $variant = ParametersAcceptorSelector::selectFromArgs(
            $scope,
            $receiver->getArgs(),
            $ownerType->getMethod($methodName, $scope)->getVariants(),
        );

        if ($this->trustPhpDocTypes) {
            return $variant->getReturnType();
        }

        return $variant instanceof ExtendedParametersAcceptor ? $variant->getNativeReturnType() : null;
    }

    /**
     * The type that the property or method of a receiver is read from. A nullable one makes the
     * receiver nullable too: `$a->b->c` is null when `$a->b` is.
     */
    private function resolveOwnerType(
        PropertyFetch|NullsafePropertyFetch|StaticPropertyFetch|MethodCall|NullsafeMethodCall|StaticCall $receiver,
        Scope $scope,
    ): ?Type {
        if ($receiver instanceof StaticPropertyFetch || $receiver instanceof StaticCall) {
            return $receiver->class instanceof Name ? $scope->resolveTypeByName($receiver->class) : null;
        }

        $ownerType = $receiver->var instanceof New_ || $receiver->var instanceof FuncCall
            ? $this->resolveScopeType($receiver->var, $scope)
            : $this->resolveReceiverType($receiver->var, $scope);

        return $ownerType instanceof Type && ! TypeCombinator::containsNull($ownerType) ? $ownerType : null;
    }

    private function resolveScopeType(Expr $expr, Scope $scope): Type
    {
        return $this->trustPhpDocTypes ? $scope->getType($expr) : $scope->getNativeType($expr);
    }

    public function provideMinPhpVersion(): int
    {
        return PhpVersion::PHP_80;
    }
}
