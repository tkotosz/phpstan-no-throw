<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests;

use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Each `assertType()` in tests/data/unsettled.php: a call whose arguments leave its template types
 * unresolved is left to the extensions after this one.
 */
final class UnsettledTest extends TypeInferenceTestCase
{
    /** @return iterable<mixed> */
    public static function assertions(): iterable
    {
        yield from self::gatherAssertTypes(__DIR__ . '/data/unsettled.php');
    }

    #[DataProvider('assertions')]
    public function testTheCallIsLeftAlone(string $assertType, string $file, mixed ...$args): void
    {
        $this->assertFileAsserts($assertType, $file, ...$args);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../extension.neon', __DIR__ . '/config.neon', __DIR__ . '/unsettled.neon'];
    }
}
