<?php

declare(strict_types=1);

namespace Pipeline\PHPStan\NoThrow\Tests;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;

/**
 * Several rules as one, for a test: each sees the nodes it asks for.
 *
 * @implements Rule<Node>
 */
final readonly class AllOf implements Rule
{
    /** @param list<Rule<covariant Node>> $rules */
    public function __construct(private array $rules)
    {
    }

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];
        foreach ($this->rules as $rule) {
            $type = $rule->getNodeType();
            if ($node instanceof $type) {
                /** @var Rule<Node> $rule */
                $errors = [...$errors, ...$rule->processNode($node, $scope)];
            }
        }

        return $errors;
    }
}
