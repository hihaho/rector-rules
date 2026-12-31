<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source;

use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Model;

/** @property int $id */
#[CollectedBy(ArticleCollection::class)]
final class CollectedArticle extends Model {}
