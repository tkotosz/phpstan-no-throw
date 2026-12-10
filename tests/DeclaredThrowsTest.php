<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests;

use PHPStan\Testing\TypeInferenceTestCase;

/** Each `assertType()` in tests/data/declared-throws.php, as PHPStan works it out with the extension. */
final class DeclaredThrowsTest extends TypeInferenceTestCase
{
    // analysed in the test, not in a data provider: code run by a data provider counts as covered by
    // no test, and mutation testing would not run this test against it
    public function testTheTypeIsWorkedOut(): void
    {
        foreach (self::gatherAssertTypes(__DIR__ . '/data/declared-throws.php') as $assertion) {
            $this->assertFileAsserts(...$assertion);
        }
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../extension.neon', __DIR__ . '/config.neon'];
    }
}
