<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $body
 * @property string $summary
 * @property string $note
 * @property Carbon $created_at
 */
class Post extends Model
{
    public const string TITLE = 'title';

    public const string SLUG = 'url_slug';

    public const string TEXT = 'body';

    /** @phpstan-ignore constant.notFound */
    public const string NOTE = \COLUMN_DEFINED_AT_RUNTIME;

    private const string SUMMARY = 'summary';

    public function describesSummary(string $column): bool
    {
        return $column === self::SUMMARY;
    }
}
