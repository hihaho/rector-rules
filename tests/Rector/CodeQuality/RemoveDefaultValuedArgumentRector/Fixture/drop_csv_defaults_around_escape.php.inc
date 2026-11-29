<?php

namespace App;

// The other CSV defaults are still dropped around the escape argument that stays.
function run(string $line, $handle, array $fields): array
{
    $row = str_getcsv($line, separator: ',', escape: '\\');
    fputcsv($handle, $fields, ',', '"', '\\', "\n");

    return $row;
}

?>
-----
<?php

namespace App;

// The other CSV defaults are still dropped around the escape argument that stays.
function run(string $line, $handle, array $fields): array
{
    $row = str_getcsv($line, escape: '\\');
    fputcsv($handle, $fields, ',', '"', '\\');

    return $row;
}

?>
