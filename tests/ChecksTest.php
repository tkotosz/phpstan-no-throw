<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests;

use PhpParser\Node;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Tkotosz\PHPStan\NoThrow\NoThrowArrowFunctionRule;
use Tkotosz\PHPStan\NoThrow\NoThrowClosureRule;
use Tkotosz\PHPStan\NoThrow\NoThrowFunctionRule;
use Tkotosz\PHPStan\NoThrow\NoThrowMethodRule;

/**
 * Every claim to throw nothing in tests/data/claims.php checked, by all four rules at once.
 *
 * @extends RuleTestCase<Rule<Node>>
 */
final class ChecksTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        $container = self::getContainer();

        return new AllOf([
            $container->getByType(NoThrowMethodRule::class),
            $container->getByType(NoThrowFunctionRule::class),
            $container->getByType(NoThrowClosureRule::class),
            $container->getByType(NoThrowArrowFunctionRule::class),
        ]);
    }

    public function testEveryClaimIsChecked(): void
    {
        $class = 'Tkotosz\PHPStan\NoThrow\Tests\Data\Claims';
        $says = 'which does not say it throws nothing (#[NoThrow] or #[Quiet] or @throws void).';
        $arrow = 'PHPStan cannot check an arrow function call by call: use a closure, or a class.';
        // nothing reported for Passes (marked callees, built-ins, a marked invokable), the marked
        // closure creating a Marked, the arrow functions that call nothing, the unlisted attribute,
        // whispers() (__invoke called by name), the marked static calls and PHP's ArrayObject
        $this->analyse([__DIR__ . '/data/claims.php'], [
            ["$class\\Reported::__invoke() is #[Quiet] but calls new $class\\Plain(), $says", 40],
            ["$class\\Reported::__invoke() is #[Quiet] but throws DivisionByZeroError.", 41],
            ["$class\\Reported::__invoke() is #[Quiet] but throws JsonException.", 42],
            ["$class\\Reported::__invoke() is #[Quiet] but calls __invoke(), $says", 44],
            ["$class\\Reported::__invoke() is #[Quiet] but calls helper(), $says", 44],
            ["$class\\Reported::__invoke() is #[Quiet] but throws DivisionByZeroError.", 44],
            ['The closure is #[Quiet] but throws RuntimeException.', 49],
            ["The arrow function is #[Quiet] but calls a function. $arrow", 55],
            [
                "$class\\CallsAClosure::__invoke() is #[Quiet] but calls a closure: "
                . 'what the closure calls cannot be checked from where it is called; '
                . 'use a method declaring it throws nothing.',
                65,
            ],
            ["$class\\declaredQuiet() is @throws void but calls helper(), $says", 73],
            ["The arrow function is @throws void but calls a function. $arrow", 76],
            ["$class\\knownByDefault() is #[NoThrow] but calls helper(), $says", 89],
            ["$class\\declaredForPhpstan() is @throws void but calls helper(), $says", 96],
            ["$class\\Greeter::greet() is @throws void but calls helper(), $says", 111],
            ["$class\\Statics::__invoke() is #[Quiet] but calls loud(), $says", 137],
            ["$class\\callsACallable() is #[Quiet] but calls code, $says", 145],
            ["$class\\both() is #[Quiet] but calls helper(), $says", 153],
            ["The arrow function is #[Quiet] but calls a function. $arrow", 156],
            ["The arrow function is #[Quiet] but divides (by zero throws). $arrow", 156],
            ["$class\\includes() is #[Quiet] but calls code, $says", 162],
            ["$class\\includes() is #[Quiet] but calls code, $says", 164],
        ]);
    }

    public function testAClosureInATraitIsReadFromTheTraitsFile(): void
    {
        $this->analyse([__DIR__ . '/data/trait/KeepsWork.php', __DIR__ . '/data/trait/UsesKeepsWork.php'], [
            [
                'The closure is @throws void but calls Tkotosz\PHPStan\NoThrow\Tests\Data\Claims\helper(), '
                . 'which does not say it throws nothing (#[NoThrow] or #[Quiet] or @throws void).',
                17,
            ],
        ]);
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../extension.neon', __DIR__ . '/config.neon'];
    }
}
