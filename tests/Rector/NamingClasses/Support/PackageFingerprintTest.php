<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\NamingClasses\Support;

use Hihaho\RectorRules\Rector\NamingClasses\Support\PackageFingerprint;
use PHPUnit\Framework\TestCase;

/**
 * The fingerprint is in every cache key, so anything in it that belongs to one machine makes
 * a cache restored on another machine miss.
 */
final class PackageFingerprintTest extends TestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir() . '/hihaho-package-fingerprint-' . bin2hex(random_bytes(6));

        mkdir($this->directory . '/one/src/Rector', 0o777, true);
        mkdir($this->directory . '/two/src/Rector', 0o777, true);
    }

    protected function tearDown(): void
    {
        foreach (['one', 'two'] as $copy) {
            $filePaths = glob($this->directory . '/' . $copy . '/src/Rector/*');

            foreach ($filePaths === false ? [] : $filePaths as $filePath) {
                unlink($filePath);
            }

            rmdir($this->directory . '/' . $copy . '/src/Rector');
            rmdir($this->directory . '/' . $copy . '/src');
            rmdir($this->directory . '/' . $copy);
        }

        rmdir($this->directory);

        parent::tearDown();
    }

    public function test_where_the_packages_are_installed_does_not_matter(): void
    {
        $this->writeSource('one', 'SomeRector.php', '<?php // rule');

        $this->assertSame(
            $this->fingerprint($this->installed('/home/runner/work/app/vendor'), 'one'),
            $this->fingerprint($this->installed('/builds/app/vendor'), 'one'),
        );
    }

    public function test_another_package_reference_changes_the_fingerprint(): void
    {
        $this->writeSource('one', 'SomeRector.php', '<?php // rule');

        $this->assertNotSame(
            $this->fingerprint($this->installed('/app/vendor'), 'one'),
            $this->fingerprint($this->installed('/app/vendor', 'another-reference'), 'one'),
        );
    }

    public function test_where_and_when_the_rule_sources_were_written_does_not_matter(): void
    {
        $this->writeSource('one', 'SomeRector.php', '<?php // rule');
        $this->writeSource('two', 'SomeRector.php', '<?php // rule');
        touch($this->directory . '/two/src/Rector/SomeRector.php', time() - 3600);
        clearstatcache();

        $this->assertSame(
            $this->fingerprint($this->installed('/app/vendor'), 'one'),
            $this->fingerprint($this->installed('/app/vendor'), 'two'),
        );
    }

    public function test_an_edited_rule_source_changes_the_fingerprint(): void
    {
        $this->writeSource('one', 'SomeRector.php', '<?php // rule');
        $this->writeSource('two', 'SomeRector.php', '<?php // edited rule');

        $this->assertNotSame(
            $this->fingerprint($this->installed('/app/vendor'), 'one'),
            $this->fingerprint($this->installed('/app/vendor'), 'two'),
        );
    }

    /**
     * @param  list<array<mixed>>  $installed
     */
    private function fingerprint(array $installed, string $copy): ?string
    {
        return (new PackageFingerprint($installed, $this->directory . '/' . $copy . '/src'))->resolve();
    }

    /**
     * The shape of `InstalledVersions::getAllRawData()`.
     *
     * @return list<array<mixed>>
     */
    private function installed(string $vendorDirectory, string $reference = 'a-reference'): array
    {
        return [[
            'root' => ['name' => 'acme/app', 'install_path' => dirname($vendorDirectory), 'reference' => 'root-reference'],
            'versions' => [
                'hihaho/rector-rules' => ['version' => '1.7.0.0', 'reference' => $reference, 'install_path' => $vendorDirectory . '/hihaho/rector-rules'],
                'rector/rector' => ['version' => '2.9.2.0', 'reference' => 'rector-reference', 'install_path' => $vendorDirectory . '/rector/rector'],
            ],
        ]];
    }

    private function writeSource(string $copy, string $fileName, string $contents): void
    {
        file_put_contents($this->directory . '/' . $copy . '/src/Rector/' . $fileName, $contents);
    }
}
