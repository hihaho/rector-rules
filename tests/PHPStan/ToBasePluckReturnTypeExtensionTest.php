<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\PHPStan;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * PHPStan reports an `assertType()` that does not hold as an error. It runs in its own process,
 * because PHPStan's `TypeInferenceTestCase` leaves state behind that changes the Rector tests.
 */
final class ToBasePluckReturnTypeExtensionTest extends TestCase
{
    #[Test]
    public function it_types_the_plucked_key(): void
    {
        $root = dirname(__DIR__, 2);
        $process = new Process([
            PHP_BINARY,
            $root . '/vendor/phpstan/phpstan/phpstan',
            'analyse',
            '--configuration=' . __DIR__ . '/data/to-base-pluck.neon',
            '--memory-limit=1G',
            '--no-progress',
        ], $root, timeout: 120);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getOutput() . $process->getErrorOutput());
    }
}
