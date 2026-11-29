<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Rector\CodeQuality\Support;

use PHPStan\Reflection\FunctionReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParameterReflection;
use SplFileObject;

/**
 * Finds a parameter whose default PHP deprecates relying on, so
 * {@see \Hihaho\RectorRules\Rector\CodeQuality\RemoveDefaultValuedArgumentRector}
 * keeps its argument even when it equals the default.
 *
 * Since PHP 8.4 the CSV functions emit a deprecation when `$escape` is left out,
 * because its default will change. Rector's own `AddEscapeArgumentRector` (php84 set)
 * adds the argument back, so dropping it would also fight that rule on every run.
 *
 * @internal
 */
final readonly class DeprecatedImplicitDefault
{
    private const string CSV_ESCAPE_PARAMETER = 'escape';

    /** @var list<string> */
    private const array CSV_FUNCTIONS = ['str_getcsv', 'fgetcsv', 'fputcsv'];

    /** @var list<string> */
    private const array CSV_METHODS = ['fgetcsv', 'fputcsv', 'setcsvcontrol'];

    public function isDeprecatedToOmit(MethodReflection|FunctionReflection $calleeReflection, ParameterReflection $parameter): bool
    {
        if ($parameter->getName() !== self::CSV_ESCAPE_PARAMETER) {
            return false;
        }

        $calleeName = strtolower($calleeReflection->getName());

        if ($calleeReflection instanceof FunctionReflection) {
            return in_array($calleeName, self::CSV_FUNCTIONS, true);
        }

        return in_array($calleeName, self::CSV_METHODS, true)
            && $calleeReflection->getDeclaringClass()->is(SplFileObject::class);
    }
}
