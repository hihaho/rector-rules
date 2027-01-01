<?php

namespace App;

use Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveDefaultValuedArgumentRector\Source\Vendor\CallRecorder;

function checkRecorded(CallRecorder $recorder): void
{
    $recorder->assertRecorded('saved', 1);
}
-----
<?php

namespace App;

use Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveDefaultValuedArgumentRector\Source\Vendor\CallRecorder;

function checkRecorded(CallRecorder $recorder): void
{
    $recorder->assertRecorded('saved');
}
