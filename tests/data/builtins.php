<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests\Data\Builtins;

use Tkotosz\NoThrow\NoThrow;

#[NoThrow]
function measure(string $value): int
{
    $length = strlen($value);
    $list = new \ArrayObject([$value]);

    return $length + $list->count();
}
