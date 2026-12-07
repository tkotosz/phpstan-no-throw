<?php

declare(strict_types=1);

namespace Pipeline\PHPStan\NoThrow\Tests;

use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/** Each `assertType()` in tests/data/declared-throws.php, as PHPStan works it out with the extension. */
final class DeclaredThrowsTest extends TypeInferenceTestCase
{
    /** @return iterable<mixed> */
    public static function assertions(): iterable
    {
        yield from self::gatherAssertTypes(__DIR__ . '/data/declared-throws.php');
    }

    #[DataProvider('assertions')]
    public function testTheTypeIsWorkedOut(string $assertType, string $file, mixed ...$args): void
    {
        $this->assertFileAsserts($assertType, $file, ...$args);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../extension.neon', __DIR__ . '/config.neon'];
    }
}
