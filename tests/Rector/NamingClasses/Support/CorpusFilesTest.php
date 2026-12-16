<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\NamingClasses\Support;

use Hihaho\RectorRules\Rector\NamingClasses\Support\CorpusFiles;
use Rector\Testing\PHPUnit\AbstractLazyTestCase;

/**
 * The stat digest, the content hash and the settled check decide whether a cached parse of
 * a file is reused. If they are wrong, a run replays declarations taken from different code,
 * so they are pinned here rather than only through the index that consumes them.
 */
final class CorpusFilesTest extends AbstractLazyTestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/hihaho-corpus-files-' . bin2hex(random_bytes(6));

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

    public function test_the_same_bytes_hash_the_same_whenever_they_were_written(): void
    {
        // What a fresh checkout looks like: the same file, a new modification time.
        $path = $this->writeFile('Alpha.php', 'Alpha');
        $before = $this->contentHash($path);

        touch($path, time() - 3600);
        clearstatcache(true, $path);

        $this->assertNotNull($before);
        $this->assertSame($before, $this->contentHash($path));
    }

    public function test_an_edit_of_the_same_length_changes_the_content_hash(): void
    {
        // The case the stat digest cannot see when it lands in the same second.
        $path = $this->writeFile('Alpha.php', 'Alpha');
        $before = $this->contentHash($path);

        $this->writeFile('Alpha.php', 'Gamma');

        $this->assertNotSame($before, $this->contentHash($path));
    }

    public function test_an_edit_that_changes_a_file_length_changes_the_stat_digest(): void
    {
        $path = $this->writeFile('Alpha.php', 'Alpha');
        $before = $this->statDigest($path);

        $this->writeFile('Alpha.php', 'AlphaWithALongerName');

        $this->assertNotSame($before, $this->statDigest($path));
    }

    public function test_a_file_written_this_second_is_not_settled(): void
    {
        // Modification times are second-granular, so a file touched in the current second
        // may still be edited without its stat digest moving.
        $path = $this->writeFile('Alpha.php', 'Alpha');

        // Try again when the clock reaches the next second before the check is done.
        do {
            $second = time();

            touch($path, $second);
            clearstatcache(true, $path);

            $corpusFiles = new CorpusFiles();
            $corpusFiles->in([$this->directory]);
            $isSettled = $corpusFiles->isFileSettled($this->corpusPath($corpusFiles, $path));
        } while (time() !== $second);

        $this->assertFalse($isSettled);
    }

    public function test_a_file_that_predates_this_second_is_settled(): void
    {
        $path = $this->writeFile('Alpha.php', 'Alpha');

        touch($path, time() - 5);
        clearstatcache(true, $path);

        $corpusFiles = new CorpusFiles();
        $corpusFiles->in([$this->directory]);

        $this->assertTrue($corpusFiles->isFileSettled($this->corpusPath($corpusFiles, $path)));
    }

    private function contentHash(string $path): ?string
    {
        // A fresh instance every time: a reused one would answer from the read it already did.
        return (new CorpusFiles())->contentHashOf($path);
    }

    private function statDigest(string $path): ?string
    {
        $corpusFiles = new CorpusFiles();
        $corpusFiles->in([$this->directory]);

        return $corpusFiles->digestOf($this->corpusPath($corpusFiles, $path));
    }

    /**
     * The walk reports paths the way the directory iterator spells them, which on Windows is
     * not how the test wrote them.
     */
    private function corpusPath(CorpusFiles $corpusFiles, string $path): string
    {
        foreach ($corpusFiles->in([$this->directory]) as $filePath) {
            if (basename($filePath) === basename($path)) {
                return $filePath;
            }
        }

        self::fail(sprintf('%s is not in the corpus', basename($path)));
    }

    private function writeFile(string $fileName, string $className): string
    {
        $path = $this->directory . '/' . $fileName;

        file_put_contents($path, "<?php\n\nnamespace App\\Corpus;\n\nclass {$className}\n{\n}\n");
        clearstatcache(true, $path);

        return $path;
    }
}
