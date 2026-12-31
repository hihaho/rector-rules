<?php

declare(strict_types=1);

use Hihaho\RectorRules\Rector\Eloquent\WhereInToWhereIntegerInRawRector;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->import(__DIR__ . '/../../../../../config/config.php');
    $rectorConfig->phpstanConfig(__DIR__ . '/phpstan-extension.neon');
    $rectorConfig->rule(WhereInToWhereIntegerInRawRector::class);
};
