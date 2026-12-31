<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Price;
use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\PriceCast;
use Illuminate\Database\Eloquent\Model;

/**
 * @property Price $price
 */
final class ArticleWithPriceProperty extends Model
{
    protected $casts = ['price' => PriceCast::class];
}

function skip_value_from_other_columns(): void
{
    $value = Article::query()->first()?->slug;
    $value = Article::query()->first()?->summary;
    $value = Article::query()->first()?->price;
    $value = Article::query()->first()?->comments_count;
    $value = Article::query()->first()?->unknown;
    $value = ArticleWithPriceProperty::query()->first()?->price;
}
