<?php

declare(strict_types=1);

use Hihaho\RectorRules\Rector\Eloquent\PluckToModelKeysRector;
use Hihaho\RectorRules\Rector\Eloquent\WhereInToWhereIntegerInRawRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->import(__DIR__ . '/../../../../../config/config.php');
    $rectorConfig->rule(PluckToModelKeysRector::class);
    $rectorConfig->rule(WhereInToWhereIntegerInRawRector::class);
};
