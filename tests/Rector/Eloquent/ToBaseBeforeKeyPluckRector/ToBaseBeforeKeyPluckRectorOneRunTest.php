<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * With the PHPStan extension of this package, the plucked keys are integers before and after
 * `toBase()` is added, so the `whereIn()` that uses them is converted in the same run.
 *
 * Runs the Rector CLI in a child process, because an in-process test cannot load the
 * extension: see FirstPartyFlagArgumentToNamedRectorPropertyReceiverTest.
 */
final class ToBaseBeforeKeyPluckRectorOneRunTest extends TestCase
{
    public function test_one_run_converts_the_query_that_uses_the_keys(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('Subprocess Rector invocation is not exercised on the Windows CI leg.');
        }

        $processedSource = $this->runRector();

        $this->assertStringContainsString("\$ids = Article::query()->toBase()->pluck('id');", $processedSource);
        $this->assertStringContainsString("Article::query()->whereIntegerInRaw('id', \$ids);", $processedSource);
        $this->assertStringContainsString("whereIntegerInRaw('id', Article::query()->toBase()->pluck('id'));", $processedSource);
    }

    private function runRector(): string
    {
        $root = dirname(__DIR__, 4);
        $article = Article::class;

        // Rector keeps its cache in the temp directory. A directory of its own keeps a Rector
        // run elsewhere from clearing that cache halfway through this one.
        $workingDirectory = sys_get_temp_dir() . '/onerun_' . bin2hex(random_bytes(8));
        mkdir($workingDirectory);
        $sourceFile = $workingDirectory . '/source.php';
        file_put_contents($sourceFile, <<<PHP
            <?php

            use {$article};

            \$ids = Article::query()->pluck('id');
            Article::query()->whereIn('id', \$ids);
            Article::query()->whereIn('id', Article::query()->pluck('id'));
            PHP);

        $process = new Process(
            [PHP_BINARY, $root . '/vendor/bin/rector', 'process', $sourceFile, '--config', __DIR__ . '/config/one_run_rule.php', '--clear-cache'],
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
