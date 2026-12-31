<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Illuminate\Database\Eloquent\Model;

/**
 * @property bool $active
 */
final class ArticleWithCastProperty extends Model
{
    protected $casts = ['active' => 'boolean'];
}

function converts_context_free_cast(): void
{
    $status = Article::query()->first()?->status;
    $options = Article::query()->first()?->options;
    $active = ArticleWithCastProperty::query()->first()?->active;
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;
use Illuminate\Database\Eloquent\Model;

/**
 * @property bool $active
 */
final class ArticleWithCastProperty extends Model
{
    protected $casts = ['active' => 'boolean'];
}

function converts_context_free_cast(): void
{
    $status = Article::query()->value('status');
    $options = Article::query()->value('options');
    $active = ArticleWithCastProperty::query()->value('active');
}

?>
