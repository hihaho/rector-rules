<?php

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\CodeQuality\RemoveUnnecessaryNullsafeOperatorRector\Source\FluentBuilder;

function skip_variable_set_in_one_branch(bool $condition): ?string
{
    if ($condition) {
        $builder = new FluentBuilder();
    }

    return $builder?->get();
}

function skip_chain_on_variable_set_in_one_branch(bool $condition): ?string
{
    if ($condition) {
        $builder = new FluentBuilder();
    }

    return $builder?->select('id')?->get();
}
