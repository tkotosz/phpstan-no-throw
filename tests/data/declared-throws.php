<?php

declare(strict_types=1);

namespace Pipeline\PHPStan\NoThrow\Tests\Data\DeclaredThrows;

use Pipeline\PHPStan\NoThrow\Tests\Data\Quiet;
use Pipeline\PHPStan\NoThrow\Tests\Data\Unlisted;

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

function t(Attempt $attempt): void
{
    // declared where it is written: an attribute listed, or @throws void
    assertType('1', $attempt->run(#[Quiet] static fn (): int => 1));
    assertType('1', $attempt->run(#[Quiet] static function (): int { return 1; }));
    assertType('1', $attempt->run(/** @throws void */ static fn (): int => 1));
    assertType('1', $attempt->run(/** @throws void */ static function (): int { return 1; }));
    // declaring nothing: it may throw, whatever is in it
    assertType('1|Pipeline\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $attempt->run(static fn (): int => 1));
    // an attribute not listed, or a mention in prose: no declaration
    assertType('1|Pipeline\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $attempt->run(#[Unlisted] static fn (): int => 1));
    assertType('1|Pipeline\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $attempt->run(/** unlike `@throws void`, said in passing */ static fn (): int => 1));
    // an object: on its class or __invoke
    assertType('int|Pipeline\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $attempt->run(new Plain()));
    assertType('int', $attempt->run(new Marked()));
    assertType('int', $attempt->run(new MarkedInvoke()));
    assertType('int', $attempt->run(new Declared()));
    // a closure in a variable: what it declared is not known at the call
    $quiet = #[Quiet] static fn (): int => 1;
    assertType('1|Pipeline\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $attempt->run($quiet));
    // a static method and a function, the argument by name
    assertType('1', Attempt::once(#[Quiet] static fn (): int => 1));
    assertType('1|Pipeline\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', Attempt::once(static fn (): int => 1));
    assertType('1', attempt(work: /** @throws void */ static fn (): int => 1));
    assertType('1|Pipeline\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', attempt(work: static fn (): int => 1));
}
