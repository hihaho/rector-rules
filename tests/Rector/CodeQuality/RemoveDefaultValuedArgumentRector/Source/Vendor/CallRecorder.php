<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveDefaultValuedArgumentRector\Source\Vendor;

/**
 * Stands in for a test fake that asserts how often something ran.
 */
final class CallRecorder
{
    /** @var list<string> */
    private array $calls = [];

    public function assertRecordedTimes(string $call, int $times = 1): bool
    {
        return count(array_keys($this->calls, $call, true)) === $times;
    }

    public static function assertStaticTimes(string $call, int $times = 1): bool
    {
        return strlen($call) === $times;
    }

    public function assertRecorded(string $call, int $times = 1): bool
    {
        return $this->assertRecordedTimes($call, $times);
    }
}
