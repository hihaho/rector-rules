<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\NamingClasses\Support;

use Hihaho\RectorRules\Rector\NamingClasses\Support\MainProcessDigests;
use PHPUnit\Framework\TestCase;

/**
 * A worker that takes a digest it should not have would replay decisions for a corpus it is
 * not looking at, so who publishes and who reads is pinned here.
 */
final class MainProcessDigestsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        putenv(MainProcessDigests::ENVIRONMENT_VARIABLE);
    }

    protected function tearDown(): void
    {
        putenv(MainProcessDigests::ENVIRONMENT_VARIABLE);

        parent::tearDown();
    }

    public function test_a_worker_finds_the_digest_the_main_process_published(): void
    {
        (new MainProcessDigests(isParallelWorker: false))->publish('declarations-key', 'the-digest');

        $this->assertSame('the-digest', (new MainProcessDigests(isParallelWorker: true))->find('declarations-key'));
    }

    public function test_the_main_process_never_takes_a_published_digest(): void
    {
        // A main process that inherited the variable, such as a Rector run started from a
        // worker, has a corpus of its own to work out.
        (new MainProcessDigests(isParallelWorker: false))->publish('declarations-key', 'the-digest');

        $this->assertNull((new MainProcessDigests(isParallelWorker: false))->find('declarations-key'));
    }

    public function test_a_worker_never_publishes(): void
    {
        (new MainProcessDigests(isParallelWorker: true))->publish('declarations-key', 'the-digest');

        $this->assertFalse(getenv(MainProcessDigests::ENVIRONMENT_VARIABLE));
    }

    public function test_a_digest_is_only_found_under_the_declarations_key_it_was_published_for(): void
    {
        $main = new MainProcessDigests(isParallelWorker: false);
        $main->publish('first-key', 'first-digest');
        $main->publish('second-key', 'second-digest');

        $worker = new MainProcessDigests(isParallelWorker: true);

        $this->assertSame('first-digest', $worker->find('first-key'));
        $this->assertSame('second-digest', $worker->find('second-key'));
        $this->assertNull($worker->find('another-key'));
    }

    public function test_nothing_is_handed_over_when_caching_is_disabled(): void
    {
        (new MainProcessDigests(isParallelWorker: false))->publish(null, 'the-digest');

        $this->assertFalse(getenv(MainProcessDigests::ENVIRONMENT_VARIABLE));
        $this->assertNull((new MainProcessDigests(isParallelWorker: true))->find(null));
    }

    public function test_a_malformed_variable_is_a_miss(): void
    {
        putenv(MainProcessDigests::ENVIRONMENT_VARIABLE . '={not json');

        $this->assertNull((new MainProcessDigests(isParallelWorker: true))->find('declarations-key'));
    }
}
