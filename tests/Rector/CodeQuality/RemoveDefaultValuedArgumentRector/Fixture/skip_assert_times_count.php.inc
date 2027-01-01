<?php

namespace App;

use Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveDefaultValuedArgumentRector\Source\Vendor\CallRecorder;

function checkCounts(CallRecorder $recorder): void
{
    $recorder->assertRecordedTimes('saved', 1);
    $recorder->assertRecordedTimes('saved', times: 1);
    CallRecorder::assertStaticTimes('saved', 1);
}
