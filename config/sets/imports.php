<?php

declare(strict_types=1);

use Hihaho\RectorRules\Rector\Import\AliasImportRector;
use Illuminate\Database\Eloquent\Builder as EloquentQueryBuilder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Rector\Config\RectorConfig;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->ruleWithConfiguration(AliasImportRector::class, [
        EloquentQueryBuilder::class => 'EloquentQueryBuilder',
        QueryBuilder::class => 'QueryBuilder',
        EloquentCollection::class => 'EloquentCollection',
    ]);
};
