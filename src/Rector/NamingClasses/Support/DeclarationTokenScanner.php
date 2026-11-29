<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\NamingClasses\Support;

use CompileError;
use PhpToken;

/**
 * Reads what the corpus scan needs from a file, the class-like names it declares and its
 * classes as `ClassDeclaration`s, from PHP's own tokenizer instead of a full parse.
 *
 * Building a php-parser syntax tree and resolving every name in it was most of what a
 * cold scan cost, and the scan reads four values per class. `TOKEN_PARSE` runs PHP's own
 * parser over the file, so the tokens come with the context only a parser has (`enum` and
 * other soft keywords used as names are plain identifiers), and a file PHP cannot parse
 * comes back as null for the caller to hand to php-parser instead. That includes a file
 * PHP's parser rejects with a `CompileError` (`public public $x;`), not only a `ParseError`.
 *
 * The answers match php-parser with `NameResolver` for every file PHP can parse: a named
 * class-like anywhere outside another class-like, its namespace as written, and an
 * `extends` resolved through the file's class imports.
 *
 * @internal not public API; may change in any release
 *
 * @see \Hihaho\RectorRules\Tests\Rector\NamingClasses\Support\DeclarationTokenScannerTest
 */
final class DeclarationTokenScanner
{
    /** `{` and the two string-interpolation openers that `}` closes. */
    private const array OPENING_BRACES = [123, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES];

    private const int CLOSING_BRACE = 125;

    private const array CLASS_LIKE_KEYWORDS = [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM];

    private const array CLASS_MODIFIERS = [T_ABSTRACT, T_FINAL, T_READONLY];

    private const array NAME_TOKENS = [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE];

    /** @var array<PhpToken> */
    private array $tokens = [];

    private string $namespace = '';

    /**
     * Class imports of the current namespace, lowercased alias => imported name.
     *
     * @var array<string, string>
     */
    private array $imports = [];

    private ?string $importGroupPrefix = null;

    private int $depth = 0;

    /**
     * The brace depth at which a `use` imports rather than uses a trait or binds a closure
     * variable: 0, or 1 inside a braced `namespace Foo { }`.
     */
    private int $importDepth = 0;

    /**
     * The index of the `{` that opens the body of the last class-like found, or -1.
     */
    private int $classLikeBodyStart = -1;

    /**
     * The brace depth outside the class-like body the walk is in, or null outside one. The
     * php-parser walk stops at a class-like, so a class declared inside one of its methods
     * is not a declaration of the file.
     */
    private ?int $classLikeBodyDepth = null;

    /** @var list<string> */
    private array $names = [];

    /** @var list<ClassDeclaration> */
    private array $classes = [];

    /**
     * @return array{names: list<string>, classes: list<ClassDeclaration>}|null  null when PHP cannot parse the file
     */
    public function scan(string $contents): ?array
    {
        try {
            $this->tokens = PhpToken::tokenize($contents, TOKEN_PARSE);
        } catch (CompileError) {
            return null;
        }

        $this->namespace = '';
        $this->imports = [];
        $this->depth = 0;
        $this->importDepth = 0;
        $this->classLikeBodyStart = -1;
        $this->classLikeBodyDepth = null;
        $this->names = [];
        $this->classes = [];

        $count = count($this->tokens);

        for ($index = 0; $index < $count; ++$index) {
            $index = $this->visit($index);
        }

        $declarations = ['names' => $this->names, 'classes' => $this->classes];

        $this->tokens = [];
        $this->names = [];
        $this->classes = [];

        return $declarations;
    }

    /**
     * Handles the token at the index and returns the index of the last token it consumed.
     */
    private function visit(int $index): int
    {
        $id = $this->tokens[$index]->id;

        if (in_array($id, self::OPENING_BRACES, true)) {
            if ($index === $this->classLikeBodyStart) {
                $this->classLikeBodyDepth = $this->depth;
            }

            ++$this->depth;

            return $index;
        }

        if ($id === self::CLOSING_BRACE) {
            --$this->depth;

            if ($this->depth === $this->classLikeBodyDepth) {
                $this->classLikeBodyDepth = null;
            }

            return $index;
        }

        if ($id === T_NAMESPACE) {
            return $this->enterNamespace($index);
        }

        // A closure binds variables with `use (...)`; an import never has a `(` after `use`.
        if ($id === T_USE && $this->depth === $this->importDepth && ! $this->isTokenAt($this->nextSignificant($index), '(')) {
            return $this->readImports($index);
        }

        if (in_array($id, self::CLASS_LIKE_KEYWORDS, true) && $this->classLikeBodyDepth === null) {
            $this->readClassLike($index);
            $this->classLikeBodyStart = $this->bodyStartOf($index);
        }

        return $index;
    }

    private function enterNamespace(int $index): int
    {
        $this->namespace = '';
        $this->imports = [];

        $cursor = $this->nextSignificant($index);

        if ($this->isTokenAt($cursor, [T_STRING, T_NAME_QUALIFIED])) {
            $this->namespace = $this->tokens[$cursor]->text;
            $cursor = $this->nextSignificant($cursor);
        }

        // `namespace Foo { }` scopes its imports to the braces, `namespace Foo;` to the rest
        // of the file.
        $this->importDepth = $this->isTokenAt($cursor, '{') ? $this->depth + 1 : $this->depth;

        // Leave the `{` or `;` to the main loop, so the brace is counted.
        return $cursor - 1;
    }

