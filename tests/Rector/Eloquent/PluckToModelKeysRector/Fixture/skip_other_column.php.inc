<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Country;
use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\LegacyArticle;
use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Token;

function skip_other_column(string $column): void
{
    $ids = Article::all()->pluck('title')->all();
    $ids = Article::all()->pluck($column)->all();
    $ids = Article::all()->pluck('comments.id')->all();
    $ids = Country::all()->pluck('id')->all();
    $ids = Token::all()->pluck('id')->all();
    $ids = LegacyArticle::all()->pluck('id')->all();
}
