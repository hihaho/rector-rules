<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * A PHPStan extension that knows the column types overrules the model's properties, which
 * carry the type after casts.
 *
 * Runs the Rector CLI in a child process, because an in-process test cannot load the
 * extension: see FirstPartyFlagArgumentToNamedRectorPropertyReceiverTest.
 */
final class WhereInToWhereIntegerInRawRectorStoredTypeTest extends TestCase
{
    public function test_the_stored_type_overrules_the_property_type(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Subprocess Rector invocation is not exercised on the Windows CI leg.');
        }

        $processedSource = $this->runRector();

        $this->assertStringContainsString("Article::whereIn('author_id', [1, 2]);", $processedSource);
        $this->assertStringContainsString("Article::whereIn('imported_id', [1, 2]);", $processedSource);
        $this->assertStringContainsString("Article::whereIntegerInRaw('reference', [1, 2]);", $processedSource);
        $this->assertStringContainsString("Article::whereIntegerInRaw('id', [1, 2]);", $processedSource);
        $this->assertStringContainsString("Article::whereIntegerInRaw('id', Article::query()->get()->modelKeys());", $processedSource);
        $this->assertStringContainsString("Article::whereNotIn('id', Article::query()->get()->modelKeys());", $processedSource);
    }

    private function runRector(): string
    {
        $root = dirname(__DIR__, 4);
        $article = Article::class;

        // Rector keeps its cache in the temp directory. A directory of its own keeps a Rector
        // run elsewhere from clearing that cache halfway through this one.
        $workingDirectory = sys_get_temp_dir() . '/storedtype_' . bin2hex(random_bytes(8));
        mkdir($workingDirectory);
        $sourceFile = $workingDirectory . '/source.php';
        file_put_contents($sourceFile, <<<PHP
            <?php

            use {$article};

            Article::whereIn('author_id', [1, 2]);
            Article::whereIn('reference', [1, 2]);
            Article::whereIn('imported_id', [1, 2]);
            Article::whereIn('id', [1, 2]);
            Article::whereIn('id', Article::query()->get()->modelKeys());
            Article::whereNotIn('id', Article::query()->get()->modelKeys());
            PHP);

        $process = new Process(
            [PHP_BINARY, $root . '/vendor/bin/rector', 'process', $sourceFile, '--config', __DIR__ . '/config/stored_type_rule.php', '--clear-cache'],
            $root,
            ['PAO_DISABLE' => '1', 'TMPDIR' => $workingDirectory],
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
