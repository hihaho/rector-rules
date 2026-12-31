<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\CollectedArticle;

function skip_model_with_custom_collection(): void
{
    $ids = CollectedArticle::all()->pluck('id')->all();
    $ids = CollectedArticle::query()->get()->pluck('id')->all();
}
