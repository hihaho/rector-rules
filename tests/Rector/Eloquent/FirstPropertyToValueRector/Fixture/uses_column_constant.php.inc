<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Post> $query
 * @param Builder<Post|Article> $either
 */
function uses_column_constant(Builder $query, Builder $either): void
{
    $title = $query->first()?->title;
    $title = $query->sole()->title;
    $body = $query->first([Post::TEXT])?->body;
    $body = $query->firstOrFail(Post::TEXT)->body;
    // No public constant named after the column holds its name.
    $body = $query->first()?->body;
    $slug = $query->first()?->slug;
    $summary = $query->first()?->summary;
    // Its value is known only at runtime.
    $note = $query->first()?->note;
    // Inherited from Eloquent.
    $createdAt = $query->first()?->created_at;
    // No single named model.
    $title = $either->first()?->title;
    $anonymous = new class extends Post {};
    $title = $anonymous->newQuery()->first()?->title;
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Post;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<Post> $query
 * @param Builder<Post|Article> $either
 */
function uses_column_constant(Builder $query, Builder $either): void
{
    $title = $query->value(\Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Post::TITLE);
    $title = $query->soleValue(\Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Post::TITLE);
    $body = $query->value(Post::TEXT);
    $body = $query->valueOrFail(Post::TEXT);
    // No public constant named after the column holds its name.
    $body = $query->value('body');
    $slug = $query->value('slug');
    $summary = $query->value('summary');
    // Its value is known only at runtime.
    $note = $query->value('note');
    // Inherited from Eloquent.
    $createdAt = $query->value('created_at');
    // No single named model.
    $title = $either->value('title');
    $anonymous = new class extends Post {};
    $title = $anonymous->newQuery()->value('title');
}

?>
