<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\ArticleCollection;
use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Author;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param Builder<Article> $query
 * @param Collection<int, Article> $articles
 * @param ArticleCollection<int, Article> $custom
 */
function converts_model_keys(Builder $query, Collection $articles, ArticleCollection $custom, Author $author): void
{
    $query->whereIn('id', $articles->modelKeys());
    $query->orWhereIn('author_id', $articles->modelKeys());
    $query->whereIn(column: 'id', values: $articles->modelKeys());
    $query->whereIn('id', $custom->modelKeys());
    $query->whereIn('id', $author->articles->modelKeys());
    Article::whereIn('id', Article::query()->get()->modelKeys());
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\ArticleCollection;
use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Author;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @param Builder<Article> $query
 * @param Collection<int, Article> $articles
 * @param ArticleCollection<int, Article> $custom
 */
function converts_model_keys(Builder $query, Collection $articles, ArticleCollection $custom, Author $author): void
{
    $query->whereIntegerInRaw('id', $articles->modelKeys());
    $query->orWhereIntegerInRaw('author_id', $articles->modelKeys());
    $query->whereIntegerInRaw(column: 'id', values: $articles->modelKeys());
    $query->whereIntegerInRaw('id', $custom->modelKeys());
    $query->whereIntegerInRaw('id', $author->articles->modelKeys());
    Article::whereIntegerInRaw('id', Article::query()->get()->modelKeys());
}

?>
