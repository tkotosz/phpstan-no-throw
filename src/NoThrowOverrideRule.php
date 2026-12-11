<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * A method overriding or implementing one that declares it throws nothing must declare it too:
 * callers going through the parent or the interface trust the declaration, and PHP does not carry
 * attributes over. (`@throws void` PHPStan carries over by itself: a method without a `@throws`
 * tag of its own already declares it.) Constructors and private methods override nothing.
 *
 * @implements Rule<InClassMethodNode>
 */
final readonly class NoThrowOverrideRule implements Rule
{
    public function __construct(private Markers $markers)
    {
    }

    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        $method = $node->getMethodReflection();
        $name = $method->getName();
        if (
            $method->isPrivate()
            || strtolower($name) === '__construct'
            || $this->markers->onMethod($class, $method) !== null
        ) {
            return [];
        }
        $parent = $class->getParentClass();
        foreach ([...($parent !== null ? [$parent] : []), ...$class->getInterfaces()] as $ancestor) {
            if (!$ancestor->hasNativeMethod($name)) {
                continue;
            }
            $overridden = $ancestor->getNativeMethod($name);
            $marker = $overridden->isPrivate()
                ? null
                : $this->markers->onMethod($overridden->getDeclaringClass(), $overridden);
            if ($marker !== null) {
                return [
                    RuleErrorBuilder::message(sprintf(
                        '%s::%s() %s %s::%s(), which is %s, but does not declare it throws nothing itself (%s).',
                        $class->getName(),
                        $name,
                        $ancestor->isInterface() ? 'implements' : 'overrides',
                        $overridden->getDeclaringClass()->getName(),
                        $overridden->getName(),
                        $marker,
                        $this->markers->listed(),
                    ))->identifier('noThrow.notRepeated')->build(),
                ];
            }
        }

        return [];
    }
}
