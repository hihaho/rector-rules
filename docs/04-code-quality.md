# Code quality

`HihahoSetList::CODE_QUALITY`

| Rule | Effect |
|---|---|
| `RemoveUnnecessaryNullsafeOperatorRector` | Removes `?->` when the receiver can never be null |
| `NativeFunctionFlagArgumentToNamedRector` | Names the opaque trailing flag of well-known native functions |
| `FirstPartyFlagArgumentToNamedRector` | Names opaque bool/null flags on first-party method, static and constructor calls |
| `ConfigSetMethodRector` | Converts the `config([...])` array-setter form to `config()->set(...)` |
| `RemoveDefaultValuedArgumentRector` | Drops an argument whose value equals the parameter's default |

## `RemoveUnnecessaryNullsafeOperatorRector`

```diff
-return $this->resource->author?->name;
+return $this->resource->author->name;
```

PHPStan reports this at `level: max` under bleeding-edge (`nullsafe.neverNull`) but
does not fix it; this rule does.

- Handles `?->property` and `?->method()`, converting only the segment whose immediate
  receiver is provably non-null. In `$resource?->maybeAuthor?->name` the load-bearing
  nullsafe survives.
- A variable is non-null when PHPStan says so, which includes an earlier `null` check. A
  variable that only one branch sets keeps its `?->`, because it can be unset. A
  property or a call is read from its declared type, so an `if ($a->b !== null)` around
  `$a->b?->c` does not remove the operator.
- A receiver that is `mixed`, unknown, a union with a scalar or possibly null is always left
  alone. So are a function call, `new`, `??`, a ternary, `match` and an array item. The rule
  only removes a `?->` it can prove is redundant.
- A chain that starts with an array item, `??`, a ternary, `match`, `clone` or an enum case
  keeps every `?->`, as in `$articles[0]->author?->name`.
- Phpdoc-only non-nullability (an Eloquent `@property`, say) is ignored by default, so a
  stale annotation cannot cause a wrong removal. Set `trust_phpdoc_types` to `true` to
  trust phpdoc too.

## `NativeFunctionFlagArgumentToNamedRector` and `FirstPartyFlagArgumentToNamedRector`

```diff
-$found = in_array($needle, $haystack, true);
+$found = in_array($needle, $haystack, strict: true);
```

```diff
-$token = $store->resolve($platform, false);
+$token = $store->resolve($platform, inherit: false);
```

The two rules split by what owns the parameter name:

- `NativeFunctionFlagArgumentToNamedRector` works off a curated map of native functions
  (`in_array`/`array_search` → `strict`, `json_decode` → `associative`) whose flag names
  are frozen by PHP. Extend it via
  `['function_flag_arguments' => ['in_array' => [2 => 'strict']]]`.
- `FirstPartyFlagArgumentToNamedRector` resolves the parameter name by reflection across
  method, static and `new` calls, including through a nullable receiver. It fires only
  for callees in your own namespaces, never vendor signatures, whose parameter names can
  change under semver. Defaults to `['App\\']`; configure with `first_party_namespaces`.

### Scope

- Only a bare `true`, `false` or `null` literal is named. A variable, constant or enum
  case is already self-documenting.
- A flag is named only when every argument to its right is already named or is itself a
  flag being named: the call's trailing namable run. A positional argument after a
  named one is a PHP fatal, so `$store->configure($key, false, isBoolean: true)` names
  the `false`, while `json_decode($j, true, 512)` is left alone.
- Already-named arguments, unpacked arguments (`...$args`), variadic target parameters,
  first-class callables and unresolvable callees are skipped.
