<?php

namespace App;

use Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveDefaultValuedArgumentRector\Source\FirstParty\Repository;

// A class constant names the value on purpose: when the constant changes, the call
// must follow it, so it stays even though its value equals the default today.
final class ReportExporter
{
    private const array SYNC_OPTIONS = [];

    private const int PAGE_SIZE = 15;

    public function run(Repository $repository): Repository
    {
        return $repository->sync('report', self::SYNC_OPTIONS)->paginate(1, self::PAGE_SIZE);
    }
}

?>
