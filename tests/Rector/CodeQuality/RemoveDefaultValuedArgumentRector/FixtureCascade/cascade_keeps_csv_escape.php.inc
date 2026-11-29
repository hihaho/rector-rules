<?php

namespace App;

// The cascade drops the defaults before the escape argument and names the escape,
// which stays because PHP 8.4 deprecates leaving it out.
function run(string $line): array
{
    return str_getcsv($line, ',', '"', '\\');
}

?>
-----
<?php

namespace App;

// The cascade drops the defaults before the escape argument and names the escape,
// which stays because PHP 8.4 deprecates leaving it out.
function run(string $line): array
{
    return str_getcsv($line, escape: '\\');
}

?>
