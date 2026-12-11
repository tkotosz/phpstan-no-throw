<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FunctionReturnStatementsNode;
use PHPStan\Rules\Rule;

/**
 * A function declaring it throws nothing checked: see NoThrowCheck.
 *
 * @implements Rule<FunctionReturnStatementsNode>
 */
final readonly class NoThrowFunctionRule implements Rule
{
    public function __construct(private NoThrowCheck $check, private Markers $markers)
    {
    }

    public function getNodeType(): string
    {
        return FunctionReturnStatementsNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $function = $node->getFunctionReflection();
        $marker = $this->markers->onFunction($function);

        return $marker !== null
            ? $this->check->check($function->getName() . '()', $marker, $node->getStatementResult()->getThrowPoints())
            : [];
    }
}
