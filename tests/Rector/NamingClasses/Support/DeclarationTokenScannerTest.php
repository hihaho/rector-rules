<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\NamingClasses\Support;

use FilesystemIterator;
use Hihaho\RectorRules\Rector\NamingClasses\Support\ClassDeclaration;
use Hihaho\RectorRules\Rector\NamingClasses\Support\DeclarationTokenScanner;
use Iterator;
use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The scanner replaces a php-parser walk, so php-parser with `NameResolver`, walked the way
 * the corpus scan walked it, is the reference for every answer it gives.
 */
final class DeclarationTokenScannerTest extends TestCase
{
    #[DataProvider('provideSources')]
    public function test_reads_what_php_parser_reads(string $source): void
    {
        $this->assertEquals($this->parserDeclarations($source), (new DeclarationTokenScanner())->scan($source));
    }

    /**
     * @return Iterator<string, array{string}>
     */
    public static function provideSources(): Iterator
    {
        yield 'imported parent' => [<<<'PHP'
            <?php
            namespace App\Notifications;
            use Illuminate\Notifications\Notification;
            final class OrderShipped extends Notification {}
            PHP];

        yield 'aliased parent, matched case-insensitively' => [<<<'PHP'
            <?php
            namespace App\Mail;
            use Illuminate\Mail\Mailable as BaseMail;
            class Welcome extends basemail {}
            PHP];

        yield 'qualified parent through an imported namespace' => [<<<'PHP'
            <?php
            namespace App\Http;
            use Illuminate\Http\Resources;
            class PostResource extends Resources\Json\JsonResource {}
            PHP];

        yield 'fully qualified, relative and unqualified parents' => [<<<'PHP'
            <?php
            namespace App\Console;
            class First extends \Illuminate\Console\Command {}
            class Second extends namespace\First {}
            class Third extends Second {}
            PHP];

        yield 'group import with aliases, functions and constants' => [<<<'PHP'
            <?php
            namespace App;
            use Illuminate\{Console\Command, Mail\Mailable as Mail, function collect, const SEPARATOR};
            use function Illuminate\Support\tap;
            use const Illuminate\Support\FOO;
            class One extends Command {}
            class Two extends Mail {}
            class Three extends collect {}
            PHP];

        yield 'several imports in one statement and a leading backslash' => [<<<'PHP'
            <?php
            namespace App;
            use \Illuminate\Console\Command, Illuminate\Mail\Mailable;
            use \Illuminate\Notifications\{Notification};
            class One extends Command {}
            class Two extends Mailable {}
            class Three extends Notification {}
            PHP];

        yield 'imports do not cross namespaces' => [<<<'PHP'
            <?php
            namespace App\One;
            use Illuminate\Console\Command;
            class First extends Command {}
            namespace App\Two;
            class Second extends Command {}
            PHP];

        yield 'braced namespaces and the global one' => [<<<'PHP'
            <?php
            namespace App\One {
                use Illuminate\Console\Command;
                class First extends Command {}
            }
            namespace {
                use Illuminate\Mail\Mailable;
                class Second extends Mailable {}
            }
            PHP];

        yield 'no namespace' => [<<<'PHP'
            <?php
            use Illuminate\Console\Command;
            class Report extends Command {}
            interface Contract {}
            PHP];

        yield 'anonymous classes are not declarations' => [<<<'PHP'
            <?php
            namespace App;
            $one = new class extends Base {};
            $two = new readonly class {};
            $three = new #[Attribute] class(1) extends Base {};
            $four = new class {
                public function make(): object
                {
                    return new class {};
                }
            };
            final class Named {}
            PHP];

        yield 'the class keyword as a constant or property name' => [<<<'PHP'
            <?php
            namespace App;
            $name = Foo::class;
            $other = $object->class;
            $third = $object?->class;
            class Real extends Foo {}
            PHP];

        yield 'interfaces, traits and enums declare names but are not classes' => [<<<'PHP'
            <?php
            namespace App;
            interface Shippable extends \Countable {}
            trait Ships {}
            enum Status: string { case Open = 'open'; }
            enum Plain {}
            PHP];

        yield 'modifiers and attributes' => [<<<'PHP'
            <?php
            namespace App;
            abstract class One {}
            final class Two extends One {}
            readonly class Three {}
            #[Attribute]
            abstract readonly class Four extends One {}
            /** A docblock between the modifier and the keyword */
            final /* comment */ readonly class Five {}
            PHP];

        yield 'a class declared inside a function or a condition' => [<<<'PHP'
            <?php
            namespace App;
            function register(): void
            {
                class Inner extends \Exception {}
            }
            if (! class_exists(Polyfill::class)) {
                class Polyfill {}
            }
            PHP];

        yield 'trait uses and closure bindings are not imports' => [<<<'PHP'
            <?php
            namespace App;
            use Illuminate\Console\Command;
            class Report extends Command
            {
                use \App\Concerns\Command;

                public function handle(): void
                {
                    $callback = function () use ($value) {};
                }
            }
            class Next extends Command {}
            PHP];

        yield 'a closure binding outside any function is not an import' => [<<<'PHP'
            <?php
            namespace App;
            $callback = function () use ($value) { return Base::make($value); };
            use Illuminate\Console\Command;
            class Report extends Command {}
            class Next extends Base {}
            PHP];

        yield 'a closure binding in a braced namespace is not an import' => [<<<'PHP'
            <?php
            namespace App {
                $callback = function () use ($value) { return $value; };
                use Illuminate\Console\Command;
                class Report extends Command {}
            }
            PHP];

        yield 'a class declared inside a class-like is not a declaration of the file' => [<<<'PHP'
            <?php
            namespace App;
            class Outer
            {
                public function make(): void
                {
                    class Inner extends Outer {}
                }
            }
            trait Helpers
            {
                public function make(): void
                {
                    class FromTrait {}
                }
            }
            $object = new class (function () { return 1; }) {
                public function __construct(public \Closure $factory) {}

                public function make(): void
                {
                    class FromAnonymous {}
                }
            };
            class After extends Outer {}
            PHP];

        yield 'braces inside strings and heredocs' => [<<<'PHP'
            <?php
            namespace App;
            $text = "{$object->name} ${legacy} {";
            $heredoc = <<<TEXT
                {$object->method()} }
                TEXT;
            use Illuminate\Console\Command;
            class Report extends Command {}
            PHP];

