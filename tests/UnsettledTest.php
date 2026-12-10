<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests;

use PHPStan\Testing\TypeInferenceTestCase;

/**
 * Each `assertType()` in tests/data/unsettled.php: a call whose arguments leave its template types
 * unresolved is left to the extensions after this one.
 */
final class UnsettledTest extends TypeInferenceTestCase
{
    // analysed in the test, not in a data provider: code run by a data provider counts as covered by
    // no test, and mutation testing would not run this test against it
    public function testTheCallIsLeftAlone(): void
    {
        foreach (self::gatherAssertTypes(__DIR__ . '/data/unsettled.php') as $assertion) {
            $this->assertFileAsserts(...$assertion);
        }
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../extension.neon', __DIR__ . '/config.neon', __DIR__ . '/unsettled.neon'];
    }
}
