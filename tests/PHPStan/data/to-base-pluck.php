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
use Illuminate\Database\Query\Builder as QueryBuilder;

use function PHPStan\Testing\assertType;

/**
 * @param Builder<Article> $query
 * @param HasMany<Article, Model> $relation
 */
function integerKeys(Builder $query, HasMany $relation): void
{
    assertType('Illuminate\Support\Collection<int, int>', $query->toBase()->pluck('id'));
    assertType('Illuminate\Support\Collection<int, int>', $query->toBase()->pluck(Article::ID));
    assertType('Illuminate\Support\Collection<int, int>', $query->toBase()->pluck('articles.id'));
    assertType('Illuminate\Support\Collection<int, int>', $query->toBase()->pluck(column: 'id'));
    assertType('Illuminate\Support\Collection<int, int>', $query->where('active', true)->toBase()->pluck('id'));
    assertType('Illuminate\Support\Collection<int, int>', $relation->toBase()->pluck('id'));
    assertType('Illuminate\Support\Collection<int, int>', Article::query()->toBase()->pluck('id'));
    assertType('array<int, int>', Article::query()->toBase()->pluck('id')->all());
    assertType('Illuminate\Support\Collection<int, int>', RuntimeTable::query()->toBase()->pluck('id'));
    assertType('Illuminate\Support\Collection<(int|string), int>', $query->toBase()->pluck('id', 'slug'));
    assertType('Illuminate\Support\Collection<int, int>', $query->toBase()->pluck('id', null));
}

/**
 * @param Builder<Article> $query
 * @param Builder<Model> $models
 * @param array{string} $keys
 */
function otherValues(Builder $query, Builder $models, QueryBuilder $base, array $keys): void
{
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $query->toBase()->pluck('id', ...$keys));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $query->toBase()->pluck('title'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $query->toBase()->pluck('authors.id'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $models->toBase()->pluck('id'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $base->pluck('id'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', Country::query()->toBase()->pluck('code'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', Token::query()->toBase()->pluck('id'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', Label::query()->toBase()->pluck('id'));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', BuilderFromMethod::query()->toBase()->pluck('id'));
}
