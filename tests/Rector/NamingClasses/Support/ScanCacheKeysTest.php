<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\NamingClasses\Support;

use Hihaho\RectorRules\Rector\NamingClasses\Support\CorpusFiles;
use Hihaho\RectorRules\Rector\NamingClasses\Support\ProjectPath;
use Hihaho\RectorRules\Rector\NamingClasses\Support\ScanCacheKeys;
use Rector\Testing\PHPUnit\AbstractLazyTestCase;

/**
 * The difference between the two keys is the whole design: a decision depends on what every
 * file in the corpus declares, a file's syntax depends only on that file. Keying declarations
 * per corpus state is what made an edit re-read everything, so it is pinned here. Neither key
 * may depend on where the checkout lives, or a cache restored on another machine never hits.
 */
final class ScanCacheKeysTest extends AbstractLazyTestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/hihaho-scan-cache-keys-' . bin2hex(random_bytes(6));

        mkdir($this->directory, 0o777, true);
    }

    protected function tearDown(): void
    {
        $filePaths = glob($this->directory . '/*');

        foreach ($filePaths === false ? [] : $filePaths as $filePath) {
            unlink($filePath);
        }

        rmdir($this->directory);

        parent::tearDown();
    }

    public function test_a_change_in_what_the_corpus_declares_changes_the_decisions_key(): void
    {
        $keys = $this->keys();

        $this->assertNotSame(
            $keys->cacheKeyFor('a-rule', [$this->directory], 'one-declarations-digest'),
            $keys->cacheKeyFor('a-rule', [$this->directory], 'another-declarations-digest'),
        );
    }

    public function test_two_checkouts_of_the_same_project_get_the_same_keys(): void
    {
        // A CI runner restores the cache another runner wrote, into a checkout at another path.
        $keysAt = static function (string $root): array {
            $keys = new ScanCacheKeys(new CorpusFiles(), 'a-package-fingerprint', new ProjectPath($root));

            return [
                $keys->cacheKeyFor('a-rule', [$root . '/src', $root . '/tests'], 'a-declarations-digest'),
                $keys->declarationCacheKeyFor([$root . '/src', $root . '/tests']),
            ];
        };

        $this->assertSame($keysAt('/home/runner/work/app'), $keysAt('/builds/app'));
    }

    public function test_the_two_keys_are_not_the_same(): void
    {
        $this->writeFile('Alpha.php', 'Alpha');

        $keys = $this->keys();

        $this->assertNotSame(
            $keys->cacheKeyFor('a-rule', [$this->directory], 'a-declarations-digest'),
            $keys->declarationCacheKeyFor([$this->directory]),
        );
    }

    public function test_each_rule_gets_its_own_decisions_key(): void
    {
        $this->writeFile('Alpha.php', 'Alpha');

        $keys = $this->keys();

        $this->assertNotSame(
            $keys->cacheKeyFor('one-rule', [$this->directory], 'a-declarations-digest'),
            $keys->cacheKeyFor('another-rule', [$this->directory], 'a-declarations-digest'),
        );
    }

    public function test_no_package_fingerprint_means_no_caching(): void
    {
        // Rather than write an entry that nothing can invalidate.
        $this->writeFile('Alpha.php', 'Alpha');

        $keys = new ScanCacheKeys(new CorpusFiles(), null);

        $this->assertNull($keys->cacheKeyFor('a-rule', [$this->directory], 'a-declarations-digest'));
        $this->assertNull($keys->declarationCacheKeyFor([$this->directory]));
    }

    public function test_declarations_are_shared_across_rules(): void
    {
        // Syntax does not depend on which rule asked, so all four rules reuse one entry.
        $this->writeFile('Alpha.php', 'Alpha');

        $keys = $this->keys();
        $key = $keys->declarationCacheKeyFor([$this->directory]);

        $this->assertNotNull($key);
        $this->assertSame($key, $keys->declarationCacheKeyFor([$this->directory]));
    }

    public function test_a_widened_destination_suffix_set_changes_the_declarations_key(): void
    {
        // A wider set means files that were skipped unparsed might now matter, so entries
        // recorded under the narrower set must not be reused.
        $this->writeFile('Alpha.php', 'Alpha');

        $corpusFiles = new CorpusFiles();
        $keys = new ScanCacheKeys($corpusFiles, 'a-package-fingerprint');

        $before = $keys->declarationCacheKeyFor([$this->directory]);

        $corpusFiles->widenTo(['Listener']);

        $this->assertNotSame($before, $keys->declarationCacheKeyFor([$this->directory]));
    }

    public function test_clear_cache_makes_the_main_process_rescan(): void
    {
        $this->assertTrue($this->clearedFor(['vendor/bin/rector', 'process', 'src', '--clear-cache']));
    }

    public function test_clear_cache_does_not_make_a_parallel_worker_rescan(): void
    {
        // Rector hands --clear-cache on to every worker, which starts only after the main
        // process has rescanned and stored the result. Honouring it there repeats the walk
        // once per worker process.
        $this->assertFalse($this->clearedFor(
            ['vendor/bin/rector', 'worker', '--dry-run', '--clear-cache', '--port', '12345', '--identifier', 'abc', 'src'],
        ));
    }

    public function test_without_clear_cache_nothing_is_cleared(): void
    {
        $this->assertFalse($this->clearedFor(['vendor/bin/rector', 'process', 'src']));
        $this->assertFalse($this->clearedFor(['vendor/bin/rector', 'worker', '--port', '12345', 'src']));
    }

    /**
     * @param  list<string>  $argv
     */
    private function clearedFor(array $argv): bool
    {
        $originalArgv = $_SERVER['argv'] ?? null;
        $_SERVER['argv'] = $argv;

        try {
            return $this->keys()->cacheWasCleared();
        } finally {
            $_SERVER['argv'] = $originalArgv;
        }
    }

    private function keys(): ScanCacheKeys
    {
        return new ScanCacheKeys(new CorpusFiles(), 'a-package-fingerprint');
    }

    private function writeFile(string $fileName, string $className): void
    {
        file_put_contents(
            $this->directory . '/' . $fileName,
            "<?php\n\nnamespace App\\Corpus;\n\nclass {$className}\n{\n}\n"
        );

        clearstatcache();
    }
}
