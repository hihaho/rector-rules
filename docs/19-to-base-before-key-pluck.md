# Plucking keys without models

`ToBaseBeforeKeyPluckRector` sits outside every set and is a no-op until registered.

It adds `toBase()` before a `pluck()` of an auto-increment key.

```diff
-$ids = Article::query()->pluck('id');
+$ids = Article::query()->toBase()->pluck('id');
```

```php
->withRules([ToBaseBeforeKeyPluckRector::class])
```

Laravel casts an auto-increment key to `int`. To cast a plucked column, the Eloquent builder
creates a model for every row and reads the value from it. The database already returns the
key as an integer, so the base query gives the same collection without those models. In a test
with 20,000 rows on SQLite, that took 2 ms instead of 63 ms.

`toBase()` still applies global scopes, such as the one for soft deletes.

## Before you register it

- **Model events.** Each model that `pluck()` creates fires `retrieved`. After the change, a
  listener for that event no longer runs for these queries.
- **PHPStan types.** phpstan-laravel knows that `pluck('id')` on an Eloquent query gives integers,
  but types it as `mixed` after `toBase()`. Code that relies on the integer type, such as
  a method that returns `list<int>`, gets new PHPStan errors. Expect many of them at level 9.
- **`afterQuery()` callbacks.** `toBase()` drops the ones registered on the Eloquent builder.
  The rule skips a chain that calls `afterQuery()`, but it cannot see one added elsewhere, such
  as in a scope.
- **Database drivers.** The rule expects integer columns to come back as integers, as Laravel's
  MySQL, MariaDB, PostgreSQL and SQLite connections return them. With `PDO::ATTR_STRINGIFY_FETCHES` or
  a driver that returns strings, the keys become `'1'` instead of `1`. Do not register it there.

## Scope

- Only the primary key is converted, plain (`id`) or qualified with the model's own table
  (`articles.id`), and with or without a second argument for the keys.
- The key must be an auto-increment integer. A model with UUIDs, a string key,
  `$incrementing = false`, an accessor or another cast on the key is skipped.
- The type of the key must be known, from `@property int $id` on the model or from
  [phpstan-laravel](https://phpstan-laravel.dev), loaded as described in
  [Integer lists without bindings](17-where-in-to-where-integer-in-raw.md#how-it-knows-the-column-type).
- The query must belong to a known model: an Eloquent builder or a relation with its generic
  type, or a static call on the model class. `pluck()` on a collection is left alone.
- A builder that overrides `pluck()` or `toBase()` is skipped, and so is a model that uses one.
  If a model overrides `newEloquentBuilder()`, the return type must name the builder class.

For keys of a collection that is already loaded, see
[Primary keys with modelKeys](18-pluck-to-model-keys.md). The two rules never match the same call.
