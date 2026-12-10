<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests\Data\Traits;

/** Analysed in the context of the class using it (UsesKeepsWork, in another file). */
trait KeepsWork
{
    private function keep(callable $work): void
    {
    }

    public function start(): void
    {
        $this->keep(/** @throws void */ static function (): string {
            return \Tkotosz\PHPStan\NoThrow\Tests\Data\Claims\helper('in a trait');
        });
    }
}
