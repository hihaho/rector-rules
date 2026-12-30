<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source;

use Illuminate\Database\Eloquent\Model;
use Override;

final class LegacyArticle extends Model
{
    #[Override]
    public function getKeyName(): string
    {
        return $this->getTable() . '_id';
    }
}
