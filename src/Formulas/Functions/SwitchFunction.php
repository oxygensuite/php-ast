<?php

namespace OxygenSuite\PhpAst\Formulas\Functions;

use OxygenSuite\PhpAst\AST\ASTEvaluator;
use OxygenSuite\PhpAst\Formulas\Formula;
use OxygenSuite\PhpAst\Formulas\FunctionDefinition;

#[FunctionDefinition(
    signature: 'SWITCH(value; case; result; …; default?)',
    description: 'The result after the first case the value is, else the default, or nothing without one; replaces nested IF(). Texts match exactly.',
    example: 'SWITCH(header.currency; "EUR"; "€"; "USD"; "$"; header.currency)',
    minArguments: 3,
    maxArguments: null,
)]
readonly class SwitchFunction implements Formula
{
    use SameValueTrait;

    public function execute(array $arguments, array $data, ASTEvaluator $evaluator): float|int|string|bool|array|null
    {
        $value = array_shift($arguments);

        foreach (array_chunk($arguments, 2) as $pair) {
            // The last argument, when no result follows it, is the default
            if (count($pair) === 1) {
                return $pair[0];
            }

            if ($this->isSame($value, $pair[0])) {
                return $pair[1];
            }
        }

        return null;
    }
}
