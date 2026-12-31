<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\BuilderFromAttribute;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\BuilderFromMethod;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\BuilderFromProperty;

function skip_model_with_custom_builder(): void
{
    $ids = BuilderFromMethod::pluck('id');
    $ids = BuilderFromMethod::query()->pluck('id');
    $ids = BuilderFromAttribute::pluck('id');
    $ids = BuilderFromAttribute::query()->pluck('id');
    $ids = BuilderFromProperty::pluck('id');
    $ids = BuilderFromProperty::query()->pluck('id');
}
