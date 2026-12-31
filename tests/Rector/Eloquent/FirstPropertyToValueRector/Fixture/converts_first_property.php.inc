<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article> $query
 */
function converts_first_property(Builder $query): void
{
    $title = $query->first()?->title;
    $title = $query->where('active', true)->latest()->first()?->title;
    $title = $query->first()?->{Article::HEADLINE};
    $title = $query->first('title')?->title;
    $title = $query->first(['title'])?->title;
    $title = $query->select('title')->first()?->title;
    $title = $query->first()?->title ?? 'Untitled';
    $title = $query->first()->title ?? 'Untitled';
    $title = $query->firstOrFail()->title;
    $title = $query->sole()->title;
    $title = Article::first()?->title;
    $year = $query->firstOrFail()->published_at->year;
    $year = $query->first()?->published_at?->year;
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Article> $query
 */
function converts_first_property(Builder $query): void
{
    $title = $query->value('title');
    $title = $query->where('active', true)->latest()->value('title');
    $title = $query->value(Article::HEADLINE);
    $title = $query->value('title');
    $title = $query->value('title');
    $title = $query->select('title')->value('title');
    $title = $query->value('title') ?? 'Untitled';
    $title = $query->value('title') ?? 'Untitled';
    $title = $query->valueOrFail('title');
    $title = $query->soleValue('title');
    $title = Article::value('title');
    $year = $query->valueOrFail('published_at')->year;
    $year = $query->value('published_at')?->year;
}

?>
