<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source;

use Illuminate\Database\Eloquent\Model;

final class Country extends Model
{
    protected $primaryKey = 'code';
}
