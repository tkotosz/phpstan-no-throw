<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests\Data\Claims;

use Tkotosz\PHPStan\NoThrow\Tests\Data\Quiet as NoThrow;

final class Plain { public function __construct(public string $value) {} }
final class Marked { #[NoThrow] public function __construct(public string $value) {} }
final class Declared { /** @throws void */ public function __construct(public string $value) {} }
function helper(string $value): string { return $value; }

final class Shout { #[NoThrow] public function __invoke(string $value): string { return "$value!"; } }
final class Loud { public function __invoke(string $value): string { return "$value!"; } }

final class Passes
{
    #[NoThrow]
    public function __invoke(string $value): string
    {
        $marked = new Marked(strtoupper(trim($value)));
        $declared = new Declared($value);

        return $marked->value . $declared->value . $this->shout($value) . ($value === '' ? '' : strlen($value) / 2) . new Shout()($value);
    }

    #[NoThrow]
    private function shout(string $value): string
    {
        return "$value!";
    }
}

#[NoThrow]
final class Reported
{
    public function __invoke(string $value): mixed
    {
        $plain = new Plain($value);
        $length = intdiv(10, strlen($value));
        $decoded = json_decode($value, flags: JSON_THROW_ON_ERROR);

        return [$plain, $length, $decoded, helper($value), 10 % strlen($value), new Loud()($value)];
    }
}

$closure = #[NoThrow] static function (string $value): string {
    throw new \RuntimeException($value);
};
$closureFine = #[NoThrow] static function (string $value): Marked {
    return new Marked($value);
};
$arrowFine = #[NoThrow] static fn (string $value): string => "hello $value";
$arrowCalls = #[NoThrow] static fn (string $value): int => strlen($value);
$arrowMatchesAll = #[NoThrow] static fn (string $s): string => match ($s) { 'a' => 'one', default => 'other' };

final class CallsAClosure
{
    #[NoThrow]
    public function __invoke(string $value): string
    {
        $shout = static fn (string $s): string => helper($s);

        return $shout($value);
    }
}

// @throws void is a claim like the attribute, checked the same way
/** @throws void */
function declaredQuiet(string $value): string
{
    return helper($value);
}

$declaredArrow = /** @throws void */ static fn (string $value): int => strlen($value);

// an attribute the configuration does not list is no claim: nothing checked
#[\Tkotosz\PHPStan\NoThrow\Tests\Data\Unlisted]
function unlisted(string $value): string
{
    throw new \RuntimeException($value);
}

// tkotosz/no-throw's attribute is a claim without being listed
#[\Tkotosz\NoThrow\NoThrow]
function knownByDefault(string $value): string
{
    return helper($value);
}

// PHPStan's other spelling of the tag
/** @phpstan-throws void */
function declaredForPhpstan(string $value): string
{
    return helper($value);
}

// a method without a @throws tag of its own takes the one of the method it implements, as PHPStan
// reads it: callers trust it, so it is checked
interface Greets
{
    /** @throws void */
    public function greet(string $value): string;
}

final class Greeter implements Greets
{
    public function greet(string $value): string
    {
        return helper($value);
    }
}

// a class's attribute covers its __invoke called by name too
#[NoThrow]
final class Whisper { public function __invoke(string $value): string { return $value; } }

#[NoThrow]
function whispers(Whisper $whisper): string
{
    return $whisper->__invoke('quiet');
}

// static calls: on a class name, and on a class name in a variable
final class Statics
{
    #[NoThrow]
    public static function quiet(): string { return 'quiet'; }

    public static function loud(): string { return 'loud'; }

    /** @param class-string<self> $class */
    #[NoThrow]
    public function __invoke(string $class): string
    {
        return self::quiet() . $class::quiet() . self::loud() . new \ArrayObject([])->count();
    }
}

// a callable: what runs is not known
#[NoThrow]
function callsACallable(callable $work): mixed
{
    return $work();
}

// both an attribute and the tag: the attribute is named
/** @throws void */
#[NoThrow]
function both(string $value): string
{
    return helper($value);
}

$arrowTwice = #[NoThrow] static fn (string $value): float => strlen($value) / 2;

// neither a function nor a method: a file included, an anonymous class's constructor
#[NoThrow]
function includes(string $file): mixed
{
    $anonymous = new class ($file) { public function __construct(public string $file) {} };

    return include $anonymous->file;
}
