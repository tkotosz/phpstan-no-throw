<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\AttributeReflection;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\FunctionReflection;

use function Safe\file_get_contents;
use function Safe\preg_match;

/**
 * What declares that code throws nothing: `@throws void` (or `@phpstan-throws void`),
 * `tkotosz/no-throw`'s attribute, or one of the attributes the configuration lists
 * (`noThrow.attributes`). Each answer is the marker found, as people read it (`#[NoThrow]`,
 * `@throws void`), or null.
 */
final readonly class Markers
{
    /** `tkotosz/no-throw`'s attribute, known without configuration (by name: the package is not needed here). */
    public const string NO_THROW = 'Tkotosz\\NoThrow\\NoThrow';

    /** @var array<string> the attribute classes that mean "throws nothing" */
    private array $attributes;

    /** @param list<string> $attributes more attribute classes that mean "throws nothing" (configured) */
    public function __construct(array $attributes)
    {
        $this->attributes = array_unique([self::NO_THROW, ...$attributes]);
    }

    /** The markers, as a reminder in a message: `#[NoThrow] or @throws void`. */
    public function listed(): string
    {
        return implode(' or ', [...array_map(self::shown(...), $this->attributes), '@throws void']);
    }

    /**
     * On a function or a method, as PHPStan reflects it: one of its attributes, or `@throws void`
     * (PHPStan also reads `@phpstan-throws void`, and a method without a `@throws` tag of its own
     * takes the one of the method it overrides or implements).
     */
    public function onFunction(FunctionReflection|ExtendedMethodReflection $function): ?string
    {
        return $this->inAttributes($function->getAttributes())
            ?? ($function->getThrowType()?->isVoid()->yes() === true ? '@throws void' : null);
    }

    /** On a closure or an arrow function as written: its attributes, and its PHPDoc wherever it was put. */
    public function onClosure(Expr\Closure|Expr\ArrowFunction $closure, Scope $scope): ?string
    {
        foreach ($closure->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (in_array($attribute->name->toString(), $this->attributes, true)) {
                    return self::shown($attribute->name->toString());
                }
            }
        }
        $doc = self::docBefore($closure, $scope);

        // the tag at the start of a PHPDoc line (after `/**` or `*`), not a mention of it in prose
        return $doc !== null && preg_match('~(?:^|\n)\s*(?:/\*\*|\*)\s*@(?:phpstan-)?throws\s+void\b~', $doc) === 1
            ? '@throws void'
            : null;
    }

    /** On a method of a class: on the method itself (see onFunction), or for `__invoke`, on the class. */
    public function onMethod(ClassReflection $class, ExtendedMethodReflection $method): ?string
    {
        return $this->onFunction($method)
            ?? ($method->getName() === '__invoke' ? $this->inAttributes($class->getAttributes()) : null);
    }

    /** On a class's `__invoke` (or the class), as reflection sees it. */
    public function onInvokable(ClassReflection $class): ?string
    {
        return $class->hasNativeMethod('__invoke')
            ? $this->onMethod($class, $class->getNativeMethod('__invoke'))
            : null;
    }

    /** @param list<AttributeReflection> $attributes */
    public function inAttributes(array $attributes): ?string
    {
        foreach ($attributes as $attribute) {
            if (in_array($attribute->getName(), $this->attributes, true)) {
                return self::shown($attribute->getName());
            }
        }

        return null;
    }

    /**
     * A closure's PHPDoc: the doc comment just before it in the file. Read from the file, because
     * inside an argument list the parser gives the comment to the argument, not to the closure. In a
     * trait, the file is the trait's: the scope's file is the one of the class using it.
     */
    private static function docBefore(Expr\Closure|Expr\ArrowFunction $closure, Scope $scope): ?string
    {
        $source = file_get_contents($scope->getTraitReflection()?->getFileName() ?? $scope->getFile());
        $before = rtrim(substr($source, 0, $closure->getStartFilePos()));

        if (!str_ends_with($before, '*/') || preg_match('~/\*\*(?:(?!\*/).)*\*/$~s', $before, $match) !== 1) {
            return null;
        }

        // the whole match: Safe's preg_match() doesn't tell PHPStan what it holds
        return is_string($match[0] ?? null) ? $match[0] : null;
    }

    private static function shown(string $attribute): string
    {
        $at = strrpos($attribute, '\\');

        return '#[' . ($at === false ? $attribute : substr($attribute, $at + 1)) . ']';
    }
}
