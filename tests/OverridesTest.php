<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tkotosz\PHPStan\NoThrow\NoThrowOverrideRule;

/**
 * Each method in tests/data/overrides.php overriding or implementing one that declares it throws
 * nothing, without declaring it itself.
 *
 * @extends RuleTestCase<NoThrowOverrideRule>
 */
final class OverridesTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(NoThrowOverrideRule::class);
    }

    public function testAnOverrideMustDeclareItToo(): void
    {
        $data = 'Tkotosz\PHPStan\NoThrow\Tests\Data\Overrides';
        $markers = '(#[NoThrow] or #[Quiet] or @throws void)';
        $this->analyse([__DIR__ . '/data/overrides.php'], [
            ["$data\\Forgets::run() implements $data\\Runs::run(), which is #[Quiet], but does not declare it throws nothing itself $markers.", 23],
            ["$data\\RunsToo::run() implements $data\\Runs::run(), which is #[Quiet], but does not declare it throws nothing itself $markers.", 28],
            ["$data\\Child::go() overrides $data\\Base::go(), which is #[Quiet], but does not declare it throws nothing itself $markers.", 45],
            ["$data\\InvokableChild::__invoke() overrides $data\\Invokable::__invoke(), which is #[Quiet], but does not declare it throws nothing itself $markers.", 78],
            ["$data\\Shouts::hush() implements $data\\Silent::hush(), which is @throws void, but does not declare it throws nothing itself $markers.", 102],
        ]);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../extension.neon', __DIR__ . '/config.neon'];
    }
}
