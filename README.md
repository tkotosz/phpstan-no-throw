# PHPStan no-throw

Code that declares it throws nothing, for PHPStan: the declaration checked call by call, and
types that depend on it.

PHPStan on its own reports a function promising `@throws void` that throws, or calls `intdiv()`
or `json_decode()` with the throw flag. It stays silent when that function calls code that says
nothing about throwing: a promise resting on code that promised nothing. This extension closes
that gap, and lets a type say what a callable *declares* it throws.

## Declaring it

Code declares it throws nothing with PHPStan's own `@throws void`, or with an attribute you list
(none by default): on a function, a method, a class (its `__invoke`), a closure, an arrow
function.

```php
/** @throws void */
function slug(string $title): string
{
    return strtolower(trim($title));
}

final class Total
{
    #[NoThrow]
    public function __invoke(Order $order): int { … }
}
```

```yaml
parameters:
    noThrow:
        attributes:
            - App\NoThrow       # your own attribute class, beside @throws void
        trustBuiltins: true     # code declaring it throws nothing may call PHP's built-in functions
```

## The checks

Code declaring it throws nothing must not throw, nor call code that does not declare the same:

- an explicit `throw`, or a call whose `@throws` (or PHP's own stubs) name an exception: `intdiv()`,
  `/` and `%` by what may be zero, `json_decode()` with the throw flag (`noThrow.throws`);
- a call into a function, method, constructor or invokable object that does not declare it throws
  nothing (`noThrow.mayThrow`);
- a call to a closure value: what it calls cannot be checked from where it is called
  (`noThrow.closureCall`);
- in an arrow function, any call, `new`, `throw` or division: PHPStan does not tell which part of
  an arrow function may throw, so one declaring it throws nothing calls nothing
  (`noThrow.arrowFunction`); for more, a closure or a method.

PHP's built-in functions are trusted (a setting): their stubs name what they really throw. An
exception caught in the body (`catch (\Throwable)`) is not thrown.

## DeclaredThrows

`DeclaredThrows<'param', T>` in a return type is `T`, unless the callable given for the parameter
`param` declares it throws nothing; then nothing. It is answered at each call, from the argument
as written: a closure declaring nothing gives `T`, whatever is in it. For an API whose result
depends on its callable throwing, typed in plain PHPDoc:

```php
final class Attempt
{
    /**
     * The work's result, or a Failure in place of its exception: none when the work declares it throws nothing.
     *
     * @template T
     * @param callable(): T $work
     * @return T|DeclaredThrows<'work', Failure>
     */
    public function run(callable $work): mixed { … }
}

$attempt->run(static fn (): int => 1);                     // int|Failure
$attempt->run(/** @throws void */ static fn (): int => 1); // int
```

It works for method calls, static calls and function calls, the argument given by position or by
name. A closure given in a variable cannot be read where it was written: it counts as one that may
throw.

## Installation

```sh
composer require --dev pipeline/phpstan-no-throw
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) it is picked up
by itself; otherwise include it in your PHPStan configuration:

```yaml
includes:
    - vendor/pipeline/phpstan-no-throw/extension.neon
```

Requires PHP 8.4 or later and PHPStan 2.4 or later.

## Notes

- `DeclaredThrows` implements PHPStan's late-resolvable types as its guide to custom PHPDoc types
  shows; that interface is outside PHPStan's backward-compatibility promise, so a minor PHPStan
  release may need an update of this package.
- A closure's PHPDoc written in an argument list belongs to the argument, for the parser; it is read
  from just before the closure.

## Development

```sh
composer install
vendor/bin/phpunit                 # the checks (RuleTestCase) and DeclaredThrows (TypeInferenceTestCase)
vendor/bin/phpstan analyse         # level max
```

## License

MIT, see `LICENSE`.
