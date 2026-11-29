<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\NamingClasses\Support;

use Hihaho\RectorRules\Rector\NamingClasses\Support\ProjectPath;
use PHPUnit\Framework\TestCase;

/**
 * Everything the scan's caches hold about a path goes through here, so a cache written in
 * one checkout is read in another only if these round trips hold.
 */
final class ProjectPathTest extends TestCase
{
    public function test_a_path_inside_the_project_becomes_relative(): void
    {
        $projectPath = new ProjectPath('/home/runner/work/app');

        $this->assertSame('src/Mail/Welcome.php', $projectPath->relative('/home/runner/work/app/src/Mail/Welcome.php'));
        $this->assertSame('.', $projectPath->relative('/home/runner/work/app'));
        $this->assertSame('.', $projectPath->relative('/home/runner/work/app/'));
    }

    public function test_a_windows_path_becomes_relative_with_forward_slashes(): void
    {
        // The same key on every system: a cache written on a Windows runner matches one
        // written on Linux, and a Windows file function accepts forward slashes.
        $projectPath = new ProjectPath('C:\\builds\\app');

        $this->assertSame('src/Mail/Welcome.php', $projectPath->relative('C:\\builds\\app\\src\\Mail\\Welcome.php'));
        $this->assertSame('src/Mail/Welcome.php', $projectPath->relative('C:\\builds\\app/src/Mail\\Welcome.php'));
    }

    public function test_a_path_outside_the_project_stays_as_it_is(): void
    {
        $projectPath = new ProjectPath('/home/runner/work/app');

        $this->assertSame('/home/runner/work/application/src/Welcome.php', $projectPath->relative('/home/runner/work/application/src/Welcome.php'));
        $this->assertSame('src/Welcome.php', $projectPath->relative('src/Welcome.php'));
    }

    public function test_a_relative_path_is_read_back_inside_the_project(): void
    {
        $projectPath = new ProjectPath('/builds/app');

        $this->assertSame('/builds/app' . DIRECTORY_SEPARATOR . 'src/Welcome.php', $projectPath->absolute('src/Welcome.php'));
        $this->assertSame('/elsewhere/Welcome.php', $projectPath->absolute('/elsewhere/Welcome.php'));
    }

    public function test_every_path_in_a_configuration_value_becomes_relative(): void
    {
        $projectPath = new ProjectPath('/home/runner/work/app');

        $this->assertSame(
            ['src/Generated/*', 'App\Rector\SomeRector' => ['src/Legacy.php', '/opt/shared.php'], 42],
            $projectPath->relativeIn([
                '/home/runner/work/app/src/Generated/*',
                'App\Rector\SomeRector' => ['/home/runner/work/app/src/Legacy.php', '/opt/shared.php'],
                42,
            ]),
        );
    }

    public function test_a_symlinked_spelling_of_the_project_is_recognised(): void
    {
        // On macOS the system temp dir is a symlink: the working directory comes back
        // resolved while paths built from sys_get_temp_dir() do not.
        $directory = sys_get_temp_dir() . '/hihaho-project-path-' . bin2hex(random_bytes(6));
        mkdir($directory . '/src', 0o777, true);
        touch($directory . '/src/Welcome.php');

        try {
            $resolved = (string) realpath($directory);

            $this->assertSame('src/Welcome.php', (new ProjectPath($resolved))->relative($directory . '/src/Welcome.php'));
            $this->assertSame('src/Welcome.php', (new ProjectPath($directory))->relative($resolved . '/src/Welcome.php'));
        } finally {
            unlink($directory . '/src/Welcome.php');
            rmdir($directory . '/src');
            rmdir($directory);
        }
    }
}