    /**
     * `use A\B;`, `use A\B as C, D;` or `use A\{B, C as D};`. Function and constant
     * imports are skipped: an `extends` only ever names a class.
     */
    private function readImports(int $index): int
    {
        $cursor = $this->nextSignificant($index);

        if ($this->isTokenAt($cursor, [T_FUNCTION, T_CONST])) {
            return $this->skipTo($cursor, [';']);
        }

        $this->importGroupPrefix = null;

        while (isset($this->tokens[$cursor]) && ! $this->tokens[$cursor]->is(';')) {
            $cursor = $this->readImportClause($cursor);
        }

        return $cursor;
    }

    private function readImportClause(int $cursor): int
    {
        $token = $this->tokens[$cursor];

        if ($this->importGroupPrefix !== null && $token->is([T_FUNCTION, T_CONST])) {
            return $this->skipTo($cursor, [',', '}']);
        }

        if (! $token->is(self::NAME_TOKENS)) {
            return $this->nextSignificant($cursor);
        }

        $name = ltrim($token->text, '\\');
        $after = $this->nextSignificant($cursor);

        if ($this->importGroupPrefix === null && $this->isTokenAt($after, T_NS_SEPARATOR)) {
            $this->importGroupPrefix = $name . '\\';

            return $this->nextSignificant($after);
        }

        $importedName = ($this->importGroupPrefix ?? '') . $name;
        $alias = $this->shortNameOf($importedName);

        if ($this->isTokenAt($after, T_AS)) {
            $aliasIndex = $this->nextSignificant($after);
            $alias = $this->tokens[$aliasIndex]->text ?? $alias;
            $after = $this->nextSignificant($aliasIndex);
        }

        $this->imports[strtolower($alias)] = $importedName;

        return $after;
    }

    private function readClassLike(int $index): void
    {
        $nameIndex = $this->nextSignificant($index);

        // Only a declaration names itself right after the keyword. That leaves out an
        // anonymous class and `Foo::class`; `$object->class` is not a keyword under
        // `TOKEN_PARSE` in the first place.
        if (! $this->isTokenAt($nameIndex, T_STRING)) {
            return;
        }

        $shortName = $this->tokens[$nameIndex]->text;
        $fqcn = $this->namespace === '' ? $shortName : $this->namespace . '\\' . $shortName;

        $this->names[] = $fqcn;

        if (! $this->tokens[$index]->is(T_CLASS)) {
            return;
        }

        $this->classes[] = new ClassDeclaration(
            $fqcn,
            $shortName,
            $this->parentOf($nameIndex),
            $this->isAbstract($this->previousSignificant($index)),
        );
    }

    private function parentOf(int $nameIndex): ?string
    {
        $extendsIndex = $this->nextSignificant($nameIndex);

        if (! $this->isTokenAt($extendsIndex, T_EXTENDS)) {
            return null;
        }

        $parentIndex = $this->nextSignificant($extendsIndex);

        if (! $this->isTokenAt($parentIndex, self::NAME_TOKENS)) {
            return null;
        }

        return $this->resolveClassName($this->tokens[$parentIndex]->text);
    }

    private function isAbstract(int $modifierIndex): bool
    {
        for ($cursor = $modifierIndex; $this->isTokenAt($cursor, self::CLASS_MODIFIERS); $cursor = $this->previousSignificant($cursor)) {
            if ($this->tokens[$cursor]->is(T_ABSTRACT)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The first `{` after a class-like keyword, outside the parentheses of an anonymous
     * class's constructor arguments, which can hold closures.
     */
    private function bodyStartOf(int $keywordIndex): int
    {
        $parentheses = 0;

        for ($cursor = $keywordIndex + 1; isset($this->tokens[$cursor]); ++$cursor) {
            $token = $this->tokens[$cursor];

            if ($token->is('(')) {
                ++$parentheses;
            } elseif ($token->is(')')) {
                --$parentheses;
            } elseif ($parentheses === 0 && $token->is('{')) {
                return $cursor;
            }
        }

        return -1;
    }

    /**
     * The same resolution `NameResolver` applies to a class name.
     */
    private function resolveClassName(string $name): string
    {
        if (str_starts_with($name, '\\')) {
            return substr($name, 1);
        }

        if (strncasecmp($name, 'namespace\\', 10) === 0) {
            return $this->qualify(substr($name, 10));
        }

        $separator = strpos($name, '\\');
        $firstSegment = $separator === false ? $name : substr($name, 0, $separator);
        $imported = $this->imports[strtolower($firstSegment)] ?? null;

        if ($imported === null) {
            return $this->qualify($name);
        }

        return $separator === false ? $imported : $imported . substr($name, $separator);
    }

    private function qualify(string $name): string
    {
        return $this->namespace === '' ? $name : $this->namespace . '\\' . $name;
    }

    private function shortNameOf(string $name): string
    {
        $position = strrpos($name, '\\');

        return $position === false ? $name : substr($name, $position + 1);
    }

    /**
     * @param  int|string|list<int|string>  $kind
     */
    private function isTokenAt(int $index, int|string|array $kind): bool
    {
        return isset($this->tokens[$index]) && $this->tokens[$index]->is($kind);
    }

    /**
     * @param  list<string>  $stopTokens
     */
    private function skipTo(int $cursor, array $stopTokens): int
    {
        while (isset($this->tokens[$cursor]) && ! $this->tokens[$cursor]->is($stopTokens)) {
            ++$cursor;
        }

        return $cursor;
    }

    private function nextSignificant(int $index): int
    {
        do {
            ++$index;
        } while (isset($this->tokens[$index]) && $this->tokens[$index]->isIgnorable());

        return $index;
    }

    private function previousSignificant(int $index): int
    {
        do {
            --$index;
        } while (isset($this->tokens[$index]) && $this->tokens[$index]->isIgnorable());

        return $index;
    }
}
