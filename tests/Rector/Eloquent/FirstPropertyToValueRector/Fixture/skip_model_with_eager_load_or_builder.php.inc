<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\BuilderArticle;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $title
 */
final class EagerArticle extends Model
{
    protected $with = ['author'];
}

function skip_model_with_eager_load_or_builder(): void
{
    $title = EagerArticle::query()->first()?->title;
    $title = BuilderArticle::query()->first()?->title;
    $title = BuilderArticle::first()?->title;
}
