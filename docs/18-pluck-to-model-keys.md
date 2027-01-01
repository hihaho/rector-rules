# Primary keys with modelKeys

`PluckToModelKeysRector` sits outside every set and is a no-op until registered.

It replaces `pluck()` of the primary key on a loaded collection with `modelKeys()`, where both
give the same result.

```diff
-$ids = Article::all()->pluck('id')->all();
+$ids = Article::all()->modelKeys();

-Comment::query()->whereIn('article_id', $articles->pluck('id'));
+Comment::query()->whereIn('article_id', $articles->modelKeys());
```

```php
->withRules([PluckToModelKeysRector::class])
```

## Where the two are the same

`modelKeys()` returns an array, and `pluck()` a collection. So `pluck()` has to be followed by
`all()` or `toArray()`, or be passed to a method that accepts either. A `values()` in between
makes no difference.

| Code | Converted |
|---|---|
| `$query->get()->pluck('id')->all()`, `Article::all()->pluck('id')->all()` | Yes |
| `$articles->values()->pluck('id')->all()` | Yes |
| `$articles->pluck('id')` as the values of `whereIn()`, its variants, `whereKey()` or `whereKeyNot()` | Yes |
| `$articles->pluck('id')->all()` in `in_array()`, `implode()` or `array_values()` | Yes |
| `$articles->pluck('id')->all()` anywhere else | No |
| `$query->pluck('id')->all()`, on a builder, a relation or a model class | No |

A collection anywhere else is skipped because of the array keys. `pluck()` numbers its result
from zero, while `modelKeys()` on a collection keeps the keys of that collection. After a
`filter()`, one gives `[2, 3]` and the other `[1 => 2, 2 => 3]`, which is an object once it is
JSON.

A query is skipped because `modelKeys()` gains nothing there: it creates a model for every row,
as `pluck()` does. [Plucking keys without models](19-to-base-before-key-pluck.md) covers queries.

## Scope

- The column must be the model's primary key. The rule reads `$primaryKey` and the key of
  Laravel 13's `#[Table]` attribute, and skips a model that overrides `getKeyName()`,
  `getQualifiedKeyName()` or `getKey()`.
- The model must be known, through the generic type of the collection.
- `pluck()` with a second argument is skipped.
- A collection that overrides `pluck()` or `modelKeys()` is skipped, and so is a model that uses
  one. If a model overrides `newCollection()`, the return type must name the collection class.

phpstan-laravel can type the result of `modelKeys()` as `array<int, int|null>` where `pluck()`
gave `array<int, int>`, so PHPStan may report new errors after the change.

With [`WhereInToWhereIntegerInRawRector`](17-where-in-to-where-integer-in-raw.md) also registered,
the `whereIn()` around a converted call can become `whereIntegerInRaw()` in the same run.
