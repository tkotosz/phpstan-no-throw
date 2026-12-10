<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows;

use Tkotosz\PHPStan\NoThrow\Tests\Data\Quiet;
use Tkotosz\PHPStan\NoThrow\Tests\Data\Unlisted;

use function PHPStan\Testing\assertType;

final class Failure {}

/** Runs some work, and gives a Failure in place of its exception, unless the work says it throws nothing. */
final class Attempt
{
    /**
     * @template T
     * @param callable(): T $work
     * @return T|DeclaredThrows<'work', Failure>
     */
    public function run(callable $work): mixed { throw new \LogicException(); }

    /**
     * @template T
     * @param callable(): T $work
     * @return T|DeclaredThrows<'work', Failure>
     */
    public static function once(callable $work): mixed { throw new \LogicException(); }

    /**
     * DeclaredThrows on its own, around a template type.
     *
     * @template T
     * @param callable(): T $work
     * @return DeclaredThrows<'work', array{T, Failure}>
     */
    public function failure(callable $work): mixed { throw new \LogicException(); }

    /**
     * A parameter name that does not exist: never answered, so always the type given.
     *
     * @template T
     * @param callable(): T $work
     * @return T|DeclaredThrows<'wrok', Failure>
     */
    public function misspelled(callable $work): mixed { throw new \LogicException(); }

    /**
     * Not DeclaredThrows as this package reads it (one type, not two): left to PHPStan.
     *
     * @return DeclaredThrows<'work'>
     */
    public function oneType(callable $work): mixed { throw new \LogicException(); }
}

/**
 * @template T
 * @param callable(): T $work
 * @return T|DeclaredThrows<'work', Failure>
 */
function attempt(callable $work): mixed { throw new \LogicException(); }

final class Plain { public function __invoke(): int { return 1; } }
#[Quiet]
final class Marked { public function __invoke(): int { return 1; } }
final class MarkedInvoke { #[Quiet] public function __invoke(): int { return 1; } }
final class Declared { /** @throws void */ public function __invoke(): int { return 1; } }
interface QuietWork { /** @throws void */ public function __invoke(): int; }
final class DeclaredByInterface implements QuietWork { public function __invoke(): int { return 1; } }

function t(Attempt $attempt): void
{
    // declared where it is written: an attribute listed, or @throws void
    assertType('1', $attempt->run(#[Quiet] static fn (): int => 1));
    assertType('1', $attempt->run(#[Quiet] static function (): int { return 1; }));
    assertType('1', $attempt->run(/** @throws void */ static fn (): int => 1));
    assertType('1', $attempt->run(/** @throws void */ static function (): int { return 1; }));
    assertType('1', $attempt->run(/** @phpstan-throws void */ static fn (): int => 1));
    // declaring nothing: it may throw, whatever is in it
    assertType('1|Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $attempt->run(static fn (): int => 1));
    // an attribute not listed, or a mention in prose: no declaration
    assertType('1|Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $attempt->run(#[Unlisted] static fn (): int => 1));
    assertType('1|Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $attempt->run(/** unlike `@throws void`, said in passing */ static fn (): int => 1));
    // an object: on its class or __invoke
    assertType('int|Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $attempt->run(new Plain()));
    assertType('int', $attempt->run(new Marked()));
    assertType('int', $attempt->run(new MarkedInvoke()));
    assertType('int', $attempt->run(new Declared()));
    assertType('int', $attempt->run(new DeclaredByInterface()));
    // a closure in a variable: what it declared is not known at the call
    $quiet = #[Quiet] static fn (): int => 1;
    assertType('1|Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $attempt->run($quiet));
    // a static method and a function, the argument by name
    assertType('1', Attempt::once(#[Quiet] static fn (): int => 1));
    assertType('1|Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', Attempt::once(static fn (): int => 1));
    assertType('1', attempt(work: /** @throws void */ static fn (): int => 1));
    assertType('1|Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', attempt(work: static fn (): int => 1));
    // a PHPDoc over several lines
    assertType('1', $attempt->run(
        /**
         * @throws void
         */
        static fn (): int => 1,
    ));
    // a work that never returns, as declared: still answered (the union of the two nevers is PHPStan's)
    assertType('*NEVER*', $attempt->run(/** @throws void */ static function (): never { exit(1); }));
    // DeclaredThrows on its own, around a template type
    assertType('*NEVER*', $attempt->failure(/** @throws void */ static fn (): int => 1));
    assertType('array{1, Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure}', $attempt->failure(static fn (): int => 1));
    assertType('1|Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $attempt->misspelled(/** @throws void */ static fn (): int => 1));
    assertType("Tkotosz\\PHPStan\\NoThrow\\Tests\\Data\\DeclaredThrows\\DeclaredThrows<'work'>", $attempt->oneType(static fn (): int => 1));
    // not a call: a first-class callable
    assertType("Closure<T of mixed>(callable(): T): (DeclaredThrows<'work', Tkotosz\\PHPStan\\NoThrow\\Tests\\Data\\DeclaredThrows\\Failure>|T)", $attempt->run(...));
    // a call not asking about DeclaredThrows: left to PHPStan (and its return type extensions)
    assertType('3', strlen('abc'));
}
