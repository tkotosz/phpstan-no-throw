<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests;

use PHPUnit\Framework\TestCase;
use Tkotosz\PHPStan\NoThrow\Markers;

final class MarkersTest extends TestCase
{
    public function testTheMarkersAreListedOnceEach(): void
    {
        $markers = new Markers(['Tkotosz\NoThrow\NoThrow', 'App\Quiet', 'App\Quiet', 'Silent']);

        self::assertSame('#[NoThrow] or #[Quiet] or #[Silent] or @throws void', $markers->listed());
    }
}
