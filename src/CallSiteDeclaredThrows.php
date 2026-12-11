<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ParametersAcceptor;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ErrorType;
use PHPStan\Type\ExpressionTypeResolverExtension;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeTraverser;
use PHPStan\Type\TypeUtils;

/**
 * A call whose return type asks what a callable argument declares it throws
 * (`DeclaredThrows<'param', T>`): answered from the argument as written. A closure or an arrow
 * function declares it with a configured attribute or `@throws void` where it is written; an
 * object with one on its class or `__invoke`, or `@throws void` on `__invoke`. Anything else (a
 * closure declaring nothing, a closure given in a variable, a callable string) may throw. A call
 * whose arguments leave its template types unresolved is not answered (see unsettled()).
 */
final readonly class CallSiteDeclaredThrows implements ExpressionTypeResolverExtension
{
    public function __construct(private Markers $markers, private ReflectionProvider $reflection)
    {
    }

    public function getType(Expr $expr, Scope $scope): ?Type
    {
        $variants = $this->variants($expr, $scope);
        if ($variants === null || !($expr instanceof Expr\CallLike) || $expr->isFirstClassCallable()) {
            return null;
        }
        $asked = [];
        foreach ($variants as $variant) {
            TypeTraverser::map(
                $variant->getReturnType(),
                static function (Type $type, callable $traverse) use (&$asked): Type {
                    if ($type instanceof DeclaredThrowsType) {
                        $asked[] = $type->parameter;
                    }

                    return $traverse($type);
                },
            );
        }
        if ($asked === []) {
            return null;
        }
        $args = $expr->getArgs();
        $acceptor = ParametersAcceptorSelector::selectFromArgs($scope, $args, $variants);
        if (self::unsettled($acceptor)) {
            return null;
        }
        // each parameter asked about: does its argument, as written, declare it throws nothing?
        $promised = [];
        foreach ($acceptor->getParameters() as $position => $parameter) {
            if (in_array($parameter->getName(), $asked, true)) {
                $arg = self::argument($args, $parameter->getName(), $position);
                $promised[$parameter->getName()] = $arg !== null && $this->declaresNothing($arg, $scope);
            }
        }
        $answered = TypeTraverser::map(
            $acceptor->getReturnType(),
            static fn (Type $type, callable $traverse): Type => $type instanceof DeclaredThrowsType
                ? $type->answer($promised[$type->parameter] ?? false)
                : $traverse($type),
        );

        return TypeUtils::resolveLateResolvableTypes($answered);
    }

    /** @return list<\PHPStan\Reflection\ParametersAcceptor>|null the called function's or method's variants; null: not a call this answers */
    private function variants(Expr $expr, Scope $scope): ?array
    {
        if ($expr instanceof Expr\MethodCall && $expr->name instanceof Identifier) {
            $on = $scope->getType($expr->var);
        } elseif (
            $expr instanceof Expr\StaticCall
            && $expr->name instanceof Identifier
            && $expr->class instanceof Name
        ) {
            $on = new ObjectType($scope->resolveName($expr->class));
        } elseif (
            $expr instanceof Expr\FuncCall
            && $expr->name instanceof Name
            && $this->reflection->hasFunction($expr->name, $scope)
        ) {
            return $this->reflection->getFunction($expr->name, $scope)->getVariants();
        } else {
            return null;
        }
        $name = $expr->name->toString();

        return $on->hasMethod($name)->yes() ? $on->getMethod($name, $scope)->getVariants() : null;
    }

    /**
     * Whether the arguments leave a template type of the call unresolved (PHPStan reports it:
     * "Unable to resolve the template type"). Nothing said about such a call would be right, and
     * another extension may know what its arguments stand for.
     */
    private static function unsettled(ParametersAcceptor $acceptor): bool
    {
        foreach ($acceptor->getResolvedTemplateTypeMap()->getTypes() as $type) {
            if ($type instanceof ErrorType || ($type instanceof NeverType && !$type->isExplicit())) {
                return true;
            }
        }

        return false;
    }

    /** @param array<Arg> $args */
    private static function argument(array $args, string $name, int $position): ?Arg
    {
        foreach (array_values($args) as $index => $arg) {
            if ($arg->name !== null ? $arg->name->toString() === $name : $index === $position) {
                return $arg;
            }
        }

        return null;
    }

    private function declaresNothing(Arg $arg, Scope $scope): bool
    {
        $value = $arg->value;
        if ($value instanceof Expr\Closure || $value instanceof Expr\ArrowFunction) {
            return $this->markers->onClosure($value, $scope) !== null;
        }
        $classes = $scope->getType($value)->getObjectClassReflections();
        foreach ($classes as $class) {
            if ($class->getName() === \Closure::class || $this->markers->onInvokable($class) === null) {
                return false;
            }
        }

        return $classes !== [];
    }
}
