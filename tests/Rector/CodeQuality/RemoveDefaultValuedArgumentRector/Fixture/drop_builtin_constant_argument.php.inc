<?php

namespace App;

// A constant PHP itself defines cannot change under the call, so it is dropped like a
// literal when it equals the default.
function run(array $items): int
{
    return count($items, COUNT_NORMAL);
}

?>
-----
<?php

namespace App;

// A constant PHP itself defines cannot change under the call, so it is dropped like a
// literal when it equals the default.
function run(array $items): int
{
    return count($items);
}

?>
