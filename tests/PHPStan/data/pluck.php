<?php

declare(strict_types=1);

namespace Hihaho\RectorRules\Tests\PHPStan\Data;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\BuilderFromMethod;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Country;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Label;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\RuntimeTable;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Token;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

use function PHPStan\Testing\assertType;

/**
 * @param Builder<Article> $query
 * @param HasMany<Article, Model> $relation
 */
function integerKeysOfModels(Builder $query, HasMany $relation): void
{
    assertType('Illuminate\Support\Collection<int, int>', $query->pluck('id'));
    assertType('Illuminate\Support\Collection<int, int>', $query->pluck('articles.id'));
    assertType('Illuminate\Support\Collection<int, int>', $query->pluck('id', null));
    assertType('Illuminate\Support\Collection<int, int>', $query->where('active', true)->pluck(Article::ID));
    assertType('Illuminate\Support\Collection<int, int>', $relation->pluck('id'));
    assertType('Illuminate\Support\Collection<int, int>', Article::query()->pluck('id'));
    assertType('Illuminate\Support\Collection<int, int>', RuntimeTable::query()->pluck('id'));
}

/**
 * @param Builder<Article> $query
 * @param Builder<Model> $models
 * @param array{string} $keys
 */
function otherValuesOfModels(Builder $query, Builder $models, array $keys): void
{
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $query->pluck('id', 'slug'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $query->pluck('id', ...$keys));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $query->pluck('title'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $query->get()->pluck('id'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $models->pluck('id'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', Country::query()->pluck('code'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', Token::query()->pluck('id'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', Label::query()->pluck('id'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', BuilderFromMethod::query()->pluck('id'));
}
