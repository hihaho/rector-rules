<?php

namespace App;

use Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveDefaultValuedArgumentRector\Source\FirstParty\Repository;

const PAGE_SIZE = 15;

// A global constant defined in code names the value on purpose, so it stays even
// though its value equals the default today.
function run(Repository $repository): Repository
{
    return $repository->paginate(1, PAGE_SIZE);
}

?>
