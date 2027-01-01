<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector;

use Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Source\ArticleResource;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * A PHPStan extension that asks for the type of a receiver must not make a nullable one look
 * non-null.
 *
 * Runs the Rector CLI in a child process, because an in-process test cannot load the
 * extension: see FirstPartyFlagArgumentToNamedRectorPropertyReceiverTest.
 */
final class RemoveUnnecessaryNullsafeOperatorRectorReceiverAskingTest extends TestCase
{
    #[DataProvider('provideTrustPhpDocTypes')]
    public function test_a_nullable_receiver_keeps_its_operator(string $trustPhpDocTypes): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Subprocess Rector invocation is not exercised on the Windows CI leg.');
        }

        $nullable = [
            '$resource->maybePoster?->original',
            '$resource->maybePoster?->caption()',
            '$resource->maybePoster?->inner?->value',
            '$resource->maybePoster->inner?->value',
            '($resource->maybePoster ?? null)?->original',
        ];

        $processedSource = $this->runRector([...$nullable, '$resource->poster?->original'], $trustPhpDocTypes);

        foreach ($nullable as $expression) {
            $this->assertStringContainsString("= {$expression};", $processedSource);
        }

        $this->assertStringContainsString('= $resource->poster->original;', $processedSource);
    }

    /** @return iterable<string, array{string}> */
    public static function provideTrustPhpDocTypes(): iterable
    {
        yield 'native types' => ['0'];
        yield 'phpdoc types' => ['1'];
    }

    /** @param list<string> $expressions */
    private function runRector(array $expressions, string $trustPhpDocTypes): string
    {
        $root = dirname(__DIR__, 4);
        $resource = ArticleResource::class;
        $assignments = '';
        foreach ($expressions as $index => $expression) {
            $assignments .= "    \$value{$index} = {$expression};\n";
        }

        // Rector keeps its cache in the temp directory. A directory of its own keeps a Rector
        // run elsewhere from clearing that cache halfway through this one.
        $workingDirectory = sys_get_temp_dir() . '/nullsafe_' . bin2hex(random_bytes(8));
        mkdir($workingDirectory);
        $sourceFile = $workingDirectory . '/source.php';
        file_put_contents($sourceFile, "<?php\n\nfunction run(\\{$resource} \$resource): void\n{\n{$assignments}}\n");

        $process = new Process(
            [PHP_BINARY, $root . '/vendor/bin/rector', 'process', $sourceFile, '--config', __DIR__ . '/config/receiver_asking_rule.php', '--clear-cache'],
            $root,
            ['PAO_DISABLE' => '1', 'TMPDIR' => $workingDirectory, 'TRUST_PHPDOC_TYPES' => $trustPhpDocTypes],
            timeout: 180,
        );
        $process->run();

        $processedSource = (string) file_get_contents($sourceFile);
        new Filesystem()->deleteDirectory($workingDirectory);

        $this->assertTrue(
            $process->isSuccessful(),
            'Rector CLI failed: ' . $process->getOutput() . $process->getErrorOutput(),
        );

        return $processedSource;
    }
}
