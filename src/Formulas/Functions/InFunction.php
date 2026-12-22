<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\Formula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;

#[FunctionDefinition(
    signature: 'IN(value; option; …)',
    description: 'Whether the value is one of the options, a list counting for each of its items; texts match exactly, so "1.1" is not "1.10".',
    example: 'IN(header.currency; "EUR"; "USD")',
    minArguments: 2,
    maxArguments: null,
)]
readonly class InFunction implements Formula
{
    use SameValueTrait;

    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): bool
    {
        $value = array_shift($arguments);

        return array_any(
            $arguments,
            fn(mixed $option) => is_array($option)
                ? array_any($option, fn(mixed $item) => $this->isSame($value, $item))
                : $this->isSame($value, $option),
        );
    }
}
