# One value from the first row

`FirstPropertyToValueRector` sits outside every set and is a no-op until registered.

It replaces reading one property of the first model of a query with the method that selects only
that column.

```diff
-$title = Article::query()->latest()->first()?->title;
+$title = Article::query()->latest()->value('title');
```

```php
->withRules([FirstPropertyToValueRector::class])
```

| From | To |
|---|---|
| `first()?->title` | `value('title')` |
| `first()->title ?? 'Untitled'` | `value('title') ?? 'Untitled'` |
| `firstOrFail()->title` | `valueOrFail('title')` |
| `sole()->title` | `soleValue('title')` |

The query then selects `title` instead of `*`. Casts still apply, and a missing row gives the same
`null` or the same exception.

A plain `first()->title` is left alone. It fails when there is no row, while `value()` returns
`null`.

If the model has a public constant for the column, named after it, the rule uses that:
`first()?->title` becomes `value(Article::TITLE)` when `Article::TITLE` is declared as `'title'`. A
constant that gets its value from another constant is not used. A constant already passed to
`first()` is kept. The constant's class name is fully qualified, unless you turn
on Rector's `withImportNames()`.

## What it skips

`value()` still builds a model, but with one column. So the rule skips a property whose value can
depend on the others:

- An accessor, or a custom cast. Laravel's own casts and enums are converted.
- A property that is not a writable `@property` or a column phpstan-laravel knows, such as a
  relation or an aggregate marked `@property-read`.
- Any property of a model that overrides `getAttribute()` or a similar method, or that has a
  default `$with`.

It also skips these queries:

- A query with a join, or a `BelongsToMany`, `HasOne` or "through" relation. The column name could
  be ambiguous there.
- A query with `with()`, `distinct()`, `union()`, `from()` or `afterQuery()`.
- A query whose builder overrides one of the methods involved.

And it skips code that needs the property itself: an assignment, `isset()`, `unset()`, a
reference, or a longer chain after `?->` such as `first()?->published_at->year`.

## Before you register it

- **Scopes.** The rule cannot see inside a scope. If a scope adds a join, the unqualified column
  can become ambiguous, and the query fails.
- **`retrieved` listeners.** They still run, but the model they get has only the one column.
- **Tests that assert on SQL** need an update.
