<?php

namespace Hihaho\RectorRules\Tests\Rector\CodeQuality\FacadeToHelperFunctionRector\Fixture;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Session;

use function App\Support\{remember as Cache};
use function App\Support\config;
use function App\Support\open as session;

// An unqualified cache(), config() or session() here would call the imported function.
function skip_helper_name_imported_for_other_function(): void
{
    Cache::get('key');
    Config::get('app.name');
    Session::get('key');
}

?>
