<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tkotosz\PHPStan\NoThrow\NoThrowFunctionRule;

/**
 * With `trustBuiltins: false`, every call into PHP's built-in code is reported (tests/data/builtins.php).
 *
 * @extends RuleTestCase<NoThrowFunctionRule>
 */
final class UntrustedBuiltinsTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(NoThrowFunctionRule::class);
    }

    public function testEveryBuiltinCallIsReported(): void
    {
        $function = 'Tkotosz\PHPStan\NoThrow\Tests\Data\Builtins\measure()';
        $says = 'which does not say it throws nothing (#[NoThrow] or @throws void).';
        $this->analyse([__DIR__ . '/data/builtins.php'], [
            ["$function is #[NoThrow] but calls strlen(), $says", 12],
            ["$function is #[NoThrow] but calls new ArrayObject(), $says", 13],
            ["$function is #[NoThrow] but calls count(), $says", 15],
        ]);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../extension.neon', __DIR__ . '/untrusted.neon'];
    }
}
