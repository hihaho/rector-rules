<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source;

use Illuminate\Database\Eloquent\Casts\AsCollection;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $summary
 * @property ArticleStatus $status
 * @property Collection<array-key, mixed> $options
 * @property Carbon $published_at
 * @property Price $price
 * @property-read int $comments_count
 */
final class Article extends Model
{
    public const string HEADLINE = 'title';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ArticleStatus::class,
            'options' => AsCollection::class,
            'published_at' => 'datetime',
            'price' => PriceCast::class,
        ];
    }

    protected function getSlugAttribute(string $slug): string
    {
        return $this->title . '-' . $slug;
    }

    protected function summary(): Attribute
    {
        return Attribute::get(fn (): string => $this->title);
    }
}
