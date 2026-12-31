<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source;

use Illuminate\Database\Eloquent\Model;

/** @property string $code */
final class Country extends Model
{
    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;
}
