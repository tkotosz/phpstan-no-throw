# PHPStan no-throw

[![License](https://poser.pugx.org/tkotosz/phpstan-no-throw/license)](https://packagist.org/packages/tkotosz/phpstan-no-throw)
[![Latest Stable Version](https://poser.pugx.org/tkotosz/phpstan-no-throw/version)](https://packagist.org/packages/tkotosz/phpstan-no-throw)
[![CI](https://github.com/tkotosz/phpstan-no-throw/actions/workflows/ci.yml/badge.svg)](https://github.com/tkotosz/phpstan-no-throw/actions/workflows/ci.yml)

A PHPStan extension for code that declares it throws nothing. It gives you two things:

- **Checks**: code that declares it throws nothing is checked call by call. It may not throw, and
  it may only call code that also declares it throws nothing.
- **`DeclaredThrows<'param', T>`**: a PHPDoc type for a return type that depends on whether a
  callable argument declares it throws nothing.

## Why

PHPStan already reports a function marked `@throws void` that throws on its own: an explicit
`throw`, `intdiv()`, `json_decode()` with `JSON_THROW_ON_ERROR`. It does not report such a
function when it calls code that says nothing about exceptions:

```php
function load(int $id): User { … }      // says nothing: may throw anything

/** @throws void */
function name(int $id): string
{
    return load($id)->name;              // PHPStan: no error. This extension: noThrow.mayThrow
}
```

The promise rests on code that promised nothing. This extension reports that call.

## Declaring that code throws nothing

There are two ways to declare it, and both mean the same:

- PHPStan's own `@throws void` tag (or `@phpstan-throws void`);
- an attribute: `#[NoThrow]` from `tkotosz/no-throw` (`Tkotosz\NoThrow\NoThrow`), known without
  any configuration, or one of your own listed in the configuration.

The declaration can go on a function, a method, a closure or an arrow function. An attribute can
also go on a class: then it covers the class's `__invoke` method, and only that.

A method that overrides or implements one declaring it throws nothing must declare it too
(`noThrow.notRepeated`), because callers going through the parent or the interface rely on it.
`@throws void` is carried over by PHPStan itself: a method without a `@throws` tag of its own takes
the parent's. An attribute is not carried over, as PHP does not carry attributes over: repeat it.

```php
/** @throws void */
function slug(string $title): string
{
    return strtolower(trim($title));
}

#[NoThrow]                              // covers __invoke
final class Total
{
    public function __construct(private Order $order) {}

    public function __invoke(): int { … }
}

$double = /** @throws void */ static fn (int $n): int => $n * 2;
```

## Configuration

```yaml
parameters:
    noThrow:
        # More attribute classes that declare code throws nothing, beside @throws void and
        # Tkotosz\NoThrow\NoThrow (always known). Default: none.
        attributes:
            - App\NoThrow
        # Trust PHP's built-in functions, methods and constructors. Default: true.
        trustBuiltins: true
```

`trustBuiltins`: PHPStan's stubs for PHP's built-in code name the exceptions it really throws, so
by default calling built-in code is fine, and only the exceptions the stubs name are reported
(`json_decode()` with the throw flag, `intdiv()`). Set it to `false` to report every call into
built-in code (`strlen()`, `trim()`, `new ArrayObject()`) as well.

## The checks

Each check runs only on code that declares it throws nothing. Code that declares nothing is not
checked (`noThrow.notRepeated` runs on a method overriding or implementing such code).

| Identifier              | Reported when the code…                                                          |
| ----------------------- | -------------------------------------------------------------------------------- |
| `noThrow.throws`        | throws an exception it does not catch (see below)                                |
| `noThrow.mayThrow`      | calls a function, method, constructor or invokable object that does not declare it throws nothing |
| `noThrow.closureCall`   | calls a closure held in a variable                                               |
| `noThrow.arrowFunction` | is an arrow function that calls anything, creates an object, throws or divides   |
| `noThrow.notRepeated`   | overrides or implements such code without declaring it throws nothing itself     |

**`noThrow.throws`**: an exception PHPStan knows about: a `throw`, a call whose `@throws` (or
PHP's stubs) names an exception, and `/` or `%` by a value that may be zero
(`DivisionByZeroError`). For `@throws void` code PHPStan reports these too (`throws.void`), so you
see both errors; for attribute-marked code only this one.

**`noThrow.mayThrow`**: a call into code that does not declare it throws nothing (with
`@throws void` or a listed attribute), whatever its body does. Code with a `@throws` tag naming an
exception is reported as `noThrow.throws` instead.

**`noThrow.closureCall`**: a closure's body is checked where the closure is written, not where it
is called, so calling one from a variable cannot be checked. Use a method that declares it throws
nothing instead.

**`noThrow.arrowFunction`**: PHPStan does not tell which part of an arrow function may throw, so
an arrow function that declares it throws nothing may not call anything at all, not even
built-in functions. For anything more, use a closure or a method: those are checked call by call.

**`noThrow.notRepeated`**: a call through an interface or a parent class trusts the method it
names there. The method that really runs must keep that promise, so it is checked too: it has to
declare it throws nothing itself. Constructors and private methods override nothing and are left
alone.

```php
interface Clock
{
    #[NoThrow]
    public function now(): int;
}

final class SystemClock implements Clock
{
    public function now(): int { … }    // noThrow.notRepeated: add #[NoThrow]
}
```

### Catching exceptions

An exception caught in the body is not thrown. A known exception can be caught by its class
(`catch (\JsonException)` clears `json_decode()` with the throw flag). A call into code that does
not declare it throws nothing may throw anything, so only `catch (\Throwable)` clears it:

```php
/** @throws void */
function nameOrNull(int $id): ?string
{
    try {
        return load($id)->name;
    } catch (\Throwable) {
        return null;
    }
}
```

## DeclaredThrows

`DeclaredThrows<'param', T>` is for a return type that depends on whether a callable argument
declares it throws nothing. `param` names the parameter that takes the callable. At each call:

- if the callable given for `param` declares it throws nothing, `DeclaredThrows<…>` becomes
  `never` and drops out of the return type;
- otherwise it becomes `T`.

Inside the function or method itself, it is always `T`, so the body may return a `T`.

A call whose arguments leave its template types unresolved (PHPStan reports "Unable to resolve the
template type") is not answered: what it returns is left to PHPStan, or to another extension that
knows what the arguments stand for.

```php
final class Attempt
{
    /**
     * Runs the work. Gives a Failure in place of the work's exception, which cannot happen
     * when the work declares it throws nothing.
     *
     * @template T
     * @param callable(): T $work
     * @return T|DeclaredThrows<'work', Failure>
     */
    public function run(callable $work): mixed { … }
}

$attempt->run(static fn (): int => $total);                     // int|Failure
$attempt->run(/** @throws void */ static fn (): int => $total); // int
$attempt->run(new Total($order));                               // int (Total is #[NoThrow])
```

Only the argument as written at the call is read:

| Argument                                                          | Declares it throws nothing?               |
| ----------------------------------------------------------------- | ----------------------------------------- |
| a closure or arrow function written there, with a declaration     | yes                                       |
| an object whose class or `__invoke` has a listed attribute, or whose `__invoke` has `@throws void` | yes |
| a closure or arrow function written there without a declaration   | no, whatever its body does                |
| a closure in a variable, a first-class callable (`foo(...)`), a callable string or array | no, its declaration cannot be read there |

It works for method calls, static method calls and function calls, with the argument given by
position or by name.

The type trusts the declaration, and the checks make the declaration true: run both, and a
callable that declares it throws nothing really does not.

## Installation

```sh
composer require --dev tkotosz/phpstan-no-throw
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) it is picked up
automatically. Otherwise include it in your PHPStan configuration:

```yaml
includes:
    - vendor/tkotosz/phpstan-no-throw/extension.neon
```

Requires PHP 8.4 or later and PHPStan 2.4 or later; installs `thecodingmachine/safe` (PHP's
functions throwing where they would return `false`).

## Notes

- The checks rely on PHPStan's `exceptions.implicitThrows` (on by default): a call into code that
  says nothing about exceptions is a place an exception may come from. With it turned off, PHPStan
  assumes such code throws nothing, and `noThrow.mayThrow` is never reported.
- `DeclaredThrows` is built on PHPStan's late-resolvable types, as PHPStan's guide to custom PHPDoc
  types shows. That interface is outside PHPStan's backward-compatibility promise, so a minor
  PHPStan release may require an update of this package.
- In an argument list, the PHP parser attaches a doc comment to the argument, not to the closure
  after it. The extension reads the doc comment written just before the closure, so
  `run(/** @throws void */ static fn () => …)` works as expected.

## Development

```sh
composer install
vendor/bin/phpunit                 # the checks (RuleTestCase) and DeclaredThrows (TypeInferenceTestCase)
vendor/bin/phpstan analyse         # level max
vendor/bin/phpcs                   # code style (PSR-12, classes imported with use); vendor/bin/phpcbf fixes it
infection                          # mutation testing (needs pcov or Xdebug)
```

## License

MIT, see `LICENSE`.
