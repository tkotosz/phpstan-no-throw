<?php

declare(strict_types=1);

namespace Tkotosz\PHPStan\NoThrow;

use Closure;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\Analyser\ThrowPoint;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\TrinaryLogic;
use PHPStan\Type\ObjectType;
use PHPStan\Type\VerbosityLevel;

/**
 * A claim that code throws nothing (a configured attribute, or `@throws void`) checked
 * against PHPStan's throw points: every place in a body an exception can come from. Reported: an
 * explicit throw (a `throw`, or a call whose `@throws`, or PHP's stubs, name an exception: `intdiv`,
 * division by what may be zero, `json_decode` with the throw flag), and a call into code that does
 * not declare it throws nothing. PHP's built-in functions are trusted (a setting): their stubs name
 * what they really throw.
 */
final readonly class NoThrowCheck
{
    public function __construct(
        private ReflectionProvider $reflection,
        private Markers $markers,
        private bool $trustBuiltins,
    ) {
    }

    /**
     * @param array<ThrowPoint> $points
     * @return list<IdentifierRuleError>
     */
    public function check(string $what, string $marker, array $points): array
    {
        $errors = [];
        foreach ($points as $point) {
            if ($point->isExplicit()) {
                $errors[] = RuleErrorBuilder::message(sprintf(
                    '%s is %s but throws %s.',
                    $what,
                    $marker,
                    $point->getType()->describe(VerbosityLevel::typeOnly()),
                ))
                    ->line($point->getNode()->getStartLine())
                    ->identifier('noThrow.throws')
                    ->build();
            } elseif (self::callsAClosure($point)) {
                $errors[] = RuleErrorBuilder::message(sprintf(
                    '%s is %s but calls a closure: what the closure calls cannot be checked from where it is called; '
                    . 'use a method declaring it throws nothing.',
                    $what,
                    $marker,
                ))
                    ->line($point->getNode()->getStartLine())
                    ->identifier('noThrow.closureCall')
                    ->build();
            } elseif (!$this->trusted($point)) {
                $errors[] = RuleErrorBuilder::message(sprintf(
                    '%s is %s but calls %s, which does not say it throws nothing (%s).',
                    $what,
                    $marker,
                    self::callee($point),
                    $this->markers->listed(),
                ))
                    ->line($point->getNode()->getStartLine())
                    ->identifier('noThrow.mayThrow')
                    ->build();
            }
        }

        // one report per place and message: PHPStan may give the same call more than one throw point
        return array_values(array_unique($errors, SORT_REGULAR));
    }

    /** A closure (a value) called: its body was checked, if at all, where it was written. */
    private static function callsAClosure(ThrowPoint $point): bool
    {
        $call = $point->getNode();
        if (!$call instanceof Expr\FuncCall || !$call->name instanceof Expr) {
            return false;
        }
        foreach ($point->getScope()->getType($call->name)->getObjectClassReflections() as $class) {
            if ($class->getName() === Closure::class) {
                return true;
            }
        }

        return false;
    }

    /** A call to let pass: into code declaring it throws nothing, or (the setting) into PHP's built-in code. */
    private function trusted(ThrowPoint $point): bool
    {
        $call = $point->getNode();
        $scope = $point->getScope();

        return match (true) {
            $call instanceof Expr\FuncCall => $this->trustedFunctionCall($call, $scope),
            $call instanceof Expr\New_ => $this->trustedNew($call, $scope),
            $call instanceof Expr\MethodCall,
            $call instanceof Expr\StaticCall => $this->trustedMethodCall($call, $scope),
            default => false,
        };
    }

    private function trustedFunctionCall(Expr\FuncCall $call, Scope $scope): bool
    {
        if ($call->name instanceof Expr) {
            // an object called: PHPStan also gives the call to its __invoke, which is checked there
            // (declared or not); this point is the same call. (A closure is handled before.)
            return $scope->getType($call->name)->getObjectClassReflections() !== [];
        }
        if (!$this->reflection->hasFunction($call->name, $scope)) {
            return false;
        }
        $function = $this->reflection->getFunction($call->name, $scope);

        return ($this->trustBuiltins && $function->isBuiltin())
            || $this->markers->inAttributes($function->getAttributes()) !== null;
    }

    private function trustedNew(Expr\New_ $call, Scope $scope): bool
    {
        if (!$call->class instanceof Node\Name || !$this->reflection->hasClass($scope->resolveName($call->class))) {
            return false;
        }
        $class = $this->reflection->getClass($scope->resolveName($call->class));
        if (!$class->hasConstructor()) {
            return true;
        }
        $constructor = $class->getConstructor();

        return ($this->trustBuiltins && self::isYes($constructor->isBuiltin()))
            || $this->markers->inAttributes($constructor->getAttributes()) !== null;
    }

    /** Trusted if the method declares it throws nothing on every class the call may go to. */
    private function trustedMethodCall(Expr\MethodCall|Expr\StaticCall $call, Scope $scope): bool
    {
        if (!$call->name instanceof Node\Identifier) {
            return false;
        }
        $on = match (true) {
            $call instanceof Expr\MethodCall => $scope->getType($call->var),
            $call->class instanceof Node\Name => new ObjectType($scope->resolveName($call->class)),
            // a class name or an object in a variable: `$class::create()`
            default => $scope->getType($call->class)->getObjectTypeOrClassStringObjectType(),
        };
        $classes = $on->getObjectClassReflections();
        foreach ($classes as $class) {
            if (!$class->hasMethod($call->name->toString())) {
                return false;
            }
            $method = $class->getMethod($call->name->toString(), $scope);
            if (
                !(
                    ($this->trustBuiltins && self::isYes($method->isBuiltin()))
                    || $this->markers->onMethod($method->getDeclaringClass(), $method) !== null
                )
            ) {
                return false;
            }
        }

        return $classes !== [];
    }

    /** A method's isBuiltin(): a bool, or (for most methods) a TrinaryLogic. */
    private static function isYes(TrinaryLogic|bool $answer): bool
    {
        return $answer instanceof TrinaryLogic ? $answer->yes() : $answer;
    }

    /** The code called, as the message names it: `helper()`, `new Plain()`, `run()`, or `code`. */
    private static function callee(ThrowPoint $point): string
    {
        $call = $point->getNode();
        $name = match (true) {
            $call instanceof Expr\FuncCall,
            $call instanceof Expr\MethodCall,
            $call instanceof Expr\StaticCall => $call->name,
            $call instanceof Expr\New_ => $call->class,
            default => null,
        };
        if (!$name instanceof Node\Name && !$name instanceof Node\Identifier) {
            return 'code';
        }

        return ($call instanceof Expr\New_ ? 'new ' : '') . $name->toString() . '()';
    }
}
