<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow\Tests;

use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\ExpressionTypeResolverExtension;
use PHPStan\Type\Type;

/**
 * For the tests: an extension registered after this package's own, answering `Later::run()` given a
 * class name, as an extension that knows what a class name stands for would.
 */
final class AnswersClassNames implements ExpressionTypeResolverExtension
{
    public function getType(Expr $expr, Scope $scope): ?Type
    {
        if (
            !$expr instanceof Expr\MethodCall
            || !$expr->name instanceof Identifier
            || $expr->name->toString() !== 'run'
            || $scope->getType($expr->var)->getObjectClassNames() !== [Data\Unsettled\Later::class]
        ) {
            return null;
        }
        $arg = $expr->getArgs()[0] ?? null;

        return $arg !== null && $scope->getType($arg->value)->isClassString()->yes()
            ? new ConstantStringType('answered by another extension')
            : null;
    }
}
