<?php

declare(strict_types=1);

namespace Pipeline\PHPStan\NoThrow\Tests\Data;

/** The attribute the tests' configuration lists (tests/config.neon). */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::TARGET_FUNCTION)]
final class Quiet
{
}

/** An attribute the configuration does not list. */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::TARGET_FUNCTION)]
final class Unlisted
{
}