        yield 'soft keywords used as names' => [<<<'PHP'
            <?php
            namespace App;
            class Enum
            {
                public function enum(): void {}
                public function list(): void {}
                const CLASS_NAME = 'class';
            }
            class Next extends Enum {}
            PHP];

        yield 'halt compiler' => [<<<'PHP'
            <?php
            namespace App;
            class Before {}
            __halt_compiler(); class After {}
            PHP];
    }

    public function test_returns_null_for_a_file_php_cannot_parse(): void
    {
        $this->assertNull((new DeclarationTokenScanner())->scan("<?php\n\nclass Broken extends {\n"));
    }

    public function test_returns_null_for_a_file_php_rejects_with_a_compile_error(): void
    {
        $scanner = new DeclarationTokenScanner();

        $this->assertNull($scanner->scan("<?php\n\nclass Broken { public public \$value; }\n"));
        $this->assertNull($scanner->scan("<?php\n\nabstract final class Broken {}\n"));
    }

    public function test_reads_what_php_parser_reads_across_real_code(): void
    {
        // Real code finds the combinations nobody writes a fixture for.
        $root = dirname(__DIR__, 4);
        $scanner = new DeclarationTokenScanner();
        $compared = 0;

        foreach (['src', 'tests', 'vendor/nikic/php-parser/lib', 'vendor/rector/rector/rules'] as $directory) {
            foreach ($this->phpFilesIn($root . '/' . $directory) as $filePath) {
                $source = (string) file_get_contents($filePath);

                $this->assertEquals($this->parserDeclarations($source), $scanner->scan($source), $filePath);

                ++$compared;
            }
        }

        $this->assertGreaterThan(500, $compared);
    }

    /**
     * @return list<string>
     */
    private function phpFilesIn(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $filePaths = [];

        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $fileInfo) {
            if ($fileInfo instanceof SplFileInfo && $fileInfo->getExtension() === 'php') {
                $filePaths[] = $fileInfo->getPathname();
            }
        }

        return $filePaths;
    }

    /**
     * The php-parser walk the corpus scan used before the scanner.
     *
     * @return array{names: list<string>, classes: list<ClassDeclaration>}
     */
    private function parserDeclarations(string $source): array
    {
        $statements = (new ParserFactory())->createForNewestSupportedVersion()->parse($source);

        $this->assertNotNull($statements);

        $collector = new class extends NodeVisitorAbstract {
            /** @var list<ClassLike> */
            public array $classLikes = [];

            public function enterNode(Node $node): ?int
            {
                if (! $node instanceof ClassLike) {
                    return null;
                }

                if ($node->namespacedName instanceof Name) {
                    $this->classLikes[] = $node;
                }

                return NodeVisitor::DONT_TRAVERSE_CHILDREN;
            }
        };

        (new NodeTraverser(new NameResolver(), $collector))->traverse($statements);

        $names = [];
        $classes = [];

        foreach ($collector->classLikes as $classLike) {
            if ($classLike->namespacedName instanceof Name) {
                $names[] = $classLike->namespacedName->toString();
            }

            if (! $classLike instanceof Class_) {
                continue;
            }

            $declaration = ClassDeclaration::fromNode($classLike);

            if ($declaration instanceof ClassDeclaration) {
                $classes[] = $declaration;
            }
        }

        return ['names' => $names, 'classes' => $classes];
    }
}
