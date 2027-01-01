<?php

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\FacadeToHelperFunctionRector\Fixture;

use App\Support\Config as config;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

use function App\Support\cache as supportCache;
use function session;

function convert_with_other_imports(): void
{
    Cache::get('key');
    Session::get('key');
}

?>
-----
<?php

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\FacadeToHelperFunctionRector\Fixture;

use App\Support\Config as config;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

use function App\Support\cache as supportCache;
use function session;

function convert_with_other_imports(): void
{
    cache()->get('key');
    session()->get('key');
}

?>
