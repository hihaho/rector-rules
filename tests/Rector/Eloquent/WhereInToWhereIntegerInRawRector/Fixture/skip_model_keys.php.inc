<?php

namespace Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Fixture;

use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Country;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Invoice;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Label;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Setting;
use Hihaho\RectorRules\Tests\Rector\Eloquent\ToBaseBeforeKeyPluckRector\Source\Token;
use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\Article;
use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\NumberedArticle;
use Hihaho\RectorRules\Tests\Rector\Eloquent\WhereInToWhereIntegerInRawRector\Source\NumberedCollection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection as SupportCollection;

/**
 * @param Builder<Article> $query
 * @param Collection<int, Article> $articles
 * @param Collection<int, Country> $countries
 * @param Collection<int, Token> $tokens
 * @param Collection<int, Label> $labels
 * @param Collection<int, Invoice> $invoices
 * @param Collection<int, Setting> $settings
 * @param Collection<int, NumberedArticle> $numberedArticles
 * @param Collection<int, Model> $models
 * @param Collection<int, mixed> $untyped
 * @param NumberedCollection<int, Article> $numbered
 * @param SupportCollection<int, Article> $support
 */
function skip_model_keys(Builder $query, Collection $articles, Collection $countries, Collection $tokens, Collection $labels, Collection $invoices, Collection $settings, Collection $numberedArticles, Collection $models, Collection $untyped, NumberedCollection $numbered, SupportCollection $support, Collection $raw): void
{
    $query->whereNotIn('id', $articles->modelKeys());
    $query->orWhereNotIn('id', $articles->modelKeys());
    $query->whereIn('id', $articles->modelKeys(), 'and', true);
    $query->whereIn('id', $articles->modelKeys(), not: true);
    $query->whereIn('reference', $articles->modelKeys());
    $query->whereIn('id', [...$articles->modelKeys()]);
    $query->whereIn('id', $articles->modelKeys(...));
    $query->whereIn('id', $countries->modelKeys());
    $query->whereIn('id', $tokens->modelKeys());
    $query->whereIn('id', $labels->modelKeys());
    $query->whereIn('id', $invoices->modelKeys());
    $query->whereIn('id', $settings->modelKeys());
    $query->whereIn('id', $numberedArticles->modelKeys());
    $query->whereIn('id', $models->modelKeys());
    $query->whereIn('id', $untyped->modelKeys());
    $query->whereIn('id', $numbered->modelKeys());
    $query->whereIn('id', $support->modelKeys());
    $query->whereIn('id', $raw->modelKeys());
}
