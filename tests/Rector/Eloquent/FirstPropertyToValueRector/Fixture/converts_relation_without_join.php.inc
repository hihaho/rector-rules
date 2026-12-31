<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @param HasMany<Article, Model> $articles
 * @param BelongsTo<Article, Model> $article
 */
function converts_relation_without_join(HasMany $articles, BelongsTo $article): void
{
    $title = $articles->where('active', true)->first()?->title;
    $title = $article->first()?->title;
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @param HasMany<Article, Model> $articles
 * @param BelongsTo<Article, Model> $article
 */
function converts_relation_without_join(HasMany $articles, BelongsTo $article): void
{
    $title = $articles->where('active', true)->value('title');
    $title = $article->value('title');
}

?>
