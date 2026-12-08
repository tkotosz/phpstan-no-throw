<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests\Data\Unsettled;

use Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure;
use Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Plain;

use function PHPStan\Testing\assertType;

/** Runs some work given as a callable, or later, as a class name. */
final class Later
{
    /**
     * @template T
     * @param (callable(): T)|class-string $work
     * @return T|DeclaredThrows<'work', Failure>
     */
    public function run(callable|string $work): mixed { throw new \LogicException(); }
}

function t(Later $later): void
{
    // the template settled by the argument: answered here
    assertType('int|Tkotosz\PHPStan\NoThrow\Tests\Data\DeclaredThrows\Failure', $later->run(new Plain()));
    // a class name leaves it unresolved: left to the extension that knows what the name stands for
    assertType("'answered by another extension'", $later->run(Plain::class));
}
