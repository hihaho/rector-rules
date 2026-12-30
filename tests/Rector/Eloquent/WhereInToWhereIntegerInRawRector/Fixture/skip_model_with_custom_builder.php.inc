<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\BuilderFromAttribute;
use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\BuilderFromMethod;
use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\BuilderFromProperty;

function skip_model_with_custom_builder(): void
{
    BuilderFromMethod::whereIn('id', [1, 2]);
    BuilderFromMethod::query()->whereIn('id', [1, 2]);
    BuilderFromAttribute::whereIn('id', [1, 2]);
    BuilderFromAttribute::query()->whereIn('id', [1, 2]);
    BuilderFromProperty::whereIn('id', [1, 2]);
    BuilderFromProperty::query()->whereIn('id', [1, 2]);
}
