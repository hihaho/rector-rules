<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $author_id
 * @property int|null $editor_id
 * @property int $imported_id
 * @property string $reference
 * @property int|string $legacy_id
 */
final class Article extends Model
{
    public const string AUTHOR_ID = 'author_id';
}
