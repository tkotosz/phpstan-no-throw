<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests\Data\Overrides;

use Tkotosz\PHPStan\NoThrow\Tests\Data\Quiet;

interface Runs
{
    #[Quiet]
    public function run(): void;
}

final class Repeats implements Runs
{
    #[Quiet]
    public function run(): void {}
}

final class Forgets implements Runs
{
    public function run(): void {}
}

interface RunsToo extends Runs
{
    public function run(): void;
}

class Base
{
    #[Quiet]
    public function go(): void {}

    #[Quiet]
    public function __construct() {}

    #[Quiet]
    private function secret(): void {}
}

final class Child extends Base
{
    public function go(): void {}

    // a constructor overrides nothing: `new Child()` reads Child's own
    public function __construct() {}

    // the parent's is private: nothing overridden
    public function secret(): void {}
}

final class Inherits extends Base
{
}

final class ShoutsItsConstructor extends Base
{
    // method names are case-insensitive: still a constructor
    public function __CONSTRUCT() {}
}

final class Declares extends Base
{
    /** @throws void */
    public function go(): void {}
}

#[Quiet]
class Invokable
{
    public function __invoke(): void {}
}

final class InvokableChild extends Invokable
{
    public function __invoke(): void {}
}

#[Quiet]
final class InvokableChildMarked extends Invokable
{
    public function __invoke(): void {}
}

interface Silent
{
    /** @throws void */
    public function hush(): void;
}

// no @throws tag of its own: takes @throws void from the interface, as PHPStan reads it
final class Hushes implements Silent
{
    public function hush(): void {}
}

final class Shouts implements Silent
{
    /** @throws \RuntimeException */
    public function hush(): void {}
}
