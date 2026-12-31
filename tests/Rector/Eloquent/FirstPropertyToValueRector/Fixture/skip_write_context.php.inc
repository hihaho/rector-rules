<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\FirstPropertyToValueRector\Source\Article;

function skip_write_context(): void
{
    Article::query()->firstOrFail()->title = 'New';
    Article::query()->firstOrFail()->title .= '!';
    Article::query()->firstOrFail()->id++;
    Article::query()->firstOrFail()->options['color'] = 'red';
    $isset = isset(Article::query()->firstOrFail()->title);
    $isset = isset(Article::query()->first()?->title);
    unset(Article::query()->firstOrFail()->title);
    $title = &Article::query()->firstOrFail()->title;
    $titles = [&Article::query()->firstOrFail()->title];
    foreach (Article::query()->firstOrFail()->options as &$option) {}
    settype(Article::query()->firstOrFail()->title, 'string');
}
