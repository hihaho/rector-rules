<?php

namespace App;

use SplFileObject;

// PHP 8.4 deprecates leaving out the escape argument of the CSV functions, so an
// explicit escape stays even though it equals the default.
function run(string $line, $handle, SplFileObject $file): array
{
    $first = str_getcsv($line, escape: '\\');
    $second = str_getcsv($line, ',', '"', '\\');
    $third = fgetcsv($handle, escape: '\\');
    $file->setCsvControl(',', '"', '\\');

    return [$first, $second, $third, $file->fgetcsv(escape: '\\')];
}

?>
