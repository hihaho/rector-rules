<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $title
 */
final class BuilderArticle extends Model
{
    protected static string $builder = ReversedBuilder::class;
}
