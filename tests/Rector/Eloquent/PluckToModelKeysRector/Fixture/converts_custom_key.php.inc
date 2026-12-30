<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Country;
use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Page;
use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Token;

function converts_custom_key(): void
{
    $ids = Country::all()->pluck('code')->all();
    $ids = Token::all()->pluck('uuid')->all();
    $ids = Page::all()->pluck('id')->all();
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Country;
use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Page;
use Hihaho\RectorRules\Tests\Rector\Eloquent\PluckToModelKeysRector\Source\Token;

function converts_custom_key(): void
{
    $ids = Country::all()->modelKeys();
    $ids = Token::all()->modelKeys();
    $ids = Page::all()->modelKeys();
}

?>
