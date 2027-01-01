# Integer lists without bindings

`WhereInToWhereIntegerInRawRector` sits outside every set and is a no-op until registered.

It replaces `whereIn()` with `whereIntegerInRaw()` when the column and every value are
known to be integers.

```diff
 /** @param list<int> $ids */
 public function published(array $ids): Builder
 {
-    return Article::query()->whereIn('id', $ids);
+    return Article::query()->whereIntegerInRaw('id', $ids);
 }
```

```php
->withRules([WhereInToWhereIntegerInRawRector::class])
```

| From | To |
|---|---|
| `whereIn` | `whereIntegerInRaw` |
| `orWhereIn` | `orWhereIntegerInRaw` |
| `whereNotIn` | `whereIntegerNotInRaw` |
| `orWhereNotIn` | `orWhereIntegerNotInRaw` |

`whereIn()` adds one binding per value. The raw methods cast each value to `int` and write
it into the SQL instead, which saves the binding work on long lists and keeps them clear of
the database's limit on bound parameters.

## How it knows the column type

The rule converts a call only when it can tell that the column is an integer. On a text or
boolean column, a strict database such as PostgreSQL rejects a comparison with integer
literals.

It finds the type in one of two places:

- **[phpstan-laravel](https://phpstan-laravel.dev)** (`calebdw/phpstan-laravel`) reads it from
  your migrations and looks past casts, so a string column with an `integer` cast is skipped.
  This works with 1.17. Version 1.13 does not expose the column type, and the rule then uses
  the property type below.
  Load your PHPStan config and the extension's bootstrap file into Rector to use it:

  ```php
  ->withPHPStanConfigs([__DIR__ . '/phpstan.neon']) // must include phpstan-laravel's extension
  ->withBootstrapFiles([__DIR__ . '/vendor/calebdw/phpstan-laravel/bootstrap.php'])
  ```

  `withPHPStanConfigs()` replaces an earlier list, such as one that a preset sets, so list
  every file you need.

  Rector does not load that bootstrap file by itself. Without it, the extension does not know
  your default database connection, and finds no columns in a schema dump such as
  `mysql-schema.sql`.

- **The type of the model's property**, such as `@property int $id` in its docblock. That is
  the type after casts, so without phpstan-laravel a string column with an `integer` cast
  counts as an integer.

## Before you register it

- **PHPDoc is trusted.** A `list<int>` that holds something else at runtime is cast, so
  `null` and `'abc'` both become `0`.
- **`modelKeys()` can hold `null`**, for an unsaved model or one loaded without its key column. That
  `null` also becomes `0`, so `whereIn()` then matches rows that have `0` in the column. Inside
  `whereNot()`, it makes the query match rows where it matched none.
- **The SQL text and bindings change.** Tests that assert on `toSql()` or `getBindings()`
  need an update.

## Scope

- The values must be an array or `Arrayable` whose value type is `int`, such as
  `list<int>`, `[1, 2, 3]` or `Collection<int, int>`. Nullable, mixed, untyped and
  string values are skipped, and so are subqueries and closures.
- `modelKeys()` is the exception, when it is the argument itself and the models have an
  auto-increment key: `whereIn('article_id', $articles->modelKeys())`. `whereNotIn()` is left
  alone there, because with a `null` in the list it matches no rows, and with a `0` it does.
- The query must belong to a known model: an Eloquent builder or a relation with its generic
  type, or a static call on the model class (`Article::whereIn(...)`). `DB::table()` queries
  are skipped, and so are calls after `toBase()` or `from()`.
- The column must be a plain name. A qualified column (`articles.id`), a JSON path and an
  `Expression` are skipped.
- A builder that overrides the `where` method in question is skipped, because its version may
  do more than the framework's. So is a model that uses such a builder. If a model overrides `newEloquentBuilder()`, the return type must name the builder class.
