<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\MethodReturnStatementsNode;
use PHPStan\Rules\Rule;

/**
 * A method declaring it throws nothing (itself, through the method it overrides with `@throws void`,
 * or as the `__invoke` of a class carrying an attribute) checked: see NoThrowCheck.
 *
 * @implements Rule<MethodReturnStatementsNode>
 */
final readonly class NoThrowMethodRule implements Rule
{
    public function __construct(private NoThrowCheck $check, private Markers $markers)
    {
    }

    public function getNodeType(): string
    {
        return MethodReturnStatementsNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        $method = $node->getMethodReflection();
        $marker = $this->markers->onMethod($class, $method);

        return $marker !== null
            ? $this->check->check(
                $class->getName() . '::' . $method->getName() . '()',
                $marker,
                $node->getStatementResult()->getThrowPoints(),
            )
            : [];
    }
}