- `FirstPartyFlagArgumentToNamedRector` names a call only when it reaches a native
  method: `@method`, `@mixin`, macro, facade and other `__call` / `__callStatic` calls
  are skipped. The checks are listed under
  [which calls get named](14-first-party-min-arguments.md#which-calls-get-named).

### Opt-in flags on `FirstPartyFlagArgumentToNamedRector`

| Key | Effect |
|---|---|
| `cascade_trailing_args` | Names a non-last flag by also naming the positionals after it: `loadCount(true, $start, $end)` → `loadCount(hasStarted: true, start: $start, end: $end)`. Broader diffs, so off by default. |
| `name_preceding_positionals` | Names positionals *before* an already-named one: `paginate(1, perPage: 50)` → `paginate(page: 1, perPage: 50)`. First-party only. |

For receivers Rector's type resolution cannot see at all, see
[named arguments from a manifest](11-named-argument-manifest.md).

## `ConfigSetMethodRector`

```diff
-config(['queue.default' => 'sync']);
+config()->set('queue.default', 'sync');
```

The array form of `config()` is a setter dressed as a getter. A multi-key array expands
into one `set()` call per pair, in source order.

- Fires only when the `config([...])` call is the whole statement. Inside an assignment
  or condition it is left alone, since multi-key expansion is only valid as standalone
  statements.
- Only string-literal keys are converted. A dynamic or class-constant key is untouched;
  an empty array is a no-op.
- Idempotent: the converted form is a method call, not the function call the rule matches.

## `RemoveDefaultValuedArgumentRector`

```diff
-$user->withPosts(callback: null, times: 2);
+$user->withPosts(times: 2);
```

### Scope

- An argument is dropped only when the parameter's default is a single statically known
  constant (`null`, a bool/int/float/string literal, `[]`, or a class constant resolving
  to one of those) and the argument is that exact type and value. The match is
  strict: `0` is not dropped against a `false` default. A computed default or an
  enum-case default (`= Status::Active`) is never droppable.
- The argument itself must be a literal or a constant PHP defines (`true`,
  `COUNT_NORMAL`, `DateTimeZone::ALL`). A constant defined in your code or a vendor
  package (`self::PAGE_SIZE`, `Config::OPTIONS`) stays even when its value equals the
  default: the call names it on purpose, and its value can change later.
- By default it drops only an already-named default argument (order-independent) or a
  trailing positional default (iteratively). Both are safe on any callee, vendor
  included, since they couple to the default *value* only.
- A positional default is kept once an earlier optional positional was overridden, since
  that default is often the overridden argument's operand. So `->has($relation, '=', 1)` keeps
  the `1`, while `->has($relation, '>=', 1)` collapses to `->has($relation)`.
- Covers function, method, static and constructor (`new`) calls. `in_array`,
  `array_search`, `array_keys` and `base64_decode` are skipped: phpstan-strict-rules checks
  their flag, so an explicit `false` marks a deliberate loose comparison and stays.
- The `escape` argument of `str_getcsv()`, `fgetcsv()`, `fputcsv()` and
  `SplFileObject::fgetcsv()`, `fputcsv()` and `setCsvControl()` stays even when it equals
  the default: PHP 8.4 deprecates leaving it out, and Rector's `AddEscapeArgumentRector`
  adds it back. The other defaults of these calls are still dropped.
- A callee that behaves differently depending on how many arguments it gets is skipped:
  one whose body calls `func_num_args()` or `func_get_args()` (Laravel's `str(null)` is
  not `str()`, and `->where('a', null)` is not `->where('a')`), or a built-in with more
  than one signature. A call through an interface or a non-final parent is judged by the
  declared method, not by the override that runs.
- An assertion named `assert…Times()` is skipped: in `Event::assertDispatchedTimes($event, 1)`
  the count is what the test checks.
- Unpacked arguments, variadic target parameters, first-class callables and unresolved
  callees are skipped.

### Configuration

| Key | Effect |
|---|---|
| `cascade_drop` | Also drops a *mid*-positional default by naming the arguments after it: `attach($user, [], $relationship)` → `attach($user, relationship: $relationship)`, `strspn($text, ' ', 0, $length)` → `strspn($text, ' ', length: $length)`. Only for callees in `first_party_namespaces` (default `App\`) and PHP built-ins the call surely reaches: a function, `new` or a static call on a named class, or a method on a final class. The `DateTimeInterface` family is skipped: a `\DateTime` can be Carbon at runtime, which renames `setTime()`'s `$microsecond`. |
| `exclude_calls` | Methods the rule must never touch, keyed by class FQN → method names. |

`exclude_calls` exists for methods whose return value is serialized in an
argument-count-sensitive way. A middleware factory stringified into a route signature
(`ThrottleRequests::with(60, 1)` → `throttle:60,1`) changes meaning when a
default-valued argument is dropped, and the parser cannot detect that coupling:

```php
->withConfiguredRule(RemoveDefaultValuedArgumentRector::class, [
    RemoveDefaultValuedArgumentRector::EXCLUDE_CALLS => [
        ThrottleRequests::class => ['with'],
    ],
])
```

A call matches when the configured class is-a its *declaring* class or its *called*
class, so configuring either the base or a subclass works.
