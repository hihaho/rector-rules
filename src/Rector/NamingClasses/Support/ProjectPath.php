<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\NamingClasses\Support;

/**
 * Paths the way the scan's caches store them: relative to the directory Rector runs in, which
 * is the project root. A cache restored into another checkout of the same project, on a CI
 * runner, in a worktree or behind a container mount, then still describes the same files.
 * Rector keys its own cache the same way. A path outside the project stays as it is.
 *
 * @internal not public API; may change in any release
 *
 * @see \Hihaho\RectorRules\Tests\Rector\NamingClasses\Support\ProjectPathTest
 */
final readonly class ProjectPath
{
    private string $root;

    /**
     * The root as given and as resolved: on macOS the system temp dir is a symlink, so a path
     * under it and the working directory spell the same place differently.
     *
     * @var list<string>
     */
    private array $roots;

    public function __construct(?string $root = null)
    {
        $workingDirectory = getcwd();

        $this->root = rtrim($root ?? ($workingDirectory === false ? '' : $workingDirectory), '/\\');

        $resolvedRoot = $this->root === '' ? false : realpath($this->root);

        $this->roots = $resolvedRoot === false || $resolvedRoot === $this->root
            ? [$this->root]
            : [$this->root, $resolvedRoot];
    }

    public function relative(string $path): string
    {
        if ($this->root === '') {
            return $path;
        }

        $relative = $this->relativeToRoot($path);

        if ($relative !== null) {
            return $relative;
        }

        $resolvedPath = realpath($path);

        if ($resolvedPath === false || $resolvedPath === $path) {
            return $path;
        }

        return $this->relativeToRoot($resolvedPath) ?? $path;
    }

    public function absolute(string $path): string
    {
        if ($this->root === '' || $this->isAbsolute($path)) {
            return $path;
        }

        return $this->root . DIRECTORY_SEPARATOR . $path;
    }

    /**
     * The same relative form for every path string in a configuration value, such as
     * `Option::SKIP`, which mixes rule classes, paths and lists of paths.
     */
    public function relativeIn(mixed $value): mixed
    {
        if (is_string($value)) {
            return $this->relative($value);
        }

        if (! is_array($value)) {
            return $value;
        }

        $relative = [];

        foreach ($value as $key => $item) {
            $relative[is_string($key) ? $this->relative($key) : $key] = $this->relativeIn($item);
        }

        return $relative;
    }

    private function relativeToRoot(string $path): ?string
    {
        foreach ($this->roots as $root) {
            if (rtrim($path, '/\\') === $root) {
                return '.';
            }

            foreach (['/', '\\'] as $separator) {
                // Forward slashes on every system, so a key written on Windows matches one
                // written elsewhere. A Windows file function accepts them as well.
                if (str_starts_with($path, $root . $separator)) {
                    return str_replace('\\', '/', substr($path, strlen($root) + 1));
                }
            }
        }

        return null;
    }

    private function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('#^[A-Za-z]:[\\\\/]#', $path) === 1;
    }
}
