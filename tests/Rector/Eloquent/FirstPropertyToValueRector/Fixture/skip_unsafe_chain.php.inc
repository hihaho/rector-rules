<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;

function skip_unsafe_chain(): void
{
    $title = Article::query()->join('authors', 'authors.id', '=', 'articles.author_id')->first()?->title;
    $title = Article::query()->leftJoin('authors', 'authors.id', '=', 'articles.author_id')->first()?->title;
    $title = Article::query()->with('author')->first()?->title;
    $title = Article::query()->distinct()->first()?->title;
    $title = Article::query()->union(Article::query())->first()?->title;
    $title = Article::query()->from('drafts')->first()?->title;
    $title = Article::query()->toBase()->first()?->title;
    $title = Article::query()->first(['id'])?->title;
    $title = Article::query()->first(['id', 'title'])?->title;
}
